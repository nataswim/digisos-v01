@extends('layouts.public')

@section('title', "Pré-inscription en ligne — CNBB")
@section('meta_description', "Pré-inscrivez-vous en ligne au Cercle des Nageurs du Bocage Bressuirais, puis imprimez la fiche, signez-la et déposez-la au club.")

@section('content')
@include('public.registration._head', ['title' => "Ma pré-inscription en ligne", 'lead' => "Nouvel adhérent ou renouvellement : remplissez la pré-inscription pas à pas, puis imprimez la fiche, signez-la et déposez-la au club."])

<div class="rg cd-data">
    <div class="container-lg py-4 py-lg-5">
        <h2 class="rg-title">Comment ça marche ?</h2>
        <ol class="mb-4">
            <li class="mb-1"><strong>Remplissez la pré-inscription en ligne</strong> : adhérents, coordonnées, pratique et tarif, autorisations, règlement. Plusieurs membres d'une même famille dans un seul dossier : la remise famille est calculée.</li>
            <li class="mb-1"><strong>Téléchargez le PDF rempli</strong>, imprimez-le et <strong>signez-le à la main</strong> (la signature papier reste obligatoire).</li>
            <li class="mb-1"><strong>Déposez-le au club</strong> avec les pièces demandées et le règlement : {{ config('club.registration.deposit') }}.</li>
        </ol>
        <div class="rg-card">
            <h3>Et la santé ?</h3>
            <p class="mb-0">Aucune information de santé n'est demandée sur le site. Le questionnaire de santé, le certificat médical éventuel et la fiche sanitaire sont remis et gérés directement par le club.</p>
        </div>

        <h2 class="rg-title">Commencer</h2>
        <div class="row g-3">
            @if ($members->isNotEmpty())
                <div class="col-md-6">
                    <form method="POST" action="{{ route('registration.create') }}" class="rg-card h-100">
                        @csrf
                        <input type="hidden" name="prefill" value="1">
                        <h3>Renouvellement pré-rempli</h3>
                        <p>Nous reprenons les informations de : <strong>{{ $members->map(fn ($m) => $m->first_name)->implode(', ') }}</strong>. Vous n'aurez qu'à vérifier et compléter.</p>
                        <button class="btn btn-rg">Renouveler mon inscription</button>
                    </form>
                </div>
            @endif
            <div class="col-md-6">
                <form method="POST" action="{{ route('registration.create') }}" class="rg-card h-100">
                    @csrf
                    <h3>{{ $members->isNotEmpty() ? 'Dossier vierge' : 'Nouveau dossier' }}</h3>
                    <p>Pour un nouvel adhérent, ou un renouvellement sans compte sur le site. Un lien vous sera envoyé par e-mail pour reprendre le dossier plus tard.</p>
                    <button class="btn btn-rg">Commencer mon dossier</button>
                </form>
            </div>
        </div>
        <p class="small text-muted mt-3">Tarifs, conditions et pièces : <a href="{{ route('pricing') }}">page Inscription</a>. Une question ? <a href="{{ route('contact') }}">Contactez le club</a>.</p>
    </div>
</div>
@endsection

@include('public.registration._styles')
