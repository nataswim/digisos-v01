{{-- Champs d'un forfait d'heures : type, forfait de la liste de l'admin ou « Autre » (libellé + heures libres). --}}
@php
    use App\Support\CoachHr as H;
    // Forfait retiré de la liste depuis la saisie : il devient « Autre » avec son libellé et ses heures
    $inList = $e && $e->coach_hr_package_id && $packages->contains('id', $e->coach_hr_package_id);
    $current = $inList ? (string) $e->coach_hr_package_id : ($e ? 'autre' : '');
    $activity = $e?->activity ?? H::PACKAGE_ACTIVITIES[0];
@endphp
<input type="hidden" name="date" value="{{ $date->toDateString() }}">
<div class="row g-2 hr-package" data-current="{{ $current }}">
    <div class="col-sm-4">
        <label for="{{ $p }}-activity" class="form-label small fw-semibold mb-1">Type</label>
        <select id="{{ $p }}-activity" name="activity" class="form-select form-select-sm hr-package-activity" required>
            @foreach (H::PACKAGE_ACTIVITIES as $a)
                <option value="{{ $a }}" @selected($activity === $a)>{{ H::ACTIVITIES[$a] }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-8">
        <label for="{{ $p }}-package" class="form-label small fw-semibold mb-1">Forfait</label>
        <select id="{{ $p }}-package" name="package" class="form-select form-select-sm hr-package-choice" required>
            <option value="">— choisir —</option>
            @foreach ($packages as $pk)
                <option value="{{ $pk->id }}" data-activity="{{ $pk->activity }}" @selected($current === (string) $pk->id)>{{ $pk->label }} — {{ $pk->hours() }} h</option>
            @endforeach
            <option value="autre" @selected($current === 'autre')>Autre (libre)…</option>
        </select>
    </div>
    <div class="col-sm-8 hr-package-free">
        <label for="{{ $p }}-label" class="form-label small fw-semibold mb-1">Libellé</label>
        <input id="{{ $p }}-label" name="label" maxlength="80" class="form-control form-control-sm" value="{{ $e && $current === 'autre' ? $e->package_label : '' }}" placeholder="Ex. : Journée complète – dimanche">
    </div>
    <div class="col-sm-4 hr-package-free">
        <label for="{{ $p }}-hours" class="form-label small fw-semibold mb-1">Nombre d'heures</label>
        <input type="number" id="{{ $p }}-hours" name="hours" step="0.25" min="0.25" max="24" class="form-control form-control-sm"
               value="{{ $e && $current === 'autre' ? rtrim(rtrim(number_format($e->minutes / 60, 2, '.', ''), '0'), '.') : '' }}">
    </div>
    <div class="col-12">
        <label for="{{ $p }}-comment" class="form-label small fw-semibold mb-1">Commentaire <span class="fw-normal text-muted">(facultatif)</span></label>
        <input id="{{ $p }}-comment" name="comment" maxlength="500" class="form-control form-control-sm" value="{{ $e?->comment }}" placeholder="Ex. : Meeting de Niort">
    </div>
</div>
