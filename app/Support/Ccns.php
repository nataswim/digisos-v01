<?php

namespace App\Support;

/**
 * Contenus de la page « La convention collective du sport (CCNS) ».
 * Résumé d'information, vérifié le 23/12/2026 sur Légifrance et le Code du travail numérique : seul le texte officiel fait foi.
 * Dans un texte, **mot** s'affiche en gras (AppGuides::md).
 */
class Ccns
{
    public const LEGIFRANCE = 'http://www.legifrance.gouv.fr/affichIDCC.do?idConvention=KALICONT000017577652&fastReqId=414557233&fastPos=11&oldAction=rechConvColl';

    public const PDF_2026 = 'https://www.ffn-haute-savoie.fr/document-download/698618ba926e6_CCNSduSportVersiondu1erfvrier2026.pdf';

    /** [titre, adresse, description] */
    public static function links(): array
    {
        return [
            ['Texte officiel de la CCNS (Légifrance)', self::LEGIFRANCE, 'Convention collective nationale du sport, IDCC 2511 : la version qui fait foi, à jour des avenants.'],
            ['CCNS version du 1er février 2026 (PDF)', self::PDF_2026, 'Texte complet en PDF, mis en ligne par le comité départemental FFN de Haute-Savoie.'],
            ['Congés pour événements familiaux — Sport', 'https://code.travail.gouv.fr/contribution/les-conges-pour-evenements-familiaux/2511-sport', 'Code du travail numérique : durées et règles pour la CCNS.'],
            ['Congés payés et jours de fractionnement — Sport', 'https://code.travail.gouv.fr/contribution/2511-conges-payes-les-jours-supplementaires-pour-fractionnement', 'Code du travail numérique : 30 jours ouvrables, congé principal, jours en plus.'],
            ['Arrêt maladie : maintien de salaire — Sport', 'https://code.travail.gouv.fr/contribution/2511-en-cas-darret-maladie-du-salarie-lemployeur-doit-il-assurer-le-maintien-de-salaire', 'Code du travail numérique : conditions et durée du maintien de salaire.'],
            ['Salaire minimum — Sport', 'https://code.travail.gouv.fr/contribution/2511-quel-est-le-salaire-minimum', 'Code du travail numérique : SMIC ou salaire minimum conventionnel, le plus favorable.'],
            ['Afdas (formation professionnelle du sport)', 'https://www.afdas.com', 'Opérateur de compétences (OPCO) de la branche sport : financement des formations des salariés.'],
        ];
    }

    /** Pour les dirigeants bénévoles : [icône, titre, texte] */
    public static function employer(): array
    {
        return [
            ['fa-landmark', 'Le club est l\'employeur', 'Quand le CNBB emploie un coach, c\'est **l\'association** qui est l\'employeur. Le président la représente et signe, mais les décisions importantes (embauche, salaire, sanction, fin de contrat) se préparent **en bureau ou en comité**, selon les statuts. La CCNS s\'applique aux **salariés** du club, pas aux bénévoles.'],
            ['fa-file-signature', 'Contrat et classification', 'Indiquez la CCNS (**IDCC 2511**) sur le contrat et le bulletin de paie. Le contrat écrit est obligatoire pour un CDD, un temps partiel ou un CDI intermittent. Chaque poste est classé dans un **groupe** (1 à 8) : le salaire doit être au moins égal au **salaire minimum du groupe** ou au SMIC, le plus favorable des deux.'],
            ['fa-umbrella-beach', 'Organiser les congés', 'Le club fixe la **période des congés** (au moins du 1er mai au 31 octobre) et l\'annonce **2 mois avant** ; l\'ordre des départs est communiqué **1 mois avant**. Répondez aux demandes dans **« Congés des salariés »** : le président approuve ou rejette, le salarié est prévenu.'],
            ['fa-briefcase-medical', 'Maladie et prévoyance', 'À partir d\'**un an d\'ancienneté**, la CCNS prévoit un **maintien de salaire** pendant l\'arrêt maladie (article 4.3). Le club doit aussi proposer la **complémentaire santé** (obligatoire pour tout employeur) et mettre en place la **prévoyance** prévue par la CCNS (chapitre 10).'],
            ['fa-stethoscope', 'Santé et sécurité au travail', 'Adhérez à un **service de prévention et de santé au travail** (visite d\'information et de prévention à l\'embauche) et tenez à jour le **document unique d\'évaluation des risques** (DUERP), obligatoire dès le premier salarié.'],
            ['fa-graduation-cap', 'Diplômes et formation', 'Un éducateur sportif payé doit avoir un **diplôme** adapté et sa **carte professionnelle** à jour (Code du sport), avec le contrôle d\'honorabilité. Les formations des salariés peuvent être financées par l\'**Afdas** ; prévoyez un **entretien professionnel** régulier.'],
            ['fa-clock', 'Temps de travail et frais', 'Le suivi des heures, des forfaits et des frais se fait dans **« Heures des coachs »** et **« Frais des coachs »**. Gardez une trace des plannings : elle sert en cas de question sur les heures ou les congés.'],
        ];
    }

