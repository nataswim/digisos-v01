@extends('layouts.committee')

@section('title', 'Devis — ' . $q->label)

@section('content')
@php use App\Support\Treasury as T; @endphp
@include('committee.work._head', ['title' => $q->label, 'icon' => 'fa-file-signature'])
<p class="mb-3 cd-noprint"><a href="{{ route('committee.treasury.quotes.index', ['saison' => \App\Models\Spending::seasonOf($q->date)]) }}" class="small"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Tous les devis</a></p>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="cd-card mb-3" style="height: auto;">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <span class="badge text-bg-{{ $q->status_color }} fs-6 align-self-start">{{ $q->status_label }}</span>
                <strong class="fs-4">{{ T::money($q->amount_cents) }}</strong>
            </div>
            <dl class="row mb-0 small">
                <dt class="col-sm-4">Fournisseur</dt><dd class="col-sm-8 fw-semibold">{{ $q->supplier }}</dd>
                <dt class="col-sm-4">Reçu le</dt><dd class="col-sm-8">{{ $q->date->format('d/m/Y') }}</dd>
                <dt class="col-sm-4">Valable jusqu'au</dt><dd class="col-sm-8 {{ $q->is_expired ? 'text-danger fw-semibold' : '' }}">{{ $q->valid_until?->format('d/m/Y') ?? '—' }}</dd>
                @if ($q->need)<dt class="col-sm-4">Besoin</dt><dd class="col-sm-8">{{ $q->need }}</dd>@endif
                <dt class="col-sm-4">Catégorie</dt><dd class="col-sm-8"><span class="sp-dot" style="background: {{ $q->category?->color }};"></span>{{ $q->category?->name }}</dd>
                @if ($q->competition)<dt class="col-sm-4">Compétition</dt><dd class="col-sm-8">{{ $q->competition->title }}</dd>@endif
                @if ($q->project)<dt class="col-sm-4">Projet</dt><dd class="col-sm-8">{{ $q->project->title }}</dd>@endif
                <dt class="col-sm-4">Ajouté par</dt><dd class="col-sm-8">{{ $q->author?->display_name ?? '—' }}, le {{ $q->created_at->timezone('Europe/Paris')->format('d/m/Y') }}</dd>
                @if ($q->decider)<dt class="col-sm-4">{{ $q->status === 'refuse' ? 'Refusé' : 'Accepté' }} par</dt><dd class="col-sm-8">{{ $q->decider->display_name }}, le {{ $q->decided_at?->timezone('Europe/Paris')->format('d/m/Y') }}</dd>@endif
                @if ($q->refusal_reason)<dt class="col-sm-4">Motif du refus</dt><dd class="col-sm-8 text-danger">{{ $q->refusal_reason }}</dd>@endif
                @if ($q->spending)<dt class="col-sm-4">Dépense</dt><dd class="col-sm-8"><a href="{{ route('committee.spending.show', $q->spending) }}">Dépense n° {{ $q->spending->id }}</a> · {{ $q->spending->status_label }}</dd>@endif
                @if ($q->notes)<dt class="col-sm-4">Notes</dt><dd class="col-sm-8">{!! nl2br(e($q->notes)) !!}</dd>@endif
            </dl>
            @if ($canEdit)
                <div class="d-flex flex-wrap gap-2 mt-3 cd-noprint">
                    <a href="{{ route('committee.treasury.quotes.edit', $q) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen me-1" aria-hidden="true"></i>Modifier / ajouter un PDF</a>
                    @unless ($q->spending_id)
                        <form method="POST" action="{{ route('committee.treasury.quotes.destroy', $q) }}" onsubmit="return confirm('Supprimer ce devis et ses fichiers ?');">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Supprimer</button></form>
                    @endunless
                </div>
            @endif
        </div>

        @if ($others->isNotEmpty())
            <div class="cd-card mb-3" style="height: auto;">
                <h2>Comparaison · {{ $q->need }}</h2>
                @php $all = $others->concat([$q])->sortBy('amount_cents')->values(); $min = $all->min('amount_cents'); @endphp
                <table class="table table-sm align-middle mb-0 cd-table">
                    <thead><tr><th scope="col">Fournisseur</th><th scope="col" class="text-end">Montant</th><th scope="col">Validité</th><th scope="col">Statut</th></tr></thead>
                    <tbody>
                        @foreach ($all as $o)
                            <tr @class(['table-primary' => $o->id === $q->id])>
                                <td>@if ($o->id === $q->id)<strong>{{ $o->supplier }}</strong> <span class="small text-muted">(ce devis)</span>@else<a href="{{ route('committee.treasury.quotes.show', $o) }}">{{ $o->supplier }}</a>@endif</td>
                                <td class="text-end fw-semibold">{{ T::money($o->amount_cents) }}@if ($o->amount_cents === $min && $all->count() > 1) <span class="badge text-bg-success">moins cher</span>@elseif ($min)<span class="d-block small text-muted">+{{ T::money($o->amount_cents - $min) }}</span>@endif</td>
                                <td class="small">{{ $o->valid_until?->format('d/m/Y') ?? '—' }}</td>
                                <td><span class="badge text-bg-{{ $o->status_color }}">{{ $o->status_label }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @include('committee.treasury._files', ['item' => $q, 'files' => $q->files, 'openRoute' => 'committee.treasury.quotes.file', 'deleteRoute' => 'committee.treasury.quotes.file.destroy',
            'title' => 'Devis PDF', 'empty' => 'Aucun PDF : ajoutez le devis du fournisseur.'])
    </div>

    <div class="col-lg-5">
        @if ($q->status === 'a_decider')
            @if ($canDecide)
                <div class="cd-card mb-3 cd-noprint" style="height: auto;">
                    <h2>Accepter ou refuser</h2>
                    @if ($q->is_expired)
                        <p class="small text-danger">Ce devis a expiré le {{ $q->valid_until->format('d/m/Y') }} : demandez un devis à jour, ou modifiez sa date de validité.</p>
                    @else
                        <form method="POST" action="{{ route('committee.treasury.quotes.decide', $q) }}" class="mb-2">@csrf
                            <input type="hidden" name="decision" value="accept">
                            <button class="btn btn-success w-100"><i class="fas fa-check me-1" aria-hidden="true"></i>Accepter ce devis</button>
                        </form>
                        @if ($q->need && $others->where('status', 'a_decider')->count())<p class="small text-muted">Les autres devis à décider pour « {{ $q->need }} » seront refusés automatiquement.</p>@endif
                    @endif
                    <form method="POST" action="{{ route('committee.treasury.quotes.decide', $q) }}">@csrf
                        <input type="hidden" name="decision" value="refuse">
                        <label for="refusal_reason" class="form-label small">Motif du refus</label>
                        <input type="text" id="refusal_reason" name="refusal_reason" maxlength="300" required class="form-control form-control-sm mb-2">
                        <button class="btn btn-outline-danger btn-sm w-100">Refuser</button>
                    </form>
                </div>
            @else
                <div class="cd-card mb-3" style="height: auto;"><p class="small mb-0"><i class="fas fa-hourglass-half me-1" aria-hidden="true"></i>En attente de décision du bureau (président·e, trésorier·e ou trésorier·e adjoint·e).</p></div>
            @endif
        @elseif ($q->status === 'accepte' && ! $q->spending_id)
            <div class="cd-card mb-3 cd-noprint" style="height: auto;">
                <h2>Transformer en dépense</h2>
                <p class="small text-muted">Crée une dépense « à valider » avec le fournisseur, le montant, la catégorie et le PDF du devis. Ajoutez ensuite la facture et faites-la valider comme d'habitude.</p>
                <form method="POST" action="{{ route('committee.treasury.quotes.convert', $q) }}">@csrf
                    <button class="btn btn-primary w-100"><i class="fas fa-receipt me-1" aria-hidden="true"></i>Créer la dépense</button>
                </form>
            </div>
        @endif
        @if ($isAdmin && $q->status !== 'a_decider' && ! $q->spending_id)
            <form method="POST" action="{{ route('committee.treasury.quotes.decide', $q) }}" class="mb-3 cd-noprint" onsubmit="return confirm('Remettre ce devis « à décider » ?');">@csrf
                <input type="hidden" name="decision" value="reopen"><button class="btn btn-sm btn-outline-secondary">Remettre « à décider » (admin)</button></form>
        @endif

        @include('committee.treasury._journal', ['logs' => $q->logs])
    </div>
</div>
@endsection
