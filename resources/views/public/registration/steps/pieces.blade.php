@php use App\Models\RegistrationFile as F; @endphp
<p class="rg-help">Facultatif : vous pouvez joindre ici des pièces (PDF, JPG ou PNG, 8 Mo maximum), ou les déposer sur papier avec le dossier. Elles restent privées : seul le secrétariat du club y a accès.</p>
@if ($r->files->isNotEmpty())
    <div class="rg-card">
        <h3>Pièces déjà jointes</h3>
        <ul class="list-unstyled mb-0">
            @foreach ($r->files as $f)
                <li class="d-flex flex-wrap gap-2 align-items-center py-1 border-top">
                    <span class="me-auto"><strong>{{ $f->kind_label }}</strong>@if ($f->swimmer) · {{ $f->swimmer->first_name }}@endif — {{ $f->original_name }}</span>
                    <form method="POST" action="{{ route('registration.files.destroy', [$r->token, $f]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-secondary">Retirer</button></form>
                </li>
            @endforeach
        </ul>
    </div>
@endif
<form method="POST" action="{{ route('registration.upload', $r->token) }}" enctype="multipart/form-data" class="rg-card">
    @csrf
    <h3>Ajouter une pièce</h3>
    <div class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label" for="kind">Type</label>
            <select id="kind" name="kind" class="form-select">@foreach (F::KINDS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label" for="swimmer">Pour</label>
            <select id="swimmer" name="swimmer" class="form-select"><option value="">Tout le dossier</option>@foreach ($r->swimmers as $s)<option value="{{ $s->id }}">{{ $s->first_name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label" for="file">Fichier</label><input type="file" id="file" name="file" class="form-control" accept="application/pdf,image/jpeg,image/png" required></div>
        <div class="col-md-2"><button class="btn btn-outline-dark w-100">Joindre</button></div>
    </div>
</form>
<form method="POST" action="{{ route('registration.save', [$r->token, 'pieces']) }}">
    @csrf
    <div class="rg-actions">
        <a href="{{ route('registration.step', [$r->token, 'reglement']) }}" class="btn btn-outline-secondary">← Retour</a>
        <button class="btn btn-rg">Continuer</button>
    </div>
</form>
