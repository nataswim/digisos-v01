{{-- Champs d'une tâche. Variables : $t (tâche ou null), $project (phases chargées), $members, $categories, $p (préfixe), $full (statut, fait le/par) --}}
@php use App\Models\CommitteeProjectTask as T; $t ??= null; $full ??= false; @endphp
<div class="row g-2">
    <div class="col-md-4">
        <label for="{{ $p }}-phase" class="form-label small fw-semibold mb-1">Phase</label>
        <select id="{{ $p }}-phase" name="committee_project_phase_id" class="form-select form-select-sm">
            <option value="">— sans phase —</option>
            @foreach ($project->phases as $ph)<option value="{{ $ph->id }}" @selected((int) old('committee_project_phase_id', $t?->committee_project_phase_id ?? ($phaseId ?? null)) === $ph->id)>{{ $ph->title }}</option>@endforeach
        </select>
    </div>
    <div class="col-4 col-md-1">
        <label for="{{ $p }}-num" class="form-label small fw-semibold mb-1">N°</label>
        <input type="number" id="{{ $p }}-num" name="number" min="0" max="9999" class="form-control form-control-sm" value="{{ old('number', $t?->number) }}" placeholder="auto">
    </div>
    <div class="col-8 col-md-4">
        <label for="{{ $p }}-cat" class="form-label small fw-semibold mb-1">Catégorie</label>
        <input type="text" id="{{ $p }}-cat" name="category" maxlength="80" list="pj-categories" class="form-control form-control-sm" value="{{ old('category', $t?->category) }}">
    </div>
    <div class="col-md-3">
        <label for="{{ $p }}-prio" class="form-label small fw-semibold mb-1">Priorité</label>
        <select id="{{ $p }}-prio" name="priority" class="form-select form-select-sm">
            @foreach (T::PRIORITIES as $k => $label)<option value="{{ $k }}" @selected(old('priority', $t?->priority ?? 'moyenne') === $k)>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div class="col-12">
        <label for="{{ $p }}-desc" class="form-label small fw-semibold mb-1">Description</label>
        <textarea id="{{ $p }}-desc" name="description" rows="2" required class="form-control form-control-sm">{{ old('description', $t?->description) }}</textarea>
    </div>
    <div class="col-md-4">
        <label for="{{ $p }}-resp" class="form-label small fw-semibold mb-1">Responsable (membre du comité)</label>
        <select id="{{ $p }}-resp" name="responsible_user_id" class="form-select form-select-sm">
            <option value="">—</option>
            @foreach ($members as $m)<option value="{{ $m->id }}" @selected((int) old('responsible_user_id', $t?->responsible_user_id) === $m->id)>{{ $m->display_name }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label for="{{ $p }}-rname" class="form-label small fw-semibold mb-1">ou nom libre</label>
        <input type="text" id="{{ $p }}-rname" name="responsible_name" maxlength="120" class="form-control form-control-sm" value="{{ old('responsible_name', $t?->responsible_name) }}">
    </div>
    <div class="col-4 col-md-2">
        <label for="{{ $p }}-nb" class="form-label small fw-semibold mb-1">Nb pers.</label>
        <input type="number" id="{{ $p }}-nb" name="people_needed" min="0" max="999" class="form-control form-control-sm" value="{{ old('people_needed', $t?->people_needed) }}">
    </div>
    <div class="col-8 col-md-3">
        <label for="{{ $p }}-due" class="form-label small fw-semibold mb-1">Date limite</label>
        <input type="date" id="{{ $p }}-due" name="due_on" class="form-control form-control-sm" value="{{ old('due_on', $t?->due_on?->toDateString()) }}">
    </div>
    <div class="col-12">
        <label for="{{ $p }}-help" class="form-label small fw-semibold mb-1">Accompagnant(s) / bénévoles</label>
        <input type="text" id="{{ $p }}-help" name="helpers" maxlength="255" class="form-control form-control-sm" value="{{ old('helpers', $t?->helpers) }}">
    </div>
    @if ($full)
        <div class="col-md-4">
            <label for="{{ $p }}-st" class="form-label small fw-semibold mb-1">Statut</label>
            <select id="{{ $p }}-st" name="status" class="form-select form-select-sm">
                @foreach (T::STATUSES as $k => $label)<option value="{{ $k }}" @selected(old('status', $t?->status) === $k)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label for="{{ $p }}-don" class="form-label small fw-semibold mb-1">Fait le</label>
            <input type="date" id="{{ $p }}-don" name="done_on" class="form-control form-control-sm" value="{{ old('done_on', $t?->done_on?->toDateString()) }}">
        </div>
        <div class="col-md-4">
            <label for="{{ $p }}-dby" class="form-label small fw-semibold mb-1">Fait par</label>
            <input type="text" id="{{ $p }}-dby" name="done_by" maxlength="120" class="form-control form-control-sm" value="{{ old('done_by', $t?->done_by) }}">
        </div>
    @endif
    <div class="col-md-6">
        <label for="{{ $p }}-com" class="form-label small fw-semibold mb-1">Commentaire</label>
        <textarea id="{{ $p }}-com" name="comment" rows="2" class="form-control form-control-sm">{{ old('comment', $t?->comment) }}</textarea>
    </div>
    <div class="col-md-6">
        <label for="{{ $p }}-notes" class="form-label small fw-semibold mb-1">Notes complémentaires</label>
        <textarea id="{{ $p }}-notes" name="notes" rows="2" class="form-control form-control-sm">{{ old('notes', $t?->notes) }}</textarea>
    </div>
</div>
