@extends('layouts.committee')

@section('title', 'Nouveau vote')

@section('content')
@include('committee.work._head', ['title' => 'Nouveau vote en ligne', 'icon' => 'fa-check-to-slot'])

<div class="cd-card" style="height: auto; max-width: 48rem;">
    <form method="POST" action="{{ route('committee.polls.store') }}">
        @csrf
        <div class="mb-3">
            <label for="question" class="form-label fw-semibold">Question</label>
            <input type="text" id="question" name="question" maxlength="255" required class="form-control" value="{{ old('question') }}" placeholder="Ex. : Validez-vous l'achat de 20 planches de natation ?">
        </div>
        <div class="mb-3">
            <label for="details" class="form-label fw-semibold">Explications (facultatif)</label>
            <textarea id="details" name="details" rows="3" class="form-control">{{ old('details') }}</textarea>
        </div>
        <fieldset class="mb-3">
            <legend class="form-label fw-semibold fs-6">Réponses possibles</legend>
            @for ($i = 0; $i < 6; $i++)
                <label for="opt-{{ $i }}" class="visually-hidden">Réponse {{ $i + 1 }}</label>
                <input type="text" id="opt-{{ $i }}" name="options[]" maxlength="100" class="form-control form-control-sm mb-1"
                       value="{{ old('options.' . $i, $defaults[$i] ?? '') }}" placeholder="Réponse {{ $i + 1 }} (facultatif)">
            @endfor
            <div class="form-text">Par défaut : Pour, Contre, Abstention (le résultat peut alors être inscrit au registre des décisions).</div>
        </fieldset>
        <div class="mb-3" style="max-width: 18rem;">
            <label for="closes_at" class="form-label fw-semibold">Clôture du vote</label>
            <input type="datetime-local" id="closes_at" name="closes_at" required class="form-control" value="{{ old('closes_at', now()->addDays(3)->setTime(20, 0)->format('Y-m-d\TH:i')) }}">
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary">Ouvrir le vote</button>
            <a href="{{ route('committee.polls.index') }}" class="btn btn-link">Annuler</a>
        </div>
    </form>
</div>
@endsection
