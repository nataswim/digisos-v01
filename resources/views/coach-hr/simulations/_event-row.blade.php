{{-- Date précise (compétition…). Variables : $i, $e, $activities --}}
<div class="row g-2 align-items-end sim-row mb-2">
    <div class="col-6 col-md-2">
        <label class="form-label small mb-0" for="ev-{{ $i }}-date">Date</label>
        <input type="date" id="ev-{{ $i }}-date" name="events[{{ $i }}][date]" class="form-control form-control-sm" value="{{ $e['date'] ?? '' }}" data-f="date">
    </div>
    <div class="col-6 col-md-2">
        <label class="form-label small mb-0" for="ev-{{ $i }}-label">Libellé</label>
        <input type="text" id="ev-{{ $i }}-label" name="events[{{ $i }}][label]" maxlength="120" class="form-control form-control-sm" value="{{ $e['label'] ?? '' }}" placeholder="ex. Meeting de Niort" data-f="label">
    </div>
    <div class="col-4 col-md-2">
        <label class="form-label small mb-0" for="ev-{{ $i }}-start">Début</label>
        <input type="time" id="ev-{{ $i }}-start" name="events[{{ $i }}][start]" class="form-control form-control-sm" value="{{ $e['start'] ?? '' }}" data-f="start">
    </div>
    <div class="col-4 col-md-2">
        <label class="form-label small mb-0" for="ev-{{ $i }}-end">Fin</label>
        <input type="time" id="ev-{{ $i }}-end" name="events[{{ $i }}][end]" class="form-control form-control-sm" value="{{ $e['end'] ?? '' }}" data-f="end">
    </div>
    <div class="col-4 col-md-1">
        <label class="form-label small mb-0" for="ev-{{ $i }}-hours">ou durée</label>
        <input type="text" id="ev-{{ $i }}-hours" name="events[{{ $i }}][hours]" class="form-control form-control-sm" placeholder="ex. 8h"
               value="{{ empty($e['start']) && ! empty($e['minutes']) ? \App\Services\CoachHrSimulator::hoursInput($e['minutes']) : '' }}" data-f="hours">
    </div>
    <div class="col-10 col-md-2">
        <label class="form-label small mb-0" for="ev-{{ $i }}-act">Activité</label>
        <select id="ev-{{ $i }}-act" name="events[{{ $i }}][activity]" class="form-select form-select-sm" data-f="activity">
            @foreach ($activities as $k => $l)<option value="{{ $k }}" @selected(($e['activity'] ?? 'competition') === $k)>{{ $l }}</option>@endforeach
        </select>
    </div>
    <div class="col-2 col-md-1 text-end">
        <button type="button" class="btn btn-sm btn-outline-danger" data-remove aria-label="Retirer cette date"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
</div>
