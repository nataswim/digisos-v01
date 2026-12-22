@extends('layouts.member')

@section('title', 'Mes entraînements')

@section('content')
<x-member.header
    title="Mes entraînements"
    icon="fa-person-swimming"
    lead="Les séances préparées par les entraîneurs : programme en bassin, préparation physique et séances à faire à la maison.">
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
                    <p class="text-muted mb-3">Pour recevoir les séances, demandez à l'entraîneur ou au secrétariat de rattacher votre enfant (ou vous-même) à ce compte.</p>
                    <a href="{{ route('contact') }}" class="btn btn-primary">Nous contacter</a>
                </div>
            </div>
        @else
            @if ($next)
                <a href="{{ route('user.training.show', $next) }}" class="card border-0 shadow-sm mb-4 text-decoration-none tr-next" style="border-left: 6px solid {{ $next->type_color }} !important">
                    <span class="card-body d-flex flex-wrap gap-3 justify-content-between">
                        <span>
                            <span class="small text-uppercase fw-bold text-muted d-block">Prochaine séance</span>
                            <span class="h5 fw-bold text-dark d-block mb-0">{{ $next->title }}</span>
                            <span class="text-muted">{{ $next->type_label }} · {{ $next->type === 'maison' ? 'avant le ' : '' }}{{ $next->session_date->translatedFormat('l j F') }}@if ($next->time_range) · {{ $next->time_range }}@endif</span>
                        </span>
                        <span class="btn btn-primary align-self-center">Voir la séance <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></span>
                    </span>
                </a>
            @endif

            {{-- Choix de l'affichage : semaine ou mois (mémorisé) --}}
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="btn-group" role="group" aria-label="Affichage">
                    <a href="{{ route('user.training.index', ['vue' => 'semaine']) }}" class="btn {{ $view === 'semaine' ? 'btn-primary' : 'btn-outline-primary' }}" @if ($view === 'semaine') aria-current="page" @endif><i class="fas fa-calendar-week me-1" aria-hidden="true"></i>Semaine</a>
                    <a href="{{ route('user.training.index', ['vue' => 'mois']) }}" class="btn {{ $view === 'mois' ? 'btn-primary' : 'btn-outline-primary' }}" @if ($view === 'mois') aria-current="page" @endif><i class="fas fa-calendar-days me-1" aria-hidden="true"></i>Mois</a>
                </div>
                <a href="{{ route('user.sessions.index') }}" class="btn btn-outline-dark"><i class="fas fa-list-check me-1" aria-hidden="true"></i>Mes séances (liste)</a>
            </div>

            @if ($view === 'mois')
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                    <h2 class="h4 fw-bold mb-0 text-capitalize">{{ $month->translatedFormat('F Y') }}</h2>
                    <nav class="btn-group" aria-label="Changer de mois">
                        <a href="{{ route('user.training.index', ['vue' => 'mois', 'mois' => $month->copy()->subMonth()->format('Y-m')]) }}" class="btn btn-outline-primary"><i class="fas fa-chevron-left" aria-hidden="true"></i><span class="visually-hidden">Mois précédent</span></a>
                        <a href="{{ route('user.training.index', ['vue' => 'mois']) }}" class="btn btn-outline-primary">Ce mois-ci</a>
                        <a href="{{ route('user.training.index', ['vue' => 'mois', 'mois' => $month->copy()->addMonth()->format('Y-m')]) }}" class="btn btn-outline-primary"><i class="fas fa-chevron-right" aria-hidden="true"></i><span class="visually-hidden">Mois suivant</span></a>
                    </nav>
                </div>

                {{-- Grand écran : grille du mois ; téléphone : liste des jours avec séance --}}
                <div class="tr-month" role="table" aria-label="Séances de {{ $month->translatedFormat('F Y') }}">
                    <div class="tr-month-row" role="row">
                        @foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $jn)<div class="tr-month-head" role="columnheader">{{ $jn }}</div>@endforeach
                    </div>
                    @foreach ($days->chunk(7) as $week)
                        <div class="tr-month-row" role="row">
                            @foreach ($week as $day)
                                @php $jour = $sessions->get($day->toDateString(), collect()); @endphp
                                <div role="cell" class="tr-month-cell {{ $day->month !== $month->month ? 'is-out' : '' }} {{ $day->isToday() ? 'is-today' : '' }}">
                                    <span class="tr-month-num">{{ $day->day }}</span>
                                    @foreach ($jour as $session)
                                        @php $fait = \App\Http\Controllers\User\MemberSessionController::allDone($session); @endphp
                                        <a href="{{ route('user.training.show', $session) }}" class="tr-chip" style="--type-color: {{ $session->type_color }}" title="{{ $session->type_label }} · {{ $session->title }}">
                                            <i class="fas {{ $session->type_icon }}" aria-hidden="true"></i> {{ \Illuminate\Support\Str::limit($session->title, 22) }}@if ($fait) <span aria-label="faite">✓</span>@endif
                                        </a>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
                <ol class="list-unstyled tr-week tr-month-list">
                    @php $joursAvec = $days->filter(fn ($d) => $d->month === $month->month && $sessions->has($d->toDateString())); @endphp
                    @forelse ($joursAvec as $day)
                        <li class="tr-day {{ $day->isToday() ? 'tr-day--today' : '' }}">
                            <div class="tr-day-name"><span class="fw-bold text-capitalize">{{ $day->translatedFormat('l j') }}</span></div>
                            <div class="tr-day-sessions">
                                @foreach ($sessions->get($day->toDateString()) as $session)
                                    <a href="{{ route('user.training.show', $session) }}" class="tr-session text-decoration-none" style="--type-color: {{ $session->type_color }}">
                                        <span class="tr-session-type"><i class="fas {{ $session->type_icon }}" aria-hidden="true"></i> {{ $session->type_label }}</span>
                                        <span class="fw-bold d-block text-dark">{{ $session->title }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </li>
                    @empty
                        <li class="text-muted">Aucune séance publiée ce mois-ci.</li>
                    @endforelse
                </ol>
            @else
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <h2 class="h4 fw-bold mb-0">Semaine du {{ $monday->translatedFormat('j F') }}</h2>
                <nav class="btn-group" aria-label="Changer de semaine">
                    <a href="{{ route('user.training.index', ['vue' => 'semaine', 'semaine' => $monday->copy()->subWeek()->toDateString()]) }}" class="btn btn-outline-primary"><i class="fas fa-chevron-left" aria-hidden="true"></i><span class="visually-hidden">Semaine précédente</span></a>
                    <a href="{{ route('user.training.index', ['vue' => 'semaine']) }}" class="btn btn-outline-primary">Cette semaine</a>
                    <a href="{{ route('user.training.index', ['vue' => 'semaine', 'semaine' => $monday->copy()->addWeek()->toDateString()]) }}" class="btn btn-outline-primary"><i class="fas fa-chevron-right" aria-hidden="true"></i><span class="visually-hidden">Semaine suivante</span></a>
                </nav>
            </div>

            <ol class="list-unstyled tr-week">
                @foreach ($days as $day)
                    @php $jour = $sessions->get($day->toDateString(), collect()); @endphp
                    <li class="tr-day {{ $day->isToday() ? 'tr-day--today' : '' }}">
                        <div class="tr-day-name">
                            <span class="fw-bold text-capitalize">{{ $day->translatedFormat('l') }}</span>
                            <span class="text-muted small">{{ $day->format('d/m') }}</span>
                            @if ($day->isToday())<span class="badge bg-primary">Aujourd'hui</span>@endif
                        </div>
                        <div class="tr-day-sessions">
                            @forelse ($jour as $session)
                                <a href="{{ route('user.training.show', $session) }}" class="tr-session text-decoration-none" style="--type-color: {{ $session->type_color }}">
                                    <span class="tr-session-type"><i class="fas {{ $session->type_icon }}" aria-hidden="true"></i> {{ $session->type_label }}</span>
                                    <span class="fw-bold d-block text-dark">{{ $session->title }}@if (\App\Http\Controllers\User\MemberSessionController::allDone($session)) <span class="badge text-bg-success">✓ faite</span>@endif</span>
                                    <span class="small text-muted">
                                        @if ($session->time_range){{ $session->time_range }}@endif
                                        @if ($session->volume_label) · {{ $session->volume_label }}@endif
                                        @if ($swimmers->count() > 1) · {{ $session->swimmers->pluck('first_name')->join(', ') }}@endif
                                    </span>
                                </a>
                            @empty
                                <span class="text-muted small">—</span>
                            @endforelse
                        </div>
                    </li>
                @endforeach
            </ol>
            @endif
        @endif
    </div>
</section>
@endsection

@push('styles')
<style>
    .tr-week { display: grid; gap: .5rem; }
    .tr-day { display: grid; grid-template-columns: 140px 1fr; gap: 1rem; padding: .75rem 1rem; background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,.05); }
    .tr-day--today { outline: 2px solid #0090D4; }
    .tr-day-name { display: flex; flex-direction: column; gap: .15rem; }
    .tr-day-sessions { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: .5rem; align-content: center; }
    .tr-session { display: block; padding: .6rem .8rem; border-radius: 10px; border-left: 5px solid var(--type-color); background: #F8FAFC; transition: background .15s; }
    .tr-session:hover, .tr-session:focus { background: #F0F9FF; }
    .tr-session-type { font-size: .75rem; font-weight: 700; text-transform: uppercase; color: var(--type-color); }
    /* Mois : grille sur grand écran, liste des jours avec séance sur téléphone */
    .tr-month { display: none; gap: 4px; }
    @media (min-width: 768px) { .tr-month { display: grid; } .tr-month-list { display: none !important; } }
    .tr-month-row { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; }
    .tr-month-head { text-align: center; font-size: .8rem; font-weight: 700; text-transform: uppercase; color: #5b6b7c; padding: .25rem 0; }
    .tr-month-cell { min-height: 96px; background: #fff; border-radius: 10px; padding: .35rem; box-shadow: 0 1px 3px rgba(0,0,0,.05); display: flex; flex-direction: column; gap: 3px; }
    .tr-month-cell.is-out { background: #f1f4f7; opacity: .7; }
    .tr-month-cell.is-today { outline: 2px solid #0090D4; }
    .tr-month-num { font-size: .8rem; font-weight: 700; color: #1d293d; }
    .tr-chip { display: block; font-size: .72rem; line-height: 1.25; padding: .2rem .35rem; border-radius: 6px; background: color-mix(in srgb, var(--type-color) 14%, #fff); border-left: 3px solid var(--type-color); color: #1d293d !important; text-decoration: none; overflow: hidden; }
    .tr-chip:hover, .tr-chip:focus { background: color-mix(in srgb, var(--type-color) 24%, #fff); color: #1d293d; }
    @media (max-width: 575.98px) { .tr-day { grid-template-columns: 1fr; gap: .5rem; } .tr-day-name { flex-direction: row; align-items: baseline; gap: .5rem; } }
</style>
@endpush
