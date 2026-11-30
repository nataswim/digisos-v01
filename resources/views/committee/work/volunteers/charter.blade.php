@extends('layouts.committee')

@section('title', 'Charte du bénévole')

@section('content')
@include('committee.work._head', ['title' => 'Charte du bénévole', 'icon' => 'fa-handshake-angle', 'lead' => 'Texte proposé, à corriger et adapter par le comité.'])

<form method="POST" action="{{ route('committee.volunteers.charter.update') }}" class="cd-card" style="height: auto;">
    @csrf @method('PUT')
    <label for="value" class="visually-hidden">Texte de la charte</label>
    <textarea id="value" name="value" rows="28" class="form-control" required>{{ old('value', $setting->value) }}</textarea>
    @if ($setting->exists && $setting->editor)<p class="small text-muted mt-2 mb-0">Dernière modification le {{ $setting->updated_at->format('d/m/Y') }} par {{ $setting->editor->display_name }}.</p>@endif
    <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary">Enregistrer</button>
        <a href="{{ route('committee.volunteers.index') }}" class="btn btn-link">Annuler</a>
    </div>
</form>
@endsection
