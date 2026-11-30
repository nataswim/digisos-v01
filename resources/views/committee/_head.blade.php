{{-- En-tête commun des bilans : titre, choix de la saison, impression. Styles d'écran et d'impression. --}}
<div class="cd-head d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
    <div>
        <p class="text-uppercase small fw-semibold text-muted mb-1">
            Comité directeur @if ($membership) · {{ $membership->function_label }} @endif
        </p>
        <h1 class="h3 fw-bold mb-1"><i class="fas {{ $pageInfo[1] }} text-primary me-2" aria-hidden="true"></i>{{ $pageInfo[0] }}</h1>
        <p class="text-muted mb-0 small">Saison {{ $season }} (1<sup>er</sup> septembre → 31 août) · données du site au {{ now()->format('d/m/Y') }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-end cd-noprint">
        <form method="GET" action="{{ route('committee.' . $page) }}" class="d-flex gap-2 align-items-end">
            <div>
                <label for="saison" class="form-label small fw-semibold mb-1">Saison</label>
                <select id="saison" name="saison" class="form-select form-select-sm" style="min-width: 8.5rem;" onchange="this.form.submit()">
                    @foreach ($seasons as $s)
                        <option value="{{ $s }}" @selected($s === $season)>{{ $s }}</option>
                    @endforeach
                </select>
            </div>
            <noscript><button class="btn btn-sm btn-outline-primary" type="submit">Afficher</button></noscript>
        </form>
        <button type="button" class="btn btn-sm btn-primary" onclick="window.print()">
            <i class="fas fa-print me-1" aria-hidden="true"></i>Imprimer / PDF
        </button>
    </div>
</div>

<nav class="cd-tabs cd-noprint mb-4" aria-label="Bilans">
    @foreach (\App\Http\Controllers\Committee\CommitteeController::PAGES as $key => [$label, $icon])
        <a href="{{ route('committee.' . $key, ['saison' => $season]) }}" class="cd-tab {{ $key === 'swimmers' ? 'cd-tab--red' : '' }} {{ $key === $page ? 'is-active' : '' }}" @if ($key === $page) aria-current="page" @endif>
            <i class="fas {{ $icon }} me-1" aria-hidden="true"></i>{{ $label }}
        </a>
    @endforeach
</nav>

@once
@push('styles')
<style>
    .cd-tabs { display: flex; flex-wrap: wrap; gap: .4rem; }
    .cd-tab { padding: .4rem .9rem; border-radius: 15px 0 15px 0; background: #fff; border: 1px solid #d5dde3; color: #1c2111; text-decoration: none; font-size: .9rem; }
    .cd-tab:hover, .cd-tab:focus-visible { background: #e3f0f9; color: #1d5f8c; }
    .cd-tab.is-active { background: #2f80b8; border-color: #2f80b8; color: #fff; font-weight: 600; }
    .cd-tab--red { background: #b02a37; border-color: #b02a37; color: #fff; font-weight: 600; }
    .cd-tab--red:hover, .cd-tab--red:focus-visible { background: #8c1c28; color: #fff; }
    .cd-tab--red.is-active { background: #8c1c28; border-color: #8c1c28; box-shadow: 0 0 0 3px rgb(176 42 55 / 30%); }
    .cd-kpi { background: #fff; border-radius: 12px; padding: 1rem 1.1rem; height: 100%; box-shadow: 0 1px 3px rgb(0 0 0 / 8%); border-left: 5px solid var(--kpi, #2f80b8); }
    .cd-kpi-value { font-size: 1.9rem; font-weight: 800; line-height: 1.1; color: #1c2111; }
    .cd-kpi-label { font-size: .85rem; color: #555; font-weight: 600; }
    .cd-kpi-delta { font-size: .8rem; }
    .cd-card { background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgb(0 0 0 / 8%); padding: 1.25rem; height: 100%; }
    .cd-card h2 { font-size: 1.05rem; font-weight: 700; margin-bottom: 1rem; }
    .cd-bars { list-style: none; padding: 0; margin: 0; }
    .cd-bars li { display: grid; grid-template-columns: minmax(7rem, 40%) 1fr 3.2rem; align-items: center; gap: .5rem; margin-bottom: .35rem; font-size: .88rem; }
    .cd-bars .cd-bar { height: .75rem; border-radius: 0 6px 6px 0; background: var(--bar, #2f80b8); min-width: 2px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .cd-bars .cd-num { text-align: right; font-weight: 700; }
    .cd-table th { font-size: .78rem; text-transform: uppercase; color: #6c757d; font-weight: 600; }
    .cd-ok { color: #157a5a; } .cd-ko { color: #b02a37; }
    .cd-module { display: flex; align-items: center; gap: .6rem; padding: .7rem .9rem; border: 1px solid #e3e8ec; border-radius: 10px; text-decoration: none; color: #1c2111; background: #fff; height: 100%; }
    .cd-module:hover, .cd-module:focus-visible { background: #e3f0f9; color: #1d5f8c; }
    .cd-module i { width: 1.6rem; text-align: center; color: #2f80b8; }
    .cd-module--red { background: #b02a37; border-color: #b02a37; color: #fff; font-weight: 600; }
    .cd-module--red i, .cd-module--red .text-muted { color: #fff !important; }
    .cd-module--red:hover, .cd-module--red:focus-visible { background: #8c1c28; color: #fff; }
    @media print {
        .esp-sidebar, .esp-topbar, .esp-footer, .cd-noprint, .esp-skip { display: none !important; }
        .esp-shell, .esp-main, .esp-content { display: block !important; margin: 0 !important; padding: 0 !important; background: #fff !important; }
        .cd-card, .cd-kpi { box-shadow: none !important; border: 1px solid #ccc; break-inside: avoid; }
        a { color: inherit !important; text-decoration: none !important; }
        a[href]::after { content: none !important; }
        body { background: #fff !important; }
    }
</style>
@endpush
@endonce
