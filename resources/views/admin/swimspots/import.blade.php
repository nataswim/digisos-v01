@extends('layouts.admin')

@section('title', 'Où nager — import du recensement')

@section('content')
@php use App\Models\SwimSpot as S; @endphp
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="h3 mb-1"><i class="fas fa-cloud-download-alt text-primary me-2" aria-hidden="true"></i>Import du recensement des équipements sportifs</h1>
        <p class="text-muted mb-0">Données publiques du ministère des Sports (Data ES, Licence Ouverte 2.0). Un nouvel import ne remplace jamais ce que vous avez saisi ou corrigé : il ne remplit que les champs vides et ajoute les nouveaux bassins.</p>
    </div>
    <a href="{{ route('admin.swimspots.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Où nager</a>
</div>

@if ($errors->any())<div class="alert alert-danger" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

@if (! $preview)
    <form method="POST" action="{{ route('admin.swimspots.import.preview') }}" enctype="multipart/form-data" class="card border-0 shadow-sm">
        @csrf
        <div class="card-body p-4">
            <fieldset class="mb-3">
                <legend class="h6 fw-bold">Départements</legend>
                @foreach (S::DEPARTMENTS as $k => $l)
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" name="departments[]" value="{{ $k }}" id="dep-{{ $k }}" @checked(in_array($k, old('departments', array_keys(S::DEPARTMENTS))))>
                        <label class="form-check-label" for="dep-{{ $k }}">{{ $k }} · {{ $l }}</label>
                    </div>
                @endforeach
            </fieldset>
            <div class="form-check form-switch mb-4">
                <input class="form-check-input" type="checkbox" name="open_water" value="1" id="open_water" @checked(old('open_water', true))>
                <label class="form-check-label" for="open_water">Inclure l'eau libre (sites de baignade, plans d'eau, lacs, mer)</label>
            </div>

            <div class="row g-4">
                <div class="col-lg-6">
                    <h2 class="h6 fw-bold"><span class="badge bg-dark me-2">1</span>Récupération automatique</h2>
                    <p class="small text-muted">Le site interroge directement le recensement (equipements.sports.gouv.fr). Cela peut prendre une minute.</p>
                    <button class="btn btn-primary" name="source" value="api"><i class="fas fa-cloud-download-alt me-1" aria-hidden="true"></i>Récupérer les données</button>
                </div>
                <div class="col-lg-6">
                    <h2 class="h6 fw-bold"><span class="badge bg-dark me-2">2</span>Ou fichier exporté du site du recensement</h2>
                    <label for="file" class="form-label small text-muted">Sur equipements.sports.gouv.fr, filtrez (département, famille « Bassin de natation »…) puis exportez en JSON ou CSV.</label>
                    <input type="file" id="file" name="file" accept=".json,.csv,application/json,text/csv" class="form-control mb-2">
                    <button class="btn btn-outline-primary" name="source" value="file"><i class="fas fa-file-import me-1" aria-hidden="true"></i>Lire le fichier</button>
                </div>
            </div>
            <p class="small text-muted mt-4 mb-0">Rien n'est enregistré avant l'aperçu, où vous cochez les lieux à importer.</p>
        </div>
    </form>
@else
    <form method="POST" action="{{ route('admin.swimspots.import.store') }}" class="card border-0 shadow-sm">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <p class="mb-0"><strong>{{ $preview->count() }}</strong> lieu(x) trouvé(s) ({{ $read }} ligne(s) lue(s)) · {{ $preview->where('exists', true)->count() }} déjà sur le site (seuls les champs vides seront complétés).</p>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.querySelectorAll('.imp-check').forEach(c => c.checked = true)">Tout cocher</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.querySelectorAll('.imp-check').forEach(c => c.checked = false)">Tout décocher</button>
                </div>
            </div>
            <p class="small text-muted">Les lieux qui semblent privés (camping, hôtel, résidence…) sont décochés par défaut.</p>
            <div class="table-responsive" style="max-height: 60vh;">
                <table class="table table-sm align-middle">
                    <thead class="table-light sticky-top"><tr><th scope="col"><span class="visually-hidden">Importer</span></th><th scope="col">Lieu</th><th scope="col">Ville</th><th scope="col">Type</th><th scope="col">Bassins</th><th scope="col" class="text-end">Distance</th></tr></thead>
                    <tbody>
                        @foreach ($preview as $i => $s)
                            <tr class="{{ $s['private'] ? 'text-muted' : '' }}">
                                <td><input class="form-check-input imp-check" type="checkbox" name="keys[]" value="{{ $i }}" id="imp-{{ $i }}" @checked(! $s['private'])></td>
                                <td><label for="imp-{{ $i }}" class="fw-semibold mb-0">{{ $s['name'] }}</label>
                                    @if ($s['exists'])<span class="badge bg-info text-dark ms-1">déjà sur le site</span>@endif
                                    @if ($s['private'])<span class="badge bg-light text-muted border ms-1">privé ?</span>@endif
                                    @if (! $s['latitude'])<span class="badge bg-light text-danger border ms-1">sans GPS</span>@endif</td>
                                <td class="small">{{ $s['city'] }} ({{ $s['department'] }})</td>
                                <td class="small">{{ S::TYPES[$s['type']][0] }}</td>
                                <td class="small">{{ collect($s['pools'])->map(fn ($p) => $p['name'] . ($p['length'] ? ' (' . rtrim(rtrim(number_format($p['length'], 2, ',', ''), '0'), ',') . ' m)' : ''))->implode(' · ') }}</td>
                                <td class="text-end small">{{ $s['distance'] !== null ? number_format($s['distance'], 0, ',', ' ') . ' km' : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="form-check form-switch my-3">
                <input class="form-check-input" type="checkbox" name="publish" value="1" id="publish" checked>
                <label class="form-check-label" for="publish">Publier directement les nouveaux lieux (sinon ils restent masqués jusqu'à leur vérification)</label>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-success"><i class="fas fa-save me-1" aria-hidden="true"></i>Importer les lieux cochés</button>
                <a href="{{ route('admin.swimspots.import.show') }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </div>
    </form>
@endif
@endsection
