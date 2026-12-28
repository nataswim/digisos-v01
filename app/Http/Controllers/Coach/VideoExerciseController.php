<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\TrainingExercise;
use App\Models\TrainingList;
use App\Models\VideoExercise;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Espace coachs → Séances → Bibliothèque vidéos : vidéos importées (cnbb:import-videos),
 * filtres matériel / muscle / nageurs, fiche, ajout à la bibliothèque d'exercices des séances.
 */
class VideoExerciseController extends Controller
{
    public function index(Request $request): View
    {
        $folder = array_key_exists($request->query('materiel'), VideoExercise::FOLDERS) ? $request->query('materiel') : null;
        $muscle = trim((string) $request->query('muscle', ''));
        $strong = $request->boolean('fort');
        $swim = $request->boolean('nageurs');
        $search = trim((string) $request->query('q', ''));

        $query = VideoExercise::active()
            ->when($folder, fn ($q) => $q->where('folder', $folder))
            ->when($swim, fn ($q) => $q->where('for_swimmers', true))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$search}%")->orWhere('title_en', 'like', "%{$search}%")));

        // Filtre fin sur le muscle (note) : en PHP, la liste reste raisonnable (≈ 1 700 fiches)
        if ($muscle !== '') {
            $ids = $query->get(['id', 'muscles'])->filter(fn ($v) => collect($v->muscles)->contains(fn ($m) => $m['name'] === $muscle && (! $strong || $m['score'] >= 4)))->pluck('id');
            $query = VideoExercise::whereIn('id', $ids);
        }

        $videos = $query->withCount('trainingExercises')->orderBy('title')->paginate(24)->withQueryString();

        return view('coach.videos.index', [
            'videos' => $videos,
            'folders' => VideoExercise::active()->selectRaw('folder, count(*) as n')->groupBy('folder')->pluck('n', 'folder'),
            'muscles' => VideoExercise::active()->pluck('muscles')->flatten(1)->pluck('name')->filter()->unique()->sort()->values(),
            'total' => VideoExercise::active()->count(),
            'swimCount' => VideoExercise::active()->where('for_swimmers', true)->count(),
            'filters' => compact('folder', 'muscle', 'strong', 'swim', 'search'),
        ]);
    }

    /** Liste JSON pour le choix d'exercice des séances : un matériel, ou la sélection « Spécial nageurs ». */
    public function options(Request $request): \Illuminate\Http\JsonResponse
    {
        $swim = $request->boolean('nageurs');
        $folder = (string) $request->query('materiel', '');
        abort_unless($swim || array_key_exists($folder, VideoExercise::FOLDERS), 404);

        $videos = VideoExercise::active()
            ->when($swim, fn ($q) => $q->where('for_swimmers', true), fn ($q) => $q->where('folder', $folder))
            ->orderBy('title')->get();

        return response()->json($videos->map(fn (VideoExercise $v) => [
            'id' => 'v' . $v->id,
            'name' => $v->title . ($swim ? ' · ' . $v->folder_label : '') . ($v->video_path ? '' : ' (sans vidéo)'),
            'image' => $v->image_url,
            'url' => route('coach.videos.show', $v),
        ])->values());
    }

    public function show(VideoExercise $video): View
    {
        $video->load('trainingExercises');

        return view('coach.videos.show', [
            'video' => $video,
            'categories' => collect(TrainingList::labels('categories'))
                ->merge(TrainingExercise::whereNotNull('category')->distinct()->pluck('category'))->unique()->values(),
            'others' => VideoExercise::active()->where('title_en', $video->title_en)->where('id', '!=', $video->id)->get(),
            'sessions' => \App\Models\TrainingSession::whereIn('type', ['ppg', 'maison'])
                ->whereDate('session_date', '>=', today()->subDays(7))
                ->orderBy('session_date')->orderBy('starts_at')->limit(40)->get(),
        ]);
    }

    /** Ajoute la vidéo (par son exercice lié, créé au besoin) à la fin d'une séance PPG ou maison. */
    public function addToSession(Request $request, VideoExercise $video): RedirectResponse
    {
        $data = $request->validate([
            'session_id' => ['required', 'integer'],
            'sets' => ['nullable', 'integer', 'min:1', 'max:50'],
            'reps' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'duration' => ['nullable', 'integer', 'min:0', 'max:3600'],
            'rest_sets' => ['nullable', 'integer', 'min:0', 'max:1800'],
        ]);
        $session = \App\Models\TrainingSession::whereIn('type', ['ppg', 'maison'])->findOrFail($data['session_id']);
        $exercise = $video->trainingExercise($request->user()->id);

        $content = $session->content ?? [];
        $content['items'] = array_values($content['items'] ?? []);
        $content['items'][] = array_filter([
            'exercise_id' => $exercise->id,
            'sets' => $data['sets'] ?? 3,
            'reps' => $data['reps'] ?? null,
            'duration' => empty($data['reps']) ? ($data['duration'] ?? 30) : null,
            'rest_sets' => $data['rest_sets'] ?? 30,
        ], fn ($v) => $v !== null);
        $session->content = $content;
        $session->computeTotals();
        $session->save();

        return back()->with('success', "« {$video->title} » ajouté à la séance « {$session->title} » du {$session->session_date->format('d/m/Y')} (exercice n° " . count($content['items']) . ').');
    }

    /** Coche / décoche « Spécial nageurs ». */
    public function swimmers(VideoExercise $video): RedirectResponse
    {
        $video->update(['for_swimmers' => ! $video->for_swimmers]);

        return back()->with('success', $video->for_swimmers ? '« ' . $video->title . ' » ajouté à la sélection Spécial nageurs.' : 'Retiré de la sélection Spécial nageurs.');
    }

    /** Crée un exercice de la bibliothèque des séances à partir de la vidéo. */
    public function adopt(Request $request, VideoExercise $video): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['nullable', 'string', 'max:100'],
            'level' => ['nullable', 'integer', 'between:1,5'],
        ]);
        $exercise = TrainingExercise::create([
            'name' => $video->title,
            'category' => $data['category'] ?? null,
            'level' => $data['level'] ?? null,
            'equipment' => [$video->equipmentLabel()],
            'description' => $video->mainText() ?: null,
            'tips' => $video->otherText() ?: null,
            'video_exercise_id' => $video->id,
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('coach.exercises.show', $exercise)
            ->with('success', "« {$exercise->name} » est dans votre bibliothèque d'exercices : il peut être ajouté aux séances, avec sa vidéo.");
    }
}
