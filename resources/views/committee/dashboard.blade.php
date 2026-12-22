@extends('layouts.committee')

@section('title', 'Tableau de bord')

@section('content')
{{-- Pas d'onglets ici : le menu latéral et la carte « Bilans » donnent déjà les mêmes liens. --}}
@include('committee._head', ['hideTabs' => true])

<div class="cd-guide-strip cd-noprint mb-3">
    <i class="fas fa-circle-question" aria-hidden="true"></i>
    <span class="me-auto">Première visite ou besoin d'un rappel ? Le mode d'emploi explique chaque page de l'espace, pas à pas.</span>
    <a href="{{ route('committee.guide') }}" class="btn btn-sm btn-outline-primary">Lire le mode d'emploi</a>
</div>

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

@php $depensesAValider = \App\Models\Spending::where('status', 'a_valider')->where('created_by', '!=', auth()->id())->count(); @endphp
@if ($depensesAValider)
    <div class="alert alert-info cd-noprint" role="status">
        <i class="fas fa-receipt me-1" aria-hidden="true"></i><strong>{{ $depensesAValider }} dépense(s) à valider</strong> ajoutée(s) par d'autres membres du comité.
        <a href="{{ route('committee.spending.index', ['statut' => 'a_valider']) }}" class="ms-1">Voir les dépenses</a>
    </div>
@endif
@if (\App\Models\Quote::canDecide(auth()->user()))
    @php $devisADecider = \App\Models\Quote::where('status', 'a_decider')->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', today()))->count(); @endphp
    @if ($devisADecider)
        <div class="alert alert-info cd-noprint" role="status">
            <i class="fas fa-file-signature me-1" aria-hidden="true"></i><strong>{{ $devisADecider }} devis à décider</strong> (acceptation par le bureau).
            <a href="{{ route('committee.treasury.quotes.index', ['statut' => 'a_decider']) }}" class="ms-1">Voir les devis</a>
        </div>
    @endif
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

{{-- Projets en cours (module Projets) --}}
@if ($work['projects']->isNotEmpty())
    @include('committee.projects._styles')
    <div class="cd-card mb-4" style="height: auto;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h2 class="mb-0"><i class="fas fa-diagram-project text-primary me-2" aria-hidden="true"></i>Projets en cours</h2>
            <a href="{{ route('committee.projects.index') }}" class="small cd-noprint">Tous les projets</a>
        </div>
        <div class="row g-3">
            @foreach ($work['projects'] as $p)
                <div class="col-md-6 col-xl-4">
                    <a href="{{ route('committee.projects.show', $p) }}" class="fw-semibold">{{ $p->title }}</a>
                    <div class="small text-muted mb-1">{{ $p->event_date ? $p->event_date->format('d/m/Y') : 'Date à fixer' }}</div>
                    @include('committee.projects._progress', ['p' => \App\Models\CommitteeProject::progressOf($p->tasks)])
                </div>
            @endforeach
        </div>
    </div>
@endif

{{-- Accès rapides : bilans, travail du comité, liens utiles, site public --}}
@php
    $C = \App\Http\Controllers\Committee\CommitteeController::class;
    $nav = [
        ['Bilans', 'fa-chart-column', '#e3f0f9', '#2f80b8', collect($C::PAGES)->except('dashboard')
            ->map(fn ($p, $key) => [$p[0], $p[1], route('committee.' . $key, ['saison' => $season]), '', false])->values()],
        ['Travail du comité', 'fa-people-roof', '#e6f4ec', '#157a5a', collect($C::WORK)
            ->filter(fn ($w, $route) => Route::has($route) && $route !== 'committee.hr.index') // déjà dans « Ressources humaines »
            ->map(fn ($w, $route) => [$w[0], $w[1], route($route), '', false])->values()],
        // Documents, factures, devis : trésorerie et documents du comité
        ['Documents, factures, devis…', 'fa-folder-open', '#e7f4f6', '#0f7c8c', collect([
            ['Trésorerie', 'fa-coins', 'committee.treasury.index'],
            ['Documents', 'fa-folder-open', 'committee.documents.index'],
            ['Dépenses', 'fa-receipt', 'committee.spending.index'],
            ['Recettes', 'fa-hand-holding-dollar', 'committee.treasury.receipts.index'],
            ['Devis', 'fa-file-signature', 'committee.treasury.quotes.index'],
        ])->filter(fn ($l) => Route::has($l[2]))->map(fn ($l) => [$l[0], $l[1], route($l[2]), '', false])->values()],
        // Ressources humaines : heures et simulations (accès RH), créneaux et calendrier du site public
        ['Ressources humaines', 'fa-user-clock', '#fde8ef', '#b0305c', collect([
            ['Heures des coachs', 'fa-user-clock', 'committee.hr.index', true],
            ['Simulations de saison', 'fa-calculator', 'committee.hr.simulations.index', true],
            ['Frais des coachs', 'fa-car-side', 'committee.expenses.index', false, false],
            ['Créneaux', 'fa-clock', 'schedule', false, true],
            ['Calendrier', 'fa-calendar-days', 'competitions.index', false, true],
        ])->filter(fn ($l) => Route::has($l[2]) && (! $l[3] || \App\Support\CoachHr::canViewAll(auth()->user())))
            ->map(fn ($l) => [$l[0], $l[1], route($l[2]), '', $l[4] ?? false])->values()],
        ['Liens utiles', 'fa-link', '#fff4dc', '#c27a00', collect($C::LINKS)->map(fn ($l) => [$l[0], $l[1], route($l[2]), '', true])],
        ['Site public', 'fa-globe', '#f1eaf7', '#7d3c98', collect([
            ['Modules du site', 'fa-table-cells', '#modules-du-site', '', false],
            ['Voir le site', 'fa-house', route('home'), 'cd-nav-btn--dark', true],
        ])],
    ];
@endphp
<div class="row g-3 mb-4 cd-noprint">
    @foreach ($nav as [$titre, $icone, $fond, $accent, $liens])
        <div class="col-lg-6">
            <section class="cd-nav-card" style="--nav-bg: {{ $fond }}; --nav-accent: {{ $accent }};" aria-labelledby="nav-{{ $loop->index }}">
                <h2 id="nav-{{ $loop->index }}"><i class="fas {{ $icone }} me-2" aria-hidden="true"></i>{{ $titre }}</h2>
                <div class="cd-nav">
                    @foreach ($liens as [$label, $icon, $url, $classe, $externe])
                        <a href="{{ $url }}" class="cd-nav-btn {{ $classe }}" @if ($externe) target="_blank" rel="noopener" @endif>
                            <i class="fas {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>@if ($externe)<span class="visually-hidden"> (nouvel onglet)</span>@endif
                        </a>
                    @endforeach
                </div>
                @if ($loop->first)
                    <p class="small text-muted mt-3 mb-0">
                        <i class="fas fa-shield-halved me-1" aria-hidden="true"></i>Aucune coordonnée d'adhérent (adresse, téléphone, e-mail) ni montant d'adhésion. Les noms figurent seulement sur « Liste des adhérents » et « Nageurs par compétition ».
                    </p>
                @endif
            </section>
        </div>
    @endforeach
</div>

<div class="cd-card mb-4" style="height: auto;">
    <h2><i class="fas fa-globe text-primary me-2" aria-hidden="true"></i>Contenus en ligne sur le site</h2>
    @include('committee._bars', ['items' => $data['content'], 'color' => '#24679a'])
</div>

<div class="cd-card" id="modules-du-site" style="height: auto;">
    <h2><i class="fas fa-arrow-up-right-from-square text-primary me-2" aria-hidden="true"></i>Les modules du site public</h2>
    @include('committee._modules')
</div>

{{-- Accès à l'espace : membres du comité et administrateurs, avec leurs droits --}}
@php $ok = '<i class="fas fa-check text-success" aria-hidden="true"></i><span class="visually-hidden">oui</span>'; $no = '<span class="text-muted" aria-hidden="true">—</span><span class="visually-hidden">non</span>'; @endphp
<div class="cd-card mt-4" id="acces-espace" style="height: auto;">
    <h2><i class="fas fa-user-lock text-primary me-2" aria-hidden="true"></i>Qui a accès à cet espace</h2>
    <p class="small text-muted">{{ $access->where('active', true)->count() }} compte(s) actif(s). Les accès et l'« Accès RH » sont donnés par un administrateur.</p>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-2 cd-table">
            <thead>
                <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">Fonction</th>
                    <th scope="col">Rôle sur le site</th>
                    <th scope="col" class="text-center">Bilans et travail du comité</th>
                    <th scope="col" class="text-center">Accès RH</th>
                    <th scope="col" class="text-center">Budget des dépenses</th>
                    <th scope="col" class="text-center">Administration</th>
                    <th scope="col">Accès depuis</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($access as $a)
                    <tr class="{{ $a['active'] ? '' : 'text-muted' }}">
                        <td class="fw-semibold">{{ $a['name'] }}@unless ($a['active'])<span class="badge text-bg-light border ms-1">compte inactif</span>@endunless</td>
                        <td>{{ $a['function'] }}</td>
                        <td class="small">{{ $a['role'] ?? '—' }}</td>
                        <td class="text-center">{!! $a['active'] ? $ok : $no !!}</td>
                        <td class="text-center">{!! $a['active'] && $a['hr'] ? $ok : $no !!}</td>
                        <td class="text-center">{!! $a['active'] && $a['budget'] ? $ok : $no !!}</td>
                        <td class="text-center">{!! $a['active'] && $a['admin'] ? $ok : $no !!}</td>
                        <td class="small">@if ($a['since']){{ $a['since']->format('d/m/Y') }}@if ($a['grantor'])<span class="d-block text-muted">par {{ $a['grantor'] }}</span>@endif @else <span class="text-muted">administrateur</span>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <ul class="small text-muted mb-0 ps-3">
        <li><strong>Bilans et travail du comité</strong> : tout l'espace (bilans, liste des adhérents, réunions, votes, projets, documents, dépenses, frais des coachs…).</li>
        <li><strong>Accès RH</strong> : heures des coachs et simulations de saison.</li>
        <li><strong>Budget des dépenses</strong> : fixer le budget par catégorie (président·e, trésorier·e, trésorier·e adjoint·e).</li>
        <li><strong>Administration</strong> : gestion des accès, types et catégories de dépenses, remboursement des frais des coachs, annulation d'un paiement.</li>
    </ul>
</div>
@endsection

@push('styles')
<style>
    .cd-guide-strip { display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; padding: .6rem .9rem; border-radius: .6rem; background: #eef5fb; border: 1px solid #cfe2f3; font-size: .9rem; }
    .cd-guide-strip > .fa-circle-question { color: #2f80b8; font-size: 1.1rem; }
</style>
@endpush
