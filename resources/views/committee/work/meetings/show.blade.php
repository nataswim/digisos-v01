@extends('layouts.committee')

@section('title', $meeting->title)

@section('content')
@php use App\Models\CommitteeMeeting as M; @endphp
@include('committee.work._head', ['title' => $meeting->title, 'icon' => 'fa-people-roof',
    'lead' => ucfirst($meeting->starts_at->locale('fr')->translatedFormat('l j F Y \à H\hi')) . ($meeting->location ? ' · ' . $meeting->location : '')])

<div class="d-flex flex-wrap gap-2 align-items-center mb-4">
    <span class="cw-badge cw-badge--{{ $meeting->status }}">{{ M::STATUSES[$meeting->status] }}</span>
    @if ($meeting->visio_url)
        <a href="{{ $meeting->visio_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary cd-noprint"><i class="fas fa-video me-1" aria-hidden="true"></i>Rejoindre la visio<span class="visually-hidden"> (nouvel onglet)</span></a>
    @endif
    <span class="ms-auto d-flex gap-2 cd-noprint">
        <a href="{{ route('committee.meetings.edit', $meeting) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-pen me-1" aria-hidden="true"></i>Modifier</a>
        <form method="POST" action="{{ route('committee.meetings.destroy', $meeting) }}" onsubmit="return confirm('Supprimer cette réunion ?');">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1" aria-hidden="true"></i>Supprimer</button>
        </form>
    </span>
</div>

