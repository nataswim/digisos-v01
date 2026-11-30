{{-- Champs d'une action. Variables : $t (action ou null), $members, $prefix --}}
@php $t ??= null; $p = $prefix ?? 'task'; @endphp
<div class="row g-2">
    <div class="col-md-6">
        <label for="{{ $p }}-title" class="form-label small fw-semibold mb-1">Action</label>
        <input type="text" id="{{ $p }}-title" name="title" maxlength="200" required class="form-control form-control-sm" value="{{ old('title', $t?->title) }}" placeholder="Ex. : demander le devis du minibus">
    </div>
    <div class="col-md-3">
        <label for="{{ $p }}-assignee" class="form-label small fw-semibold mb-1">Qui</label>
        <select id="{{ $p }}-assignee" name="assignee_id" class="form-select form-select-sm">
            <option value="">— à attribuer —</option>
            @foreach ($members as $m)
                <option value="{{ $m->id }}" @selected((int) old('assignee_id', $t?->assignee_id) === $m->id)>{{ $m->display_name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label for="{{ $p }}-due" class="form-label small fw-semibold mb-1">Pour le</label>
        <input type="date" id="{{ $p }}-due" name="due_on" class="form-control form-control-sm" value="{{ old('due_on', $t?->due_on?->toDateString()) }}">
    </div>
    <div class="col-12">
        <label for="{{ $p }}-details" class="form-label small fw-semibold mb-1">Précisions (facultatif)</label>
        <textarea id="{{ $p }}-details" name="details" rows="2" class="form-control form-control-sm">{{ old('details', $t?->details) }}</textarea>
    </div>
</div>
