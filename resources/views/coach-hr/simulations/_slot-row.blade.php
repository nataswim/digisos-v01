{{-- Ligne du planning hebdo. Variables : $i (index ou __I__), $s (créneau), $activities, $period --}}
@php $jours = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche']; @endphp
<div class="row g-2 align-items-end sim-row mb-2">
    <input type="hidden" name="slots[{{ $i }}][period]" value="{{ $period }}">
    <div class="col-6 col-md-2">
        <label class="form-label small mb-0" for="slot-{{ $i }}-day">Jour</label>
        <select id="slot-{{ $i }}-day" name="slots[{{ $i }}][day]" class="form-select form-select-sm" data-f="day">
            @foreach ($jours as $n => $j)<option value="{{ $n }}" @selected((int) ($s['day'] ?? 1) === $n)>{{ $j }}</option>@endforeach
        </select>
    </div>
    <div class="col-3 col-md-2">
        <label class="form-label small mb-0" for="slot-{{ $i }}-start">Début</label>
        <input type="time" id="slot-{{ $i }}-start" name="slots[{{ $i }}][start]" class="form-control form-control-sm" value="{{ $s['start'] ?? '' }}" data-f="start">
    </div>
    <div class="col-3 col-md-2">
        <label class="form-label small mb-0" for="slot-{{ $i }}-end">Fin</label>
        <input type="time" id="slot-{{ $i }}-end" name="slots[{{ $i }}][end]" class="form-control form-control-sm" value="{{ $s['end'] ?? '' }}" data-f="end">
    </div>
    <div class="col-6 col-md-2">
        <label class="form-label small mb-0" for="slot-{{ $i }}-act">Activité</label>
        <select id="slot-{{ $i }}-act" name="slots[{{ $i }}][activity]" class="form-select form-select-sm" data-f="activity">
            @foreach ($activities as $k => $l)<option value="{{ $k }}" @selected(($s['activity'] ?? 'entrainement') === $k)>{{ $l }}</option>@endforeach
        </select>
    </div>
    <div class="col-5 col-md-3">
        <label class="form-label small mb-0" for="slot-{{ $i }}-com">Précision</label>
        <input type="text" id="slot-{{ $i }}-com" name="slots[{{ $i }}][comment]" maxlength="80" class="form-control form-control-sm" value="{{ $s['comment'] ?? '' }}" placeholder="ex. groupe Avenirs" data-f="comment">
    </div>
    <div class="col-1 text-end">
        <button type="button" class="btn btn-sm btn-outline-danger" data-remove aria-label="Retirer ce créneau"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
</div>
