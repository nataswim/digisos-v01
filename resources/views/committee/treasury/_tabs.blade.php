{{-- Onglets de la Trésorerie : Synthèse · Dépenses · Recettes · Devis --}}
@php
    $tt = [
        ['Synthèse', 'fa-scale-balanced', 'committee.treasury.index', 'committee.treasury.index'],
        ['Dépenses', 'fa-receipt', 'committee.spending.index', 'committee.spending.*'],
        ['Recettes', 'fa-hand-holding-dollar', 'committee.treasury.receipts.index', 'committee.treasury.receipts.*'],
        ['Devis', 'fa-file-signature', 'committee.treasury.quotes.index', 'committee.treasury.quotes.*'],
    ];
    $ts = request('saison');
@endphp
<nav class="tr-tabs cd-noprint mb-4" aria-label="Trésorerie">
    @foreach ($tt as [$l, $i, $r, $pat])
        @php $on = request()->routeIs($pat); @endphp
        <a href="{{ route($r, $ts ? ['saison' => $ts] : []) }}" class="tr-tab {{ $on ? 'is-active' : '' }}" @if ($on) aria-current="page" @endif>
            <i class="fas {{ $i }} me-1" aria-hidden="true"></i>{{ $l }}
        </a>
    @endforeach
</nav>
<style>
    .tr-tabs { display: flex; flex-wrap: wrap; gap: .35rem; border-bottom: 2px solid #dfe7ef; }
    .tr-tab { padding: .55rem 1rem; border-radius: .5rem .5rem 0 0; color: #1f3b57; font-weight: 600; text-decoration: none; border: 1px solid transparent; margin-bottom: -2px; }
    .tr-tab:hover, .tr-tab:focus-visible { background: #eef4fa; color: #0d47a1; }
    .tr-tab.is-active { background: #fff; border-color: #dfe7ef #dfe7ef #fff; color: #0d47a1; }
    /* Chiffres clés avec une ligne de détail sous la carte : la carte ne déborde plus sur la ligne suivante */
    .tr-kpis > [class*="col"] { display: flex; flex-direction: column; }
    .tr-kpis .cd-kpi { height: auto; flex: 1 1 auto; }
    .sp-dot { display: inline-block; width: .65rem; height: .65rem; border-radius: 50%; margin-right: .35rem; vertical-align: baseline; }
</style>
