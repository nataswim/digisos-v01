{{--
    Barre de navigation fixe en bas de l'écran, seulement sur téléphone (< 768 px).
    Boutons accessibles au pouce : Accueil, Calendrier, Horaires, Mon compte.
    « Mon compte » mène à la connexion pour un visiteur, au tableau de bord pour un compte connecté.
--}}
@php
    $mbnItems = [
        ['label' => 'Accueil',    'icon' => 'fa-house',         'url' => route('home'),               'active' => request()->routeIs('home')],
        ['label' => 'Calendrier', 'icon' => 'fa-calendar-days', 'url' => route('competitions.index'), 'active' => request()->routeIs('competitions.*')],
        ['label' => 'Horaires',   'icon' => 'fa-clock',         'url' => route('schedule'),           'active' => request()->routeIs('schedule')],
    ];
    $mbnUnread = 0;
    if (auth()->check()) {
        try { $mbnUnread = \App\Models\Conversation::unreadCountFor(auth()->user()); } catch (\Throwable $e) { $mbnUnread = 0; }
    }
@endphp

{{-- Espace réservé en fin de page pour que la barre ne cache pas le bas du pied de page --}}
<div class="mbn-spacer d-md-none" aria-hidden="true"></div>

<nav class="mobile-bottom-nav d-md-none" aria-label="Navigation rapide">
    @foreach ($mbnItems as $item)
        <a href="{{ $item['url'] }}" class="mbn-link {{ $item['active'] ? 'is-active' : '' }}" @if ($item['active']) aria-current="page" @endif>
            <i class="fas {{ $item['icon'] }}" aria-hidden="true"></i>
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach

    @auth
        <a href="{{ get_dashboard_route() }}" class="mbn-link mbn-account" aria-label="Mon compte{{ $mbnUnread ? ' — ' . $mbnUnread . ' message(s) non lu(s)' : '' }}">
            <span class="mbn-avatar" aria-hidden="true">
                {{ mb_strtoupper(mb_substr(auth()->user()->first_name ?: auth()->user()->name, 0, 1)) }}
                @if ($mbnUnread)
                    <span class="mbn-badge">{{ $mbnUnread > 9 ? '9+' : $mbnUnread }}</span>
                @endif
            </span>
            <span>Mon compte</span>
        </a>
    @else
        <a href="{{ route('login') }}" class="mbn-link mbn-account {{ request()->routeIs('login') ? 'is-active' : '' }}">
            <i class="fas fa-circle-user" aria-hidden="true"></i>
            <span>Mon compte</span>
        </a>
    @endauth
</nav>

<style>
    .mobile-bottom-nav {
        position: fixed; left: 0; right: 0; bottom: 0; z-index: 1070;
        display: flex; justify-content: space-around; align-items: stretch;
        background: #fff; border-top: 1px solid rgba(0,0,0,.1);
        box-shadow: 0 -4px 16px rgba(0,0,0,.08);
        padding-bottom: env(safe-area-inset-bottom, 0);
    }
    .mbn-spacer { flex-shrink: 0; height: calc(64px + env(safe-area-inset-bottom, 0px)); }
    .mobile-bottom-nav .mbn-link {
        flex: 1 1 0; min-height: 58px; padding: 6px 2px;
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 3px;
        color: #5a6270; text-decoration: none; font-size: .72rem; font-weight: 600; line-height: 1.1;
    }
    .mobile-bottom-nav .mbn-link i { font-size: 1.25rem; }
    .mobile-bottom-nav .mbn-link.is-active,
    .mobile-bottom-nav .mbn-link:hover,
    .mobile-bottom-nav .mbn-link:focus-visible { color: #000; }
    .mobile-bottom-nav .mbn-link.is-active { box-shadow: inset 0 3px 0 #000; }
    .mobile-bottom-nav .mbn-account { color: #fff; background: #000; }
    .mobile-bottom-nav .mbn-account:hover,
    .mobile-bottom-nav .mbn-account:focus-visible,
    .mobile-bottom-nav .mbn-account.is-active { color: #fff; filter: brightness(.95); box-shadow: none; }
    .mobile-bottom-nav .mbn-avatar {
        position: relative; width: 26px; height: 26px; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        background: #fff; color: #000; font-size: .85rem; font-weight: 700;
    }
    .mobile-bottom-nav .mbn-badge {
        position: absolute; top: -6px; right: -10px; min-width: 18px; height: 18px; padding: 0 4px;
        border-radius: 9px; background: #dc3545; color: #fff; font-size: .65rem; line-height: 18px; text-align: center;
        border: 2px solid #fff;
    }
    @media (max-width: 767.98px) {
        .social-share-sticky { bottom: calc(76px + env(safe-area-inset-bottom, 0px)) !important; }
        .cookie-consent { bottom: calc(72px + env(safe-area-inset-bottom, 0px)) !important; }
    }
    @media print { .mobile-bottom-nav { display: none !important; } }
</style>
