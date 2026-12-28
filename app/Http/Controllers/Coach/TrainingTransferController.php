<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\TrainingExercise;
use App\Models\TrainingSession;
use App\Models\TrainingTemplate;
use App\Models\VideoExercise;
use App\Services\TrainingLibraryTransfer;
use App\Services\TrainingSessionTransfer;
use App\Support\CsvFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Espace coachs → Séances → Exporter / importer.
 * Export (tous les coachs) : CSV des bibliothèques, JSON des séances et des modèles (programme seulement).
 * Import (administrateurs) : envoi du fichier, aperçu, puis confirmation.
 */
class TrainingTransferController extends Controller
{
    private const KINDS = ['exercices' => 'csv', 'videos' => 'csv', 'seances' => 'json'];

    private const DIR = 'imports/seances';

    public function __construct(private TrainingLibraryTransfer $library, private TrainingSessionTransfer $sessions)
    {
    }

    public function index(Request $request): View
    {
        return view('coach.transfer.index', [
            'isAdmin' => $this->isAdmin($request),
            'counts' => [
                'exercices' => TrainingExercise::count(),
                'videos' => VideoExercise::count(),
                'seances' => TrainingSession::count(),
                'modeles' => TrainingTemplate::count(),
            ],
            'categories' => TrainingExercise::whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'folders' => VideoExercise::selectRaw('folder, count(*) as n')->groupBy('folder')->pluck('n', 'folder'),
        ]);
    }

    // ------------------------------------------------------------------ exports

    public function exportExercises(Request $request): StreamedResponse
    {
        $exercises = TrainingExercise::with('videoExercise')
            ->when($request->query('categorie'), fn ($q, $c) => $q->where('category', $c))
            ->when($request->integer('niveau'), fn ($q, $n) => $q->where('level', $n))
            ->when($request->query('materiel'), fn ($q, $m) => $q->whereJsonContains('equipment', $m))
            ->when(! $request->boolean('inactifs', true), fn ($q) => $q->where('is_active', true))
            ->orderBy('category')->orderBy('name')->get();

        return CsvFile::download('cnbb-bibliotheque-exercices-' . now()->format('Y-m-d') . '.csv',
            array_values(TrainingLibraryTransfer::EXERCISE_COLUMNS), $this->library->exerciseRows($exercises));
    }

    public function exportVideos(Request $request): StreamedResponse
    {
        $folder = array_key_exists((string) $request->query('materiel'), VideoExercise::FOLDERS) ? $request->query('materiel') : null;
        $videos = VideoExercise::query()
            ->when($folder, fn ($q) => $q->where('folder', $folder))
            ->when($request->boolean('nageurs'), fn ($q) => $q->where('for_swimmers', true))
            ->orderBy('folder')->orderBy('title')->get();

        return CsvFile::download('cnbb-bibliotheque-videos-' . now()->format('Y-m-d') . ($folder ? '-' . $folder : '') . '.csv',
            array_values(TrainingLibraryTransfer::VIDEO_COLUMNS), $this->library->videoRows($videos));
    }

