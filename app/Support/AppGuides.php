<?php

namespace App\Support;

/**
 * « Comment utiliser l'application » : guides simples de chaque espace (adhérent, visiteur, coach),
 * pour des personnes qui découvrent l'application. Le guide du comité est sa page « mode d'emploi ».
 *
 * Chaque guide :
 *  - start : « Première fois ? Commencez ici » (3 étapes) ;
 *  - tasks : « Je veux… » [id, icône, titre, étapes, route du bouton « Y aller », libellé du bouton] ;
 *  - faq   : [question, réponse].
 * Dans les textes, **mot** s'affiche en gras (nom exact d'un bouton ou d'un menu).
 */
class AppGuides
{
    /** Les 3 premières étapes, communes aux espaces. */
    private static function start(string $espace): array
    {
        return [
            ['fa-right-to-bracket', 'Se connecter', "Ouvrez le site du club, cliquez sur **Connexion** en haut, puis entrez votre e-mail et votre mot de passe. Vous arrivez sur votre **{$espace}**."],
            ['fa-mobile-screen', "Installer l'application sur le téléphone", "Sur le téléphone, ouvrez le site puis : iPhone → bouton **Partager** puis **Sur l'écran d'accueil** ; Android → **Installer l'application**. Une icône CNBB apparaît comme une application."],
            ['fa-bell', 'Activer les notifications', "Dans le menu, **Application et notifications** → **Activer les notifications**, puis acceptez. Vous serez prévenu des convocations, messages et nouveautés."],
        ];
    }

