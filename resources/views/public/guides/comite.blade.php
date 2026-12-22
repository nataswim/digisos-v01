@extends('layouts.public')

@section('title', 'Guide d\'utilisation : bénévoles du comité directeur')
@section('meta_description', 'Guide pas à pas de l\'espace comité directeur du CNBB pour les bénévoles : accès, tableau de bord, réunions, votes, projets, trésorerie (dépenses, recettes, devis), documents. Questions fréquentes.')

@section('content')
@php
    $r = fn (string $name) => Route::has($name) ? route($name) : '#';
    $membre = auth()->user()?->canViewCommittee() ?? false;

    $highlight = $membre ? [
        'eyebrow' => 'Membre du comité', 'icon' => 'fa-book-open',
        'title' => 'Vous êtes membre du comité : le mode d\'emploi détaillé vous attend dans votre espace',
        'text' => 'Ce guide présente l\'essentiel. Le **mode d\'emploi complet**, avec un lien vers chaque page, est réservé aux membres du comité.',
        'points' => [],
        'buttons' => [
            ['Mode d\'emploi détaillé', $r('committee.guide'), 'fa-book-open', 'yellow'],
            ['Espace comité directeur', $r('committee.dashboard'), 'fa-landmark', 'ghost'],
        ],
    ] : null;

    $sections = [
        ['id' => 'acces', 'icon' => 'fa-key', 'color' => '#24679a', 'title' => 'Accéder à l\'espace du comité',
            'intro' => 'L\'espace comité directeur est **réservé aux bénévoles élus ou désignés** du comité et aux administrateurs du site.',
            'steps' => [
                ['Créez votre compte personnel', 'Si vous n\'en avez pas, créez un compte sur le site avec votre adresse e-mail et confirmez-la.'],
                ['Demandez l\'accès', 'L\'administrateur ajoute votre compte au comité, avec votre **fonction** (président·e, trésorier·e, secrétaire, membre…). Votre rôle habituel sur le site (parent, coach…) ne change pas.'],
                ['Ouvrez l\'espace', 'Une fois connecté : menu **Comité directeur → Bilans du comité**, ou **Changer d\'espace**.'],
            ],
            'tip' => 'Installez l\'application CNBB sur votre téléphone : l\'espace du comité y est accessible en un geste.',
        ],
        ['id' => 'tableau', 'icon' => 'fa-gauge-high', 'color' => '#157a5a', 'title' => 'Le tableau de bord',
            'intro' => 'L\'espace n\'envoie pas d\'e-mail : **tout s\'affiche sur le tableau de bord**. Passez-y avant chaque réunion.',
            'steps' => [
                ['Les alertes', 'Fiche bénévole à valider, échéances proches, situations critiques, **dépenses à valider**.'],
                ['Votre travail', 'La prochaine réunion (et votre réponse), les votes à faire, vos actions.'],
                ['Les chiffres de la saison', 'Adhérents, licences, compétitions, assiduité : calculés automatiquement à partir du site.'],
                ['Qui a accès', 'En bas de page : les membres et leurs droits.'],
            ],
        ],
        ['id' => 'reunions', 'icon' => 'fa-people-roof', 'color' => '#2f80b8', 'title' => 'Réunions, décisions et votes',
            'steps' => [
                ['Préparez la réunion', 'Créez-la avec la date, le lieu ou le lien visio, et l\'**ordre du jour**. Chacun indique sa présence ; un absent peut **donner son pouvoir**.'],
                ['Le quorum', 'Il est calculé automatiquement à partir des présents et des pouvoirs.'],
                ['Les décisions et les actions', 'Notez les décisions (avec les voix) et les actions à mener : qui, quoi, pour quand.'],
                ['Le compte rendu', 'Rédigez-le en brouillon, puis **validez-le**.'],
                ['Voter entre deux réunions', '**Votes en ligne** : chacun vote jusqu\'à la clôture, puis le résultat s\'inscrit au registre des décisions.'],
            ],
        ],
        ['id' => 'projets', 'icon' => 'fa-diagram-project', 'color' => '#b84d0e', 'title' => 'Projets et bénévoles',
            'steps' => [
                ['Projets', 'Organisez un événement (meeting, fête du club…) : phases, tâches avec responsable et échéance, planning des bénévoles. L\'année suivante, **dupliquez** le projet.'],
                ['Fiche bénévole', 'Votre rôle, vos missions et vos responsabilités. Complétez vos disponibilités et compétences, puis cliquez sur **J\'ai pris connaissance de mes missions**.'],
                ['Suggestions', 'Proposez une idée ou signalez une situation critique au comité ; le suivi se fait par statut et commentaires.'],
            ],
            'tip' => 'Danger pour un enfant : appelez d\'abord le **17**, le **112** ou le **119**, puis signalez à signal-sports@sports.gouv.fr.',
        ],
        ['id' => 'depenses', 'icon' => 'fa-coins', 'color' => '#7d3c98', 'title' => 'Trésorerie et documents',
            'steps' => [
                ['Ajoutez une dépense', 'Date, libellé, montant, type, catégorie et **justificatif PDF**.'],
                ['Validation', 'Un **autre membre** du comité vérifie et valide (ou refuse avec un motif), puis la dépense est marquée **payée**.'],
                ['Recettes', 'Subventions, partenaires, manifestations… : **attendue**, puis **encaissée** ; les cotisations des adhérents s\'ajoutent en un seul total.'],
                ['Devis', 'Comparez plusieurs devis pour un même besoin ; le **bureau** accepte, puis le devis devient une dépense en un clic.'],
                ['Budget et synthèse', 'Budget des dépenses, objectifs des recettes, solde de la saison et PDF pour l\'assemblée générale.'],
                ['Documents', 'Statuts, comptes rendus, conventions : rangés par dossier, privés, réservés au comité.'],
            ],
        ],
        ['id' => 'confidentialite', 'icon' => 'fa-shield-halved', 'color' => '#1c2111', 'title' => 'Confidentialité',
            'steps' => [
                ['Votre compte est personnel', 'Ne partagez jamais votre mot de passe.'],
                ['Les données des adhérents', 'Beaucoup sont mineurs : ne copiez pas les listes dans des messageries ou des fichiers personnels, limitez les impressions.'],
                ['Tout est tracé', 'Les consultations des pages sensibles et des justificatifs sont enregistrées.'],
                ['Fin de mandat', 'Transmettez vos dossiers ; l\'administrateur retire ensuite votre accès.'],
            ],
        ],
    ];

    $faq = [
        ['Je suis au comité mais je ne vois pas l\'espace.', 'Votre compte n\'a pas encore l\'accès : demandez à l\'administrateur du site de vous ajouter au comité, avec votre fonction.'],
        ['Faut-il un compte différent de mon compte parent ?', 'Non. Le même compte sert pour suivre votre enfant et pour le comité ; l\'accès au comité s\'ajoute à votre compte.'],
        ['Puis-je valider ma propre dépense ?', 'Non : une dépense est toujours validée par un autre membre du comité.'],
        ['Je ne vois pas les heures des coachs.', 'Ces pages demandent l\'« accès RH », donné par l\'administrateur.'],
        ['Les coordonnées des familles sont-elles visibles ?', 'Non. Les bilans ne montrent ni adresses, ni téléphones, ni e-mails, ni montants d\'adhésion.'],
        ['Où trouver le mode d\'emploi complet ?', 'Dans l\'espace du comité, menu **Mode d\'emploi** (réservé aux membres du comité).'],
    ];
@endphp

@include('public.guides._guide', [
    'current' => 'comite',
    'eyebrow' => 'Guide d\'utilisation',
    'title' => 'Guide des bénévoles du comité directeur',
    'lead' => 'Accès, tableau de bord, réunions, votes, projets, dépenses et documents : l\'espace du comité directeur étape par étape.',
    'highlight' => $highlight,
    'sections' => $sections,
    'faq' => $faq,
])
@endsection
