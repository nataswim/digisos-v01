<style>
    .pi-list { list-style: none; padding: 0; margin: 0; }
    .pi-session { display: grid; grid-template-columns: minmax(12rem, 1.3fr) minmax(10rem, 1fr) auto; gap: .75rem 1rem; align-items: center;
        padding: .9rem 1rem; border: 1px solid #e3e8ec; border-left: 5px solid #8a96a3; border-radius: 10px; background: #fff; margin-bottom: .6rem; }
    .pi-session--present { border-left-color: #157a5a; }
    .pi-session--absent { border-left-color: #b02a37; background: #fdf3f4; }
    .pi-when { display: flex; flex-direction: column; }
    .pi-day { font-weight: 700; }
    .pi-time, .pi-place { font-size: .85rem; color: #555; }
    .pi-badge { font-size: .85rem; padding: .4em .7em; }
    .pi-badge--present { background: #157a5a; }
    .pi-badge--absent { background: #b02a37; }
    .pi-badge--attendu { background: #e9ecef; color: #1c2111; }
    .pi-badge--extra { background: #2e80b8; }
    .pi-session--extra { border-left-color: #2e80b8; border-style: dashed; border-left-style: solid; }
    .pi-actions { display: flex; gap: .5rem; align-items: flex-start; flex-wrap: wrap; justify-content: flex-end; }
    .pi-btn { min-width: 7.5rem; min-height: 2.75rem; }
    .pi-absent > summary { list-style: none; cursor: pointer; }
    .pi-absent > summary::-webkit-details-marker { display: none; }
    .pi-absent[open] > summary { margin-bottom: .5rem; }
    .pi-absent-form { width: 16rem; max-width: 100%; }
    @media (max-width: 767.98px) {
        .pi-session { grid-template-columns: 1fr; }
        .pi-actions { justify-content: stretch; }
        .pi-actions form, .pi-absent { flex: 1 1 8rem; }
        .pi-btn { width: 100%; }
        .pi-absent-form { width: 100%; }
    }
</style>
