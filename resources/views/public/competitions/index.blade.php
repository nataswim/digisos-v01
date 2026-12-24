@extends('layouts.public')

@php
    $categoryLabel = \App\Models\Competition::CATEGORIES[$category][0];
    $isClub = $category === 'club';
@endphp
@section('title', $isClub ? 'Calendrier et événements' : 'Compétitions ' . $categoryLabel . ' - Calendrier et événements')
@section('meta_description', $isClub
    ? 'Calendrier et événements du Cercle des Nageurs du Bocage Bressuirais : compétitions à venir et passées, dates et lieux.'
    : 'Compétitions ' . $categoryLabel . ' du Cercle des Nageurs du Bocage Bressuirais : événements à venir et passés, dates et lieux.')
@section('canonical', $pageUrl)

@section('content')

<section class="pt-5 pb-3 cal-head cd-head">
    <div class="container-lg">
        <h1 class="fw-bold mb-3">Calendrier et événements{{ $isClub ? '' : ' : ' . $categoryLabel }}</h1>

        {{-- Catégories : Club (cette page), Extra, Spéciale, Découverte, Animation --}}
        <nav class="cal-cats mb-3" aria-label="Catégories de compétitions">
            @foreach (\App\Models\Competition::CATEGORIES as $cle => [$libelle, $couleur])
                <a href="{{ \App\Models\Competition::categoryUrl($cle) }}" class="cal-cat {{ $category === $cle ? 'is-active' : '' }}"
                   style="--cat: {{ $couleur }}" @if ($category === $cle) aria-current="page" @endif>{{ $libelle }}</a>
            @endforeach
        </nav>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('competitions.calendar') }}" class="btn cal-btn cal-btn--agenda">
                <i class="fas fa-calendar-plus me-2" aria-hidden="true"></i>S'abonner à l'agenda
            </a>
            <a href="{{ route('qualifications.index') }}" class="btn cal-btn cal-btn--grilles">
                <i class="fas fa-stopwatch me-2" aria-hidden="true"></i>Grilles
            </a>
            <a href="{{ route('records.index') }}" class="btn cal-btn cal-btn--records">
                <i class="fas fa-medal me-2" aria-hidden="true"></i>Records
            </a>
            <a href="{{ route('club-rankings.index') }}" class="btn cal-btn cal-btn--ranking">
                <i class="fas fa-ranking-star me-2" aria-hidden="true"></i>Ranking
            </a>
            <a href="{{ route('links.index') }}" class="btn cal-btn cal-btn--liens">
                <i class="fas fa-link me-2" aria-hidden="true"></i>Liens
            </a>
            <a href="{{ route('tools.index') }}" class="btn cal-btn cal-btn--outils">
                <i class="fas fa-calculator me-2" aria-hidden="true"></i>Outils
            </a>
        </div>
    </div>
</section>

