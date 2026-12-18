@extends('layouts.admin')

@section('title', 'Où nager — piscines et baignades')

@section('content')
@php use App\Models\SwimSpot as S; @endphp
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="h3 mb-1"><i class="fas fa-swimming-pool text-primary me-2" aria-hidden="true"></i>Où nager</h1>
        <p class="text-muted mb-0">{{ $counts['total'] }} lieu(x) · {{ $counts['published'] }} publié(s) · {{ $counts['noGps'] }} sans position sur la carte · <strong>{{ $counts['featured'] }}</strong> à la une</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('swimspot.index') }}" class="btn btn-outline-secondary" target="_blank" rel="noopener"><i class="fas fa-eye me-1" aria-hidden="true"></i>Page publique</a>
        <a href="{{ route('admin.swimspots.import.show') }}" class="btn btn-outline-primary"><i class="fas fa-cloud-download-alt me-1" aria-hidden="true"></i>Import du recensement</a>
        <a href="{{ route('admin.swimspots.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter un lieu</a>
    </div>
</div>

@if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif

<form method="GET" class="card border-0 shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap gap-2 align-items-end">
        <div><label for="q" class="form-label small fw-semibold mb-1">Nom ou ville</label><input type="search" id="q" name="q" value="{{ $filters['q'] }}" class="form-control form-control-sm"></div>
        <div><label for="dep" class="form-label small fw-semibold mb-1">Département</label>
            <select id="dep" name="dep" class="form-select form-select-sm"><option value="">Tous</option>@foreach (S::DEPARTMENTS as $k => $l)<option value="{{ $k }}" @selected($filters['dep'] === $k)>{{ $k }} · {{ $l }}</option>@endforeach</select></div>
        <div><label for="type" class="form-label small fw-semibold mb-1">Type</label>
            <select id="type" name="type" class="form-select form-select-sm"><option value="">Tous</option>@foreach (S::TYPES as $k => [$l])<option value="{{ $k }}" @selected($filters['type'] === $k)>{{ $l }}</option>@endforeach</select></div>
        <div><label for="etat" class="form-label small fw-semibold mb-1">État</label>
            <select id="etat" name="etat" class="form-select form-select-sm">
                <option value="">Tous</option>
                @foreach (['une' => 'À la une', 'publie' => 'Publiés', 'masque' => 'Masqués', 'sans-gps' => 'Sans position GPS', 'sans-photo' => 'Sans photo'] as $k => $l)<option value="{{ $k }}" @selected($filters['etat'] === $k)>{{ $l }}</option>@endforeach
            </select></div>
        <button class="btn btn-sm btn-primary">Filtrer</button>
        @if (array_filter($filters))<a href="{{ route('admin.swimspots.index') }}" class="btn btn-sm btn-link">Effacer</a>@endif
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th scope="col">Lieu</th><th scope="col">Type</th><th scope="col">Ville</th><th scope="col" class="text-end">Distance</th><th scope="col" class="text-center">Bassins</th><th scope="col" class="text-center">Photo</th><th scope="col">État</th><th scope="col" class="text-end">Actions</th></tr></thead>
            <tbody>
                @forelse ($spots as $s)
                    <tr class="{{ $s->is_published ? '' : 'text-muted' }}">
                        <td>
                            <a href="{{ route('admin.swimspots.edit', $s) }}" class="fw-semibold">{{ $s->name }}</a>
                            @if ($s->is_featured)<span class="badge bg-dark ms-1"><i class="fas fa-bolt text-warning me-1" aria-hidden="true"></i>À la une</span>@endif
                            @if ($s->is_club)<span class="badge bg-warning text-dark ms-1">Piscine du club</span>@endif
                            @if ($s->data_es_id)<span class="badge bg-light text-muted border ms-1" title="Importé du recensement des équipements sportifs">Data ES</span>@endif
                        </td>
                        <td class="small"><i class="fas {{ $s->type_icon }} me-1" style="color: {{ $s->type_color }};" aria-hidden="true"></i>{{ $s->type_label }}</td>
                        <td class="small">{{ $s->city ?: '—' }} @if ($s->department)<span class="text-muted">({{ $s->department }})</span>@endif</td>
                        <td class="text-end small">{{ $s->distance !== null ? number_format($s->distance, 0, ',', ' ') . ' km' : '— sans GPS' }}</td>
                        <td class="text-center">{{ $s->pools_count }}</td>
                        <td class="text-center">{!! $s->cover ? '<i class="fas fa-image text-success" aria-hidden="true"></i><span class="visually-hidden">oui</span>' : '<span class="text-muted">—</span>' !!}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.swimspots.toggle', $s) }}">@csrf
                                <button class="badge border-0 {{ $s->is_published ? 'bg-success' : 'bg-secondary' }}" title="Cliquer pour {{ $s->is_published ? 'masquer' : 'publier' }}">{{ $s->is_published ? 'Publié' : 'Masqué' }}</button>
                            </form>
                        </td>
                        <td class="text-end text-nowrap">
                            @if ($s->is_published)<a href="{{ route('swimspot.show', $s) }}" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" title="Voir la fiche"><i class="fas fa-eye" aria-hidden="true"></i><span class="visually-hidden">Voir la fiche de {{ $s->name }}</span></a>@endif
                            <a href="{{ route('admin.swimspots.edit', $s) }}" class="btn btn-sm btn-outline-primary" title="Modifier"><i class="fas fa-pen" aria-hidden="true"></i><span class="visually-hidden">Modifier {{ $s->name }}</span></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Aucun lieu. Commencez par l'<a href="{{ route('admin.swimspots.import.show') }}">import du recensement</a>.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