    /** Pour les salariés : [icône, titre, texte] */
    public static function employee(): array
    {
        return [
            ['fa-umbrella-beach', 'Congés payés', '**2,5 jours ouvrables par mois** de travail, soit **30 jours ouvrables par an** (5 semaines), acquis du 1er juin au 31 mai. Le congé principal se prend **du 1er mai au 31 octobre**. Si vous prenez une partie des 4 premières semaines en dehors de cette période, vous pouvez avoir **1 ou 2 jours en plus** (fractionnement).'],
            ['fa-people-roof', 'Congés pour événements familiaux', 'Sans condition d\'ancienneté, **payés** et **en plus** des congés payés, sur justificatif (tableau ci-dessous). Ils se prennent autour de l\'événement.'],
            ['fa-briefcase-medical', 'Arrêt maladie', 'Prévenez le club et envoyez l\'**arrêt de travail sous 48 heures** (à l\'employeur et à la caisse d\'assurance maladie). À partir d\'**un an d\'ancienneté**, la CCNS prévoit un maintien de salaire.'],
            ['fa-baby', 'Maternité et paternité', 'Congé de maternité : **16 semaines** dans le cas général. Congé de paternité et d\'accueil de l\'enfant : **25 jours** calendaires (32 en cas de naissances multiples), en plus des **3 jours de naissance**.'],
            ['fa-hourglass-half', 'Période d\'essai', '**1 mois** pour les employés, **2 mois** pour les techniciens et agents de maîtrise, **3 mois** pour les cadres (CCNS, avenant n° 35). Elle doit être écrite dans le contrat.'],
            ['fa-arrow-trend-up', 'Prime d\'ancienneté', 'Après **24 mois** de travail effectif : **1 %** du salaire minimum du groupe 3, puis 1 % de plus tous les 24 mois, dans la limite de **15 %**.'],
        ];
    }

    /** Congés pour événements familiaux : [événement, durée, source] — la durée la plus longue entre la CCNS (art. 7.2) et le Code du travail. */
    public static function familyLeaves(): array
    {
        return [
            ['Mariage ou PACS du salarié', '5 jours', 'CCNS'],
            ['Mariage d\'un enfant', '1 jour', 'CCNS et Code du travail'],
            ['Naissance ou adoption', '3 jours', 'CCNS et Code du travail'],
            ['Décès du conjoint, du partenaire de PACS ou du concubin', '5 jours', 'CCNS'],
            ['Décès d\'un enfant', '12 jours (14 si l\'enfant avait moins de 25 ans), plus le congé de deuil', 'Code du travail'],
            ['Décès du père, de la mère, du beau-père, de la belle-mère, d\'un frère ou d\'une sœur', '3 jours', 'CCNS et Code du travail'],
            ['Annonce d\'un handicap, d\'une maladie chronique ou d\'un cancer chez un enfant', '5 jours', 'Code du travail (2 jours dans la CCNS)'],
            ['Déménagement', '1 jour', 'CCNS'],
        ];
    }

