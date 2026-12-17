@extends('layouts.public')

@section('title', 'Guide d\'utilisation : coachs')
@section('meta_description', 'Guide pas à pas de l\'espace coachs du CNBB : faire l\'appel, publier les séances, convoquer aux compétitions, saisir les temps, communiquer avec les familles. Questions fréquentes.')

@section('content')
@php
    $r = fn (string $name, array $p = []) => Route::has($name) ? route($name, $p) : '#';

    $sections = [
        ['id' => 'acces', 'icon' => 'fa-right-to-bracket', 'color' => '#24679a', 'title' => 'Accéder à l\'espace coachs',
            'steps' => [
                ['Votre compte coach', 'Créez votre compte sur le site, puis demandez à l\'administrateur de lui donner le rôle **coach**.'],
                ['Connectez-vous', 'Vous arrivez sur le **tableau de bord** : séances du jour, **absences annoncées** par les familles pour les 7 prochains jours, raccourcis.'],
                ['Installez l\'application', 'Sur votre téléphone, installez l\'application CNBB : l\'appel au bord du bassin se fait très bien sur mobile.'],
            ],
            'links' => [['Espace coachs', $r('coach.dashboard')], ['Application CNBB', $r('app.install')]],
        ],
        ['id' => 'appel', 'icon' => 'fa-clipboard-check', 'color' => '#157a5a', 'title' => 'Faire l\'appel (émargement)',
            'intro' => 'L\'appel du coach est **la référence** pour l\'assiduité des nageurs.',
            'steps' => [
                ['Ouvrez « Émargement »', 'Menu **Présences → Émargement**. Les créneaux du jour s\'affichent, avec pour chacun le nombre d\'**absents annoncés** et de présences confirmées.'],
                ['Faites l\'appel', 'Touchez **Faire l\'appel** sur le créneau. Les nageurs annoncés absents sont **pré-cochés « Excusé »** avec le motif donné par la famille.'],
                ['Cochez chaque nageur', '**Présent**, **Absent** ou **Excusé**. L\'heure d\'arrivée se note seule quand vous cochez Présent le jour même ; ajoutez un commentaire si besoin.'],
                ['Enregistrez', 'Touchez **Enregistrer**. Rien n\'est pris en compte avant.'],
            ],
            'tip' => 'Séance en plus (stage, rattrapage) ? Utilisez **Séance supplémentaire**. Un nageur d\'un autre groupe ? **Ajouter un nageur hors groupe**.',
            'links' => [['Émargement', $r('coach.presence.index')], ['Assiduité', $r('coach.assiduity.index')]],
        ],
        ['id' => 'seances', 'icon' => 'fa-person-swimming', 'color' => '#2f80b8', 'title' => 'Préparer et publier les séances',
            'steps' => [
                ['Créez la séance', 'Menu **Séances** : natation, PPG, maison, fiche école de natation ou fiche divers. Vous pouvez partir d\'un créneau du planning : horaires, lieu et groupe sont pré-remplis.'],
                ['Rédigez le programme', 'Blocs et séries (distances et durées calculées automatiquement), exercices de la bibliothèque ou étapes.'],
                ['Choisissez qui la voit', 'Cochez le ou les groupes, ou les nageurs concernés.'],
                ['Publiez', '**Brouillon** pour la garder pour vous, **Publier** pour que les familles la voient dans **Mes entraînements**.'],
            ],
            'tip' => 'La semaine suivante, **dupliquez** une séance : la copie est créée en brouillon, 7 jours plus tard.',
            'links' => [['Séances de la semaine', $r('coach.training.index')]],
        ],
        ['id' => 'competitions', 'icon' => 'fa-trophy', 'color' => '#b84d0e', 'title' => 'Compétitions et convocations',
            'steps' => [
                ['Créez la compétition', 'Menu **Compétitions → Nouvelle compétition** : titre, niveau, lieu, bassin, dates et **date limite de réponse des familles**. Cochez **Publier sur le calendrier du site** quand elle est prête.'],
                ['Convoquez les nageurs', 'Dans la compétition, **Convocations → Convoquer des nageurs**. Les familles reçoivent une notification et un e-mail.'],
                ['Suivez les réponses', 'La liste **Nageurs convoqués** montre qui a répondu Présent, Absent, ou pas encore. Un rappel part automatiquement la veille de la date limite.'],
                ['Programme et déplacement', 'Ajoutez les **épreuves** et le programme, puis le **déplacement** : rendez-vous, transport, covoiturage, et le **PDF pour le jour J**.'],
            ],
            'tip' => 'Les familles ne voient les nageurs engagés et les infos pratiques que si leur nageur est convoqué.',
            'links' => [['Toutes les compétitions', $r('coach.competitions.index')], ['Nouvelle compétition', $r('coach.competitions.create')]],
        ],
        ['id' => 'performances', 'icon' => 'fa-stopwatch', 'color' => '#7d3c98', 'title' => 'Temps, records et qualifications',
            'steps' => [
                ['Saisissez les temps', 'Menu **Performances → Saisir des temps**. Depuis une compétition, la grille reprend les nageurs convoqués et leurs épreuves ; l\'écart avec le record personnel se calcule pendant la saisie. L\'import des résultats extraNat est fait par l\'administrateur.'],
                ['Records du club', 'Mettez à jour les records, ou **importez les records FFN**.'],
                ['Qualifiés', '**Nageurs qualifiés** compare les temps aux grilles de qualification.'],
            ],
            'links' => [['Performances', $r('coach.performances.index')], ['Records', $r('coach.records.index')]],
        ],
        ['id' => 'communiquer', 'icon' => 'fa-bell', 'color' => '#c27a00', 'title' => 'Communiquer avec les familles',
            'steps' => [
                ['Messages', 'Menu **Messages** : écrivez à un groupe, aux convoqués d\'une compétition ou à une famille. Les familles répondent depuis leur espace.'],
                ['Notification sur les téléphones', '**Envoyer une notification** : choisissez le type (horaires, infos du club…), écrivez un titre court et le message, puis les destinataires (tous, certains groupes ou des comptes choisis).'],
                ['Testez d\'abord', '**Tester sur mes téléphones** envoie un essai seulement sur vos appareils.'],
            ],
            'tip' => 'Séance annulée ou horaire changé : envoyez une notification de type **horaires**, elle part immédiatement.',
            'links' => [['Messages', $r('coach.messages.index')], ['Envoyer une notification', $r('push.broadcast.create')]],
        ],
        ['id' => 'suivi', 'icon' => 'fa-clipboard-list', 'color' => '#1c2111', 'title' => 'Suivi des nageurs, documents, heures et frais',
            'steps' => [
                ['Assiduité', 'Taux de présence par nageur, par groupe et par créneau, avec le résumé des annonces des familles.'],
                ['Notes de suivi', 'Notez la progression de chaque nageur (entraînement, technique, compétition, objectifs). Visibles des coachs et des administrateurs seulement ; pas de données médicales.'],
                ['Documents', 'Partagez des fichiers ou des liens entre coachs (20 Mo maximum).'],
                ['Mes heures et frais', 'Si le club suit vos heures : remplissez votre **semaine type**, vos heures et vos **frais** (km aller, aller-retour, repas, compétition concernée). Le comité voit les totaux ; une ligne remboursée est verrouillée.'],
            ],
            'links' => [['Notes de suivi', $r('coach.notes.index')], ['Documents', $r('coach.documents.index')]],
        ],
    ];

    $faq = [
        ['Je ne vois pas l\'espace coachs.', 'Votre compte n\'a pas encore le rôle coach : demandez-le à l\'administrateur du site.'],
        ['Une famille dit avoir prévenu, mais je ne vois rien.', 'Les annonces concernent les séances de créneaux des 7 prochains jours, pas les séances supplémentaires. Vérifiez aussi que le compte de la famille est bien relié au nageur.'],
        ['Un nageur annoncé absent est finalement venu.', 'Cochez **Présent** : c\'est votre appel qui compte. L\'écart apparaît dans les statistiques des annonces.'],
        ['Un nageur n\'apparaît pas dans mon groupe.', 'Vérifiez sa fiche dans **Planning → Nageurs** (groupe et statut actif), ou ajoutez-le pour la séance avec **Ajouter un nageur hors groupe**.'],
        ['Les familles ne voient pas ma séance.', 'Elle est sans doute en **brouillon**, ou aucun groupe ni nageur n\'est coché dans « Qui voit la séance ? ».'],
        ['Puis-je modifier une convocation après l\'envoi ?', 'Oui, ajoutez ou retirez des nageurs dans **Convocations**. Prévenez les familles concernées par un message.'],
    ];
@endphp

@include('public.guides._guide', [
    'current' => 'coachs',
    'eyebrow' => 'Guide d\'utilisation',
    'title' => 'Guide des coachs',
    'lead' => 'Faire l\'appel, publier les séances, convoquer aux compétitions et communiquer avec les familles : l\'espace coachs étape par étape.',
    'sections' => $sections,
    'faq' => $faq,
])
@endsection
