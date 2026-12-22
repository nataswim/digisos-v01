@extends('layouts.committee')

@section('title', $q->exists ? 'Modifier le devis' : 'Ajouter un devis')

@section('content')
@include('committee.work._head', ['title' => $q->exists ? 'Modifier le devis' : 'Ajouter un devis', 'icon' => 'fa-file-signature'])

<form method="POST" action="{{ $q->exists ? route('committee.treasury.quotes.update', $q) : route('committee.treasury.quotes.store') }}" enctype="multipart/form-data" class="cd-card" style="height: auto;">
    @csrf
    @if ($q->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-sm-4 col-lg-2">
            <label for="date" class="form-label fw-semibold">Reçu le</label>
            <input type="date" id="date" name="date" required max="{{ today()->toDateString() }}" class="form-control" value="{{ old('date', $q->date?->toDateString()) }}">
        </div>
        <div class="col-sm-8 col-lg-5">
            <label for="label" class="form-label fw-semibold">Objet</label>
            <input type="text" id="label" name="label" required maxlength="200" class="form-control" value="{{ old('label', $q->label) }}" placeholder="Ex. : 150 bonnets silicone au logo du club">
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="supplier" class="form-label fw-semibold">Fournisseur</label>
            <input type="text" id="supplier" name="supplier" required maxlength="120" class="form-control" value="{{ old('supplier', $q->supplier) }}">
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="amount" class="form-label fw-semibold">Montant TTC</label>
            <div class="input-group">
                <input type="text" inputmode="decimal" id="amount" name="amount" required class="form-control" value="{{ old('amount', $q->amount_cents ? number_format($q->amount_cents / 100, 2, ',', '') : '') }}" placeholder="450">
                <span class="input-group-text">€</span>
            </div>
        </div>
        <div class="col-sm-6 col-lg-4">
            <label for="need" class="form-label fw-semibold">Besoin <span class="fw-normal text-muted">(pour comparer plusieurs devis)</span></label>
            <input type="text" id="need" name="need" maxlength="120" list="needs-list" class="form-control" value="{{ old('need', $q->need) }}" placeholder="Ex. : Bonnets du club 2027" aria-describedby="need-help">
            <datalist id="needs-list">@foreach ($needs as $n)<option value="{{ $n }}">@endforeach</datalist>
            <div id="need-help" class="form-text">Donnez le même besoin à tous les devis demandés pour un même achat : ils seront comparés côte à côte.</div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="spending_category_id" class="form-label fw-semibold">Catégorie de dépense</label>
            <select id="spending_category_id" name="spending_category_id" required class="form-select">
                <option value="">Choisir…</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) old('spending_category_id', $q->spending_category_id) === $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="valid_until" class="form-label">Valable jusqu'au</label>
            <input type="date" id="valid_until" name="valid_until" class="form-control" value="{{ old('valid_until', $q->valid_until?->toDateString()) }}">
        </div>
        @include('committee.treasury._links', ['model' => $q])
        <div class="col-12">
            <label for="notes" class="form-label">Notes</label>
            <textarea id="notes" name="notes" rows="2" maxlength="2000" class="form-control" placeholder="Délai de livraison, conditions, points forts…">{{ old('notes', $q->notes) }}</textarea>
        </div>
        <div class="col-12">
            <label for="files" class="form-label fw-semibold">Devis en PDF <span class="fw-normal text-muted">(PDF uniquement, 10 Mo maximum, 5 à la fois)</span></label>
            <input type="file" id="files" name="files[]" accept="application/pdf,.pdf" multiple class="form-control">
            @if ($q->exists && $q->files->isNotEmpty())
                <p class="small mt-2 mb-0">Déjà joints : {{ $q->files->pluck('original_name')->implode(' · ') }}</p>
            @endif
        </div>
    </div>
    <div class="d-flex gap-2 mt-4">
        <button class="btn btn-primary"><i class="fas fa-save me-1" aria-hidden="true"></i>Enregistrer</button>
        <a href="{{ $q->exists ? route('committee.treasury.quotes.show', $q) : route('committee.treasury.quotes.index') }}" class="btn btn-outline-secondary">Annuler</a>
    </div>
</form>
@endsection
