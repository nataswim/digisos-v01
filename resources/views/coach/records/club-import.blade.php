@extends('layouts.coach')

@section('title', 'Importer des records du club')

@section('content')
@php use App\Models\SwimRecord as R; @endphp
<div class="container-lg" style="max-width: 1100px">
    <a href="{{ route('coach.records.index', ['niveau' => 'club']) }}" class="btn btn-sm btn-outline-secondary mb-3">
        <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Records
    </a>
    <h1 class="h3 fw-bold mb-1">Importer des records du club</h1>
    <p class="text-muted">Pour reprendre les archives (tableaux par âge) ou une liste préparée dans un tableur. Le site lit le fichier et vous montre le résultat avant d'enregistrer.</p>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('coach.records.club-import') }}" enctype="multipart/form-data">
        @csrf
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <p class="fw-semibold mb-1">Format : une ligne par record, 7 colonnes séparées par des points-virgules</p>
                <pre class="small bg-light border rounded p-2 mb-2">sexe;bassin;epreuve;categorie;temps;saison;nageur
F;25;50 NL;11;32"06;2011-2012;DUPONT A.
M;50;200 4N;21+;2'28"65;2017-2018;MARTIN B.</pre>
                <ul class="small text-muted mb-3">
                    <li><strong>sexe</strong> : F ou M (ou Dames / Messieurs) — <strong>bassin</strong> : 25 ou 50.</li>
                    <li><strong>épreuve</strong> : 50 NL, 100 Dos, 200 BR, 100 PAP, 400 4N… — <strong>catégorie</strong> : l'âge (7 à 20), « 21+ » pour 21 ans et plus.</li>
                    <li><strong>temps</strong> : 1'05"43 ou 1:05.43 — <strong>saison</strong> : 2014-2015 (facultative) — <strong>nageur</strong> : tel qu'il doit apparaître sur le site.</li>
                </ul>
                <div class="row g-3">
                    <div class="col-md-5">
                        <label for="file" class="form-label fw-semibold">Fichier CSV</label>
                        <input type="file" id="file" name="file" accept=".csv,.txt,text/csv" class="form-control">
                    </div>
                    <div class="col-md-7">
                        <label for="text" class="form-label fw-semibold">ou lignes collées</label>
                        <textarea id="text" name="text" rows="6" class="form-control font-monospace small">{{ $text }}</textarea>
                    </div>
                </div>
                <div class="form-check mt-3">
                    <input type="hidden" name="update_all" value="0">
                    <input class="form-check-input" type="checkbox" name="update_all" value="1" id="update_all" @checked($updateAll)>
                    <label class="form-check-label" for="update_all">Mettre à jour les records « Toutes catégories » (meilleur temps tous âges confondus)</label>
                </div>
                <div class="form-check">
                    <input type="hidden" name="force" value="0">
                    <input class="form-check-input" type="checkbox" name="force" value="1" id="force" @checked($force)>
                    <label class="form-check-label" for="force">Remplacer aussi les records déjà enregistrés plus rapides</label>
                </div>
            </div>
            <div class="card-footer bg-white text-end">
                <button class="btn btn-outline-primary"><i class="fas fa-search me-1" aria-hidden="true"></i>Lire les records</button>
            </div>
        </div>

        @if ($rows !== null)
            @php $counts = collect($rows)->countBy('status'); @endphp
            <section class="card border-0 shadow-sm mb-4" aria-labelledby="apercu">
                <div class="card-header bg-white">
                    <h2 id="apercu" class="h5 fw-bold mb-1">Aperçu : {{ count($rows) }} record(s) lu(s)</h2>
                    <p class="small text-muted mb-0">
                        {{ $counts->get('new', 0) }} nouveau(x) · {{ $counts->get('update', 0) }} remplaceront un record existant · {{ $counts->get('skip', 0) }} ignoré(s) (record actuel plus rapide)
                    </p>
                </div>
                @if ($errors_csv)
                    <div class="card-body border-bottom">
                        <p class="small text-warning-emphasis mb-1"><i class="fas fa-exclamation-triangle me-1" aria-hidden="true"></i>{{ count($errors_csv) }} ligne(s) non lue(s) :</p>
                        <ul class="small text-muted mb-0">@foreach (array_slice($errors_csv, 0, 20) as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                @if ($rows)
                    <div class="table-responsive" style="max-height: 60vh">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="sticky-top bg-white"><tr><th scope="col">Sexe</th><th scope="col">Bassin</th><th scope="col">Épreuve</th><th scope="col">Catégorie</th><th scope="col">Temps</th><th scope="col">Saison</th><th scope="col">Nageur</th><th scope="col">Record actuel</th></tr></thead>
                            <tbody>
                                @foreach ($rows as $r)
                                    <tr @class(['text-muted' => $r['status'] === 'skip'])>
                                        <td>{{ R::SEXES[$r['sex']] }}</td>
                                        <td>{{ $r['pool'] }} m</td>
                                        <th scope="row">{{ $r['event'] }}</th>
                                        <td class="text-nowrap">{{ R::CATEGORIES[$r['category']] }}</td>
                                        <td class="fw-bold font-monospace">{{ R::formatTime($r['time_cs']) }}</td>
                                        <td class="small text-nowrap">{{ $r['season'] }}</td>
                                        <td class="small">{{ $r['swimmers'] }}</td>
                                        <td class="small">
                                            @if ($r['status'] === 'new')<span class="badge bg-success">Nouveau</span>
                                            @elseif ($r['status'] === 'update')<span class="badge bg-primary">Remplace</span> {{ $r['old'] }}
                                            @else<span class="badge bg-secondary">Ignoré</span> {{ $r['old'] }}
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-white text-end">
                        <button class="btn btn-primary" name="confirm" value="1"><i class="fas fa-check me-1" aria-hidden="true"></i>Enregistrer ces records</button>
                    </div>
                @else
                    <div class="card-body"><p class="text-danger fw-semibold mb-0">Aucun record reconnu : vérifiez le format ci-dessus.</p></div>
                @endif
            </section>
        @endif
    </form>
</div>
@endsection
