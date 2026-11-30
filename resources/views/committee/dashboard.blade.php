@extends('layouts.committee')

@section('title', 'Tableau de bord')

@section('content')
@include('committee._head')

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Adhérents', 'icon' => 'fa-address-book', 'value' => $data['members'][0], 'previous' => $data['members'][1]])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Licenciés FFN', 'icon' => 'fa-id-card', 'value' => $data['licenses'][0], 'previous' => $data['licenses'][1], 'color' => '#157a5a'])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Compétitions', 'icon' => 'fa-trophy', 'value' => $data['competitions'][0], 'previous' => $data['competitions'][1], 'color' => '#b84d0e'])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Taux de présence', 'icon' => 'fa-clipboard-check', 'value' => $data['attendance'][0], 'previous' => $data['attendance'][1], 'suffix' => ' %', 'color' => '#7d3c98'])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => "Nombre de comptes sur l'application", 'icon' => 'fa-user-check', 'value' => $data['appAccounts']['total'], 'note' => $data['appAccounts']['created'] . ' créé(s) pendant la saison', 'color' => '#24679a'])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Nageurs actifs (planning)', 'icon' => 'fa-person-swimming', 'value' => $data['swimmers'], 'note' => $data['groups'] . ' groupes actifs', 'color' => '#efa525'])</div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="cd-card">
            <h2><i class="fas fa-globe text-primary me-2" aria-hidden="true"></i>Contenus en ligne sur le site</h2>
            @include('committee._bars', ['items' => $data['content'], 'color' => '#24679a'])
        </div>
    </div>
    <div class="col-lg-7">
        <div class="cd-card">
            <h2><i class="fas fa-list-check text-primary me-2" aria-hidden="true"></i>Bilans détaillés</h2>
            <div class="row g-2">
                @foreach (\App\Http\Controllers\Committee\CommitteeController::PAGES as $key => [$label, $icon])
                    @continue($key === 'dashboard')
                    <div class="col-sm-6">
                        <a href="{{ route('committee.' . $key, ['saison' => $season]) }}" class="cd-module {{ $key === 'swimmers' ? 'cd-module--red' : '' }}">
                            <i class="fas {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>
                            <i class="fas fa-chevron-right ms-auto small text-muted" aria-hidden="true"></i>
                        </a>
                    </div>
                @endforeach
            </div>
            <h3 class="h6 fw-bold mt-4 mb-2">Liens utiles</h3>
            <div class="row g-2">
                @foreach (\App\Http\Controllers\Committee\CommitteeController::LINKS as [$label, $icon, $route])
                    <div class="col-sm-6">
                        <a href="{{ route($route) }}" class="cd-module" target="_blank" rel="noopener">
                            <i class="fas {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>
                            <i class="fas fa-arrow-up-right-from-square ms-auto small text-muted" aria-hidden="true"></i><span class="visually-hidden"> (nouvel onglet)</span>
                        </a>
                    </div>
                @endforeach
            </div>
            <p class="small text-muted mt-3 mb-0">
                <i class="fas fa-shield-halved me-1" aria-hidden="true"></i>Ces bilans ne contiennent que des chiffres : aucun nom, aucune coordonnée d'adhérent, aucune donnée financière.
            </p>
        </div>
    </div>
</div>

<div class="cd-card">
    <h2><i class="fas fa-arrow-up-right-from-square text-primary me-2" aria-hidden="true"></i>Les modules du site public</h2>
    @include('committee._modules')
</div>
@endsection
