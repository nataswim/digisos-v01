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
                        <div class="d-flex flex-wrap gap-2 mt-2 ms-4" id="push-groups">
                            @foreach ($groups as $g)
                                <input type="checkbox" class="btn-check" name="groups[]" value="{{ $g->id }}" id="g-{{ $g->id }}" @checked(in_array($g->id, old('groups', [])))>
                                <label class="btn btn-sm btn-outline-dark" for="g-{{ $g->id }}">{{ $g->name }}</label>
                            @endforeach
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
                                {{ $h->group_ids ? $groups->whereIn('id', $h->group_ids)->pluck('name')->implode(', ') : 'Tous' }} ·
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
