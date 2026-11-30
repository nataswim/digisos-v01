{{-- Champs d'une décision. Variables : $d (décision ou null), $withDate (bool), $meetings (si withDate), $prefix (id unique) --}}
@php $d ??= null; $p = $prefix ?? 'dec'; @endphp
<div class="row g-2">
    <div class="col-md-8">
        <label for="{{ $p }}-title" class="form-label small fw-semibold mb-1">Décision</label>
        <input type="text" id="{{ $p }}-title" name="title" maxlength="200" required class="form-control form-control-sm" value="{{ old('title', $d?->title) }}" placeholder="Ex. : adoption du tarif de la saison">
    </div>
    <div class="col-md-4">
        <label for="{{ $p }}-result" class="form-label small fw-semibold mb-1">Résultat</label>
        <select id="{{ $p }}-result" name="result" class="form-select form-select-sm">
            @foreach (\App\Models\CommitteeDecision::RESULTS as $k => $label)
                <option value="{{ $k }}" @selected(old('result', $d?->result ?? 'adopted') === $k)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12">
        <label for="{{ $p }}-details" class="form-label small fw-semibold mb-1">Précisions (facultatif)</label>
        <textarea id="{{ $p }}-details" name="details" rows="2" class="form-control form-control-sm">{{ old('details', $d?->details) }}</textarea>
    </div>
    <div class="col-4 col-md-2">
        <label for="{{ $p }}-for" class="form-label small fw-semibold mb-1">Pour</label>
        <input type="number" min="0" max="999" id="{{ $p }}-for" name="votes_for" class="form-control form-control-sm" value="{{ old('votes_for', $d?->votes_for) }}">
    </div>
    <div class="col-4 col-md-2">
        <label for="{{ $p }}-against" class="form-label small fw-semibold mb-1">Contre</label>
        <input type="number" min="0" max="999" id="{{ $p }}-against" name="votes_against" class="form-control form-control-sm" value="{{ old('votes_against', $d?->votes_against) }}">
    </div>
    <div class="col-4 col-md-2">
        <label for="{{ $p }}-abstain" class="form-label small fw-semibold mb-1">Abstention</label>
        <input type="number" min="0" max="999" id="{{ $p }}-abstain" name="votes_abstain" class="form-control form-control-sm" value="{{ old('votes_abstain', $d?->votes_abstain) }}">
    </div>
    @if (! empty($withDate))
        <div class="col-md-3">
            <label for="{{ $p }}-date" class="form-label small fw-semibold mb-1">Date</label>
            <input type="date" id="{{ $p }}-date" name="decided_on" required class="form-control form-control-sm" value="{{ old('decided_on', $d?->decided_on?->toDateString() ?? today()->toDateString()) }}">
        </div>
        <div class="col-md-3">
            <label for="{{ $p }}-meeting" class="form-label small fw-semibold mb-1">Réunion (facultatif)</label>
            <select id="{{ $p }}-meeting" name="committee_meeting_id" class="form-select form-select-sm">
                <option value="">—</option>
                @foreach ($meetings as $m)
                    <option value="{{ $m->id }}" @selected((int) old('committee_meeting_id', $d?->committee_meeting_id) === $m->id)>{{ $m->starts_at->format('d/m/Y') }} · {{ $m->title }}</option>
                @endforeach
            </select>
        </div>
    @endif
</div>
