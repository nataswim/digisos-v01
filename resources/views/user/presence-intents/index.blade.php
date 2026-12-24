@extends('layouts.member')

@section('title', 'Mes présences / absences')

@section('content')

<x-member.header
    title="Mes présences / absences"
    icon="fa-calendar-check"
    :dark="true"
    lead="Merci de préciser vos présences / absences aux 4 prochaines semaines. Vous pourrez les modifier par la suite en cas d'absence ou autre.">
    <a href="{{ route('user.dashboard') }}" class="btn btn-outline-light">
        <i class="fas fa-arrow-left me-2" aria-hidden="true"></i>Mon espace
    </a>
</x-member.header>

<section class="py-5 bg-light">
    <div class="container-lg">
        @if ($swimmers->isEmpty())
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 text-center">
                    <i class="fas fa-user-friends fa-2x text-primary mb-3" aria-hidden="true"></i>
                    <h2 class="h5 fw-bold">Aucun nageur rattaché à votre compte</h2>
                    <p class="text-muted mb-3">Demandez au secrétariat ou à l'entraîneur de rattacher votre enfant (ou vous-même) à ce compte.</p>
                    <a href="{{ route('contact') }}" class="btn btn-primary">Nous contacter</a>
                </div>
            </div>
        @else
            @if ($unanswered)
                <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center" role="status">
                    <i class="fas fa-bell" aria-hidden="true"></i>
                    <span><strong>{{ $unanswered }} séance(s) sans réponse</strong> dans les 4 prochaines semaines. Un clic sur « Présent » ou « Absent » aide les coachs à préparer la séance.</span>
                </div>
            @endif

            @foreach ($swimmers as $swimmer)
                @php $rows = $sessions->get($swimmer->id, collect()); @endphp
                <article class="card border-0 shadow-sm mb-4" aria-labelledby="nageur-{{ $swimmer->id }}">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h2 id="nageur-{{ $swimmer->id }}" class="h5 fw-bold mb-0">
                                <i class="fas fa-person-swimming text-primary me-2" aria-hidden="true"></i>{{ $swimmer->first_name }} {{ $swimmer->last_name }}
                                <span class="small text-muted fw-normal">· {{ $swimmer->groups->pluck('name')->implode(', ') ?: 'sans groupe' }}</span>
                            </h2>
                        </div>

                        {{-- Jours d'entraînement : dans un même groupe, chacun vient 1, 2… ou toutes les séances --}}
                        @php $periods = $days->get($swimmer->id, collect()); $todo = $periods->has('scolaire') && ! $periods['scolaire']['configured']; @endphp
                        @include('presence._training-days', ['swimmer' => $swimmer, 'periods' => $periods, 'todo' => $todo, 'action' => route('user.presence-intents.days', $swimmer->id), 'family' => true])

                        @if ($rows->isEmpty())
                            <p class="text-muted mb-3">Aucune séance prévue dans les {{ $horizon }} prochains jours.</p>
                        @else
                            <ul class="pi-list mb-3">
                                @foreach ($rows as $row)
                                    @include('user.presence-intents._session', ['swimmer' => $swimmer, 'row' => $row, 'reasons' => $reasons])
                                @endforeach
                            </ul>
                        @endif

                        @php $more = $extras->get($swimmer->id, collect()); @endphp
                        @if ($more->isNotEmpty())
                            <details class="border rounded p-3 bg-white mb-2">
                                <summary class="fw-semibold" style="cursor: pointer;">
                                    <i class="fas fa-plus text-primary me-1" aria-hidden="true"></i>Venir en plus sur un autre créneau ({{ $more->count() }} possible{{ $more->count() > 1 ? 's' : '' }})
                                </summary>
                                <p class="small text-muted mt-2 mb-2">Une séance en plus est un bonus : elle ne compte jamais comme une absence.</p>
                                <ul class="list-unstyled mb-0">
                                    @foreach ($more as $row)
                                        <li class="d-flex flex-wrap gap-2 align-items-center py-1 border-top">
                                            <span class="me-auto"><strong>{{ ucfirst($row['date']->locale('fr')->translatedFormat('l j F')) }}</strong> · {{ $row['slot']->time_range }} · {{ $row['slot']->group?->name }}</span>
                                            <form method="POST" action="{{ route('user.presence-intents.update') }}">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="swimmer" value="{{ $swimmer->id }}">
                                                <input type="hidden" name="slot" value="{{ $row['slot']->id }}">
                                                <input type="hidden" name="date" value="{{ $row['date']->toDateString() }}">
                                                <input type="hidden" name="status" value="present">
                                                <button type="submit" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Je viens<span class="visually-hidden"> le {{ $row['date']->format('d/m') }}</span></button>
                                            </form>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif

                        <details class="border rounded p-3 bg-white">
                            <summary class="fw-semibold" style="cursor: pointer;">
                                <i class="fas fa-calendar-xmark text-danger me-1" aria-hidden="true"></i>Absent sur une période (voyage, blessure…)
                            </summary>
                            <form method="POST" action="{{ route('user.presence-intents.range') }}" class="row g-2 align-items-end mt-2">
                                @csrf
                                <input type="hidden" name="swimmer" value="{{ $swimmer->id }}">
                                <div class="col-6 col-md-2">
                                    <label for="from-{{ $swimmer->id }}" class="form-label small fw-semibold mb-1">Du</label>
                                    <input type="date" id="from-{{ $swimmer->id }}" name="from" min="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label for="to-{{ $swimmer->id }}" class="form-label small fw-semibold mb-1">Au (inclus)</label>
                                    <input type="date" id="to-{{ $swimmer->id }}" name="to" min="{{ today()->toDateString() }}" max="{{ today()->addDays(\App\Support\TrainingCalendar::MAX_RANGE_DAYS)->toDateString() }}" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-md-2">
                                    <label for="reason-{{ $swimmer->id }}" class="form-label small fw-semibold mb-1">Motif</label>
                                    <select id="reason-{{ $swimmer->id }}" name="reason" class="form-select form-select-sm">
                                        <option value="">—</option>
                                        @foreach ($reasons as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="comment-{{ $swimmer->id }}" class="form-label small fw-semibold mb-1">Message (facultatif)</label>
                                    <input type="text" id="comment-{{ $swimmer->id }}" name="comment" maxlength="255" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-3 d-flex gap-2">
                                    <button type="submit" name="mode" value="absent" class="btn btn-danger btn-sm flex-fill">Noter absent</button>
                                    <button type="submit" name="mode" value="present" class="btn btn-outline-secondary btn-sm flex-fill" title="Annule les absences annoncées sur la période">Annuler</button>
                                </div>
                            </form>
                        </details>
                    </div>
                </article>
            @endforeach
        @endif
    </div>
</section>
@endsection

@push('styles')
@include('user.presence-intents._styles')
@endpush
