<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClubRanking;
use App\Models\ClubRankingProfile;
use App\Models\Setting;
use App\Services\ClubRankingImporter;
use App\Services\FfnClubRankingParser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Ranking du club — gestion (administrateurs uniquement) :
 * saisons importées, import par copier-coller d'extraNat, nageurs masqués, suppression d'une saison,
 * fiche publique d'un nageur (photo, lien « En savoir plus ») et lien général des fiches.
 */
class ClubRankingController extends Controller
{
    public function index(Request $request): View
    {
        // Nombre de nageurs distincts calculé en PHP (concaténation SQL différente entre MySQL et SQLite)
        $swimmers = ClubRanking::select('season', 'sex', 'pool', 'last_name', 'first_name', 'birth_year')->distinct()->get()
            ->countBy(fn ($r) => "{$r->season}|{$r->sex}|{$r->pool}");
        $fromPerf = ClubRanking::where('source', 'performances')->selectRaw('season, sex, pool, count(*) as total')
            ->groupBy('season', 'sex', 'pool')->get()->mapWithKeys(fn ($r) => ["{$r->season}|{$r->sex}|{$r->pool}" => (int) $r->total]);
        $scopes = ClubRanking::where('is_shadowed', false)->selectRaw('season, sex, pool, count(*) as total')
            ->groupBy('season', 'sex', 'pool')->orderByDesc('season')->orderBy('sex')->orderBy('pool')->get()
            ->each(function ($s) use ($swimmers, $fromPerf) {
                $s->swimmers = $swimmers["{$s->season}|{$s->sex}|{$s->pool}"] ?? 0;
                $s->from_performances = $fromPerf["{$s->season}|{$s->sex}|{$s->pool}"] ?? 0;
            });

        $hidden = ClubRanking::where('is_hidden', true)
            ->selectRaw('last_name, first_name, birth_year, count(*) as total')
            ->groupBy('last_name', 'first_name', 'birth_year')->orderBy('last_name')->get();

        $search = trim((string) $request->query('q'));
        $found = $search === '' ? collect() : ClubRanking::where('is_hidden', false)
            ->where(fn ($q) => $q->where('last_name', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%"))
            ->selectRaw('last_name, first_name, birth_year, count(*) as total')
            ->groupBy('last_name', 'first_name', 'birth_year')->orderBy('last_name')->limit(30)->get();

        return view('admin.club-rankings.index', compact('scopes', 'hidden', 'search', 'found') + [
            'withProfile' => ClubRankingProfile::where(fn ($q) => $q->whereNotNull('photo_path')->orWhereNotNull('link_url'))
                ->orderBy('last_name')->orderBy('first_name')->get(),
            'globalLink' => ['url' => Setting::get('ranking_link_url'), 'label' => Setting::get('ranking_link_label')],
        ]);
    }

    public function create(): View
    {
        return view('admin.club-rankings.import', ['text' => '', 'parsed' => null, 'preview' => null]);
    }

    /** Aperçu (bouton « Lire »), puis enregistrement (bouton « Enregistrer », champ confirm). */
    public function store(Request $request, FfnClubRankingParser $parser, ClubRankingImporter $importer): View|RedirectResponse
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:2000000']], [
            'text.required' => 'Collez le contenu de la page extraNat.',
        ]);

        $parsed = $parser->parse($data['text']);

        if (! $parsed['rows']) {
            return back()->withInput()->withErrors(['text' => 'Aucun classement reconnu. Copiez toute la page « Ranking d\'un club » d\'extraNat (Cmd+A puis Cmd+C), avec les titres d\'épreuve.']);
        }

        if (! $request->boolean('confirm')) {
            return view('admin.club-rankings.import', [
                'text' => $data['text'], 'parsed' => $parsed, 'preview' => $importer->preview($parsed),
            ]);
        }

        $count = $importer->import($parsed);
        $saisons = collect($parsed['scopes'])->map(fn ($s) => ClubRanking::seasonLabel($s['season']) . ' ' . ClubRanking::SEXES[$s['sex']] . ' ' . $s['pool'] . ' m')->implode(', ');

