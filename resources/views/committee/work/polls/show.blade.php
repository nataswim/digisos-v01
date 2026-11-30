@extends('layouts.committee')

@section('title', 'Vote : ' . $poll->question)

@section('content')
@include('committee.work._head', ['title' => $poll->question, 'icon' => 'fa-check-to-slot',
    'lead' => ($poll->isOpen() ? 'Vote ouvert jusqu\'au ' : 'Vote clos le ') . $poll->closes_at->format('d/m/Y à H:i') . ($poll->author ? ' · proposé par ' . $poll->author->display_name : '')])

@if ($poll->details)<div class="cd-card mb-4 cw-text" style="height: auto;">{{ $poll->details }}</div>@endif

<div class="row g-4">
    <div class="col-lg-6">
        <section class="cd-card" aria-labelledby="mon-vote">
            @if ($poll->isOpen())
                <h2 id="mon-vote">Mon vote</h2>
                <form method="POST" action="{{ route('committee.polls.vote', $poll) }}">
                    @csrf @method('PUT')
                    <fieldset>
                        <legend class="visually-hidden">{{ $poll->question }}</legend>
                        @foreach ($poll->options as $i => $label)
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="option" id="opt-{{ $i }}" value="{{ $i }}" required @checked($mine?->option === $i)>
                                <label class="form-check-label fw-semibold" for="opt-{{ $i }}">{{ $label }}</label>
                            </div>
                        @endforeach
                    </fieldset>
                    <button class="btn btn-danger mt-2">{{ $mine ? 'Changer mon vote' : 'Voter' }}</button>
                </form>
                <p class="small text-muted mt-3 mb-0">Vote nominatif : le choix de chacun sera visible par le comité à la clôture.</p>
            @else
                <h2 id="mon-vote">Résultat</h2>
                <ul class="list-unstyled cw-list mb-3">
                    @foreach ($results as $r)
                        <li>
                            <div class="d-flex justify-content-between"><span class="fw-semibold">{{ $r['label'] }}</span><span class="fw-bold">{{ $r['count'] }}</span></div>
                            @if ($r['voters'])<div class="small text-muted">{{ implode(', ', $r['voters']) }}</div>@endif
                        </li>
                    @endforeach
                </ul>
                @if ($poll->decision)
                    <p class="small mb-0"><i class="fas fa-gavel me-1" aria-hidden="true"></i>Inscrit au <a href="{{ route('committee.decisions.index') }}">registre des décisions</a> : {{ \App\Models\CommitteeDecision::RESULTS[$poll->decision->result] }}.</p>
                @else
                    <form method="POST" action="{{ route('committee.polls.decision', $poll) }}" class="cd-noprint">
                        @csrf
                        <button class="btn btn-sm btn-outline-primary"><i class="fas fa-gavel me-1" aria-hidden="true"></i>Inscrire au registre des décisions</button>
                    </form>
                @endif
            @endif
        </section>
    </div>
    <div class="col-lg-6">
        <section class="cd-card" aria-labelledby="participation">
            <h2 id="participation">Participation : {{ $voted->count() }} / {{ $members->count() }}</h2>
            <ul class="list-unstyled mb-3">
                @foreach ($members as $m)
                    <li class="small py-1">
                        @if ($voted->contains($m->id))
                            <i class="fas fa-check text-success me-1" aria-hidden="true"></i>{{ $m->display_name }} <span class="text-muted">a voté</span>
                        @else
                            <i class="far fa-clock text-muted me-1" aria-hidden="true"></i>{{ $m->display_name }} <span class="text-muted">n'a pas encore voté</span>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="d-flex flex-wrap gap-2 cd-noprint">
                @if ($poll->isOpen())
                    <form method="POST" action="{{ route('committee.polls.close', $poll) }}" onsubmit="return confirm('Clore le vote maintenant ?');">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm btn-outline-secondary">Clore maintenant</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('committee.polls.destroy', $poll) }}" onsubmit="return confirm('Supprimer ce vote ?');">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger">Supprimer</button>
                </form>
            </div>
        </section>
    </div>
</div>
@endsection
