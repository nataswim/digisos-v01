@extends('layouts.admin')

@section('title', 'Importer le ranking du club')

@section('content')
@php use App\Models\ClubRanking as R; @endphp
<div class="container-fluid">
    @include('admin.club-rankings._nav', ['active' => 'import'])

    <div class="row g-4">
        <div class="col-lg-7">
            @if ($preview)
                <div class="card border-0 shadow-sm mb-4 border-start border-4 border-success">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3"><i class="fas fa-check-circle text-success me-2" aria-hidden="true"></i>Aperçu : {{ count($parsed['rows']) }} ligne(s) lue(s)</h2>
                        <ul class="mb-3">
                            @foreach ($preview['scopes'] as $s)
                                <li>
                                    <strong>{{ R::seasonLabel($s['season']) }} · {{ R::SEXES[$s['sex']] }} · {{ $s['pool'] }} m</strong> :
                                    {{ $s['rows'] }} ligne(s), {{ $s['events'] }} épreuve(s), {{ $s['swimmers'] }} nageur(s).
                                    @if ($s['existing'])
                                        <span class="text-warning-emphasis">Remplace les {{ $s['existing'] }} ligne(s) déjà enregistrée(s).</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        <p class="small mb-3"><i class="fas fa-link me-1 text-primary" aria-hidden="true"></i>{{ $preview['linked'] }} nageur(s) reconnu(s) parmi les fiches nageurs du club (nom, prénom et année) : lien « voir ses performances ».</p>

                        <div class="table-responsive mb-3">
                            <table class="table table-sm mb-0">
                                <thead><tr><th scope="col">Épreuve</th><th scope="col" class="text-end">Nageurs classés</th><th scope="col" class="text-end">Meilleur temps</th></tr></thead>
                                <tbody>
                                    @foreach ($preview['events'] as $ev => $info)
                                        <tr><td>{{ $ev }}</td><td class="text-end">{{ $info['count'] }}</td><td class="text-end font-monospace">{{ $info['best'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($parsed['unread'])
                            <div class="alert alert-warning small">
                                <strong>{{ count($parsed['unread']) }} ligne(s) non lue(s)</strong> (ignorées) :
                                <ul class="mb-0 mt-1">
                                    @foreach (array_slice($parsed['unread'], 0, 15) as $l)
                                        <li><code>{{ \Illuminate\Support\Str::limit($l, 120) }}</code></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('admin.club-rankings.store') }}">
                            @csrf
                            <input type="hidden" name="confirm" value="1">
                            <textarea name="text" class="d-none" aria-hidden="true" tabindex="-1">{{ $text }}</textarea>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save me-1" aria-hidden="true"></i>Enregistrer ces classements
                            </button>
                            <a href="{{ route('admin.club-rankings.create') }}" class="btn btn-link">Annuler</a>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Coller la page extraNat</h2>
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            @foreach ($errors->all() as $erreur)<div>{{ $erreur }}</div>@endforeach
                        </div>
                    @endif
                    <form method="POST" action="{{ route('admin.club-rankings.store') }}">
                        @csrf
                        <label for="text" class="form-label fw-semibold">Contenu de la page « Ranking d'un club »</label>
                        <textarea id="text" name="text" rows="14" class="form-control font-monospace small @error('text') is-invalid @enderror"
                                  aria-describedby="text_aide" required>{{ old('text', $preview ? '' : $text) }}</textarea>
                        <div id="text_aide" class="form-text">Rien n'est enregistré avant la confirmation : le bouton « Lire » affiche d'abord un aperçu.</div>
                        <button type="submit" class="btn btn-primary mt-3">
                            <i class="fas fa-eye me-1" aria-hidden="true"></i>Lire
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3"><i class="fas fa-circle-question text-primary me-2" aria-hidden="true"></i>Comment faire</h2>
                    <ol class="small ps-3 mb-3">
                        <li class="mb-2">Ouvrez <a href="https://ffn.extranat.fr/webffn/nat_rankings.php" target="_blank" rel="noopener">extraNat → Rankings → Ranking d'un club<span class="visually-hidden"> (nouvel onglet)</span></a> et choisissez le club.</li>
                        <li class="mb-2">Choisissez une <strong>saison</strong>, <strong>Dames</strong> ou <strong>Messieurs</strong>, et le <strong>bassin</strong>.</li>
                        <li class="mb-2">Sur la page des résultats : <kbd>Cmd</kbd>+<kbd>A</kbd> puis <kbd>Cmd</kbd>+<kbd>C</kbd> (sur PC : <kbd>Ctrl</kbd>).</li>
                        <li class="mb-2">Collez ici (<kbd>Cmd</kbd>+<kbd>V</kbd>), cliquez sur « Lire », vérifiez l'aperçu puis enregistrez.</li>
                        <li>Recommencez pour l'autre sexe, l'autre bassin et les autres saisons.</li>
                    </ol>
                    <p class="small text-muted mb-0">
                        Le site lit les titres d'épreuve (« 50 Nage Libre Messieurs - Saison : 2013 - Bassin : 25m ») et les lignes
                        « rang, nom, année, temps, lieu, date ». Les points FFN, les menus et le pied de page sont ignorés.
                        Réimporter la même saison, le même sexe et le même bassin remplace l'ancien classement.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
