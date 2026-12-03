<style>
    /* Ranking du club : filtres en pastilles, rangs, barres */
    .rk-row { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin-bottom: .75rem; }
    .rk-label { font-weight: 600; font-size: .85rem; color: #555; min-width: 5.5rem; }
    .rk-chips { display: flex; flex-wrap: wrap; gap: .35rem; }
    .rk-chip {
        display: inline-block; padding: .3rem .8rem; border-radius: 15px 0 15px 0; border: 1px solid #d5dde3;
        background: #fff; color: #1c2111; text-decoration: none; font-size: .9rem; transition: background-color .15s, color .15s;
    }
    .rk-chip--sm { padding: .2rem .6rem; font-size: .82rem; }
    .rk-chip:hover, .rk-chip:focus-visible { background: #e3f0f9; color: #1d5f8c; }
    .rk-chip.is-active { background: #2f80b8; border-color: #2f80b8; color: #fff; font-weight: 600; }
    .rk-event span { display: inline-block; padding: .1rem .6rem; border-radius: 10px 0 10px 0; background: #efa525; color: #1c2111; }
    .rk-table th { font-size: .8rem; text-transform: uppercase; color: #6c757d; font-weight: 600; }
    .rk-table td, .rk-table th { padding-left: .75rem; padding-right: .75rem; }
    .rk-rank { display: inline-flex; align-items: center; justify-content: center; width: 1.9rem; height: 1.9rem; border-radius: 50%; font-weight: 700; font-size: .85rem; background: #f0f1f0; }
    .rk-rank--1 { background: #d4a017; color: #1c2111; }
    .rk-rank--2 { background: #c0c5ca; color: #1c2111; }
    .rk-rank--3 { background: #b0703c; color: #fff; }
    .rk-bars li { display: flex; align-items: center; gap: .6rem; margin-bottom: .35rem; }
    .rk-bars-label { width: 6rem; font-size: .85rem; color: #555; flex-shrink: 0; }
    .rk-bars-bar { height: .8rem; border-radius: 0 6px 6px 0; background: #2f80b8; }
    .rk-bars-value { font-size: .85rem; font-weight: 600; }
    .rk-best { background: #fff6e0; }
</style>
<style>
    .rk-tabs { display: flex; flex-wrap: wrap; gap: .5rem; }
    .rk-tab { padding: .55rem 1.3rem; border-radius: 12px; font-weight: 700; text-decoration: none; color: #24679a; background: #fff; border: 2px solid #2f80b8; }
    .rk-tab:hover, .rk-tab:focus-visible { background: #e6f1fb; color: #24679a; }
    .rk-tab.is-active { background: #2f80b8; color: #fff; }
</style>
