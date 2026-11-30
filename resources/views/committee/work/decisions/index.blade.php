@extends('layouts.committee')

@section('title', 'Registre des décisions')

@section('content')
@include('committee.work._head', ['title' => 'Registre des décisions', 'icon' => 'fa-gavel', 'lead' => 'Toutes les décisions du comité, prises en réunion ou par vote en ligne.'])

<div class="cd-card mb-4 cd-noprint" style="height: auto;">
    <details @if ($errors->any()) open @endif>
        <summary class="btn btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter une décision</summary>
        <form method="POST" action="{{ route('committee.decisions.store') }}" class="mt-3">
            @csrf
            @include('committee.work._decision-fields', ['withDate' => true, 'meetings' => $meetings, 'prefix' => 'ndec'])
            <button class="btn btn-primary btn-sm mt-2">Ajouter au registre</button>
        </form>
    </details>
</div>

<form method="GET" class="d-flex flex-wrap gap-2 align-items-end mb-3 cd-noprint" role="search">
    <div>
        <label for="q" class="form-label small fw-semibold mb-1">Rechercher</label>
        <input type="search" id="q" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Mot-clé : tarif, minibus…">
    </div>
    <div>
        <label for="annee" class="form-label small fw-semibold mb-1">Année</label>
        <select id="annee" name="annee" class="form-select form-select-sm">
            <option value="">Toutes</option>
            @foreach ($years as $y)<option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>@endforeach
        </select>
    </div>
    <button class="btn btn-sm btn-outline-primary">Filtrer</button>
</form>

<div class="cd-card" style="height: auto;">
    @if ($decisions->isEmpty())
        <p class="text-muted small mb-0">Aucune décision.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 cd-table">
                <thead><tr><th scope="col">Date</th><th scope="col">Décision</th><th scope="col">Résultat</th><th scope="col">Vote</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($decisions as $d)
                        <tr>
                            <td class="text-nowrap">{{ $d->decided_on->format('d/m/Y') }}</td>
                            <td>
                                <span class="fw-semibold">{{ $d->title }}</span>
                                @if ($d->details)<div class="small cw-text text-muted">{{ \Illuminate\Support\Str::limit($d->details, 400) }}</div>@endif
                                @if ($d->meeting)<div class="small"><a href="{{ route('committee.meetings.show', $d->meeting) }}">{{ $d->meeting->title }}</a></div>@endif
                            </td>
                            <td><span class="cw-badge cw-badge--{{ $d->result }}">{{ \App\Models\CommitteeDecision::RESULTS[$d->result] }}</span></td>
                            <td class="small">{{ $d->vote_label ?? '—' }}</td>
                            <td class="text-end text-nowrap cd-noprint">
                                <a href="{{ route('committee.decisions.edit', $d) }}" class="btn btn-sm btn-link">Modifier<span class="visually-hidden"> : {{ $d->title }}</span></a>
                                <form method="POST" action="{{ route('committee.decisions.destroy', $d) }}" class="d-inline" onsubmit="return confirm('Supprimer cette décision du registre ?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-link text-danger">Supprimer<span class="visually-hidden"> : {{ $d->title }}</span></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $decisions->links() }}</div>
    @endif
</div>
@endsection
