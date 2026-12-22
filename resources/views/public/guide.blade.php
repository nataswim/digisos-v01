@extends('layouts.public')

@section('title', 'Guide d\'utilisation : adhérents et familles')
@section('meta_description', 'Guide pas à pas pour les adhérents et les familles du CNBB : créer son compte, installer l\'application, répondre aux convocations, annoncer ses présences aux séances. Questions fréquentes.')

@section('content')
@php
    $r = fn (string $name) => Route::has($name) ? route($name) : '#';

    $highlight = [
        'title' => 'Répondez aux convocations et annoncez vos présences avec l\'application',
        'text' => 'Les coachs organisent les compétitions et les séances à partir de **vos réponses sur le site ou l\'application**. Sans réponse, le club ne peut ni engager le nageur, ni prévoir le transport, ni préparer les groupes.',
        'points' => [
            '**Convocation à une compétition** : répondez « Présent(e) » ou « Absent(e) » dans **Mes compétitions**, avant la date limite.',
            '**Séances d\'entraînement** : signalez une absence (ou confirmez la présence) dans **Mes présences**, au plus tard avant le début de la séance.',
            '**Installez l\'application** et activez les notifications : vous recevez les convocations, le rappel des séances la veille et les changements d\'horaires.',
        ],
        'buttons' => [
            ['Mes compétitions', $r('user.competitions.index'), 'fa-trophy', 'yellow'],
            ['Mes présences', $r('user.presence-intents.index'), 'fa-calendar-check', 'yellow'],
            ['Installer l\'application', $r('app.install'), 'fa-mobile-screen', 'ghost'],
        ],
    ];

    $sections = [
        ['id' => 'compte', 'icon' => 'fa-user-plus', 'color' => '#24679a', 'title' => 'Créer votre compte et le relier à votre nageur',
            'intro' => 'Un seul compte par personne. Chaque parent peut avoir le sien : ils verront tous les deux le même nageur.',
            'steps' => [
                ['Créez votre compte', 'Cliquez sur **Inscription** (ou **Créer un compte**), puis indiquez vos nom, prénom, e-mail et un mot de passe. Utilisez **la même adresse e-mail que dans le dossier d\'inscription** du club.'],
                ['Confirmez votre e-mail', 'Ouvrez le message reçu et cliquez sur le lien de confirmation. Pensez à regarder dans les courriers indésirables.'],
                ['Le club relie votre compte à votre nageur', 'Le secrétariat rattache votre compte à la fiche de votre enfant (ou à la vôtre). Le menu **Mon nageur** apparaît alors dans votre espace.'],
            ],
            'tip' => 'Plusieurs enfants au club ? Un seul compte suffit : tous vos nageurs apparaissent dans votre espace.',
            'links' => [['Créer un compte', $r('register')], ['Se connecter', $r('login')]],
        ],
        ['id' => 'application', 'icon' => 'fa-mobile-screen', 'color' => '#157a5a', 'title' => 'Installer l\'application et activer les notifications',
            'intro' => 'L\'application CNBB, c\'est le site du club installé sur l\'écran d\'accueil de votre téléphone. Rien à télécharger dans un magasin d\'applications.',
            'steps' => [
                ['Ouvrez la page Application', 'Sur votre téléphone, allez sur natation-bressuire.fr, puis **Application CNBB** (ou touchez le bandeau « Installer » en bas de l\'écran).'],
                ['Android', 'Touchez **Installer**, puis confirmez. L\'icône CNBB apparaît sur l\'écran d\'accueil.'],
                ['iPhone', 'Dans **Safari**, touchez le bouton **Partager**, puis **Sur l\'écran d\'accueil**. Ouvrez ensuite le site depuis cette icône.'],
                ['Activez les notifications', 'Dans l\'application, connectez-vous et touchez **Activer les notifications**, puis acceptez la demande du téléphone.'],
            ],
            'tip' => 'Vous recevrez : les **convocations** et leurs rappels, la liste des **séances du lendemain** (vers 18 h 30), les **changements d\'horaires** et les **infos du club**. Vous choisissez ce que vous recevez sur la page **Application CNBB**.',
            'links' => [['Page de l\'application', $r('app.install')]],
        ],
        ['id' => 'convocations', 'icon' => 'fa-trophy', 'color' => '#b84d0e', 'title' => 'Répondre à une convocation',
            'intro' => 'Quand un coach convoque votre nageur à une compétition, vous recevez une notification et un e-mail.',
            'steps' => [
                ['Ouvrez « Mes compétitions »', 'Depuis la notification, ou dans votre espace : **Mon nageur → Mes compétitions**.'],
                ['Choisissez la réponse', 'Touchez **Présent(e)** ou **Absent(e)**. Vous pouvez ajouter un **commentaire pour l\'entraîneur**.'],
                ['Envoyez', 'Touchez **Envoyer ma réponse**, avant la date limite indiquée (« Réponse attendue avant le … »).'],
                ['Préparez le déplacement', 'Sur la même page : horaires, lieu, transport et **covoiturage** proposés par les familles.'],
            ],
            'tip' => 'Vous pouvez **modifier votre réponse** tant que la date limite n\'est pas passée. Si les deux parents répondent, c\'est **la dernière réponse** qui compte.',
            'links' => [['Mes compétitions', $r('user.competitions.index')], ['Calendrier des compétitions', $r('competitions.index')]],
        ],
        ['id' => 'presences', 'icon' => 'fa-calendar-check', 'color' => '#7d3c98', 'title' => 'Annoncer sa présence ou son absence aux séances',
            'intro' => 'Sans réponse, votre nageur est **attendu** à la séance. Prévenez surtout quand il sera absent : le coach le voit tout de suite sur sa feuille d\'appel.',
            'steps' => [
                ['Ouvrez « Mes présences / absences »', 'Dans votre espace : **Mon nageur → Mes présences / absences**. Les séances des **4 prochaines semaines** s\'affichent, avec le nombre de séances sans réponse.'],
                ['Absent ? Dites-le', 'Touchez **Absent**, choisissez le motif (malade, blessure, scolaire, familial, autre) et, si vous voulez, un message, puis **Confirmer l\'absence**.'],
                ['Présent ? Confirmez', 'Touchez **Présent** pour confirmer : c\'est facultatif mais très utile au coach.'],
                ['Absence longue', 'Voyage, blessure… Utilisez **Absent sur une période** (jusqu\'à 90 jours). Le bouton **Annuler** efface ces annonces si les plans changent.'],
            ],
            'tip' => 'Vous pouvez changer d\'avis **jusqu\'au début de la séance**.',
            'links' => [['Mes présences / absences', $r('user.presence-intents.index')], ['Groupes et horaires', $r('schedule')]],
        ],
        ['id' => 'suivre', 'icon' => 'fa-chart-line', 'color' => '#2f80b8', 'title' => 'Suivre votre nageur',
            'steps' => [
                ['Mes entraînements', 'Le calendrier des séances publiées par les coachs, **par semaine ou par mois** (boutons Semaine / Mois).'],
                ['Mes séances', 'La **liste** des séances, triée par date ou par type, dont les **séances individuelles** (à la maison, PPG). Une fois la séance faite, ouvrez-la et cliquez sur **Séance faite** avec votre ressenti : le coach le voit. Une notification arrive quand le coach publie une nouvelle séance.'],
                ['Mes performances', 'Les temps réalisés en compétition et leur évolution.'],
                ['Mes statistiques', 'Mois par mois : séances proposées, présences, absences prévenues ou non, taux ; compétitions de la saison et vos accompagnements en covoiturage.'],
                ['Mon agenda', 'Un lien à ajouter à l\'agenda du téléphone (iPhone, Google) : entraînements et compétitions s\'y affichent et se mettent à jour tout seuls.'],
                ['Mes messages', 'Les messages du club et des coachs ; vous pouvez y répondre. Une question ? Bouton **Demande d\'information** en haut de votre espace.'],
            ],
        ],
        ['id' => 'mon-compte', 'icon' => 'fa-user-gear', 'color' => '#1c2111', 'title' => 'Gérer votre compte',
            'steps' => [
                ['Modifier mon profil', 'Nom, e-mail et mot de passe : **Mon compte → Modifier mon profil**.'],
                ['Ma fiche', 'Votre fiche personnelle sur le site : **Mon compte → Ma fiche**.'],
                ['Mes documents', 'Attestations d\'adhésion et de paiement en PDF (employeur, comité d\'entreprise) et état du dossier : pièces manquantes, certificat médical.'],
                ['Mes suggestions', 'Une idée pour améliorer le club ? Un titre, un texte : le comité directeur la reçoit et vous répond (anonyme possible).'],
                ['Se déconnecter', 'Sur un ordinateur partagé, pensez à vous déconnecter (menu de votre compte, en haut à droite).'],
            ],
        ],
    ];

    $faq = [
        ['Je ne vois pas « Mon nageur » dans mon espace.', 'Votre compte n\'est pas encore relié à votre nageur. Écrivez au club en indiquant **l\'adresse e-mail de votre compte** et le nom du nageur : le secrétariat fera le lien.'],
        ['Les deux parents peuvent-ils avoir un compte ?', 'Oui. Chacun crée son compte avec sa propre adresse e-mail ; le club relie les deux comptes au même nageur. Les deux reçoivent les convocations et peuvent répondre.'],
        ['J\'ai oublié de répondre à une convocation.', 'Si la date limite est passée, contactez directement le coach ou le club au plus vite.'],
        ['Je ne reçois pas les notifications.', 'Vérifiez que vous avez touché **Activer les notifications** dans l\'application et que les notifications du navigateur sont autorisées dans les réglages du téléphone. Sur iPhone, l\'application doit être ouverte **depuis l\'icône de l\'écran d\'accueil** (iOS 16.4 ou plus récent).'],
        ['Faut-il prévenir si mon enfant vient bien à la séance ?', 'Ce n\'est pas obligatoire : sans réponse, il est attendu. Confirmer la présence aide toutefois le coach à préparer la séance.'],
        ['Je n\'ai pas reçu l\'e-mail de confirmation du compte.', 'Regardez dans les courriers indésirables. Sinon, connectez-vous et demandez un nouvel envoi, ou contactez le club.'],
        ['J\'ai oublié mon mot de passe.', 'Sur la page de connexion, touchez **Mot de passe oublié ?** et suivez le lien reçu par e-mail.'],
        ['Puis-je tout faire depuis un ordinateur ?', 'Oui : le site fonctionne aussi sur ordinateur. L\'application ajoute surtout les notifications sur le téléphone.'],
    ];
@endphp

@include('public.guides._guide', [
    'current' => 'adherents',
    'eyebrow' => 'Guide d\'utilisation',
    'title' => 'Guide des adhérents et des familles',
    'lead' => 'Créer votre compte, installer l\'application, répondre aux convocations et annoncer vos présences : tout, étape par étape.',
    'highlight' => $highlight,
    'sections' => $sections,
    'faq' => $faq,
])
@endsection
