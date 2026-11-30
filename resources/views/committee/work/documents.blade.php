@extends('layouts.committee')

@section('title', 'Documents du comité')

@section('content')
@include('committee.work._head', ['title' => 'Documents du comité', 'icon' => 'fa-folder-open', 'lead' => 'Statuts, règlement, PV d\'AG, conventions, assurances… Visibles et téléchargeables par le comité seulement.'])

<div class="cd-card mb-4 cd-noprint" style="height: auto;">
    <details @if ($errors->any()) open @endif>
        <summary class="btn btn-primary"><i class="fas fa-upload me-1" aria-hidden="true"></i>Ajouter un document</summary>
        <form method="POST" action="{{ route('committee.documents.store') }}" enctype="multipart/form-data" class="row g-2 mt-2 align-items-end">
            @csrf
            <div class="col-md-4">
                <label for="file" class="form-label small fw-semibold mb-1">Fichier (20 Mo maximum)</label>
                <input type="file" id="file" name="file" required class="form-control form-control-sm" accept=".{{ implode(',.', \App\Models\CommitteeDocument::EXTENSIONS) }}">
            </div>
            <div class="col-md-3">
                <label for="title" class="form-label small fw-semibold mb-1">Titre (facultatif)</label>
                <input type="text" id="title" name="title" maxlength="200" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label for="folder" class="form-label small fw-semibold mb-1">Dossier</label>
                <select id="folder" name="folder" class="form-select form-select-sm">
                    @foreach ($folders as $f)<option value="{{ $f }}">{{ $f }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="new_folder" class="form-label small fw-semibold mb-1">ou nouveau dossier</label>
                <input type="text" id="new_folder" name="new_folder" maxlength="80" class="form-control form-control-sm">
            </div>
            <div class="col-md-1"><button class="btn btn-sm btn-primary w-100">Ajouter</button></div>
        </form>
    </details>
</div>

@forelse ($byFolder as $folder => $docs)
    <section class="cd-card mb-3" style="height: auto;">
        <h2><i class="fas fa-folder text-warning me-2" aria-hidden="true"></i>{{ $folder }} <span class="small text-muted fw-normal">({{ $docs->count() }})</span></h2>
        <ul class="list-unstyled cw-list mb-0">
            @foreach ($docs as $doc)
                <li class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                    <div>
                        <a href="{{ route('committee.documents.download', $doc) }}" class="fw-semibold"><i class="fas fa-file-arrow-down me-1" aria-hidden="true"></i>{{ $doc->title }}</a>
                        <div class="small text-muted">{{ strtoupper(pathinfo($doc->original_name, PATHINFO_EXTENSION)) }} · {{ $doc->size_label }} · ajouté le {{ $doc->created_at->format('d/m/Y') }}@if ($doc->uploader) par {{ $doc->uploader->display_name }}@endif</div>
                    </div>
                    <form method="POST" action="{{ route('committee.documents.destroy', $doc) }}" class="cd-noprint" onsubmit="return confirm('Supprimer ce document ?');">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-link text-danger">Supprimer<span class="visually-hidden"> : {{ $doc->title }}</span></button>
                    </form>
                </li>
            @endforeach
        </ul>
    </section>
@empty
    <div class="cd-card" style="height: auto;"><p class="text-muted small mb-0">Aucun document pour l'instant.</p></div>
@endforelse
@endsection
