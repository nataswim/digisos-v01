{{-- Styles communs de l'espace comité directeur (écran et impression). --}}
@once
@push('styles')
<style>
    .cd-tabs { display: flex; flex-wrap: wrap; gap: .4rem; }
    .cd-tab { padding: .4rem .9rem; border-radius: 15px 0 15px 0; background: #fff; border: 1px solid #d5dde3; color: #1c2111; text-decoration: none; font-size: .9rem; }
    .cd-tab:hover, .cd-tab:focus-visible { background: #e3f0f9; color: #1d5f8c; }
    .cd-tab.is-active { background: #2f80b8; border-color: #2f80b8; color: #fff; font-weight: 600; }
    .cd-tab--red { background: #b02a37; border-color: #b02a37; color: #fff !important; font-weight: 600; }
    .cd-tab--red:hover, .cd-tab--red:focus-visible { background: #8c1c28; color: #fff !important; }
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
    .cd-module--red, .cd-module--red span { background: #b02a37; border-color: #b02a37; color: #fff !important; font-weight: 600; }
    .cd-module--red i, .cd-module--red .text-muted { color: #fff !important; }
    .cd-module--red:hover, .cd-module--red:focus-visible, .cd-module--red:hover span { background: #8c1c28; color: #fff !important; }
    .cd-nav-card { background: var(--nav-bg); border-radius: 12px; border-top: 5px solid var(--nav-accent); padding: 1.1rem 1.25rem; height: 100%; box-shadow: 0 1px 3px rgb(0 0 0 / 8%); }
    .cd-nav-card h2 { font-size: 1.05rem; font-weight: 700; margin-bottom: .85rem; color: #1c2111; }
    .cd-nav-card h2 i { color: var(--nav-accent); }
    .cd-nav-card .cd-nav-btn { border-color: transparent; box-shadow: 0 1px 2px rgb(0 0 0 / 8%); }
    .cd-nav-card .cd-nav-btn i { color: var(--nav-accent); }
    .cd-nav-card .cd-nav-btn:hover, .cd-nav-card .cd-nav-btn:focus-visible { background: var(--nav-accent); border-color: var(--nav-accent); }
    .cd-nav-card .cd-nav-btn:hover i, .cd-nav-card .cd-nav-btn:focus-visible i { color: #fff; }
    .cd-nav-card .cd-nav-btn--red i, .cd-nav-card .cd-nav-btn--dark i { color: #fff; }
    .cd-nav { display: flex; flex-wrap: wrap; gap: .5rem; }
    .cd-nav-btn { display: inline-flex; align-items: center; gap: .5rem; padding: .55rem .95rem; border-radius: 15px 0 15px 0; border: 1px solid #cfdbe5;
        background: #fff; color: #1d5f8c !important; text-decoration: none; font-weight: 600; font-size: .92rem; transition: background-color .15s, color .15s; }
    .cd-nav-btn i { color: #2f80b8; }
    .cd-nav-btn:hover, .cd-nav-btn:focus-visible { background: #2f80b8; border-color: #2f80b8; color: #fff !important; }
    .cd-nav-btn:hover i, .cd-nav-btn:focus-visible i { color: #fff; }
    .cd-nav-btn--red { background: #b02a37; border-color: #b02a37; color: #fff !important; }
    .cd-nav-btn--red i { color: #fff; }
    .cd-nav-btn--red:hover, .cd-nav-btn--red:focus-visible { background: #8c1c28; border-color: #8c1c28; }
    .cd-nav-btn--dark { background: #1c2111; border-color: #1c2111; color: #fff !important; }
    .cd-nav-btn--dark i { color: #efa525; }
    .cw-subnav { display: flex; flex-wrap: wrap; gap: .4rem; }
    .cw-badge { font-size: .78rem; padding: .3em .6em; border-radius: 999px; font-weight: 600; display: inline-block; }
    .cw-badge--planned, .cw-badge--todo, .cw-badge--new { background: #e3f0f9; color: #1d5f8c; }
    .cw-badge--held, .cw-badge--done, .cw-badge--adopted, .cw-badge--resolved, .cw-badge--validated { background: #dff3ea; color: #157a5a; }
    .cw-badge--cancelled, .cw-badge--rejected, .cw-badge--late, .cw-badge--critique { background: #fbe4e6; color: #b02a37; }
    .cw-badge--doing, .cw-badge--draft, .cw-badge--study, .cw-badge--action { background: #fff3d6; color: #8a5a00; }
    .cw-badge--info, .cw-badge--closed { background: #eceff1; color: #455a64; }
    .cw-text { white-space: pre-line; }
    .cw-att select { min-width: 9rem; }
    .cw-list > li { padding: .65rem 0; border-bottom: 1px solid #eef1f3; }
    .cw-list > li:last-child { border-bottom: 0; }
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
