@extends('layouts.committee')

@section('title', 'Modifier la fiche bénévole')

@section('content')
@include('committee.work._head', ['title' => 'Fiche bénévole — ' . $user->display_name, 'icon' => 'fa-id-badge', 'lead' => 'Modifier le rôle, les missions, les actions ou les responsabilités demande une nouvelle validation par le bénévole.'])

<form method="POST" action="{{ route('committee.volunteers.update', $user) }}" class="cd-card" style="height: auto;">
    @csrf @method('PUT')
    <div class="mb-3">
        <label for="role" class="form-label fw-semibold">Fonction ou rôle</label>
        <input type="text" id="role" name="role" maxlength="150" class="form-control" value="{{ old('role', $profile->role) }}" placeholder="Ex. : trésorier, responsable des compétitions">
    </div>
    <fieldset class="mb-3">
        <legend class="form-label fw-semibold fs-6">Missions types</legend>
        <div class="row g-1">
            @foreach ($missionTypes as $t)
                <div class="col-md-6">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="mission_type_ids[]" value="{{ $t->id }}" id="mt-{{ $t->id }}" @checked(in_array($t->id, old('mission_type_ids', $profile->mission_type_ids ?? [])))>
                        <label class="form-check-label" for="mt-{{ $t->id }}">{{ $t->label }}@if ($t->description) <span class="small text-muted">— {{ $t->description }}</span>@endif</label>
                    </div>
                </div>
            @endforeach
        </div>
        <a href="{{ route('committee.volunteers.missions') }}" class="small">Modifier la liste des missions types</a>
    </fieldset>
    <div class="row g-3">
        <div class="col-md-6">
            <label for="missions" class="form-label fw-semibold">Missions (ce qu'il fait au sein de l'association)</label>
            <textarea id="missions" name="missions" rows="5" class="form-control">{{ old('missions', $profile->missions) }}</textarea>
        </div>
        <div class="col-md-6">
            <label for="actions" class="form-label fw-semibold">Actions et interventions</label>
            <textarea id="actions" name="actions" rows="5" class="form-control" placeholder="Ex. : compétitions à domicile, stage de février, permanences d'inscription…">{{ old('actions', $profile->actions) }}</textarea>
        </div>
        <div class="col-12">
            <label for="responsibilities" class="form-label fw-semibold">Responsabilités (ce dont il répond)</label>
            <textarea id="responsibilities" name="responsibilities" rows="4" class="form-control">{{ old('responsibilities', $profile->responsibilities) }}</textarea>
        </div>
        <div class="col-md-6">
            <label for="availability" class="form-label fw-semibold">Disponibilités</label>
            <textarea id="availability" name="availability" rows="3" class="form-control">{{ old('availability', $profile->availability) }}</textarea>
        </div>
        <div class="col-md-6">
            <label for="skills" class="form-label fw-semibold">Compétences</label>
            <textarea id="skills" name="skills" rows="3" class="form-control">{{ old('skills', $profile->skills) }}</textarea>
        </div>
    </div>
    <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary">Enregistrer la fiche</button>
        <a href="{{ route('committee.volunteers.show', $user) }}" class="btn btn-link">Annuler</a>
    </div>
</form>
@endsection
