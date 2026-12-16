@extends('layouts.committee')

@section('title', 'Frais des coachs')

@section('content')
@php use App\Support\CoachHr as H; $km = fn ($v) => rtrim(rtrim(number_format((float) $v, 1, ',', ' '), '0'), ','); $q = array_filter($filters + ['saison' => $season]); @endphp
@include('committee.work._head', ['title' => 'Frais des coachs — saison ' . $season, 'icon' => 'fa-car-side', 'lead' => 'Déplacements et frais saisis par les coachs (km × taux du club, repas, hébergement, autres frais) et suivi des remboursements.'])

<form method="GET" class="cd-card mb-3 cd-noprint" style="height: auto;">
    <div class="d-flex flex-wrap gap-2 align-items-end">
        <div>
            <label for="saison" class="form-label small fw-semibold mb-1">Saison</label>
            <select id="saison" name="saison" class="form-select form-select-sm">@foreach ($seasons as $s)<option value="{{ $s }}" @selected($s === $season)>{{ $s }}</option>@endforeach</select>
        </div>
        <div>
            <label for="mois" class="form-label small fw-semibold mb-1">Mois</label>
            <select id="mois" name="mois" class="form-select form-select-sm"><option value="">Toute la saison</option>@foreach ($months as $k => $l)<option value="{{ $k }}" @selected($filters['mois'] === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        <div>
            <label for="coach" class="form-label small fw-semibold mb-1">Coach</label>
            <select id="coach" name="coach" class="form-select form-select-sm"><option value="">Tous</option>@foreach ($coaches as $c)<option value="{{ $c->id }}" @selected($filters['coach'] === $c->id)>{{ $c->display_name }}</option>@endforeach</select>
        </div>
        <div>
            <label for="etat" class="form-label small fw-semibold mb-1">Remboursement</label>
            <select id="etat" name="etat" class="form-select form-select-sm">
                <option value="">Tous</option>
                <option value="a-rembourser" @selected($filters['etat'] === 'a-rembourser')>À rembourser</option>
                <option value="rembourse" @selected($filters['etat'] === 'rembourse')>Remboursés</option>
            </select>
        </div>
        <button class="btn btn-sm btn-primary">Afficher</button>
        <div class="ms-auto d-flex gap-2">
            <a href="{{ route('committee.expenses.pdf', $q) }}" class="btn btn-sm btn-outline-danger"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>PDF</a>
            <a href="{{ route('committee.expenses.csv', $q) }}" class="btn btn-sm btn-outline-dark"><i class="fas fa-file-csv me-1" aria-hidden="true"></i>CSV</a>
        </div>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Total des frais', 'value' => H::euros($totals['total']), 'color' => '#0d47a1', 'icon' => 'fa-euro-sign'])</div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Kilomètres', 'value' => $km($totals['km']) . ' km', 'color' => '#157a5a', 'icon' => 'fa-car-side'])
        <div class="small text-muted mt-1">{{ H::euros($totals['kmCents']) }} d'indemnités</div></div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Repas · hébergement · autres', 'value' => H::euros($totals['mealCents'] + $totals['lodgingCents'] + $totals['otherCents']), 'color' => '#b84d0e'])
        <div class="small text-muted mt-1">{{ $totals['meals'] }} repas · {{ H::euros($totals['lodgingCents']) }} · {{ H::euros($totals['otherCents']) }}</div></div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Reste à rembourser', 'value' => H::euros($totals['toReimburse']), 'color' => '#b02a37', 'icon' => 'fa-hourglass-half'])
        <div class="small text-muted mt-1">Remboursé : {{ H::euros($totals['reimbursed']) }}</div></div>
</div>

