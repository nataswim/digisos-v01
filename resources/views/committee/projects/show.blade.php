@extends('layouts.committee')

@section('title', $project->title)

@section('content')
@php
    use App\Models\CommitteeProject as P;
    use App\Models\CommitteeProjectTask as T;
    use App\Http\Controllers\Committee\ProjectController as PC;
@endphp
@include('committee.work._head', ['title' => $project->title, 'icon' => 'fa-diagram-project',
    'lead' => ($project->event_date ? ucfirst($project->event_date->locale('fr')->translatedFormat('l j F Y')) : 'Date à fixer') . ' · ' . P::STATUSES[$project->status]])
@include('committee.projects._styles')

<datalist id="pj-categories">@foreach ($categories as $c)<option value="{{ $c }}"></option>@endforeach</datalist>

<div class="d-flex flex-wrap gap-2 align-items-center mb-3 cd-noprint">
    <nav class="cd-tabs" aria-label="Rubriques du projet">
        @foreach (PC::TABS as $key => [$label, $icon])
            <a href="{{ route('committee.projects.show', [$project, 'onglet' => $key]) }}" class="cd-tab {{ $tab === $key ? 'is-active' : '' }}" @if ($tab === $key) aria-current="page" @endif>
                <i class="fas {{ $icon }} me-1" aria-hidden="true"></i>{{ $label }}
            </a>
        @endforeach
    </nav>
    <span class="ms-auto d-flex flex-wrap gap-2">
        <a href="{{ route('committee.projects.edit', $project) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-pen me-1" aria-hidden="true"></i>Modifier</a>
        <form method="POST" action="{{ route('committee.projects.duplicate', $project) }}" onsubmit="return confirm('Créer une copie de ce projet pour l\'année suivante ?');">
            @csrf
            <button class="btn btn-sm btn-outline-primary"><i class="fas fa-copy me-1" aria-hidden="true"></i>Dupliquer pour l'année suivante</button>
        </form>
        <form method="POST" action="{{ route('committee.projects.destroy', $project) }}" onsubmit="return confirm('Supprimer définitivement ce projet, ses tâches et son planning ?');">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash" aria-hidden="true"></i><span class="visually-hidden">Supprimer le projet</span></button>
        </form>
    </span>
</div>

