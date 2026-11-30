@extends('layouts.committee')

@section('title', 'Sportif')

@section('content')
@include('committee._head')

@php $t = $data['totals']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Compétitions', 'value' => $data['competitions']->count(), 'color' => '#b84d0e'])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Nageurs convoqués (différents)', 'value' => $t['swimmers']])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Temps enregistrés', 'value' => $data['performances']['times'], 'note' => $data['performances']['swimmers'] . ' nageur(s)', 'color' => '#157a5a'])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Records du club battus', 'value' => $data['clubRecords'], 'note' => $data['ranking'] ? $data['ranking'] . ' nageur(s) au ranking extraNat' : null, 'color' => '#d4a017'])</div>
</div>

<div class="cd-card mb-4">
    <h2><i class="fas fa-trophy text-primary me-2" aria-hidden="true"></i>Compétitions de la saison</h2>
    @if ($data['competitions']->isEmpty())
        <p class="text-muted small mb-0">Aucune compétition pour cette saison.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 cd-table">
                <caption class="visually-hidden">Compétitions : date, ville, nombre de nageurs présents, absents et sans réponse</caption>
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Compétition</th>
                        <th scope="col">Ville</th>
                        <th scope="col">Niveau</th>
                        <th scope="col" class="text-end">Convoqués</th>
                        <th scope="col" class="text-end">Présents</th>
                        <th scope="col" class="text-end">Absents</th>
                        <th scope="col" class="text-end">Sans réponse</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data['competitions'] as $c)
                        <tr>
                            <td class="text-nowrap">{{ $c->date_range }}</td>
                            <td>
                                @if ($c->is_published)
                                    <a href="{{ route('competitions.show', $c) }}" target="_blank" rel="noopener">{{ $c->title }}<span class="visually-hidden"> (nouvel onglet)</span></a>
                                @else
                                    {{ $c->title }}
                                @endif
                                @if (in_array($c->state, ['annulee', 'reportee'], true))<span class="badge bg-secondary ms-1">{{ $c->state_label }}</span>@endif
                            </td>
                            <td>{{ $c->city }}</td>
                            <td class="small">{{ $c->level_label }}</td>
                            <td class="text-end">{{ $c->convoques }}</td>
                            <td class="text-end fw-bold cd-ok">{{ $c->presents }}</td>
                            <td class="text-end">{{ $c->absents + $c->forfaits }}@if ($c->forfaits)<span class="small text-muted"> (dont {{ $c->forfaits }} forfait{{ $c->forfaits > 1 ? 's' : '' }})</span>@endif</td>
                            <td class="text-end {{ $c->sans_reponse ? 'fw-bold text-warning-emphasis' : '' }}">{{ $c->sans_reponse }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <th scope="row" colspan="4">Total</th>
                        <td class="text-end">{{ $t['convoques'] }}</td>
                        <td class="text-end cd-ok">{{ $t['presents'] }}</td>
                        <td class="text-end">{{ $t['absents'] + $t['forfaits'] }}</td>
                        <td class="text-end">{{ $t['sans_reponse'] }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <p class="small text-muted mt-2 mb-0">Présents = présence confirmée ; absents = absences excusées et forfaits ; sans réponse = convocation restée en attente.</p>
    @endif
</div>

<div class="row g-3">
    <div class="col-lg-6"><div class="cd-card"><h2>Compétitions par niveau</h2>@include('committee._bars', ['items' => $data['byLevel'], 'color' => '#b84d0e'])</div></div>
    <div class="col-lg-6"><div class="cd-card">
        <h2>Réponses aux convocations</h2>
        @include('committee._bars', ['items' => ['Présents' => $t['presents'], 'Absents' => $t['absents'], 'Forfaits' => $t['forfaits'], 'Sans réponse' => $t['sans_reponse']], 'color' => '#157a5a'])
        @if ($t['convoques'])
            <p class="small text-muted mt-2 mb-0">Taux de réponse : {{ round(($t['convoques'] - $t['sans_reponse']) / $t['convoques'] * 100) }} %.</p>
        @endif
    </div></div>
</div>

{{-- Nageurs de chaque compétition : présents, absents, sans réponse (prénom + initiale du nom) --}}
@if ($data['competitions']->isNotEmpty())
    <h2 class="h5 fw-bold mt-5 mb-3"><i class="fas fa-person-swimming text-primary me-2" aria-hidden="true"></i>Nageurs par compétition</h2>
    @foreach ($data['competitions'] as $c)
        @php
            $nom = fn ($a) => $a->swimmer?->short_name ?? 'Nageur supprimé';
            $groupes = [
                ['Présents', '#157a5a', 'fa-user-check', $c->attendances->where('status', 'confirme')->map($nom)],
                ['Absents', '#b02a37', 'fa-user-xmark', $c->attendances->whereIn('status', ['absent', 'forfait'])->map(fn ($a) => $nom($a) . ($a->status === 'forfait' ? ' (forfait)' : ''))],
                ['Sans réponse', '#8a5a00', 'fa-user-clock', $c->attendances->where('status', 'convoque')->map($nom)],
            ];
        @endphp
        <div class="cd-card mb-3" style="height: auto;">
            <h3 class="h6 fw-bold mb-3">
                {{ $c->title }} <span class="text-muted fw-normal">· {{ $c->date_range }} · {{ $c->city }}</span>
            </h3>
            @if ($c->attendances->isEmpty())
                <p class="small text-muted mb-0">Aucun nageur convoqué.</p>
            @else
                <div class="row g-3">
                    @foreach ($groupes as [$titre, $couleur, $icone, $noms])
                        <div class="col-md-4">
                            <h4 class="fw-bold text-uppercase mb-2" style="font-size: .82rem; color: {{ $couleur }};">
                                <i class="fas {{ $icone }} me-1" aria-hidden="true"></i>{{ $titre }} ({{ $noms->count() }})
                            </h4>
                            @if ($noms->isEmpty())
                                <p class="small text-muted mb-0">—</p>
                            @else
                                <ul class="list-unstyled small mb-0">
                                    @foreach ($noms->sort(fn ($a, $b) => strcoll($a, $b)) as $n)<li>{{ $n }}</li>@endforeach
                                </ul>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach
    <p class="small text-muted"><i class="fas fa-lock me-1" aria-hidden="true"></i>Liste réservée au comité directeur : prénom et initiale du nom uniquement.</p>
@endif
@endsection
