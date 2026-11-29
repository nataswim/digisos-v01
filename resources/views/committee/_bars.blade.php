{{-- Barres horizontales : $items = [libellé => nombre], $color facultatif, $suffix facultatif ( % ). --}}
@php $max = max(1, collect($items)->max() ?? 1); @endphp
@if (collect($items)->isEmpty() || collect($items)->sum() == 0)
    <p class="text-muted small mb-0">Aucune donnée pour cette saison.</p>
@else
    <ul class="cd-bars" style="--bar: {{ $color ?? '#2f80b8' }};">
        @foreach ($items as $label => $n)
            <li>
                <span>{{ $label }}</span>
                <span class="cd-bar" style="width: {{ round(($n ?? 0) / $max * 100) }}%;" aria-hidden="true"></span>
                <span class="cd-num">{{ $n ?? '–' }}{{ $suffix ?? '' }}</span>
            </li>
        @endforeach
    </ul>
@endif
