@extends('layouts.committee')

@section('title', 'Suivi des actions')

@section('content')
@include('committee.work._head', ['title' => 'Suivi des actions', 'icon' => 'fa-list-check', 'lead' => 'Qui fait quoi, pour quand.'])

<div class="cd-card mb-4 cd-noprint" style="height: auto;">
    <details @if ($errors->any()) open @endif>
        <summary class="btn btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Nouvelle action</summary>
        <form method="POST" action="{{ route('committee.tasks.store') }}" class="mt-3">
            @csrf
            @include('committee.work._task-fields', ['members' => $members, 'prefix' => 'ntask'])
            <button class="btn btn-primary btn-sm mt-2">Ajouter</button>
        </form>
    </details>
</div>

<nav class="cd-tabs mb-3 cd-noprint" aria-label="Filtrer les actions">
    @foreach (\App\Http\Controllers\Committee\TaskController::FILTERS as $k => $label)
        <a href="{{ route('committee.tasks.index', ['filtre' => $k]) }}" class="cd-tab {{ $filter === $k ? 'is-active' : '' }}" @if ($filter === $k) aria-current="page" @endif>
            {{ $label }}@isset($counts[$k]) <span class="badge {{ $k === 'retard' && $counts[$k] ? 'bg-danger' : 'bg-secondary' }} ms-1">{{ $counts[$k] }}</span>@endisset
        </a>
    @endforeach
</nav>

<div class="cd-card" style="height: auto;">
    @if ($tasks->isEmpty())
        <p class="text-muted small mb-0">Aucune action.</p>
    @else
        <ul class="list-unstyled cw-list mb-0">
            @foreach ($tasks as $task)
                @include('committee.work._task-row', ['task' => $task])
            @endforeach
        </ul>
        <div class="mt-3">{{ $tasks->links() }}</div>
    @endif
</div>
@endsection
