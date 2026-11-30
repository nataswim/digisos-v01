@extends('layouts.committee')

@section('title', 'Modifier une action')

@section('content')
@include('committee.work._head', ['title' => 'Modifier une action', 'icon' => 'fa-list-check'])

<div class="cd-card" style="height: auto; max-width: 56rem;">
    <form method="POST" action="{{ route('committee.tasks.update', $task) }}">
        @csrf @method('PUT')
        @include('committee.work._task-fields', ['t' => $task, 'members' => $members, 'prefix' => 'etask'])
        <div class="d-flex flex-wrap gap-2 mt-3">
            <button class="btn btn-primary">Enregistrer</button>
            <a href="{{ route('committee.tasks.index') }}" class="btn btn-link">Annuler</a>
        </div>
    </form>
    <form method="POST" action="{{ route('committee.tasks.destroy', $task) }}" class="mt-3" onsubmit="return confirm('Supprimer cette action ?');">
        @csrf @method('DELETE')
        <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1" aria-hidden="true"></i>Supprimer l'action</button>
    </form>
</div>
@endsection
