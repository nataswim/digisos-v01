<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClubRanking;
use App\Services\ClubRankingImporter;
use App\Services\FfnClubRankingParser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Ranking du club — gestion (administrateurs uniquement) :
 * saisons importées, import par copier-coller d'extraNat, nageurs masqués, suppression d'une saison.
 */
class ClubRankingController extends Controller
{
    public function index(Request $request): View
    {
        // Nombre de nageurs distincts calculé en PHP (concaténation SQL différente entre MySQL et SQLite)
        $swimmers = ClubRanking::select('season', 'sex', 'pool', 'last_name', 'first_name', 'birth_year')->distinct()->get()
            ->countBy(fn ($r) => "{$r->season}|{$r->sex}|{$r->pool}");
        $scopes = ClubRanking::selectRaw('season, sex, pool, count(*) as total')
            ->groupBy('season', 'sex', 'pool')->orderByDesc('season')->orderBy('sex')->orderBy('pool')->get()
            ->each(fn ($s) => $s->swimmers = $swimmers["{$s->season}|{$s->sex}|{$s->pool}"] ?? 0);

        $hidden = ClubRanking::where('is_hidden', true)
            ->selectRaw('last_name, first_name, birth_year, count(*) as total')
            ->groupBy('last_name', 'first_name', 'birth_year')->orderBy('last_name')->get();

        $search = trim((string) $request->query('q'));
        $found = $search === '' ? collect() : ClubRanking::where('is_hidden', false)
            ->where(fn ($q) => $q->where('last_name', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%"))
            ->selectRaw('last_name, first_name, birth_year, count(*) as total')
            ->groupBy('last_name', 'first_name', 'birth_year')->orderBy('last_name')->limit(30)->get();

        return view('admin.club-rankings.index', compact('scopes', 'hidden', 'search', 'found'));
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

        $deleted = ClubRanking::where('season', $data['season'])
            ->when($data['sex'] ?? null, fn ($q, $s) => $q->where('sex', $s))
            ->when($data['pool'] ?? null, fn ($q, $p) => $q->where('pool', $p))
            ->delete();

        return back()->with('success', "{$deleted} ligne(s) supprimée(s).");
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
}