    /** [question, réponse] */
    public static function faq(): array
    {
        return [
            ['Un dirigeant bénévole est-il concerné par la CCNS ?', 'Pas pour lui-même : la CCNS s\'applique aux **salariés**. Mais comme dirigeant, il doit la **faire appliquer** aux salariés du club (contrat, salaire, congés, maladie…).'],
            ['Qui répond à une demande de congé au CNBB ?', 'Le **président seul**, comme sur le formulaire papier. Les membres du comité qui ont l\'« Accès RH » voient les demandes, sans pouvoir y répondre.'],
            ['Comment demander un congé ?', 'Espace coach → **Mes congés** : choisissez le type, les dates, écrivez la raison et joignez le justificatif si besoin, puis **« Envoyer la demande »**. Le président est prévenu ; vous recevez sa réponse sur le téléphone et dans « Mes congés ».'],
            ['Quand faut-il un justificatif ?', 'Pour **tous les congés sauf la maladie et le congé annuel**, au moins **2 jours avant** la date d\'absence (règle du formulaire du club). Pour une maladie, envoyez l\'**arrêt de travail sous 48 heures**.'],
            ['Le club peut-il refuser des dates de congés payés ?', 'Oui : c\'est l\'employeur qui fixe l\'ordre des départs, en tenant compte de la vie du club. Mais le salarié doit pouvoir prendre **au moins 12 jours ouvrables de suite** entre le 1er mai et le 31 octobre, et les dates ne se modifient pas moins d\'un mois avant, sauf circonstances exceptionnelles.'],
            ['Jours ouvrables, jours ouvrés : quelle différence ?', 'Les **jours ouvrables** vont du lundi au samedi (hors jours fériés) : c\'est le décompte de la CCNS et de l\'application. Les jours ouvrés sont les jours réellement travaillés dans le club (souvent du lundi au vendredi).'],
            ['Comment l\'application compte-t-elle les jours ?', 'Elle compte les jours **ouvrables** entre les deux dates (lundi → samedi, jours fériés exclus). Le président peut **corriger** ce nombre en répondant (demi-journée, temps partiel…). Le total de la saison additionne les demandes approuvées.'],
            ['Un congé non payé est-il un droit ?', 'Non : il faut l\'**accord du club**. Pendant ce congé, le salaire n\'est pas versé et, en principe, il ne compte pas pour acquérir des congés payés.'],
            ['Je tombe malade pendant mes congés payés.', 'Prévenez le club et envoyez l\'arrêt de travail : les jours de congés payés couverts par l\'arrêt peuvent être **reportés**. Voir la fiche du Code du travail numérique.'],
            ['Un événement familial arrive pendant mes congés payés.', 'Le congé pour événement familial ne s\'ajoute pas si vous êtes **déjà absent** à ce moment-là (sauf le congé de naissance).'],
            ['Qui voit mes demandes de congé ?', 'Vous, le **président**, les membres du comité qui ont l\'**« Accès RH »** et l\'administrateur du site. Rien n\'apparaît sur le site public.'],
            ['Un bénévole peut-il être remboursé de ses frais ?', 'Oui, sur **justificatifs** et selon les règles du club. S\'il renonce au remboursement, l\'association peut lui remettre un **reçu fiscal** (abandon de frais).'],
            ['Où trouver le texte exact ?', 'Sur **Légifrance** (lien ci-dessus) : c\'est la seule version qui fait foi. Cette page est un résumé d\'information ; en cas de doute, demandez conseil (comité départemental ou régional, fédération, Urssaf, cabinet comptable).'],
        ];
    }
}
