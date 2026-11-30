@extends('layouts.committee')

@section('title', 'Réunions du comité')

@section('content')
@include('committee.work._head', ['title' => 'Réunions du comité', 'icon' => 'fa-people-roof', 'lead' => 'Calendrier, ordre du jour, présences et comptes rendus.'])

<div class="d-flex justify-content-end mb-3 cd-noprint">
    <a href="{{ route('committee.meetings.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Nouvelle réunion</a>
</div>

<div class="cd-card mb-4" style="height: auto;">
    <h2>Prochaines réunions</h2>
    @forelse ($upcoming as $m)
        @php $moi = $m->attendances->firstWhere('user_id', auth()->id()); @endphp
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 border-bottom">
            <div>
                <a href="{{ route('committee.meetings.show', $m) }}" class="fw-bold">{{ $m->title }}</a>
                <div class="small text-muted">
                    {{ ucfirst($m->starts_at->locale('fr')->translatedFormat('l j F Y \à H\hi')) }}
                    @if ($m->location) · {{ $m->location }}@endif
                    · {{ $m->agenda_items_count }} point(s) à l'ordre du jour
                </div>
            </div>
            <span class="cw-badge {{ $moi ? 'cw-badge--held' : 'cw-badge--doing' }}">
                {{ $moi ? 'Ma réponse : ' . \App\Models\CommitteeMeeting::ATTENDANCE[$moi->status] : 'Je n\'ai pas répondu' }}
            </span>
        </div>
    @empty
        <p class="text-muted small mb-0">Aucune réunion prévue.</p>
    @endforelse
</div>

<div class="cd-card" style="height: auto;">
    <h2>Réunions passées</h2>
    @if ($past->isEmpty())
        <p class="text-muted small mb-0">Aucune réunion passée.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 cd-table">
                <thead><tr><th scope="col">Date</th><th scope="col">Réunion</th><th scope="col">Statut</th><th scope="col">Compte rendu</th><th scope="col" class="text-end">Décisions</th><th scope="col" class="text-end">Actions</th></tr></thead>
                <tbody>
                    @foreach ($past as $m)
                        <tr>
                            <td class="text-nowrap">{{ $m->starts_at->format('d/m/Y') }}</td>
                            <td><a href="{{ route('committee.meetings.show', $m) }}">{{ $m->title }}</a></td>
                            <td><span class="cw-badge cw-badge--{{ $m->status }}">{{ \App\Models\CommitteeMeeting::STATUSES[$m->status] }}</span></td>
                            <td>
                                @if ($m->minutes)
                                    <span class="cw-badge cw-badge--{{ $m->minutes_status }}">{{ $m->minutes_status === 'validated' ? 'Validé' : 'Brouillon' }}</span>
                                @else
                                    <span class="small text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-end">{{ $m->decisions_count }}</td>
                            <td class="text-end">{{ $m->tasks_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $past->links() }}</div>
    @endif
</div>
@endsection
