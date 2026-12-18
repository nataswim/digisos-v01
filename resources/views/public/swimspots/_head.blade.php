{{-- En-tête compact des pages « Où nager » (sans vidéo, pour aller vite à la carte et aux fiches) --}}
<section class="ss-head" aria-labelledby="ss-head-title">
    <div class="container-lg">
        @isset($back)<a href="{{ $back }}" class="ss-head__back"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Tous les lieux où nager</a>@endisset
        <p class="ss-head__eyebrow"><i class="fas fa-swimming-pool me-1" aria-hidden="true"></i>{{ $eyebrow }}</p>
        <h1 id="ss-head-title" class="ss-head__title">{{ $title }}</h1>
        @if (! empty($lead))<p class="ss-head__lead">{{ $lead }}</p>@endif
    </div>
</section>

@once
@push('styles')
<style>
    .ss-head { background: linear-gradient(120deg, #12344d 0%, #24679a 100%); color: #fff; padding: 1.4rem 0 1.5rem; border-bottom: 4px solid #efa525; }
    .ss-head__back { display: inline-block; color: #fff; font-size: .9rem; font-weight: 600; margin-bottom: .4rem; text-decoration: none; }
    .ss-head__back:hover, .ss-head__back:focus-visible { text-decoration: underline; color: #efa525; }
    .ss-head__eyebrow { text-transform: uppercase; letter-spacing: .08em; font-size: .8rem; font-weight: 800; color: #efa525; margin: 0 0 .2rem; }
    .ss-head__title { font-size: clamp(1.5rem, 3.2vw, 2.2rem); font-weight: 800; margin: 0; color: #fff; }
    .ss-head__lead { margin: .35rem 0 0; color: #d9e6ef; max-width: 52rem; }
    @media (max-width: 575.98px) { .ss-head { padding: 1rem 0 1.1rem; } .ss-head__lead { font-size: .92rem; } }
</style>
@endpush
@endonce
