@extends('layouts.committee')

@section('title', 'Modifier une décision')

@section('content')
@include('committee.work._head', ['title' => 'Modifier une décision', 'icon' => 'fa-gavel'])

<div class="cd-card" style="height: auto; max-width: 56rem;">
    <form method="POST" action="{{ route('committee.decisions.update', $decision) }}">
        @csrf @method('PUT')
        @include('committee.work._decision-fields', ['d' => $decision, 'withDate' => true, 'meetings' => $meetings, 'prefix' => 'edec'])
        <div class="d-flex gap-2 mt-3">
            <button class="btn btn-primary">Enregistrer</button>
            <a href="{{ route('committee.decisions.index') }}" class="btn btn-link">Annuler</a>
        </div>
    </form>
</div>
@endsection
