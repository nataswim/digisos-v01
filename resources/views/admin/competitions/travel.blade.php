@extends($layout)

@section('title', 'Déplacement — ' . $competition->title)

@section('content')
<div class="competitions-admin">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1">Déplacement et covoiturage</h1>
            <p class="mb-0 text-muted"><strong class="text-body">{{ $competition->title }}</strong> — {{ $competition->date_range }}, {{ $competition->city }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route($area . '.competitions.travel.pdf', $competition) }}" class="btn btn-primary btn-sm"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>PDF pour le jour J</a>
            <a href="{{ route($area . '.competitions.entries.index', $competition) }}" class="btn btn-outline-secondary btn-sm">Convocations</a>
            <a href="{{ route($area . '.competitions.edit', $competition) }}" class="btn btn-outline-secondary btn-sm">Fiche compétition (lieu et heure de rendez-vous)</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            @include('competitions._travel-recap', ['full' => true, 'mine' => [], 'actions' => 'admin'])
        </div>
    </div>

    <p class="small text-muted mt-3">
        Les familles voient ce récapitulatif dans « Mes compétitions », avec les nageurs en « Prénom N. ».
        Le téléphone d'un conducteur n'est visible que par l'encadrement et les familles de sa voiture, s'il l'a accepté.
        Notifications : la famille d'un nageur placé est prévenue ; trois jours avant, les familles qui ont une voiture sont prévenues s'il manque des places ;
        la veille, chaque famille reçoit l'heure et le lieu de rendez-vous et sa voiture.
    </p>
</div>
@endsection
