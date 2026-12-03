{{-- Onglets du ranking : classements / statistiques --}}
<nav class="rk-tabs mb-4" aria-label="Ranking du club">
    <a href="{{ route('club-rankings.index') }}" class="rk-tab {{ $current === 'index' ? 'is-active' : '' }}" @if ($current === 'index') aria-current="page" @endif>Classements</a>
    <a href="{{ route('club-rankings.stats') }}" class="rk-tab {{ $current === 'stats' ? 'is-active' : '' }}" @if ($current === 'stats') aria-current="page" @endif>Statistiques</a>
</nav>