    /** Séances d'une période (et d'un type), ou une séance précise. */
    public function exportSessions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'du' => ['nullable', 'date'], 'au' => ['nullable', 'date'],
            'type' => ['nullable', 'in:' . implode(',', array_keys(TrainingSession::TYPES))],
            'ids' => ['nullable', 'array'], 'ids.*' => ['integer'],
        ]);
        $list = TrainingSession::query()
            ->when($data['ids'] ?? null, fn ($q, $ids) => $q->whereIn('id', $ids))
            ->when($data['du'] ?? null, fn ($q, $d) => $q->whereDate('session_date', '>=', $d))
            ->when($data['au'] ?? null, fn ($q, $d) => $q->whereDate('session_date', '<=', $d))
            ->when($data['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->orderBy('session_date')->orderBy('starts_at')->get();

        return $this->json($this->sessions->export($list), 'cnbb-seances-' . now()->format('Y-m-d') . '.json');
    }

    public function exportSession(TrainingSession $training): JsonResponse
    {
        return $this->json($this->sessions->export(collect([$training])), 'cnbb-seance-' . Str::slug($training->title) . '.json');
    }

    public function exportTemplates(Request $request): JsonResponse
    {
        $list = TrainingTemplate::query()
            ->when($request->integer('modele'), fn ($q, $id) => $q->whereKey($id))
            ->when(array_key_exists((string) $request->query('type'), TrainingSession::TYPES), fn ($q) => $q->where('type', $request->query('type')))
            ->orderBy('type')->orderBy('title')->get();
        $name = $list->count() === 1 && $request->integer('modele') ? 'cnbb-modele-' . Str::slug($list->first()->title) : 'cnbb-modeles-' . now()->format('Y-m-d');

        return $this->json($this->sessions->export($list, 'modeles'), $name . '.json');
    }

    // ------------------------------------------------------------------ imports (administrateurs)

    public function upload(Request $request, string $kind): RedirectResponse
    {
        $this->onlyAdmin($request);
        abort_unless(isset(self::KINDS[$kind]), 404);
        $request->validate(['fichier' => ['required', 'file', 'max:5120', self::KINDS[$kind] === 'csv' ? 'mimes:csv,txt' : 'mimes:json,txt']],
            ['fichier.mimes' => self::KINDS[$kind] === 'csv' ? 'Choisissez un fichier .csv.' : 'Choisissez un fichier .json (export de séances).']);

        $token = Str::random(32);
        $request->file('fichier')->storeAs(self::DIR, "{$kind}-{$token}." . self::KINDS[$kind], 'local');

        return redirect()->route('coach.transfer.preview', [$kind, $token]);
    }

    public function preview(Request $request, string $kind, string $token): View|RedirectResponse
    {
        $this->onlyAdmin($request);
        $preview = $this->analyse($kind, $token);
        if (! $preview) {
            return redirect()->route('coach.transfer.index')->with('error', 'Fichier introuvable : envoyez-le de nouveau.');
        }

        return view('coach.transfer.preview', ['kind' => $kind, 'token' => $token, 'preview' => $preview]);
    }

    public function confirm(Request $request, string $kind, string $token): RedirectResponse
    {
        $this->onlyAdmin($request);
        $preview = $this->analyse($kind, $token);
        if (! $preview) {
            return redirect()->route('coach.transfer.index')->with('error', 'Fichier introuvable : envoyez-le de nouveau.');
        }
        $user = $request->user()->id;

        if ($kind === 'seances') {
            $data = $request->validate(['mode' => ['required', 'in:brouillon,modele'], 'date' => ['required_if:mode,brouillon', 'nullable', 'date']],
                ['date.required_if' => 'Choisissez la date des séances en brouillon.']);
            abort_if($preview['fatal'] || ! $preview['sessions'], 422);
            $r = $this->sessions->apply($preview, $data['mode'], $data['date'] ?? null, $user);
            $message = $data['mode'] === 'modele'
                ? "{$r['sessions']} modèle(s) de séance créé(s)"
                : "{$r['sessions']} séance(s) créée(s) en brouillon le " . \Illuminate\Support\Carbon::parse($data['date'])->format('d/m/Y') . ' (à attribuer aux nageurs, puis à publier)';
            $message .= $r['exercises_created'] ? ", {$r['exercises_created']} exercice(s) ajouté(s) à la bibliothèque." : '.';
            $route = $data['mode'] === 'modele' ? route('coach.templates.index') : route('coach.training.index', ['semaine' => $data['date'] ?? null]);
        } elseif ($kind === 'exercices') {
            $r = $this->library->applyExercises($preview, $user);
            $message = "Bibliothèque d'exercices : {$r['created']} créé(s), {$r['updated']} modifié(s)" . ($r['categories'] ? ', nouvelles catégories : ' . implode(', ', $r['categories']) : '') . '.';
            $route = route('coach.exercises.index');
        } else {
            $r = $this->library->applyVideos($preview);
            $message = "Bibliothèque vidéos : {$r['created']} créée(s), {$r['updated']} modifiée(s). Les textes modifiés ne seront plus remplacés par l'import des fichiers.";
            $route = route('coach.videos.index');
        }
        Storage::disk('local')->delete($this->path($kind, $token));

        return redirect()->to($route)->with('success', $message . ($preview['errors'] ? ' ' . count($preview['errors']) . ' ligne(s) en erreur ignorée(s).' : ''));
    }

    // ------------------------------------------------------------------ outils

    private function analyse(string $kind, string $token): ?array
    {
        abort_unless(isset(self::KINDS[$kind]) && preg_match('/^[A-Za-z0-9]{32}$/', $token), 404);
        $path = $this->path($kind, $token);
        if (! Storage::disk('local')->exists($path)) {
            return null;
        }
        if ($kind === 'seances') {
            return $this->sessions->preview((string) Storage::disk('local')->get($path));
        }
        $csv = CsvFile::read(Storage::disk('local')->path($path));
        $expected = array_keys($kind === 'exercices' ? TrainingLibraryTransfer::EXERCISE_COLUMNS : TrainingLibraryTransfer::VIDEO_COLUMNS);
        $header = array_map(fn ($h) => $this->column($h, $kind), $csv['header']);
        $rows = array_map(function ($row) use ($csv, $header) {
            $out = ['_ligne' => $row['_ligne']];
            foreach ($csv['header'] as $i => $h) {
                if ($header[$i]) {
                    $out[$header[$i]] = $row[$h] ?? '';
                }
            }

            return $out;
        }, $csv['rows']);
        $required = $kind === 'exercices' ? 'nom' : 'titre';
        if (! in_array($required, $header, true)) {
            return ['fatal' => "Colonne « " . ucfirst($required) . " » introuvable : utilisez un fichier exporté depuis cette page (première ligne = titres des colonnes).",
                'create' => [], 'update' => [], 'unchanged' => [], 'errors' => [], 'ignored' => []];
        }
        $preview = $kind === 'exercices' ? $this->library->previewExercises($rows) : $this->library->previewVideos($rows);

        return $preview + ['fatal' => null, 'ignored' => array_values(array_diff(array_filter($csv['header']), array_keys(array_filter(array_combine($csv['header'], $header)))))];
    }

    /** En-tête du fichier → colonne connue (accepte le libellé exporté ou le nom court). */
    private function column(string $header, string $kind): ?string
    {
        $columns = $kind === 'exercices' ? TrainingLibraryTransfer::EXERCISE_COLUMNS : TrainingLibraryTransfer::VIDEO_COLUMNS;
        foreach ($columns as $key => $label) {
            if ($header === $key || $header === CsvFile::key($label)) {
                return $key;
            }
        }

        return null;
    }

    private function path(string $kind, string $token): string
    {
        return self::DIR . "/{$kind}-{$token}." . self::KINDS[$kind];
    }

    private function json(array $data, string $filename): JsonResponse
    {
        return response()->json($data, 200, ['Content-Disposition' => 'attachment; filename="' . $filename . '"'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function isAdmin(Request $request): bool
    {
        return $request->user()->hasRole('admin');
    }

    private function onlyAdmin(Request $request): void
    {
        abort_unless($this->isAdmin($request), 403, "L'import est réservé aux administrateurs.");
    }
}
