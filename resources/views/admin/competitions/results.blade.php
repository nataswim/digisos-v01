@extends($layout)

@section('title', 'Résultats — ' . $competition->title)

@php
    use App\Models\SwimPerformance as P;
    $time = fn ($r) => $r['status'] === 'valid' && $r['time_cs'] ? \App\Support\SwimTime::format($r['time_cs']) : (\App\Models\CompetitionResult::STATUSES[$r['status']] ?? '—');
    $place = fn ($p) => $p ? $p . ($p === 1 ? 'er' : 'e') : '—';
@endphp

@section('content')
<div class="competitions-admin">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1"><i class="fas fa-medal text-warning me-2" aria-hidden="true"></i>Résultats du club</h1>
            <p class="mb-0 text-muted"><strong class="text-body">{{ $competition->title }}</strong> — {{ $competition->date_range }}, {{ $competition->city }} · bassin de {{ $competition->pool_length ?: 25 }} m</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('competitions.show', $competition) }}#resultats" class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener"><i class="fas fa-eye me-1" aria-hidden="true"></i>Page publique</a>
            <a href="{{ route($area . '.competitions.entries.index', $competition) }}" class="btn btn-outline-secondary btn-sm">Convocations</a>
            <a href="{{ route($area . '.competitions.index') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Compétitions</a>
        </div>
    </div>

    @if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
    @endif

    @if (! $preview)
        {{-- 1. Source : lien liveFFN (récupération automatique) ou copier-coller --}}
        <form method="POST" action="{{ route($area . '.competitions.results.preview', $competition) }}" class="card border-0 shadow-sm mb-4">
            @csrf
            <div class="card-body p-4">
                <h2 class="h6 fw-bold mb-3"><span class="badge bg-dark me-2">1</span>Lien de la page des résultats du club sur liveFFN</h2>
                <label for="url" class="form-label small">Sur liveFFN : la compétition → <em>Résultats par club</em> → votre club. Copiez l'adresse de la page.</label>
                <div class="input-group mb-2">
                    <input type="url" id="url" name="url" class="form-control @error('url') is-invalid @enderror" maxlength="500"
                           placeholder="https://www.liveffn.com/cgi-bin/resultats.php?competition=…&go=detail&action=structure&structure=…" value="{{ old('url', $url) }}">
                    <button class="btn btn-primary" name="source" value="url"><i class="fas fa-cloud-download-alt me-1" aria-hidden="true"></i>Récupérer depuis liveFFN</button>
                </div>
                <p class="small text-muted mb-4">La récupération automatique dépend de liveFFN : si elle ne marche pas, utilisez le copier-coller ci-dessous. Le lien est affiché sur la page publique (« Tous les résultats sur liveFFN »).</p>

                <h2 class="h6 fw-bold mb-2"><span class="badge bg-dark me-2">2</span>Ou copier-coller de la page</h2>
                <label for="text" class="form-label small">Sur la page des résultats du club : sélectionnez tout (Ctrl + A, ou ⌘ + A sur Mac), copiez, puis collez ici.</label>
                <textarea id="text" name="text" rows="8" class="form-control font-monospace small mb-3 @error('text') is-invalid @enderror"
                          placeholder="NOM Prénom (2010) FRA&#10;1er   50 Papillon Messieurs Séries   00:30.63   902 pts">{{ old('text') }}</textarea>
                <button class="btn btn-outline-primary" name="source" value="text"><i class="fas fa-search me-1" aria-hidden="true"></i>Analyser le collage</button>
                <p class="small text-muted mt-3 mb-0">Rien n'est enregistré avant l'aperçu. Un nouvel import <strong>remplace</strong> les résultats précédents (vous pouvez importer les séries, puis tout réimporter le soir).</p>
            </div>
        </form>

        {{-- Résultats enregistrés --}}
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h6 fw-bold mb-0">Résultats enregistrés</h2>
                    @if ($saved['stats'])
                        <form method="POST" action="{{ route($area . '.competitions.results.destroy', $competition) }}" onsubmit="return confirm('Supprimer tous les résultats de cette compétition (et les temps ajoutés aux performances par l\'import) ?');">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1" aria-hidden="true"></i>Supprimer les résultats</button>
                        </form>
                    @endif
                </div>
                @if (! $saved['stats'])
                    <p class="text-muted mb-0">Aucun résultat pour cette compétition.</p>
                @else
                    <p class="mb-3">
                        <strong>{{ $saved['stats']['swimmers'] }}</strong> nageur(s) · <strong>{{ $saved['stats']['starts'] }}</strong> course(s) ·
                        <strong>{{ $saved['stats']['podiums'] }}</strong> podium(s) · <strong>{{ $saved['stats']['records'] }}</strong> record(s) perso
                        <span class="text-muted small">— importés le {{ $competition->results_imported_at?->timezone('Europe/Paris')->format('d/m/Y à H:i') }}</span>
                    </p>
                    @include('public.competitions.partials.results-table', ['res' => $saved])
                @endif
            </div>
        </div>
    @else
        {{-- Aperçu avant enregistrement --}}
        <form method="POST" action="{{ route($area . '.competitions.results.preview', $competition) }}" class="card border-0 shadow-sm">
            @csrf
            <input type="hidden" name="text" value="{{ $text }}">
            <input type="hidden" name="url" value="{{ $url }}">
            <input type="hidden" name="confirm" value="1">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-1">Aperçu</h2>
                <p class="text-muted small">
                    {{ count($preview['swimmers']) }} nageur(s), {{ collect($preview['swimmers'])->sum(fn ($s) => count($s['results'])) + count($preview['relays']) }} ligne(s) de résultat
                    @if ($preview['ignored']) · {{ $preview['ignored'] }} ligne(s) ignorée(s) (titres, en-têtes)@endif.
                    Vérifiez le nageur du club de chaque bloc : ses temps individuels seront ajoutés à ses performances.
                </p>

                @if ($preview['relays'])
                    <h3 class="h6 fw-bold mt-3">Relais du club</h3>
                    <ul class="mb-3">
                        @foreach ($preview['relays'] as $r)
                            <li>{{ $place($r['place']) }} · {{ $r['event_label'] }} · <strong>{{ $time($r) }}</strong>@if ($r['points']) · {{ $r['points'] }} pts @endif</li>
                        @endforeach
                    </ul>
                @endif

                @foreach ($preview['swimmers'] as $i => $s)
                    <div class="border rounded-3 p-3 mb-3 {{ $assigned[$i] ? '' : 'border-warning' }}">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <strong>{{ $s['name'] }} ({{ $s['birth_year'] }})</strong>
                            <div class="d-flex align-items-center gap-2">
                                <label for="assign-{{ $i }}" class="small text-muted mb-0">Nageur du club</label>
                                <select id="assign-{{ $i }}" name="assign[{{ $i }}]" class="form-select form-select-sm" style="min-width: 15rem;">
                                    <option value="">— Non rattaché (résultat affiché, pas de performance) —</option>
                                    @foreach ($swimmers as $sw)
                                        <option value="{{ $sw->id }}" @selected($assigned[$i]?->id === $sw->id)>{{ $sw->last_name }} {{ $sw->first_name }}{{ $sw->birth_year ? ' (' . $sw->birth_year . ')' : '' }}{{ $sw->is_active ? '' : ' — inactif' }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <table class="table table-sm mb-0 align-middle">
                            <thead><tr><th scope="col">Place</th><th scope="col">Épreuve</th><th scope="col">Temps</th><th scope="col">Points</th><th scope="col">Performances</th></tr></thead>
                            <tbody>
                                @foreach ($s['results'] as $r)
                                    <tr>
                                        <td>{{ $place($r['place']) }}</td>
                                        <td>{{ $r['event_label'] }}@if ($r['relay_leg']) <span class="badge bg-light text-dark border">{{ $r['relay_leg'] }}</span>@endif</td>
                                        <td class="fw-semibold">{{ $time($r) }}</td>
                                        <td>{{ $r['points'] ? $r['points'] . ' pts' : '—' }}</td>
                                        <td class="small">
                                            @if ($r['is_relay']) <span class="text-muted">relais : non repris</span>
                                            @elseif (! $r['event']) <span class="text-muted">épreuve non suivie</span>
                                            @else <span class="text-success"><i class="fas fa-check me-1" aria-hidden="true"></i>{{ $r['event'] }} · {{ P::ROUNDS[$r['round']] ?? $r['round'] }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach

                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-success"><i class="fas fa-save me-1" aria-hidden="true"></i>Enregistrer les résultats</button>
                    <a href="{{ route($area . '.competitions.results.show', $competition) }}" class="btn btn-outline-secondary">Annuler</a>
                </div>
                <p class="small text-muted mt-2 mb-0">Date des performances : {{ $competition->starts_on?->format('d/m/Y') }} (début de la compétition), bassin de {{ $competition->pool_length ?: 25 }} m.</p>
            </div>
        </form>
    @endif
</div>
@endsection
