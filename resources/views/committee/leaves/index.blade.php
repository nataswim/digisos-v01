@extends('layouts.committee')

@section('title', 'Congés des salariés')

@section('content')
@php use App\Models\LeaveRequest as L; @endphp
@include('committee.work._head', ['title' => 'Congés des salariés — saison ' . $season, 'icon' => 'fa-umbrella-beach', 'lead' => 'Demandes faites par les salariés dans leur espace coach. Le président seul approuve ou rejette ; les membres « Accès RH » consultent.'])

@if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif

<p class="small mb-3 cd-noprint">
    <a href="{{ route('committee.ccns') }}"><i class="fas fa-scale-balanced me-1" aria-hidden="true"></i>La convention collective du sport (CCNS) : congés payés, événements familiaux, FAQ</a>
</p>

{{-- À traiter --}}
<section class="cd-card mb-4 lv-pending" style="height: auto;" aria-labelledby="lv-pending">
    <h2 id="lv-pending"><i class="fas fa-hourglass-half text-warning me-2" aria-hidden="true"></i>Demandes en attente ({{ $pending->count() }})</h2>
    @unless ($isPresident)<p class="small text-muted">Seul le président répond aux demandes : vous les voyez en lecture.</p>@endunless
    @forelse ($pending as $leave)
        <div class="lv-row">
            <div class="me-auto">
                <a href="{{ route('committee.leaves.show', $leave) }}" class="fw-bold">{{ $leave->user?->display_name ?? 'Compte supprimé' }} · {{ $leave->type_label }}</a>
                <div class="small text-muted">{{ ucfirst($leave->period_label) }} · {{ $leave->days }} j · demandé le {{ $leave->created_at->format('d/m/Y') }}</div>
            </div>
            @if ($leave->proofMissing())<span class="badge bg-light text-danger border">Justificatif manquant</span>@endif
            @if ($leave->isLate())<span class="badge bg-light text-dark border">Moins de 2 jours avant</span>@endif
            <a href="{{ route('committee.leaves.show', $leave) }}" class="btn btn-sm {{ $isPresident ? 'btn-primary' : 'btn-outline-primary' }}">{{ $isPresident ? 'Répondre' : 'Voir' }}</a>
        </div>
    @empty
        <p class="text-muted mb-0">Aucune demande en attente.</p>
    @endforelse
</section>

{{-- Calendrier du mois --}}
<section class="cd-card mb-4" style="height: auto;" aria-labelledby="lv-cal">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
        <h2 id="lv-cal" class="mb-0 me-auto"><i class="fas fa-calendar-days text-primary me-2" aria-hidden="true"></i>Absences de {{ $month->translatedFormat('F Y') }}</h2>
        <div class="d-flex gap-1 cd-noprint">
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('committee.leaves.index', array_filter($filters + ['saison' => $season, 'mois' => $month->copy()->subMonth()->format('Y-m')])) }}#lv-cal" aria-label="Mois précédent"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('committee.leaves.index', array_filter($filters + ['saison' => $season])) }}#lv-cal">Ce mois</a>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('committee.leaves.index', array_filter($filters + ['saison' => $season, 'mois' => $month->copy()->addMonth()->format('Y-m')])) }}#lv-cal" aria-label="Mois suivant"><i class="fas fa-chevron-right" aria-hidden="true"></i></a>
        </div>
    </div>
    @if ($people->isEmpty())
        <p class="text-muted mb-0">Aucune absence ce mois-ci.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm lv-cal mb-1">
                <thead><tr><th scope="col">Salarié</th>
                    @for ($d = $month->copy(); $d->lte($monthEnd); $d->addDay())
                        <th scope="col" class="text-center {{ $d->isSunday() ? 'lv-sun' : '' }}">{{ $d->day }}<br><small>{{ mb_substr($d->translatedFormat('D'), 0, 2) }}</small></th>
                    @endfor
                </tr></thead>
                <tbody>
                    @foreach ($people as $p)
                        <tr><th scope="row" class="text-nowrap">{{ $p->display_name }}</th>
                            @for ($d = $month->copy(); $d->lte($monthEnd); $d->addDay())
                                @php $l = $monthLeaves->sortBy(fn ($x) => $x->status === 'approuvee' ? 0 : 1)->first(fn ($x) => $x->user_id === $p->id && $d->between($x->starts_on, $x->ends_on)); @endphp
                                <td class="text-center {{ $d->isSunday() ? 'lv-sun' : '' }} {{ $l ? 'lv-off lv-off--' . $l->status : '' }}" @if ($l) title="{{ $l->type_label }} · {{ $l->status_label }}" @endif>@if ($l)<span class="visually-hidden">{{ $l->type_label }} ({{ $l->status_label }})</span>@endif</td>
                            @endfor
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="small text-muted mb-0"><span class="lv-key lv-off--approuvee"></span> approuvé · <span class="lv-key lv-off--en_attente"></span> en attente</p>
    @endif
</section>

