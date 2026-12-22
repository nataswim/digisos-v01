{{-- En-tête des pages « Travail du comité » : titre, sous-menu, erreurs. Variables : $title, $icon, $lead (facultatif) --}}
<div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3">
    <div>
        <p class="text-uppercase small fw-semibold text-muted mb-1">Comité directeur · travail du comité</p>
        <h1 class="h3 fw-bold mb-1"><i class="fas {{ $icon }} text-primary me-2" aria-hidden="true"></i>{{ $title }}</h1>
        @isset($lead)<p class="text-muted mb-0 small">{{ $lead }}</p>@endisset
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center cd-noprint">
        @include('committee._home-button')
        <button type="button" class="btn btn-sm btn-outline-primary" onclick="window.print()"><i class="fas fa-print me-1" aria-hidden="true"></i>Imprimer / PDF</button>
    </div>
</div>

{{-- Plus de sous-menu horizontal : bouton « Accueil · voir plus » ci-dessus, liens dans le menu de gauche et sur le tableau de bord --}}

@if (request()->routeIs('committee.treasury.*', 'committee.spending.*'))
    @include('committee.treasury._tabs')
@endif

@if ($errors->any())
    <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif

@include('committee._styles')