{{-- ================================================================ TABLEAU DE BORD --}}
@if ($tab === 'bord')
    @if ($project->description)<div class="cd-card mb-4 cw-text" style="height: auto;">{{ $project->description }}</div>@endif

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="cd-card">
                <h2>Avancement global</h2>
                @include('committee.projects._progress', ['p' => $stats['global']])
                <div class="d-flex flex-wrap gap-3 mt-3 small">
                    <span><strong>{{ $stats['late']->count() }}</strong> en retard</span>
                    <span><strong>{{ $stats['soon']->count() }}</strong> à échéance dans 15 jours</span>
                    <span><strong>{{ $stats['highOpen'] }}</strong> priorité haute non terminée(s)</span>
                </div>
                @if ($project->slots->isNotEmpty())
                    <p class="small mt-2 mb-0">Bénévoles : <strong>{{ $stats['volunteersMin'] }}</strong> minimum sur {{ $project->slots->count() }} créneaux
                        @if ($stats['slotsShort'])· <span class="text-danger fw-semibold">{{ $stats['slotsShort'] }} créneau(x) incomplet(s)</span>@endif</p>
                @endif
            </div>
        </div>
        <div class="col-lg-6">
            <div class="cd-card">
                <h2>Par phase</h2>
                @forelse ($stats['byPhase'] as $ph)
                    <div class="mb-2"><div class="small fw-semibold">{{ $ph['title'] }}</div>@include('committee.projects._progress', ['p' => $ph])</div>
                @empty
                    <p class="small text-muted mb-0">Aucune phase.</p>
                @endforelse
            </div>
        </div>
        <div class="col-lg-6">
            <div class="cd-card">
                <h2 class="text-danger"><i class="fas fa-triangle-exclamation me-1" aria-hidden="true"></i>En retard</h2>
                @forelse ($stats['late'] as $t)
                    <div class="small mb-1"><a href="{{ route('committee.projects.show', [$project, 'onglet' => 'taches']) }}#tache-{{ $t->id }}">n° {{ $t->number }}</a> {{ \Illuminate\Support\Str::limit($t->description, 80) }} <span class="text-danger">({{ $t->due_on->format('d/m') }}{{ $t->responsible_label ? ' · ' . $t->responsible_label : '' }})</span></div>
                @empty
                    <p class="small text-muted mb-0">Aucune tâche en retard.</p>
                @endforelse
                <h2 class="mt-3"><i class="far fa-clock me-1 text-primary" aria-hidden="true"></i>Dans les 15 jours</h2>
                @forelse ($stats['soon'] as $t)
                    <div class="small mb-1"><a href="{{ route('committee.projects.show', [$project, 'onglet' => 'taches']) }}#tache-{{ $t->id }}">n° {{ $t->number }}</a> {{ \Illuminate\Support\Str::limit($t->description, 80) }} <span class="text-muted">({{ $t->due_on->format('d/m') }}{{ $t->responsible_label ? ' · ' . $t->responsible_label : '' }})</span></div>
                @empty
                    <p class="small text-muted mb-0">Rien à échéance.</p>
                @endforelse
            </div>
        </div>
        <div class="col-lg-6">
            <div class="cd-card">
                <h2>Tâches ouvertes par responsable</h2>
                @include('committee._bars', ['items' => $stats['byResponsible'], 'color' => '#7d3c98'])
            </div>
        </div>
        <div class="col-12">
            <div class="cd-card" style="height: auto;">
                <h2>Par catégorie</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 cd-table">
                        <thead><tr><th scope="col">Catégorie</th><th scope="col" class="text-end">Tâches</th><th scope="col" class="text-end">Terminées</th><th scope="col" class="text-end">En cours</th><th scope="col" class="text-end">À faire</th><th scope="col" style="width: 30%;">Avancement</th></tr></thead>
                        <tbody>
                            @foreach ($stats['byCategory'] as $cat => $p)
                                <tr>
                                    <td><a href="{{ route('committee.projects.show', [$project, 'onglet' => 'taches', 'categorie' => $cat === 'Sans catégorie' ? null : $cat]) }}">{{ $cat }}</a></td>
                                    <td class="text-end">{{ $p['total'] }}</td><td class="text-end">{{ $p['done'] }}</td><td class="text-end">{{ $p['doing'] }}</td><td class="text-end">{{ $p['todo'] }}</td>
                                    <td><div class="pj-progress"><div class="pj-progress-bar" style="width: {{ $p['percent'] }}%;"></div></div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- ================================================================ TÂCHES --}}
