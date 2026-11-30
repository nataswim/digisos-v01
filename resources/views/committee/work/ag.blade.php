@extends('layouts.committee')

@section('title', 'Assemblée générale ' . $season)

@section('content')
@include('committee.work._head', ['title' => 'Assemblée générale — saison ' . $season, 'icon' => 'fa-users-rectangle',
    'lead' => 'Rapport d\'activité pré-rempli à partir des données du site, à compléter puis imprimer.'])

<form method="GET" class="d-flex gap-2 align-items-end mb-4 cd-noprint">
    <div>
        <label for="saison" class="form-label small fw-semibold mb-1">Saison</label>
        <select id="saison" name="saison" class="form-select form-select-sm" onchange="this.form.submit()">
            @foreach ($seasons as $s)<option value="{{ $s }}" @selected($s === $season)>{{ $s }}</option>@endforeach
        </select>
    </div>
    <noscript><button class="btn btn-sm btn-outline-primary">Afficher</button></noscript>
</form>

{{-- Saisie (non imprimée) --}}
<form method="POST" action="{{ route('committee.ag.update') }}" class="cd-card mb-4 cd-noprint" style="height: auto;">
    @csrf @method('PUT')
    <input type="hidden" name="season" value="{{ $season }}">
    <h2><i class="fas fa-pen text-primary me-2" aria-hidden="true"></i>Préparer l'AG</h2>
    <div class="mb-3" style="max-width: 14rem;">
        <label for="ag_date" class="form-label small fw-semibold">Date de l'AG</label>
        <input type="date" id="ag_date" name="ag_date" class="form-control form-control-sm" value="{{ old('ag_date', $ag->ag_date?->toDateString()) }}">
    </div>
    <div class="mb-3">
        <label for="moral" class="form-label small fw-semibold">Rapport moral (présidence)</label>
        <textarea id="moral" name="moral" rows="6" class="form-control">{{ old('moral', $ag->moral) }}</textarea>
    </div>
    <div class="mb-3">
        <label for="activity" class="form-label small fw-semibold">Compléments au rapport d'activité (faits marquants, remerciements…)</label>
        <textarea id="activity" name="activity" rows="4" class="form-control">{{ old('activity', $ag->activity) }}</textarea>
    </div>
    <div class="mb-3">
        <label for="perspectives" class="form-label small fw-semibold">Perspectives pour la saison suivante</label>
        <textarea id="perspectives" name="perspectives" rows="4" class="form-control">{{ old('perspectives', $ag->perspectives) }}</textarea>
    </div>
    <fieldset class="mb-3">
        <legend class="form-label small fw-semibold">Résolutions soumises au vote (laisser vide les lignes inutiles)</legend>
        @php $rows = collect(old('resolutions', $ag->resolutions ?? []))->values(); @endphp
        @for ($i = 0; $i < max(6, $rows->count() + 2); $i++)
            @php $r = $rows[$i] ?? []; @endphp
            <div class="row g-1 mb-1">
                <div class="col-md-6"><label for="r{{ $i }}t" class="visually-hidden">Résolution {{ $i + 1 }}</label><input type="text" id="r{{ $i }}t" name="resolutions[{{ $i }}][title]" maxlength="255" value="{{ $r['title'] ?? '' }}" class="form-control form-control-sm" placeholder="Résolution {{ $i + 1 }} (ex. : approbation des comptes)"></div>
                <div class="col-4 col-md-2"><label for="r{{ $i }}f" class="visually-hidden">Pour</label><input type="number" min="0" id="r{{ $i }}f" name="resolutions[{{ $i }}][for]" value="{{ $r['for'] ?? '' }}" class="form-control form-control-sm" placeholder="Pour"></div>
                <div class="col-4 col-md-2"><label for="r{{ $i }}a" class="visually-hidden">Contre</label><input type="number" min="0" id="r{{ $i }}a" name="resolutions[{{ $i }}][against]" value="{{ $r['against'] ?? '' }}" class="form-control form-control-sm" placeholder="Contre"></div>
                <div class="col-4 col-md-2"><label for="r{{ $i }}b" class="visually-hidden">Abstention</label><input type="number" min="0" id="r{{ $i }}b" name="resolutions[{{ $i }}][abstain]" value="{{ $r['abstain'] ?? '' }}" class="form-control form-control-sm" placeholder="Abst."></div>
            </div>
        @endfor
    </fieldset>
    <button class="btn btn-primary">Enregistrer</button>
    @if ($ag->exists && $ag->editor)<span class="small text-muted ms-2">Modifié le {{ $ag->updated_at->format('d/m/Y') }} par {{ $ag->editor->display_name }}</span>@endif
