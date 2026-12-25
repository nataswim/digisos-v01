@push('styles')
<meta name="robots" content="noindex, nofollow">
@include('partials.club-data-styles')
<style>
    .rg { background: #fff; }
    .rg h2.rg-title { background: #12344d; color: #efa425; font-size: clamp(1.25rem, 2.2vw, 1.6rem); font-weight: 800; padding: .65rem 1rem; margin: 0 0 1rem; }
    .rg-steps { display: flex; flex-wrap: wrap; gap: 0; border: 1px solid #ddd; margin-bottom: 1.5rem; counter-reset: s; }
    .rg-steps a, .rg-steps span { flex: 1 1 0; min-width: 8rem; padding: .55rem .7rem; font-size: .85rem; font-weight: 700; text-decoration: none; color: #35434b; background: #f5f5f5; border-right: 1px solid #ddd; }
    .rg-steps .is-done { background: #e8f1ea; color: #1f5130; }
    .rg-steps .is-active { background: #12344d; color: #efa425; }
    .rg-steps small { display: block; font-weight: 500; opacity: .8; }
    .rg-card { border: 1px solid #ddd; border-left: 4px solid #12344d; background: #fff; padding: 1rem 1.1rem; margin-bottom: 1rem; }
    .rg-card h3 { font-size: 1.05rem; font-weight: 800; color: #12344d; margin-bottom: .8rem; }
    .rg .form-label { font-weight: 600; }
    .rg-help { font-size: .85rem; color: #5a6270; }
    .rg-total { background: #12344d; color: #fff; padding: 1rem 1.2rem; }
    .rg-total strong { color: #efa425; font-size: 1.4rem; }
    .rg-choice { display: flex; flex-wrap: wrap; gap: .5rem; }
    .rg-choice label { border: 1px solid #c9d3dc; padding: .45rem .8rem; cursor: pointer; margin: 0; font-weight: 600; }
    .rg-choice input { margin-right: .35rem; }
    .rg-qs td, .rg-qs th { vertical-align: middle; }
    .rg-actions { display: flex; flex-wrap: wrap; gap: .5rem; justify-content: space-between; border-top: 1px solid #ddd; padding-top: 1rem; margin-top: 1.5rem; }
    .rg .btn-rg { background: #12344d; color: #efa425; font-weight: 800; border: 0; padding: .6rem 1.2rem; }
    .rg .btn-rg:hover, .rg .btn-rg:focus-visible { background: #0c2536; color: #ffc65c; }
</style>
@endpush
