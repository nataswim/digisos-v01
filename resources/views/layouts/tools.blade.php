{{--
    Mise en page des outils & calculateurs : mêmes styles et balises que le site public,
    avec l'en-tête et le pied de page du site (depuis le 24/12/2026), sans bandeau boutique.
--}}
@php
    // ------------------------------------------------------------------
    // Identité du site : valeurs par défaut des balises de partage et de référencement.
    // Chaque page peut les remplacer avec @section('title'), @section('meta_description'), etc.
    // ------------------------------------------------------------------
    $siteName        = 'CNBB — Cercle des Nageurs du Bocage Bressuirais';
    $siteDescription = 'Site officiel du Cercle des Nageurs du Bocage Bressuirais (CNBB), club de natation de Bressuire affilié à la Fédération Française de Natation : actualités, infos pratiques, inscriptions.';
    $siteKeywords    = 'CNBB, club de natation, Bressuire, Deux-Sèvres, natation course, école de natation, Cœur d\'O, FFN';
    // Image de partage commune aux outils (Facebook, WhatsApp, LinkedIn, X…)
    $siteImage       = asset('assets/images/team/outils-caoch-natation.jpg');
    $shareAlt        = 'Outils coach natation & triathlon — CNBB';
    // Titre et description de partage : ceux de la page par défaut
    $pageTitle       = trim($__env->yieldContent('title', 'Outils & calculateurs'));
    $pageDescription = trim($__env->yieldContent('meta_description', 'Chronomètres, départs avec bip, calculateurs et planificateurs pour les coachs de natation et de triathlon.'));
    $gaId = config('services.google_analytics.id');


@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#2f80b8">

    <title>@yield('title', 'Club de natation à Bressuire') - {{ config('app.name') }}</title>

    <meta name="description" content="@yield('meta_description', $siteDescription)">
    <meta name="keywords" content="@yield('meta_keywords', $siteKeywords)">

    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="@yield('og_title', $pageTitle)">
    <meta property="og:description" content="@yield('og_description', $pageDescription)">
    <meta property="og:url" content="@yield('og_url', url()->current())">
    <meta property="og:image" content="@yield('og_image', $siteImage)">
    <meta property="og:image:alt" content="@yield('og_image_alt', $shareAlt)">
    <meta property="og:locale" content="fr_FR">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('twitter_title', $pageTitle)">
    <meta name="twitter:description" content="@yield('twitter_description', $pageDescription)">
    <meta name="twitter:image" content="@yield('twitter_image', $siteImage)">
    <meta name="twitter:image:alt" content="@yield('twitter_image_alt', $shareAlt)">

    <link rel="canonical" href="@yield('canonical', url()->current())">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link href="{{ mix('css/app.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/social-share.css') }}">
    @include('partials.club-data-styles')

    {{-- Vérification du site auprès de Bing Webmaster Tools --}}
    <meta name="msvalidate.01" content="8D79868FFCAC25E19818E1971977FC3F" />

    <style>
        /* Pages outils : sans en-tête ni pied de page, photo de l'auteur fixée en haut à droite */
        body.tools-page {
            background: #f5f7f9 url('{{ asset('assets/images/team/hassan-elhaouat-2002.png') }}') no-repeat right top fixed;
            background-size: min(38vw, 480px) auto;
        }
        body.tools-page .tools-header { background: rgba(244, 249, 251, .88); }
        body.tools-page main section.bg-light { background: transparent !important; }
        @media (max-width: 767.98px) { body.tools-page { background-size: 45vw auto; } }
    </style>

    @stack('styles')
</head>
<body class="tools-page">
    <a href="#contenu" class="skip-link">Aller au contenu</a>

    @include('layouts.partials.public-header')

    <main id="contenu" tabindex="-1">
        @yield('content')
    </main>

    @include('layouts.partials.public-footer', ['gaId' => $gaId])
    @include('layouts.partials.mobile-bottom-nav')

    @include('layouts.partials.social-share')

    <script src="{{ mix('js/app.js') }}"></script>
    <script src="{{ asset('js/social-share.js') }}"></script>
    @stack('scripts')
</body>
</html>
