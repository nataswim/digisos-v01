@extends('layouts.committee')

@section('title', 'Catégories de tâches')

@section('content')
@include('committee.work._head', ['title' => 'Catégories des tâches de projet', 'icon' => 'fa-tags', 'lead' => 'Liste commune à tous les projets. Renommer une catégorie met aussi à jour les tâches.'])

<div class="cd-card mb-4" style="height: auto; max-width: 48rem;">
    <ul class="list-unstyled cw-list mb-0">
        @foreach ($categories as $c)
            <li>
                <form method="POST" action="{{ route('committee.projects.categories.update', $c) }}" class="d-flex gap-2 align-items-center">
                    @csrf @method('PUT')
                    <label for="cat-{{ $c->id }}" class="visually-hidden">Catégorie</label>
                    <input type="text" id="cat-{{ $c->id }}" name="label" value="{{ $c->label }}" maxlength="80" required class="form-control form-control-sm">
                    <button class="btn btn-sm btn-outline-primary">OK<span class="visually-hidden"> : {{ $c->label }}</span></button>
                    <button form="delcat-{{ $c->id }}" class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="fas fa-trash" aria-hidden="true"></i><span class="visually-hidden">Supprimer {{ $c->label }}</span></button>
                </form>
                <form id="delcat-{{ $c->id }}" method="POST" action="{{ route('committee.projects.categories.destroy', $c) }}" onsubmit="return confirm('Retirer cette catégorie de la liste ?');">@csrf @method('DELETE')</form>
            </li>
        @endforeach
    </ul>
</div>

<form method="POST" action="{{ route('committee.projects.categories.store') }}" class="cd-card d-flex gap-2 align-items-end" style="height: auto; max-width: 48rem;">
    @csrf
    <div class="flex-grow-1"><label for="new-cat" class="form-label small fw-semibold mb-1">Nouvelle catégorie</label><input type="text" id="new-cat" name="label" maxlength="80" required class="form-control form-control-sm"></div>
    <button class="btn btn-sm btn-primary">Ajouter</button>
</form>
@endsection
