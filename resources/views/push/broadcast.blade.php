@extends($area === 'admin' ? 'layouts.admin' : 'layouts.coach')

@section('title', 'Envoyer une notification')

@section('content')
<div class="container-lg">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Envoyer une notification</h1>
            <p class="text-muted mb-0">Sur les téléphones des familles qui ont installé l'application et activé les notifications.</p>
        </div>
        <div class="text-end small">
            <div><strong>{{ $stats['accounts'] }}</strong> compte(s) abonné(s)</div>
            <div class="text-muted">{{ $stats['devices'] }} téléphone(s)</div>
        </div>
    </div>

    @unless ($configured)
        <div class="alert alert-warning">
            Les notifications ne sont pas encore configurées sur le serveur (clés <code>VAPID</code> absentes du fichier .env) : rien ne sera envoyé.
        </div>
    @endunless

    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="row g-4">
        <div class="col-lg-7">
            <form method="POST" action="{{ route('push.broadcast.store') }}" class="card border-0 shadow-sm">
                @csrf
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="category">Type</label>
                        <select name="category" id="category" class="form-select">
                            @foreach ($categories as $key => $label)
                                <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Chaque famille choisit les types qu'elle reçoit.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="title">Titre <span class="text-muted fw-normal">(80 caractères)</span></label>
                        <input name="title" id="title" class="form-control" maxlength="80" required value="{{ old('title') }}" placeholder="Ex. : Séance annulée ce soir">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="body">Message <span class="text-muted fw-normal">(240 caractères)</span></label>
                        <textarea name="body" id="body" class="form-control" rows="3" maxlength="240" required placeholder="Ex. : La piscine est fermée (panne). Pas d'entraînement pour les groupes Avenirs et Jeunes ce mardi.">{{ old('body') }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="url">Page ouverte au toucher <span class="text-muted fw-normal">(facultatif)</span></label>
                        <input name="url" id="url" class="form-control" list="push-links" value="{{ old('url') }}" placeholder="/groupes-et-horaires">
                        <datalist id="push-links">
                            <option value="{{ route('schedule', [], false) }}">Groupes et horaires</option>
                            <option value="{{ route('competitions.index', [], false) }}">Calendrier des compétitions</option>
                            @foreach ($posts as $post)
                                <option value="{{ route('posts.public.show', $post, false) }}">Actualité : {{ $post->name }}</option>
                            @endforeach
                        </datalist>
                        <div class="form-text">Sans lien : horaires pour une séance, accueil du site pour une information.</div>
                    </div>

                    <fieldset class="mb-3">
                        <legend class="form-label fw-semibold">Destinataires</legend>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="audience" id="aud-all" value="all" @checked(old('audience', 'all') === 'all')>
                            <label class="form-check-label" for="aud-all">Tous les comptes abonnés</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="audience" id="aud-groups" value="groups" @checked(old('audience') === 'groups')>
                            <label class="form-check-label" for="aud-groups">Les familles de certains groupes</label>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-2 ms-4 mb-2" id="push-groups">
                            @foreach ($groups as $g)
                                <input type="checkbox" class="btn-check" name="groups[]" value="{{ $g->id }}" id="g-{{ $g->id }}" @checked(in_array($g->id, old('groups', [])))>
                                <label class="btn btn-sm btn-outline-dark" for="g-{{ $g->id }}">{{ $g->name }}</label>
                            @endforeach
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="audience" id="aud-users" value="users" @checked(old('audience') === 'users')>
                            <label class="form-check-label" for="aud-users">Des comptes choisis dans la liste</label>
                        </div>
                        <div class="ms-4 mt-2 push-users" id="push-users">
                            @if ($accounts->isEmpty())
                                <p class="small text-muted mb-0">Aucun compte n'a encore activé les notifications.</p>
                            @else
                                <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                                    <label for="push-users-filter" class="visually-hidden">Rechercher un compte</label>
                                    <input type="search" id="push-users-filter" class="form-control form-control-sm" style="max-width: 16rem;" placeholder="Rechercher un nom, un nageur…">
                                    <span class="small text-muted"><strong id="push-users-count">{{ count(old('users', [])) }}</strong> coché(s)</span>
                                    <button type="button" class="btn btn-sm btn-link p-0" id="push-users-none">Tout décocher</button>
                                </div>
                                <ul class="list-unstyled mb-0 push-users-list">
                                    @foreach ($accounts as $a)
                                        @php $nom = trim($a->first_name . ' ' . $a->last_name) ?: $a->name; $nageurs = $a->planningSwimmers->pluck('first_name')->implode(', '); @endphp
                                        <li data-search="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($nom . ' ' . $nageurs . ' ' . $a->role?->name)) }}">
                                            <div class="form-check mb-0">
                                                <input class="form-check-input push-user" type="checkbox" name="users[]" value="{{ $a->id }}" id="u-{{ $a->id }}" @checked(in_array($a->id, old('users', [])))>
                                                <label class="form-check-label" for="u-{{ $a->id }}">
                                                    {{ $nom }}
                                                    <span class="small text-muted">· {{ $a->role?->name ?? 'Sans rôle' }}@if ($nageurs) · nageur(s) : {{ $nageurs }}@endif · {{ $a->push_subscriptions_count }} téléphone(s)</span>
                                                </label>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </fieldset>

                    <button class="btn btn-dark" onclick="return confirm('Envoyer cette notification maintenant ?')">
                        <i class="fas fa-paper-plane me-2" aria-hidden="true"></i>Envoyer
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3">Dernières notifications envoyées</h2>
                    @forelse ($history as $h)
                        <div class="border-bottom pb-2 mb-2">
                            <div class="d-flex justify-content-between gap-2">
                                <strong class="small">{{ $h->title }}</strong>
                                <span class="small text-muted text-nowrap">{{ $h->created_at->timezone('Europe/Paris')->format('d/m H:i') }}</span>
                            </div>
                            <div class="small">{{ $h->body }}</div>
                            <div class="small text-muted">
                                {{ $categories[$h->category] ?? $h->category }} ·
                                {{ $h->user_ids ? count($h->user_ids) . ' compte(s) choisi(s)' : ($h->group_ids ? $groups->whereIn('id', $h->group_ids)->pluck('name')->implode(', ') : 'Tous') }} ·
                                {{ $h->recipients }} compte(s), {{ $h->devices }} téléphone(s)
                                @if ($h->author) · {{ $h->author->first_name ?: $h->author->name }} @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Aucune notification envoyée pour le moment.</p>
                    @endforelse
                </div>
            </div>
            <p class="small text-muted mt-3">
                Envois automatiques : nouveau message, convocation à une compétition, rappel des séances du lendemain et
                des convocations sans réponse (chaque soir à 18 h 30).
            </p>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .push-users-list { max-height: 18rem; overflow-y: auto; border: 1px solid #e3e8ec; border-radius: 8px; padding: .4rem .6rem; background: #fff; }
    .push-users-list li { padding: .2rem 0; border-bottom: 1px solid #f1f3f5; }
    .push-users-list li:last-child { border-bottom: 0; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var list = document.getElementById('push-users');
    if (!list) { return; }
    var filter = document.getElementById('push-users-filter');
    var count = document.getElementById('push-users-count');
    var radio = document.getElementById('aud-users');
    function norm(t) { return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
    function refresh() { if (count) { count.textContent = list.querySelectorAll('.push-user:checked').length; } }
    if (filter) {
        filter.addEventListener('input', function () {
            var q = norm(filter.value.trim());
            list.querySelectorAll('li[data-search]').forEach(function (li) { li.hidden = q !== '' && li.dataset.search.indexOf(q) === -1; });
        });
    }
    list.addEventListener('change', function (e) {
        if (e.target.classList.contains('push-user')) { radio.checked = true; refresh(); }
    });
    var none = document.getElementById('push-users-none');
    if (none) { none.addEventListener('click', function () { list.querySelectorAll('.push-user:checked').forEach(function (c) { c.checked = false; }); refresh(); }); }
    // Cocher un groupe choisit l'option « groupes »
    document.querySelectorAll('#push-groups input').forEach(function (c) { c.addEventListener('change', function () { document.getElementById('aud-groups').checked = true; }); });
})();
</script>
@endpush