    public static function member(): array
    {
        return [
            'space' => 'member',
            'lead' => "Les gestes de tous les jours, expliqués simplement. Cliquez sur ce que vous voulez faire.",
            'start' => self::start('espace adhérent'),
            'tasks' => [
                ['convocation', 'fa-trophy', 'Répondre à une convocation', [
                    "Sur le tableau de bord, la carte **Mes convocations** montre les compétitions où votre enfant est convoqué.",
                    "Cliquez sur **Présent** ou **Absent** (avec un motif si besoin).",
                    "Pour le déplacement, indiquez si vous l'emmenez, si vous cherchez une place ou si vous en proposez.",
                    "Vous pouvez changer d'avis jusqu'à la **date limite** indiquée.",
                ], 'user.competitions.index', 'Mes compétitions'],
                ['presences', 'fa-calendar-check', "Dire si mon enfant vient à l'entraînement", [
                    "Ouvrez **Mes présences / absences** (carte jaune du tableau de bord).",
                    "Les séances des 4 prochaines semaines s'affichent.",
                    "Cliquez sur **Présent** ou **Absent** pour chaque séance. Pour une longue absence (voyage, blessure), utilisez **Absent sur une période**.",
                    "Les coachs voient votre réponse tout de suite.",
                ], 'user.presence-intents.index', 'Mes présences / absences'],
                ['seances', 'fa-list-check', 'Voir les séances et dire « séance faite »', [
                    "**Mes entraînements** montre le calendrier (par semaine ou par mois) ; **Mes séances** montre la liste.",
                    "Cliquez sur une séance pour voir le programme.",
                    "Une fois la séance faite, en bas de la page : choisissez un ressenti (😀 🙂 😐 😣) puis **Séance faite**.",
                    "Le coach voit que la séance est faite.",
                ], 'user.sessions.index', 'Mes séances'],
                ['covoiturage', 'fa-car-side', 'Proposer ou trouver une place en voiture', [
                    "Ouvrez **Mes compétitions**, puis la compétition.",
                    "Dans **Déplacement**, choisissez **Nous participons au covoiturage** (vous avez une voiture) ou **Nous cherchons une place en voiture**.",
                    "Si vous avez une voiture, la liste des nageurs qui cherchent une place s'affiche : cliquez sur **Je l'emmène**.",
                    "Les familles concernées voient qui emmène qui.",
                ], 'user.competitions.index', 'Mes compétitions'],
                ['question', 'fa-circle-question', 'Poser une question au club', [
                    "Sur le tableau de bord, cliquez sur la carte jaune **Demande d'information**.",
                    "Écrivez votre question et cliquez sur **Envoyer**.",
                    "La réponse arrive dans **Mes messages** (et en notification sur le téléphone).",
                ], 'user.messages.create', "Demande d'information"],
                ['agenda', 'fa-calendar-plus', "Mettre les entraînements dans l'agenda du téléphone", [
                    "Ouvrez **Mon agenda**.",
                    "Cliquez sur **iPhone** ou **Google Agenda**, puis acceptez.",
                    "Les entraînements et compétitions apparaissent dans votre agenda et se mettent à jour tout seuls.",
                ], 'user.agenda.show', 'Mon agenda'],
                ['attestation', 'fa-file-pdf', 'Télécharger une attestation', [
                    "Ouvrez **Mes documents**.",
                    "Choisissez la saison puis **Adhésion** ou **Paiement**.",
                    "Le PDF se télécharge : vous pouvez l'imprimer ou l'envoyer (employeur, comité d'entreprise…).",
                ], 'user.documents.index', 'Mes documents'],
                ['statistiques', 'fa-chart-column', 'Voir les présences du mois', [
                    "Ouvrez **Mes statistiques**.",
                    "Vous voyez, mois par mois, les séances proposées, les présences et les absences.",
                ], 'user.presence.index', 'Mes statistiques'],
                ['idee', 'fa-lightbulb', 'Proposer une idée pour le club', [
                    "Ouvrez **Mes suggestions**.",
                    "Écrivez un titre et votre idée, puis **Envoyer au comité**.",
                    "Le comité directeur vous répond sur la même page.",
                ], 'user.suggestions.index', 'Mes suggestions'],
            ],
            'faq' => [
                ["J'ai oublié mon mot de passe.", "Sur la page de connexion, cliquez sur **Mot de passe oublié ?**, entrez votre e-mail : vous recevez un lien pour en choisir un nouveau. Pensez à regarder dans les courriers indésirables."],
                ["Je ne vois pas mon enfant.", "Votre enfant doit être rattaché à votre compte par le club. Faites une **Demande d'information** en précisant son nom et son prénom."],
                ["J'ai deux enfants (ou plus) au club.", "Un seul compte suffit : le club rattache tous vos enfants. Chaque page les affiche l'un après l'autre."],
                ["Je me suis trompé de réponse.", "Cliquez simplement sur l'autre bouton (**Présent** ou **Absent**) : la nouvelle réponse remplace l'ancienne."],
                ["La date limite de la convocation est passée.", "Vous ne pouvez plus répondre en ligne : prévenez le coach directement ou par **Mes messages**."],
                ["Je ne reçois pas les notifications.", "Vérifiez dans **Application et notifications** qu'elles sont activées, et dans les réglages du téléphone qu'elles sont autorisées pour le site ou l'application CNBB. Sur iPhone, l'application doit être installée sur l'écran d'accueil."],
                ["Mon enfant ne vient pas : dois-je répondre à chaque séance ?", "Sans réponse, il est attendu. Répondez surtout quand il est **absent** ; pour plusieurs jours, utilisez **Absent sur une période**."],
                ["Qui voit mes informations ?", "Vos coordonnées sont vues par l'administration du club seulement. Les coachs voient les présences et les réponses aux convocations de leurs nageurs."],
                ["Comment changer mon e-mail ou mon téléphone ?", "Dans **Modifier mon profil**. Pour la fiche d'adhérent (adresse, responsables), faites une **Demande d'information**."],
                ["L'application est-elle payante ?", "Non. C'est le site du club, installé sur le téléphone : rien à acheter, rien à télécharger dans un magasin d'applications."],
                ["Comment retirer l'application du téléphone ?", "Comme une autre application : appui long sur l'icône CNBB, puis **Supprimer**. Votre compte reste actif sur le site."],
            ],
            'help' => ['user.messages.create', ['sujet' => "Demande d'information"]],
        ];
    }

