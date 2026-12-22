@extends('layouts.member')

@section('title', 'Mon agenda')

@section('content')
<x-member.header
    title="Mon agenda"
    icon="fa-calendar-plus"
    lead="Les entraînements et les compétitions de vos nageurs, directement dans l'agenda de votre téléphone, mis à jour automatiquement.">
    <a href="{{ route('user.dashboard') }}" class="btn btn-outline-light">
        <i class="fas fa-arrow-left me-2" aria-hidden="true"></i>Mon espace
    </a>
</x-member.header>

<section class="py-5 bg-light">
    <div class="container-lg" style="max-width: 900px;">
        @if ($swimmers->isEmpty())
            <div class="alert alert-warning">Aucun nageur n'est rattaché à votre compte : l'agenda sera vide. Demandez au club de rattacher votre enfant (ou vous-même).</div>
        @else
            <p class="text-muted">Nageurs : <strong>{{ $swimmers->map(fn ($s) => $s->first_name . ' (' . ($s->groups->pluck('name')->implode(', ') ?: 'sans groupe') . ')')->implode(' · ') }}</strong></p>
        @endif

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3"><i class="fas fa-mobile-screen text-primary me-2" aria-hidden="true"></i>Ajouter à mon agenda</h2>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <a href="{{ $webcal }}" class="btn btn-primary"><i class="fab fa-apple me-2" aria-hidden="true"></i>iPhone / iPad / Mac</a>
                    <a href="https://calendar.google.com/calendar/r?cid={{ urlencode($webcal) }}" target="_blank" rel="noopener" class="btn btn-outline-primary">
                        <i class="fab fa-google me-2" aria-hidden="true"></i>Google Agenda (Android)<span class="visually-hidden"> (nouvel onglet)</span></a>
                </div>
                <label for="agenda-url" class="form-label small fw-semibold">Ou copiez ce lien dans votre application d'agenda (« s'abonner à un agenda », « ajouter par URL ») :</label>
                <div class="input-group">
                    <input type="text" id="agenda-url" class="form-control font-monospace small" value="{{ $url }}" readonly>
                    <button type="button" class="btn btn-outline-secondary" onclick="navigator.clipboard && navigator.clipboard.writeText(document.getElementById('agenda-url').value).then(() => { this.textContent = 'Copié ✓'; })">Copier</button>
                </div>
                <ul class="small text-muted mt-3 mb-0">
                    <li>Entraînements des {{ \App\Http\Controllers\User\MemberAgendaController::WEEKS }} prochaines semaines, selon les créneaux du groupe (planning des vacances compris). Une absence annoncée est indiquée.</li>
                    <li>Compétitions où votre nageur est convoqué ou confirmé, avec le rendez-vous et la date limite de réponse.</li>
                    <li>L'agenda du téléphone se met à jour tout seul (en général toutes les quelques heures).</li>
                </ul>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="h6 fw-bold"><i class="fas fa-lock text-secondary me-2" aria-hidden="true"></i>Ce lien est personnel</h2>
                <p class="small text-muted">Toute personne qui a le lien voit les horaires de vos nageurs. Ne le partagez qu'avec votre famille. Si vous pensez qu'il a circulé, créez-en un nouveau : l'ancien ne fonctionnera plus.</p>
                <form method="POST" action="{{ route('user.agenda.regenerate') }}" onsubmit="return confirm('Créer un nouveau lien ? Il faudra le remettre dans votre agenda.');">
                    @csrf
                    <button class="btn btn-sm btn-outline-danger"><i class="fas fa-rotate me-1" aria-hidden="true"></i>Créer un nouveau lien</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
