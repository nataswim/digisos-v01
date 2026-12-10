@extends('layouts.admin')

@section('title', $sim->exists ? 'Modifier la simulation' : 'Nouvelle simulation')

@section('content')
@php
    $slots = collect(old('slots', $sim->slots ?? []));
    $events = old('events', $sim->events ?? []);
    $vacations = old('vacations', $sim->vacations ?? []);
    $i = 0;
@endphp
<div class="container-fluid sim-form">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="fas fa-calculator text-primary me-2" aria-hidden="true"></i>{{ $sim->exists ? 'Modifier la simulation' : 'Nouvelle simulation' }}</h1>
            <p class="text-muted small mb-0">Après l'enregistrement, le résultat semaine par semaine s'affiche : vous pourrez y retirer ou corriger des semaines.</p>
        </div>
        <a href="{{ $sim->exists ? route('admin.coach-hr.simulations.show', $sim) : route('admin.coach-hr.simulations.index') }}" class="btn btn-outline-secondary">Annuler</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    <form method="POST" action="{{ $sim->exists ? route('admin.coach-hr.simulations.update', $sim) : route('admin.coach-hr.simulations.store') }}" id="sim-form">
        @csrf
        @if ($sim->exists) @method('PUT') @endif

        {{-- 1. Coach et dates --}}
        <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3"><span class="sim-step">1</span>Coach et dates</h2>
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="user_id" class="form-label fw-semibold">Coach</label>
                    <select id="user_id" name="user_id" class="form-select" required>
                        <option value="">Choisir…</option>
                        @foreach ($coaches as $c)<option value="{{ $c->id }}" @selected((int) old('user_id', $sim->user_id) === $c->id)>{{ $c->display_name }}</option>@endforeach
                    </select>
                    @if ($coaches->isEmpty())<div class="form-text text-danger">Aucun coach suivi : ajoutez-en dans RH coachs.</div>@endif
                </div>
                <div class="col-md-4">
                    <label for="title" class="form-label fw-semibold">Nom de la simulation</label>
                    <input type="text" id="title" name="title" maxlength="120" required class="form-control" value="{{ old('title', $sim->title) }}" placeholder="ex. Saison 2027-2028 – version A">
                </div>
                <div class="col-6 col-md-2">
                    <label for="starts_on" class="form-label fw-semibold">Du</label>
                    <input type="date" id="starts_on" name="starts_on" required class="form-control" value="{{ old('starts_on', $sim->starts_on?->format('Y-m-d')) }}">
                </div>
                <div class="col-6 col-md-2">
                    <label for="ends_on" class="form-label fw-semibold">Au</label>
                    <input type="date" id="ends_on" name="ends_on" required class="form-control" value="{{ old('ends_on', $sim->ends_on?->format('Y-m-d')) }}">
                </div>
                <div class="col-12">
                    <label for="notes" class="form-label">Notes <span class="text-muted">(facultatif, visibles par le comité)</span></label>
                    <textarea id="notes" name="notes" rows="2" maxlength="3000" class="form-control">{{ old('notes', $sim->notes) }}</textarea>
                </div>
            </div>
        </div></div>

        {{-- 2. Vacances scolaires --}}
        <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4">
            <h2 class="h5 fw-bold mb-1"><span class="sim-step">2</span>Vacances scolaires de la période</h2>
            <p class="small text-muted">Pré-remplies avec les vacances connues du site. Pour une autre saison, corrigez ou ajoutez les dates (premier et dernier jour sans cours). Les autres jours sont en période scolaire. Jours fériés : pas d'entraînement, automatiquement.</p>
            <div id="vac-rows">
                @foreach ($vacations as $v)
                    @php $k = $i++; @endphp
                    <div class="row g-2 align-items-end sim-row mb-2">
                        <div class="col-md-3"><label class="form-label small mb-0" for="vac-{{ $k }}-n">Nom</label>
                            <input type="text" id="vac-{{ $k }}-n" name="vacations[{{ $k }}][name]" maxlength="40" class="form-control form-control-sm" value="{{ $v['name'] ?? '' }}"></div>
                        <div class="col-5 col-md-3"><label class="form-label small mb-0" for="vac-{{ $k }}-f">Du</label>
                            <input type="date" id="vac-{{ $k }}-f" name="vacations[{{ $k }}][from]" class="form-control form-control-sm" value="{{ $v['from'] ?? '' }}"></div>
                        <div class="col-5 col-md-3"><label class="form-label small mb-0" for="vac-{{ $k }}-t">Au</label>
                            <input type="date" id="vac-{{ $k }}-t" name="vacations[{{ $k }}][to]" class="form-control form-control-sm" value="{{ $v['to'] ?? '' }}"></div>
                        <div class="col-2 col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-remove aria-label="Retirer ces vacances"><i class="fas fa-times" aria-hidden="true"></i></button></div>
                    </div>
                @endforeach
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" data-add="vac"><i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter des vacances</button>
            <template id="tpl-vac">
                <div class="row g-2 align-items-end sim-row mb-2">
                    <div class="col-md-3"><label class="form-label small mb-0">Nom</label><input type="text" name="vacations[__I__][name]" maxlength="40" class="form-control form-control-sm"></div>
                    <div class="col-5 col-md-3"><label class="form-label small mb-0">Du</label><input type="date" name="vacations[__I__][from]" class="form-control form-control-sm"></div>
                    <div class="col-5 col-md-3"><label class="form-label small mb-0">Au</label><input type="date" name="vacations[__I__][to]" class="form-control form-control-sm"></div>
                    <div class="col-2 col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-remove aria-label="Retirer"><i class="fas fa-times" aria-hidden="true"></i></button></div>
                </div>
            </template>
        </div></div>

        {{-- 3. Planning hebdo standard : scolaire puis vacances --}}
        <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <h2 class="h5 fw-bold mb-0"><span class="sim-step">3</span>Planning hebdomadaire standard</h2>
                <button type="button" class="btn btn-sm btn-outline-dark" id="use-template"><i class="fas fa-file-import me-1" aria-hidden="true"></i>Reprendre la semaine type du coach</button>
            </div>
            <p class="small text-muted" id="template-msg" role="status"></p>
            @foreach (\App\Support\CoachHr::PERIODS as $period => $label)
                <h3 class="h6 fw-bold mt-4 sim-period sim-period--{{ $period }}">{{ $label }}</h3>
                <div id="slots-{{ $period }}">
                    @foreach ($slots->where('period', $period) as $s)
                        @include('coach-hr.simulations._slot-row', ['i' => $i++, 's' => $s, 'period' => $period])
                    @endforeach
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary" data-add="slot-{{ $period }}"><i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter un créneau ({{ mb_strtolower($label) }})</button>
                <template id="tpl-slot-{{ $period }}">@include('coach-hr.simulations._slot-row', ['i' => '__I__', 's' => [], 'period' => $period])</template>
            @endforeach
        </div></div>

        {{-- 4. Dates précises --}}
        <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4">
            <h2 class="h5 fw-bold mb-1"><span class="sim-step">4</span>Compétitions et autres dates précises</h2>
            <p class="small text-muted">Horaires (début et fin) ou durée. Elles s'ajoutent au planning, même un jour férié.</p>
            <div class="sim-import d-flex flex-wrap gap-2 align-items-end mb-3">
                <div><label for="imp-start" class="form-label small mb-0">Horaires par défaut</label>
                    <div class="d-flex gap-1"><input type="time" id="imp-start" value="08:00" class="form-control form-control-sm"><input type="time" id="imp-end" value="18:00" class="form-control form-control-sm" aria-label="Fin par défaut"></div></div>
                <button type="button" class="btn btn-sm btn-outline-dark" id="import-comps"><i class="fas fa-trophy me-1" aria-hidden="true"></i>Importer les compétitions du calendrier sur la période</button>
                <span class="small text-muted" id="import-msg" role="status"></span>
            </div>
            <div id="events">
                @foreach ($events as $e)
                    @include('coach-hr.simulations._event-row', ['i' => $i++, 'e' => $e])
                @endforeach
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" data-add="event"><i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter une date</button>
            <template id="tpl-event">@include('coach-hr.simulations._event-row', ['i' => '__I__', 'e' => []])</template>
        </div></div>

        <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-calculator me-2" aria-hidden="true"></i>Enregistrer et calculer</button>
    </form>
