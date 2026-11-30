@extends('layouts.committee')

@section('title', $project->exists ? 'Modifier le projet' : 'Nouveau projet')

@section('content')
@include('committee.work._head', ['title' => $project->exists ? 'Modifier : ' . $project->title : 'Nouveau projet', 'icon' => 'fa-diagram-project'])

<form method="POST" action="{{ $project->exists ? route('committee.projects.update', $project) : route('committee.projects.store') }}" class="cd-card" style="height: auto; max-width: 52rem;">
    @csrf
    @if ($project->exists) @method('PUT') @endif
    <div class="mb-3">
        <label for="title" class="form-label fw-semibold">Titre</label>
        <input type="text" id="title" name="title" maxlength="200" required class="form-control" value="{{ old('title', $project->title) }}" placeholder="Ex. : Meeting de Bressuire 2027">
    </div>
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="event_date" class="form-label fw-semibold">Date de l'événement</label>
            <input type="date" id="event_date" name="event_date" class="form-control" value="{{ old('event_date', $project->event_date?->toDateString()) }}">
        </div>
        <div class="col-md-6">
            <label for="status" class="form-label fw-semibold">Statut</label>
            <select id="status" name="status" class="form-select">
                @foreach (\App\Models\CommitteeProject::STATUSES as $k => $label)<option value="{{ $k }}" @selected(old('status', $project->status) === $k)>{{ $label }}</option>@endforeach
            </select>
        </div>
    </div>
    <div class="mb-3">
        <label for="description" class="form-label fw-semibold">Description</label>
        <textarea id="description" name="description" rows="5" class="form-control">{{ old('description', $project->description) }}</textarea>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-primary">Enregistrer</button>
        <a href="{{ $project->exists ? route('committee.projects.show', $project) : route('committee.projects.index') }}" class="btn btn-link">Annuler</a>
    </div>
</form>
@endsection
