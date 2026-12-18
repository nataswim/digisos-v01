@extends('layouts.coach')

@section('title', 'Synchroniser les records avec le ranking')

@section('content')
@php use App\Models\SwimRecord as R; use App\Models\ClubRanking as CR; @endphp
<div class="container-lg" style="max-width: 1150px">
    <a href="{{ route('coach.records.index', ['niveau' => 'club']) }}" class="btn btn-sm btn-outline-secondary mb-3">
        <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Records
    </a>
    <h1 class="h3 fw-bold mb-1">Synchroniser les records du club avec le ranking</h1>
    <p class="text-muted mb-3">
        Le meilleur temps du ranking (toutes saisons importées) est comparé au record du club, épreuve par épreuve et âge par âge
        (âge = année de fin de saison − année de naissance). Rien n'est enregistré avant votre confirmation ;
        un record battu reste visible dans l'historique.
    </p>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <span class="badge bg-success fs-6">{{ $counts->get('create', 0) }} à créer</span>
        <span class="badge bg-primary fs-6">{{ $counts->get('beat', 0) }} record(s) battu(s)</span>
        <span class="badge bg-secondary fs-6">{{ $counts->get('keep', 0) }} conservé(s)</span>
        <span class="ms-auto small">
            @if ($show === 'all')
                <a href="{{ route('coach.records.sync-form') }}">Voir seulement les changements</a>
            @else
                <a href="{{ route('coach.records.sync-form', ['voir' => 'tout']) }}">Voir aussi les records conservés</a>
            @endif
        </span>
    </div>

    @if ($rows->isEmpty())
        <div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">
            @if ($counts->isEmpty())
                Le ranking du club est vide : importez-le d'abord (administration → Ranking du club).
            @else
                Les records du club sont à jour : aucun temps du ranking ne les bat.
            @endif
        </div></div>
    @else
        <form method="POST" action="{{ route('coach.records.sync') }}">
            @csrf
            @foreach ($rows->groupBy(fn ($r) => $r['sex'] . '|' . $r['pool']) as $group => $items)
                @php [$sex, $pool] = explode('|', $group); @endphp
                <section class="card border-0 shadow-sm mb-4" aria-labelledby="g-{{ $sex }}{{ $pool }}">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h2 id="g-{{ $sex }}{{ $pool }}" class="h6 fw-bold mb-0">{{ R::SEXES[$sex] }} · {{ R::POOLS[$pool] }}</h2>
                        <span class="small text-muted">{{ $items->where('status', '!=', 'keep')->count() }} changement(s)</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr>
                                <th scope="col"><span class="visually-hidden">Choisir</span></th>
                                <th scope="col">Épreuve</th><th scope="col">Catégorie</th>
                                <th scope="col">Record actuel</th><th scope="col">Meilleur temps du ranking</th><th scope="col">Écart</th><th scope="col">Action</th>
                            </tr></thead>
                            <tbody>
                                @foreach ($items as $row)
                                    @php $rk = $row['ranking']; $id = 'k-' . md5($row['key']); @endphp
                                    <tr @class(['text-muted' => $row['status'] === 'keep'])>
                                        <td>
                                            @if ($row['status'] !== 'keep')
                                                <input class="form-check-input" type="checkbox" name="keys[]" value="{{ $row['key'] }}" id="{{ $id }}" checked>
                                            @endif
                                        </td>
                                        <th scope="row"><label for="{{ $id }}" class="mb-0">{{ $row['event'] }}</label></th>
                                        <td class="text-nowrap">{{ R::CATEGORIES[$row['category']] }}</td>
                                        <td class="small">
                                            @if ($row['record'])
                                                <span class="font-monospace fw-bold">{{ $row['record']->time_label }}</span>
                                                {{ str_replace("\n", ', ', $row['record']->swimmers) }}
                                                <span class="text-muted">{{ $row['record']->date_label }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="small">
                                            <span class="font-monospace fw-bold">{{ $rk->time_label }}</span>
                                            {{ $rk->full_name }}@if ($rk->birth_year) ({{ $rk->birth_year }})@endif
                                            <span class="text-muted">{{ $rk->swum_on?->format('d/m/Y') ?? 'saison ' . CR::seasonLabel($rk->season) }}@if ($rk->location) · {{ $rk->location }}@endif</span>
                                        </td>
                                        <td class="small font-monospace text-nowrap">{{ $row['gap'] === null ? '' : R::formatGap($row['gap']) }}</td>
                                        <td>
                                            @if ($row['status'] === 'create')<span class="badge bg-success">À créer</span>
                                            @elseif ($row['status'] === 'beat')<span class="badge bg-primary">Record battu</span>
                                            @else<span class="badge bg-secondary">Conservé</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endforeach

            @if ($counts->get('create', 0) + $counts->get('beat', 0) > 0)
                <div class="d-flex justify-content-end gap-2 mb-5 sticky-bottom bg-white py-2">
                    <a href="{{ route('coach.records.index', ['niveau' => 'club']) }}" class="btn btn-outline-secondary">Annuler</a>
                    <button class="btn btn-primary"><i class="fas fa-check me-1" aria-hidden="true"></i>Enregistrer les records cochés</button>
                </div>
            @endif
        </form>
    @endif
</div>
@endsection
