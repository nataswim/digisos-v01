@extends($area === 'admin' ? 'layouts.admin' : 'layouts.committee')

@section('title', 'Simulation — ' . $sim->title)

@section('content')
@php
    use App\Support\CoachHr as H;
    use App\Services\CoachHrSimulator as S;
    $t = $result['totals'];
    $d = fn ($m) => $m ? H::duration($m) : '–';
    $editable = $area === 'admin';
    $csv = route('committee.hr.simulations.csv', $sim);
    $pdf = route('committee.hr.simulations.pdf', $sim);
    $jours = [1 => 'Lun', 2 => 'Mar', 3 => 'Mer', 4 => 'Jeu', 5 => 'Ven', 6 => 'Sam', 7 => 'Dim'];
@endphp

@if ($area === 'committee')
    @include('committee.work._head', ['title' => 'Simulation : ' . $sim->title, 'icon' => 'fa-calculator', 'lead' => 'Préparée par l\'administrateur. Lecture seule.'])
    <p class="mb-3"><a href="{{ route('committee.hr.simulations.index') }}" class="small"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Toutes les simulations</a></p>
@else
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
        <div>
            <p class="text-uppercase small fw-semibold text-muted mb-1">Simulation de saison</p>
            <h1 class="h3 fw-bold mb-1">{{ $sim->title }}</h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.coach-hr.simulations.index') }}" class="btn btn-sm btn-outline-secondary">Toutes les simulations</a>
            <a href="{{ route('admin.coach-hr.simulations.edit', $sim) }}" class="btn btn-sm btn-primary"><i class="fas fa-pen me-1" aria-hidden="true"></i>Modifier le planning</a>
            <form method="POST" action="{{ route('admin.coach-hr.simulations.duplicate', $sim) }}">@csrf
                <button class="btn btn-sm btn-outline-primary"><i class="fas fa-copy me-1" aria-hidden="true"></i>Dupliquer</button></form>
            <a href="{{ route('committee.hr.simulations.show', $sim) }}" class="btn btn-sm btn-outline-danger"><i class="fas fa-landmark me-1" aria-hidden="true"></i>Vue du comité</a>
            <form method="POST" action="{{ route('admin.coach-hr.simulations.destroy', $sim) }}" onsubmit="return confirm('Supprimer cette simulation ?');">@csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash" aria-hidden="true"></i><span class="visually-hidden">Supprimer</span></button></form>
        </div>
    </div>
    @if ($errors->any())<div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
@endif

<div class="sim-card mb-3">
    <div class="d-flex flex-wrap justify-content-between gap-2">
        <div>
            <strong>{{ $sim->coach?->display_name ?? 'Coach supprimé' }}</strong> · du {{ $sim->starts_on->format('d/m/Y') }} au {{ $sim->ends_on->format('d/m/Y') }}
            <div class="small text-muted">Mise à jour le {{ $sim->updated_at->timezone('Europe/Paris')->format('d/m/Y à H:i') }}</div>
        </div>
        <div class="d-flex gap-2 cd-noprint">
            <a href="{{ $pdf }}" class="btn btn-sm btn-outline-danger"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>PDF</a>
            <a href="{{ $csv }}" class="btn btn-sm btn-outline-dark"><i class="fas fa-file-csv me-1" aria-hidden="true"></i>CSV</a>
        </div>
    </div>
    @if ($sim->notes)<div class="small mt-2 sim-notes">{!! nl2br(e($sim->notes)) !!}</div>@endif
</div>

