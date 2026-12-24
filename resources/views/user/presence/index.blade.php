@extends('layouts.member')

@section('title', 'Mes statistiques')

@section('content')

<x-member.header
    title="Mes statistiques"
    icon="fa-chart-column"
    lead="Présences aux entraînements mois par mois, compétitions et accompagnements de la saison.">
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
                    <p class="text-muted mb-3">
                        Pour consulter les présences, demandez à l'entraîneur ou au secrétariat de rattacher votre enfant
                        (ou vous-même) à ce compte.
                    </p>
                    <a href="{{ route('user.messages.create', ['sujet' => "Demande d'information"]) }}" class="btn btn-primary">Demande d'information</a>
                </div>
            </div>
        @else
            <p class="text-muted mb-4">
                Saison {{ $season }}, du {{ $from->format('d/m/Y') }} au {{ $to->format('d/m/Y') }}.
                <strong>Séances prévues</strong> : séances ouvertes par les coachs sur les <a href="{{ route('user.presence-intents.index') }}">jours d'entraînement</a> du nageur.
                <strong>Taux</strong> : présences sur ses jours, quand l'appel a été fait. Une séance <strong>en plus</strong> est un bonus : elle ne fait jamais baisser le taux.
            </p>

            @foreach ($swimmers as $swimmer)
                @php
                    $d = $data[$swimmer->id];
                    $t = $d['total'];
                    $lignes = ($history->get($swimmer->id) ?? collect())->take(10);
                @endphp
                <section class="card border-0 shadow-sm mb-4" aria-labelledby="nageur-{{ $swimmer->id }}">
                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                            <div>
                                <h2 id="nageur-{{ $swimmer->id }}" class="h4 fw-bold mb-1">{{ $swimmer->full_name }}</h2>
                                <p class="text-muted mb-0">{{ $swimmer->groups->pluck('name')->join(', ') ?: 'Aucun groupe' }}</p>
                            </div>
                            <div class="text-end">
                                <div class="display-6 fw-bold text-primary">{{ $t['rate'] !== null ? $t['rate'] . ' %' : '—' }}</div>
                                <div class="small text-muted">de présence @if ($d['groupRate'] !== null)· moyenne du groupe {{ $d['groupRate'] }} %@endif</div>
                            </div>
                        </div>

                        <div class="row g-3 mb-4 text-center">
                            @foreach ([
                                ['Séances prévues', $t['offered'], 'text-primary'],
                                ['Présent', $t['present'], 'text-success'],
                                ['Absent prévenu', $t['excuse'], 'text-warning-emphasis'],
                                ['Absent non prévenu', $t['absent'], 'text-danger'],
                                ['En plus (bonus)', $t['extra'], 'text-info-emphasis'],
                            ] as [$label, $val, $color])
                                <div class="col-6 col-md"><div class="p-3 rounded bg-light h-100"><div class="h3 fw-bold mb-0 {{ $color }}">{{ $val }}</div><div class="small text-muted">{{ $label }}</div></div></div>
                            @endforeach
                        </div>
                        @if ($t['announced'] !== null)
                            <p class="small mb-3"><i class="fas fa-bell text-primary me-1" aria-hidden="true"></i>{{ $t['announced'] }} % des absences ont été <strong>prévenues à l'avance</strong> dans « Mes présences / absences ». Merci, cela aide les coachs !</p>
                        @endif

                        <h3 class="h6 fw-bold">Mois par mois</h3>
                        <div class="table-responsive mb-4">
                            <table class="table table-sm align-middle mb-0">
                                <caption class="visually-hidden">Présences par mois de {{ $swimmer->full_name }}</caption>
                                <thead><tr><th scope="col">Mois</th><th scope="col" class="text-center">Prévues</th><th scope="col" class="text-center">Présent</th><th scope="col" class="text-center">Absent prévenu</th><th scope="col" class="text-center">Non prévenu</th><th scope="col" style="width: 30%;">Taux</th></tr></thead>
                                <tbody>
                                    @foreach ($d['months'] as $m)
                                        <tr>
                                            <td>{{ $m['label'] }}</td>
                                            <td class="text-center">{{ $m['offered'] ?: '–' }}</td>
                                            <td class="text-center text-success fw-semibold">{{ $m['present'] ?: '–' }}@if ($m['extra']) <span class="small text-primary fw-normal">+{{ $m['extra'] }}</span>@endif</td>
                                            <td class="text-center">{{ $m['excuse'] ?: '–' }}</td>
                                            <td class="text-center text-danger">{{ $m['absent'] ?: '–' }}</td>
                                            <td>
                                                @if ($m['rate'] !== null)
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="progress flex-grow-1" style="height: .55rem;" role="progressbar" aria-label="{{ $m['label'] }} : {{ $m['rate'] }} %" aria-valuenow="{{ $m['rate'] }}" aria-valuemin="0" aria-valuemax="100">
                                                            <div class="progress-bar {{ $m['rate'] >= 80 ? 'bg-success' : ($m['rate'] >= 50 ? 'bg-info' : 'bg-warning') }}" style="width: {{ $m['rate'] }}%"></div>
                                                        </div>
                                                        <span class="small fw-semibold" style="min-width: 2.8rem;">{{ $m['rate'] }} %</span>
                                                    </div>
                                                @else
                                                    <span class="small text-muted">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @php $c = $d['competitions']; @endphp
                        <h3 class="h6 fw-bold"><i class="fas fa-trophy text-warning me-1" aria-hidden="true"></i>Compétitions de la saison</h3>
                        <div class="row g-3 mb-4 text-center">
                            @foreach ([['Convocations', $c['convoked'], 'text-primary'], ['Présent', $c['confirmed'], 'text-success'], ['Absent ou forfait', $c['absent'], 'text-secondary'], ['Réponse attendue', $c['pending'], 'text-warning-emphasis']] as [$label, $val, $color])
                                <div class="col-6 col-md-3"><div class="p-2 rounded border h-100"><div class="h4 fw-bold mb-0 {{ $color }}">{{ $val }}</div><div class="small text-muted">{{ $label }}</div></div></div>
                            @endforeach
                        </div>
                        @if ($c['pending'])<p class="small mt-n2 mb-4"><a href="{{ route('user.competitions.index') }}">Répondre aux convocations en attente</a></p>@endif

                        @if ($lignes->isNotEmpty())
                            <details>
                                <summary class="fw-semibold small" style="cursor: pointer;">Les 10 dernières séances</summary>
                                <div class="table-responsive mt-2">
                                    <table class="table table-sm align-middle mb-0">
                                        <thead><tr><th scope="col">Date</th><th scope="col">Séance</th><th scope="col">Présence</th></tr></thead>
                                        <tbody>
                                            @foreach ($lignes as $record)
                                                @php [$lettre, $couleur] = \App\Models\PresenceRecord::BADGES[$record->status] ?? ['?', 'secondary']; @endphp
                                                <tr>
                                                    <td class="text-nowrap">{{ $record->session->date->translatedFormat('D d/m') }}</td>
                                                    <td>{{ $record->session->label }} <span class="text-muted small">{{ $record->session->time_range }}</span></td>
                                                    <td><span class="badge bg-{{ $couleur }} {{ $couleur === 'warning' ? 'text-dark' : '' }}">{{ $record->status_label }}</span></td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        @endif
                    </div>
                </section>
            @endforeach

            {{-- Accompagnements en compétition (covoiturage) --}}
            <section class="card border-0 shadow-sm mb-4" aria-labelledby="accompagnements">
                <div class="card-body p-4">
                    <h2 id="accompagnements" class="h5 fw-bold mb-2"><i class="fas fa-car-side text-primary me-2" aria-hidden="true"></i>Vos accompagnements en compétition</h2>
                    @if ($accompanied->isEmpty())
                        <p class="text-muted mb-0">Pas encore d'accompagnement cette saison. Avec « Je l'emmène » dans <a href="{{ route('user.competitions.index') }}">Mes compétitions</a>, vous proposez des places dans votre voiture.</p>
                    @else
                        <p class="mb-3">Merci ! Vous avez accompagné des nageurs à <strong>{{ $accompanied->count() }} compétition(s)</strong> cette saison ({{ $accompanied->sum('passengers') }} place(s) offerte(s)).</p>
                        <ul class="small mb-0">
                            @foreach ($accompanied as $a)
                                <li>{{ $a['competition']?->starts_on?->format('d/m/Y') }} · {{ $a['competition']?->title }} — {{ $a['passengers'] }} nageur(s) emmené(s) ({{ implode(' et ', $a['legs']) }})</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>

            <p class="small text-muted">
                Une erreur ? Prévenez l'entraîneur du groupe ou faites une
                <a href="{{ route('user.messages.create', ['sujet' => "Demande d'information"]) }}">demande d'information</a>.
            </p>
        @endif
    </div>
</section>
@endsection
