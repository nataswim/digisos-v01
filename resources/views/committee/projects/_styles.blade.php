@once
@push('styles')
<style>
    .pj-progress { height: .6rem; background: #e6ebef; border-radius: 99px; overflow: hidden; }
    .pj-progress-bar { height: 100%; background: linear-gradient(90deg, #2f80b8, #157a5a); -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .pj-prio { font-size: .72rem; font-weight: 700; padding: .15em .5em; border-radius: 4px; text-transform: uppercase; }
    .pj-prio--haute { background: #fbe4e6; color: #b02a37; }
    .pj-prio--moyenne { background: #fff3d6; color: #8a5a00; }
    .pj-prio--basse { background: #eceff1; color: #455a64; }
    .pj-status { font-size: .78rem; font-weight: 600; padding: .25em .6em; border-radius: 99px; white-space: nowrap; }
    .pj-status--a_faire { background: #e3f0f9; color: #1d5f8c; }
    .pj-status--en_cours { background: #fff3d6; color: #8a5a00; }
    .pj-status--termine { background: #dff3ea; color: #157a5a; }
    .pj-status--annule { background: #eceff1; color: #6b7a85; text-decoration: line-through; }
    .pj-phase { background: #1d5f8c; color: #fff; border-radius: 8px; padding: .55rem .9rem; margin: 1.5rem 0 .6rem; }
    .pj-phase h3 { font-size: 1rem; margin: 0; font-weight: 700; color: #fff; }
    .pj-phase p { margin: 0; font-size: .82rem; opacity: .9; }
    .pj-task { background: #fff; border: 1px solid #e3e8ec; border-left: 4px solid #cfd8de; border-radius: 8px; padding: .7rem .9rem; margin-bottom: .5rem; }
    .pj-task--late { border-left-color: #b02a37; background: #fff8f8; }
    .pj-task--termine { border-left-color: #157a5a; opacity: .85; }
    .pj-task--annule { opacity: .6; }
    .pj-meta { font-size: .82rem; color: #555; display: flex; flex-wrap: wrap; gap: .2rem .9rem; }
    .pj-slot-short { background: #fff4f4 !important; }
    details > summary { list-style: none; }
    details > summary::-webkit-details-marker { display: none; }
</style>
@endpush
@endonce
