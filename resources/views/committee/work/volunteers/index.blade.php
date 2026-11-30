@extends('layouts.committee')

@section('title', 'Fiches bénévoles')

@section('content')
@include('committee.work._head', ['title' => 'Fiches bénévoles', 'icon' => 'fa-id-badge', 'lead' => 'Un cadre clair pour que chacun puisse agir sereinement, dans une dynamique collective.'])

@php $myProfile = $profiles->get($me->id); @endphp
@if ($members->contains('id', $me->id) && $myProfile?->state() === 'to_validate')
    <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center" role="status">
        <i class="fas fa-bell" aria-hidden="true"></i><span class="me-auto">Votre fiche bénévole a été mise à jour : merci d'en prendre connaissance et de la valider.</span>
        <a href="{{ route('committee.volunteers.show', $me) }}" class="btn btn-sm btn-warning">Voir ma fiche</a>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="cd-card">
            <h2><i class="fas fa-users text-primary me-2" aria-hidden="true"></i>Membres du comité</h2>
            @if ($members->isEmpty())
                <p class="small text-muted mb-0">Aucun membre du comité enregistré (Admin → Comité directeur).</p>
            @else
                <ul class="list-unstyled cw-list mb-0">
                    @foreach ($members as $m)
                        @php $p = $profiles->get($m->id); $state = $p?->state() ?? 'empty'; @endphp
                        <li class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                            <div>
                                <a href="{{ route('committee.volunteers.show', $m) }}" class="fw-semibold">{{ $m->display_name }}</a>
                                @if ($m->id === $me->id)<span class="small text-muted">(moi)</span>@endif
                                <div class="small text-muted">{{ $p?->role ?: $m->committee_function }}</div>
                            </div>
                            <span class="cw-badge cw-badge--{{ ['validated' => 'validated', 'to_validate' => 'draft', 'empty' => 'info'][$state] }}">{{ \App\Models\VolunteerProfile::STATES[$state] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
    <div class="col-lg-5">
        <div class="cd-card">
            <h2><i class="fas fa-handshake-angle text-primary me-2" aria-hidden="true"></i>Charte du bénévole</h2>
            <p class="small text-muted">Le texte commun à tous les bénévoles, affiché en tête de chaque fiche.</p>
            <details>
                <summary class="small fw-semibold" style="cursor: pointer;">Lire la charte</summary>
                <div class="cw-text small mt-2">{{ $charter }}</div>
            </details>
            <div class="d-flex flex-wrap gap-2 mt-3 cd-noprint">
                <a href="{{ route('committee.volunteers.charter') }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen me-1" aria-hidden="true"></i>Modifier la charte</a>
                <a href="{{ route('committee.volunteers.missions') }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-list me-1" aria-hidden="true"></i>Missions types</a>
            </div>
        </div>
    </div>
</div>
@endsection
