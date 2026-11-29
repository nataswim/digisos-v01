{{-- Chiffre clé : $label, $value, $previous (saison précédente, facultatif), $color, $suffix, $icon --}}
@php
    $suffix ??= '';
    $hasPrev = isset($previous) && $previous !== null && $value !== null;
    $delta = $hasPrev ? round($value - $previous, 1) : null;
@endphp
<div class="cd-kpi" style="--kpi: {{ $color ?? '#2f80b8' }};">
    <div class="cd-kpi-label">@isset($icon)<i class="fas {{ $icon }} me-1" aria-hidden="true"></i>@endisset{{ $label }}</div>
    <div class="cd-kpi-value">{{ $value ?? '–' }}{{ $value !== null ? $suffix : '' }}</div>
    @if ($hasPrev)
        <div class="cd-kpi-delta {{ $delta > 0 ? 'cd-ok' : ($delta < 0 ? 'cd-ko' : 'text-muted') }}">
            <i class="fas {{ $delta > 0 ? 'fa-arrow-up' : ($delta < 0 ? 'fa-arrow-down' : 'fa-equals') }} me-1" aria-hidden="true"></i>{{ $delta > 0 ? '+' : '' }}{{ $delta }}{{ $suffix }}
            <span class="text-muted">vs {{ $previous }}{{ $suffix }} la saison précédente</span>
        </div>
    @elseif (isset($note))
        <div class="cd-kpi-delta text-muted">{{ $note }}</div>
    @endif
</div>
