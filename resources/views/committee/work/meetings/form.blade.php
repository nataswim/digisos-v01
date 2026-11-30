@extends('layouts.committee')

@section('title', $meeting->exists ? 'Modifier la réunion' : 'Nouvelle réunion')

@section('content')
@include('committee.work._head', ['title' => $meeting->exists ? 'Modifier la réunion' : 'Nouvelle réunion', 'icon' => 'fa-people-roof'])

<div class="cd-card" style="height: auto; max-width: 48rem;">
    <form method="POST" action="{{ $meeting->exists ? route('committee.meetings.update', $meeting) : route('committee.meetings.store') }}">
        @csrf
        @if ($meeting->exists) @method('PUT') @endif
        <div class="mb-3">
            <label for="title" class="form-label fw-semibold">Intitulé</label>
            <input type="text" id="title" name="title" maxlength="150" required class="form-control" value="{{ old('title', $meeting->title ?? 'Réunion du comité directeur') }}">
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="starts_at" class="form-label fw-semibold">Date et heure</label>
                <input type="datetime-local" id="starts_at" name="starts_at" required class="form-control" value="{{ old('starts_at', $meeting->starts_at?->format('Y-m-d\TH:i')) }}">
            </div>
            <div class="col-md-6">
                <label for="location" class="form-label fw-semibold">Lieu (facultatif)</label>
                <input type="text" id="location" name="location" maxlength="150" class="form-control" value="{{ old('location', $meeting->location) }}" placeholder="Ex. : club-house">
            </div>
            <div class="col-md-8">
                <label for="visio_url" class="form-label fw-semibold">Lien de visio (facultatif)</label>
                <input type="url" id="visio_url" name="visio_url" maxlength="255" class="form-control" value="{{ old('visio_url', $meeting->visio_url) }}" placeholder="https://…">
            </div>
            @if ($meeting->exists)
                <div class="col-md-4">
                    <label for="status" class="form-label fw-semibold">Statut</label>
                    <select id="status" name="status" class="form-select">
                        @foreach (\App\Models\CommitteeMeeting::STATUSES as $k => $label)
                            <option value="{{ $k }}" @selected(old('status', $meeting->status) === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a href="{{ $meeting->exists ? route('committee.meetings.show', $meeting) : route('committee.meetings.index') }}" class="btn btn-link">Annuler</a>
        </div>
    </form>
</div>
@endsection
