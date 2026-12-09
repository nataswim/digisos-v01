@extends($layout)

@section('title', 'Mes notifications')

@section('content')
<div class="container-lg">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="fas fa-bell me-2 text-warning" aria-hidden="true"></i>Mes notifications</h1>
            <p class="text-muted mb-0">Les informations envoyées par le club : convocations, séances annulées ou changements d'horaire, infos du club.</p>
        </div>
        <a href="{{ route('app.install') }}#notifications" class="btn btn-outline-dark btn-sm">
            <i class="fas fa-sliders me-1" aria-hidden="true"></i>Réglages des notifications
        </a>
    </div>

    {{-- Notifications sur ce téléphone (boutons gérés par public/js/push.js) --}}
    <div class="card border-0 shadow-sm mb-4 inbox-push" data-push-panel hidden>
        <div class="card-body inbox-push-body">
            <span class="inbox-push-icon" aria-hidden="true"><i class="fas fa-mobile-screen"></i></span>
            <p class="mb-0 small" data-push-status>Recevez ces informations sur ce téléphone, même application fermée.</p>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-dark btn-sm" data-push-enable><i class="fas fa-bell me-1" aria-hidden="true"></i>Activer les notifications</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-push-disable hidden>Désactiver sur ce téléphone</button>
            </div>
        </div>
    </div>

    @if ($notifications->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center text-muted py-5">
                <i class="fas fa-bell-slash fa-2x mb-3" aria-hidden="true"></i>
                <p class="mb-0">Aucune notification pour le moment.</p>
            </div>
        </div>
    @else
        <ul class="list-unstyled inbox-list mb-4">
            @foreach ($notifications as $n)
                @php $isNew = in_array($n->id, $unreadIds); @endphp
                <li class="inbox-item {{ $isNew ? 'inbox-item--new' : '' }}" style="--inbox-color: {{ $n->color() }}">
                    <span class="inbox-item-icon" aria-hidden="true"><i class="fas {{ $n->icon() }}"></i></span>
                    <div class="flex-fill min-w-0">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <strong class="inbox-item-title">
                                @if ($isNew)<span class="badge bg-danger me-1">Nouveau</span>@endif{{ $n->title }}
                            </strong>
                            <time class="small text-muted text-nowrap" datetime="{{ $n->created_at->toIso8601String() }}">
                                {{ $n->created_at->timezone('Europe/Paris')->isoFormat('ddd D MMM, HH:mm') }}
                            </time>
                        </div>
                        @if ($n->body)<p class="mb-1 small">{{ $n->body }}</p>@endif
                        @if ($n->url)
                            <a href="{{ $n->url }}" class="small fw-semibold">Ouvrir <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
        {{ $notifications->links() }}
    @endif
</div>
@endsection

@push('styles')
<style>
    .inbox-push { border-left: 5px solid #efa525 !important; }
    .inbox-push-body { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: .75rem 1rem; }
    @media (max-width: 767.98px) { .inbox-push-body { grid-template-columns: auto 1fr; } .inbox-push-body > div:last-child { grid-column: 1 / -1; } }
    .inbox-push-icon { width: 42px; height: 42px; border-radius: 12px; background: #fff4dd; color: #b26b00; display: inline-flex; align-items: center; justify-content: center; font-size: 1.2rem; }
    .inbox-list { display: grid; gap: .6rem; }
    .inbox-item { display: flex; gap: .85rem; align-items: flex-start; background: #fff; border-radius: 12px; padding: .9rem 1rem; box-shadow: 0 1px 4px rgb(0 0 0 / 8%); border-left: 5px solid transparent; }
    .inbox-item--new { border-left-color: var(--inbox-color); background: #fffdf6; }
    .inbox-item-icon { flex: none; width: 40px; height: 40px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; color: #fff; background: var(--inbox-color); }
    .inbox-item-title { font-size: .98rem; }
    .min-w-0 { min-width: 0; }
</style>
@endpush
