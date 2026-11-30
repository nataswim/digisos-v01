@extends('layouts.committee')

@section('title', 'Tableau de bord')

@section('content')
@include('committee._head')

{{-- Alertes : fiche bénévole à valider, situations critiques en cours --}}
@if ($work['profile']?->state() === 'to_validate')
    <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center cd-noprint" role="status">
        <i class="fas fa-id-badge" aria-hidden="true"></i><span class="me-auto">Votre fiche bénévole a été mise à jour : merci de la lire et de la valider.</span>
        <a href="{{ route('committee.volunteers.show', auth()->user()) }}" class="btn btn-sm btn-warning">Voir ma fiche</a>
    </div>
@endif
@if ($work['critical'])
    <div class="alert alert-danger d-flex flex-wrap gap-2 align-items-center cd-noprint" role="status">
        <i class="fas fa-triangle-exclamation" aria-hidden="true"></i><span class="me-auto">{{ $work['critical'] }} situation(s) critique(s) en cours de suivi.</span>
        <a href="{{ route('committee.suggestions.index', ['type' => 'critique']) }}" class="btn btn-sm btn-danger">Voir</a>
    </div>
@endif

@if ($work['deadlines']->isNotEmpty())
    <div class="alert alert-warning cd-noprint" role="status">
        <i class="fas fa-calendar-day me-1" aria-hidden="true"></i><strong>Échéances proches :</strong>
        {{ $work['deadlines']->map(fn ($d) => $d->title . ' (' . $d->due_on->format('d/m') . ($d->state() === 'late' ? ', dépassée' : '') . ')')->implode(' · ') }}
        <a href="{{ route('committee.deadlines.index') }}" class="ms-1">Voir l'échéancier</a>
    </div>
@endif

{{-- Travail du comité : prochaine réunion, votes à faire, mes actions --}}
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="cd-card">
            <h2><i class="fas fa-people-roof text-primary me-2" aria-hidden="true"></i>Prochaine réunion</h2>
            @if ($work['meeting'])
                @php $m = $work['meeting']; $moi = $m->attendances->first(); @endphp
                <a href="{{ route('committee.meetings.show', $m) }}" class="fw-bold">{{ $m->title }}</a>
                <div class="small text-muted mb-2">{{ ucfirst($m->starts_at->locale('fr')->translatedFormat('l j F \à H\hi')) }}@if ($m->location) · {{ $m->location }}@endif · {{ $m->agenda_items_count }} point(s)</div>
                <span class="cw-badge {{ $moi ? 'cw-badge--held' : 'cw-badge--doing' }}">{{ $moi ? 'Ma réponse : ' . \App\Models\CommitteeMeeting::ATTENDANCE[$moi->status] : 'Je n\'ai pas répondu' }}</span>
            @else
                <p class="small text-muted mb-2">Aucune réunion prévue.</p>
                <a href="{{ route('committee.meetings.create') }}" class="btn btn-sm btn-outline-primary cd-noprint">Planifier une réunion</a>
            @endif
        </div>
    </div>
    <div class="col-lg-4">
        <div class="cd-card">
            <h2><i class="fas fa-check-to-slot text-danger me-2" aria-hidden="true"></i>Votes à faire</h2>
            @forelse ($work['polls'] as $poll)
                <div class="mb-2"><a href="{{ route('committee.polls.show', $poll) }}" class="fw-semibold">{{ $poll->question }}</a>
                    <div class="small text-muted">Avant le {{ $poll->closes_at->format('d/m à H:i') }}</div></div>
            @empty
                <p class="small text-muted mb-0">Aucun vote en attente de votre réponse.</p>
            @endforelse
        </div>
    </div>
    <div class="col-lg-4">
        <div class="cd-card">
            <h2><i class="fas fa-list-check text-primary me-2" aria-hidden="true"></i>Mes actions</h2>
            @forelse ($work['tasks'] as $task)
                <div class="mb-2">
                    <span class="fw-semibold">{{ $task->title }}</span>
                    @if ($task->isLate())<span class="cw-badge cw-badge--late ms-1">En retard</span>@endif
                    @if ($task->due_on)<div class="small text-muted">Pour le {{ $task->due_on->format('d/m/Y') }}</div>@endif
                </div>
            @empty
                <p class="small text-muted mb-2">Aucune action à votre nom.</p>
            @endforelse
            <a href="{{ route('committee.tasks.index', ['filtre' => 'miennes']) }}" class="small cd-noprint">Toutes les actions</a>
            @if ($work['late'])<span class="small text-danger ms-2">{{ $work['late'] }} action(s) en retard au total</span>@endif
        </div>
    </div>
</div>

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
