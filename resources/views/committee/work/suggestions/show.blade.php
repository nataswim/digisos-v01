@extends('layouts.committee')

@section('title', $item->title)

@section('content')
@php use App\Models\CommitteeSuggestion as S; @endphp
@include('committee.work._head', ['title' => $item->title, 'icon' => $item->type === 'critique' ? 'fa-triangle-exclamation' : 'fa-lightbulb',
    'lead' => S::TYPES[$item->type] . ' déposée par ' . $item->authorLabel(auth()->user()) . ($item->source === 'member' ? ' (adhérent)' : '') . ' le ' . $item->created_at->format('d/m/Y')])

@if ($item->type === 'critique')@include('committee.work.suggestions._safety')@endif

<div class="d-flex flex-wrap gap-2 align-items-center mb-4">
    <span class="cw-badge {{ $item->type === 'critique' ? 'cw-badge--critique' : 'cw-badge--planned' }}">{{ S::TYPES[$item->type] }}</span>
    <span class="cw-badge cw-badge--{{ $item->status }}">{{ S::STATUSES[$item->status] }}</span>
    <span class="ms-auto d-flex gap-2 cd-noprint">
        @if ($item->source !== 'member')<a href="{{ route('committee.suggestions.edit', $item) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-pen me-1" aria-hidden="true"></i>Modifier</a>@endif
        <form method="POST" action="{{ route('committee.suggestions.destroy', $item) }}" onsubmit="return confirm('Supprimer ?');">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1" aria-hidden="true"></i>Supprimer</button>
        </form>
    </span>
</div>

@if ($item->source === 'member')
    <div class="row g-4 mb-4">
        <div class="col-lg-6"><section class="cd-card"><h2><i class="fas fa-lightbulb text-warning me-2" aria-hidden="true"></i>La proposition de l'adhérent</h2><div class="cw-text">{{ $item->finding }}</div></section></div>
        <div class="col-lg-6">
            <section class="cd-card" style="border-left: 4px solid #0d6efd;" aria-labelledby="reponse">
                <h2 id="reponse"><i class="fas fa-reply text-primary me-2" aria-hidden="true"></i>Réponse à l'adhérent</h2>
                @if ($item->reply)
                    <div class="cw-text mb-2">{{ $item->reply }}</div>
                    <p class="small text-muted">Envoyée par {{ $item->replier?->display_name ?? '—' }} le {{ $item->replied_at?->format('d/m/Y') }}{{ $item->reply_seen_at && $item->reply_seen_at->gte($item->replied_at) ? ' · lue' : ' · pas encore lue' }}.</p>
                @else
                    <p class="small text-muted">L'adhérent voit le statut de sa suggestion ; la réponse s'affiche dans son espace et sur son téléphone.</p>
                @endif
                <form method="POST" action="{{ route('committee.suggestions.reply', $item) }}" class="cd-noprint">@csrf
                    <label for="reply" class="form-label small fw-semibold mb-1">{{ $item->reply ? 'Modifier la réponse' : 'Écrire la réponse' }}</label>
                    <textarea id="reply" name="reply" rows="3" maxlength="5000" required class="form-control mb-2">{{ old('reply', $item->reply) }}</textarea>
                    <button class="btn btn-sm btn-primary">Envoyer la réponse</button>
                </form>
            </section>
        </div>
    </div>
@else
<div class="row g-4 mb-4">
    <div class="col-lg-6"><section class="cd-card"><h2><i class="fas fa-magnifying-glass text-primary me-2" aria-hidden="true"></i>Le constat</h2><div class="cw-text">{{ $item->finding }}</div></section></div>
    <div class="col-lg-6"><section class="cd-card"><h2><i class="fas fa-lightbulb text-warning me-2" aria-hidden="true"></i>Ce que je propose</h2><div class="cw-text">{{ $item->proposal ?: '—' }}</div></section></div>
</div>
@endif

<section class="cd-card" style="height: auto;" aria-labelledby="suivi">
    <h2 id="suivi"><i class="fas fa-route text-primary me-2" aria-hidden="true"></i>Suivi par le comité</h2>
    <ul class="list-unstyled cw-list mb-3">
        @forelse ($item->comments as $c)
            <li>
                <div class="small text-muted">{{ $c->user?->display_name ?? 'Compte supprimé' }}, le {{ $c->created_at->format('d/m/Y à H:i') }}
                    @if ($c->status_change) · statut : <span class="cw-badge cw-badge--{{ $c->status_change }}">{{ S::STATUSES[$c->status_change] ?? $c->status_change }}</span>@endif
                </div>
                @if ($c->body)<div class="cw-text">{{ $c->body }}</div>@endif
            </li>
        @empty
            <li class="small text-muted">Pas encore de suivi.</li>
        @endforelse
    </ul>
    <form method="POST" action="{{ route('committee.suggestions.comment', $item) }}" class="cd-noprint">
        @csrf
        <label for="body" class="form-label small fw-semibold mb-1">Ajouter un suivi</label>
        <textarea id="body" name="body" rows="3" class="form-control mb-2" placeholder="Échange, démarche engagée, décision…"></textarea>
        <div class="d-flex flex-wrap gap-2 align-items-end">
            <div>
                <label for="status" class="form-label small fw-semibold mb-1">Statut</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    @foreach (S::STATUSES as $k => $label)<option value="{{ $k }}" @selected($item->status === $k)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <button class="btn btn-sm btn-primary">Enregistrer le suivi</button>
            <a href="{{ route('committee.tasks.index') }}" class="small ms-2">Créer une action</a>
            <a href="{{ route('committee.meetings.index') }}" class="small">Mettre à l'ordre du jour d'une réunion</a>
        </div>
    </form>
</section>
@endsection
