@extends('layouts.committee')

@section('title', 'Missions types')

@section('content')
@include('committee.work._head', ['title' => 'Missions types des bénévoles', 'icon' => 'fa-id-badge', 'lead' => 'Liste proposée, à adapter : elle sert à remplir les fiches bénévoles.'])

<div class="cd-card mb-4" style="height: auto;">
    <ul class="list-unstyled cw-list mb-0">
        @foreach ($types as $t)
            <li>
                <form method="POST" action="{{ route('committee.volunteers.missions.update', $t) }}" class="row g-2 align-items-center">
                    @csrf @method('PUT')
                    <div class="col-md-4">
                        <label for="l-{{ $t->id }}" class="visually-hidden">Mission</label>
                        <input type="text" id="l-{{ $t->id }}" name="label" value="{{ $t->label }}" maxlength="120" required class="form-control form-control-sm fw-semibold">
                    </div>
                    <div class="col-md-6">
                        <label for="d-{{ $t->id }}" class="visually-hidden">Description</label>
                        <input type="text" id="d-{{ $t->id }}" name="description" value="{{ $t->description }}" maxlength="255" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 d-flex gap-1">
                        <button class="btn btn-sm btn-outline-primary">OK<span class="visually-hidden"> : {{ $t->label }}</span></button>
                        <button form="del-{{ $t->id }}" class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="fas fa-trash" aria-hidden="true"></i><span class="visually-hidden">Supprimer {{ $t->label }}</span></button>
                    </div>
                </form>
                <form id="del-{{ $t->id }}" method="POST" action="{{ route('committee.volunteers.missions.destroy', $t) }}" onsubmit="return confirm('Supprimer cette mission de la liste ?');">@csrf @method('DELETE')</form>
            </li>
        @endforeach
    </ul>
</div>

<div class="cd-card" style="height: auto;">
    <h2>Ajouter une mission</h2>
    <form method="POST" action="{{ route('committee.volunteers.missions.store') }}" class="row g-2 align-items-end">
        @csrf
        <div class="col-md-4"><label for="nl" class="form-label small fw-semibold mb-1">Mission</label><input type="text" id="nl" name="label" maxlength="120" required class="form-control form-control-sm"></div>
        <div class="col-md-6"><label for="nd" class="form-label small fw-semibold mb-1">Description (facultatif)</label><input type="text" id="nd" name="description" maxlength="255" class="form-control form-control-sm"></div>
        <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Ajouter</button></div>
    </form>
</div>
@endsection
