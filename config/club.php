<?php

/*
|--------------------------------------------------------------------------
| Informations du club pour les pages « Devenir mécène » et « Faire un don »
|--------------------------------------------------------------------------
| À renseigner dans le fichier .env (aucune donnée bancaire dans le dépôt git) :
|
|   CLUB_DON_ORDRE="Cercle des Nageurs du Bocage Bressuirais"
|   CLUB_DON_ADRESSE="CNBB — 40 boulevard de la République, 79300 Bressuire"
|   CLUB_DON_TITULAIRE="Cercle des Nageurs du Bocage Bressuirais"
|   CLUB_DON_IBAN="FR76 …"
|   CLUB_DON_BIC="…"
|
| Sans IBAN, la page indique que le RIB est envoyé sur demande (formulaire de contact).
| Après modification du .env en production : php artisan config:cache (ou php artisan optimize).
*/

return [
    /*
    | Module Records : libellés et zones FFN (idzon d'extraNat) du département et de la région.
    | CLUB_RECORDS_DEPARTEMENT="des Deux-Sèvres", CLUB_RECORDS_ZONE_DEPARTEMENT=1695 …
    */
    'records' => [
        'departement' => env('CLUB_RECORDS_DEPARTEMENT', 'des Deux-Sèvres'),
        'region' => env('CLUB_RECORDS_REGION', 'de Nouvelle-Aquitaine'),
        'zone_departement' => env('CLUB_RECORDS_ZONE_DEPARTEMENT', '1695'),
        'zone_region' => env('CLUB_RECORDS_ZONE_REGION', '3002'),
    ],

    'dons' => [
        'ordre' => env('CLUB_DON_ORDRE', 'Cercle des Nageurs du Bocage Bressuirais'),
        'adresse' => env('CLUB_DON_ADRESSE', 'CNBB — 40 boulevard de la République, 79300 Bressuire'),
        'titulaire' => env('CLUB_DON_TITULAIRE', 'Cercle des Nageurs du Bocage Bressuirais'),
        'iban' => env('CLUB_DON_IBAN'),
        'bic' => env('CLUB_DON_BIC'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Vacances scolaires (zone A, académie de Poitiers)
    |--------------------------------------------------------------------------
    | Pendant ces dates, les séances proposées aux familles (« Mes présences »)
    | sont celles du planning « Vacances scolaires » ; le reste de l'année,
    | celles de la « Période scolaire ». Dates incluses (premier et dernier jour
    | sans cours). Source : service-public.gouv.fr. À compléter chaque année.
    */
    'vacances' => [
        ['2026-10-17', '2026-11-01', 'Toussaint'],
        ['2026-12-19', '2027-01-03', 'Noël'],
        ['2027-02-13', '2027-02-28', 'Hiver'],
        ['2027-04-10', '2027-04-25', 'Printemps'],
        ['2027-07-03', '2027-08-31', 'Été'],
    ],

    /*
    | Quorum des réunions du comité directeur : part des membres à dépasser
    | (présents + pouvoirs). 0.5 = « plus de la moitié ». À adapter aux statuts.
    */
    'committee_quorum' => 0.5,

    /*
    | Dossier d'inscription en ligne : coordonnées bancaires affichées pour le virement.
    | À renseigner dans le .env du serveur (jamais dans le dépôt public) : CLUB_BANK_NAME, CLUB_IBAN, CLUB_BIC.
    */
    'registration' => [
        'bank' => env('CLUB_BANK_NAME'),
        'iban' => env('CLUB_IBAN'),
        'bic' => env('CLUB_BIC'),
        'address' => '40 Boulevard de la République - 79300 Bressuire',
        'email' => env('CLUB_REGISTRATION_EMAIL', 'cnbb079@gmail.com'),
        'deposit' => "Boîte aux lettres du club, derrière l'abribus en bas de Cœur d'O, ou remise à un entraîneur",
    ],
];