{{-- Filtres : niveau et groupe pour toute la page, saison pour les compétitions passées --}}
<section class="pb-4 cal-head" aria-label="Filtrer le calendrier">
    <div class="container-lg">
        <form method="GET" action="{{ $pageUrl }}#calendrier" class="row g-2 align-items-center">
            <div class="col-sm-auto">
                <label for="niveau" class="visually-hidden">Niveau</label>
                <select id="niveau" name="niveau" class="form-select">
                    <option value="">Tous les niveaux</option>
                    @foreach (\App\Models\Competition::LEVELS as $cle => $libelle)
                        <option value="{{ $cle }}" @selected($level === $cle)>{{ $libelle }}</option>
                    @endforeach
                </select>
            </div>
            @if ($groups->isNotEmpty())
                <div class="col-sm-auto">
                    <label for="groupe" class="visually-hidden">Groupe</label>
                    <select id="groupe" name="groupe" class="form-select">
                        <option value="">Tous les groupes</option>
                        @foreach ($groups as $groupe)
                            <option value="{{ $groupe->slug }}" @selected($groupSlug === $groupe->slug)>{{ $groupe->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            @if ($seasons->isNotEmpty())
                <div class="col-sm-auto">
                    <label for="saison" class="visually-hidden">Saison des compétitions passées</label>
                    <select id="saison" name="saison" class="form-select">
                        <option value="">Passées : les 12 dernières</option>
                        @foreach ($seasons as $s)
                            <option value="{{ $s }}" @selected($season === $s)>Passées : saison {{ $s }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-sm-auto d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-grow-1"><i class="fas fa-filter me-1" aria-hidden="true"></i>Filtrer</button>
                @if ($level || $groupSlug || $season)
                    <a href="{{ $pageUrl }}#calendrier" class="btn btn-outline-secondary">Tout afficher</a>
                @endif
            </div>
        </form>
    </div>
</section>

{{-- À venir --}}
<section id="calendrier" class="anchor-section py-5 bg-light cd-data" aria-labelledby="titre-a-venir">
    <div class="container-lg">
        <h2 id="titre-a-venir" class="cal-section-title mb-4"><i class="fas fa-calendar-day me-2" aria-hidden="true"></i>À venir</h2>

        @if ($upcoming->isEmpty())
            <p class="text-muted mb-0">{{ $level || $groupSlug ? 'Aucune compétition à venir pour cette sélection.' : 'Aucune compétition à venir n\'est encore publiée.' }}</p>
        @else
            <div class="row g-4">
                @foreach ($upcoming as $competition)
                    <div class="col-12 col-md-6">
                        @include('public.competitions.partials.card', ['competition' => $competition])
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- Passées : les 12 plus récentes --}}
<section id="passees" class="anchor-section py-5 cd-data" aria-labelledby="titre-passees">
    <div class="container-lg">
        <h2 id="titre-passees" class="cal-section-title cal-section-title--past mb-4"><i class="fas fa-history me-2" aria-hidden="true"></i>Passées{{ $season ? ' · saison ' . $season : '' }}</h2>

        @if ($past->isEmpty())
            <p class="text-muted mb-0">Aucune compétition passée pour cette sélection.</p>
        @else
            <div class="row g-4">
                @foreach ($past as $competition)
                    <div class="col-12 col-md-6">
                        @include('public.competitions.partials.card', ['competition' => $competition])
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

@endsection


@push('styles')
@include('partials.club-data-styles')
<style>
    .cal-cats { display: flex; flex-wrap: wrap; gap: .5rem; }
    .cal-cat { display: inline-flex; align-items: center; min-height: 44px; padding: 0 1.2rem; border-radius: 999px; font-weight: 800;
               text-decoration: none; border: 2px solid var(--cat); color: var(--cat); background: #fff; letter-spacing: .02em; }
    .cal-cat:hover, .cal-cat:focus-visible { background: var(--cat); color: #fff; }
    .cal-cat.is-active { background: var(--cat); color: #fff; box-shadow: 0 4px 12px rgba(0,0,0,.18); }
    .cal-btn { min-height: 48px; padding: 0 20px; border: 0; border-radius: 12px; color: #fff !important;
               font-weight: 700; display: inline-flex; align-items: center; box-shadow: 0 4px 12px rgba(0,0,0,.15); }
    .cal-btn:hover, .cal-btn:focus-visible { filter: brightness(1.08); transform: translateY(-1px); color: #fff !important; }
    .cal-btn--agenda  { background: linear-gradient(135deg, #00b4ff, #0066ff); }
    .cal-btn--grilles { background: linear-gradient(135deg, #ff8a00, #ff3d00); }
    .cal-btn--records { background: linear-gradient(135deg, #22c55e, #078a3c); }
    .cal-btn--ranking { background: linear-gradient(135deg, #a855f7, #6d28d9); }
    .cal-btn--liens   { background: linear-gradient(135deg, #14d1c4, #0a8f99); }
    .cal-btn--outils  { background: linear-gradient(135deg, #ff4d8d, #d6005c); }
    @media (max-width: 575.98px) {
        .cal-head .cal-btn { flex: 1 1 calc(50% - .5rem); justify-content: center; }
        .cal-head .cal-btn--agenda { flex-basis: 100%; }
    }

    .cal-section-title { font-size: 1.6rem; font-weight: 800; color: #2f80b8; border-bottom: 3px solid #f9be38; padding-bottom: .4rem; display: inline-block; }
    .cal-section-title--past { color: #5a6270; }

    .cal-card { transition: transform .2s ease, box-shadow .2s ease; }
    .cal-card:hover, .cal-card:focus-within { transform: translateY(-3px); box-shadow: 0 10px 24px rgba(47,128,184,.18) !important; }
    .cal-card-img { position: relative; aspect-ratio: 1080 / 450; background: #e9eef3; }
    .cal-card-img img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .cal-card-placeholder { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;
                            background: linear-gradient(135deg, #2f80b8, #24679a); color: rgba(255,255,255,.55); font-size: 3rem; }
    .cal-card-state { position: absolute; top: 12px; left: 12px; font-size: .85rem; }
    .cal-card-results { position: absolute; top: 12px; right: 12px; font-size: .85rem; background: #efa525; color: #1c2111; }
    .cal-card-date { color: #2f80b8; font-weight: 700; }
    .cal-card-engages { position: relative; z-index: 2; margin-top: .75rem; padding-top: .6rem; border-top: 1px dashed #d5dde3; }
    .cal-card-engages-title { font-size: .8rem; font-weight: 700; color: #157a5a; text-transform: uppercase; letter-spacing: .03em; margin-bottom: .3rem; }
    .cal-card-engages ul { list-style: none; margin: 0; padding: 0; display: grid; gap: .15rem; font-size: .88rem; }
    .cal-card-engages li span { color: #5a6270; }
    .cal-card.is-cancelled .cal-card-img { filter: grayscale(1); opacity: .7; }
    .cal-card.is-cancelled h3 a { text-decoration: line-through !important; }

    @media (prefers-reduced-motion: reduce) {
        .cal-card, .cal-btn { transition: none; }
        .cal-card:hover, .cal-card:focus-within, .cal-btn:hover { transform: none; }
    }
</style>
@endpush
