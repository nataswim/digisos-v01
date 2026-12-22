{{-- En-tête des pages « Travail du comité » : titre, sous-menu, erreurs. Variables : $title, $icon, $lead (facultatif) --}}
<div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3">
    <div>
        <p class="text-uppercase small fw-semibold text-muted mb-1">Comité directeur · travail du comité</p>
        <h1 class="h3 fw-bold mb-1"><i class="fas {{ $icon }} text-primary me-2" aria-hidden="true"></i>{{ $title }}</h1>
        @isset($lead)<p class="text-muted mb-0 small">{{ $lead }}</p>@endisset
    </div>
    <div class="d-flex flex-wrap gap-2 cd-noprint">
        <button type="button" class="btn btn-sm btn-outline-primary" onclick="window.print()"><i class="fas fa-print me-1" aria-hidden="true"></i>Imprimer / PDF</button>
    </div>
</div>

<nav class="cw-subnav cd-noprint mb-4" aria-label="Travail du comité">
    @foreach (\App\Http\Controllers\Committee\CommitteeController::WORK as $route => [$label, $ic])
        @if (Route::has($route) && ($route !== 'committee.hr.index' || \App\Support\CoachHr::canViewAll(auth()->user())))
            @php $actif = request()->routeIs(...\App\Http\Controllers\Committee\CommitteeController::workPatterns($route)); @endphp
            <a href="{{ route($route) }}" class="cd-tab {{ $actif ? 'is-active' : '' }}" @if ($actif) aria-current="page" @endif>
                <i class="fas {{ $ic }} me-1" aria-hidden="true"></i>{{ $label }}
            </a>
        @endif
    @endforeach
</nav>

@if (request()->routeIs('committee.treasury.*', 'committee.spending.*'))
    @include('committee.treasury._tabs')
@endif

@if ($errors->any())
    <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif

@include('committee._styles')
