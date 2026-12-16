@extends('layouts.committee')

@section('title', $s->exists ? 'Modifier la dépense' : 'Ajouter une dépense')

@section('content')
@php use App\Models\Spending as S; @endphp
@include('committee.work._head', ['title' => $s->exists ? 'Modifier la dépense' : 'Ajouter une dépense', 'icon' => 'fa-receipt'])

@if ($errors->any())
    <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif

<form method="POST" action="{{ $s->exists ? route('committee.spending.update', $s) : route('committee.spending.store') }}" enctype="multipart/form-data" class="cd-card" style="height: auto;">
    @csrf
    @if ($s->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-sm-4 col-lg-2">
            <label for="date" class="form-label fw-semibold">Date</label>
            <input type="date" id="date" name="date" required class="form-control" value="{{ old('date', $s->date?->toDateString()) }}">
        </div>
        <div class="col-sm-8 col-lg-6">
            <label for="label" class="form-label fw-semibold">Libellé</label>
            <input type="text" id="label" name="label" required maxlength="200" class="form-control" value="{{ old('label', $s->label) }}" placeholder="Ex. : bonnets du club – commande de décembre">
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="amount" class="form-label fw-semibold">Montant TTC</label>
            <div class="input-group">
                <input type="text" inputmode="decimal" id="amount" name="amount" required class="form-control" value="{{ old('amount', $s->amount_cents ? number_format($s->amount_cents / 100, 2, ',', '') : '') }}" placeholder="45,90">
                <span class="input-group-text">€</span>
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="supplier" class="form-label">Fournisseur</label>
            <input type="text" id="supplier" name="supplier" maxlength="120" class="form-control" value="{{ old('supplier', $s->supplier) }}">
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="spending_type_id" class="form-label fw-semibold">Type</label>
            <select id="spending_type_id" name="spending_type_id" required class="form-select">
                <option value="">Choisir…</option>
                @foreach ($types as $t)<option value="{{ $t->id }}" @selected((int) old('spending_type_id', $s->spending_type_id) === $t->id)>{{ $t->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="spending_category_id" class="form-label fw-semibold">Catégorie</label>
            <select id="spending_category_id" name="spending_category_id" required class="form-select">
                <option value="">Choisir…</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) old('spending_category_id', $s->spending_category_id) === $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="payment_method" class="form-label">Moyen de paiement</label>
            <select id="payment_method" name="payment_method" class="form-select">
                <option value="">—</option>
                @foreach (S::PAYMENT_METHODS as $k => $l)<option value="{{ $k }}" @selected(old('payment_method', $s->payment_method) === $k)>{{ $l }}</option>@endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="competition_id" class="form-label">Compétition liée</label>
            <select id="competition_id" name="competition_id" class="form-select">
                <option value="">—</option>
                @foreach ($competitions as $c)<option value="{{ $c->id }}" @selected((int) old('competition_id', $s->competition_id) === $c->id)>{{ $c->starts_on->format('d/m/y') }} · {{ \Illuminate\Support\Str::limit($c->title, 40) }}</option>@endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="committee_project_id" class="form-label">Projet lié</label>
            <select id="committee_project_id" name="committee_project_id" class="form-select">
                <option value="">—</option>
                @foreach ($projects as $p)<option value="{{ $p->id }}" @selected((int) old('committee_project_id', $s->committee_project_id) === $p->id)>{{ \Illuminate\Support\Str::limit($p->title, 40) }}</option>@endforeach
            </select>
        </div>
        <div class="col-12">
            <label for="notes" class="form-label">Notes</label>
            <textarea id="notes" name="notes" rows="2" maxlength="2000" class="form-control">{{ old('notes', $s->notes) }}</textarea>
        </div>
        <div class="col-12">
            <label for="files" class="form-label fw-semibold">Justificatifs PDF <span class="fw-normal text-muted">(PDF uniquement, 10 Mo maximum chacun, 5 à la fois)</span></label>
            <input type="file" id="files" name="files[]" accept="application/pdf,.pdf" multiple class="form-control">
            <div class="form-text">Obligatoire pour que la dépense soit validée. Les fichiers restent privés : seuls les membres du comité peuvent les ouvrir.</div>
            @if ($s->exists && $s->files->isNotEmpty())
                <p class="small mt-2 mb-0">Déjà joints : {{ $s->files->pluck('original_name')->implode(' · ') }}</p>
            @endif
        </div>
    </div>
    <div class="d-flex gap-2 mt-4">
        <button class="btn btn-primary"><i class="fas fa-save me-1" aria-hidden="true"></i>Enregistrer</button>
        <a href="{{ $s->exists ? route('committee.spending.show', $s) : route('committee.spending.index') }}" class="btn btn-outline-secondary">Annuler</a>
    </div>
</form>
@endsection
