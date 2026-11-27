@extends('layouts.public')

@section('title', 'Ranking du club — ' . $first->full_name)
@section('meta_description', 'Ranking du club, réservé aux membres connectés.')

@section('content')
@php use App\Models\ClubRanking as R; @endphp

<x-public.hero
    :title="$first->full_name"
    eyebrow="Ranking du club"
    icon="fa-person-swimming"
    :video="false"
    :lead="($first->birth_year ? 'Né(e) en ' . $first->birth_year . ' · ' : '') . R::SEXES[$first->sex] . ' · classé(e) sur ' . $rows->pluck('season')->unique()->count() . ' saison(s)'">
</x-public.hero>

<section class="py-5 bg-light">
    <div class="container-lg">
        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="{{ route('club-rankings.index') }}" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Retour au ranking
            </a>
            @if ($performanceUrl)
                <a href="{{ $performanceUrl }}" class="btn btn-success">
                    <i class="fas fa-stopwatch me-1" aria-hidden="true"></i>Voir ses performances
                </a>
            @elseif ($hasSheet)
                <span class="badge bg-white text-muted border align-self-center p-2">
                    <i class="fas fa-id-badge me-1" aria-hidden="true"></i>Nageur du club : ses performances sont visibles par sa famille et les coachs
                </span>
            @endif
        </div>

        @foreach ($pools as $pool => $data)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-0 pt-3">
                    <h2 class="h5 fw-bold mb-0"><i class="fas fa-swimming-pool me-2 text-primary" aria-hidden="true"></i>Bassin de {{ $pool }} m</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 rk-table">
                        <caption class="visually-hidden">Temps par épreuve et par saison, bassin de {{ $pool }} m. Le rang est la place au classement du club.</caption>
                        <thead>
                            <tr>
                                <th scope="col">Épreuve</th>
                                <th scope="col" class="text-end">Meilleur temps</th>
                                @foreach ($data['seasons'] as $s)
                                    <th scope="col" class="text-end">{{ R::seasonLabel($s) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['events'] as $ev => $info)
                                <tr>
                                    <th scope="row"><span class="rk-event"><span>{{ $ev }}</span></span></th>
                                    <td class="text-end rk-best">
                                        <span class="fw-bold font-monospace">{{ $info['best']->time_label }}</span>
                                        <div class="small text-muted">{{ $info['best']->swum_on?->format('d/m/Y') }} {{ $info['best']->location }}</div>
                                    </td>
                                    @foreach ($data['seasons'] as $s)
                                        @php $r = $info['bySeason'][$s] ?? null; @endphp
                                        <td class="text-end">
                                            @if ($r)
                                                <span class="font-monospace {{ $r->id === $info['best']->id ? 'fw-bold' : '' }}">{{ $r->time_label }}</span>
                                                <div class="small text-muted">{{ $r->rank }}<sup>{{ $r->rank === 1 ? 'er' : 'e' }}</sup> du club</div>
                                            @else
                                                <span class="text-muted" aria-label="pas de temps">–</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        <p class="small text-muted mb-0">
            <i class="fas fa-lock me-1" aria-hidden="true"></i>Page réservée aux membres connectés. Données issues des classements de la FFN – extraNat, © FFN.
            Pour ne plus apparaître dans ce classement, <a href="{{ route('contact') }}">contactez le club</a>.
        </p>
    </div>
</section>
@endsection

@push('styles')
<meta name="robots" content="noindex, nofollow">
@include('club-rankings._styles')
@endpush
