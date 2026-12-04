@extends('layouts.public')

@php
    use App\Models\ClubRanking as R;
    $nom = $first->display_full_name;
    $nageur = $first->sex === 'F' ? 'nageuse' : 'nageur';
    $saisons = $rows->pluck('season')->unique()->count();
    $meilleurs = $bests->take(3)->map(fn ($r) => $r->event . ' ' . $r->time_label . ' (' . $r->pool . ' m)')->implode(', ');
    $description = \Illuminate\Support\Str::limit('Meilleurs temps de ' . $nom . ($first->birth_year ? ' (' . $first->birth_year . ')' : '') . ', ' . $nageur
        . ' du CNBB Bressuire : ' . $meilleurs . '. Classement du club saison par saison, bassins 25 m et 50 m.', 158, '…');
    $image = $profile?->photo_url;
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => array_values(array_filter([
            array_filter([
                '@type' => 'Person',
                '@id' => $first->profile_url . '#nageur',
                'name' => $nom,
                'givenName' => $first->first_name,
                'familyName' => mb_strtoupper((string) $first->last_name),
                'gender' => $first->sex === 'F' ? 'Female' : 'Male',
                'image' => $image,
                'url' => $first->profile_url,
                'sameAs' => $profile?->link_url ? [$profile->link_url] : null,
                'memberOf' => ['@type' => 'SportsTeam', 'name' => 'Cercle des Nageurs du Bocage Bressuirais (CNBB)', 'sport' => 'Natation', 'url' => route('home')],
            ]),
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Ranking du club', 'item' => route('club-rankings.index')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $nom, 'item' => $first->profile_url],
                ],
            ],
        ])),
    ];
@endphp

@section('title', 'Fiche des performances natation de ' . $nom)
@section('meta_description', $description)
@section('meta_keywords', $nom . ', natation, ' . $nageur . ', CNBB, Bressuire, ranking, meilleurs temps, ' . $bests->take(6)->pluck('event')->unique()->implode(', '))
@section('canonical', $first->profile_url)
@section('og_type', 'profile')
@section('og_title', 'Fiche des performances natation de ' . $nom)
@section('og_description', $description)
@section('og_url', $first->profile_url)
@section('twitter_title', 'Fiche des performances natation de ' . $nom)
@section('twitter_description', $description)
@if ($image)
    @section('og_image', $image)
    @section('og_image_alt', 'Photo de ' . $nom)
    @section('twitter_image', $image)
    @section('twitter_image_alt', 'Photo de ' . $nom)
@endif

