{{-- Bloc « Comment utiliser l'application » d'un tableau de bord. Variables : $guide, $url (page complète), $max (fiches affichées) --}}
@php use App\Support\AppGuides as G; @endphp
<section class="ag-block mb-4" aria-labelledby="ag-block-titre">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 id="ag-block-titre" class="h4 fw-bold mb-0"><i class="fas fa-life-ring me-2" aria-hidden="true"></i>Comment utiliser l'application</h2>
        <a href="{{ $url }}" class="ag-block-link">Le guide complet <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></a>
    </div>
    <p class="mb-3">Première fois ? <a href="{{ $url }}#premiere-fois" class="ag-block-link">Commencez ici</a> (3 étapes). Sinon, cliquez sur ce que vous voulez faire :</p>
    <div class="ag-block-grid">
        @foreach (array_slice($guide['tasks'], 0, $max ?? 6) as [$id, $icon, $titre])
            <a href="{{ $url }}#{{ $id }}" class="ag-block-btn"><i class="fas {{ $icon }}" aria-hidden="true"></i><span>{{ $titre }}</span></a>
        @endforeach
    </div>
    <div class="d-flex flex-wrap gap-3 mt-3 small">
        <a href="{{ $url }}#{{ $guide['faq_anchor'] ?? 'faq' }}" class="ag-block-link"><i class="fas fa-circle-question me-1" aria-hidden="true"></i>Questions fréquentes</a>
        @if (! empty($guide['help']) && Route::has($guide['help'][0]))
            <a href="{{ route($guide['help'][0], $guide['help'][1]) }}" class="ag-block-link"><i class="fas fa-envelope me-1" aria-hidden="true"></i>Besoin d'aide ? Demande d'information</a>
        @endif
    </div>
</section>
@once
@push('styles')
<style>
    .ag-block { background: #fff; border-radius: 16px; padding: 1.25rem 1.4rem; box-shadow: 0 2px 10px rgba(15, 47, 71, .07); border-top: 5px solid #2e80b8; }
    .ag-block h2 { color: #0f2f47; }
    .espace .ag-block-link { color: #1f5a83; font-weight: 600; }
    .ag-block-grid { display: grid; gap: .6rem; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); }
    .espace a.ag-block-btn { display: flex; align-items: center; gap: .7rem; padding: .75rem .9rem; border-radius: 12px; background: #eef5fb; color: #0f2f47; font-weight: 700; text-decoration: none; border: 1px solid #d7e8f4; }
    .ag-block-btn i { color: #2e80b8; font-size: 1.1rem; width: 1.3rem; text-align: center; }
    .espace a.ag-block-btn:hover, .espace a.ag-block-btn:focus-visible { background: #2e80b8; color: #fff; border-color: #2e80b8; }
    .espace a.ag-block-btn:hover i, .espace a.ag-block-btn:focus-visible i { color: #fff; }
</style>
@endpush
@endonce