<div class="sim-kpis mb-3">
    <div class="sim-kpi sim-kpi--total"><span>Total simulé</span><strong>{{ H::duration($t['total']) }}</strong><small>{{ $t['counted'] }} semaine(s) comptée(s)</small></div>
    <div class="sim-kpi"><span>Période scolaire</span><strong>{{ $d($t['scolaire']) }}</strong></div>
    <div class="sim-kpi"><span>Vacances scolaires</span><strong>{{ $d($t['vacances']) }}</strong></div>
    <div class="sim-kpi"><span>Compétitions et dates</span><strong>{{ $d($t['events']) }}</strong></div>
    <div class="sim-kpi"><span>Corrections</span><strong>{{ $t['adjust'] ? ($t['adjust'] > 0 ? '+' : '−') . H::duration(abs($t['adjust'])) : '–' }}</strong><small>{{ $t['overridden'] }} semaine(s) corrigée(s)</small></div>
    <div class="sim-kpi"><span>Semaines retirées</span><strong>{{ $t['excluded'] }}</strong><small>{{ $t['holidays'] }} jour(s) férié(s) sans entraînement</small></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="sim-card h-100">
            <h2 class="h6 fw-bold">Par mois</h2>
            <table class="table table-sm mb-0">
                <tbody>
                    @forelse ($t['byMonth'] as $month => $min)
                        <tr><td>{{ ucfirst(\Illuminate\Support\Carbon::parse($month . '-01')->locale('fr')->translatedFormat('F Y')) }}</td><td class="text-end fw-semibold">{{ H::duration($min) }}</td></tr>
                    @empty
                        <tr><td class="text-muted">Aucune heure.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="sim-card h-100">
            <h2 class="h6 fw-bold">Planning saisi</h2>
            @foreach (H::PERIODS as $period => $label)
                @php $rows = collect($sim->slots ?? [])->where('period', $period); @endphp
                <p class="small mb-1"><strong>{{ $label }}</strong> ({{ H::duration($rows->sum(fn ($s) => S::minutesBetween($s['start'], $s['end']))) }} par semaine) :
                    {{ $rows->isEmpty() ? 'aucun créneau' : $rows->map(fn ($s) => $jours[$s['day']] . ' ' . $s['start'] . '–' . $s['end'] . ' ' . (H::ACTIVITIES[$s['activity']] ?? '') . ($s['comment'] ? ' (' . $s['comment'] . ')' : ''))->implode(' · ') }}</p>
            @endforeach
            <p class="small mb-1"><strong>Vacances :</strong>
                {{ collect($sim->vacations ?? [])->map(fn ($v) => ($v['name'] ?: 'Vacances') . ' ' . \Illuminate\Support\Carbon::parse($v['from'])->format('d/m') . '–' . \Illuminate\Support\Carbon::parse($v['to'])->format('d/m'))->implode(' · ') ?: 'aucune' }}</p>
            <p class="small mb-0"><strong>Dates précises :</strong> {{ count($sim->events ?? []) }}
                @if ($t['byActivity'])· par activité : {{ collect($t['byActivity'])->map(fn ($m, $a) => (H::ACTIVITIES[$a] ?? $a) . ' ' . H::duration($m))->implode(' · ') }}@endif</p>
        </div>
    </div>
</div>

