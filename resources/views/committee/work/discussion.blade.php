@extends('layouts.committee')

@section('title', 'Discussion du comité')

@section('content')
@include('committee.work._head', ['title' => 'Discussion du comité', 'icon' => 'fa-comments', 'lead' => 'Les échanges entre membres du comité, entre deux réunions.'])

<form method="POST" action="{{ route('committee.discussion.store') }}" class="cd-card mb-4 cd-noprint" style="height: auto;">
    @csrf
    <label for="body" class="form-label fw-semibold">Nouveau message</label>
    <textarea id="body" name="body" rows="3" maxlength="5000" required class="form-control mb-2">{{ old('body') }}</textarea>
    <button class="btn btn-primary btn-sm"><i class="fas fa-paper-plane me-1" aria-hidden="true"></i>Publier</button>
</form>

<div class="cd-card" style="height: auto;">
    @forelse ($posts as $post)
        <article class="py-2 border-bottom">
            <div class="d-flex flex-wrap justify-content-between gap-2">
                <span class="small"><strong>{{ $post->user?->display_name ?? 'Compte supprimé' }}</strong> <span class="text-muted">· {{ $post->created_at->format('d/m/Y à H:i') }}</span></span>
                @if ($post->user_id === auth()->id() || auth()->user()->hasRole('admin'))
                    <form method="POST" action="{{ route('committee.discussion.destroy', $post) }}" class="cd-noprint" onsubmit="return confirm('Supprimer ce message ?');">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-link text-danger py-0">Supprimer</button>
                    </form>
                @endif
            </div>
            <div class="cw-text">{{ $post->body }}</div>
        </article>
    @empty
        <p class="text-muted small mb-0">Aucun message pour l'instant.</p>
    @endforelse
    <div class="mt-3">{{ $posts->links() }}</div>
</div>
@endsection
