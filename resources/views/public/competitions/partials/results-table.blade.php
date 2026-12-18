{{-- Tableau des résultats du club (page publique et admin). Variable : $res = CompetitionResults::display() --}}
@php
    $medal = fn ($r) => ! $r->is_relay && $r->isValid() && $r->place && $r->place <= 3 ? ['', 'gold', 'silver', 'bronze'][$r->place] : null;
@endphp
<div class="cr-swimmers">
    @foreach ($res['swimmers'] as $s)
        <div class="cr-swimmer">
            <h3 class="cr-swimmer__name">
                {{ $s['name'] }}
                @if ($s['podiums'])<span class="cr-pill">{{ $s['podiums'] }} podium{{ $s['podiums'] > 1 ? 's' : '' }}</span>@endif
            </h3>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 cr-table">
                    <thead class="visually-hidden"><tr><th scope="col">Place</th><th scope="col">Épreuve</th><th scope="col">Temps</th><th scope="col">Points</th></tr></thead>
                    <tbody>
                        @foreach ($s['rows'] as $r)
                            <tr class="{{ $r->is_relay ? 'cr-relay-row' : '' }}">
                                <td class="cr-place">
                                    @if ($m = $medal($r))
                                        <span class="cr-medal cr-medal--{{ $m }}" title="{{ $r->place_label }}"><i class="fas fa-medal" aria-hidden="true"></i><span>{{ $r->place_label }}</span></span>
                                    @else
                                        {{ $r->place_label }}
                                    @endif
                                </td>
                                <td>
                                    @if ($r->event_url)
                                        <a href="{{ $r->event_url }}" target="_blank" rel="noopener noreferrer">{{ $r->event_label }}<span class="visually-hidden"> (liveFFN, nouvel onglet)</span></a>
                                    @else
                                        {{ $r->event_label }}
                                    @endif
                                    @if ($r->relay_leg)<span class="badge bg-light text-dark border ms-1">{{ $r->relay_leg }}</span>@endif
                                </td>
                                <td class="text-nowrap">
                                    <strong class="{{ $r->isValid() ? '' : 'text-danger' }}">{{ $r->time_label }}</strong>
                                    @if ($r->personal_best)
                                        <span class="cr-rp" title="Record personnel : {{ number_format($r->gain_cs / 100, 2, ',', '') }} s de mieux">★ RP <small>−{{ number_format($r->gain_cs / 100, 2, ',', '') }} s</small></span>
                                    @endif
                                </td>
                                <td class="text-end text-muted small text-nowrap">{{ $r->points ? $r->points . ' pts' : '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
</div>

@if ($res['relays']->isNotEmpty())
    <h3 class="h6 fw-bold mt-4 mb-2"><i class="fas fa-people-group me-1 text-primary" aria-hidden="true"></i>Relais</h3>
    <ul class="list-unstyled mb-0">
        @foreach ($res['relays'] as $r)
            <li class="cr-relay">
                <span class="cr-place">{{ $r->place_label }}</span>
                @if ($r->event_url)<a href="{{ $r->event_url }}" target="_blank" rel="noopener noreferrer">{{ $r->event_label }}</a>@else{{ $r->event_label }}@endif
                · <strong class="{{ $r->isValid() ? '' : 'text-danger' }}">{{ $r->time_label }}</strong>@if ($r->points) · <span class="text-muted">{{ $r->points }} pts</span>@endif
                @if ($r->members->isNotEmpty())
                    <span class="d-block small text-muted">{{ $r->members->map(fn ($m) => $m['name'] . ' (' . $m['leg'] . ')')->implode(' · ') }}</span>
                @endif
            </li>
        @endforeach
    </ul>
@endif

@once
@push('styles')
<style>
    .cr-swimmers { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 26rem), 1fr)); gap: 1rem; }
    .cr-swimmer { background: #fff; border: 1px solid #e3e8ee; border-radius: .8rem; padding: .9rem 1rem; }
    .cr-swimmer__name { font-size: 1rem; font-weight: 800; margin: 0 0 .5rem; display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
    .cr-pill { font-size: .72rem; font-weight: 700; background: #fff3d6; color: #8a5a00; border-radius: 1rem; padding: .1rem .55rem; }
    .cr-table td { border-color: #eef1f4; }
    .cr-place { width: 4.5rem; font-weight: 700; white-space: nowrap; }
    .cr-medal { display: inline-flex; align-items: center; gap: .3rem; font-weight: 800; }
    .cr-medal--gold i { color: #d4a106; } .cr-medal--silver i { color: #8e9aa6; } .cr-medal--bronze i { color: #b06a2c; }
    .cr-rp { display: inline-block; margin-left: .35rem; font-size: .75rem; font-weight: 800; color: #0f5132; background: #d1f0df; border-radius: .4rem; padding: .05rem .4rem; }
    .cr-rp small { font-weight: 600; }
    .cr-relay-row td { color: #5f6b73; font-size: .9rem; }
    .cr-relay { padding: .4rem 0; border-bottom: 1px solid #eef1f4; }
    .cr-relay .cr-place { display: inline-block; width: 3rem; }
</style>
@endpush
@endonce
