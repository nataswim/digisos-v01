@extends('layouts.committee')

@section('title', "Comment utiliser l'application — comité directeur")

{{-- Tutoriel de l'espace comité : réservé aux membres du comité et aux admins (middleware can:access-committee). --}}
@php
    $sections = [
        'acces' => ['Accéder à l\'espace', 'fa-right-to-bracket'],
        'tableau' => ['Le tableau de bord', 'fa-gauge-high'],
        'bilans' => ['Les bilans de la saison', 'fa-chart-column'],
        'adherents' => ['La liste des adhérents', 'fa-users'],
        'competitions' => ['Nageurs, frais et bilan des compétitions', 'fa-person-swimming'],
        'reunions' => ['Préparer et tenir une réunion', 'fa-people-roof'],
        'decisions' => ['Décisions et votes en ligne', 'fa-check-to-slot'],
        'actions' => ['Actions et échéancier', 'fa-list-check'],
        'projets' => ['Les projets (ex. un meeting)', 'fa-diagram-project'],
        'benevoles' => ['Fiches bénévoles et charte', 'fa-id-badge'],
        'suggestions' => ['Suggestions et situations critiques', 'fa-lightbulb'],
        'documents' => ['Les documents du comité', 'fa-folder-open'],
        'depenses' => ['La trésorerie : dépenses, recettes, devis', 'fa-coins'],
        'rh' => ['Ressources humaines : heures, frais, congés', 'fa-user-clock'],
        'ag' => ['L\'assemblée générale', 'fa-users-rectangle'],
        'discussion' => ['La discussion du comité', 'fa-comments'],
        'confidentialite' => ['Confidentialité : les bons réflexes', 'fa-shield-halved'],
        'questions' => ['Questions fréquentes', 'fa-circle-question'],
    ];
    $go = fn (string $route, string $label, array $params = []) => Route::has($route)
        ? '<a href="' . e(route($route, $params)) . '" class="cg-go"><i class="fas fa-arrow-right me-1" aria-hidden="true"></i>' . e($label) . '</a>'
        : '';
@endphp

@section('content')
<div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
    <div>
        <p class="text-uppercase small fw-semibold text-muted mb-1">Comité directeur @if ($membership) · {{ $membership->function_label }} @endif</p>
        <h1 class="h3 fw-bold mb-1"><i class="fas fa-life-ring text-primary me-2" aria-hidden="true"></i>Comment utiliser l'application</h1>
        <p class="text-muted mb-0 small">Guide pas à pas pour les membres du comité directeur. Page réservée au comité : elle n'est pas visible sur le site public.</p>
    </div>
    <div class="d-flex gap-2 cd-noprint">
        @include('committee._home-button')
        <button type="button" class="btn btn-sm btn-primary" onclick="window.print()"><i class="fas fa-print me-1" aria-hidden="true"></i>Imprimer / PDF</button>
    </div>
</div>

<div class="row g-4">
    {{-- Sommaire --}}
    <div class="col-lg-3 cd-noprint">
        <nav class="cg-toc" aria-labelledby="cg-toc-title">
            <h2 id="cg-toc-title" class="h6 fw-bold mb-2">Sommaire</h2>
            <ol class="mb-0">
                @foreach ($sections as $id => [$label, $icon])
                    <li><a href="#{{ $id }}"><i class="fas {{ $icon }} fa-fw me-1" aria-hidden="true"></i>{{ $label }}</a></li>
                @endforeach
            </ol>
        </nav>
    </div>

    <div class="col-lg-9 cg-body">
        @php $cg = \App\Support\AppGuides::committee(); @endphp
        {{-- Première fois ? --}}
        <section id="premiere-fois" class="cg-start mb-4" aria-labelledby="cg-start-titre">
            <h2 id="cg-start-titre" class="h5 fw-bold mb-3"><i class="fas fa-flag-checkered me-2" aria-hidden="true"></i>Première fois ? Commencez ici</h2>
            <ol class="cg-start-list">
                @foreach ($cg['start'] as [$icon, $titre, $texte])
                    <li><span class="cg-start-num" aria-hidden="true">{{ $loop->iteration }}</span><div><strong>{{ $titre }}</strong><br>{!! \App\Support\AppGuides::md($texte) !!}</div></li>
                @endforeach
            </ol>
        </section>

        {{-- Je veux… : chaque bouton mène à la section détaillée --}}
        <section class="mb-4 cd-noprint" aria-labelledby="cg-jeveux">
            <h2 id="cg-jeveux" class="h5 fw-bold mb-3"><i class="fas fa-hand-pointer me-2" aria-hidden="true"></i>Je veux…</h2>
            <div class="cg-want">
                @foreach ($cg['tasks'] as [$id, $icon, $titre])
                    <a href="#{{ $id }}"><i class="fas {{ $icon }}" aria-hidden="true"></i><span>{{ $titre }}</span></a>
                @endforeach
                <a href="#questions"><i class="fas fa-circle-question" aria-hidden="true"></i><span>Lire les questions fréquentes</span></a>
            </div>
        </section>

        <div class="cg-intro mb-4">
            <p class="mb-2"><strong>Bienvenue dans l'espace du comité directeur.</strong> Il rassemble en un seul endroit :</p>
            <ul class="mb-2">
                <li><strong>les bilans</strong> de la saison (adhérents, licences, compétitions, assiduité, vie du club), calculés automatiquement à partir du site ;</li>
                <li><strong>le travail du comité</strong> : réunions, décisions, votes, actions, projets, bénévoles, documents, dépenses, assemblée générale ;</li>
                <li><strong>les ressources humaines</strong> : heures et frais des coachs.</li>
            </ul>
            <p class="mb-0">Aucun e-mail n'est envoyé par l'espace : <strong>tout s'affiche sur le tableau de bord</strong>. Prenez l'habitude d'y passer avant chaque réunion, et dès que vous recevez une demande du bureau.</p>
        </div>

        {{-- 1 --}}
        <section id="acces" class="cg-section">
            <h2><span class="cg-num">1</span>Accéder à l'espace</h2>
            <ol class="cg-steps">
                <li>Connectez-vous au site avec <strong>votre compte personnel</strong> (bouton « Connexion » en haut du site ou icône de compte sur mobile).</li>
                <li>Dans le menu de votre espace, ouvrez <strong>« Comité directeur → Bilans du comité »</strong>, ou passez par le menu <strong>« Changer d'espace »</strong>.</li>
                <li>Vous arrivez sur le <strong>tableau de bord du comité</strong>. Le menu de gauche (ou le bouton menu sur mobile) donne accès à toutes les pages.</li>
            </ol>
            <div class="cg-tip"><i class="fas fa-lightbulb" aria-hidden="true"></i><div>Le droit d'accès est donné <strong>compte par compte par l'administrateur</strong>, avec votre fonction (président·e, trésorier·e, secrétaire, membre…). Votre rôle habituel sur le site (adhérent, coach, parent) ne change pas. Si le lien n'apparaît pas, demandez à l'administrateur de vous ajouter.</div></div>
            <div class="cg-tip"><i class="fas fa-mobile-screen" aria-hidden="true"></i><div>Sur téléphone, installez l'application du club (bandeau « Installer » en bas de l'écran) : vous retrouvez l'espace en un geste et recevez les notifications du club.</div></div>
        </section>

        {{-- 2 --}}
        <section id="tableau" class="cg-section">
            <h2><span class="cg-num">2</span>Le tableau de bord</h2>
            <p>C'est votre page d'accueil. De haut en bas :</p>
            <ul>
                <li><strong>Les alertes</strong> en couleur : votre fiche bénévole à valider, situations critiques en cours, échéances proches, dépenses à valider. Chaque alerte a un bouton qui mène à la bonne page.</li>
                <li><strong>Prochaine réunion</strong> (avec votre réponse de présence), <strong>Votes à faire</strong> et <strong>Mes actions</strong>.</li>
                <li><strong>Les chiffres clés</strong> de la saison, avec l'écart par rapport à la saison précédente.</li>
                <li><strong>Projets en cours</strong> et leur avancement.</li>
                <li><strong>Les cartes d'accès rapide</strong> : Bilans, Travail du comité, Documents / factures / devis, Ressources humaines, Liens utiles, Site public.</li>
                <li><strong>Comment utiliser l'application</strong> : des boutons « Je veux… » qui ouvrent la bonne explication de cette page.</li>
                <li>Tout en bas, <strong>« Qui a accès à cet espace »</strong> : les membres du comité et les administrateurs, avec leur fonction et leurs droits (accès RH, budget des dépenses, administration).</li>
            </ul>
            <div class="cg-tip"><i class="fas fa-house" aria-hidden="true"></i><div>Sur chaque page, le bouton jaune <strong>« Accueil · voir plus »</strong> (en haut à droite) vous ramène au tableau de bord.</div></div>
            {!! $go('committee.dashboard', 'Ouvrir le tableau de bord') !!}
        </section>

        {{-- 3 --}}
        <section id="bilans" class="cg-section">
            <h2><span class="cg-num">3</span>Les bilans de la saison</h2>
            <p>Les bilans (Adhérents et licences, Sportif / compétition, Assiduité, Vie du club et site…), accessibles par le menu de gauche ou la carte « Bilans » du tableau de bord (sur chaque page, le bouton jaune <strong>« Accueil · voir plus »</strong> ramène au tableau de bord), présentent des <strong>chiffres calculés automatiquement</strong> à partir des données du site. Vous n'avez rien à saisir.</p>
            <ol class="cg-steps">
                <li>Choisissez la <strong>saison</strong> en haut à droite. Une saison va du <strong>1<sup>er</sup> septembre au 31 août</strong> (ex. 2026-2027).</li>
                <li>Passez d'un bilan à l'autre par le menu de gauche ou par « Accueil · voir plus ». Les comparaisons avec la saison précédente vous aident à repérer les évolutions.</li>
                <li>Pour une réunion ou l'AG, cliquez sur <strong>« Imprimer / PDF »</strong> : le menu et les boutons disparaissent à l'impression. Choisissez « Enregistrer au format PDF » dans la fenêtre d'impression pour obtenir un fichier.</li>
            </ol>
            <div class="cg-tip"><i class="fas fa-shield-halved" aria-hidden="true"></i><div>Les bilans ne contiennent <strong>aucune coordonnée</strong> d'adhérent (adresse, téléphone, e-mail) ni aucun montant d'adhésion.</div></div>
            {!! $go('committee.members', 'Voir « Adhérents et licences »') !!}
        </section>

        {{-- 4 --}}
        <section id="adherents" class="cg-section">
            <h2><span class="cg-num">4</span>La liste des adhérents</h2>
            <p>L'onglet <strong>« Liste des adhérents »</strong> donne, pour la saison choisie : le nom complet, l'année de naissance (avec la mention « mineur »), la catégorie, la situation, l'état du dossier, le ou les groupes d'entraînement, la licence FFN, l'existence d'un compte sur le site et la commune.</p>
            <ul>
                <li>Utilisez les <strong>filtres</strong> (nom, catégorie, statut, groupe, licencié ou non, avec ou sans compte) pour répondre vite à une question : « combien de nageurs sans licence ? », « qui n'a pas de compte ? »…</li>
                <li>Les adhérents qui ont abandonné apparaissent en gris.</li>
                <li>Il n'y a volontairement <strong>ni adresse, ni téléphone, ni e-mail, ni montant</strong>. Pour contacter une famille, passez par le secrétariat ou la messagerie du club.</li>
            </ul>
            <div class="cg-warn"><i class="fas fa-eye" aria-hidden="true"></i><div>Chaque consultation est enregistrée. Cette liste contient des données de mineurs : ne la photographiez pas, ne la transférez pas et ne l'imprimez que si c'est nécessaire.</div></div>
            {!! $go('committee.roster', 'Ouvrir la liste des adhérents') !!}
        </section>

        {{-- 5 --}}
        <section id="competitions" class="cg-section">
            <h2><span class="cg-num">5</span>Nageurs, frais et bilan des compétitions</h2>
            <p>L'onglet <strong>« Nageurs par compétition »</strong> commence par le récapitulatif de la saison et la liste des <strong>10 nageurs avec le plus de frais d'engagement</strong> (épreuves individuelles ; les relais sont facturés par équipe). Il liste ensuite les compétitions de la saison. Pour chacune :</p>
            <ul>
                <li>les nageurs <strong>présents</strong>, <strong>absents</strong> et <strong>sans réponse</strong> à la convocation ;</li>
                <li>le tableau des <strong>frais</strong> (engagements, relais, déplacements…) et le <strong>bilan</strong> de la compétition ;</li>
                <li>un <strong>PDF</strong> par compétition et un export <strong>CSV</strong> (pour Excel).</li>
            </ul>
            <p class="mb-2">Les frais sont saisis par l'administrateur dans la gestion des compétitions ; le comité les consulte ici.</p>
            {!! $go('committee.swimmers', 'Ouvrir « Nageurs par compétition »') !!}
        </section>

        {{-- 6 --}}
        <section id="reunions" class="cg-section">
            <h2><span class="cg-num">6</span>Préparer et tenir une réunion</h2>
            <h3>Avant la réunion</h3>
            <ol class="cg-steps">
                <li>Dans <strong>Réunions</strong>, cliquez sur <strong>« Nouvelle réunion »</strong> : intitulé, date et heure, lieu et/ou lien de visio.</li>
                <li>Ajoutez les <strong>points de l'ordre du jour</strong> un par un, puis réordonnez-les avec les flèches ↑ ↓.</li>
                <li>Chaque membre indique sa <strong>présence</strong> : présent, absent ou excusé. Un membre absent peut <strong>donner son pouvoir</strong> à un autre membre.</li>
            </ol>
            <h3>Pendant la réunion</h3>
            <ul>
                <li>Le <strong>quorum</strong> est calculé automatiquement : présents + pouvoirs détenus par des présents, comparés au nombre de membres du comité (plus de la moitié). Vous voyez tout de suite si le comité peut délibérer.</li>
                <li>Depuis la page de la réunion, ajoutez les <strong>décisions</strong> prises (avec le nombre de voix pour, contre, abstention) et les <strong>actions</strong> à mener (qui, pour quand).</li>
            </ul>
            <h3>Après la réunion</h3>
            <ol class="cg-steps">
                <li>Rédigez le <strong>compte rendu</strong> : « Enregistrer le brouillon » tant qu'il n'est pas relu.</li>
                <li>Une fois relu, cliquez sur <strong>« Valider le compte rendu »</strong>. La réunion passe à l'état « tenue ».</li>
                <li>Imprimez-le ou enregistrez-le en PDF avec « Imprimer / PDF » si besoin.</li>
            </ol>
            {!! $go('committee.meetings.index', 'Ouvrir les réunions') !!}
        </section>

        {{-- 7 --}}
        <section id="decisions" class="cg-section">
            <h2><span class="cg-num">7</span>Décisions et votes en ligne</h2>
            <h3>Le registre des décisions</h3>
            <p><strong>Décisions</strong> est le registre officiel du comité : date, réunion, résultat (adoptée, rejetée, pour information) et décompte des voix. La recherche et le filtre par année permettent de retrouver une décision ancienne.</p>
            <h3>Voter en ligne entre deux réunions</h3>
            <ol class="cg-steps">
                <li>Dans <strong>Votes en ligne</strong>, cliquez sur <strong>« Nouveau vote »</strong> : la question, les réponses possibles (par défaut Pour / Contre / Abstention) et la date de clôture, puis <strong>« Ouvrir le vote »</strong>.</li>
                <li>Chaque membre clique sur <strong>« Voter »</strong>. Vous pouvez <strong>changer votre vote</strong> jusqu'à la clôture.</li>
                <li>Les votes sont <strong>nominatifs</strong> : pendant le vote, on voit qui a voté ; à la clôture, ce que chacun a voté.</li>
                <li>À la clôture (date atteinte ou <strong>« Clore maintenant »</strong>), cliquez sur <strong>« Inscrire au registre des décisions »</strong> : la décision est créée automatiquement, adoptée si les « Pour » l'emportent sur les « Contre ».</li>
            </ol>
            {!! $go('committee.polls.index', 'Ouvrir les votes en ligne') !!} {!! $go('committee.decisions.index', 'Ouvrir le registre des décisions') !!}
        </section>

        {{-- 8 --}}
        <section id="actions" class="cg-section">
            <h2><span class="cg-num">8</span>Actions et échéancier</h2>
            <h3>Les actions</h3>
            <p>Une action, c'est <strong>qui fait quoi, pour quand</strong> (à faire, en cours, fait). Utilisez les filtres <strong>Mes actions</strong>, <strong>En retard</strong> et <strong>Faites</strong>. Pensez à cliquer sur <strong>« Fait »</strong> dès qu'une action est terminée : vos actions ouvertes apparaissent sur le tableau de bord.</p>
            {!! $go('committee.tasks.index', 'Ouvrir les actions') !!}
            <h3 class="mt-3">L'échéancier</h3>
            <p>Notez ici les <strong>dates limites</strong> de l'association (dossiers de subvention, assurance, déclarations, AG…) avec un responsable et un rappel « X jours avant ». Les échéances proches s'affichent en bandeau sur le tableau de bord ; les échéances dépassées sont signalées.</p>
            {!! $go('committee.deadlines.index', "Ouvrir l'échéancier") !!}
        </section>

        {{-- 9 --}}
        <section id="projets" class="cg-section">
            <h2><span class="cg-num">9</span>Les projets (ex. organiser un meeting)</h2>
            <p>Les projets remplacent le fichier Excel de gestion de projet. Un projet a un titre, une date d'événement, une description et un statut.</p>
            <ol class="cg-steps">
                <li><strong>Créez le projet</strong>, puis ses <strong>phases</strong> (ex. « Avant », « Le jour J », « Après »).</li>
                <li>Dans l'onglet <strong>Tâches</strong>, ajoutez les tâches de chaque phase : catégorie, description, priorité, responsable (un membre du comité ou un nom libre), nombre de personnes, date limite.</li>
                <li>Changez le statut en un clic. « Terminé » note automatiquement la date et qui l'a fait. Les tâches en retard sont surlignées en rouge.</li>
                <li>Dans l'onglet <strong>Bénévoles</strong>, préparez les créneaux (jour, horaire, poste, nombre minimum) et inscrivez les noms. Les créneaux incomplets s'affichent en rouge : « Il manque X bénévole(s) ».</li>
                <li>L'onglet <strong>Tableau de bord</strong> du projet résume l'avancement par phase et par catégorie, les retards et les échéances des 15 prochains jours.</li>
                <li>Exportez les tâches ou le planning des bénévoles en <strong>PDF</strong> ou en <strong>CSV</strong> (Excel).</li>
            </ol>
            <div class="cg-tip"><i class="fas fa-copy" aria-hidden="true"></i><div>L'année suivante, utilisez <strong>« Dupliquer pour l'année suivante »</strong> : phases, tâches et créneaux sont recopiés, les dates et les noms des bénévoles sont vidés.</div></div>
            {!! $go('committee.projects.index', 'Ouvrir les projets') !!}
        </section>

        {{-- 10 --}}
        <section id="benevoles" class="cg-section">
            <h2><span class="cg-num">10</span>Fiches bénévoles et charte</h2>
            <p>Chaque membre du comité a une <strong>fiche bénévole</strong> qui décrit son rôle, ses missions, ses actions et interventions, ses responsabilités, ses disponibilités et ses compétences.</p>
            <ol class="cg-steps">
                <li>Le comité définit le cadre de la fiche (rôle, missions, responsabilités), en s'appuyant sur la liste des <strong>missions types</strong>.</li>
                <li>Le bénévole complète <strong>ses disponibilités et ses compétences</strong>.</li>
                <li>Il lit sa fiche et la <strong>charte du bénévole</strong>, puis clique sur <strong>« J'ai pris connaissance de mes missions »</strong>.</li>
                <li>Si le rôle ou les missions changent ensuite, une <strong>nouvelle validation</strong> est demandée (alerte sur le tableau de bord).</li>
            </ol>
            {!! $go('committee.volunteers.index', 'Ouvrir les fiches bénévoles') !!}
        </section>

        {{-- 11 --}}
        <section id="suggestions" class="cg-section">
            <h2><span class="cg-num">11</span>Suggestions et situations critiques</h2>
            <p>Pour faire remonter une idée ou un problème au comité :</p>
            <ol class="cg-steps">
                <li>Cliquez sur <strong>« Nouvelle suggestion »</strong>, choisissez le type : <strong>suggestion</strong> ou <strong>situation critique</strong> (bouton rouge « Signaler une situation critique »).</li>
                <li>Décrivez le <strong>constat</strong>, puis <strong>ce que vous proposez</strong> comme démarche ou amélioration, et cliquez sur <strong>« Transmettre au comité »</strong>.</li>
                <li>Le comité suit le dossier par <strong>statut</strong> (nouveau, en étude, plan d'action, résolu, classé) et par <strong>commentaires</strong>.</li>
            </ol>
            <p><strong>Suggestions des adhérents</strong> : les familles peuvent aussi proposer une idée depuis leur espace. Elles arrivent ici avec le badge <strong>« Adhérent »</strong> (parfois anonymes).</p>
            <ol class="cg-steps">
                <li>Ouvrez la suggestion, puis écrivez dans <strong>« Réponse à l'adhérent »</strong> et cliquez sur <strong>« Envoyer la réponse »</strong>.</li>
                <li>Changez le statut (en étude, plan d'action…) : l'adhérent voit le statut et la réponse dans son espace, et reçoit une notification.</li>
            </ol>
            <div class="cg-warn"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i><div><strong>Situation grave ou danger pour un enfant :</strong> appelez d'abord le <strong>17</strong> ou le <strong>112</strong>, le <strong>119</strong> (enfance en danger), et signalez-la à <strong>signal-sports@sports.gouv.fr</strong>. Dans l'espace, notez <strong>seulement les faits nécessaires</strong>, sans jugement ni détail inutile.</div></div>
            {!! $go('committee.suggestions.index', 'Ouvrir les suggestions') !!}
        </section>

        {{-- 12 --}}
        <section id="documents" class="cg-section">
            <h2><span class="cg-num">12</span>Les documents du comité</h2>
            <p>Statuts, règlement intérieur, comptes rendus signés, conventions, dossiers de subvention… Déposez-les dans <strong>Documents</strong>, rangés par dossier.</p>
            <ul>
                <li>Formats acceptés : PDF, Word / Excel / PowerPoint, OpenDocument, texte, CSV, JPG, PNG ; 20 Mo maximum.</li>
                <li>Les fichiers sont <strong>privés</strong> : ils ne sont jamais accessibles depuis le site public, seulement par les membres du comité connectés.</li>
            </ul>
            {!! $go('committee.documents.index', 'Ouvrir les documents') !!}
        </section>

        {{-- 13 --}}
        <section id="depenses" class="cg-section">
            <h2><span class="cg-num">13</span>La trésorerie : dépenses, recettes, devis</h2>
            <p>Le menu <strong>Trésorerie</strong> a quatre onglets : <strong>Synthèse</strong>, <strong>Dépenses</strong>, <strong>Recettes</strong> et <strong>Devis</strong>. Sur chaque page, la liste vient en premier, les chiffres de la saison en bas. Sur le tableau de bord, la carte <strong>« Documents, factures, devis… »</strong> mène directement à la trésorerie, aux documents, aux dépenses, aux recettes et aux devis.</p>
            <h3 class="h6 fw-bold mt-3">Dépenses</h3>
            <p>Chaque dépense du club est enregistrée avec son justificatif, puis validée par un autre membre et marquée payée.</p>
            <ol class="cg-steps">
                <li>Cliquez sur <strong>« Ajouter une dépense »</strong> : date, libellé, montant TTC, fournisseur, <strong>type</strong> (facture, achat, note de frais…) et <strong>catégorie</strong> (matériel, déplacements…). Vous pouvez la relier à une compétition ou à un projet.</li>
                <li>Joignez le ou les <strong>justificatifs en PDF</strong> (10 Mo maximum chacun). Une photo de ticket doit d'abord être convertie en PDF (le scanner de votre téléphone le fait).</li>
                <li>La dépense est <strong>« à valider »</strong>. <strong>Un autre membre du comité</strong> que vous l'ouvre, vérifie le justificatif et clique sur <strong>« Valider la dépense »</strong> ou la <strong>refuse</strong> avec un motif.</li>
                <li>Refusée ? Corrigez-la : elle repasse automatiquement « à valider ».</li>
                <li>Une fois réglée, indiquez <strong>« Payée le »</strong> avec la date et le moyen de paiement.</li>
            </ol>
            <ul>
                <li>Le tableau <strong>Budget par catégorie</strong> compare le dépensé au budget de la saison ; un dépassement s'affiche en rouge. Le budget est fixé par le·la président·e, le·la trésorier·e (ou adjoint·e) et l'administrateur.</li>
                <li>Une dépense validée ou payée ne peut plus être modifiée par son auteur.</li>
                <li>Exports de la saison : <strong>PDF</strong> et <strong>CSV</strong> pour la comptabilité.</li>
                <li>Le bloc <strong>Frais d'engagement en compétition</strong> rappelle les frais de la saison (nageurs, relais, coût moyen) ; le bouton « Nageurs par compétition » ouvre le détail.</li>
            </ul>
            <h3 class="h6 fw-bold mt-3">Recettes</h3>
            <ol class="cg-steps">
                <li>Cliquez sur <strong>« Ajouter une recette »</strong> : date prévue, libellé, montant, <strong>payeur</strong> (mairie, partenaire…), <strong>catégorie</strong> (subventions, partenariats, manifestations, stages, boutique, dons…), et un justificatif PDF si vous en avez un (attestation, facture émise).</li>
                <li>La recette est <strong>« attendue »</strong>. Si l'argent est déjà arrivé, cochez <strong>« Déjà encaissée »</strong>.</li>
                <li>À réception, ouvrez-la et cliquez sur <strong>« Marquer encaissée »</strong> avec la date et le mode. Une recette attendue dont la date est passée s'affiche <strong>« En retard »</strong> : pensez à relancer.</li>
            </ol>
            <ul>
                <li>Les <strong>cotisations des adhérents</strong> sont ajoutées automatiquement en <strong>un seul total</strong> (règlements encaissés de la saison), sans aucun nom.</li>
                <li>Le tableau <strong>Objectifs par catégorie</strong> compare l'encaissé à l'objectif, fixé par le bureau (président·e, trésorier·e, adjoint·e) et l'administrateur.</li>
            </ul>
            <h3 class="h6 fw-bold mt-3">Devis</h3>
            <ol class="cg-steps">
                <li>Cliquez sur <strong>« Ajouter un devis »</strong> : fournisseur, objet, montant, catégorie, <strong>date de validité</strong> et le PDF du devis.</li>
                <li>Pour comparer, donnez le <strong>même « besoin »</strong> à tous les devis d'un même achat (ex. « Bonnets du club 2027 ») : ils s'affichent ensemble, le moins cher signalé.</li>
                <li>Le <strong>bureau</strong> (président·e, trésorier·e, adjoint·e) <strong>accepte</strong> ou <strong>refuse</strong>. Accepter un devis refuse automatiquement les autres devis du même besoin. Un devis dont la date de validité est passée est « expiré » et ne peut plus être accepté.</li>
                <li>Sur un devis accepté, cliquez sur <strong>« Créer la dépense »</strong> : la dépense est pré-remplie avec le PDF du devis ; ajoutez la facture et faites-la valider comme d'habitude.</li>
            </ol>
            <h3 class="h6 fw-bold mt-3">Synthèse</h3>
            <p>Recettes encaissées, dépenses payées, <strong>solde réalisé</strong> et <strong>solde prévisionnel</strong>, prévu / réalisé, mois par mois, répartition par catégorie, recettes en retard et devis à décider. Le bouton <strong>« PDF pour l'assemblée générale »</strong> imprime le tout.</p>
            <div class="cg-tip"><i class="fas fa-lock" aria-hidden="true"></i><div>Tous les membres du comité voient toutes les dépenses, recettes et devis et leurs fichiers ; chaque ouverture d'un fichier est notée dans le journal.</div></div>
            {!! $go('committee.treasury.index', 'Ouvrir la trésorerie') !!}
        </section>

        {{-- 14 --}}
        <section id="rh" class="cg-section">
            <h2><span class="cg-num">14</span>Ressources humaines : heures, frais, congés</h2>
            <ul>
                <li><strong>Frais des coachs</strong> (tout le comité) : les coachs saisissent eux-mêmes leurs frais (kilomètres, aller-retour, repas, compétition concernée). Le comité consulte les totaux et exporte en PDF ou CSV. Le remboursement (« Remboursé le ») est indiqué par l'administrateur ; une ligne remboursée est verrouillée.</li>
                <li><strong>Heures des coachs</strong> et <strong>Simulations de saison</strong> : réservées aux membres qui ont l'<strong>« Accès RH »</strong> donné par l'administrateur. Les simulations sont préparées par l'administrateur et consultables en PDF ou CSV.</li>
                <li><strong>Congés des salariés</strong> (« Accès RH ») : le salarié remplit le formulaire de demande de congé dans son espace coach. Le <strong>président seul</strong> répond : il ouvre la demande, coche <strong>« Demande approuvée »</strong> ou <strong>« Demande rejetée »</strong>, écrit un commentaire (obligatoire en cas de refus), vérifie le nombre de jours ouvrables, puis <strong>« Enregistrer la réponse »</strong>. Le salarié est prévenu. Le formulaire rempli se télécharge en PDF, à signer.</li>
                <li><strong>Convention collective (CCNS)</strong> (tout le comité) : l'essentiel pour les dirigeants bénévoles et les salariés, les liens vers les textes et une FAQ.</li>
                <li><strong>Créneaux</strong> et <strong>Calendrier</strong> ouvrent les pages publiques des horaires et des compétitions.</li>
            </ul>
            @if ($hrAccess)
                <p class="small text-success mb-2"><i class="fas fa-check me-1" aria-hidden="true"></i>Vous avez l'accès RH : les heures et les simulations vous sont ouvertes.</p>
            @else
                <p class="small text-muted mb-2"><i class="fas fa-info-circle me-1" aria-hidden="true"></i>Vous n'avez pas l'accès RH : les heures et les simulations ne s'affichent pas pour vous.</p>
            @endif
            {!! $go('committee.expenses.index', 'Ouvrir les frais des coachs') !!}
            @if ($hrAccess) {!! $go('committee.hr.index', 'Ouvrir les heures des coachs') !!} {!! $go('committee.leaves.index', 'Ouvrir les congés des salariés') !!} @endif
            {!! $go('committee.ccns', 'Lire la convention collective (CCNS)') !!}
        </section>

        {{-- 15 --}}
        <section id="ag" class="cg-section">
            <h2><span class="cg-num">15</span>L'assemblée générale</h2>
            <ol class="cg-steps">
                <li>Ouvrez <strong>Assemblée générale</strong> et choisissez la saison.</li>
                <li>Le <strong>rapport d'activité</strong> est pré-rempli à partir des bilans (adhérents, activités, communes, compétitions, assiduité, vie du club).</li>
                <li>Complétez la date, le <strong>rapport moral</strong>, les compléments, les <strong>perspectives</strong> et les <strong>résolutions</strong> soumises au vote.</li>
                <li>Imprimez ou enregistrez le tout en PDF pour l'AG.</li>
            </ol>
            {!! $go('committee.ag.index', "Ouvrir l'assemblée générale") !!}
        </section>

        {{-- 16 --}}
        <section id="discussion" class="cg-section">
            <h2><span class="cg-num">16</span>La discussion du comité</h2>
            <p>Un fil de messages entre membres du comité, pour les échanges rapides qui ne méritent pas une réunion. Chacun peut supprimer ses propres messages. Une décision importante se prend en réunion ou par un vote en ligne, pas dans la discussion.</p>
            {!! $go('committee.discussion.index', 'Ouvrir la discussion') !!}
        </section>

        {{-- 17 --}}
        <section id="confidentialite" class="cg-section">
            <h2><span class="cg-num">17</span>Confidentialité : les bons réflexes</h2>
            <ul class="cg-check">
                <li>Ne partagez <strong>jamais votre mot de passe</strong> ; chaque membre a son propre compte.</li>
                <li>Déconnectez-vous sur un ordinateur partagé.</li>
                <li>Ne copiez pas les listes nominatives (adhérents, nageurs) dans des groupes WhatsApp, des e-mails ou des fichiers personnels.</li>
                <li>Une grande partie des adhérents sont <strong>mineurs</strong> : limitez les impressions et détruisez-les après usage.</li>
                <li>Les consultations des pages sensibles et des justificatifs sont <strong>enregistrées</strong>.</li>
                <li>À la fin de votre mandat, l'administrateur retire votre accès : pensez à transmettre vos dossiers et documents avant.</li>
            </ul>
        </section>

        {{-- 18 --}}
        <section id="questions" class="cg-section">
            <h2><span class="cg-num">18</span>Questions fréquentes</h2>
            <dl class="cg-faq">
                <dt>Je ne vois pas le lien « Comité directeur » dans mon espace.</dt>
                <dd>Votre compte n'a pas encore l'accès : demandez à l'administrateur de vous ajouter au comité.</dd>
                <dt>J'ai oublié mon mot de passe.</dt>
                <dd>Sur la page de connexion, cliquez sur « Mot de passe oublié ? » et suivez le lien reçu par e-mail.</dd>
                <dt>Je ne peux pas valider ma propre dépense.</dt>
                <dd>C'est voulu : une dépense est toujours validée par un autre membre du comité.</dd>
                <dt>Je ne vois pas « Heures des coachs ».</dt>
                <dd>Cette page demande l'« Accès RH », donné par l'administrateur.</dd>
                <dt>Un chiffre des bilans me paraît faux.</dt>
                <dd>Les bilans reprennent les données saisies sur le site (adhésions, licences, convocations, émargements). Vérifiez la saison choisie, puis signalez l'écart à l'administrateur ou au secrétariat pour corriger la donnée d'origine.</dd>
                <dt>Comment obtenir un PDF d'une page ?</dt>
                <dd>Bouton « Imprimer / PDF », puis « Enregistrer au format PDF » comme imprimante.</dd>
                <dt>Comment revenir au tableau de bord ?</dt>
                <dd>Bouton jaune « Accueil · voir plus » en haut à droite de chaque page, ou « Tableau de bord » dans le menu de gauche.</dd>
                <dt>Qui répond à une demande de congé d'un salarié ?</dt>
                <dd>Le président seul. Les membres « Accès RH » voient les demandes et le calendrier des absences, sans pouvoir répondre.</dd>
                <dt>Pourquoi un devis est-il « expiré » ?</dt>
                <dd>Sa date de validité est passée : il ne peut plus être accepté. Demandez un devis à jour au fournisseur, ou corrigez la date si elle était fausse.</dd>
                <dt>Qui peut accepter un devis ou fixer le budget ?</dt>
                <dd>Le·la président·e, le·la trésorier·e, le·la trésorier·e adjoint·e et l'administrateur.</dd>
                <dt>Une recette est « en retard ».</dt>
                <dd>Sa date prévue est passée et elle n'est pas encaissée : relancez le payeur, puis cliquez sur « Marquer encaissée » à réception.</dd>
                <dt>Je ne vois pas le nom d'un adhérent sur sa suggestion.</dt>
                <dd>Il a choisi l'anonymat : seul l'administrateur connaît son nom.</dd>
                <dt>Qui voit ce que j'écris dans l'espace ?</dt>
                <dd>Tous les membres du comité et les administrateurs. Rien n'est visible sur le site public. Les réponses aux suggestions sont vues par l'adhérent concerné.</dd>
                <dt>Je reçois trop (ou pas assez) de notifications.</dt>
                <dd>Menu « Application et notifications » : vous choisissez les types de notifications reçues sur ce téléphone.</dd>
            </dl>
            @if ($isAdmin)
                <p class="small text-muted mb-0"><i class="fas fa-user-shield me-1" aria-hidden="true"></i>Administrateur : les accès au comité et l'accès RH se gèrent dans Admin → Comptes et accès → « Comité directeur (accès) ».</p>
            @endif
        </section>

        <p class="text-center small text-muted mt-4 cd-noprint"><a href="#acces"><i class="fas fa-arrow-up me-1" aria-hidden="true"></i>Retour en haut</a></p>
    </div>
</div>
@endsection

@push('styles')
<style>
    .cg-toc { position: sticky; top: 1rem; background: #fff; border: 1px solid #e3e8ee; border-radius: .75rem; padding: 1rem; font-size: .88rem; }
    .cg-toc ol { padding-left: 1.2rem; }
    .cg-toc li { margin-bottom: .3rem; }
    .cg-toc a { text-decoration: none; color: #1c3d5a; }
    .cg-toc a:hover, .cg-toc a:focus { text-decoration: underline; }
    .cg-intro { background: #eef5fb; border: 1px solid #cfe2f3; border-radius: .75rem; padding: 1rem 1.2rem; }
    .cg-section { background: #fff; border: 1px solid #e3e8ee; border-radius: .75rem; padding: 1.2rem 1.4rem; margin-bottom: 1.2rem; scroll-margin-top: 1rem; }
    .cg-section h2 { font-size: 1.15rem; font-weight: 700; display: flex; align-items: center; gap: .6rem; margin-bottom: .9rem; }
    .cg-section h3 { font-size: .98rem; font-weight: 700; color: #24679a; margin: 1rem 0 .5rem; }
    .cg-num { display: inline-flex; align-items: center; justify-content: center; width: 1.9rem; height: 1.9rem; border-radius: 50%; background: #2f80b8; color: #fff; font-size: .9rem; flex: none; }
    .cg-steps li, .cg-section ul li { margin-bottom: .35rem; }
    .cg-tip, .cg-warn { display: flex; gap: .7rem; padding: .7rem .9rem; border-radius: .6rem; margin: .8rem 0; font-size: .92rem; }
    .cg-tip { background: #f1f8f3; border-left: 4px solid #157a5a; }
    .cg-tip > i { color: #157a5a; margin-top: .2rem; }
    .cg-warn { background: #fdf1f1; border-left: 4px solid #b02a37; }
    .cg-warn > i { color: #b02a37; margin-top: .2rem; }
    .cg-go { display: inline-block; font-weight: 600; font-size: .9rem; margin-right: 1rem; margin-top: .3rem; }
    .cg-check { list-style: none; padding-left: 0; }
    .cg-check li { padding-left: 1.6rem; position: relative; }
    .cg-check li::before { content: "\f00c"; font-family: "Font Awesome 6 Free"; font-weight: 900; position: absolute; left: 0; color: #157a5a; }
    .cg-faq dt { margin-top: .8rem; }
    .cg-start { background-image: linear-gradient(129deg, #f9be38 85%, #2f80b8 0); color: #1c2111; border-radius: 15px 0 15px 0; padding: 1.1rem 1.25rem; }
    .cg-start h2 { color: #1c2111; }
    .cg-start-list { list-style: none; padding: 0 10% 0 0; margin: 0; display: grid; gap: .8rem; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
    .cg-start-list li { display: flex; gap: .7rem; align-items: flex-start; }
    .cg-start-num { flex: 0 0 2rem; height: 2rem; border-radius: 50%; background: #1c2111; color: #f9be38; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; }
    .cg-want { display: grid; gap: .55rem; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); }
    .espace .cg-want a { display: flex; gap: .6rem; align-items: center; padding: .7rem .85rem; border-radius: 12px; background: #eef5fb; border: 1px solid #d7e8f4; color: #0f2f47; font-weight: 700; text-decoration: none; }
    .cg-want a i { color: #2e80b8; width: 1.2rem; text-align: center; }
    .espace .cg-want a:hover, .espace .cg-want a:focus-visible { background: #2e80b8; color: #fff; }
    .espace .cg-want a:hover i, .espace .cg-want a:focus-visible i { color: #fff; }
    .cg-faq dd { margin-bottom: 0; color: #444; }
    @media print {
        .cg-section { break-inside: avoid; border-color: #ccc; }
        .cg-go { display: none; }
    }
</style>
@endpush
