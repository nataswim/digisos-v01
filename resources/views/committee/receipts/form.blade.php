@extends('layouts.committee')

@section('title', $r->exists ? 'Modifier la recette' : 'Ajouter une recette')

@section('content')
@php use App\Models\Receipt as R; @endphp
@include('committee.work._head', ['title' => $r->exists ? 'Modifier la recette' : 'Ajouter une recette', 'icon' => 'fa-hand-holding-dollar'])

<form method="POST" action="{{ $r->exists ? route('committee.treasury.receipts.update', $r) : route('committee.treasury.receipts.store') }}" enctype="multipart/form-data" class="cd-card" style="height: auto;">
    @csrf
    @if ($r->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-sm-4 col-lg-2">
            <label for="date" class="form-label fw-semibold">Date</label>
            <input type="date" id="date" name="date" required class="form-control" value="{{ old('date', $r->date?->toDateString()) }}" aria-describedby="date-help">
            <div id="date-help" class="form-text">Date prévue, ou date de la recette.</div>
        </div>
        <div class="col-sm-8 col-lg-6">
            <label for="label" class="form-label fw-semibold">Libellé</label>
            <input type="text" id="label" name="label" required maxlength="200" class="form-control" value="{{ old('label', $r->label) }}" placeholder="Ex. : subvention municipale 2026-2027">
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="amount" class="form-label fw-semibold">Montant</label>
            <div class="input-group">
                <input type="text" inputmode="decimal" id="amount" name="amount" required class="form-control" value="{{ old('amount', $r->amount_cents ? number_format($r->amount_cents / 100, 2, ',', '') : '') }}" placeholder="1500">
                <span class="input-group-text">€</span>
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="payer" class="form-label">Payeur</label>
            <input type="text" id="payer" name="payer" maxlength="120" class="form-control" value="{{ old('payer', $r->payer) }}" placeholder="Mairie, partenaire…">
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="receipt_category_id" class="form-label fw-semibold">Catégorie</label>
            <select id="receipt_category_id" name="receipt_category_id" required class="form-select">
                <option value="">Choisir…</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) old('receipt_category_id', $r->receipt_category_id) === $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="payment_method" class="form-label">Mode de règlement</label>
            <select id="payment_method" name="payment_method" class="form-select">
                <option value="">—</option>
                @foreach (R::PAYMENT_METHODS as $k => $l)<option value="{{ $k }}" @selected(old('payment_method', $r->payment_method) === $k)>{{ $l }}</option>@endforeach
            </select>
        </div>
        @include('committee.treasury._links', ['model' => $r])
        @unless ($r->exists)
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="already_cashed" value="1" id="already_cashed" @checked(old('already_cashed'))>
                    <label class="form-check-label" for="already_cashed">Déjà encaissée (à la date indiquée)</label>
                </div>
            </div>
        @endunless
        <div class="col-12">
            <label for="notes" class="form-label">Notes</label>
            <textarea id="notes" name="notes" rows="2" maxlength="2000" class="form-control">{{ old('notes', $r->notes) }}</textarea>
        </div>
        <div class="col-12">
            <label for="files" class="form-label fw-semibold">Justificatifs PDF <span class="fw-normal text-muted">(facultatifs : attestation, facture émise, reçu… PDF uniquement, 10 Mo maximum, 5 à la fois)</span></label>
            <input type="file" id="files" name="files[]" accept="application/pdf,.pdf" multiple class="form-control">
            @if ($r->exists && $r->files->isNotEmpty())
                <p class="small mt-2 mb-0">Déjà joints : {{ $r->files->pluck('original_name')->implode(' · ') }}</p>
            @endif
        </div>
    </div>
    <div class="d-flex gap-2 mt-4">
        <button class="btn btn-primary"><i class="fas fa-save me-1" aria-hidden="true"></i>Enregistrer</button>
        <a href="{{ $r->exists ? route('committee.treasury.receipts.show', $r) : route('committee.treasury.receipts.index') }}" class="btn btn-outline-secondary">Annuler</a>
    </div>
</form>
@endsection