@if ($tab === 'taches')
    <div class="d-flex flex-wrap gap-2 mb-3 cd-noprint">
        <a href="{{ route('committee.projects.pdf', [$project, 'contenu' => 'taches']) }}" class="btn btn-sm btn-danger"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>PDF des tâches</a>
        <a href="{{ route('committee.projects.csv', [$project, 'contenu' => 'taches']) }}" class="btn btn-sm btn-success"><i class="fas fa-file-excel me-1" aria-hidden="true"></i>Export Excel (CSV)</a>
    </div>

    <form method="GET" class="d-flex flex-wrap gap-2 align-items-end mb-3 cd-noprint" aria-label="Filtrer les tâches">
        <input type="hidden" name="onglet" value="taches">
        <div><label for="f-st" class="form-label small fw-semibold mb-1">Statut</label>
            <select id="f-st" name="statut" class="form-select form-select-sm"><option value="">Tous</option><option value="ouvertes" @selected($filters['statut'] === 'ouvertes')>À faire + en cours</option>
                @foreach (T::STATUSES as $k => $l)<option value="{{ $k }}" @selected($filters['statut'] === $k)>{{ $l }}</option>@endforeach</select></div>
        <div><label for="f-pr" class="form-label small fw-semibold mb-1">Priorité</label>
            <select id="f-pr" name="priorite" class="form-select form-select-sm"><option value="">Toutes</option>@foreach (T::PRIORITIES as $k => $l)<option value="{{ $k }}" @selected($filters['priorite'] === $k)>{{ $l }}</option>@endforeach</select></div>
        <div><label for="f-cat" class="form-label small fw-semibold mb-1">Catégorie</label>
            <select id="f-cat" name="categorie" class="form-select form-select-sm"><option value="">Toutes</option>@foreach ($categories as $c)<option value="{{ $c }}" @selected($filters['categorie'] === $c)>{{ $c }}</option>@endforeach</select></div>
        <div><label for="f-resp" class="form-label small fw-semibold mb-1">Responsable</label>
            <select id="f-resp" name="responsable" class="form-select form-select-sm"><option value="">Tous</option>@foreach ($responsibles as $r)<option value="{{ $r }}" @selected($filters['responsable'] === $r)>{{ $r }}</option>@endforeach</select></div>
        <button class="btn btn-sm btn-outline-primary">Filtrer</button>
        @if (array_filter($filters))<a href="{{ route('committee.projects.show', [$project, 'onglet' => 'taches']) }}" class="btn btn-sm btn-link">Tout afficher</a>@endif
    </form>

    @foreach ($byPhase as $block)
        @php $ph = $block['phase']; @endphp
        @continue(! $ph && $block['tasks']->isEmpty())
        <div class="pj-phase d-flex flex-wrap gap-2 align-items-center">
            <div class="flex-grow-1">
                <h3>{{ $ph?->title ?? 'Sans phase' }}</h3>
                @if ($ph?->description)<p>{{ $ph->description }}</p>@endif
            </div>
            @if ($ph)
                <div class="d-flex gap-1 cd-noprint">
                    @foreach (['up' => 'fa-arrow-up', 'down' => 'fa-arrow-down'] as $dir => $ic)
                        <form method="POST" action="{{ route('committee.projects.phases.move', [$project, $ph]) }}">@csrf @method('PATCH')<input type="hidden" name="direction" value="{{ $dir }}">
                            <button class="btn btn-sm btn-light py-0" title="{{ $dir === 'up' ? 'Monter' : 'Descendre' }}"><i class="fas {{ $ic }}" aria-hidden="true"></i><span class="visually-hidden">{{ $dir === 'up' ? 'Monter' : 'Descendre' }} la phase {{ $ph->title }}</span></button></form>
                    @endforeach
                    <details>
                        <summary class="btn btn-sm btn-light py-0">Modifier<span class="visually-hidden"> la phase {{ $ph->title }}</span></summary>
                        <form method="POST" action="{{ route('committee.projects.phases.update', [$project, $ph]) }}" class="bg-white text-dark p-2 rounded mt-1" style="min-width: 18rem;">
                            @csrf @method('PUT')
                            <label for="ph{{ $ph->id }}t" class="form-label small fw-semibold mb-1">Titre</label><input type="text" id="ph{{ $ph->id }}t" name="title" value="{{ $ph->title }}" maxlength="200" required class="form-control form-control-sm mb-1">
                            <label for="ph{{ $ph->id }}d" class="form-label small fw-semibold mb-1">Explication</label><input type="text" id="ph{{ $ph->id }}d" name="description" value="{{ $ph->description }}" maxlength="500" class="form-control form-control-sm mb-2">
                            <div class="d-flex gap-2"><button class="btn btn-sm btn-primary">OK</button><button form="delph{{ $ph->id }}" class="btn btn-sm btn-outline-danger">Supprimer la phase</button></div>
                        </form>
                        <form id="delph{{ $ph->id }}" method="POST" action="{{ route('committee.projects.phases.destroy', [$project, $ph]) }}" onsubmit="return confirm('Supprimer cette phase ? Ses tâches restent, sans phase.');">@csrf @method('DELETE')</form>
                    </details>
                </div>
            @endif
        </div>

        @forelse ($block['tasks'] as $t)
            <article id="tache-{{ $t->id }}" class="pj-task pj-task--{{ $t->status }} {{ $t->isLate() ? 'pj-task--late' : '' }}">
                <div class="d-flex flex-wrap gap-2 align-items-start">
                    <span class="fw-bold text-muted" style="min-width: 2.2rem;">n° {{ $t->number }}</span>
                    <div class="flex-grow-1" style="min-width: 15rem;">
                        <div class="d-flex flex-wrap gap-2 align-items-center mb-1">
                            <span class="pj-prio pj-prio--{{ $t->priority }}">{{ T::PRIORITIES[$t->priority] }}</span>
                            @if ($t->category)<span class="small fw-semibold text-primary">{{ $t->category }}</span>@endif
                            @if ($t->isLate())<span class="cw-badge cw-badge--late">En retard</span>@endif
                        </div>
                        <div class="cw-text {{ $t->status === 'annule' ? 'text-decoration-line-through' : '' }}">{{ $t->description }}</div>
                        <div class="pj-meta mt-1">
                            @if ($t->responsible_label)<span><i class="fas fa-user me-1" aria-hidden="true"></i>{{ $t->responsible_label }}</span>@endif
                            @if ($t->people_needed)<span>{{ $t->people_needed }} pers. requise(s)</span>@endif
                            @if ($t->helpers)<span><i class="fas fa-people-group me-1" aria-hidden="true"></i>{{ $t->helpers }}</span>@endif
                            @if ($t->due_on)<span><i class="far fa-calendar me-1" aria-hidden="true"></i>avant le {{ $t->due_on->format('d/m/Y') }}</span>@endif
                            @if ($t->status === 'termine')<span class="text-success">Fait{{ $t->done_on ? ' le ' . $t->done_on->format('d/m/Y') : '' }}{{ $t->done_by ? ' par ' . $t->done_by : '' }}</span>@endif
                        </div>
                        @if ($t->comment)<div class="small mt-1"><strong>Commentaire :</strong> <span class="cw-text">{{ $t->comment }}</span></div>@endif
                        @if ($t->notes)<div class="small mt-1 text-muted"><strong>Notes :</strong> <span class="cw-text">{{ $t->notes }}</span></div>@endif
                    </div>
                    <div class="d-flex flex-wrap gap-1 align-items-center">
                        <span class="pj-status pj-status--{{ $t->status }}">{{ T::STATUSES[$t->status] }}</span>
                        <form method="POST" action="{{ route('committee.projects.tasks.status', [$project, $t]) }}" class="d-flex gap-1 cd-noprint">
                            @csrf @method('PATCH')
                            @foreach (T::STATUSES as $k => $l)
                                @continue($k === $t->status)
                                <button name="status" value="{{ $k }}" class="btn btn-sm btn-outline-secondary py-0">{{ $l }}<span class="visually-hidden"> : tâche n° {{ $t->number }}</span></button>
                            @endforeach
                        </form>
                        <a href="{{ route('committee.projects.tasks.edit', [$project, $t]) }}" class="btn btn-sm btn-link py-0 cd-noprint">Modifier<span class="visually-hidden"> la tâche n° {{ $t->number }}</span></a>
                    </div>
                </div>
            </article>
        @empty
            <p class="small text-muted">Aucune tâche{{ array_filter($filters) ? ' pour ces filtres' : '' }}.</p>
        @endforelse

        @if ($ph && ! array_filter($filters))
            <details class="mb-3 cd-noprint">
                <summary class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter une tâche à « {{ \Illuminate\Support\Str::limit($ph->title, 40) }} »</summary>
                <form method="POST" action="{{ route('committee.projects.tasks.store', $project) }}" class="cd-card mt-2" style="height: auto;">
                    @csrf
                    @include('committee.projects._task-fields', ['p' => 'nt' . $ph->id, 'phaseId' => $ph->id])
                    <button class="btn btn-sm btn-primary mt-2">Ajouter la tâche</button>
                </form>
            </details>
        @endif
    @endforeach

    <div class="cd-card mt-4 cd-noprint" style="height: auto;">
        <h2>Ajouter une phase</h2>
        <form method="POST" action="{{ route('committee.projects.phases.store', $project) }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-4"><label for="np-t" class="form-label small fw-semibold mb-1">Titre</label><input type="text" id="np-t" name="title" maxlength="200" required class="form-control form-control-sm" placeholder="Ex. : 3 semaines avant"></div>
            <div class="col-md-6"><label for="np-d" class="form-label small fw-semibold mb-1">Explication (facultatif)</label><input type="text" id="np-d" name="description" maxlength="500" class="form-control form-control-sm" placeholder="Ex. : actions à engager tôt (réservations, budget…)"></div>
            <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Ajouter</button></div>
        </form>
        @if ($project->phases->isEmpty())
            <details class="mt-3">
                <summary class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter une tâche sans phase</summary>
                <form method="POST" action="{{ route('committee.projects.tasks.store', $project) }}" class="mt-2">
                    @csrf
                    @include('committee.projects._task-fields', ['p' => 'nt0'])
                    <button class="btn btn-sm btn-primary mt-2">Ajouter la tâche</button>
                </form>
            </details>
        @endif
    </div>
