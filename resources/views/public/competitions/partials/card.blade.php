{{-- Carte d'une compétition dans le calendrier : image (format 1080 × 450), date, titre, lieu. --}}
@php $annulee = in_array($competition->state, ['annulee', 'reportee'], true); @endphp
<article class="card border-0 shadow-sm h-100 overflow-hidden cal-card {{ $annulee ? 'is-cancelled' : '' }}">
    <div class="cal-card-img">
        @if ($competition->image)
            <img src="{{ $competition->image }}" alt="" loading="lazy">
        @else
            <div class="cal-card-placeholder" aria-hidden="true"><i class="fas fa-swimmer"></i></div>
        @endif
        @if ($annulee)
            <span class="badge bg-danger cal-card-state">{{ $competition->state_label }}</span>
        @endif
    </div>
    <div class="card-body p-3 p-lg-4">
        <p class="cal-card-date mb-1">
            <i class="fas fa-calendar-alt me-1" aria-hidden="true"></i>{{ $competition->date_range }}
        </p>
        <h3 class="h5 fw-bold mb-2">
            <a href="{{ route('competitions.show', $competition) }}" class="stretched-link text-decoration-none text-dark">{{ $competition->title }}</a>
        </h3>
        <p class="text-muted mb-0">
            <i class="fas fa-map-marker-alt me-1" aria-hidden="true"></i>{{ collect([$competition->venue, $competition->city])->filter()->implode(', ') }}
        </p>
    </div>
</article>
