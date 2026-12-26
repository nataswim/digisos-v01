@extends('layouts.member')

@section('title', $session->title)

@section('content')
<section class="py-4 py-md-5 bg-light">
    <div class="container-lg" style="max-width: 980px">
        <div class="tr-inline mb-3 d-print-none">
            <a href="{{ route('user.training.index', ['semaine' => $session->session_date->copy()->startOfWeek()->toDateString()]) }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Mes entraînements
            </a>
            <a href="{{ route('user.sessions.index') }}" class="btn btn-danger btn-sm"><i class="fas fa-list-check me-1" aria-hidden="true"></i>Mes séances</a>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="fas fa-print me-1" aria-hidden="true"></i>Imprimer</button>
            @if ($session->swimmers->isNotEmpty())
                <span class="small text-muted ms-auto">Pour : {{ $session->swimmers->map->full_name->join(', ') }}</span>
            @endif
        </div>

        @if (! $session->isSwim() && ! $session->hasSteps() && ! empty($session->items()))
            <a href="{{ route('user.training.run', $session) }}" class="btn btn-lg w-100 mb-4 d-print-none tr-run-btn">
                <i class="fas fa-play me-2" aria-hidden="true"></i>Lancer la séance
                <small class="d-block fw-normal">Un exercice à la fois, avec minuteur et bip</small>
            </a>
            @push('styles')<style>.tr-run-btn.btn { display: block; background: #12344d; color: #fff !important; font-weight: 800; border-radius: 12px; padding: .9rem 1rem; font-size: 1.25rem; } .tr-run-btn.btn:hover, .tr-run-btn.btn:focus { background: #0b2436; color: #efa425 !important; } .tr-run-btn small { display: block; color: #efa425; font-size: .85rem; font-weight: 500; }</style>@endpush
        @endif

        @include('training._detail', ['session' => $session, 'exercises' => $exercises])

        {{-- Séance faite ✓ : pour chaque nageur du compte visé par la séance --}}
        @php use App\Models\TrainingCompletion as TC; $faisable = ! $session->session_date->isAfter(today()); @endphp
        <section class="card border-0 shadow-sm mt-4 d-print-none" aria-labelledby="seance-faite">
            <div class="card-body p-4">
                <h2 id="seance-faite" class="h5 fw-bold mb-1"><i class="fas fa-circle-check text-success me-2" aria-hidden="true"></i>Séance faite ?</h2>
                <p class="small text-muted mb-3">Cochez quand la séance est faite et dites comment elle s'est passée : le coach le voit.</p>
                @foreach ($session->swimmers as $sw)
                    @php $done = $completions->get($sw->id); @endphp
                    <div class="border rounded p-3 mb-3 {{ $done ? 'bg-success-subtle border-success-subtle' : '' }}">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <strong>{{ $sw->first_name }}</strong>
                            @if ($done)
                                <span class="small"><span class="badge text-bg-success"><i class="fas fa-check me-1" aria-hidden="true"></i>Faite</span> le {{ $done->done_at->timezone('Europe/Paris')->format('d/m/Y') }}
                                    @if ($done->feeling)· <span title="{{ $done->feeling_label }}">{{ $done->feeling_emoji }} {{ $done->feeling_label }}</span>@endif</span>
                            @endif
                        </div>
                        @if (! $faisable)
                            <p class="small text-muted mb-0">Séance prévue le {{ $session->session_date->format('d/m/Y') }} : vous pourrez la cocher une fois faite.</p>
                        @else
                            <form method="POST" action="{{ route('user.training.complete', $session) }}">
                                @csrf
                                <input type="hidden" name="planning_swimmer_id" value="{{ $sw->id }}">
                                <fieldset class="mb-2">
                                    <legend class="small fw-semibold mb-1">Ressenti</legend>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach (TC::FEELINGS as $val => [$emoji, $label])
                                            <input type="radio" class="btn-check" name="feeling" id="f-{{ $sw->id }}-{{ $val }}" value="{{ $val }}" @checked($done?->feeling === $val)>
                                            <label class="btn btn-outline-secondary btn-sm" for="f-{{ $sw->id }}-{{ $val }}"><span aria-hidden="true">{{ $emoji }}</span> {{ $label }}</label>
                                        @endforeach
                                    </div>
                                </fieldset>
                                <label for="c-{{ $sw->id }}" class="small fw-semibold mb-1">Ressenti, difficulté, suggestion… <span class="fw-normal text-muted">(facultatif, lu par le coach)</span></label>
                                <textarea id="c-{{ $sw->id }}" name="comment" maxlength="500" rows="2" class="form-control form-control-sm mb-2" placeholder="Ex. : exercice 3 trop dur, gêne à l'épaule, j'ai aimé le gainage, envie de plus de cardio…">{{ $done?->comment }}</textarea>
                                <div class="d-flex flex-wrap gap-2">
                                    <button class="btn btn-success btn-sm"><i class="fas fa-check me-1" aria-hidden="true"></i>{{ $done ? 'Mettre à jour' : 'Séance faite' }}</button>
                                </div>
                            </form>
                            @if ($done)
                                <form method="POST" action="{{ route('user.training.uncomplete', [$session, $sw]) }}" class="mt-2">@csrf @method('DELETE')
                                    <button class="btn btn-link btn-sm p-0 text-muted">Pas encore faite (annuler)</button></form>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</section>
@endsection
