@extends('layouts.committee')

@section('title', $item->exists ? 'Modifier' : ($item->type === 'critique' ? 'Signaler une situation critique' : 'Nouvelle suggestion'))

@section('content')
@php use App\Models\CommitteeSuggestion as S; @endphp
@include('committee.work._head', ['title' => $item->exists ? 'Modifier' : ($item->type === 'critique' ? 'Signaler une situation critique' : 'Nouvelle suggestion'), 'icon' => $item->type === 'critique' ? 'fa-triangle-exclamation' : 'fa-lightbulb'])

@if ($item->type === 'critique')@include('committee.work.suggestions._safety')@endif

<form method="POST" action="{{ $item->exists ? route('committee.suggestions.update', $item) : route('committee.suggestions.store') }}" class="cd-card" style="height: auto; max-width: 56rem;">
    @csrf
    @if ($item->exists) @method('PUT') @endif
    <fieldset class="mb-3">
        <legend class="form-label fw-semibold fs-6">Type</legend>
        @foreach (S::TYPES as $k => $label)
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="type" id="type-{{ $k }}" value="{{ $k }}" @checked(old('type', $item->type) === $k)>
                <label class="form-check-label" for="type-{{ $k }}">{{ $label }}</label>
            </div>
        @endforeach
    </fieldset>
    <div class="mb-3">
        <label for="title" class="form-label fw-semibold">En quelques mots</label>
        <input type="text" id="title" name="title" maxlength="200" required class="form-control" value="{{ old('title', $item->title) }}">
    </div>
    <div class="mb-3">
        <label for="finding" class="form-label fw-semibold">Le constat</label>
        <textarea id="finding" name="finding" rows="5" required class="form-control" aria-describedby="finding-aide">{{ old('finding', $item->finding) }}</textarea>
        <div id="finding-aide" class="form-text">Les faits : ce qui se passe, depuis quand, qui est concerné (sans jugement sur les personnes).</div>
    </div>
    <div class="mb-3">
        <label for="proposal" class="form-label fw-semibold">Ce que je propose comme démarche ou amélioration</label>
        <textarea id="proposal" name="proposal" rows="5" class="form-control">{{ old('proposal', $item->proposal) }}</textarea>
    </div>
    <div class="d-flex gap-2">
        <button class="btn {{ $item->type === 'critique' ? 'btn-danger' : 'btn-primary' }}">{{ $item->exists ? 'Enregistrer' : 'Transmettre au comité' }}</button>
        <a href="{{ $item->exists ? route('committee.suggestions.show', $item) : route('committee.suggestions.index') }}" class="btn btn-link">Annuler</a>
    </div>
</form>
@endsection