</div>
@endsection

@push('styles')
<style>
    .sim-step { display: inline-flex; align-items: center; justify-content: center; width: 1.8rem; height: 1.8rem; border-radius: 50%; background: #0d47a1; color: #fff; font-size: .9rem; margin-right: .5rem; }
    .sim-period { padding: .35rem .7rem; border-radius: 8px; display: table; }
    .sim-period--scolaire { background: #e3f0fb; color: #0d47a1; }
    .sim-period--vacances { background: #fff1d6; color: #8a5a00; }
    .sim-row { border-bottom: 1px dashed #e3e8ec; padding-bottom: .4rem; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var n = {{ $i + 1 }};
    var templates = @json($templates);
    var competitions = @json($competitions);
    var form = document.getElementById('sim-form');

    function addRow(kind, values) {
        var tpl = document.getElementById('tpl-' + kind);
        var target = { vac: 'vac-rows', 'slot-scolaire': 'slots-scolaire', 'slot-vacances': 'slots-vacances', event: 'events' }[kind];
        var html = tpl.innerHTML.replace(/__I__/g, String(n++));
        var wrap = document.createElement('div');
        wrap.innerHTML = html.trim();
        var row = wrap.firstElementChild;
        Object.keys(values || {}).forEach(function (k) {
            var el = row.querySelector('[data-f="' + k + '"]');
            if (el) el.value = values[k];
        });
        document.getElementById(target).appendChild(row);
        return row;
    }

    form.addEventListener('click', function (e) {
        var add = e.target.closest('[data-add]');
        if (add) { addRow(add.dataset.add); return; }
        var rm = e.target.closest('[data-remove]');
        if (rm) { rm.closest('.sim-row').remove(); }
    });

    // Semaine type saisie par le coach dans « Mes heures »
    document.getElementById('use-template').addEventListener('click', function () {
        var coach = document.getElementById('user_id').value;
        var msg = document.getElementById('template-msg');
        var rows = templates[coach] || [];
        if (!coach) { msg.textContent = 'Choisissez d\'abord le coach.'; return; }
        if (!rows.length) { msg.textContent = 'Ce coach n\'a pas encore de semaine type dans « Mes heures ».'; return; }
        if (document.querySelectorAll('#slots-scolaire .sim-row, #slots-vacances .sim-row').length
            && !confirm('Remplacer le planning déjà saisi par la semaine type du coach ?')) return;
        document.querySelectorAll('#slots-scolaire .sim-row, #slots-vacances .sim-row').forEach(function (r) { r.remove(); });
        rows.forEach(function (t) { addRow('slot-' + t.period, { day: t.day, start: t.start, end: t.end, activity: t.activity, comment: t.comment }); });
        msg.textContent = rows.length + ' créneau(x) repris de la semaine type.';
    });

    // Compétitions du calendrier comprises dans les dates de la simulation (un jour = une ligne)
    document.getElementById('import-comps').addEventListener('click', function () {
        var from = document.getElementById('starts_on').value, to = document.getElementById('ends_on').value;
        var msg = document.getElementById('import-msg');
        if (!from || !to) { msg.textContent = 'Indiquez d\'abord les dates de la simulation.'; return; }
        var existing = {};
        document.querySelectorAll('#events .sim-row').forEach(function (r) {
            existing[r.querySelector('[data-f="date"]').value + '|' + r.querySelector('[data-f="label"]').value] = true;
        });
        var added = 0;
        competitions.forEach(function (c) {
            for (var d = new Date(c.from + 'T12:00:00'); d <= new Date(c.to + 'T12:00:00'); d.setDate(d.getDate() + 1)) {
                var day = d.toISOString().slice(0, 10);
                if (day < from || day > to || existing[day + '|' + c.title]) continue;
                addRow('event', { date: day, label: c.title, start: document.getElementById('imp-start').value, end: document.getElementById('imp-end').value, activity: 'competition' });
                existing[day + '|' + c.title] = true;
                added++;
            }
        });
        msg.textContent = added ? added + ' journée(s) de compétition ajoutée(s) : vérifiez les horaires.' : 'Aucune nouvelle compétition sur la période.';
    });
})();
</script>
@endpush