<div class="sim-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h2 class="h6 fw-bold mb-0">Semaine par semaine</h2>
        @if ($editable)<p class="small text-muted mb-0">Décochez une semaine pour la retirer ; saisissez des heures pour remplacer le calcul (ex. 6, 6,5 ou 6h30).</p>@endif
    </div>
    @if ($editable)<form method="POST" action="{{ route('admin.coach-hr.simulations.weeks', $sim) }}">@csrf @method('PUT')@endif
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-2 sim-weeks">
            <thead><tr>
                <th scope="col">Semaine</th><th scope="col">Type</th><th scope="col" class="text-end">Créneaux</th><th scope="col" class="text-end">Dates précises</th>
                <th scope="col" class="text-end">Calcul</th><th scope="col" class="text-center">Comptée</th><th scope="col">Heures corrigées</th><th scope="col" class="text-end">Total</th><th scope="col">Détail</th>
            </tr></thead>
            <tbody>
                @foreach ($result['weeks'] as $w)
                    @php $m = $w['monday']; @endphp
                    <tr class="{{ $w['excluded'] ? 'is-excluded' : '' }} {{ $w['override'] !== null ? 'is-override' : '' }}">
                        <td class="text-nowrap"><strong>S{{ $w['number'] }}</strong> <span class="small text-muted">{{ \Illuminate\Support\Carbon::parse($m)->format('d/m') }}–{{ \Illuminate\Support\Carbon::parse($w['sunday'])->format('d/m') }}</span></td>
                        <td><span class="sim-type sim-type--{{ $w['type'] }}">{{ ['scolaire' => 'Scolaire', 'vacances' => 'Vacances', 'mixte' => 'Mixte'][$w['type']] }}</span></td>
                        <td class="text-end">{{ $d($w['slots']) }}</td>
                        <td class="text-end">{{ $d($w['events']) }}</td>
                        <td class="text-end text-muted">{{ $d($w['computed']) }}</td>
                        <td class="text-center">
                            @if ($editable)
                                <input type="hidden" name="weeks[{{ $m }}][counted]" value="0">
                                <input type="checkbox" class="form-check-input" name="weeks[{{ $m }}][counted]" value="1" @checked(! $w['excluded']) aria-label="Compter la semaine {{ $w['number'] }}">
                            @else
                                {!! $w['excluded'] ? '<span class="badge text-bg-secondary">retirée</span>' : '<i class="fas fa-check text-success" aria-label="oui"></i>' !!}
                            @endif
                        </td>
                        <td>
                            @if ($editable)
                                <div class="d-flex gap-1">
                                    <input type="text" name="weeks[{{ $m }}][hours]" class="form-control form-control-sm" style="width: 5.5rem;" value="{{ old("weeks.$m.hours", S::hoursInput($w['override'])) }}" placeholder="—" aria-label="Heures corrigées semaine {{ $w['number'] }}">
                                    <input type="text" name="weeks[{{ $m }}][note]" maxlength="150" class="form-control form-control-sm" style="min-width: 11rem;" value="{{ old("weeks.$m.note", $w['note']) }}" placeholder="note" aria-label="Note semaine {{ $w['number'] }}">
                                </div>
                            @else
                                {{ $w['override'] !== null ? H::duration($w['override']) : '' }} <span class="small text-muted">{{ $w['note'] }}</span>
                            @endif
                        </td>
                        <td class="text-end fw-bold">{{ $d($w['total']) }}</td>
                        <td class="small text-muted">{{ implode(' · ', array_merge(array_map(fn ($h) => 'Férié : ' . $h, $w['holidays']), $w['eventList'])) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr><th colspan="7">Total ({{ $t['counted'] }} semaine(s) comptée(s))</th><th class="text-end">{{ H::duration($t['total']) }}</th><th></th></tr></tfoot>
        </table>
    </div>
    @if ($editable)
        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1" aria-hidden="true"></i>Enregistrer les semaines</button>
    </form>
    @endif
</div>
@endsection

@push('styles')
<style>
    .sim-card { background: #fff; border-radius: 14px; padding: 1rem 1.15rem; box-shadow: 0 1px 6px rgb(0 0 0 / 8%); }
    .sim-notes { background: #f8f9fa; border-radius: 8px; padding: .5rem .7rem; }
    .sim-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: .6rem; }
    .sim-kpi { background: #fff; border-radius: 12px; padding: .7rem .9rem; box-shadow: 0 1px 6px rgb(0 0 0 / 8%); border-top: 4px solid #2f80b8; }
    .sim-kpi span { display: block; font-size: .78rem; color: #5b6770; text-transform: uppercase; letter-spacing: .03em; }
    .sim-kpi strong { font-size: 1.35rem; display: block; }
    .sim-kpi small { color: #6c757d; }
    .sim-kpi--total { background: #0d47a1; color: #fff; border-top-color: #efa525; }
    .sim-kpi--total span, .sim-kpi--total small { color: #dbe7ff; }
    .sim-type { font-size: .75rem; font-weight: 700; border-radius: 999px; padding: .1rem .55rem; }
    .sim-type--scolaire { background: #e3f0fb; color: #0d47a1; }
    .sim-type--vacances { background: #fff1d6; color: #8a5a00; }
    .sim-type--mixte { background: #efe3fb; color: #6a1b9a; }
    .sim-weeks tr.is-excluded td { opacity: .5; text-decoration: line-through; }
    .sim-weeks tr.is-excluded td:nth-child(6), .sim-weeks tr.is-excluded td:nth-child(7) { opacity: 1; text-decoration: none; }
    .sim-weeks tr.is-override td:nth-child(8) { color: #b84d0e; }
</style>
@endpush
