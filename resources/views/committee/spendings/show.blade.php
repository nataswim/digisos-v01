@extends('layouts.committee')

@section('title', 'Dépense — ' . $s->label)

@section('content')
@php use App\Models\Spending as S; use App\Models\SpendingLog as L; @endphp
@include('committee.work._head', ['title' => $s->label, 'icon' => 'fa-receipt'])
<p class="mb-3 cd-noprint"><a href="{{ route('committee.spending.index', ['saison' => S::seasonOf($s->date)]) }}" class="small"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Toutes les dépenses</a></p>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="cd-card mb-3" style="height: auto;">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <div>
                    <span class="badge text-bg-{{ $s->status_color }} fs-6">{{ $s->status_label }}</span>
                    @if ($s->status === 'payee')<span class="small ms-1">le {{ $s->paid_on?->format('d/m/Y') }}</span>@endif
                </div>
                <strong class="fs-4">{{ S::money($s->amount_cents) }}</strong>
            </div>
            <dl class="row mb-0 small">
                <dt class="col-sm-4">Date</dt><dd class="col-sm-8">{{ $s->date->format('d/m/Y') }}</dd>
                <dt class="col-sm-4">Fournisseur</dt><dd class="col-sm-8">{{ $s->supplier ?: '—' }}</dd>
                <dt class="col-sm-4">Type</dt><dd class="col-sm-8">{{ $s->type?->name }}</dd>
                <dt class="col-sm-4">Catégorie</dt><dd class="col-sm-8"><span class="sp-dot" style="background: {{ $s->category?->color }};"></span>{{ $s->category?->name }}</dd>
                <dt class="col-sm-4">Moyen de paiement</dt><dd class="col-sm-8">{{ S::PAYMENT_METHODS[$s->payment_method] ?? '—' }}</dd>
                @if ($s->competition)<dt class="col-sm-4">Compétition</dt><dd class="col-sm-8">{{ $s->competition->title }}</dd>@endif
                @if ($s->project)<dt class="col-sm-4">Projet</dt><dd class="col-sm-8">{{ $s->project->title }}</dd>@endif
                @if ($quote)<dt class="col-sm-4">Devis</dt><dd class="col-sm-8"><a href="{{ route('committee.treasury.quotes.show', $quote) }}">{{ $quote->supplier }} · accepté le {{ $quote->decided_at?->format('d/m/Y') }}</a></dd>@endif
                <dt class="col-sm-4">Ajoutée par</dt><dd class="col-sm-8">{{ $s->author?->display_name ?? '—' }}, le {{ $s->created_at->timezone('Europe/Paris')->format('d/m/Y') }}</dd>
                @if ($s->validator)<dt class="col-sm-4">{{ $s->status === 'refusee' ? 'Refusée' : 'Validée' }} par</dt><dd class="col-sm-8">{{ $s->validator->display_name }}, le {{ $s->validated_at?->timezone('Europe/Paris')->format('d/m/Y') }}</dd>@endif
                @if ($s->refusal_reason)<dt class="col-sm-4">Motif du refus</dt><dd class="col-sm-8 text-danger">{{ $s->refusal_reason }}</dd>@endif
                @if ($s->notes)<dt class="col-sm-4">Notes</dt><dd class="col-sm-8">{!! nl2br(e($s->notes)) !!}</dd>@endif
            </dl>
            @if ($canEdit)
                <div class="d-flex gap-2 mt-3 cd-noprint">
                    <a href="{{ route('committee.spending.edit', $s) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen me-1" aria-hidden="true"></i>Modifier / ajouter un justificatif</a>
                    <form method="POST" action="{{ route('committee.spending.destroy', $s) }}" onsubmit="return confirm('Supprimer cette dépense et ses justificatifs ?');">@csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Supprimer</button></form>
                </div>
            @endif
        </div>

        <div class="cd-card mb-3" style="height: auto;">
            <h2>Justificatifs ({{ $s->files->count() }})</h2>
            @forelse ($s->files as $f)
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-2">
                    <a href="{{ route('committee.spending.file', [$s, $f]) }}" target="_blank" rel="noopener" class="fw-semibold">
                        <i class="fas fa-file-pdf text-danger me-1" aria-hidden="true"></i>{{ $f->original_name }}<span class="visually-hidden"> (nouvel onglet)</span>
                    </a>
                    <span class="small text-muted">{{ number_format($f->size / 1024, 0, ',', ' ') }} Ko · {{ $f->uploader?->display_name }}</span>
                    @if ($canEdit)
                        <form method="POST" action="{{ route('committee.spending.file.destroy', [$s, $f]) }}" onsubmit="return confirm('Retirer ce justificatif ?');">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-link text-danger p-0">Retirer</button></form>
                    @endif
                </div>
            @empty
                <p class="small text-muted mb-0">Aucun justificatif : il en faut au moins un pour valider la dépense.</p>
            @endforelse
        </div>
    </div>

    <div class="col-lg-5">
        @if ($canReview)
            <div class="cd-card mb-3 cd-noprint" style="height: auto;">
                <h2>Valider ou refuser</h2>
                <p class="small text-muted">Vous pouvez valider cette dépense : elle a été ajoutée par un autre membre du comité.</p>
                <form method="POST" action="{{ route('committee.spending.review', $s) }}" class="mb-2">@csrf
                    <input type="hidden" name="decision" value="validate">
                    <button class="btn btn-success w-100" @disabled($s->files->isEmpty())><i class="fas fa-check me-1" aria-hidden="true"></i>Valider la dépense</button>
                </form>
                <form method="POST" action="{{ route('committee.spending.review', $s) }}">@csrf
                    <input type="hidden" name="decision" value="refuse">
                    <label for="refusal_reason" class="form-label small">Motif du refus</label>
                    <input type="text" id="refusal_reason" name="refusal_reason" maxlength="300" required class="form-control form-control-sm mb-2">
                    <button class="btn btn-outline-danger btn-sm w-100">Refuser</button>
                </form>
            </div>
        @elseif ($s->status === 'a_valider')
            <div class="cd-card mb-3" style="height: auto;"><p class="small mb-0"><i class="fas fa-hourglass-half me-1" aria-hidden="true"></i>En attente de validation par un autre membre du comité.</p></div>
        @endif

        @if ($s->status === 'validee')
            <div class="cd-card mb-3 cd-noprint" style="height: auto;">
                <h2>Paiement</h2>
                <form method="POST" action="{{ route('committee.spending.pay', $s) }}" class="d-flex flex-wrap gap-2 align-items-end">@csrf
                    <input type="hidden" name="action" value="pay">
                    <div><label for="paid_on" class="form-label small mb-1">Payée le</label><input type="date" id="paid_on" name="paid_on" required value="{{ today()->toDateString() }}" class="form-control form-control-sm"></div>
                    <div><label for="pm" class="form-label small mb-1">Moyen</label>
                        <select id="pm" name="payment_method" class="form-select form-select-sm"><option value="">—</option>@foreach (S::PAYMENT_METHODS as $k => $l)<option value="{{ $k }}" @selected($s->payment_method === $k)>{{ $l }}</option>@endforeach</select></div>
                    <button class="btn btn-sm btn-success">Marquer payée</button>
                </form>
            </div>
        @elseif ($s->status === 'payee' && $isAdmin)
            <form method="POST" action="{{ route('committee.spending.pay', $s) }}" class="mb-3 cd-noprint" onsubmit="return confirm('Annuler le paiement ?');">@csrf
                <input type="hidden" name="action" value="unpay"><button class="btn btn-sm btn-outline-secondary">Annuler le paiement (admin)</button></form>
        @endif

        <div class="cd-card" style="height: auto;">
            <h2>Journal</h2>
            <ul class="list-unstyled small mb-0">
                @foreach ($s->logs as $log)
                    <li class="border-bottom py-1">
                        <span class="text-muted">{{ $log->created_at?->timezone('Europe/Paris')->format('d/m/Y H:i') }}</span> ·
                        <strong>{{ L::ACTIONS[$log->action] ?? $log->action }}</strong> · {{ $log->user?->display_name ?? '—' }}
                        @if ($log->details)<span class="text-muted">· {{ $log->details }}</span>@endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>.sp-dot { display: inline-block; width: .65rem; height: .65rem; border-radius: 50%; margin-right: .35rem; }</style>
@endpush