@section('content')
<section class="rk-profile-head">
    <div class="container-lg">
        <nav aria-label="Fil d'Ariane" class="mb-3">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Accueil</a></li>
                <li class="breadcrumb-item"><a href="{{ route('club-rankings.index') }}">Ranking du club</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $nom }}</li>
            </ol>
        </nav>
        <div class="rk-profile-row">
            <div class="rk-profile-photo">
                @if ($image)
                    <img src="{{ $image }}" alt="Photo de {{ $nom }}, {{ $nageur }} du CNBB" width="180" height="180">
                @else
                    <span aria-hidden="true">{{ mb_strtoupper(mb_substr((string) $first->first_name, 0, 1) . mb_substr((string) $first->last_name, 0, 1)) }}</span>
                @endif
            </div>
            <div>
                <p class="rk-profile-eyebrow mb-1">Fiche des performances natation</p>
                <h1 class="rk-profile-name mb-2">{{ $nom }}</h1>
                <p class="mb-3 rk-profile-meta">
                    {{ ucfirst($nageur) }} du CNBB
                    @if ($first->birth_year) · né{{ $first->sex === 'F' ? 'e' : '' }} en {{ $first->birth_year }} @endif
                    · classé{{ $first->sex === 'F' ? 'e' : '' }} sur {{ $saisons }} saison{{ $saisons > 1 ? 's' : '' }}
                    · {{ $rows->count() }} performance{{ $rows->count() > 1 ? 's' : '' }}
                    @if ($podiums) · {{ $podiums }} podium{{ $podiums > 1 ? 's' : '' }} du club @endif
                </p>
                <div class="d-flex flex-wrap gap-2">
                    @if ($link)
                        <a href="{{ $link['url'] }}" class="btn rk-btn-more" target="_blank" rel="noopener">
                            {{ $link['label'] }} <i class="fas fa-arrow-up-right-from-square ms-1" aria-hidden="true"></i><span class="visually-hidden"> (nouvel onglet)</span>
                        </a>
                    @endif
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
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container-lg">
        @if ($bests->isNotEmpty())
            <h2 class="h5 fw-bold mb-3">Meilleurs temps de {{ $first->first_name }}</h2>
            <ul class="rk-bests list-unstyled mb-4">
                @foreach ($bests->take(8) as $b)
                    <li>
                        <span class="rk-bests-event">{{ $b->event }} <small>{{ $b->pool }} m</small></span>
                        <span class="rk-bests-time">{{ $b->time_label }}</span>
                        <span class="rk-bests-meta">{{ R::seasonLabel($b->season) }}@if ($b->rank) · {{ $b->rank }}<sup>{{ $b->rank === 1 ? 'er' : 'e' }}</sup> du club @endif</span>
                    </li>
                @endforeach
            </ul>
        @endif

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
            Données issues des classements de la <a href="https://ffn.extranat.fr/webffn/nat_rankings.php" target="_blank" rel="noopener">FFN – extraNat</a>, © FFN.
            Pour ne plus apparaître dans ce classement, <a href="{{ route('contact') }}">contactez le club</a>.
        </p>
    </div>
</section>
@endsection

@push('styles')
<script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@include('club-rankings._styles')
<style>
    .rk-profile-head .breadcrumb-item::after { content: none !important; }
    .rk-profile-row { display: flex; flex-direction: column; gap: 1.5rem; }
    @media (min-width: 768px) { .rk-profile-row { flex-direction: row; align-items: center; gap: 2.5rem; } }
    .rk-profile-head { padding: 2.5rem 0 2rem; background: linear-gradient(135deg, #e6f1fb, #fff 70%); border-bottom: 1px solid #dfe8f0; }
    .rk-profile-photo { width: 180px; height: 180px; flex: 0 0 180px; border-radius: 50%; overflow: hidden; background: linear-gradient(135deg, #2f80b8, #24679a);
                        display: flex; align-items: center; justify-content: center; color: #fff; font-size: 3.2rem; font-weight: 800; box-shadow: 0 8px 24px rgb(36 103 154 / 25%); border: 5px solid #fff; }
    .rk-profile-photo img { width: 100%; height: 100%; object-fit: cover; }
    .rk-profile-eyebrow { text-transform: uppercase; letter-spacing: .06em; font-size: .8rem; font-weight: 700; color: #2f80b8; }
    .rk-profile-name { font-size: clamp(1.8rem, 4vw, 2.6rem); font-weight: 800; color: #1c2111; }
    .rk-profile-meta { color: #4b5563; }
    .rk-btn-more { background: linear-gradient(135deg, #ff8a00, #ff3d00); color: #fff !important; font-weight: 700; border: 0; }
    .rk-btn-more:hover, .rk-btn-more:focus-visible { filter: brightness(1.08); }
    .rk-bests { display: grid; grid-template-columns: repeat(auto-fill, minmax(13rem, 1fr)); gap: .75rem; }
    .rk-bests li { background: #fff; border-radius: 12px; padding: .7rem .9rem; box-shadow: 0 1px 3px rgb(0 0 0 / 8%); border-left: 4px solid #2f80b8; }
    .rk-bests-event { display: block; font-weight: 700; }
    .rk-bests-event small { color: #6b7280; font-weight: 500; }
    .rk-bests-time { display: block; font-size: 1.4rem; font-weight: 800; font-family: ui-monospace, monospace; color: #1d5f8f; }
    .rk-bests-meta { font-size: .8rem; color: #6b7280; }
    @media (max-width: 767.98px) { .rk-profile-photo { width: 140px; height: 140px; flex-basis: 140px; } }
</style>
@endpush