    public static function visitor(): array
    {
        return [
            'space' => 'visitor',
            'lead' => "Votre compte est créé. Voici comment devenir adhérent et utiliser votre espace.",
            'start' => self::start('espace visiteur'),
            'tasks' => [
                ['statut', 'fa-user-clock', 'Comprendre mon statut « visiteur »', [
                    "Votre compte existe, mais il n'est pas encore relié à une adhésion.",
                    "Quand le club a enregistré votre inscription, un administrateur valide votre compte : vous passez **adhérent** et vous voyez votre espace complet.",
                ], 'visitor.dashboard', 'Mon tableau de bord'],
                ['inscription', 'fa-person-swimming', "M'inscrire au club", [
                    "Ouvrez **S'inscrire au club** : vous y trouvez les tarifs et les groupes.",
                    "Suivez les étapes indiquées (dossier, règlement, certificat ou questionnaire de santé).",
                    "Une question ? Faites une **Demande d'information**.",
                ], 'pricing', "S'inscrire au club"],
                ['horaires', 'fa-calendar-week', 'Voir les groupes et horaires', [
                    "Ouvrez **Groupes et horaires** : chaque groupe, ses jours et ses créneaux.",
                ], 'schedule', 'Groupes et horaires'],
                ['question', 'fa-circle-question', 'Poser une question au club', [
                    "Ouvrez **Mes messages** puis **Écrire à un coach**.",
                    "Écrivez votre question et cliquez sur **Envoyer**. La réponse arrive dans **Mes messages**.",
                ], 'user.messages.create', "Demande d'information"],
                ['profil', 'fa-user-pen', 'Modifier mon profil', [
                    "Ouvrez **Mon profil** : nom, e-mail, mot de passe.",
                ], 'profile.edit', 'Mon profil'],
            ],
            'faq' => [
                ["Combien de temps pour que mon compte soit validé ?", "Dès que votre inscription est enregistrée par le club. Si c'est long, faites une **Demande d'information**."],
                ["J'ai oublié mon mot de passe.", "Sur la page de connexion, cliquez sur **Mot de passe oublié ?** : vous recevez un lien par e-mail."],
                ["Je suis déjà inscrit mais je suis encore « visiteur ».", "Le club doit relier votre compte à votre adhésion : écrivez-nous par **Mes messages** en donnant le nom du nageur."],
                ["L'application est-elle payante ?", "Non. C'est le site du club, installé sur le téléphone."],
            ],
            'help' => ['user.messages.create', ['sujet' => "Demande d'information"]],
        ];
    }

