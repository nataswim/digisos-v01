{{-- Champs d'un déplacement / de frais. Variables : $x (ligne ou null), $date, $p --}}
<input type="hidden" name="date" value="{{ $x?->date?->toDateString() ?? $date->toDateString() }}">
<div class="row g-2">
    <div class="col-md-6">
        <label for="{{ $p }}-r" class="form-label small fw-semibold mb-1">Motif</label>
        <input type="text" id="{{ $p }}-r" name="reason" maxlength="200" required class="form-control form-control-sm" value="{{ $x?->reason }}" placeholder="Ex. : compétition à Niort">
    </div>
    <div class="col-md-6">
        <label for="{{ $p }}-t" class="form-label small fw-semibold mb-1">Trajet (facultatif)</label>
        <input type="text" id="{{ $p }}-t" name="route" maxlength="200" class="form-control form-control-sm" value="{{ $x?->route }}" placeholder="Ex. : Bressuire → Niort, aller-retour">
    </div>
    <div class="col-6 col-md-3">
        <label for="{{ $p }}-k" class="form-label small fw-semibold mb-1">Kilomètres</label>
        <input type="number" id="{{ $p }}-k" name="km" min="0" max="5000" step="0.1" class="form-control form-control-sm" value="{{ $x ? ($x->km ?: '') : '' }}">
    </div>
    <div class="col-6 col-md-3">
        <label for="{{ $p }}-me" class="form-label small fw-semibold mb-1">Repas</label>
        <input type="number" id="{{ $p }}-me" name="meals" min="0" max="50" class="form-control form-control-sm" value="{{ $x ? ($x->meals ?: '') : '' }}">
    </div>
    <div class="col-6 col-md-3">
        <label for="{{ $p }}-n" class="form-label small fw-semibold mb-1">Nuits d'hébergement</label>
        <input type="number" id="{{ $p }}-n" name="nights" min="0" max="30" class="form-control form-control-sm" value="{{ $x ? ($x->nights ?: '') : '' }}">
    </div>
    <div class="col-6 col-md-3">
        <label for="{{ $p }}-l" class="form-label small fw-semibold mb-1">Hébergement (€)</label>
        <input type="number" id="{{ $p }}-l" name="lodging" min="0" max="10000" step="0.01" class="form-control form-control-sm" value="{{ $x && $x->lodging_cents ? number_format($x->lodging_cents / 100, 2, '.', '') : '' }}">
    </div>
    <div class="col-12">
        <label for="{{ $p }}-c" class="form-label small fw-semibold mb-1">Commentaire (facultatif)</label>
        <input type="text" id="{{ $p }}-c" name="comment" maxlength="500" class="form-control form-control-sm" value="{{ $x?->comment }}">
    </div>
</div>
