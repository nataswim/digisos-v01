@extends('layouts.committee')

@section('title', 'Fiche bénévole — ' . $user->display_name)

@section('content')
@include('committee.work._head', ['title' => 'Fiche bénévole — ' . $user->display_name, 'icon' => 'fa-id-badge', 'lead' => $profile->role ?: $function])

@php $state = $profile->exists ? $profile->state() : 'empty'; @endphp
<div class="d-flex flex-wrap gap-2 align-items-center mb-4">
    <span class="cw-badge cw-badge--{{ ['validated' => 'validated', 'to_validate' => 'draft', 'empty' => 'info'][$state] }}">
        {{ \App\Models\VolunteerProfile::STATES[$state] }}@if ($state === 'validated') le {{ $profile->validated_at->format('d/m/Y') }}@endif
    </span>
    @if ($profile->content_updated_at)<span class="small text-muted">Cadre mis à jour le {{ $profile->content_updated_at->format('d/m/Y') }}@if ($profile->editor) par {{ $profile->editor->display_name }}@endif</span>@endif
    <a href="{{ route('committee.volunteers.edit', $user) }}" class="btn btn-sm btn-outline-secondary ms-auto cd-noprint"><i class="fas fa-pen me-1" aria-hidden="true"></i>Modifier la fiche</a>
</div>

@if ($isMe && $state === 'to_validate')
    <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center cd-noprint" role="status">
        <span class="me-auto"><i class="fas fa-bell me-1" aria-hidden="true"></i>Lisez votre fiche, puis confirmez.</span>
        <form method="POST" action="{{ route('committee.volunteers.mine.validate') }}">
            @csrf
            <button class="btn btn-success"><i class="fas fa-check me-1" aria-hidden="true"></i>J'ai pris connaissance de mes missions</button>
        </form>
    </div>
@endif

@if ($state === 'empty')
    <div class="cd-card mb-4" style="height: auto;"><p class="text-muted mb-0">Le comité n'a pas encore défini le rôle et les missions de {{ $user->display_name }}.</p></div>
@endif

<div class="row g-4">
    <div class="col-lg-6">
        <section class="cd-card">
            <h2><i class="fas fa-user-tag text-primary me-2" aria-hidden="true"></i>Fonction ou rôle</h2>
            <p class="mb-3">{{ $profile->role ?: ($function ?: '—') }}</p>
            <h2><i class="fas fa-bullseye text-primary me-2" aria-hidden="true"></i>Missions</h2>
            @if ($missionTypes->isNotEmpty())
                <ul class="mb-2">@foreach ($missionTypes as $t)<li><strong>{{ $t->label }}</strong>@if ($t->description) <span class="small text-muted">— {{ $t->description }}</span>@endif</li>@endforeach</ul>
            @endif
            <div class="cw-text">{{ $profile->missions ?: ($missionTypes->isEmpty() ? '—' : '') }}</div>
        </section>
    </div>
    <div class="col-lg-6">
        <section class="cd-card">
            <h2><i class="fas fa-calendar-check text-primary me-2" aria-hidden="true"></i>Actions et interventions</h2>
            <div class="cw-text mb-3">{{ $profile->actions ?: '—' }}</div>
            <h2><i class="fas fa-scale-balanced text-primary me-2" aria-hidden="true"></i>Responsabilités</h2>
            <div class="cw-text">{{ $profile->responsibilities ?: '—' }}</div>
        </section>
    </div>
    <div class="col-12">
        <section class="cd-card">
            <h2><i class="fas fa-clock text-primary me-2" aria-hidden="true"></i>Disponibilités et compétences</h2>
            @if ($isMe)
                <form method="POST" action="{{ route('committee.volunteers.mine.update') }}" class="row g-3">
                    @csrf @method('PUT')
                    <div class="col-md-6">
                        <label for="availability" class="form-label small fw-semibold">Mes disponibilités</label>
                        <textarea id="availability" name="availability" rows="4" class="form-control" placeholder="Ex. : soirs de semaine, un samedi sur deux, pas pendant les vacances…">{{ old('availability', $profile->availability) }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label for="skills" class="form-label small fw-semibold">Mes compétences</label>
                        <textarea id="skills" name="skills" rows="4" class="form-control" placeholder="Ex. : comptabilité, graphisme, permis minibus, officiel B…">{{ old('skills', $profile->skills) }}</textarea>
                    </div>
                    <div class="col-12 cd-noprint"><button class="btn btn-primary btn-sm">Enregistrer</button></div>
                </form>
            @else
                <div class="row g-3">
                    <div class="col-md-6"><h3 class="h6 fw-bold">Disponibilités</h3><div class="cw-text">{{ $profile->availability ?: '—' }}</div></div>
                    <div class="col-md-6"><h3 class="h6 fw-bold">Compétences</h3><div class="cw-text">{{ $profile->skills ?: '—' }}</div></div>
                </div>
            @endif
        </section>
    </div>
    @if ($charter)
        <div class="col-12">
            <details class="cd-card" style="height: auto;">
                <summary class="fw-bold" style="cursor: pointer;"><i class="fas fa-handshake-angle text-primary me-2" aria-hidden="true"></i>Charte du bénévole</summary>
                <div class="cw-text small mt-3">{{ $charter }}</div>
            </details>
        </div>
    @endif
</div>
@endsection
