{{-- Justificatifs PDF d'une recette ou d'un devis. Variables : $item, $files, $openRoute, $deleteRoute, $canEdit, $title, $empty --}}
<div class="cd-card mb-3" style="height: auto;">
    <h2>{{ $title }} ({{ $files->count() }})</h2>
    @forelse ($files as $f)
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-2">
            <a href="{{ route($openRoute, [$item, $f]) }}" target="_blank" rel="noopener" class="fw-semibold">
                <i class="fas fa-file-pdf text-danger me-1" aria-hidden="true"></i>{{ $f->original_name }}<span class="visually-hidden"> (nouvel onglet)</span>
            </a>
            <span class="small text-muted">{{ number_format($f->size / 1024, 0, ',', ' ') }} Ko · {{ $f->uploader?->display_name }}</span>
            @if ($canEdit)
                <form method="POST" action="{{ route($deleteRoute, [$item, $f]) }}" onsubmit="return confirm('Retirer ce fichier ?');">@csrf @method('DELETE')
                    <button class="btn btn-sm btn-link text-danger p-0">Retirer</button></form>
            @endif
        </div>
    @empty
        <p class="small text-muted mb-0">{{ $empty }}</p>
    @endforelse
    <p class="small text-muted mt-2 mb-0"><i class="fas fa-lock me-1" aria-hidden="true"></i>Fichiers privés : ouverts seulement depuis cet espace, chaque ouverture est enregistrée.</p>
</div>
