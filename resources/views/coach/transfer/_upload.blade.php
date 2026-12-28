{{-- Envoi d'un fichier à importer (administrateurs). Variables : $kind, $accept, $label --}}
<form method="POST" action="{{ route('coach.transfer.upload', $kind) }}" enctype="multipart/form-data" class="border-top pt-3">
    @csrf
    <label for="up-{{ $kind }}" class="form-label small fw-semibold mb-1"><i class="fas fa-file-import me-1" aria-hidden="true"></i>{{ $label }}</label>
    <div class="d-flex gap-2">
        <input type="file" id="up-{{ $kind }}" name="fichier" accept="{{ $accept }}" class="form-control form-control-sm @error('fichier') is-invalid @enderror" required>
        <button class="btn btn-sm btn-outline-primary text-nowrap">Voir l'aperçu</button>
    </div>
    @error('fichier')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</form>
