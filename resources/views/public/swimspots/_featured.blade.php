{{-- Lieux « À la une » choisis par l'administrateur. Variables : $featured, $title, $tag (titre des cartes) --}}
<section class="ss-featured mb-4" aria-labelledby="ss-featured-title">
    <h2 id="ss-featured-title" class="ss-featured__title"><i class="fas fa-bolt me-2" aria-hidden="true"></i>{{ $title }}</h2>
    <div class="row g-4">
        @foreach ($featured as $f)
            <div class="col-sm-6 col-lg-4">@include('public.swimspots._card', ['s' => $f, 'tag' => 'h3'])</div>
        @endforeach
    </div>
</section>

@once
@push('styles')
<style>
    .ss-featured { background: #000; border-radius: 1.1rem; padding: 1.3rem 1.4rem 1.5rem; border-left: 8px solid #efa525; }
    .ss-featured__title { color: #fff; font-size: 1.25rem; font-weight: 800; margin-bottom: 1rem; }
    .ss-featured__title i { color: #efa525; }
</style>
@endpush
@endonce