{{-- Total simple des jours pris --}}
<section class="cd-card mb-4" style="height: auto;" aria-labelledby="lv-totals">
    <h2 id="lv-totals"><i class="fas fa-calculator text-primary me-2" aria-hidden="true"></i>Jours pris sur la saison (demandes approuvées)</h2>
    @if ($totals->isEmpty())
        <p class="text-muted mb-0">Aucun congé approuvé sur la saison.</p>
    @else
        @php $used = collect(L::TYPES)->filter(fn ($t, $k) => $totals->contains(fn ($row) => isset($row['types'][$k]))); @endphp
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th scope="col">Salarié</th>@foreach ($used as $k => $t)<th scope="col" class="text-center small">{{ $t[0] }}</th>@endforeach<th scope="col" class="text-center">Total</th></tr></thead>
                <tbody>
                    @foreach ($totals as $t)
                        <tr><th scope="row">{{ $t['user']?->display_name ?? '—' }}</th>
                            @foreach ($used as $k => $x)<td class="text-center">{{ $t['types'][$k] ?? '' }}</td>@endforeach
                            <td class="text-center fw-bold">{{ $t['total'] }} j</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="small text-muted mt-2 mb-0">Jours ouvrables (lundi → samedi, hors fériés), corrigés le cas échéant par le président.</p>
    @endif
</section>

{{-- Toutes les demandes --}}
<form method="GET" class="cd-card mb-3 cd-noprint" style="height: auto;">
    <div class="d-flex flex-wrap gap-2 align-items-end">
        <div><label for="saison" class="form-label small fw-semibold mb-1">Saison</label>
            <select id="saison" name="saison" class="form-select form-select-sm">@foreach ($seasons as $s)<option value="{{ $s }}" @selected($s === $season)>{{ $s }}</option>@endforeach</select></div>
        <div><label for="salarie" class="form-label small fw-semibold mb-1">Salarié</label>
            <select id="salarie" name="salarie" class="form-select form-select-sm"><option value="">Tous</option>@foreach ($employees as $e)<option value="{{ $e->id }}" @selected($filters['salarie'] === $e->id)>{{ $e->display_name }}</option>@endforeach</select></div>
        <div><label for="type" class="form-label small fw-semibold mb-1">Type</label>
            <select id="type" name="type" class="form-select form-select-sm"><option value="">Tous</option>@foreach (L::TYPES as $k => $t)<option value="{{ $k }}" @selected($filters['type'] === $k)>{{ $t[0] }}</option>@endforeach</select></div>
        <div><label for="statut" class="form-label small fw-semibold mb-1">Réponse</label>
            <select id="statut" name="statut" class="form-select form-select-sm"><option value="">Toutes</option>@foreach (L::STATUSES as $k => $t)<option value="{{ $k }}" @selected($filters['statut'] === $k)>{{ $t[0] }}</option>@endforeach</select></div>
        <button class="btn btn-sm btn-primary">Afficher</button>
    </div>
</form>

<section class="cd-card mb-4" style="height: auto;" aria-labelledby="lv-all">
    <h2 id="lv-all"><i class="fas fa-list text-primary me-2" aria-hidden="true"></i>{{ $leaves->count() }} demande(s) sur la saison</h2>
    @if ($leaves->isEmpty())
        <p class="text-muted mb-0">Aucune demande.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th scope="col">Salarié</th><th scope="col">Type</th><th scope="col">Période</th><th scope="col" class="text-center">Jours</th><th scope="col">Réponse</th><th scope="col" class="cd-noprint"><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($leaves as $leave)
                        <tr>
                            <td>{{ $leave->user?->display_name ?? '—' }}</td>
                            <td><i class="fas {{ $leave->type_icon }} me-1 text-muted" aria-hidden="true"></i>{{ $leave->type_label }}@if ($leave->files_count) <i class="fas fa-paperclip text-muted" title="Justificatif joint" aria-label="Justificatif joint"></i>@endif</td>
                            <td class="small">{{ $leave->starts_on->format('d/m/Y') }}@unless ($leave->starts_on->equalTo($leave->ends_on)) → {{ $leave->ends_on->format('d/m/Y') }}@endunless</td>
                            <td class="text-center">{{ $leave->days }}</td>
                            <td><span class="badge bg-{{ $leave->status_color }} {{ $leave->status_color === 'warning' ? 'text-dark' : '' }}">{{ $leave->status_label }}</span></td>
                            <td class="text-end cd-noprint text-nowrap">
                                <a href="{{ route('committee.leaves.show', $leave) }}" class="btn btn-sm btn-outline-primary">Voir</a>
                                <a href="{{ route('committee.leaves.pdf', $leave) }}" class="btn btn-sm btn-outline-danger" aria-label="Formulaire PDF"><i class="fas fa-file-pdf" aria-hidden="true"></i></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection

@push('styles')
<style>
    .lv-row { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; padding: .6rem 0; border-top: 1px solid #eef2f6; }
    .lv-row:first-of-type { border-top: 0; }
    .lv-cal th, .lv-cal td { font-size: .75rem; padding: .25rem .2rem; min-width: 1.6rem; }
    .lv-cal .lv-sun { background: #f4f6f8; }
    .lv-off--approuvee, .lv-key.lv-off--approuvee { background: #2e80b8 !important; }
    .lv-off--en_attente, .lv-key.lv-off--en_attente { background: repeating-linear-gradient(45deg, #f9be38 0 4px, #fde7b0 4px 8px) !important; }
    .lv-key { display: inline-block; width: .9rem; height: .9rem; border-radius: 3px; vertical-align: -2px; }
</style>
@endpush
