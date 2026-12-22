@extends('layouts.committee')

@section('title', 'Recette — ' . $r->label)

@section('content')
@php use App\Models\Receipt as R; use App\Support\Treasury as T; @endphp
@include('committee.work._head', ['title' => $r->label, 'icon' => 'fa-hand-holding-dollar'])
<p class="mb-3 cd-noprint"><a href="{{ route('committee.treasury.receipts.index', ['saison' => \App\Models\Spending::seasonOf($r->date)]) }}" class="small"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Toutes les recettes</a></p>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="cd-card mb-3" style="height: auto;">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <div>
                    <span class="badge text-bg-{{ $r->status_color }} fs-6">{{ $r->status_label }}</span>
                    @if ($r->status === 'encaissee')<span class="small ms-1">le {{ $r->cashed_on?->format('d/m/Y') }}</span>@endif
                </div>
                <strong class="fs-4 text-success">{{ T::money($r->amount_cents) }}</strong>
            </div>
            <dl class="row mb-0 small">
                <dt class="col-sm-4">{{ $r->status === 'attendue' ? 'Attendue le' : 'Date' }}</dt><dd class="col-sm-8">{{ $r->date->format('d/m/Y') }}</dd>
                <dt class="col-sm-4">Payeur</dt><dd class="col-sm-8">{{ $r->payer ?: '—' }}</dd>
                <dt class="col-sm-4">Catégorie</dt><dd class="col-sm-8"><span class="sp-dot" style="background: {{ $r->category?->color }};"></span>{{ $r->category?->name }}</dd>
                <dt class="col-sm-4">Mode de règlement</dt><dd class="col-sm-8">{{ R::PAYMENT_METHODS[$r->payment_method] ?? '—' }}</dd>
                @if ($r->competition)<dt class="col-sm-4">Compétition</dt><dd class="col-sm-8">{{ $r->competition->title }}</dd>@endif
                @if ($r->project)<dt class="col-sm-4">Projet</dt><dd class="col-sm-8">{{ $r->project->title }}</dd>@endif
                <dt class="col-sm-4">Ajoutée par</dt><dd class="col-sm-8">{{ $r->author?->display_name ?? '—' }}, le {{ $r->created_at->timezone('Europe/Paris')->format('d/m/Y') }}</dd>
                @if ($r->casher)<dt class="col-sm-4">Encaissement noté par</dt><dd class="col-sm-8">{{ $r->casher->display_name }}</dd>@endif
                @if ($r->notes)<dt class="col-sm-4">Notes</dt><dd class="col-sm-8">{!! nl2br(e($r->notes)) !!}</dd>@endif
            </dl>
            @if ($canEdit)
                <div class="d-flex flex-wrap gap-2 mt-3 cd-noprint">
                    <a href="{{ route('committee.treasury.receipts.edit', $r) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen me-1" aria-hidden="true"></i>Modifier / ajouter un justificatif</a>
                    @if ($r->status === 'attendue')
                        <form method="POST" action="{{ route('committee.treasury.receipts.status', $r) }}">@csrf<input type="hidden" name="action" value="cancel">
                            <button class="btn btn-sm btn-outline-secondary">Annuler la recette</button></form>
                    @elseif ($r->status === 'annulee')
                        <form method="POST" action="{{ route('committee.treasury.receipts.status', $r) }}">@csrf<input type="hidden" name="action" value="restore">
                            <button class="btn btn-sm btn-outline-secondary">Rétablir</button></form>
                    @endif
                    <form method="POST" action="{{ route('committee.treasury.receipts.destroy', $r) }}" onsubmit="return confirm('Supprimer cette recette et ses justificatifs ?');">@csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Supprimer</button></form>
                </div>
            @endif
        </div>

        @include('committee.treasury._files', ['item' => $r, 'files' => $r->files, 'openRoute' => 'committee.treasury.receipts.file', 'deleteRoute' => 'committee.treasury.receipts.file.destroy',
            'title' => 'Justificatifs', 'empty' => 'Aucun justificatif (facultatif pour une recette).'])
    </div>

    <div class="col-lg-5">
        @if ($r->status === 'attendue')
            <div class="cd-card mb-3 cd-noprint" style="height: auto;">
                <h2>Encaissement</h2>
                @if ($r->is_late)<p class="small text-danger fw-semibold"><i class="fas fa-triangle-exclamation me-1" aria-hidden="true"></i>Attendue depuis le {{ $r->date->format('d/m/Y') }} : pensez à relancer le payeur.</p>@endif
                <form method="POST" action="{{ route('committee.treasury.receipts.status', $r) }}" class="d-flex flex-wrap gap-2 align-items-end">@csrf
                    <input type="hidden" name="action" value="cash">
                    <div><label for="cashed_on" class="form-label small mb-1">Encaissée le</label><input type="date" id="cashed_on" name="cashed_on" required value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="form-control form-control-sm"></div>
                    <div><label for="pm" class="form-label small mb-1">Mode</label>
                        <select id="pm" name="payment_method" class="form-select form-select-sm"><option value="">—</option>@foreach (R::PAYMENT_METHODS as $k => $l)<option value="{{ $k }}" @selected($r->payment_method === $k)>{{ $l }}</option>@endforeach</select></div>
                    <button class="btn btn-sm btn-success">Marquer encaissée</button>
                </form>
            </div>
        @elseif ($r->status === 'encaissee' && $isAdmin)
            <form method="POST" action="{{ route('committee.treasury.receipts.status', $r) }}" class="mb-3 cd-noprint" onsubmit="return confirm('Annuler l\'encaissement ?');">@csrf
                <input type="hidden" name="action" value="uncash"><button class="btn btn-sm btn-outline-secondary">Annuler l'encaissement (admin)</button></form>
        @endif

        @include('committee.treasury._journal', ['logs' => $r->logs])
    </div>
</div>
@endsection
