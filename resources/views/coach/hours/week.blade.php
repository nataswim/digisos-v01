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

    {{-- Totaux --}}
    <div class="row g-3 mb-4">
        @foreach ([['Cette semaine', $totals], ['Ce mois', $month], ['Saison', $season]] as [$label, $t])
            <div class="col-md-4">
                <div class="hr-kpi">
                    <div class="small fw-semibold text-muted">{{ $label }}</div>
                    <div class="hr-kpi-value">{{ H::duration($t['minutes']) }}</div>
                    <div class="small text-muted">
                        @if ($t['specialMinutes']) dont {{ H::duration($t['specialMinutes']) }} compétition / férié · @endif
                        @if ($t['packageMinutes']) dont {{ H::duration($t['packageMinutes']) }} en forfaits · @endif
                        {{ rtrim(rtrim(number_format($t['km'], 1, ',', ' '), '0'), ',') }} km · frais {{ H::euros($t['expensesCents']) }}
                    </div>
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
            <a href="{{ route('coach.hours.template') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-calendar-week me-1" aria-hidden="true"></i>Ma semaine type</a>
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
                                    @if ($x->km)<span class="small">{{ rtrim(rtrim(number_format($x->km, 1, ',', ' '), '0'), ',') }} km = {{ H::euros($x->kmCents()) }}</span>@endif
                                    @if ($x->meals)<span class="small">{{ $x->meals }} repas = {{ H::euros($x->mealCents()) }}</span>@endif
                                    @if ($x->nights || $x->lodging_cents)<span class="small">{{ $x->nights }} nuit(s) = {{ H::euros($x->lodging_cents) }}</span>@endif
                                    <span class="fw-bold">{{ H::euros($x->totalCents()) }}</span>
                                    @if ($x->comment)<span class="small text-muted">· {{ $x->comment }}</span>@endif
                                    @unless ($readOnly)
                                        <details class="ms-auto">
                                            <summary class="btn btn-sm btn-link py-0">Modifier<span class="visually-hidden"> : {{ $x->reason }}</span></summary>
                                            <form method="POST" action="{{ route('coach.hours.expenses.update', $x) }}" class="hr-form mt-2">
                                                @csrf @method('PUT')
                                                @include('coach.hours._expense-fields', ['x' => $x, 'date' => $d, 'p' => 'x' . $x->id])
                                                <div class="d-flex gap-2 mt-2">
                                                    <button class="btn btn-sm btn-primary">Enregistrer</button>
                                                    <button form="del-x{{ $x->id }}" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                                </div>
                                            </form>
                                            <form id="del-x{{ $x->id }}" method="POST" action="{{ route('coach.hours.expenses.destroy', $x) }}" onsubmit="return confirm('Supprimer ces frais ?');">@csrf @method('DELETE')</form>
                                        </details>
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
                        <details>
                            <summary class="btn btn-sm btn-outline-primary"><i class="fas fa-car-side me-1" aria-hidden="true"></i>Ajouter un déplacement / des frais</summary>
                            <form method="POST" action="{{ route('coach.hours.expenses.store') }}" class="hr-form mt-2">
                                @csrf
                                @include('coach.hours._expense-fields', ['x' => null, 'date' => $d, 'p' => 'nx' . $key])
                                <button class="btn btn-sm btn-primary mt-2">Ajouter</button>
                            </form>
                        </details>
                    </div>
                @endunless
            </div>
        </section>
    @endforeach

    <p class="small text-muted mt-3">
        Taux du club : {{ H::euros($rates['km']) }} par km · repas {{ H::euros($rates['meal']) }}
        @if ($rates['special']) · forfait horaire spécial (compétition, jour férié) {{ H::euros($rates['special']) }}/h @endif.
        Chaque ligne garde le taux en vigueur le jour de sa saisie.
    </p>
</div>
@endsection

@push('styles')
<style>
    .hr-kpi { background: #fff; border-radius: 12px; padding: .9rem 1rem; box-shadow: 0 1px 3px rgb(0 0 0 / 8%); border-left: 5px solid #2f80b8; height: 100%; }
    .hr-kpi-value { font-size: 1.7rem; font-weight: 800; }
    .hr-day--today { outline: 2px solid #2f80b8; }
    .hr-line { padding: .4rem 0; border-top: 1px solid #eef1f3; }
    .hr-line--expense { background: #f7fbff; }
    .hr-form { background: #f8f9fa; border: 1px solid #e3e8ec; border-radius: 8px; padding: .75rem; max-width: 46rem; }
    .hr-badge-package { background: #6f42c1; color: #fff; }
    .btn.btn-outline-purple { color: #6f42c1 !important; border-color: #6f42c1 !important; background: #fff !important; }
    .btn.btn-outline-purple:hover, details[open] > .btn.btn-outline-purple { color: #fff !important; background: #6f42c1 !important; }
    details > summary { list-style: none; }
    details > summary::-webkit-details-marker { display: none; }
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