@if ($byCoach->isNotEmpty())
<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="cd-card" style="height: auto;">
            <h2>Par coach</h2>
            <table class="table table-sm align-middle mb-0 cd-table">
                <thead><tr><th scope="col">Coach</th><th scope="col" class="text-end">Déplacements</th><th scope="col" class="text-end">Km</th><th scope="col" class="text-end">Total</th><th scope="col" class="text-end">À rembourser</th></tr></thead>
                <tbody>
                    @foreach ($byCoach as $c)
                        <tr><td class="fw-semibold">{{ $c['coach']?->display_name ?? 'Compte supprimé' }}</td><td class="text-end">{{ $c['lines'] }}</td><td class="text-end">{{ $km($c['km']) }}</td>
                            <td class="text-end fw-bold">{{ H::euros($c['total']) }}</td><td class="text-end {{ $c['toReimburse'] ? 'text-danger fw-semibold' : 'text-success' }}">{{ $c['toReimburse'] ? H::euros($c['toReimburse']) : 'Soldé' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="cd-card" style="height: auto;">
            <h2>Par mois</h2>
            <table class="table table-sm mb-0 cd-table">
                <tbody>
                    @foreach ($byMonth as $m => $t)
                        <tr><td>{{ ucfirst(\Illuminate\Support\Carbon::parse($m . '-01')->locale('fr')->translatedFormat('F Y')) }}</td><td class="text-end">{{ $km($t['km']) }} km</td><td class="text-end fw-semibold">{{ H::euros($t['total']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

<div class="cd-card" style="height: auto;">
    <h2>{{ $lines->count() }} déplacement(s) et frais</h2>
    @if ($lines->isEmpty())
        <p class="text-muted small mb-0">Aucun frais saisi pour cette période. Les coachs les saisissent dans leur espace (Mes heures › Déplacements et frais).</p>
    @else
        @if ($canReimburse)<form method="POST" action="{{ route('committee.expenses.reimburse') }}" id="reimburse-form">@csrf @method('PUT')@endif
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-2 cd-table">
                <thead><tr>
                    @if ($canReimburse)<th scope="col"><input type="checkbox" class="form-check-input" id="check-all" aria-label="Tout cocher"></th>@endif
                    <th scope="col">Date</th><th scope="col">Coach</th><th scope="col">Motif</th><th scope="col">Lieu / trajet</th><th scope="col" class="text-end">Km</th>
                    <th scope="col" class="text-end">Indemnités km</th><th scope="col" class="text-end">Repas</th><th scope="col" class="text-end">Héberg. / autres</th><th scope="col" class="text-end">Total</th><th scope="col">Remboursé</th>
                </tr></thead>
                <tbody>
                    @foreach ($lines as $x)
                        <tr>
                            @if ($canReimburse)<td><input type="checkbox" class="form-check-input exp-check" name="ids[]" value="{{ $x->id }}" aria-label="Choisir {{ $x->reason }} du {{ $x->date->format('d/m') }}"></td>@endif
                            <td class="text-nowrap">{{ $x->date->format('d/m/Y') }}</td>
                            <td class="small">{{ $x->user?->display_name ?? '—' }}</td>
                            <td><strong>{{ $x->reason }}</strong>@if ($x->comment)<span class="d-block small text-muted">{{ $x->comment }}</span>@endif</td>
                            <td class="small">{{ $x->route ?: '—' }}@if ($x->km_one_way && $x->round_trip) <span class="text-muted">{{ $x->kmLabel() }}</span>@endif</td>
                            <td class="text-end text-nowrap">{{ $x->km ? $km($x->km) . ' km' : '–' }}</td>
                            <td class="text-end text-nowrap">{{ $x->km ? H::euros($x->kmCents()) : '–' }}@if ($x->km)<span class="d-block small text-muted">{{ number_format($x->km_rate_cents / 100, 2, ',', '') }} €/km</span>@endif</td>
                            <td class="text-end text-nowrap">{{ $x->meals ? $x->meals . ' · ' . H::euros($x->mealCents()) : '–' }}</td>
                            <td class="text-end text-nowrap small">{{ $x->lodging_cents ? H::euros($x->lodging_cents) : '' }}{{ $x->lodging_cents && $x->other_cents ? ' + ' : '' }}{{ $x->other_cents ? ($x->other_label ?: 'autres') . ' ' . H::euros($x->other_cents) : '' }}{{ ! $x->lodging_cents && ! $x->other_cents ? '–' : '' }}</td>
                            <td class="text-end fw-bold text-nowrap">{{ H::euros($x->totalCents()) }}</td>
                            <td class="text-nowrap">{!! $x->isReimbursed() ? '<span class="badge text-bg-success">' . $x->reimbursed_on->format('d/m/Y') . '</span>' : '<span class="badge text-bg-warning">À rembourser</span>' !!}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr>
                    @if ($canReimburse)<th></th>@endif
                    <th colspan="4">Total</th><th class="text-end">{{ $km($totals['km']) }} km</th><th class="text-end">{{ H::euros($totals['kmCents']) }}</th><th class="text-end">{{ H::euros($totals['mealCents']) }}</th>
                    <th class="text-end">{{ H::euros($totals['lodgingCents'] + $totals['otherCents']) }}</th><th class="text-end">{{ H::euros($totals['total']) }}</th><th></th>
                </tr></tfoot>
            </table>
        </div>
        @if ($canReimburse)
            <div class="d-flex flex-wrap gap-2 align-items-end cd-noprint">
                <div>
                    <label for="reimbursed_on" class="form-label small fw-semibold mb-1">Lignes cochées : remboursées le</label>
                    <input type="date" id="reimbursed_on" name="reimbursed_on" class="form-control form-control-sm" value="{{ today()->toDateString() }}">
                </div>
                <button name="action" value="mark" class="btn btn-sm btn-success"><i class="fas fa-check me-1" aria-hidden="true"></i>Marquer remboursées</button>
                <button name="action" value="unmark" class="btn btn-sm btn-outline-secondary" onclick="return confirm('Annuler le remboursement des lignes cochées ?')">Annuler le remboursement</button>
            </div>
            </form>
        @endif
    @endif
    <p class="small text-muted mt-3 mb-0">Taux kilométrique et forfait repas : réglés par l'administrateur (Admin › RH coachs) ; chaque ligne garde le taux en vigueur le jour de sa saisie. Les frais remboursés ne sont plus modifiables par le coach.</p>
</div>

@if ($canReimburse)
@push('scripts')
<script>
document.getElementById('check-all')?.addEventListener('change', function (e) {
    document.querySelectorAll('.exp-check').forEach(function (c) { c.checked = e.target.checked; });
});
</script>
@endpush
@endif
@endsection
