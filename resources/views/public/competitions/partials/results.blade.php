{{-- Résultats du club, en bas de la page d'une compétition. Noms complets pour les personnes connectées, sinon « Prénom N. ». --}}
<section id="resultats" class="py-5 bg-white border-top" aria-labelledby="titre-resultats">
    <div class="container-lg">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <h2 id="titre-resultats" class="h3 fw-bold mb-0"><i class="fas fa-medal text-warning me-2" aria-hidden="true"></i>Résultats du club</h2>
            @if ($competition->results_url)
                <a href="{{ $competition->results_url }}" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener noreferrer">
                    <i class="fas fa-external-link-alt me-1" aria-hidden="true"></i>Tous les résultats sur liveFFN<span class="visually-hidden"> (nouvel onglet)</span>
                </a>
            @endif
        </div>

        <div class="row g-3 mb-4 cr-kpis">
            @foreach ([
                ['Nageurs', $results['stats']['swimmers'], 'fa-person-swimming', '#24679a'],
                ['Courses', $results['stats']['starts'], 'fa-stopwatch', '#2f80b8'],
                ['Podiums', $results['stats']['podiums'], 'fa-medal', '#d4a106'],
                ['Records perso', $results['stats']['records'], 'fa-star', '#157a5a'],
                ['Points FFN', number_format($results['stats']['points'], 0, ',', ' '), 'fa-chart-line', '#7d3c98'],
            ] as [$label, $value, $icon, $color])
                <div class="col-6 col-md">
                    <div class="cr-kpi" style="--cr-color: {{ $color }};">
                        <i class="fas {{ $icon }}" aria-hidden="true"></i>
                        <strong>{{ $value }}</strong>
                        <span>{{ $label }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        @include('public.competitions.partials.results-table', ['res' => $results])

        @guest
            <p class="small text-muted mt-3 mb-0"><i class="fas fa-lock me-1" aria-hidden="true"></i>Noms abrégés : <a href="{{ route('login') }}">connectez-vous</a> pour voir les noms complets.</p>
        @endguest
        <p class="small text-muted mt-2 mb-0">★ RP : record personnel (meilleur temps connu du nageur dans ce bassin avant la compétition).</p>
    </div>
</section>

@push('styles')
<style>
    .cr-kpi { background: #f7f8f7; border-radius: .8rem; padding: .8rem 1rem; display: flex; flex-direction: column; gap: .1rem; border-top: 4px solid var(--cr-color); height: 100%; }
    .cr-kpi i { color: var(--cr-color); }
    .cr-kpi strong { font-size: 1.6rem; line-height: 1.1; }
    .cr-kpi span { font-size: .85rem; color: #5f6b73; }
</style>
@endpush
