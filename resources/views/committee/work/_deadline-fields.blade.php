@php $dl ??= null; $p = $prefix ?? 'dl'; @endphp
<div class="row g-2">
    <div class="col-md-5">
        <label for="{{ $p }}-title" class="form-label small fw-semibold mb-1">Échéance</label>
        <input type="text" id="{{ $p }}-title" name="title" maxlength="200" required class="form-control form-control-sm" value="{{ old('title', $dl?->title) }}" placeholder="Ex. : dossier de subvention de la mairie">
    </div>
    <div class="col-md-2">
        <label for="{{ $p }}-due" class="form-label small fw-semibold mb-1">Date limite</label>
        <input type="date" id="{{ $p }}-due" name="due_on" required class="form-control form-control-sm" value="{{ old('due_on', $dl?->due_on?->toDateString()) }}">
    </div>
    <div class="col-md-3">
        <label for="{{ $p }}-resp" class="form-label small fw-semibold mb-1">Responsable</label>
        <select id="{{ $p }}-resp" name="responsible_id" class="form-select form-select-sm">
            <option value="">—</option>
            @foreach ($members as $m)<option value="{{ $m->id }}" @selected((int) old('responsible_id', $dl?->responsible_id) === $m->id)>{{ $m->display_name }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label for="{{ $p }}-remind" class="form-label small fw-semibold mb-1">Rappel (jours avant)</label>
        <input type="number" id="{{ $p }}-remind" name="remind_days" min="0" max="365" required class="form-control form-control-sm" value="{{ old('remind_days', $dl?->remind_days ?? 15) }}">
    </div>
    <div class="col-12">
        <label for="{{ $p }}-details" class="form-label small fw-semibold mb-1">Précisions (facultatif)</label>
        <textarea id="{{ $p }}-details" name="details" rows="2" class="form-control form-control-sm">{{ old('details', $dl?->details) }}</textarea>
    </div>
</div>
