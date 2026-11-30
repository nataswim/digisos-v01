@extends('layouts.committee')

@section('title', 'Tâche n° ' . $task->number)

@section('content')
@include('committee.work._head', ['title' => 'Tâche n° ' . $task->number . ' — ' . $project->title, 'icon' => 'fa-list-check'])
<datalist id="pj-categories">@foreach ($categories as $c)<option value="{{ $c }}"></option>@endforeach</datalist>

<form method="POST" action="{{ route('committee.projects.tasks.update', [$project, $task]) }}" class="cd-card" style="height: auto; max-width: 60rem;">
    @csrf @method('PUT')
    @include('committee.projects._task-fields', ['t' => $task, 'p' => 'et', 'full' => true])
    <div class="d-flex flex-wrap gap-2 mt-3">
        <button class="btn btn-primary">Enregistrer</button>
        <a href="{{ route('committee.projects.show', [$project, 'onglet' => 'taches']) }}#tache-{{ $task->id }}" class="btn btn-link">Annuler</a>
        <button form="del-task" class="btn btn-outline-danger ms-auto"><i class="fas fa-trash me-1" aria-hidden="true"></i>Supprimer la tâche</button>
    </div>
</form>
<form id="del-task" method="POST" action="{{ route('committee.projects.tasks.destroy', [$project, $task]) }}" onsubmit="return confirm('Supprimer cette tâche ?');">@csrf @method('DELETE')</form>
@endsection