    public static function coach(): array
    {
        return [
            'space' => 'coach',
            'lead' => "Les tâches de chaque semaine, pas à pas. Cliquez sur ce que vous voulez faire.",
            'start' => self::start('espace coachs'),
            'tasks' => [
                ['appel', 'fa-clipboard-check', "Faire l'appel", [
                    "Ouvrez **Émargement** (menu Présences).",
                    "Choisissez la séance du jour.",
                    "Les absences annoncées par les familles sont déjà indiquées. Choisissez **Présent**, **Absent** ou **Excusé** pour les autres.",
                    "Cliquez sur **Enregistrer l'émargement**. Vous pouvez corriger plus tard.",
                ], 'coach.presence.index', 'Émargement'],
                ['absences', 'fa-user-xmark', 'Voir les absences annoncées', [
                    "Le tableau de bord affiche les absences annoncées par les familles pour les prochaines séances.",
                    "Elles apparaissent aussi sur la feuille d'appel de la séance.",
                ], 'coach.dashboard', 'Tableau de bord'],
                ['seance', 'fa-dumbbell', 'Créer et publier une séance', [
                    "Dans le menu **Séances**, choisissez **Nouvelle séance natation**, **PPG** ou **maison**.",
                    "Remplissez le titre, la date, puis le programme.",
                    "Dans **Qui voit la séance ?**, cochez le groupe ou seulement certains nageurs (séance individuelle).",
                    "Cliquez sur **Publier** : les familles reçoivent une notification.",
                ], 'coach.training.create', 'Nouvelle séance'],
                ['suivi', 'fa-circle-check', 'Savoir qui a fait sa séance', [
                    "Ouvrez la séance dans **Séances**.",
                    "En bas, la carte **Suivi** montre, pour chaque nageur : faite ou pas, le ressenti et le commentaire.",
                ], 'coach.training.index', 'Séances'],
                ['convocation', 'fa-trophy', 'Convoquer pour une compétition', [
                    "Ouvrez **Compétitions**, puis la compétition (ou **Nouvelle compétition**).",
                    "Dans **Convocations**, cochez les nageurs et leurs épreuves, puis enregistrez.",
                    "Les familles sont prévenues et répondent ; vous suivez les réponses sur la même page.",
                ], 'coach.competitions.index', 'Compétitions'],
                ['messages', 'fa-envelope', 'Écrire aux familles', [
                    "Ouvrez **Messages** → **Nouveau message**.",
                    "Choisissez un groupe ou des familles, écrivez, puis **Envoyer**.",
                    "Pour une information courte et urgente, utilisez **Envoyer une notification**.",
                ], 'coach.messages.create', 'Nouveau message'],
                ['heures', 'fa-user-clock', 'Saisir mes heures et mes frais', [
                    "Ouvrez **Mes heures et frais** (menu de gauche, si le club suit vos heures).",
                    "Ajoutez les heures de la semaine, puis les déplacements (km) et les autres frais.",
                ], 'coach.hours.index', 'Mes heures et frais'],
                ['conges', 'fa-umbrella-beach', 'Demander un congé', [
                    "Ouvrez **Mes congés** (menu de gauche, pour les salariés du club).",
                    "Choisissez le type d'absence, les dates **du… au…**, écrivez la raison et joignez le justificatif si besoin.",
                    "Cliquez sur **Envoyer la demande** : le président répond, vous êtes prévenu sur votre téléphone.",
                ], 'coach.leaves.index', 'Mes congés'],
                ['temps', 'fa-stopwatch', 'Enregistrer des temps', [
                    "Ouvrez **Performances**, puis choisissez **Meeting extérieur** ou **Contre-la-montre à l'entraînement**.",
                    "Choisissez le nageur, l'épreuve, le bassin et le temps, puis enregistrez. Pour une compétition officielle, **Importer depuis extraNat** va plus vite.",
                ], 'coach.performances.index', 'Performances'],
            ],
            'faq' => [
                ["Un nageur n'apparaît pas dans mon groupe.", "Il doit être ajouté au groupe dans **Planning** → **Nageurs**, ou par l'administrateur."],
                ["J'ai publié une séance par erreur.", "Ouvrez la séance et cliquez sur **Dépublier** : elle redevient un brouillon, invisible des familles."],
                ["Je me suis trompé dans l'appel.", "Rouvrez la séance dans **Émargement**, corrigez, puis **Enregistrer l'émargement**."],
                ["Les familles sont-elles prévenues ?", "Oui : à la publication d'une séance, à une convocation et pour les messages, si elles ont activé les notifications."],
                ["Comment faire une séance pour un seul nageur ?", "Dans **Qui voit la séance ?**, décochez le groupe et cochez uniquement ce nageur."],
                ["Qui voit les heures que je saisis ?", "L'administrateur et les membres du comité qui ont l'**accès RH**."],
                ["Où trouver mes droits de salarié (congés, maladie…) ?", "Menu **Convention collective (CCNS)** : l'essentiel, les liens vers les textes officiels et une FAQ."],
            ],
            'help' => null,
        ];
    }

    /**
     * Comité directeur : la page existante (committee.guide) garde ses 18 sections détaillées ;
     * ces fiches « Je veux… » renvoient vers la bonne section (ancre) et servent au bloc du tableau de bord.
     */
    public static function committee(): array
    {
        return [
            'space' => 'committee',
            'lead' => "Les tâches du comité, expliquées simplement. Cliquez sur ce que vous voulez faire.",
            'start' => self::start('espace comité directeur'),
            'tasks' => [
                ['bilans', 'fa-chart-column', 'Consulter les bilans de la saison'],
                ['reunions', 'fa-people-roof', 'Préparer une réunion'],
                ['decisions', 'fa-check-to-slot', 'Voter en ligne'],
                ['depenses', 'fa-receipt', 'Ajouter une dépense, une recette ou un devis'],
                ['documents', 'fa-folder-open', 'Déposer un document'],
                ['suggestions', 'fa-lightbulb', "Répondre à une suggestion d'adhérent"],
                ['actions', 'fa-list-check', 'Suivre mes actions'],
                ['ag', 'fa-users-rectangle', "Préparer l'assemblée générale"],
            ],
            'faq' => [],
            'faq_anchor' => 'questions',
            'help' => null,
        ];
    }

    /** « **mot** » → mot en gras ; le reste est échappé. */
    public static function md(string $text): string
    {
        return preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', e($text));
    }
}
