@extends('layouts.committee')

@section('title', 'Créneau n° ' . $slot->number)

@section('content')
@include('committee.work._head', ['title' => 'Créneau bénévoles n° ' . $slot->number . ' — ' . $project->title, 'icon' => 'fa-people-group'])

<form method="POST" action="{{ route('committee.projects.slots.update', [$project, $slot]) }}" class="cd-card" style="height: auto; max-width: 60rem;">
    @csrf @method('PUT')
    @include('committee.projects._slot-fields', ['s' => $slot, 'p' => 'es'])
    <div class="d-flex flex-wrap gap-2 mt-3">
        <button class="btn btn-primary">Enregistrer</button>
        <a href="{{ route('committee.projects.show', [$project, 'onglet' => 'benevoles']) }}" class="btn btn-link">Annuler</a>
        <button form="del-slot" class="btn btn-outline-danger ms-auto"><i class="fas fa-trash me-1" aria-hidden="true"></i>Supprimer le créneau</button>
    </div>
</form>
<form id="del-slot" method="POST" action="{{ route('committee.projects.slots.destroy', [$project, $slot]) }}" onsubmit="return confirm('Supprimer ce créneau ?');">@csrf @method('DELETE')</form>
@endsection
