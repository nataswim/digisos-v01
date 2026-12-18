{{-- Carte d'un lieu « Où nager » (liste, « À la une »). Variable : $s (SwimSpot avec pools chargés) --}}
<a href="{{ route('swimspot.show', $s) }}" class="ss-card">
    <div class="ss-card__img" style="--ss-color: {{ $s->type_color }};">
        @if ($s->cover)
            <img src="{{ $s->cover }}" alt="" loading="lazy">
        @else
            <i class="fas {{ $s->type_icon }}" aria-hidden="true"></i>
        @endif
        @if ($s->is_club)<span class="ss-card__club"><i class="fas fa-star me-1" aria-hidden="true"></i>Piscine du club</span>@endif
        @if ($s->is_featured)<span class="ss-card__une"><i class="fas fa-bolt me-1" aria-hidden="true"></i>À la une</span>@endif
        @if ($s->distance !== null)<span class="ss-card__km">{{ $s->distance < 1 ? 'Bressuire' : number_format($s->distance, 0, ',', ' ') . ' km' }}</span>@endif
    </div>
    <div class="ss-card__body">
        <p class="ss-card__type" style="color: {{ $s->type_color }};"><i class="fas {{ $s->type_icon }} me-1" aria-hidden="true"></i>{{ $s->type_label }}</p>
        <{{ $tag ?? 'h2' }} class="ss-card__title">{{ $s->name }}</{{ $tag ?? 'h2' }}>
        <p class="ss-card__city"><i class="fas fa-map-marker-alt me-1" aria-hidden="true"></i>{{ $s->city ?: '—' }}@if ($s->department) ({{ $s->department }})@endif</p>
        @if ($s->pools->isNotEmpty())
            <p class="ss-card__pools">{{ $s->pools->take(3)->map(fn ($p) => $p->length ? $p->size_label : $p->name)->implode(' · ') }}@if ($s->pools->count() > 3) …@endif</p>
        @endif
        @if ($n = count($s->local_clubs))<p class="ss-card__pools"><i class="fas fa-people-group me-1" aria-hidden="true"></i>{{ $n }} club{{ $n > 1 ? 's' : '' }} de natation</p>@endif
        @if ($s->opening_period === 'ete')<span class="badge bg-warning text-dark">Ouvert l'été</span>@endif
    </div>
</a>

@once
@push('styles')
<style>
    .ss-card { display: flex; flex-direction: column; height: 100%; background: #fff; border-radius: 1rem; overflow: hidden; text-decoration: none; color: #1c2111; box-shadow: 0 .5rem 1.5rem rgb(0 0 0 / 7%); transition: transform .15s, box-shadow .15s; }
    .ss-card:hover, .ss-card:focus-visible { transform: translateY(-3px); box-shadow: 0 1rem 2rem rgb(0 0 0 / 14%); color: #1c2111; }
    .ss-card:focus-visible { outline: 3px solid #efa525; outline-offset: 2px; }
    .ss-card__img { position: relative; aspect-ratio: 16 / 9; background: linear-gradient(135deg, var(--ss-color), #12344d); display: flex; align-items: center; justify-content: center; color: rgba(255,255,255,.6); font-size: 3rem; }
    .ss-card__img img { width: 100%; height: 100%; object-fit: cover; }
    .ss-card__club { position: absolute; top: .7rem; left: .7rem; background: #efa525; color: #1c2111; font-weight: 800; font-size: .8rem; padding: .25rem .6rem; border-radius: 2rem; }
    .ss-card__km { position: absolute; bottom: .7rem; right: .7rem; background: rgba(0,0,0,.75); color: #fff; font-weight: 700; font-size: .8rem; padding: .2rem .55rem; border-radius: 2rem; }
    .ss-card__body { padding: 1rem 1.1rem 1.2rem; }
    .ss-card__type { font-size: .8rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; margin: 0 0 .25rem; }
    .ss-card__title { font-size: 1.15rem; font-weight: 800; margin: 0 0 .3rem; }
    .ss-card__city, .ss-card__pools { font-size: .9rem; color: #5f6b73; margin: 0 0 .35rem; }
    @media (prefers-reduced-motion: reduce) { .ss-card { transition: none; } .ss-card:hover { transform: none; } }
    .ss-card__une { position: absolute; top: .7rem; right: .7rem; background: #000; color: #efa525; font-weight: 800; font-size: .78rem; padding: .25rem .6rem; border-radius: 2rem; }
</style>
@endpush
@endonce
