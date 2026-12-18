<?php

namespace App\Http\Controllers\Admin\Competitions;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\PlanningSwimmer;
use App\Services\CompetitionResults;
use App\Services\LiveFfnFetcher;
use App\Services\LiveFfnResultParser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Résultats du club à une compétition (admin et coachs ; pas les éditeurs) :
 * copier-coller de la page liveFFN du club, ou récupération depuis le lien, aperçu avec rapprochement des nageurs,
 * puis enregistrement (les temps individuels sont ajoutés au module Performances).
 */
class CompetitionResultController extends Controller
{
    public function __construct(private LiveFfnResultParser $parser, private CompetitionResults $results)
    {
    }

    public function show(Request $request, Competition $competition): View
    {
        $this->guard($request);

        return $this->view($competition, [
            'text' => '',
            'url' => $competition->results_url ?: (LiveFfnFetcher::isAllowed($competition->live_url) ? $competition->live_url : ''),
            'preview' => null,
            'saved' => $this->results->display($competition, true),
        ]);
    }

    public function preview(Request $request, Competition $competition, LiveFfnFetcher $fetcher): View|RedirectResponse
    {
        $this->guard($request);
        $data = $request->validate([
            'source' => ['nullable', 'in:url,text'],
            'url' => ['nullable', 'url', 'max:500'],
            'text' => ['nullable', 'string', 'max:2000000'],
            'assign' => ['nullable', 'array'],
            'assign.*' => ['nullable', 'integer', 'exists:planning_swimmers,id'],
        ]);
        $url = $data['url'] ?? null;
        if ($url && ! LiveFfnFetcher::isAllowed($url)) {
            return back()->withInput()->withErrors(['url' => 'Indiquez une adresse liveffn.com.']);
        }

        $text = (string) ($data['text'] ?? '');
        if (($data['source'] ?? null) === 'url') {
            if (! $url) {
                return back()->withInput()->withErrors(['url' => 'Indiquez le lien de la page des résultats du club sur liveFFN.']);
            }
            try {
                $text = $fetcher->fetchText($url);
            } catch (\RuntimeException $e) {
                return back()->withInput()->withErrors(['url' => $e->getMessage()]);
            }
        }
        if (trim($text) === '') {
            return back()->withInput()->withErrors(['text' => 'Collez la page des résultats du club copiée depuis liveFFN.']);
        }

        $parsed = $this->parser->parse($text);
        if (! $parsed['swimmers'] && ! $parsed['relays']) {
            return back()->withInput()->withErrors(['text' => 'Aucun résultat reconnu. Sur liveFFN, ouvrez la page des résultats du club, sélectionnez tout (Ctrl + A), copiez et collez ici.']);
        }

        // Nageur du club de chaque bloc : choix de l'aperçu, sinon rapprochement automatique
        $assigned = [];
        foreach ($parsed['swimmers'] as $i => $s) {
            $assigned[$i] = array_key_exists($i, $data['assign'] ?? [])
                ? ($data['assign'][$i] ? PlanningSwimmer::find($data['assign'][$i]) : null)
                : $this->results->match($competition, $s);
        }

        if ($request->boolean('confirm')) {
            $count = $this->results->save($competition, $parsed, $assigned, $request->user(), $url);

            return redirect()->route($this->area() . '.competitions.results.show', $competition)
                ->with('success', "{$count} résultat(s) enregistré(s). Les temps des nageurs reconnus sont ajoutés à leurs performances.");
        }

        return $this->view($competition, [
            'text' => $text,
            'url' => $url,
            'preview' => $parsed,
            'assigned' => $assigned,
            'saved' => null,
        ]);
    }

    public function destroy(Request $request, Competition $competition): RedirectResponse
    {
        $this->guard($request);
        $this->results->clear($competition);
        $competition->forceFill(['results_imported_at' => null])->save();

        return redirect()->route($this->area() . '.competitions.results.show', $competition)
            ->with('success', 'Résultats supprimés (les temps ajoutés aux performances par l\'import aussi).');
    }

    /** Admin et coachs seulement (les éditeurs gèrent les compétitions, pas les résultats). */
    private function guard(Request $request): void
    {
        abort_if($request->routeIs('editor.*'), 403, 'Les résultats sont saisis par les administrateurs et les coachs.');
    }

    private function area(): string
    {
        return request()->routeIs('coach.*') ? 'coach' : 'admin';
    }

    private function view(Competition $competition, array $data): View
    {
        return view('admin.competitions.results', $data + [
            'competition' => $competition,
            'area' => $this->area(),
            'layout' => 'layouts.' . $this->area(),
            'swimmers' => PlanningSwimmer::orderBy('last_name')->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'birth_year', 'is_active']),
        ]);
    }
}