</form>

{{-- Document à imprimer --}}
<article class="cd-card" style="height: auto;" aria-labelledby="rapport">
    <h2 id="rapport" class="h4">Assemblée générale — saison {{ $season }}@if ($ag->ag_date) <span class="small text-muted fw-normal">({{ $ag->ag_date->locale('fr')->translatedFormat('j F Y') }})</span>@endif</h2>

    @if ($ag->moral)
        <h3 class="h5 fw-bold mt-4">Rapport moral</h3>
        <div class="cw-text">{{ $ag->moral }}</div>
    @endif

    <h3 class="h5 fw-bold mt-4">Rapport d'activité</h3>
    <ul>
        <li><strong>{{ $overview['members'][0] }}</strong> adhérents (saison précédente : {{ $overview['members'][1] }}), dont {{ $members['minors'] }} mineurs ; <strong>{{ $overview['licenses'][0] }}</strong> licenciés FFN.</li>
        <li>Répartition par activité : {{ $members['byCategory']->map(fn ($n, $c) => "$c ($n)")->implode(', ') ?: '—' }}.</li>
        <li>{{ $members['local'] }} adhérents à Bressuire, {{ $members['outside'] }} hors Bressuire, {{ $members['citiesCount'] }} commune(s).</li>
        <li><strong>{{ $sport['competitions']->count() }}</strong> compétition(s), {{ $sport['totals']['swimmers'] }} nageurs convoqués, {{ $sport['totals']['presents'] }} participations ; {{ $sport['performances']['times'] }} temps enregistrés ; {{ $sport['clubRecords'] }} record(s) du club battu(s).</li>
        <li>Assiduité aux entraînements : <strong>{{ $attendance['rate'] !== null ? $attendance['rate'] . ' %' : '—' }}</strong> sur {{ $attendance['sessions'] }} séance(s) émargée(s), {{ $attendance['groups']->count() }} groupes.</li>
        <li>Vie du club : {{ $club['accounts']['total'] }} comptes sur le site, {{ $club['published']['Articles'] }} article(s) publié(s), {{ $club['messages']['announcements'] }} message(s) aux familles, {{ $club['partners']->sum() }} partenaire(s) actif(s).</li>
    </ul>
    @if ($sport['competitions']->isNotEmpty())
        <div class="table-responsive">
            <table class="table table-sm cd-table">
                <caption class="visually-hidden">Compétitions de la saison</caption>
                <thead><tr><th scope="col">Date</th><th scope="col">Compétition</th><th scope="col">Ville</th><th scope="col" class="text-end">Nageurs présents</th></tr></thead>
                <tbody>
                    @foreach ($sport['competitions'] as $c)
                        <tr><td class="text-nowrap">{{ $c->starts_on?->format('d/m/Y') }}</td><td>{{ $c->title }}</td><td>{{ $c->city }}</td><td class="text-end">{{ $c->presents }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    @if ($ag->activity)<div class="cw-text">{{ $ag->activity }}</div>@endif

    @if ($ag->perspectives)
        <h3 class="h5 fw-bold mt-4">Perspectives</h3>
        <div class="cw-text">{{ $ag->perspectives }}</div>
    @endif

    @if (! empty($ag->resolutions))
        <h3 class="h5 fw-bold mt-4">Résolutions</h3>
        <table class="table table-sm cd-table">
            <thead><tr><th scope="col">Résolution</th><th scope="col" class="text-end">Pour</th><th scope="col" class="text-end">Contre</th><th scope="col" class="text-end">Abstention</th></tr></thead>
            <tbody>
                @foreach ($ag->resolutions as $r)
                    <tr><td>{{ $r['title'] }}</td><td class="text-end">{{ $r['for'] ?? '' }}</td><td class="text-end">{{ $r['against'] ?? '' }}</td><td class="text-end">{{ $r['abstain'] ?? '' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif
</article>
@endsection
