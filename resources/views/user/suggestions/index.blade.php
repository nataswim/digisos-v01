@extends('layouts.member')

@section('title', 'Mes suggestions')

@section('content')
@php use App\Models\CommitteeSuggestion as S; @endphp
<x-member.header
    title="Mes suggestions"
    icon="fa-lightbulb"
    lead="Une idée pour améliorer le club ? Proposez-la : elle est transmise au comité directeur, qui vous répond ici.">
    <a href="{{ route('user.dashboard') }}" class="btn btn-outline-light">
        <i class="fas fa-arrow-left me-2" aria-hidden="true"></i>Mon espace
    </a>
</x-member.header>

<section class="py-5 bg-light">
    <div class="container-lg">
        <div class="row g-4">
            <div class="col-lg-5">
                <form method="POST" action="{{ route('user.suggestions.store') }}" class="card border-0 shadow-sm">
                    @csrf
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3"><i class="fas fa-pen text-primary me-2" aria-hidden="true"></i>Nouvelle suggestion</h2>
                        @if ($errors->any())
                            <div class="alert alert-danger small" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                        @endif
                        <div class="mb-3">
                            <label for="title" class="form-label fw-semibold">Titre</label>
                            <input type="text" id="title" name="title" required maxlength="150" class="form-control" value="{{ old('title') }}" placeholder="Ex. : un créneau le samedi matin">
                        </div>
                        <div class="mb-3">
                            <label for="body" class="form-label fw-semibold">Votre idée</label>
                            <textarea id="body" name="body" required minlength="10" maxlength="5000" rows="6" class="form-control" placeholder="Ce que vous proposez, et pourquoi.">{{ old('body') }}</textarea>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="is_anonymous" value="1" id="is_anonymous" @checked(old('is_anonymous'))>
                            <label class="form-check-label" for="is_anonymous">Ne pas montrer mon nom au comité</label>
                            <div class="form-text">Votre nom reste connu de l'administrateur du site seulement.</div>
                        </div>
                        <button class="btn btn-primary w-100"><i class="fas fa-paper-plane me-2" aria-hidden="true"></i>Envoyer au comité</button>
                    </div>
                </form>
            </div>

            <div class="col-lg-7">
                <h2 class="h5 fw-bold mb-3">Mes suggestions envoyées ({{ $items->count() }})</h2>
                @forelse ($items as $item)
                    @php [$etat, $couleur] = S::MEMBER_STATUSES[$item->status] ?? [$item->status, 'secondary']; @endphp
                    <article id="suggestion-{{ $item->id }}" class="card border-0 shadow-sm mb-3" aria-labelledby="sugg-titre-{{ $item->id }}">
                        <div class="card-body p-4">
                            <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                                <h3 id="sugg-titre-{{ $item->id }}" class="h6 fw-bold mb-0">{{ $item->title }}</h3>
                                <span class="badge text-bg-{{ $couleur }}">{{ $etat }}</span>
                            </div>
                            <p class="small text-muted mb-2">Envoyée le {{ $item->created_at->format('d/m/Y') }}@if ($item->is_anonymous) · anonyme pour le comité@endif</p>
                            <div class="small" style="white-space: pre-line;">{{ $item->finding }}</div>
                            @if ($item->reply)
                                <div class="mt-3 p-3 rounded" style="background: #eaf4fb; border-left: 4px solid #2e80b8;">
                                    <div class="small fw-bold mb-1"><i class="fas fa-reply me-1" aria-hidden="true"></i>Réponse du comité directeur · {{ $item->replied_at?->format('d/m/Y') }}</div>
                                    <div class="small" style="white-space: pre-line;">{{ $item->reply }}</div>
                                </div>
                            @endif
                            @if ($item->status === 'new' && ! $item->replied_at)
                                <form method="POST" action="{{ route('user.suggestions.destroy', $item) }}" class="mt-2 text-end" onsubmit="return confirm('Retirer cette suggestion ?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-link text-danger p-0">Retirer</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="card border-0 shadow-sm"><div class="card-body p-4 text-muted">Vous n'avez pas encore envoyé de suggestion.</div></div>
                @endforelse
                <p class="small text-muted mt-3"><i class="fas fa-circle-info me-1" aria-hidden="true"></i>Statuts : reçue → à l'étude → retenue → réalisée (ou classée). Pour une question personnelle, utilisez plutôt la <a href="{{ route('user.messages.create', ['sujet' => "Demande d'information"]) }}">demande d'information</a>.</p>
            </div>
        </div>
    </div>
</section>
@endsection
