@extends('layouts.public')

@section('title', $spot->name . ($spot->city ? ' à ' . $spot->city : '') . ' — Où nager')
@section('meta_description', \Illuminate\Support\Str::limit($spot->type_label . ($spot->city ? ' à ' . $spot->city : '') . '. ' . ($spot->description ?: 'Bassins, horaires, tarifs, équipements et itinéraire.'), 155))

@section('content')
@php
    use App\Models\SwimSpot as S;
    $photos = collect($spot->photos ?? [])->filter()->values();
    $links = $spot->mapLinks();
    $txt = fn (?string $t) => nl2br(e($t));
@endphp

@include('public.swimspots._head', ['eyebrow' => $spot->type_label, 'title' => $spot->name, 'back' => route('swimspot.index'),
    'lead' => collect([$spot->city, $spot->distance !== null && $spot->distance >= 1 ? 'à ' . number_format($spot->distance, 0, ',', ' ') . ' km de Bressuire' : null])->filter()->implode(' · ')])

<section class="py-4 bg-light">
    <div class="container-lg">

        <div class="row g-4">
            <div class="col-lg-8">
                {{-- Photos --}}
                @if ($photos->isNotEmpty())
                    <div class="ss-gallery mb-4">
                        <img src="{{ $photos->first() }}" alt="{{ $spot->name }}" class="ss-gallery__main" id="ss-main">
                        @if ($photos->count() > 1)
                            <div class="ss-gallery__thumbs" role="group" aria-label="Autres photos">
                                @foreach ($photos as $i => $ph)
                                    <button type="button" class="ss-thumb {{ $i === 0 ? 'is-active' : '' }}" data-src="{{ $ph }}" aria-label="Afficher la photo {{ $i + 1 }}"><img src="{{ $ph }}" alt="" loading="lazy"></button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                @if ($spot->is_club)
                    <p class="alert alert-warning d-flex gap-2 align-items-center"><i class="fas fa-star" aria-hidden="true"></i><span>Le CNBB s'entraîne dans cette piscine. Voir les <a href="{{ route('schedule') }}">groupes et horaires du club</a>.</span></p>
                @endif

                @if ($spot->description)
                    <div class="ss-block"><h2>Présentation</h2><p class="mb-0">{!! $txt($spot->description) !!}</p></div>
                @endif

                {{-- Bassins --}}
                @if ($spot->pools->isNotEmpty())
                    <div class="ss-block">
                        <h2>Bassin{{ $spot->pools->count() > 1 ? 's' : '' }}</h2>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead><tr><th scope="col">Bassin</th><th scope="col">Dimensions</th><th scope="col">Couloirs</th><th scope="col">Profondeur</th><th scope="col">Couvert</th><th scope="col">Eau</th></tr></thead>
                                <tbody>
                                    @foreach ($spot->pools as $p)
                                        <tr>
                                            @php $kindLabel = \App\Models\SwimSpotPool::KINDS[$p->kind] ?? ''; @endphp
                                            <td><strong>{{ $p->name }}</strong>@if ($kindLabel !== $p->name)<span class="d-block small text-muted">{{ $kindLabel }}</span>@endif
                                                @if ($p->notes)<span class="d-block small">{{ $p->notes }}</span>@endif</td>
                                            <td class="text-nowrap">{{ $p->size_label }}</td>
                                            <td>{{ $p->lanes ?: '—' }}</td>
                                            <td class="text-nowrap">{{ $p->depth_label }}</td>
                                            <td>{{ \App\Models\SwimSpotPool::SETTINGS[$p->setting] ?? '—' }}</td>
                                            <td class="text-nowrap">{{ $p->temperature ? $p->temperature . ' °C' : '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                {{-- Équipements --}}
                @if (! empty($spot->equipment))
                    <div class="ss-block">
                        <h2>Équipements</h2>
                        <ul class="ss-equip">
                            @foreach ($spot->equipment as $k)
                                @if (isset(S::EQUIPMENT[$k]))<li><i class="fas {{ S::EQUIPMENT[$k][1] }}" aria-hidden="true"></i>{{ S::EQUIPMENT[$k][0] }}</li>@endif
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Clubs de natation locaux --}}
                @if ($spot->local_clubs)
                    <div class="ss-block">
                        <h2>Club{{ count($spot->local_clubs) > 1 ? 's' : '' }} de natation</h2>
                        <ul class="ss-clubs">
                            @foreach ($spot->local_clubs as $club)
                                <li>
                                    <span class="ss-clubs__icon"><i class="fas fa-people-group" aria-hidden="true"></i></span>
                                    <span><strong>{{ $club['name'] }}</strong>
                                        @if (! empty($club['url']))<a href="{{ $club['url'] }}" target="_blank" rel="noopener noreferrer" class="d-block small">Site internet<span class="visually-hidden"> de {{ $club['name'] }} (nouvel onglet)</span> <i class="fas fa-external-link-alt" aria-hidden="true"></i></a>@endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="ss-block h-100"><h2>Horaires</h2>
                            <p class="mb-2"><span class="badge {{ $spot->opening_period === 'ete' ? 'bg-warning text-dark' : 'bg-success' }}">{{ S::PERIODS[$spot->opening_period] ?? '' }}</span>@if ($spot->period_note) <span class="small">{{ $spot->period_note }}</span>@endif</p>
                            @if ($spot->opening_hours)<p class="mb-0">{!! $txt($spot->opening_hours) !!}</p>@else<p class="text-muted small mb-0">Consultez le site officiel ou appelez le lieu.</p>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="ss-block h-100"><h2>Tarifs</h2>
                            @if ($spot->prices)<p class="mb-0">{!! $txt($spot->prices) !!}</p>@else<p class="text-muted small mb-0">Non renseignés.</p>@endif
                        </div>
                    </div>
                </div>

                @if ($spot->rules)
                    <div class="ss-block mt-4"><h2>Bon à savoir</h2><p class="mb-0">{!! $txt($spot->rules) !!}</p></div>
                @endif
            </div>

            {{-- Colonne pratique --}}
            <div class="col-lg-4">
                <aside class="ss-side" aria-label="Infos pratiques">
                    <h2 class="h5 fw-bold mb-3">Infos pratiques</h2>
                    @if ($spot->full_address)<p><i class="fas fa-map-marker-alt fa-fw me-1" aria-hidden="true"></i>{{ $spot->full_address }}</p>@endif
                    @if ($spot->phone)<p><i class="fas fa-phone fa-fw me-1" aria-hidden="true"></i><a href="tel:{{ preg_replace('/[^\d+]/', '', $spot->phone) }}">{{ $spot->phone }}</a></p>@endif
                    @if ($spot->website)<p><i class="fas fa-globe fa-fw me-1" aria-hidden="true"></i><a href="{{ $spot->website }}" target="_blank" rel="noopener noreferrer">Site officiel<span class="visually-hidden"> (nouvel onglet)</span></a></p>@endif
                    @if ($spot->distance !== null && $spot->distance >= 1)<p><i class="fas fa-route fa-fw me-1" aria-hidden="true"></i>{{ number_format($spot->distance, 0, ',', ' ') }} km de Bressuire (à vol d'oiseau)</p>@endif
                    @if ($links)
                        <div class="d-grid gap-2 my-3">
                            <a href="{{ $links['google'] }}" class="btn btn-dark" target="_blank" rel="noopener noreferrer"><i class="fas fa-diamond-turn-right me-1" aria-hidden="true"></i>Itinéraire Google Maps</a>
                            <a href="{{ $links['waze'] }}" class="ss-btn-outline" target="_blank" rel="noopener noreferrer"><i class="fab fa-waze me-1" aria-hidden="true"></i>Itinéraire Waze</a>
                        </div>
                    @endif
                    @if ($spot->hasCoordinates())<div id="ss-mini-map" class="ss-mini-map" role="img" aria-label="Plan de situation de {{ $spot->name }}"></div>@endif
                    @if ($spot->access)<h3 class="h6 fw-bold mt-3">Accès et stationnement</h3><p class="small mb-0">{!! $txt($spot->access) !!}</p>@endif
                </aside>

                @if ($nearby->isNotEmpty())
                    <aside class="ss-side mt-4" aria-label="À proximité">
                        <h2 class="h6 fw-bold mb-2">À proximité</h2>
                        <ul class="list-unstyled mb-0">
                            @foreach ($nearby as [$n, $km])
                                <li class="mb-2"><a href="{{ route('swimspot.show', $n) }}" class="fw-semibold">{{ $n->name }}</a><span class="d-block small text-muted">{{ $n->city }} · {{ number_format($km, 0, ',', ' ') }} km</span></li>
                            @endforeach
                        </ul>
                    </aside>
                @endif
            </div>
        </div>
        {{-- À la une : après chaque fiche --}}
        @if ($featured->isNotEmpty())
            <div class="mt-5">@include('public.swimspots._featured', ['featured' => $featured, 'title' => 'À la une'])</div>
        @endif

        <p class="small text-muted mt-4 mb-0">Informations données à titre indicatif : vérifiez les horaires et les tarifs auprès du lieu avant de vous déplacer.@if ($spot->data_es_id) Source en partie : recensement des équipements sportifs (Data ES, ministère des Sports, Licence Ouverte 2.0).@endif</p>
    </div>
</section>
@endsection

@push('styles')
@if ($spot->hasCoordinates())<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">@endif
<style>
    .ss-gallery__main { width: 100%; aspect-ratio: 16 / 9; object-fit: cover; border-radius: 1rem; box-shadow: 0 .5rem 1.5rem rgb(0 0 0 / 10%); }
    .ss-gallery__thumbs { display: flex; gap: .5rem; margin-top: .6rem; overflow-x: auto; }
    .ss-thumb { border: 3px solid transparent; padding: 0; border-radius: .6rem; overflow: hidden; background: none; flex: none; }
    .ss-thumb img { width: 90px; height: 64px; object-fit: cover; display: block; }
    .ss-thumb.is-active, .ss-thumb:hover, .ss-thumb:focus-visible { border-color: #efa525; }
    .ss-block { background: #fff; border-radius: 1rem; padding: 1.3rem 1.4rem; margin-bottom: 1.5rem; box-shadow: 0 .5rem 1.5rem rgb(0 0 0 / 6%); }
    .ss-block h2 { font-size: 1.15rem; font-weight: 800; margin-bottom: .8rem; }
    .ss-equip { list-style: none; padding: 0; margin: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(11rem, 1fr)); gap: .6rem; }
    .ss-equip li { display: flex; align-items: center; gap: .6rem; font-weight: 600; }
    .ss-equip i { width: 2.2rem; height: 2.2rem; border-radius: 50%; background: #e6f0f7; color: #24679a; display: inline-flex; align-items: center; justify-content: center; }
    .ss-side { background: #fff; border-radius: 1rem; padding: 1.3rem 1.4rem; box-shadow: 0 .5rem 1.5rem rgb(0 0 0 / 6%); border-top: 6px solid #efa525; }
    .ss-btn-outline { display: block; text-align: center; padding: .55rem 1rem; border: 2px solid #1c2111; border-radius: .5rem; font-weight: 600; color: #1c2111; text-decoration: none; }
    .ss-btn-outline:hover, .ss-btn-outline:focus-visible { background: #000; color: #fff; }
    .ss-clubs { list-style: none; padding: 0; margin: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr)); gap: .8rem; }
    .ss-clubs li { display: flex; gap: .7rem; align-items: flex-start; }
    .ss-clubs__icon { flex: none; width: 2.4rem; height: 2.4rem; border-radius: 50%; background: #fff3d6; color: #8a5a00; display: inline-flex; align-items: center; justify-content: center; }
    .ss-mini-map { height: 220px; border-radius: .8rem; overflow: hidden; z-index: 0; }
</style>
@endpush

@push('scripts')
@if ($photos->count() > 1)
<script>
document.querySelectorAll('.ss-thumb').forEach((b) => b.addEventListener('click', () => {
    document.getElementById('ss-main').src = b.dataset.src;
    document.querySelectorAll('.ss-thumb').forEach((x) => x.classList.toggle('is-active', x === b));
}));
</script>
@endif
@if ($spot->hasCoordinates())
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
(() => {
    const p = [{{ $spot->latitude }}, {{ $spot->longitude }}];
    const map = L.map('ss-mini-map', { scrollWheelZoom: false, zoomControl: false }).setView(p, 14);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; OpenStreetMap' }).addTo(map);
    L.marker(p, { title: @json($spot->name) }).addTo(map);
})();
</script>
@endif
@endpush
