@extends('layouts.coach')

@section('title', 'Aperçu de l\'import')

@section('content')
@php
    use App\Models\TrainingSession as TS;
    $titles = ['exercices' => "Bibliothèque d'exercices", 'videos' => 'Bibliothèque vidéos', 'seances' => 'Séances ou modèles'];
    $p = $preview;
@endphp
<div class="container-lg">
    <a href="{{ route('coach.transfer.index') }}" class="btn btn-sm btn-outline-secondary mb-3"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Exporter / importer</a>
    <h1 class="h3 fw-bold mb-1">Aperçu de l'import · {{ $titles[$kind] }}</h1>
    <p class="text-muted">Rien n'est encore enregistré. Vérifiez, puis confirmez en bas de page.</p>

    @if ($p['fatal'])
        <div class="alert alert-danger">{{ $p['fatal'] }}</div>
    @elseif ($kind === 'seances')
        @foreach ($p['errors'] as $e)<div class="alert alert-warning py-2">{{ $e }}</div>@endforeach
        <section class="card border-0 shadow-sm mb-3"><div class="card-body">
            <h2 class="h5 fw-bold">{{ count($p['sessions']) }} séance(s)</h2>
            <ul class="mb-0">
                @foreach ($p['sessions'] as $s)
                    <li><span class="badge" style="background: {{ TS::TYPES[$s['type']][2] }}">{{ TS::TYPES[$s['type']][0] }}</span> <strong>{{ $s['title'] }}</strong>
                        <span class="small text-muted">· {{ count($s['content']['items'] ?? []) ?: '' }}{{ isset($s['content']['items']) ? ' exercice(s)' : '' }}{{ isset($s['content']['blocks']) ? count($s['content']['blocks']) . ' bloc(s)' : '' }}{{ isset($s['content']['steps']) ? count($s['content']['steps']) . ' étape(s)' : '' }}@if ($s['rounds'] > 1) · {{ $s['rounds'] }} tours @endif</span></li>
                @endforeach
            </ul>
        </div></section>
        @if ($p['exercises'])
            @php $hows = ['reference' => ['déjà dans la bibliothèque', 'success'], 'video' => ['vidéo de la bibliothèque', 'info'], 'nom' => ['même nom trouvé', 'secondary'], 'creation' => ['sera créé', 'warning'], 'manquant' => ['fiche absente : ignoré', 'danger']]; @endphp
            <section class="card border-0 shadow-sm mb-3"><div class="card-body">
                <h2 class="h5 fw-bold">Exercices utilisés</h2>
                <ul class="list-unstyled mb-0">
                    @foreach ($p['exercises'] as $ref => $m)
                        <li class="py-1 border-bottom">{{ $m['name'] }} <span class="badge bg-{{ $hows[$m['how']][1] }} {{ $hows[$m['how']][1] === 'warning' ? 'text-dark' : '' }}">{{ $hows[$m['how']][0] }}</span></li>
                    @endforeach
                </ul>
            </div></section>
        @endif
        @if ($p['sessions'])
            <form method="POST" action="{{ route('coach.transfer.confirm', [$kind, $token]) }}" class="card border-0 shadow-sm">
                @csrf
                <div class="card-body">
                    <h2 class="h5 fw-bold">Créer en</h2>
                    <div class="form-check"><input class="form-check-input" type="radio" name="mode" id="m-b" value="brouillon" checked><label class="form-check-label" for="m-b"><strong>Séances en brouillon</strong>, à la date :</label>
                        <input type="date" name="date" class="form-control form-control-sm d-inline-block w-auto ms-2 @error('date') is-invalid @enderror" value="{{ old('date', today()->toDateString()) }}" aria-label="Date des séances"></div>
                    <p class="small text-muted ms-4">Elles restent invisibles des adhérents : choisissez ensuite les nageurs, ajustez la date, puis publiez.</p>
                    <div class="form-check mb-3"><input class="form-check-input" type="radio" name="mode" id="m-m" value="modele"><label class="form-check-label" for="m-m"><strong>Modèles de séances</strong> (réutilisables avec « Partir d'un modèle »)</label></div>
                    @error('date')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                    <button class="btn btn-primary"><i class="fas fa-check me-1" aria-hidden="true"></i>Confirmer l'import</button>
                    <a href="{{ route('coach.transfer.index') }}" class="btn btn-link">Annuler</a>
                </div>
            </form>
        @endif
    @else
        <div class="row g-2 mb-3">
            @foreach ([['create', 'à créer', 'success'], ['update', 'à modifier', 'primary'], ['unchanged', 'sans changement', 'secondary'], ['errors', 'ligne(s) en erreur', 'danger']] as [$k, $l, $c])
                <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="h4 fw-bold mb-0 text-{{ $c }}">{{ count($p[$k]) }}</div><div class="small text-muted">{{ $l }}</div></div></div></div>
            @endforeach
        </div>
        @if ($p['ignored'])<div class="alert alert-info py-2 small">Colonnes ignorées (inconnues) : {{ implode(', ', $p['ignored']) }}.</div>@endif
        @if ($p['errors'])
            <section class="card border-0 shadow-sm mb-3 border-start border-danger border-4"><div class="card-body">
                <h2 class="h6 fw-bold text-danger">Lignes en erreur (ignorées si vous confirmez)</h2>
                <ul class="mb-0 small">@foreach ($p['errors'] as $e)<li>Ligne {{ $e['line'] }}@if ($e['name']) ({{ $e['name'] }})@endif : {{ implode(' ; ', $e['messages']) }}</li>@endforeach</ul>
            </div></section>
        @endif
        @foreach ([['update', 'Modifications'], ['create', 'Créations']] as [$k, $l])
            @if ($p[$k])
                <section class="card border-0 shadow-sm mb-3"><div class="card-body">
                    <h2 class="h6 fw-bold">{{ $l }}</h2>
                    <ul class="mb-0 small">
                        @foreach (array_slice($p[$k], 0, 200) as $e)<li>Ligne {{ $e['line'] }} · <strong>{{ $e['name'] }}</strong>@if (! empty($e['changes'])) : {{ implode(', ', $e['changes']) }}@endif</li>@endforeach
                        @if (count($p[$k]) > 200)<li>… et {{ count($p[$k]) - 200 }} autre(s).</li>@endif
                    </ul>
                </div></section>
            @endif
        @endforeach
        @if ($p['create'] || $p['update'])
            <form method="POST" action="{{ route('coach.transfer.confirm', [$kind, $token]) }}">
                @csrf
                <button class="btn btn-primary"><i class="fas fa-check me-1" aria-hidden="true"></i>Confirmer : {{ count($p['create']) }} création(s), {{ count($p['update']) }} modification(s)</button>
                <a href="{{ route('coach.transfer.index') }}" class="btn btn-link">Annuler</a>
            </form>
        @else
            <div class="alert alert-secondary">Aucun changement à enregistrer.</div>
        @endif
    @endif
</div>
@endsection
