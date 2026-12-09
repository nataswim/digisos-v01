@extends($area === 'admin' ? 'layouts.admin' : 'layouts.coach')

@section('title', 'Envoyer une notification')

@section('content')
@php
    $withApp = $accounts->where('push_subscriptions_count', '>', 0);
    $chosen = array_map('intval', old('users', $preselected));
    $audience = old('audience', $preselected ? 'users' : 'all');
    // Comptes cochés d'avance sans l'application : on montre toute la liste
    $onlyApp = ! $accounts->whereIn('id', $chosen)->contains(fn ($a) => $a->push_subscriptions_count === 0);
@endphp
<div class="container-lg">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Envoyer une notification</h1>
            <p class="text-muted mb-0">Sur les téléphones qui ont l'application et les notifications, et dans « Mes notifications » de chaque compte visé.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 push-stats">
            <span><strong>{{ $stats['accounts'] }}</strong> compte(s) avec l'application</span>
            <span><strong>{{ $stats['devices'] }}</strong> téléphone(s)</span>
            <span><strong>{{ $stats['guests'] }}</strong> sans compte</span>
        </div>
    </div>

    @unless ($configured)
        <div class="alert alert-warning">
            Les notifications ne sont pas encore configurées sur le serveur (clés <code>VAPID</code> absentes du fichier .env) : seuls « Mes notifications » seront remplis.
        </div>
    @endunless

    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('push.broadcast.store') }}" id="push-form">
        @csrf
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3"><h2 class="h6 fw-bold mb-0"><i class="fas fa-pen me-2 text-primary" aria-hidden="true"></i>Le message</h2></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="category">Type</label>
                            <select name="category" id="category" class="form-select">
                                @foreach ($categories as $key => $label)
                                    <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Chaque famille choisit les types qu'elle reçoit sur son téléphone. Les téléphones sans compte ne reçoivent que les infos du club envoyées à tous.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="title">Titre <span class="text-muted fw-normal">(80 caractères)</span></label>
                            <input name="title" id="title" class="form-control" maxlength="80" required value="{{ old('title') }}" placeholder="Ex. : Séance annulée ce soir">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="body">Message <span class="text-muted fw-normal">(<span id="body-count">{{ mb_strlen(old('body', '')) }}</span>/240)</span></label>
                            <textarea name="body" id="body" class="form-control" rows="3" maxlength="240" required placeholder="Ex. : La piscine est fermée (panne). Pas d'entraînement pour les groupes Avenirs et Jeunes ce mardi.">{{ old('body') }}</textarea>
                        </div>
                        <div class="mb-1">
                            <label class="form-label fw-semibold" for="url">Page ouverte au toucher <span class="text-muted fw-normal">(facultatif)</span></label>
                            <input name="url" id="url" class="form-control" value="{{ old('url') }}" placeholder="/groupes-et-horaires">
                            <div class="form-text">Sans lien : horaires pour une séance, accueil du site pour une information.</div>
                        </div>
                        @if ($quickLinks)
                            <div class="push-quick mt-2" aria-label="Liens rapides">
                                <span class="small text-muted me-1">Liens rapides :</span>
                                @foreach ($quickLinks as $label => $path)
                                    <button type="button" class="btn btn-sm btn-outline-secondary push-quick-link" data-url="{{ $path }}">{{ $label }}</button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-header bg-white py-3"><h2 class="h6 fw-bold mb-0"><i class="fas fa-users me-2 text-primary" aria-hidden="true"></i>Destinataires</h2></div>
                    <div class="card-body">
                        <fieldset>
                            <legend class="visually-hidden">Destinataires</legend>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="audience" id="aud-all" value="all" @checked($audience === 'all')>
                                <label class="form-check-label" for="aud-all">Tous les comptes du club <span class="text-muted small">(+ les {{ $stats['guests'] }} téléphone(s) sans compte pour une info du club)</span></label>
                            </div>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="radio" name="audience" id="aud-groups" value="groups" @checked($audience === 'groups')>
                                <label class="form-check-label" for="aud-groups">Les familles de certains groupes</label>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mt-2 ms-4 mb-2" id="push-groups">
                                @foreach ($groups as $g)
                                    <input type="checkbox" class="btn-check" name="groups[]" value="{{ $g->id }}" id="g-{{ $g->id }}" @checked(in_array($g->id, old('groups', [])))>
                                    <label class="btn btn-sm btn-outline-dark" for="g-{{ $g->id }}">{{ $g->name }}</label>
                                @endforeach
                            </div>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="radio" name="audience" id="aud-users" value="users" @checked($audience === 'users')>
                                <label class="form-check-label" for="aud-users">Des comptes choisis : <strong>{{ $withApp->count() }}</strong> membre(s) ont l'application</label>
                            </div>
                            <div class="ms-4 mt-2" id="push-users">
                                <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                                    <label for="push-users-filter" class="visually-hidden">Rechercher un compte</label>
                                    <input type="search" id="push-users-filter" class="form-control form-control-sm" style="max-width: 15rem;" placeholder="Rechercher un nom, un nageur…">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="push-only-app" @checked($onlyApp)>
                                        <label class="form-check-label small" for="push-only-app">Seulement ceux qui ont l'application</label>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2 align-items-center mb-2 small">
                                    <span class="text-muted"><strong id="push-users-count">{{ count($chosen) }}</strong> coché(s)</span>
                                    <button type="button" class="btn btn-sm btn-link p-0" id="push-users-all">Tout cocher (affichés)</button>
                                    <button type="button" class="btn btn-sm btn-link p-0" id="push-users-none">Aucun</button>
                                </div>
                                <ul class="list-unstyled mb-0 push-users-list">
                                    @foreach ($accounts as $a)
                                        @php $nom = trim($a->first_name . ' ' . $a->last_name) ?: $a->name; $nageurs = $a->planningSwimmers->pluck('first_name')->implode(', '); @endphp
                                        <li data-search="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($nom . ' ' . $nageurs . ' ' . $a->role?->name . ' ' . $a->email)) }}" data-app="{{ $a->push_subscriptions_count ? 1 : 0 }}" @if ($onlyApp && ! $a->push_subscriptions_count) hidden @endif>
                                            <div class="form-check mb-0">
                                                <input class="form-check-input push-user" type="checkbox" name="users[]" value="{{ $a->id }}" id="u-{{ $a->id }}" @checked(in_array($a->id, $chosen, true))>
                                                <label class="form-check-label" for="u-{{ $a->id }}">
                                                    {{ $nom }}
                                                    @if ($a->push_subscriptions_count)
                                                        <span class="badge text-bg-success ms-1"><i class="fas fa-mobile-screen me-1" aria-hidden="true"></i>{{ $a->push_subscriptions_count }}</span>
                                                    @else
                                                        <span class="badge text-bg-light border ms-1" title="Pas de téléphone abonné : la notification sera seulement dans « Mes notifications »">sans l'appli</span>
                                                    @endif
                                                    <span class="small text-muted">· {{ $a->role?->name ?? 'Sans rôle' }}@if ($nageurs) · nageur(s) : {{ $nageurs }}@endif</span>
                                                </label>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </fieldset>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                {{-- Aperçu du téléphone --}}
                <div class="card border-0 shadow-sm push-preview-card">
                    <div class="card-body">
                        <div class="small text-muted mb-2">Aperçu sur le téléphone</div>
                        <div class="push-preview" aria-hidden="true">
                            <img src="{{ asset('images/pwa/icon-192.png') }}" alt="" width="40" height="40">
                            <div class="push-preview-text">
                                <div class="push-preview-head"><span>CNBB</span><span>maintenant</span></div>
                                <strong id="pv-title">Titre de la notification</strong>
                                <span id="pv-body">Le message apparaît ici.</span>
                            </div>
                        </div>
                        <div class="small text-muted mt-2" id="pv-url"></div>

                        <div class="d-grid gap-2 mt-3">
                            <button type="submit" class="btn btn-dark btn-lg" onclick="return confirm('Envoyer cette notification maintenant ?')">
                                <i class="fas fa-paper-plane me-2" aria-hidden="true"></i>Envoyer
                            </button>
                            <button type="submit" class="btn btn-outline-primary" formaction="{{ route('push.broadcast.test') }}">
                                <i class="fas fa-mobile-screen me-2" aria-hidden="true"></i>Tester sur mes téléphones ({{ $stats['myDevices'] }})
                            </button>
                            <div class="form-text text-center">L'essai part seulement sur vos téléphones, sans historique.</div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-body">
                        <h2 class="h6 fw-bold mb-3">Dernières notifications envoyées</h2>
                        @forelse ($history as $h)
                            @php $recues = ($h->sent || $h->failed) ? $h->sent : $h->devices; @endphp
                            <div class="border-bottom pb-2 mb-2">
                                <div class="d-flex justify-content-between gap-2">
                                    <strong class="small">{{ $h->title }}</strong>
                                    <span class="small text-muted text-nowrap">{{ $h->created_at->timezone('Europe/Paris')->format('d/m H:i') }}</span>
                                </div>
                                <div class="small">{{ $h->body }}</div>
                                <div class="small text-muted">
                                    {{ $categories[$h->category] ?? $h->category }} ·
                                    {{ $h->user_ids ? count($h->user_ids) . ' compte(s) choisi(s)' : ($h->group_ids ? $groups->whereIn('id', $h->group_ids)->pluck('name')->implode(', ') : 'Tous') }}
                                    @if ($h->author) · {{ $h->author->first_name ?: $h->author->name }} @endif
                                </div>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    <span class="badge text-bg-success" title="Notifications reçues par les téléphones">{{ $recues }} reçue(s)</span>
                                    @if ($h->failed)<span class="badge text-bg-danger" title="Téléphones injoignables">{{ $h->failed }} échec(s)</span>@endif
                                    <span class="badge text-bg-light border" title="Comptes visés, avec la notification dans « Mes notifications »">{{ $h->recipients }} compte(s)</span>
                                    @if ($h->guests)<span class="badge text-bg-light border">{{ $h->guests }} sans compte</span>@endif
                                </div>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">Aucune notification envoyée pour le moment.</p>
                        @endforelse
                    </div>
                </div>
                <p class="small text-muted mt-3">
                    Envois automatiques : nouveau message, convocation à une compétition, rappel des séances du lendemain,
                    des convocations sans réponse et du covoiturage (chaque soir à 18 h 30).
                </p>
            </div>
        </div>
    </form>
