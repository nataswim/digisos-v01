{{-- Champs d'une ligne d'heures. Variables : $e (ligne ou null), $date, $p (préfixe d'id) --}}
@php use App\Support\CoachHr as H; @endphp
<input type="hidden" name="date" value="{{ $e?->date?->toDateString() ?? $date->toDateString() }}">
<div class="row g-2">
    <div class="col-6 col-md-2">
        <label for="{{ $p }}-s" class="form-label small fw-semibold mb-1">Début</label>
        <input type="time" id="{{ $p }}-s" name="starts_at" required class="form-control form-control-sm" value="{{ $e?->starts_at }}">
    </div>
    <div class="col-6 col-md-2">
        <label for="{{ $p }}-f" class="form-label small fw-semibold mb-1">Fin</label>
        <input type="time" id="{{ $p }}-f" name="ends_at" required class="form-control form-control-sm" value="{{ $e?->ends_at }}">
    </div>
    <div class="col-6 col-md-3">
        <label for="{{ $p }}-m" class="form-label small fw-semibold mb-1">Moment</label>
        <select id="{{ $p }}-m" name="day_part" class="form-select form-select-sm">
            <option value="">Auto (selon l'heure)</option>
            @foreach (H::DAY_PARTS as $k => $label)<option value="{{ $k }}" @selected($e?->day_part === $k)>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div class="col-6 col-md-3">
        <label for="{{ $p }}-a" class="form-label small fw-semibold mb-1">Activité</label>
        <select id="{{ $p }}-a" name="activity" class="form-select form-select-sm">
            @foreach (H::ACTIVITIES as $k => $label)<option value="{{ $k }}" @selected(($e?->activity ?? 'entrainement') === $k)>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div class="col-12">
        <label for="{{ $p }}-c" class="form-label small fw-semibold mb-1">Commentaire (facultatif)</label>
        <input type="text" id="{{ $p }}-c" name="comment" maxlength="500" class="form-control form-control-sm" value="{{ $e?->comment }}">
    </div>
</div>
