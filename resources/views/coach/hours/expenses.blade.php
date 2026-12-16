@extends('layouts.coach')

@section('title', 'Déplacements et frais')

@section('content')
@php use App\Support\CoachHr as H; $km = fn ($v) => rtrim(rtrim(number_format($v, 1, ',', ' '), '0'), ','); @endphp
<div class="container-lg hr-exp">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3">
        <div>
            <p class="text-uppercase small fw-semibold text-muted mb-1">Espace coach · RH</p>
            <h1 class="h3 fw-bold mb-1">Déplacements et frais</h1>
            <p class="text-muted small mb-0">Lieu, kilomètres, repas, hébergement et autres frais (péage, parking, inscription…).</p>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <a href="{{ route('coach.hours.index') }}" class="btn btn-sm btn-outline-primary">Mes heures</a>
            <form method="GET" action="{{ route('coach.hours.expenses.index') }}" class="d-flex gap-2 align-items-center">
                <label for="annee" class="small fw-semibold mb-0">Année</label>
                <select id="annee" name="annee" class="form-select form-select-sm" style="min-width: 6rem;" onchange="this.form.submit()">
                    @foreach ($years as $y)<option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>@endforeach
                </select>
                <noscript><button class="btn btn-sm btn-outline-secondary">Afficher</button></noscript>
            </form>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    {{-- Totaux de l'année --}}
    <div class="row g-3 mb-4">
        @foreach ([
            ['Total des frais ' . $year, H::euros($totals['expensesCents']), '#2f80b8'],
            ['Kilomètres', $km($totals['km']) . ' km · ' . H::euros($totals['kmCents']), '#157a5a'],
            ['Repas et hébergement', H::euros($totals['mealCents'] + $totals['lodgingCents']), '#b84d0e'],
            ['Autres frais', H::euros($totals['otherCents']), '#7d3c98'],
        ] as [$label, $value, $color])
            <div class="col-sm-6 col-xl-3">
                <div class="hr-kpi" style="--k: {{ $color }}">
                    <div class="small fw-bold" style="color: var(--k)">{{ $label }}</div>
                    <div class="hr-kpi-value">{{ $value }}</div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Ajouter --}}
    <section id="ajouter" class="card border-0 shadow-sm mb-4" aria-labelledby="titre-ajouter">
        <div class="card-body p-3">
            <h2 id="titre-ajouter" class="h5 fw-bold mb-3">Ajouter un déplacement ou des frais</h2>
            <form method="POST" action="{{ route('coach.hours.expenses.store') }}" class="hr-form">
                @csrf
                @include('coach.hours._expense-fields', ['x' => null, 'date' => $newDate, 'p' => 'new', 'competitions' => $competitions])
                <button class="btn btn-primary mt-3">Ajouter</button>
            </form>
            <p class="small text-muted mt-2 mb-0">
                Taux du club : {{ H::euros($rates['km']) }} par km · repas {{ H::euros($rates['meal']) }}. Hébergement et autres frais au montant réel.
                Chaque ligne garde le taux en vigueur le jour de sa saisie.
            </p>
        </div>
    </section>

    {{-- Liste mois par mois --}}
    @forelse ($months as $ym => $rows)
        <section class="card border-0 shadow-sm mb-3" aria-labelledby="mois-{{ $ym }}">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 id="mois-{{ $ym }}" class="h6 fw-bold mb-0">{{ ucfirst(\Illuminate\Support\Carbon::parse($ym . '-01')->locale('fr')->translatedFormat('F Y')) }}</h2>
                    <span class="small"><strong>{{ H::euros($rows->sum(fn ($x) => $x->totalCents())) }}</strong> · {{ $km($rows->sum('km')) }} km</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Date</th><th scope="col">Motif · lieu</th><th scope="col" class="text-end">Km</th>
                                <th scope="col" class="text-end">Repas / hébergement</th><th scope="col">Autres frais</th>
                                <th scope="col" class="text-end">Total</th><th scope="col"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $x)
                                <tr id="frais-{{ $x->id }}">
                                    <td class="text-nowrap">{{ $x->date->format('d/m') }}</td>
                                    <td><strong>{{ $x->reason }}</strong>@if ($x->route)<br><span class="small text-muted">{{ $x->route }}</span>@endif @if ($x->comment)<br><span class="small text-muted">{{ $x->comment }}</span>@endif</td>
                                    <td class="text-end text-nowrap">{{ $x->km ? $x->kmLabel() : '–' }}@if ($x->km)<br><span class="small text-muted">{{ $x->round_trip ? $km($x->km) . ' km · ' : '' }}{{ H::euros($x->kmCents()) }}</span>@endif</td>
                                    <td class="text-end small">
                                        @if ($x->meals){{ $x->meals }} repas · {{ H::euros($x->mealCents()) }}@endif
                                        @if ($x->nights || $x->lodging_cents)<br>{{ $x->nights }} nuit(s) · {{ H::euros($x->lodging_cents) }}@endif
                                        @if (! $x->meals && ! $x->nights && ! $x->lodging_cents) – @endif
                                    </td>
                                    <td class="small">{{ $x->other_cents ? ($x->other_label ?: 'Autres frais') . ' · ' . H::euros($x->other_cents) : '–' }}</td>
                                    <td class="text-end fw-bold text-nowrap">{{ H::euros($x->totalCents()) }}@if ($x->isReimbursed())<br><span class="badge text-bg-success fw-normal">Remboursé le {{ $x->reimbursed_on->format('d/m/Y') }}</span>@endif</td>
                                    <td class="text-end">
                                        @if ($x->isReimbursed())
                                            <span class="small text-muted" title="Frais remboursés : plus modifiables"><i class="fas fa-lock" aria-hidden="true"></i><span class="visually-hidden">Frais remboursés, plus modifiables</span></span>
                                        @else
                                        <details class="hr-edit">
                                            <summary class="btn btn-sm btn-link py-0">Modifier<span class="visually-hidden"> : {{ $x->reason }} du {{ $x->date->format('d/m') }}</span></summary>
                                            <form method="POST" action="{{ route('coach.hours.expenses.update', $x) }}" class="hr-form mt-2 text-start">
                                                @csrf @method('PUT')
                                                @include('coach.hours._expense-fields', ['x' => $x, 'date' => $x->date, 'p' => 'x' . $x->id, 'competitions' => $competitions])
                                                <div class="d-flex gap-2 mt-2">
                                                    <button class="btn btn-sm btn-primary">Enregistrer</button>
                                                    <button form="del-x{{ $x->id }}" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                                </div>
                                            </form>
                                            <form id="del-x{{ $x->id }}" method="POST" action="{{ route('coach.hours.expenses.destroy', $x) }}" onsubmit="return confirm('Supprimer ces frais ?');">@csrf @method('DELETE')</form>
                                        </details>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @empty
        <p class="text-muted">Aucun déplacement ni frais en {{ $year }}.</p>
    @endforelse
</div>
@endsection

@push('styles')
<style>
    .hr-kpi { --k: #2f80b8; background: #fff; border-radius: 12px; padding: .9rem 1rem; box-shadow: 0 1px 3px rgb(0 0 0 / 8%); border-left: 5px solid var(--k); height: 100%; }
    .hr-kpi-value { font-size: 1.5rem; font-weight: 800; }
    .hr-form { background: #f8f9fa; border: 1px solid #e3e8ec; border-radius: 8px; padding: .75rem; }
    .hr-edit[open] { position: relative; }
    .hr-edit[open] .hr-form { position: absolute; right: 0; z-index: 5; width: min(46rem, 90vw); box-shadow: 0 10px 30px rgb(0 0 0 / 15%); background: #fff; }
    details > summary { list-style: none; }
    details > summary::-webkit-details-marker { display: none; }
</style>
@endpush