</div>
@endsection

@push('styles')
<style>
    .push-stats span { background: #fff; border-radius: 999px; padding: .3rem .8rem; font-size: .85rem; box-shadow: 0 1px 4px rgb(0 0 0 / 8%); }
    .push-users-list { max-height: 20rem; overflow-y: auto; border: 1px solid #e3e8ec; border-radius: 8px; padding: .4rem .6rem; background: #fff; }
    .push-users-list li { padding: .25rem 0; border-bottom: 1px solid #f1f3f5; }
    .push-users-list li:last-child { border-bottom: 0; }
    .push-quick { display: flex; flex-wrap: wrap; gap: .35rem; align-items: center; }
    .push-quick-link { font-size: .78rem; padding: .15rem .55rem; border-radius: 999px; }
    @media (min-width: 992px) { .push-preview-card { position: sticky; top: 1rem; } }
    .push-preview { display: flex; gap: .7rem; align-items: flex-start; background: #f3f4f6; border-radius: 18px; padding: .8rem .9rem; box-shadow: inset 0 0 0 1px #e5e7eb; }
    .push-preview img { border-radius: 10px; flex: none; }
    .push-preview-text { min-width: 0; flex: 1; display: flex; flex-direction: column; }
    .push-preview-head { display: flex; justify-content: space-between; font-size: .72rem; color: #6b7280; text-transform: uppercase; letter-spacing: .03em; }
    .push-preview-text strong { font-size: .95rem; overflow-wrap: anywhere; }
    .push-preview-text span#pv-body { font-size: .88rem; color: #374151; overflow-wrap: anywhere; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    // Aperçu en direct
    var title = document.getElementById('title'), body = document.getElementById('body'), url = document.getElementById('url');
    var pvTitle = document.getElementById('pv-title'), pvBody = document.getElementById('pv-body'), pvUrl = document.getElementById('pv-url');
    var count = document.getElementById('body-count'), category = document.getElementById('category');
    function preview() {
        pvTitle.textContent = title.value.trim() || 'Titre de la notification';
        pvBody.textContent = body.value.trim() || 'Le message apparaît ici.';
        count.textContent = body.value.length;
        pvUrl.textContent = 'Au toucher : ' + (url.value.trim() || (category.value === 'horaires' ? '/groupes-et-horaires' : 'accueil du site'));
    }
    [title, body, url].forEach(function (el) { el.addEventListener('input', preview); });
    category.addEventListener('change', preview);
    preview();

    // Liens rapides
    document.querySelectorAll('.push-quick-link').forEach(function (b) {
        b.addEventListener('click', function () { url.value = b.dataset.url; preview(); url.focus(); });
    });

    // Liste des comptes
    var list = document.getElementById('push-users');
    var filter = document.getElementById('push-users-filter');
    var onlyApp = document.getElementById('push-only-app');
    var counter = document.getElementById('push-users-count');
    var radio = document.getElementById('aud-users');
    function norm(t) { return t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
    function refresh() { counter.textContent = list.querySelectorAll('.push-user:checked').length; }
    function apply() {
        var q = norm(filter.value.trim());
        list.querySelectorAll('li[data-search]').forEach(function (li) {
            li.hidden = (q !== '' && li.dataset.search.indexOf(q) === -1) || (onlyApp.checked && li.dataset.app !== '1');
        });
    }
    filter.addEventListener('input', apply);
    onlyApp.addEventListener('change', apply);
    list.addEventListener('change', function (e) { if (e.target.classList.contains('push-user')) { radio.checked = true; refresh(); } });
    document.getElementById('push-users-all').addEventListener('click', function () {
        list.querySelectorAll('li[data-search]:not([hidden]) .push-user').forEach(function (c) { c.checked = true; });
        radio.checked = true; refresh();
    });
    document.getElementById('push-users-none').addEventListener('click', function () {
        list.querySelectorAll('.push-user:checked').forEach(function (c) { c.checked = false; }); refresh();
    });
    // Cocher un groupe choisit l'option « groupes »
    document.querySelectorAll('#push-groups input').forEach(function (c) { c.addEventListener('change', function () { document.getElementById('aud-groups').checked = true; }); });
})();
</script>
@endpush
