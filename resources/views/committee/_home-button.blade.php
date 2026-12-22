{{-- Retour au tableau de bord du comité (remplace les menus horizontaux des pages) --}}
<a href="{{ route('committee.dashboard', request('saison') ? ['saison' => request('saison')] : []) }}" class="btn btn-sm cd-home-btn">
    <i class="fas fa-house me-1" aria-hidden="true"></i>Accueil · voir plus
</a>
@once
@push('styles')
<style>
    .espace .cd-home-btn { background: #f9be38 !important; color: #1c2111 !important; border: 1px solid #e3a91f !important; font-weight: 700; border-radius: 999px; padding: .35rem .9rem; box-shadow: 0 2px 6px rgba(0, 0, 0, .08); }
    .espace .cd-home-btn:hover, .espace .cd-home-btn:focus-visible { background: #1c2111 !important; color: #f9be38 !important; border-color: #1c2111 !important; }
</style>
@endpush
@endonce
