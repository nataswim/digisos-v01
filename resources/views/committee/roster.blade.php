@extends('layouts.committee')

@section('title', 'Liste des adhérents')

@section('content')
@include('committee._head')
@php use App\Models\Membership as M; @endphp

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Adhérents (hors abandons)', 'value' => $stats['total'], 'color' => '#0d47a1', 'icon' => 'fa-users'])</div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Nouveaux · renouvellements', 'value' => $stats['nouveaux'] . ' · ' . $stats['renouvellements'], 'color' => '#157a5a'])</div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Licenciés FFN', 'value' => $stats['licencies'], 'color' => '#b84d0e', 'icon' => 'fa-id-card'])</div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Mineurs · majeurs', 'value' => $stats['mineurs'] . ' · ' . $stats['majeurs'], 'color' => '#7b1fa2'])
        <div class="small text-muted mt-1">{{ $stats['comptes'] }} avec un compte sur le site @if ($stats['abandons'])· {{ $stats['abandons'] }} abandon(s)@endif</div></div>
</div>

<form method="GET" class="cd-card mb-3 cd-noprint" style="height: auto;">
    <input type="hidden" name="saison" value="{{ $season }}">
    <div class="d-flex flex-wrap gap-2 align-items-end">
        <div>
            <label for="q" class="form-label small fw-semibold mb-1">Rechercher un nom</label>
            <input type="search" id="q" name="q" value="{{ $filters['q'] }}" class="form-control form-control-sm" placeholder="Nom ou prénom">
        </div>
        <div>
            <label for="categorie" class="form-label small fw-semibold mb-1">Catégorie</label>
            <select id="categorie" name="categorie" class="form-select form-select-sm">
                <option value="">Toutes</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected($filters['categorie'] === $c->id)>{{ $c->code }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="statut" class="form-label small fw-semibold mb-1">Statut</label>
            <select id="statut" name="statut" class="form-select form-select-sm">
                <option value="">Tous</option>
                @foreach (M::STATUSES as $k => [$l])<option value="{{ $k }}" @selected($filters['statut'] === $k)>{{ $l }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="groupe" class="form-label small fw-semibold mb-1">Groupe</label>
            <select id="groupe" name="groupe" class="form-select form-select-sm">
                <option value="">Tous</option>
                @foreach ($groups as $g)<option value="{{ $g->id }}" @selected($filters['groupe'] === $g->id)>{{ $g->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="licence" class="form-label small fw-semibold mb-1">Licence FFN</label>
            <select id="licence" name="licence" class="form-select form-select-sm">
                <option value="">—</option>
                <option value="oui" @selected($filters['licence'] === 'oui')>Licenciés</option>
                <option value="non" @selected($filters['licence'] === 'non')>Non licenciés</option>
            </select>
        </div>
        <div>
            <label for="compte" class="form-label small fw-semibold mb-1">Compte sur le site</label>
            <select id="compte" name="compte" class="form-select form-select-sm">
                <option value="">—</option>
                <option value="oui" @selected($filters['compte'] === 'oui')>Avec un compte</option>
                <option value="non" @selected($filters['compte'] === 'non')>Sans compte</option>
            </select>
        </div>
        <button class="btn btn-sm btn-primary">Filtrer</button>
        @if (array_filter($filters))<a href="{{ route('committee.roster', ['saison' => $season]) }}" class="btn btn-sm btn-link">Effacer</a>@endif
    </div>
</form>

<div class="cd-card" style="height: auto;">
    <h2>{{ $rows->count() }} adhérent(s){{ array_filter($filters) ? ' avec ces filtres' : '' }}</h2>
    @if ($rows->isEmpty())
        <p class="text-muted small mb-0">Aucun adhérent pour cette saison{{ array_filter($filters) ? ' avec ces filtres' : '' }}.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 cd-table">
                <caption class="visually-hidden">Adhérents de la saison {{ $season }}</caption>
                <thead><tr>
                    <th scope="col">Nom</th><th scope="col">Naissance</th><th scope="col">Catégorie</th><th scope="col">Situation</th>
                    <th scope="col">Statut</th><th scope="col">Groupe(s)</th><th scope="col">Licence FFN</th><th scope="col" class="text-center">Compte</th><th scope="col">Commune</th>
                </tr></thead>
                <tbody>
                    @foreach ($rows as $r)
                        @php $m = $r['m']; @endphp
                        <tr class="{{ $m->status === 'abandon' ? 'text-muted' : '' }}">
                            <th scope="row" class="fw-semibold">{{ $r['name'] }}</th>
                            <td class="small">{{ $r['year'] ?? '—' }}@if ($r['minor'])<span class="badge text-bg-light border ms-1">mineur</span>@endif</td>
                            <td class="small">{{ $m->category?->code ?? '—' }}</td>
                            <td class="small">{{ M::SITUATIONS[$m->situation] ?? '—' }}</td>
                            <td><span class="badge bg-{{ $m->status_color }} {{ $m->status_color === 'warning' ? 'text-dark' : '' }}">{{ $m->status_label }}</span></td>
                            <td class="small">{{ $r['groups']->pluck('name')->implode(', ') ?: '—' }}</td>
                            <td class="small">
                                @if ($r['license'])
                                    <i class="fas fa-check text-success me-1" aria-hidden="true"></i>{{ $r['license']->license_type ?: 'Licencié' }}
                                @else
                                    <span class="text-danger">Non licencié</span>
                                @endif
                            </td>
                            <td class="text-center">{!! $r['account'] ? '<i class="fas fa-circle-check text-success" aria-hidden="true"></i><span class="visually-hidden">oui</span>' : '<span class="text-muted">—</span>' !!}</td>
                            <td class="small">{{ $m->member->city ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <p class="small text-muted mt-3 mb-0"><i class="fas fa-lock me-1" aria-hidden="true"></i>Liste réservée au comité directeur : sans adresse, téléphone, e-mail ni montant. Ne pas diffuser.</p>
</div>
@endsection