        return redirect()->route('admin.club-rankings.index')->with('success', "{$count} ligne(s) enregistrée(s) : {$saisons}.");
    }

    /** Supprime une saison (un sexe et un bassin, ou tout si non précisés). */
    public function destroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'season' => ['required', 'integer', 'min:1950', 'max:2100'],
            'sex' => ['nullable', Rule::in(array_keys(ClubRanking::SEXES))],
            'pool' => ['nullable', Rule::in(array_keys(ClubRanking::POOLS))],
        ]);

        // Lignes du ranking extraNat seulement : celles issues des performances suivent les performances
        $deleted = ClubRanking::where('source', 'ffn')->where('season', $data['season'])
            ->when($data['sex'] ?? null, fn ($q, $s) => $q->where('sex', $s))
            ->when($data['pool'] ?? null, fn ($q, $p) => $q->where('pool', $p))
            ->delete();
        app(\App\Services\PerformanceRankingSync::class)->run();

        return back()->with('success', "{$deleted} ligne(s) du ranking extraNat supprimée(s). Les temps issus des performances du site restent affichés.");
    }

    /** Recalcule les lignes du ranking issues des performances du site (aussi fait automatiquement). */
    public function syncPerformances(): RedirectResponse
    {
        $r = app(\App\Services\PerformanceRankingSync::class)->run();

        return back()->with('success', "Ranking mis à jour depuis les performances : {$r['added']} temps ajouté(s), dont {$r['shadowed']} plus rapide(s) que le ranking extraNat.");
    }

    /** Masquer ou réafficher un nageur sur toutes les saisons. */
    public function visibility(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['present', 'nullable', 'string', 'max:100'],
            'birth_year' => ['nullable', 'integer'],
            'hidden' => ['required', 'boolean'],
        ]);

        $n = ClubRanking::ofSwimmer($data['last_name'], (string) $data['first_name'], $data['birth_year'] ?? null)
            ->update(['is_hidden' => (bool) $data['hidden']]);

        $nom = mb_strtoupper($data['last_name']) . ' ' . $data['first_name'];

        return back()->with('success', $data['hidden'] ? "{$nom} est masqué du ranking ({$n} ligne(s))." : "{$nom} apparaît de nouveau dans le ranking.");
    }

    // ---------------------------------------------------------------- fiche publique d'un nageur

    public function editProfile(Request $request): View
    {
        [$row, $profile] = $this->identity($request->query('nom'), $request->query('prenom'), $request->query('annee'));

        return view('admin.club-rankings.profile', [
            'row' => $row,
            'profile' => $profile,
            'globalLink' => ['url' => Setting::get('ranking_link_url'), 'label' => Setting::get('ranking_link_label')],
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['present', 'nullable', 'string', 'max:100'],
            'birth_year' => ['nullable', 'integer'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'remove_photo' => ['nullable', 'boolean'],
            'link_url' => ['nullable', 'url:https', 'max:500'],
            'link_label' => ['nullable', 'string', 'max:60'],
        ], [
            'link_url.url' => "L'adresse doit commencer par https://.",
            'photo.image' => 'Le fichier doit être une image (JPG, PNG ou WebP).',
        ]);
        [$row, $profile] = $this->identity($data['last_name'], (string) $data['first_name'], $data['birth_year'] ?? null);

        $profile ??= new ClubRankingProfile([
            'swimmer_key' => ClubRankingProfile::keyFor($row->last_name, $row->first_name, $row->birth_year),
            'last_name' => $row->last_name, 'first_name' => $row->first_name, 'birth_year' => $row->birth_year,
        ]);

        if ($request->boolean('remove_photo') || $request->hasFile('photo')) {
            $profile->deletePhoto();
        }
        if ($request->hasFile('photo')) {
            // Recadrée en carré 600 × 600, en JPEG : légère et nette sur la fiche et dans les partages
            $image = \Intervention\Image\Laravel\Facades\Image::read($request->file('photo'))->cover(600, 600)->toJpeg(85);
            $path = 'ranking/' . $row->slug . '-' . \Illuminate\Support\Str::random(6) . '.jpg';
            \Illuminate\Support\Facades\Storage::disk('public')->put($path, (string) $image);
            $profile->photo_path = $path;
        }
        $profile->link_url = $data['link_url'] ?? null;
        $profile->link_label = isset($data['link_label']) ? trim($data['link_label']) ?: null : null;
        $profile->save();

        return redirect()->route('admin.club-rankings.profile.edit', ['nom' => $row->last_name, 'prenom' => $row->first_name, 'annee' => $row->birth_year])
            ->with('success', 'Fiche de ' . $row->display_full_name . ' enregistrée.');
    }

    /** Lien affiché sur les fiches des nageurs qui n'ont pas de lien à eux. */
    public function updateLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'url' => ['nullable', 'url:https', 'max:500'],
            'label' => ['nullable', 'string', 'max:60'],
        ], ['url.url' => "L'adresse doit commencer par https://."]);
        Setting::set('ranking_link_url', $data['url'] ?? '', 'string', 'ranking');
        Setting::set('ranking_link_label', trim((string) ($data['label'] ?? '')), 'string', 'ranking');

        return redirect()->to(route('admin.club-rankings.index') . '#lien-general')->with('success', 'Lien général des fiches enregistré.');
    }

    /** @return array{0: ClubRanking, 1: ?ClubRankingProfile} */
    private function identity(?string $last, ?string $first, $year): array
    {
        abort_if(! $last, 404);
        $year = $year !== null && $year !== '' ? (int) $year : null;
        $row = ClubRanking::ofSwimmer($last, (string) $first, $year)->first();
        abort_unless($row, 404);

        return [$row, ClubRankingProfile::findFor($row->last_name, $row->first_name, $row->birth_year)];
    }
}
