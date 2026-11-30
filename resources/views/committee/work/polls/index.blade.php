@extends('layouts.committee')

@section('title', 'Votes en ligne')

@section('content')
@include('committee.work._head', ['title' => 'Votes en ligne', 'icon' => 'fa-check-to-slot', 'lead' => 'Pour décider entre deux réunions. Votes nominatifs : le vote de chacun est visible à la clôture.'])

<div class="d-flex justify-content-end mb-3 cd-noprint">
    <a href="{{ route('committee.polls.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Nouveau vote</a>
</div>

<div class="cd-card mb-4" style="height: auto;">
    <h2>Votes en cours</h2>
    @forelse ($open as $poll)
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 border-bottom">
            <div>
                <a href="{{ route('committee.polls.show', $poll) }}" class="fw-bold">{{ $poll->question }}</a>
                <div class="small text-muted">Clôture le {{ $poll->closes_at->format('d/m/Y à H:i') }} · {{ $poll->votes_count }} vote(s) sur {{ $members }} membres</div>
            </div>
            @if ($poll->votes->isNotEmpty())
                <span class="cw-badge cw-badge--held">J'ai voté : {{ $poll->options[$poll->votes->first()->option] ?? '' }}</span>
            @else
                <a href="{{ route('committee.polls.show', $poll) }}" class="btn btn-sm btn-danger">Voter</a>
            @endif
        </div>
    @empty
        <p class="text-muted small mb-0">Aucun vote en cours.</p>
    @endforelse
</div>

<div class="cd-card" style="height: auto;">
    <h2>Votes clos</h2>
    @forelse ($closed as $poll)
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 border-bottom">
            <div>
                <a href="{{ route('committee.polls.show', $poll) }}" class="fw-semibold">{{ $poll->question }}</a>
                <div class="small text-muted">Clos le {{ $poll->closes_at->format('d/m/Y') }} · {{ $poll->votes_count }} vote(s)</div>
            </div>
            @if ($poll->decision)<span class="cw-badge cw-badge--{{ $poll->decision->result }}">Au registre : {{ \App\Models\CommitteeDecision::RESULTS[$poll->decision->result] }}</span>@endif
        </div>
    @empty
        <p class="text-muted small mb-0">Aucun vote clos.</p>
    @endforelse
    <div class="mt-3">{{ $closed->links() }}</div>
</div>
@endsection
