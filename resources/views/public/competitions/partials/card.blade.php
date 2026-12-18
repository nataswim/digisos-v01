{{-- Carte d'une compétition dans le calendrier : image (format 1080 × 450), date, titre, lieu,
     et prénoms des nageurs engagés avec leurs courses (seulement pour les familles des nageurs engagés et l'encadrement). --}}
@php
    $annulee = in_array($competition->state, ['annulee', 'reportee'], true);
    $engages = $competition->relationLoaded('attendances')
        ? $competition->attendances->filter(fn ($a) => $a->swimmer)->sortBy(fn ($a) => mb_strtolower($a->swimmer->first_name . ' ' . $a->swimmer->last_name))->values()
        : collect();
    // Prénom seul ; initiale du nom ajoutée si deux engagés ont le même prénom
    $prenoms = $engages->countBy(fn ($a) => mb_strtolower($a->swimmer->first_name));
@endphp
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
        @if (($competition->results_count ?? 0) > 0)
            <span class="badge cal-card-results"><i class="fas fa-medal me-1" aria-hidden="true"></i>Résultats</span>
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
        @if ($engages->isNotEmpty())
            <div class="cal-card-engages">
                <p class="cal-card-engages-title">{{ $engages->count() }} nageur{{ $engages->count() > 1 ? 's' : '' }} engagé{{ $engages->count() > 1 ? 's' : '' }}</p>
                <ul>
                    @foreach ($engages as $a)
                        <li>
                            <strong>{{ $prenoms[mb_strtolower($a->swimmer->first_name)] > 1 ? $a->swimmer->short_name : $a->swimmer->first_name }}</strong>
                            @if ($a->sorted_entries->isNotEmpty())
                                <span>{{ $a->sorted_entries->map(fn ($e) => $e->event->label)->implode(' · ') }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</article>
