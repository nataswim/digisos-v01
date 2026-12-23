@extends($readOnly ? 'layouts.committee' : 'layouts.coach')

@section('title', $readOnly ? 'Heures de ' . $coach->display_name : 'Mes heures et frais')

@section('content')
@php
    use App\Support\CoachHr as H;
    $sem = $monday->toDateString();
    $weekRoute = fn ($d) => $readOnly ? route('committee.hr.show', [$coach, 'semaine' => $d]) : route('coach.hours.index', ['semaine' => $d]);
    $pdfRoute = fn ($params) => $readOnly ? route('committee.hr.pdf', [$coach] + $params) : route('coach.hours.pdf', $params);
@endphp
<div class="container-lg hr-week">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3">
        <div>
            <p class="text-uppercase small fw-semibold text-muted mb-1">{{ $readOnly ? 'Comité directeur · heures des coachs (lecture seule)' : 'Espace coach · RH' }}</p>
            <h1 class="h3 fw-bold mb-1"><i class="fas fa-user-clock text-primary me-2" aria-hidden="true"></i>{{ $readOnly ? $coach->display_name : 'Mes heures et frais' }}</h1>
            <p class="text-muted small mb-0">Semaine du {{ $monday->locale('fr')->translatedFormat('j F') }} au {{ $monday->copy()->addDays(6)->locale('fr')->translatedFormat('j F Y') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ $weekRoute($monday->copy()->subWeek()->toDateString()) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-chevron-left" aria-hidden="true"></i><span class="visually-hidden">Semaine précédente</span></a>
            <a href="{{ $weekRoute(today()->toDateString()) }}" class="btn btn-sm btn-outline-primary">Cette semaine</a>
            <a href="{{ $weekRoute($monday->copy()->addWeek()->toDateString()) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-chevron-right" aria-hidden="true"></i><span class="visually-hidden">Semaine suivante</span></a>
            <a href="{{ $pdfRoute(['semaine' => $sem]) }}" class="btn btn-sm btn-danger"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>PDF de la semaine</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    {{-- Récapitulatif : semaine, mois, année, depuis le début --}}
    <div class="row g-3 mb-4">
        @foreach ($recap as $label => $r)
            <div class="col-sm-6 col-xl-3">
                <div class="hr-kpi hr-kpi--{{ $loop->index }}">
                    <div class="small fw-bold hr-kpi-label">{{ $label }}</div>
                    <div class="hr-kpi-value">{{ H::duration($r['minutes']) }}</div>
                    <dl class="hr-kpi-counts">
                        @foreach (\App\Services\CoachHrReport::COUNTED as $k => $l)
                            <div><dt>{{ $l }}</dt><dd>{{ $r['counts'][$k] }}@if ($r['countedMinutes'][$k]) <span>· {{ H::duration($r['countedMinutes'][$k]) }}</span>@endif</dd></div>
                        @endforeach
                    </dl>
                    <div class="small text-muted">{{ rtrim(rtrim(number_format($r['km'], 1, ',', ' '), '0'), ',') }} km · frais {{ H::euros($r['expensesCents']) }}</div>
                </div>
            </div>
        @endforeach
    </div>

    @if (! $readOnly)
        <div class="d-flex flex-wrap gap-2 mb-4">
            @if ($hasTemplate)
                <form method="POST" action="{{ route('coach.hours.fill') }}">
                    @csrf
                    <input type="hidden" name="semaine" value="{{ $sem }}">
                    <button class="btn btn-sm btn-outline-success"><i class="fas fa-wand-magic-sparkles me-1" aria-hidden="true"></i>Remplir cette semaine avec ma semaine type</button>
                </form>
            @endif
            <a href="{{ route('coach.hours.expenses.index') }}" class="btn btn-sm btn-primary"><i class="fas fa-car-side me-1" aria-hidden="true"></i>Déplacements et frais</a>
            <a href="{{ route('coach.hours.template') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-calendar-week me-1" aria-hidden="true"></i>Ma semaine type</a>
            <details class="hr-period">
                <summary class="btn btn-sm btn-outline-danger"><i class="fas fa-eraser me-1" aria-hidden="true"></i>Vider cette semaine</summary>
                <form method="POST" action="{{ route('coach.hours.clear') }}" class="hr-form mt-2"
                      onsubmit="return confirm('Supprimer toutes les heures et tous les forfaits de la semaine {{ $monday->isoWeek() }} ? Cette action est définitive.');">
                    @csrf
                    <input type="hidden" name="semaine" value="{{ $sem }}">
                    <p class="small mb-2">Supprime toutes les heures et tous les forfaits du {{ $monday->format('d/m') }} au {{ $monday->copy()->addDays(6)->format('d/m') }}, pour refaire la semaine (par exemple avec la semaine type).</p>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="frais" value="1" id="vider-frais">
                        <label class="form-check-label small" for="vider-frais">Supprimer aussi les déplacements et frais de la semaine</label>
                    </div>
                    <button class="btn btn-sm btn-danger">Vider la semaine</button>
                </form>
            </details>
            <details class="hr-period">
                <summary class="btn btn-sm btn-outline-danger"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>PDF sur une période</summary>
                <form method="GET" action="{{ route('coach.hours.pdf') }}" class="d-flex flex-wrap gap-2 align-items-end mt-2">
                    <div><label for="du" class="form-label small fw-semibold mb-1">Du</label><input type="date" id="du" name="du" required class="form-control form-control-sm" value="{{ $monday->copy()->startOfMonth()->toDateString() }}"></div>
                    <div><label for="au" class="form-label small fw-semibold mb-1">Au</label><input type="date" id="au" name="au" required class="form-control form-control-sm" value="{{ $monday->copy()->endOfMonth()->toDateString() }}"></div>
                    <button class="btn btn-sm btn-danger">Télécharger</button>
                </form>
            </details>
        </div>
    @else
        <details class="hr-period mb-4">
            <summary class="btn btn-sm btn-outline-danger"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>PDF sur une période</summary>
            <form method="GET" action="{{ route('committee.hr.pdf', $coach) }}" class="d-flex flex-wrap gap-2 align-items-end mt-2">
                <div><label for="du" class="form-label small fw-semibold mb-1">Du</label><input type="date" id="du" name="du" required class="form-control form-control-sm" value="{{ $monday->copy()->startOfMonth()->toDateString() }}"></div>
                <div><label for="au" class="form-label small fw-semibold mb-1">Au</label><input type="date" id="au" name="au" required class="form-control form-control-sm" value="{{ $monday->copy()->endOfMonth()->toDateString() }}"></div>
                <button class="btn btn-sm btn-danger">Télécharger</button>
            </form>
        </details>
    @endif

    {{-- Jours de la semaine --}}
    @foreach ($days as $day)
        @php $d = $day['date']; $key = $d->format('Ymd'); @endphp
        <section class="card border-0 shadow-sm mb-3 hr-day {{ $d->isToday() ? 'hr-day--today' : '' }}" aria-labelledby="jour-{{ $key }}">
            <div class="card-body p-3">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <h2 id="jour-{{ $key }}" class="h6 fw-bold mb-0">{{ ucfirst($d->locale('fr')->translatedFormat('l j F')) }}</h2>
                    <span class="badge {{ $day['period'] === 'vacances' ? 'bg-warning text-dark' : 'bg-light text-muted border' }}">{{ H::PERIODS[$day['period']] }}</span>
                    @if ($day['holiday'])<span class="badge bg-danger">Férié · {{ $day['holiday'] }}</span>@endif
                    @foreach ($day['leaves'] ?? [] as $leave)<span class="badge hr-leave-badge"><i class="fas {{ $leave->type_icon }} me-1" aria-hidden="true"></i>Congé · {{ $leave->type_label }}</span>@endforeach
                    @php $mins = $day['entries']->sum('minutes'); @endphp
                    @if ($mins)<span class="ms-auto fw-bold">{{ H::duration($mins) }}</span>@endif
                </div>

                @if ($day['entries']->isNotEmpty())
                    <ul class="list-unstyled mb-2">
                        @foreach ($day['entries'] as $e)
                            <li class="hr-line">
                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                    @if ($e->isPackage())
                                        <span class="badge hr-badge-package">Forfait</span>
                                        <span class="fw-semibold">{{ H::ACTIVITIES[$e->activity] ?? $e->activity }}</span>
                                        <span>{{ $e->package_label }}</span>
                                    @else
                                        <span class="badge bg-light text-dark border">{{ H::DAY_PARTS[$e->day_part] ?? $e->day_part }}</span>
                                        <span class="font-monospace">{{ $e->starts_at }} – {{ $e->ends_at }}</span>
                                        <span class="fw-semibold">{{ H::ACTIVITIES[$e->activity] ?? $e->activity }}</span>
                                    @endif
                                    <span class="text-muted">{{ H::duration($e->minutes) }}</span>
                                    @if ($e->isSpecial())<span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">Forfait spécial @if ($e->special_rate_cents) {{ H::euros($e->special_rate_cents) }}/h @endif</span>@endif
                                    @if ($e->comment)<span class="small text-muted">· {{ $e->comment }}</span>@endif
                                    @unless ($readOnly)
                                        <details class="ms-auto">
                                            <summary class="btn btn-sm btn-link py-0">Modifier<span class="visually-hidden"> la ligne {{ $e->isPackage() ? $e->package_label : 'de ' . $e->starts_at }}</span></summary>
                                            <form method="POST" action="{{ route('coach.hours.entries.update', $e) }}" class="hr-form mt-2">
                                                @csrf @method('PUT')
                                                @if ($e->isPackage())
                                                    @include('coach.hours._package-fields', ['e' => $e, 'date' => $d, 'p' => 'e' . $e->id])
                                                @else
                                                    @include('coach.hours._entry-fields', ['e' => $e, 'date' => $d, 'p' => 'e' . $e->id])
                                                @endif
                                                <div class="d-flex gap-2 mt-2">
                                                    <button class="btn btn-sm btn-primary">Enregistrer</button>
                                                    <button form="del-e{{ $e->id }}" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                                </div>
                                            </form>
                                            <form id="del-e{{ $e->id }}" method="POST" action="{{ route('coach.hours.entries.destroy', $e) }}" onsubmit="return confirm('Supprimer cette ligne ?');">@csrf @method('DELETE')</form>
                                        </details>
                                    @endunless
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($day['expenses']->isNotEmpty())
                    <ul class="list-unstyled mb-2">
                        @foreach ($day['expenses'] as $x)
                            <li class="hr-line hr-line--expense">
                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                    <i class="fas fa-car-side text-primary" aria-hidden="true"></i>
                                    <span class="fw-semibold">{{ $x->reason }}</span>
                                    @if ($x->route)<span class="small text-muted">{{ $x->route }}</span>@endif
                                    @if ($x->other_cents)<span class="small">{{ $x->other_label ?: 'Autres frais' }} = {{ H::euros($x->other_cents) }}</span>@endif
                                    @if ($x->km)<span class="small">{{ rtrim(rtrim(number_format($x->km, 1, ',', ' '), '0'), ',') }} km = {{ H::euros($x->kmCents()) }}</span>@endif
                                    @if ($x->meals)<span class="small">{{ $x->meals }} repas = {{ H::euros($x->mealCents()) }}</span>@endif
                                    @if ($x->nights || $x->lodging_cents)<span class="small">{{ $x->nights }} nuit(s) = {{ H::euros($x->lodging_cents) }}</span>@endif
                                    <span class="fw-bold">{{ H::euros($x->totalCents()) }}</span>
                                    @if ($x->comment)<span class="small text-muted">· {{ $x->comment }}</span>@endif
                                    @unless ($readOnly)
                                        <a href="{{ route('coach.hours.expenses.index', ['annee' => $x->date->year]) }}#frais-{{ $x->id }}" class="btn btn-sm btn-link py-0 ms-auto">Modifier<span class="visually-hidden"> : {{ $x->reason }}</span></a>
                                    @endunless
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($day['entries']->isEmpty() && $day['expenses']->isEmpty())
                    <p class="small text-muted mb-2">Rien de saisi.</p>
                @endif

                @unless ($readOnly)
                    <div class="d-flex flex-wrap gap-2">
                        <details>
                            <summary class="btn btn-sm btn-outline-primary"><i class="fas fa-clock me-1" aria-hidden="true"></i>Ajouter des heures</summary>
                            <form method="POST" action="{{ route('coach.hours.entries.store') }}" class="hr-form mt-2">
                                @csrf
                                @include('coach.hours._entry-fields', ['e' => null, 'date' => $d, 'p' => 'ne' . $key])
                                <button class="btn btn-sm btn-primary mt-2">Ajouter</button>
                            </form>
                        </details>
                        <details>
                            <summary class="btn btn-sm btn-outline-purple"><i class="fas fa-box-archive me-1" aria-hidden="true"></i>Ajouter un forfait</summary>
                            <form method="POST" action="{{ route('coach.hours.packages.store') }}" class="hr-form mt-2">
                                @csrf
                                @include('coach.hours._package-fields', ['e' => null, 'date' => $d, 'p' => 'np' . $key])
                                <button class="btn btn-sm btn-primary mt-2">Ajouter</button>
                            </form>
                        </details>
                        <a href="{{ route('coach.hours.expenses.index', ['date' => $d->toDateString(), 'annee' => $d->year]) }}#ajouter" class="btn btn-sm btn-outline-primary"><i class="fas fa-car-side me-1" aria-hidden="true"></i>Ajouter un déplacement / des frais</a>
                    </div>
                @endunless
            </div>
        </section>
    @endforeach

    {{-- Récapitulatif semaine par semaine --}}
    <section class="card border-0 shadow-sm mt-4" aria-labelledby="titre-semaines">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <h2 id="titre-semaines" class="h5 fw-bold mb-0">Semaine par semaine · {{ $year }}</h2>
                <form method="GET" action="{{ $readOnly ? route('committee.hr.show', $coach) : route('coach.hours.index') }}#titre-semaines" class="d-flex gap-2 align-items-center">
                    <input type="hidden" name="semaine" value="{{ $sem }}">
                    <label for="annee" class="small fw-semibold mb-0">Année</label>
                    <select id="annee" name="annee" class="form-select form-select-sm" style="min-width: 6rem;" onchange="this.form.submit()">
                        @foreach ($years as $y)<option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>@endforeach
                    </select>
                    <noscript><button class="btn btn-sm btn-outline-secondary">Afficher</button></noscript>
                </form>
            </div>
            @if ($weeks->isEmpty())
                <p class="text-muted small mb-0">Aucune saisie en {{ $year }}.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 hr-weeks">
                        <thead>
                            <tr>
                                <th scope="col">Semaine</th>
                                <th scope="col">Dates</th>
                                <th scope="col" class="text-end">Heures</th>
                                @foreach (\App\Services\CoachHrReport::COUNTED as $l)<th scope="col" class="text-end">{{ $l }}</th>@endforeach
                                <th scope="col" class="text-end">Km</th>
                                <th scope="col" class="text-end">Frais</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($weeks as $w)
                                <tr class="{{ $w['monday']->equalTo($monday) ? 'table-primary' : '' }}">
                                    <th scope="row"><a href="{{ $weekRoute($w['monday']->toDateString()) }}">S{{ str_pad($w['number'], 2, '0', STR_PAD_LEFT) }}</a></th>
                                    <td class="text-nowrap small">{{ $w['monday']->format('d/m') }} – {{ $w['sunday']->format('d/m') }}</td>
                                    <td class="text-end fw-semibold">{{ H::duration($w['minutes']) }}</td>
                                    @foreach (\App\Services\CoachHrReport::COUNTED as $k => $l)<td class="text-end">{{ $w['counts'][$k] ?: '–' }}</td>@endforeach
                                    <td class="text-end">{{ $w['km'] ? rtrim(rtrim(number_format($w['km'], 1, ',', ' '), '0'), ',') : '–' }}</td>
                                    <td class="text-end">{{ $w['expensesCents'] ? H::euros($w['expensesCents']) : '–' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <th scope="row" colspan="2">Total {{ $year }}</th>
                                <td class="text-end">{{ H::duration($weeks->sum('minutes')) }}</td>
                                @foreach (\App\Services\CoachHrReport::COUNTED as $k => $l)<td class="text-end">{{ $weeks->sum(fn ($w) => $w['counts'][$k]) }}</td>@endforeach
                                <td class="text-end">{{ rtrim(rtrim(number_format($weeks->sum('km'), 1, ',', ' '), '0'), ',') }}</td>
                                <td class="text-end">{{ H::euros($weeks->sum('expensesCents')) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <p class="small text-muted mt-3">
        Taux du club : {{ H::euros($rates['km']) }} par km · repas {{ H::euros($rates['meal']) }}
        @if ($rates['special']) · forfait horaire spécial (compétition, jour férié) {{ H::euros($rates['special']) }}/h @endif.
        Chaque ligne garde le taux en vigueur le jour de sa saisie.
    </p>
</div>
@endsection

@push('styles')
<style>
    .hr-kpi { --k: #2f80b8; background: #fff; border-radius: 12px; padding: .9rem 1rem; box-shadow: 0 1px 3px rgb(0 0 0 / 8%); border-left: 5px solid var(--k); height: 100%; }
    .hr-kpi--1 { --k: #157a5a; } .hr-kpi--2 { --k: #b84d0e; } .hr-kpi--3 { --k: #7d3c98; }
    .hr-kpi-label { color: var(--k); }
    .hr-kpi-value { font-size: 1.7rem; font-weight: 800; }
    .hr-kpi-counts { display: grid; grid-template-columns: 1fr; gap: .1rem; margin: .35rem 0 .4rem; font-size: .85rem; }
    .hr-kpi-counts div { display: flex; justify-content: space-between; gap: .25rem; border-bottom: 1px dashed #e5e7eb; }
    .hr-kpi-counts dt { font-weight: 500; color: #5a6270; }
    .hr-kpi-counts dd { margin: 0; font-weight: 700; white-space: nowrap; }
    .hr-kpi-counts dd span { font-weight: 400; color: #6b7280; font-size: .78rem; }
    .hr-weeks th a { font-weight: 700; text-decoration: none; }
    .hr-day--today { outline: 2px solid #2f80b8; }
    .hr-line { padding: .4rem 0; border-top: 1px solid #eef1f3; }
    .hr-line--expense { background: #f7fbff; }
    .hr-form { background: #f8f9fa; border: 1px solid #e3e8ec; border-radius: 8px; padding: .75rem; max-width: 46rem; }
    .hr-badge-package { background: #6f42c1; color: #fff; }
    .btn.btn-outline-purple { color: #6f42c1 !important; border-color: #6f42c1 !important; background: #fff !important; }
    .btn.btn-outline-purple:hover, details[open] > .btn.btn-outline-purple { color: #fff !important; background: #6f42c1 !important; }
    details > summary { list-style: none; }
    details > summary::-webkit-details-marker { display: none; }
    .hr-leave-badge { background: #e7f4f6; color: #0f6170; border: 1px solid #b9e0e6; }
</style>
@endpush

@push('scripts')
<script>
// Forfaits : la liste ne montre que les forfaits du type choisi ; « Autre » affiche le libellé et les heures libres.
document.querySelectorAll('.hr-package').forEach(function (box) {
    var type = box.querySelector('.hr-package-activity');
    var choice = box.querySelector('.hr-package-choice');
    var free = box.querySelectorAll('.hr-package-free');
    function refresh(resetChoice) {
        Array.prototype.forEach.call(choice.options, function (o) {
            if (!o.dataset.activity) { return; }
            var ok = o.dataset.activity === type.value;
            o.hidden = !ok; o.disabled = !ok;
        });
        if (resetChoice && choice.selectedOptions[0] && choice.selectedOptions[0].disabled) { choice.value = ''; }
        var isFree = choice.value === 'autre';
        free.forEach(function (el) {
            el.classList.toggle('d-none', !isFree);
            el.querySelectorAll('input').forEach(function (i) { i.required = isFree; });
        });
    }
    type.addEventListener('change', function () { refresh(true); });
    choice.addEventListener('change', function () { refresh(false); });
    refresh(false);
});
</script>
@endpush
