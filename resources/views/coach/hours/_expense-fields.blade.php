{{-- Champs d'un déplacement / de frais. Variables : $x (ligne ou null), $date, $p, $competitions (facultatif) --}}
@php
    $competitions ??= collect();
    // Ancienne saisie (km total sans km aller) : affichée en « km aller » sans aller-retour
    $aller = $x ? ($x->km_one_way ?: ($x->km ?: '')) : '';
    $ar = $x ? ($x->km_one_way ? $x->round_trip : false) : true;
@endphp
<div class="row g-2 hr-expense" data-expense>
    @if ($competitions->isNotEmpty())
        <div class="col-12">
            <label for="{{ $p }}-comp" class="form-label small fw-semibold mb-1">Compétition du calendrier <span class="fw-normal text-muted">(remplit la date, le motif et le lieu)</span></label>
            <select id="{{ $p }}-comp" name="competition_id" class="form-select form-select-sm" data-comp>
                <option value="">— Autre déplacement —</option>
                @foreach ($competitions as $c)
                    <option value="{{ $c->id }}" data-date="{{ $c->starts_on->toDateString() }}" data-title="{{ $c->title }}" data-city="{{ $c->city }}" @selected($x?->competition_id === $c->id)>
                        {{ $c->starts_on->format('d/m/Y') }} · {{ $c->title }} ({{ $c->city }})
                    </option>
                @endforeach
            </select>
        </div>
    @endif
    <div class="col-6 col-md-3">
        <label for="{{ $p }}-d" class="form-label small fw-semibold mb-1">Date</label>
        <input type="date" id="{{ $p }}-d" name="date" required class="form-control form-control-sm" value="{{ $x?->date?->toDateString() ?? $date->toDateString() }}" data-date>
    </div>
    <div class="col-6 col-md-4">
        <label for="{{ $p }}-r" class="form-label small fw-semibold mb-1">Motif</label>
        <input type="text" id="{{ $p }}-r" name="reason" maxlength="200" required class="form-control form-control-sm" value="{{ $x?->reason }}" placeholder="Ex. : Challenge par équipe CD79" data-reason>
    </div>
    <div class="col-md-5">
        <label for="{{ $p }}-t" class="form-label small fw-semibold mb-1">Lieu / trajet</label>
        <input type="text" id="{{ $p }}-t" name="route" maxlength="200" class="form-control form-control-sm" value="{{ $x?->route }}" placeholder="Ex. : Parthenay" data-route>
    </div>
    <div class="col-6 col-md-3">
        <label for="{{ $p }}-k" class="form-label small fw-semibold mb-1">Km aller</label>
        <input type="number" id="{{ $p }}-k" name="km_one_way" min="0" max="2500" step="0.1" class="form-control form-control-sm" value="{{ $aller }}" placeholder="ex. 39" data-km>
        <div class="form-check mt-1">
            <input type="hidden" name="round_trip" value="0">
            <input type="checkbox" class="form-check-input" id="{{ $p }}-ar" name="round_trip" value="1" @checked($ar) data-ar>
            <label class="form-check-label small" for="{{ $p }}-ar">Aller-retour <span class="text-muted" data-km-total></span></label>
        </div>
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
    <div class="col-md-6">
        <label for="{{ $p }}-ol" class="form-label small fw-semibold mb-1">Autres frais <span class="fw-normal text-muted">(péage, parking, inscription…)</span></label>
        <input type="text" id="{{ $p }}-ol" name="other_label" maxlength="120" class="form-control form-control-sm" value="{{ $x?->other_label }}" placeholder="Ex. : péage A87 + parking">
    </div>
    <div class="col-6 col-md-3">
        <label for="{{ $p }}-o" class="form-label small fw-semibold mb-1">Montant (€)</label>
        <input type="number" id="{{ $p }}-o" name="other" min="0" max="10000" step="0.01" class="form-control form-control-sm" value="{{ $x && $x->other_cents ? number_format($x->other_cents / 100, 2, '.', '') : '' }}">
    </div>
    <div class="col-12">
        <label for="{{ $p }}-c" class="form-label small fw-semibold mb-1">Commentaire (facultatif)</label>
        <input type="text" id="{{ $p }}-c" name="comment" maxlength="500" class="form-control form-control-sm" value="{{ $x?->comment }}">
    </div>
</div>

@once
@push('scripts')
<script>
// Frais : compétition du calendrier → date, motif, lieu ; km aller × 2 si aller-retour
document.querySelectorAll('[data-expense]').forEach(function (box) {
    var comp = box.querySelector('[data-comp]'), km = box.querySelector('[data-km]'), ar = box.querySelector('[data-ar]'), total = box.querySelector('[data-km-total]');
    function showTotal() {
        var v = parseFloat((km.value || '0').replace(',', '.')) || 0;
        total.textContent = v ? '= ' + (ar.checked ? v * 2 : v).toLocaleString('fr-FR') + ' km' : '';
    }
    km.addEventListener('input', showTotal); ar.addEventListener('change', showTotal); showTotal();
    if (comp) comp.addEventListener('change', function () {
        var o = comp.selectedOptions[0];
        if (!o || !o.value) return;
        box.querySelector('[data-date]').value = o.dataset.date;
        box.querySelector('[data-reason]').value = o.dataset.title;
        box.querySelector('[data-route]').value = o.dataset.city;
    });
});
</script>
@endpush
@endonce
