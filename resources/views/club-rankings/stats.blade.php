@extends('layouts.public')

@section('title', 'Ranking du club — statistiques')
@section('meta_description', 'Statistiques du ranking du Cercle des Nageurs du Bocage Bressuirais : performances classées, nageurs les plus présents et podiums du club.')

@section('content')
@php
    use App\Models\ClubRanking as R;
    $p = fn (array $changes = []) => array_filter(array_merge(['saison' => $season, 'sexe' => $sex, 'bassin' => $pool], $changes), fn ($v) => $v !== null && $v !== '');
    $name = fn ($row) => $row->displayName($full);
@endphp

<x-public.hero
    title="Ranking du club"
    eyebrow="Compétition"
    icon="fa-ranking-star"
    :video="false"
    lead="Les chiffres du ranking : performances classées, nageurs les plus présents et podiums du club.">
</x-public.hero>

<section class="py-5 bg-light">
    <div class="container-lg">
        @include('club-rankings._tabs', ['current' => 'stats'])

        @if ($seasons->isEmpty())
            <div class="alert alert-info" role="status">Le ranking du club n'a pas encore été importé.</div>
        @else
            {{-- Filtres --}}
            <nav class="rk-filters card border-0 shadow-sm mb-4" aria-label="Filtrer les statistiques">
                <div class="card-body">
                    <div class="rk-row">
                        <span class="rk-label">Saison</span>
                        <div class="rk-chips">
                            <a href="{{ route('club-rankings.stats', $p(['saison' => null])) }}" class="rk-chip {{ $season ? '' : 'is-active' }}" @unless ($season) aria-current="page" @endunless>Toutes</a>
                            @foreach ($seasons as $s)
                                <a href="{{ route('club-rankings.stats', $p(['saison' => $s])) }}" class="rk-chip {{ $season === $s ? 'is-active' : '' }}" @if ($season === $s) aria-current="page" @endif>{{ R::seasonLabel($s) }}</a>
                            @endforeach
                        </div>
                    </div>
                    <div class="rk-row mb-0">
                        <span class="rk-label">Nageurs</span>
                        <div class="rk-chips">
                            <a href="{{ route('club-rankings.stats', $p(['sexe' => null])) }}" class="rk-chip {{ $sex ? '' : 'is-active' }}">Tous</a>
                            @foreach (R::SEXES as $code => $label)
                                <a href="{{ route('club-rankings.stats', $p(['sexe' => $code])) }}" class="rk-chip {{ $sex === $code ? 'is-active' : '' }}" @if ($sex === $code) aria-current="page" @endif>{{ $label }}</a>
                            @endforeach
                        </div>
                        <span class="rk-label ms-lg-3">Bassin</span>
                        <div class="rk-chips">
                            <a href="{{ route('club-rankings.stats', $p(['bassin' => null])) }}" class="rk-chip {{ $pool ? '' : 'is-active' }}">Tous</a>
                            @foreach (R::POOLS as $code => $label)
                                <a href="{{ route('club-rankings.stats', $p(['bassin' => $code])) }}" class="rk-chip {{ $pool === $code ? 'is-active' : '' }}" @if ($pool === $code) aria-current="page" @endif>{{ $label }}</a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </nav>

            {{-- Chiffres --}}
            <div class="row g-3 mb-4">
                @foreach ([
                    ['Performances classées', $totals['performances'], '#2f80b8', collect(R::POOLS)->map(fn ($l, $k) => $l . ' : ' . $totals['byPool'][$k])->implode(' · ')],
                    ['Nageurs classés', $totals['swimmers'], '#157a5a', collect(R::SEXES)->map(fn ($l, $k) => $l . ' : ' . $totals['bySex'][$k] . ' perf.')->implode(' · ')],
                    ['Places sur le podium', $totals['podiums'], '#b8860b', 'rangs 1, 2 et 3 du classement du club'],
                    ['Épreuves · saisons', $totals['events'] . ' · ' . $totals['seasons'], '#7d3c98', 'épreuves différentes, saisons'],
                ] as [$label, $value, $color, $note])
                    <div class="col-sm-6 col-xl-3">
                        <div class="rk-kpi" style="--k: {{ $color }}">
                            <div class="rk-kpi-label">{{ $label }}</div>
                            <div class="rk-kpi-value">{{ $value }}</div>
                            <div class="rk-kpi-note">{{ $note }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="row g-4">
                {{-- Le plus de performances --}}
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h2 class="h5 fw-bold mb-1">Les plus présents au ranking</h2>
                            <p class="small text-muted mb-3">Les {{ $top }} nageurs ayant le plus de performances classées.</p>
                            @if ($mostPerformances->isEmpty())
                                <p class="text-muted mb-0">Aucune performance pour ce choix.</p>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-0 rk-table">
                                        <thead><tr><th scope="col" class="text-center">#</th><th scope="col">Nageur</th><th scope="col" class="text-end">Perf.</th><th scope="col" class="text-end">Épreuves</th><th scope="col" class="text-end">Saisons</th></tr></thead>
                                        <tbody>
                                            @foreach ($mostPerformances as $s)
                                                <tr>
                                                    <td class="text-center"><span class="rk-rank {{ $loop->iteration <= 3 ? 'rk-rank--' . $loop->iteration : '' }}">{{ $loop->iteration }}</span></td>
                                                    <td>
                                                        @if ($full)<a href="{{ route('club-rankings.swimmer', $s['row']->swimmer_params) }}" class="fw-semibold text-decoration-none">{{ $name($s['row']) }}</a>
                                                        @else<span class="fw-semibold">{{ $name($s['row']) }}</span>@endif
                                                        <span class="small text-muted">{{ $s['row']->birth_year }}</span>
                                                    </td>
                                                    <td class="text-end fw-bold">{{ $s['performances'] }}</td>
                                                    <td class="text-end">{{ $s['events'] }}</td>
                                                    <td class="text-end">{{ $s['seasons'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Podiums --}}
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h2 class="h5 fw-bold mb-1">Les podiums du ranking</h2>
                            <p class="small text-muted mb-3">Nombre de fois classé 1<sup>er</sup>, 2<sup>e</sup> et 3<sup>e</sup> du club sur une épreuve et une saison. Les {{ $top }} premiers.</p>
                            @if ($podiums->isEmpty())
                                <p class="text-muted mb-0">Aucun podium pour ce choix.</p>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-0 rk-table">
                                        <thead>
                                            <tr>
                                                <th scope="col" class="text-center">#</th><th scope="col">Nageur</th>
                                                <th scope="col" class="text-center"><span class="rk-medal rk-medal--1" title="1re place">1</span><span class="visually-hidden">1re place</span></th>
                                                <th scope="col" class="text-center"><span class="rk-medal rk-medal--2" title="2e place">2</span><span class="visually-hidden">2e place</span></th>
                                                <th scope="col" class="text-center"><span class="rk-medal rk-medal--3" title="3e place">3</span><span class="visually-hidden">3e place</span></th>
                                                <th scope="col" class="text-end">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($podiums as $s)
                                                <tr>
                                                    <td class="text-center"><span class="rk-rank {{ $loop->iteration <= 3 ? 'rk-rank--' . $loop->iteration : '' }}">{{ $loop->iteration }}</span></td>
                                                    <td>
                                                        @if ($full)<a href="{{ route('club-rankings.swimmer', $s['row']->swimmer_params) }}" class="fw-semibold text-decoration-none">{{ $name($s['row']) }}</a>
                                                        @else<span class="fw-semibold">{{ $name($s['row']) }}</span>@endif
                                                        <span class="small text-muted">{{ $s['row']->birth_year }}</span>
                                                    </td>
                                                    <td class="text-center fw-bold">{{ $s['gold'] ?: '–' }}</td>
                                                    <td class="text-center fw-bold">{{ $s['silver'] ?: '–' }}</td>
                                                    <td class="text-center fw-bold">{{ $s['bronze'] ?: '–' }}</td>
                                                    <td class="text-end">{{ $s['gold'] + $s['silver'] + $s['bronze'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Performances par saison --}}
            @if (! $season && $perSeason->count() > 1)
                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-body">
                        <h2 class="h6 fw-bold mb-3">Performances classées par saison</h2>
                        @php $max = max($perSeason->all()); @endphp
                        <ul class="list-unstyled mb-0 rk-bars">
                            @foreach ($perSeason as $s => $n)
                                <li>
                                    <a href="{{ route('club-rankings.stats', $p(['saison' => $s])) }}" class="rk-bars-label">{{ R::seasonLabel($s) }}</a>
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
<style>
    .rk-kpi { --k: #2f80b8; background: #fff; border-radius: 12px; padding: .9rem 1rem; height: 100%; border-left: 5px solid var(--k); box-shadow: 0 1px 3px rgb(0 0 0 / 8%); }
    .rk-kpi-label { font-size: .85rem; font-weight: 700; color: var(--k); }
    .rk-kpi-value { font-size: 1.9rem; font-weight: 800; line-height: 1.15; }
    .rk-kpi-note { font-size: .8rem; color: #5a6270; }
    .rk-medal { display: inline-flex; align-items: center; justify-content: center; width: 1.7rem; height: 1.7rem; border-radius: 50%; font-weight: 800; font-size: .8rem; color: #1c2111; }
    .rk-medal--1 { background: #f9d23c; } .rk-medal--2 { background: #d4d8dd; } .rk-medal--3 { background: #e0a06a; }
</style>
@endpush
