@extends('layouts.committee')

@section('title', 'Modifier une échéance')

@section('content')
@include('committee.work._head', ['title' => 'Modifier une échéance', 'icon' => 'fa-calendar-day'])

<div class="cd-card" style="height: auto; max-width: 56rem;">
    <form method="POST" action="{{ route('committee.deadlines.update', $deadline) }}">
        @csrf @method('PUT')
        @include('committee.work._deadline-fields', ['dl' => $deadline, 'members' => $members, 'prefix' => 'edl'])
        <div class="d-flex gap-2 mt-3">
            <button class="btn btn-primary">Enregistrer</button>
            <a href="{{ route('committee.deadlines.index') }}" class="btn btn-link">Annuler</a>
        </div>
    </form>
    <form method="POST" action="{{ route('committee.deadlines.destroy', $deadline) }}" class="mt-3" onsubmit="return confirm('Supprimer cette échéance ?');">
        @csrf @method('DELETE')
        <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1" aria-hidden="true"></i>Supprimer</button>
    </form>
</div>
@endsection