<div class="row g-4">
    {{-- Ordre du jour --}}
    <div class="col-lg-6">
        <section class="cd-card" aria-labelledby="odj">
            <h2 id="odj"><i class="fas fa-list-ol text-primary me-2" aria-hidden="true"></i>Ordre du jour</h2>
            @if ($meeting->agendaItems->isEmpty())
                <p class="text-muted small">Aucun point pour l'instant.</p>
            @else
                <ol class="ps-3 mb-3">
                    @foreach ($meeting->agendaItems as $item)
                        <li class="mb-2">
                            <div class="d-flex gap-2 align-items-start justify-content-between">
                                <div>
                                    <span class="fw-semibold">{{ $item->title }}</span>
                                    @if ($item->details)<div class="small cw-text text-muted">{{ $item->details }}</div>@endif
                                    @if ($item->proposer)<div class="small text-muted">Proposé par {{ $item->proposer->display_name }}</div>@endif
                                </div>
                                <div class="d-flex gap-1 cd-noprint">
                                    @foreach (['up' => 'fa-arrow-up', 'down' => 'fa-arrow-down'] as $dir => $ic)
                                        <form method="POST" action="{{ route('committee.meetings.agenda.move', [$meeting, $item]) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="direction" value="{{ $dir }}">
                                            <button class="btn btn-sm btn-light border py-0" title="{{ $dir === 'up' ? 'Monter' : 'Descendre' }}">
                                                <i class="fas {{ $ic }}" aria-hidden="true"></i><span class="visually-hidden">{{ $dir === 'up' ? 'Monter' : 'Descendre' }} : {{ $item->title }}</span>
                                            </button>
                                        </form>
                                    @endforeach
                                    <form method="POST" action="{{ route('committee.meetings.agenda.destroy', [$meeting, $item]) }}" onsubmit="return confirm('Retirer ce point ?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-light border py-0 text-danger" title="Retirer"><i class="fas fa-times" aria-hidden="true"></i><span class="visually-hidden">Retirer : {{ $item->title }}</span></button>
                                    </form>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
            <details class="cd-noprint">
                <summary class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Proposer un point</summary>
                <form method="POST" action="{{ route('committee.meetings.agenda.store', $meeting) }}" class="mt-2">
                    @csrf
                    <label for="agenda-title" class="form-label small fw-semibold mb-1">Point</label>
                    <input type="text" id="agenda-title" name="title" maxlength="200" required class="form-control form-control-sm mb-2">
                    <label for="agenda-details" class="form-label small fw-semibold mb-1">Précisions (facultatif)</label>
                    <textarea id="agenda-details" name="details" rows="2" class="form-control form-control-sm mb-2"></textarea>
                    <button class="btn btn-sm btn-primary">Ajouter</button>
                </form>
            </details>
        </section>
    </div>

    {{-- Présences et quorum --}}
    <div class="col-lg-6">
        <section class="cd-card" aria-labelledby="presences">
            <h2 id="presences"><i class="fas fa-user-check text-primary me-2" aria-hidden="true"></i>Présences</h2>
            <p class="small mb-3">
                <span class="cw-badge {{ $quorum['reached'] ? 'cw-badge--held' : 'cw-badge--late' }}">{{ $quorum['reached'] ? 'Quorum atteint' : 'Quorum non atteint' }}</span>
                {{ $quorum['present'] }} présent(s) + {{ $quorum['proxies'] }} pouvoir(s) = {{ $quorum['voices'] }} voix sur {{ $quorum['members'] }} membres
                (il en faut {{ $quorum['needed'] }}). {{ $quorum['members'] - $quorum['answered'] }} sans réponse.
            </p>
            <ul class="list-unstyled cw-list mb-0">
                @foreach ($members as $member)
                    @php $att = $attendances->get($member->id); @endphp
                    <li>
                        <form method="POST" action="{{ route('committee.meetings.attendance', $meeting) }}" class="d-flex flex-wrap gap-2 align-items-center cw-att">
                            @csrf @method('PUT')
                            <input type="hidden" name="user_id" value="{{ $member->id }}">
                            <span class="flex-grow-1" style="min-width: 10rem;">
                                <span class="fw-semibold">{{ $member->display_name }}</span>
                                <span class="small text-muted d-block">{{ $member->committee_function }}</span>
                            </span>
                            <label for="st-{{ $member->id }}" class="visually-hidden">Présence de {{ $member->display_name }}</label>
                            <select id="st-{{ $member->id }}" name="status" class="form-select form-select-sm" style="width: auto;">
                                <option value="" disabled @selected(! $att)>Sans réponse</option>
                                @foreach (M::ATTENDANCE as $k => $label)
                                    <option value="{{ $k }}" @selected($att?->status === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <label for="px-{{ $member->id }}" class="visually-hidden">Pouvoir donné à</label>
                            <select id="px-{{ $member->id }}" name="proxy_user_id" class="form-select form-select-sm" style="width: auto;">
                                <option value="">Pas de pouvoir</option>
                                @foreach ($members as $other)
                                    @continue($other->id === $member->id)
                                    <option value="{{ $other->id }}" @selected($att?->proxy_user_id === $other->id)>Pouvoir à {{ $other->display_name }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-sm btn-outline-primary cd-noprint">OK<span class="visually-hidden"> : {{ $member->display_name }}</span></button>
                        </form>
                    </li>
                @endforeach
            </ul>
            @if ($members->isEmpty())<p class="small text-muted mb-0">Aucun membre du comité n'est enregistré (Admin → Comité directeur).</p>@endif
        </section>
    </div>

    {{-- Compte rendu --}}
    <div class="col-12">
        <section class="cd-card" aria-labelledby="cr">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h2 id="cr" class="mb-0"><i class="fas fa-file-signature text-primary me-2" aria-hidden="true"></i>Compte rendu</h2>
                @if ($meeting->minutes)
                    <span class="cw-badge cw-badge--{{ $meeting->minutes_status }}">
                        {{ $meeting->minutes_status === 'validated' ? 'Validé le ' . $meeting->minutes_validated_at?->format('d/m/Y') : 'Brouillon' }}
                    </span>
                @endif
            </div>
            @if ($meeting->minutes_status === 'validated' && $meeting->minutes)
                <div class="cw-text border rounded p-3 bg-white mb-3">{{ $meeting->minutes }}</div>
            @endif
            <details class="cd-noprint" @if ($meeting->minutes_status !== 'validated') open @endif>
                <summary class="btn btn-sm btn-outline-secondary mb-2">{{ $meeting->minutes_status === 'validated' ? 'Modifier le compte rendu' : 'Rédiger le compte rendu' }}</summary>
                <form method="POST" action="{{ route('committee.meetings.minutes', $meeting) }}">
                    @csrf @method('PUT')
                    <label for="minutes" class="visually-hidden">Compte rendu</label>
                    <textarea id="minutes" name="minutes" rows="12" class="form-control mb-2" placeholder="Présents, points abordés, échanges, décisions, prochaines étapes…">{{ old('minutes', $meeting->minutes ?? $meeting->agendaItems->map(fn ($i, $n) => ($n + 1) . '. ' . $i->title . "\n")->implode("\n")) }}</textarea>
                    <div class="d-flex flex-wrap gap-2">
                        <button name="minutes_status" value="draft" class="btn btn-outline-primary">Enregistrer le brouillon</button>
                        <button name="minutes_status" value="validated" class="btn btn-success"><i class="fas fa-check me-1" aria-hidden="true"></i>Valider le compte rendu</button>
                    </div>
                </form>
            </details>
        </section>
    </div>

    {{-- Décisions de la réunion --}}
    <div class="col-lg-6">
        <section class="cd-card" aria-labelledby="dec">
            <h2 id="dec"><i class="fas fa-gavel text-primary me-2" aria-hidden="true"></i>Décisions</h2>
            <ul class="list-unstyled cw-list mb-3">
                @forelse ($meeting->decisions as $d)
                    <li>
                        <span class="cw-badge cw-badge--{{ $d->result }} me-1">{{ \App\Models\CommitteeDecision::RESULTS[$d->result] }}</span>
                        <span class="fw-semibold">{{ $d->title }}</span>
                        @if ($d->vote_label)<div class="small text-muted">{{ $d->vote_label }}</div>@endif
                        @if ($d->details)<div class="small cw-text">{{ $d->details }}</div>@endif
                    </li>
                @empty
                    <li class="small text-muted">Aucune décision enregistrée.</li>
                @endforelse
            </ul>
            <details class="cd-noprint">
                <summary class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter une décision</summary>
                <form method="POST" action="{{ route('committee.meetings.decisions.store', $meeting) }}" class="mt-2">
                    @csrf
                    @include('committee.work._decision-fields', ['prefix' => 'mdec'])
                    <button class="btn btn-sm btn-primary mt-2">Ajouter au registre</button>
                </form>
            </details>
        </section>
    </div>

    {{-- Actions de la réunion --}}
    <div class="col-lg-6">
        <section class="cd-card" aria-labelledby="act">
            <h2 id="act"><i class="fas fa-list-check text-primary me-2" aria-hidden="true"></i>Actions</h2>
            <ul class="list-unstyled cw-list mb-3">
                @forelse ($meeting->tasks as $task)
                    @include('committee.work._task-row', ['task' => $task, 'hideMeeting' => true])
                @empty
                    <li class="small text-muted">Aucune action.</li>
                @endforelse
            </ul>
            <details class="cd-noprint">
                <summary class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter une action</summary>
                <form method="POST" action="{{ route('committee.meetings.tasks.store', $meeting) }}" class="mt-2">
                    @csrf
                    @include('committee.work._task-fields', ['members' => $members, 'prefix' => 'mtask'])
                    <button class="btn btn-sm btn-primary mt-2">Ajouter</button>
                </form>
            </details>
        </section>
    </div>
</div>
@endsection
