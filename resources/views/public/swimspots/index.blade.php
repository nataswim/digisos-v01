@extends('layouts.public')

@section('title', 'Où nager : piscines et baignades autour de Bressuire')
@section('meta_description', 'Où nager dans la Deux-Sèvres, en Vendée, en Maine-et-Loire et dans la Vienne : carte des piscines et lieux de baignade avec photos, bassins, horaires, tarifs et itinéraire.')

@section('content')
@php use App\Models\SwimSpot as S; use App\Http\Controllers\SwimSpotPublicController as C; $active = array_filter($filters); @endphp

@include('public.swimspots._head', ['eyebrow' => 'SwimSpot', 'title' => 'Où nager',
    'lead' => 'Piscines et lieux de baignade autour de Bressuire : Deux-Sèvres, Vendée, Maine-et-Loire et Vienne.'])

<section class="py-4 bg-light">
    <div class="container-lg">
        {{-- Filtres --}}
        <form method="GET" class="ss-filters mb-4" aria-label="Filtrer les lieux">
            <div class="row g-2 align-items-end">
                <div class="col-md-4"><label for="q" class="form-label small fw-bold mb-1">Ville ou nom</label>
                    <input type="search" id="q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Ex. : Parthenay, centre aquatique…"></div>
                <div class="col-6 col-md-2"><label for="type" class="form-label small fw-bold mb-1">Type</label>
                    <select id="type" name="type" class="form-select"><option value="">Tous</option>@foreach (S::TYPES as $k => [$l])<option value="{{ $k }}" @selected($filters['type'] === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-6 col-md-2"><label for="dep" class="form-label small fw-bold mb-1">Département</label>
                    <select id="dep" name="dep" class="form-select"><option value="">Tous</option>@foreach (S::DEPARTMENTS as $k => $l)<option value="{{ $k }}" @selected($filters['dep'] === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-2"><label for="rayon" class="form-label small fw-bold mb-1">Depuis Bressuire</label>
                    <select id="rayon" name="rayon" class="form-select"><option value="">Toute distance</option>@foreach (C::RADIUS as $k => $l)<option value="{{ $k }}" @selected($filters['rayon'] === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-2 d-grid"><button class="btn btn-primary"><i class="fas fa-search me-1" aria-hidden="true"></i>Chercher</button></div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3 align-items-center">
                <input type="checkbox" class="btn-check" name="bassin50" value="1" id="f-50" @checked($filters['bassin50'])><label class="ss-chip" for="f-50">Bassin de 50 m</label>
                <input type="checkbox" class="btn-check" name="ete" value="1" id="f-ete" @checked($filters['ete'])><label class="ss-chip" for="f-ete">Nager dehors l'été</label>
                @foreach (['pmr', 'pataugeoire', 'toboggan', 'fosse', 'sauna', 'surveillance'] as $k)
                    <input type="checkbox" class="btn-check" name="equip[]" value="{{ $k }}" id="f-{{ $k }}" @checked(in_array($k, $filters['equip'], true))>
                    <label class="ss-chip" for="f-{{ $k }}"><i class="fas {{ S::EQUIPMENT[$k][1] }} me-1" aria-hidden="true"></i>{{ S::EQUIPMENT[$k][0] }}</label>
                @endforeach
                @if ($active)<a href="{{ route('swimspot.index') }}" class="btn btn-sm btn-link">Tout effacer</a>@endif
            </div>
        </form>

        <p class="mb-3" aria-live="polite"><strong>{{ $spots->count() }}</strong> lieu{{ $spots->count() > 1 ? 'x' : '' }} @if ($active) sur {{ $total }} @endif</p>

        {{-- À la une : lieux choisis par l'administrateur (page sans filtre) --}}
        @if (! $active && $featured->isNotEmpty())
            @include('public.swimspots._featured', ['featured' => $featured, 'title' => 'À la une'])
        @endif

        {{-- Carte --}}
        @if ($markers->isNotEmpty())
            <div id="ss-map" class="ss-map mb-4" role="region" aria-label="Carte des lieux (la liste ci-dessous donne les mêmes informations)"></div>
        @endif

        {{-- Liste --}}
        <div class="row g-4">
            @forelse ($spots as $s)
                <div class="col-sm-6 col-lg-4">
                    @include('public.swimspots._card', ['s' => $s])
                </div>
            @empty
                <div class="col-12"><p class="text-center text-muted py-5">Aucun lieu ne correspond. <a href="{{ route('swimspot.index') }}">Voir tous les lieux</a></p></div>
            @endforelse
        </div>

        <p class="small text-muted mt-4 mb-0">Distances à vol d'oiseau depuis Bressuire. Données issues en partie du recensement des équipements sportifs du ministère des Sports (Data ES, Licence Ouverte 2.0), complétées par le club. Horaires et tarifs : vérifiez toujours sur le site officiel du lieu.</p>
    </div>
</section>
@endsection

@push('styles')
@if ($markers->isNotEmpty())<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">@endif
<style>
    .ss-filters { background: #fff; border-radius: 1rem; padding: 1.2rem 1.3rem; box-shadow: 0 .5rem 1.5rem rgb(0 0 0 / 6%); }
    .ss-chip { display: inline-flex; align-items: center; padding: .35rem .8rem; border: 2px solid #c9d2da; border-radius: 2rem; font-size: .88rem; font-weight: 600; color: #1c2111; background: #fff; cursor: pointer; margin: 0; }
    .ss-chip i { color: #24679a; }
    .btn-check:checked + .ss-chip { background: #000; border-color: #efa525; color: #fff; }
    .btn-check:checked + .ss-chip i { color: #efa525; }
    .btn-check:focus-visible + .ss-chip { outline: 3px solid #efa525; outline-offset: 2px; }
    .ss-map { height: 440px; border-radius: 1rem; overflow: hidden; box-shadow: 0 .5rem 1.5rem rgb(0 0 0 / 8%); z-index: 0; }
    .ss-pin { width: 18px; height: 18px; border-radius: 50%; border: 3px solid #fff; box-shadow: 0 1px 4px rgba(0,0,0,.4); }
    .ss-pin--club { width: 24px; height: 24px; }
</style>
@endpush

@push('scripts')
@if ($markers->isNotEmpty())
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
(() => {
    const spots = @json($markers);
    const map = L.map('ss-map', { scrollWheelZoom: false });
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' }).addTo(map);
    const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const bounds = [];
    spots.forEach((s) => {
        const icon = L.divIcon({ className: '', html: '<div class="ss-pin' + (s.club ? ' ss-pin--club' : '') + '" style="background:' + s.color + '"></div>', iconSize: s.club ? [24, 24] : [18, 18] });
        L.marker([s.lat, s.lon], { icon, title: s.name, alt: s.name }).addTo(map)
            .bindPopup('<strong>' + esc(s.name) + '</strong><br>' + esc(s.type) + (s.city ? ' · ' + esc(s.city) : '') + '<br><a href="' + esc(s.url) + '">Voir la fiche →</a>');
        bounds.push([s.lat, s.lon]);
    });
    bounds.length > 1 ? map.fitBounds(bounds, { padding: [30, 30], maxZoom: 13 }) : map.setView(bounds[0], 13);
})();
</script>
@endif
@endpush
