@extends('layouts.member')

@section('title', 'Mon espace adhérent')

@section('content')

<div class="container-lg py-5">

    {{-- En-tête --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h2 fw-bold mb-1">Bonjour {{ $user->first_name ?: $user->name }}</h1>
            <p class="text-muted mb-0">Bienvenue dans votre espace adhérent.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('user.profile.edit') }}" class="btn btn-outline-primary">
                <i class="fas fa-user-edit me-2" aria-hidden="true"></i>Mon profil
            </a>
        </div>
    </div>

    @include('user.partials.app-block')

    <x-member.styles />
    @push('styles')
    <style>
        /* Préfixe .espace--shell .card : passe devant le style des cartes du cadre (espace-shell.css) */
        /* Cartes convocations et présences : jaune du club, coin bleu, coins arrondis en diagonale */
        .espace--shell .card.convoc-card { border: 0 !important; overflow: hidden; border-radius: 15px 0 15px 0 !important; box-shadow: 0 5px 6px 4px rgba(0, 0, 0, .05) !important; }
        .espace--shell .card.convoc-card > .convoc-head { background-image: linear-gradient(129deg, #f9be38 85%, #2f80b8 0) !important; color: #1c2111; border-bottom: 0 !important; border-radius: 15px 0 0 0 !important; }
        .espace--shell .card.convoc-card .convoc-head h2, .espace--shell .card.convoc-card .convoc-head .h5, .espace--shell .card.convoc-card .convoc-head a { color: #1c2111 !important; }
        .espace .convoc-head .convoc-link { color: #1c2111 !important; text-decoration: underline; font-weight: 600; }
        /* Le texte reste sur le jaune : marge à droite pour le coin bleu */
        .espace--shell .card.convoc-card > .convoc-head { padding-right: calc(15% + 4.5rem) !important; }
        /* Réponse attendue à une convocation : repère rouge pour garder l'urgence */
        .espace--shell .card.convoc-card.is-urgent { box-shadow: inset 5px 0 0 #d62839, 0 5px 6px 4px rgba(0, 0, 0, .05) !important; }
        .convoc-icon { display: inline-flex; width: 2rem; height: 2rem; align-items: center; justify-content: center; border-radius: 50%; background: #1c2111; color: #f9be38; }
        .convoc-icon i { animation: convoc-tourne 2.4s linear infinite; }
        @keyframes convoc-tourne { from { transform: rotateY(0deg); } to { transform: rotateY(360deg); } }
        @media (prefers-reduced-motion: reduce) { .convoc-icon i { animation: none; } }
    </style>
    @endpush

    {{-- Compétitions auxquelles les nageurs du compte sont convoqués : en haut, en rouge, icône qui tourne --}}
    @if ($swimmers->isNotEmpty())
        @php $aRepondre = $convocations->where('status', 'convoque')->count(); @endphp
        <section class="card border-0 shadow-sm mb-4 convoc-card {{ $aRepondre ? 'is-urgent' : '' }}" aria-labelledby="mes-convocations">
            <div class="card-header convoc-head p-3 p-md-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 id="mes-convocations" class="h5 fw-bold mb-0">
                    <span class="convoc-icon me-2" aria-hidden="true"><i class="fas fa-trophy"></i></span>Mes convocations
                    @if ($aRepondre)
                        <span class="badge rounded-pill bg-danger text-white ms-2">{{ $aRepondre }} à répondre</span>
                    @endif
                </h2>
                <a href="{{ route('user.competitions.index') }}" class="small convoc-link">Toutes mes compétitions</a>
            </div>
            <ul class="list-group list-group-flush">
                @forelse ($convocations as $convocation)
                    @php $competition = $convocation->competition; @endphp
                    <li class="list-group-item p-3 p-md-4">
                        <div class="member-convoc">
                            <div class="member-convoc-main">
                                <span class="member-convoc-date" aria-hidden="true">
                                    <strong>{{ $competition->starts_on->format('d') }}</strong>{{ $competition->starts_on->locale('fr')->isoFormat('MMM') }}
                                </span>
                                <div class="min-w-0">
                                    <p class="fw-bold mb-1">{{ $competition->title }}</p>
                                    <p class="small text-muted mb-1">
                                        {{ $competition->date_range }} · {{ $competition->city }}
                                        @if ($swimmers->count() > 1) · <strong class="text-body">{{ $convocation->swimmer->first_name }}</strong>@endif
                                    </p>
                                    @if ($convocation->entries->isNotEmpty())
                                        <p class="small mb-0">{{ $convocation->sorted_entries->map(fn ($e) => $e->event?->label)->filter()->implode(' · ') }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="text-md-end">
                                <span class="badge {{ $convocation->status_badge }}"><i class="fas {{ $convocation->status_icon }} me-1" aria-hidden="true"></i>{{ $convocation->status_label }}</span>
                                @if ($convocation->canBeAnsweredByFamily())
                                    <a href="{{ route('user.competitions.index') }}#convocation-{{ $convocation->id }}" class="btn btn-sm btn-primary ms-2">
                                        {{ $convocation->status === 'convoque' ? 'Répondre' : 'Modifier ma réponse' }}
                                    </a>
                                @endif
                                @if ($convocation->status === 'convoque' && $competition->response_deadline)
                                    <p class="small text-muted mb-0 mt-1">avant le {{ $competition->response_deadline->locale('fr')->isoFormat('D MMMM') }}</p>
                                @endif
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="list-group-item p-4 text-muted">Aucune convocation en cours. Les prochaines compétitions sont dans le <a href="{{ route('competitions.index') }}">calendrier</a>.</li>
                @endforelse
            </ul>
        </section>
    @endif

    {{-- Mes présences / absences : juste sous les convocations, même style (jaune du club) --}}
    @if ($swimmers->isNotEmpty())
        <section class="card border-0 shadow-sm mb-4 convoc-card pres-card" aria-labelledby="mes-presences-card">
            <div class="card-header convoc-head p-3 p-md-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 id="mes-presences-card" class="h5 fw-bold mb-0">
                    <span class="convoc-icon me-2" aria-hidden="true"><i class="fas fa-calendar-check"></i></span>
                    <a href="{{ route('user.presence-intents.index') }}" class="text-decoration-none">Mes présences / absences</a>
                </h2>
                <a href="{{ route('user.presence-intents.index') }}" class="convoc-link small">Les 4 prochaines semaines</a>
            </div>
            <div class="card-body p-3 p-md-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <p class="mb-0">
                    <a href="{{ route('user.presence-intents.index') }}" class="text-body">Prévenez les coachs : présent ou absent aux prochaines séances.</a>
                    @if ($unanswered)<span class="badge text-bg-warning ms-1">{{ $unanswered }} séance(s) sans réponse cette semaine</span>@endif
                </p>
                <a href="{{ route('user.presence-intents.index') }}" class="btn btn-dark"><i class="fas fa-pen-to-square me-2" aria-hidden="true"></i>Indiquer mes présences</a>
            </div>
        </section>
    @endif

    {{-- Messages non lus (module Messagerie) --}}
    @if (! $user->hasRole('visitor'))
        @include('messages._dashboard', ['index' => 'user.messages.index', 'show' => 'user.messages.show'])
    @endif

    {{-- Bénévole du comité directeur : accès à l'espace comité --}}
    @include('committee._member-banner')

    {{-- Prochain entraînement de chaque nageur : annoncer sa présence ou son absence --}}
    @if ($nextTrainings->isNotEmpty())
        <section class="card border-0 shadow-sm mb-4" aria-labelledby="prochains-entrainements">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 id="prochains-entrainements" class="h5 fw-bold mb-0"><i class="fas fa-calendar-check text-primary me-2" aria-hidden="true"></i>Prochain entraînement</h2>
                    <a href="{{ route('user.presence-intents.index') }}" class="btn btn-sm btn-outline-primary">Les 4 prochaines semaines</a>
                </div>
                <ul class="pi-list">
                    @foreach ($nextTrainings as $swimmerId => $row)
                        @php $nageur = $swimmers->firstWhere('id', $swimmerId); @endphp
                        @if ($swimmers->where('is_active', true)->count() > 1)
                            <li class="small fw-semibold text-muted mb-1">{{ $nageur->first_name }}</li>
                        @endif
                        @include('user.presence-intents._session', ['swimmer' => $nageur, 'row' => $row, 'reasons' => \App\Models\PresenceIntent::REASONS])
                    @endforeach
                </ul>
                <p class="small text-muted mb-0 mt-2">Sans réponse, votre nageur est attendu. Prévenez surtout en cas d'absence.</p>
            </div>
        </section>
        @push('styles')
            @include('user.presence-intents._styles')
        @endpush
    @endif

    {{-- Nageurs rattachés au compte : photo, groupe et créneaux, licence, fiche adhérent --}}
    @if ($swimmers->isNotEmpty())
        <section class="mb-4" aria-labelledby="mes-nageurs">
            <h2 id="mes-nageurs" class="visually-hidden">{{ $swimmers->count() > 1 ? 'Mes nageurs' : 'Ma fiche nageur' }}</h2>
            @foreach ($swimmers as $nageur)
                <article class="card border-0 shadow-sm mb-3" aria-labelledby="nageur-{{ $nageur->id }}">
                    <div class="card-body p-4">
                        <div class="member-card mb-3">
                            <x-member.avatar :swimmer="$nageur" size="lg" />
                            <div>
                                <h3 id="nageur-{{ $nageur->id }}" class="h4 fw-bold mb-2">{{ $nageur->full_name }}</h3>
                                <dl>
                                    <dt>Groupe</dt>
                                    <dd>
                                        @forelse ($nageur->groups as $groupe)
                                            <a href="{{ route('schedule') }}#groupe-{{ $groupe->slug }}" class="member-group text-decoration-none" style="background: {{ $groupe->background_color }}; color: {{ $groupe->text_color }}" title="Voir les horaires du groupe {{ $groupe->name }}">{{ $groupe->name }}</a>
                                        @empty
                                            <span class="text-muted">non renseigné</span>
                                        @endforelse
                                    </dd>
                                    @if ($nageur->birth_year)
                                        <dt>Année de naissance</dt>
                                        <dd>{{ $nageur->birth_year }}</dd>
                                    @endif
                                    <dt>Licence FFN</dt>
                                    <dd>{{ $nageur->license_label ?: 'non renseignée' }}</dd>
                                </dl>
                            </div>
                        </div>

                        <div class="row g-4">
                            {{-- Créneaux d'entraînement du ou des groupes --}}
                            <div class="col-12">
                                <h3 class="h6 fw-bold mb-2"><i class="fas fa-calendar-week text-primary me-2" aria-hidden="true"></i>Entraînements</h3>
                                @forelse ($nageur->groups as $groupe)
                                    @php
                                        $scolaire = $groupe->slots->where('period', 'scolaire');
                                        $vacances = $groupe->slots->where('period', 'vacances');
                                    @endphp
                                    <div class="member-slots mb-3">
                                        <p class="small fw-semibold mb-1">{{ $groupe->name }} <span class="text-muted fw-normal">· période scolaire</span></p>
                                        @if ($scolaire->isNotEmpty())
                                            <ul class="list-unstyled mb-1">
                                                @foreach ($scolaire as $creneau)
                                                    <li><strong>{{ $creneau->day_name }}</strong> {{ $creneau->time_range }}@if ($creneau->location) <span class="text-muted">· {{ $creneau->location }}</span>@endif</li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <p class="small text-muted mb-1">Pas de créneau publié pour l'instant.</p>
                                        @endif
                                        <p class="small mb-0">
                                            <a href="{{ route('schedule') }}#groupe-{{ $groupe->slug }}">Horaires du groupe</a>
                                            @if ($vacances->isNotEmpty()) · <a href="{{ route('schedule', ['periode' => 'vacances']) }}#groupe-{{ $groupe->slug }}">vacances scolaires ({{ $vacances->count() }} créneau{{ $vacances->count() > 1 ? 'x' : '' }})</a>@endif
                                        </p>
                                    </div>
                                @empty
                                    <p class="small text-muted mb-1">Aucun groupe pour l'instant. <a href="{{ route('schedule') }}">Voir tous les groupes et horaires</a>.</p>
                                @endforelse
                            </div>

                        </div>
                    </div>
                </article>
            @endforeach

        </section>
    @endif

    {{-- Statut du compte --}}
    @include('layouts.partials.espace-accueil-statut', [
        'icon' => 'fa-user-check',
        'variante' => 'membre',
        'titre' => 'Vous êtes membre du club.',
        'texte' => 'Votre compte est validé : vous avez accès aux contenus réservés aux adhérents, à votre fiche et aux convocations de vos nageurs.',
    ])

    {{-- Mon espace : dans l'ordre des usages --}}
    @include('layouts.partials.espace-accueil-tuiles', ['titre' => 'Mon espace', 'tuiles' => [
        ['icon' => 'fa-circle-question', 'titre' => 'Demande d\'information', 'texte' => 'Une question ? Écrivez à l\'équipe du club.', 'route' => 'user.messages.create',
            'params' => ['sujet' => "Demande d'information"], 'accent' => true],
        ['icon' => 'fa-chart-column', 'titre' => 'Mes statistiques', 'texte' => 'Présences par mois, compétitions, accompagnements.', 'route' => 'user.presence.index'],
        ['icon' => 'fa-trophy', 'titre' => 'Mes compétitions', 'texte' => 'Les convocations de vos nageurs et vos réponses.', 'route' => 'user.competitions.index'],
        ['icon' => 'fa-person-swimming', 'titre' => 'Mes entraînements', 'texte' => 'Le calendrier des séances, par semaine ou par mois.', 'route' => 'user.training.index'],
        ['icon' => 'fa-list-check', 'titre' => 'Mes séances', 'texte' => 'La liste des séances à faire, dont les séances individuelles.', 'route' => 'user.sessions.index',
            'badge' => $sessionsToDo ? $sessionsToDo . ' à faire' : null],
        ['icon' => 'fa-stopwatch', 'titre' => 'Mes performances', 'texte' => 'Meilleurs temps et progression.', 'route' => 'user.performances.index'],
        ['icon' => 'fa-lightbulb', 'titre' => 'Mes suggestions', 'texte' => 'Proposez une idée pour améliorer le club.', 'route' => 'user.suggestions.index',
            'badge' => $suggestionReplies ? $suggestionReplies . ' nouvelle(s) réponse(s)' : null],
        ['icon' => 'fa-file-pdf', 'titre' => 'Mes documents', 'texte' => 'Attestations d\'adhésion et de paiement, dossier.', 'route' => 'user.documents.index'],
        ['icon' => 'fa-calendar-plus', 'titre' => 'Mon agenda', 'texte' => 'Entraînements et compétitions dans l\'agenda du téléphone.', 'route' => 'user.agenda.show'],
        ['icon' => 'fa-id-card', 'titre' => 'Ma fiche', 'texte' => 'Votre fiche adhérent.', 'route' => 'user.user-profile.show'],
        ['icon' => 'fa-user-edit', 'titre' => 'Mon profil', 'texte' => 'Vos coordonnées et votre mot de passe.', 'route' => 'user.profile.edit'],
    ]])

    {{-- Comment utiliser l'application : juste après « Mon espace » --}}
    @include('guides._block', ['guide' => \App\Support\AppGuides::member(), 'url' => route('user.guide'), 'max' => 6])

    {{-- Le club --}}
    @include('layouts.partials.espace-accueil-tuiles', ['titre' => 'Le club', 'tuiles' => [
        ['icon' => 'fa-handshake', 'titre' => 'Nos partenaires', 'texte' => 'Les entreprises et collectivités qui soutiennent le club.', 'route' => 'partners.index'],
        ['icon' => 'fa-hand-holding-heart', 'titre' => 'Devenir mécène', 'texte' => "Soutenez le club et bénéficiez d'une réduction d'impôt.", 'route' => 'support.mecenat'],
        ['icon' => 'fa-heart', 'titre' => 'Faire un don', 'texte' => 'Un don par chèque ou par virement, avec reçu fiscal.', 'route' => 'support.donation'],
        ['icon' => 'fa-calendar-alt', 'titre' => 'Calendrier', 'texte' => 'Les compétitions et événements à venir.', 'route' => 'competitions.index'],
    ]])

    {{-- 4 derniers articles et fiches (y compris ceux réservés aux adhérents) ; pas les pages --}}
    @include('layouts.partials.espace-accueil-contenus', ['sansPages' => true])

    {{-- Fiches adhérent de la saison : en bas de page (nageurs du compte, puis adultes / bénévoles sans nageur) --}}
    @php $fiches = $swimmers->map(fn ($n) => $memberFor[$n->id] ?? null)->filter()->concat($otherMembers)->unique('id'); @endphp
    @if ($fiches->isNotEmpty())
        <section class="mt-5" aria-labelledby="fiches-adherent">
            <h2 id="fiches-adherent" class="h4 fw-bold mb-3">Fiche adhérent · saison {{ $season }}</h2>
            <div class="row g-3">
                @foreach ($fiches as $adherent)
                    <div class="col-lg-6">
                        <article class="card border-0 shadow-sm h-100" aria-labelledby="adherent-{{ $adherent->id }}">
                            <div class="card-body p-4">
                                <h3 id="adherent-{{ $adherent->id }}" class="h5 fw-bold mb-3">{{ $adherent->full_name }}</h3>
                                @include('user.partials.member-file', ['member' => $adherent, 'season' => $season])
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