@endif

{{-- ================================================================ BÉNÉVOLES --}}
@if ($tab === 'benevoles')
    <div class="d-flex flex-wrap gap-2 mb-3 cd-noprint">
        <a href="{{ route('committee.projects.pdf', [$project, 'contenu' => 'benevoles']) }}" class="btn btn-sm btn-danger"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>PDF du planning</a>
        <a href="{{ route('committee.projects.csv', [$project, 'contenu' => 'benevoles']) }}" class="btn btn-sm btn-success"><i class="fas fa-file-excel me-1" aria-hidden="true"></i>Export Excel (CSV)</a>
    </div>

    <div class="cd-card mb-4" style="height: auto;">
        <h2>Planning d'affectation des bénévoles</h2>
        @if ($project->slots->isEmpty())
            <p class="text-muted small mb-0">Aucun créneau.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 cd-table">
                    <thead><tr><th scope="col">N°</th><th scope="col">Jour / moment</th><th scope="col">Horaire</th><th scope="col">Tâche</th><th scope="col">Requis</th><th scope="col" class="text-end">Nb mini</th><th scope="col">Bénévole(s) affecté(s)</th><th scope="col">Remarques</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($project->slots as $s)
                            @php $names = $s->volunteerNames(); @endphp
                            <tr class="{{ $s->isShort() ? 'pj-slot-short' : '' }}">
                                <td>{{ $s->number }}</td>
                                <td>{{ $s->day }}</td>
                                <td class="small">{{ $s->schedule }}</td>
                                <td class="fw-semibold">{{ $s->task }}</td>
                                <td class="small">{{ $s->required }}</td>
                                <td class="text-end">{{ $s->min_count }}</td>
                                <td class="small">
                                    {{ implode(', ', $names) ?: '—' }}
                                    @if ($s->isShort())<div class="text-danger fw-semibold">Il manque {{ $s->min_count - count($names) }} bénévole(s)</div>@endif
                                </td>
                                <td class="small cw-text">{{ $s->remarks }}</td>
                                <td class="cd-noprint"><a href="{{ route('committee.projects.slots.edit', [$project, $s]) }}" class="btn btn-sm btn-link py-0">Modifier<span class="visually-hidden"> le créneau n° {{ $s->number }}</span></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr class="fw-bold"><td colspan="5">Total minimum de bénévoles nécessaires</td><td class="text-end">{{ $stats['volunteersMin'] }}</td><td colspan="3">{{ $stats['slotsShort'] ? $stats['slotsShort'] . ' créneau(x) incomplet(s)' : 'Tous les créneaux sont complets' }}</td></tr></tfoot>
                </table>
            </div>
        @endif
    </div>

    <div class="cd-card cd-noprint" style="height: auto;">
        <h2>Ajouter un créneau</h2>
        <form method="POST" action="{{ route('committee.projects.slots.store', $project) }}">
            @csrf
            @include('committee.projects._slot-fields', ['p' => 'ns'])
            <button class="btn btn-sm btn-primary mt-2">Ajouter</button>
        </form>
    </div>
@endif
@endsection
