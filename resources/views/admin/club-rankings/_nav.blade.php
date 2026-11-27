<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1"><i class="fas fa-ranking-star text-primary me-2" aria-hidden="true"></i>Ranking du club</h1>
        <p class="text-muted mb-0 small">Classements importés d'extraNat, visibles par tous les comptes connectés. Points FFN non conservés.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.club-rankings.index') }}" class="btn {{ $active === 'index' ? 'btn-primary' : 'btn-outline-primary' }}">
            <i class="fas fa-list me-1" aria-hidden="true"></i>Saisons
        </a>
        <a href="{{ route('admin.club-rankings.create') }}" class="btn {{ $active === 'import' ? 'btn-primary' : 'btn-outline-primary' }}">
            <i class="fas fa-file-import me-1" aria-hidden="true"></i>Importer depuis extraNat
        </a>
        <a href="{{ route('club-rankings.index') }}" class="btn btn-outline-secondary" target="_blank" rel="noopener">
            <i class="fas fa-external-link-alt me-1" aria-hidden="true"></i>Voir la page<span class="visually-hidden"> (nouvel onglet)</span>
        </a>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif
