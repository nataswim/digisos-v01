@extends('layouts.public')

@section('title', 'Ranking du club')
@section('meta_description', 'Ranking du Cercle des Nageurs du Bocage Bressuirais : classements du club saison par saison et meilleurs temps.')

@section('content')
@php
    use App\Models\ClubRanking as R;
    // Paramètres communs des filtres
    $p = fn (array $changes = []) => array_filter(array_merge(
        ['vue' => $view, 'saison' => $view === 'saison' ? $season : null, 'sexe' => $sex, 'bassin' => $pool, 'epreuve' => $event],
        $changes
    ), fn ($v) => $v !== null && $v !== '');
@endphp

<x-public.hero
    title="Ranking du club"
    eyebrow="Compétition"
    icon="fa-ranking-star"
    :video="false"
    lead="Les classements du club saison par saison, et les meilleurs temps de l'histoire du CNBB.">
</x-public.hero>

<section class="py-5 bg-light">
    <div class="container-lg">
        @include('club-rankings._tabs', ['current' => 'index'])

        @if ($seasons->isEmpty())
            <div class="alert alert-info" role="status">
                <i class="fas fa-info-circle me-2" aria-hidden="true"></i>Le ranking du club n'a pas encore été importé.
            </div>
        @else
            {{-- Filtres --}}
            <nav class="rk-filters card border-0 shadow-sm mb-4" aria-label="Choisir le classement à afficher">
                <div class="card-body">
                    <div class="rk-row">
                        <span class="rk-label">Affichage</span>
                        <div class="rk-chips">
                            <a href="{{ route('club-rankings.index', $p(['vue' => 'saison', 'saison' => $season, 'epreuve' => null])) }}"
                               class="rk-chip {{ $view === 'saison' ? 'is-active' : '' }}" @if ($view === 'saison') aria-current="page" @endif>
                                <i class="fas fa-calendar-alt me-1" aria-hidden="true"></i>Par saison
                            </a>
                            <a href="{{ route('club-rankings.index', $p(['vue' => 'historique', 'saison' => null, 'epreuve' => null])) }}"
                               class="rk-chip {{ $view === 'historique' ? 'is-active' : '' }}" @if ($view === 'historique') aria-current="page" @endif>
                                <i class="fas fa-trophy me-1" aria-hidden="true"></i>Tous les temps
                            </a>
                        </div>
                    </div>

                    @if ($view === 'saison')
                        <div class="rk-row">
                            <span class="rk-label">Saison</span>
                            <div class="rk-chips">
                                @foreach ($seasons as $s)
                                    <a href="{{ route('club-rankings.index', $p(['saison' => $s, 'epreuve' => null])) }}"
                                       class="rk-chip {{ $season === $s ? 'is-active' : '' }}" @if ($season === $s) aria-current="page" @endif>
                                        {{ R::seasonLabel($s) }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="rk-row">
                        <span class="rk-label">Nageurs</span>
                        <div class="rk-chips">
                            @foreach (R::SEXES as $code => $label)
                                <a href="{{ route('club-rankings.index', $p(['sexe' => $code, 'epreuve' => null])) }}"
                                   class="rk-chip {{ $sex === $code ? 'is-active' : '' }}" @if ($sex === $code) aria-current="page" @endif>
                                    {{ $label }}
                                </a>
                            @endforeach
                        </div>
                        <span class="rk-label ms-lg-3">Bassin</span>
                        <div class="rk-chips">
                            @foreach (R::POOLS as $code => $label)
                                <a href="{{ route('club-rankings.index', $p(['bassin' => $code, 'epreuve' => null])) }}"
                                   class="rk-chip {{ $pool === $code ? 'is-active' : '' }}" @if ($pool === $code) aria-current="page" @endif>
                                    <i class="fas fa-swimming-pool me-1" aria-hidden="true"></i>{{ $label }}
                                </a>
                            @endforeach
                        </div>
                    </div>

                    @if ($events->isNotEmpty())
                        <div class="rk-row mb-0">
                            <span class="rk-label">Épreuve</span>
                            <div class="rk-chips">
                                <a href="{{ route('club-rankings.index', $p(['epreuve' => null])) }}"
                                   class="rk-chip rk-chip--sm {{ $event ? '' : 'is-active' }}">Toutes</a>
                                @foreach ($events as $e)
                                    <a href="{{ route('club-rankings.index', $p(['epreuve' => $e])) }}"
                                       class="rk-chip rk-chip--sm {{ $event === $e ? 'is-active' : '' }}" @if ($event === $e) aria-current="page" @endif>{{ $e }}</a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </nav>

            <h2 class="h4 fw-bold mb-1">
                @if ($view === 'saison')
                    Saison {{ R::seasonLabel($season) }}
                @else
                    Meilleurs temps de l'histoire du club
                @endif
                · {{ R::SEXES[$sex] }} · bassin de {{ $pool }} m
            </h2>
            <p class="text-muted small mb-4">
                @if ($view === 'historique')
                    Meilleur temps de chaque nageur, toutes saisons confondues{{ $event ? '' : ' (les ' . $top . ' premiers ; choisissez une épreuve pour voir tout le classement)' }}.
                @else
                    Classement du club pour la saison, du plus rapide au plus lent.
                @endif
            </p>

            @forelse ($tables as $ev => $rows)
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 pt-3">
                        <h3 class="h5 fw-bold mb-0 rk-event"><span>{{ $ev }}</span> {{ R::SEXES[$sex] }}</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0 rk-table">
                            <caption class="visually-hidden">{{ $ev }} {{ R::SEXES[$sex] }}, bassin de {{ $pool }} m</caption>
                            <thead>
                                <tr>
                                    <th scope="col" class="text-center">Rang</th>
                                    <th scope="col">Nageur</th>
                                    <th scope="col" class="text-center">Année</th>
                                    <th scope="col" class="text-end">Temps</th>
                                    @if ($view === 'historique')<th scope="col">Saison</th>@endif
                                    <th scope="col">Lieu</th>
                                    <th scope="col">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <td class="text-center">
                                            <span class="rk-rank {{ $loop->iteration <= 3 ? 'rk-rank--' . $loop->iteration : '' }}">{{ $loop->iteration }}</span>
                                        </td>
                                        <td>
                                            @if ($full)
                                                <a href="{{ route('club-rankings.swimmer', $row->swimmer_params) }}" class="fw-semibold text-decoration-none">{{ $row->full_name }}</a>
                                            @else
                                                <span class="fw-semibold">{{ $row->public_name }}</span>
                                            @endif
                                            @if ($row->planning_swimmer_id && isset($performanceLinks[$row->planning_swimmer_id]))
                                                <a href="{{ $performanceLinks[$row->planning_swimmer_id] }}" class="ms-1 small text-success text-decoration-none" title="Voir ses performances">
                                                    <i class="fas fa-stopwatch" aria-hidden="true"></i><span class="visually-hidden">Voir les performances de {{ $row->full_name }}</span>
                                                </a>
                                            @endif
                                        </td>
                                        <td class="text-center text-muted">{{ $row->birth_year }}</td>
                                        <td class="text-end fw-bold font-monospace">{{ $row->time_label }}</td>
                                        @if ($view === 'historique')<td class="small">{{ R::seasonLabel($row->season) }}</td>@endif
                                        <td class="small">{{ $row->location }}</td>
                                        <td class="small text-muted">{{ $row->swum_on?->format('d/m/Y') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="alert alert-light border" role="status">Aucun classement pour ce choix.</div>
            @endforelse

            {{-- Nageurs classés par saison --}}
            @if ($perSeason->count() > 1)
                <div class="card border-0 shadow-sm mt-5">
                    <div class="card-body">
                        <h2 class="h6 fw-bold mb-3"><i class="fas fa-chart-column me-2 text-primary" aria-hidden="true"></i>Nageurs classés par saison</h2>
                        @php $max = max($perSeason->all()); @endphp
                        <ul class="list-unstyled mb-0 rk-bars">
                            @foreach ($perSeason as $s => $n)
                                <li>
                                    <span class="rk-bars-label">{{ R::seasonLabel($s) }}</span>
                                    <span class="rk-bars-bar" style="width: {{ max(4, round($n / $max * 100)) }}%;"></span>
                                    <span class="rk-bars-value">{{ $n }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        @endif

        <p class="small text-muted mt-4 mb-0">
            @guest
                Les nageurs sont affichés en « Prénom N. ». <a href="{{ route('login') }}">Connectez-vous</a> pour voir les noms complets et la fiche de chaque nageur.<br>
            @endguest
            Données issues des classements de la
            <a href="https://ffn.extranat.fr/webffn/nat_rankings.php" target="_blank" rel="noopener">FFN – extraNat<span class="visually-hidden"> (nouvel onglet)</span></a>,
            © FFN. Pour ne plus apparaître dans ce classement, <a href="{{ route('contact') }}">contactez le club</a>.
        </p>
    </div>
</section>
@endsection

@push('styles')
<meta name="robots" content="noindex, nofollow">
@include('club-rankings._styles')
@endpush
