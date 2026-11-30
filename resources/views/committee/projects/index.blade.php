@extends('layouts.committee')

@section('title', 'Projets du club')

@section('content')
@include('committee.work._head', ['title' => 'Projets du club', 'icon' => 'fa-diagram-project', 'lead' => 'Organisation des événements et chantiers : phases, tâches, planning des bénévoles.'])
@include('committee.projects._styles')

<div class="d-flex flex-wrap gap-2 justify-content-end mb-3 cd-noprint">
    <a href="{{ route('committee.projects.categories') }}" class="btn btn-outline-secondary"><i class="fas fa-tags me-1" aria-hidden="true"></i>Catégories</a>
    <a href="{{ route('committee.projects.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Nouveau projet</a>
</div>

<div class="row g-3 mb-4">
    @forelse ($projects as $p)
        @php $prog = \App\Models\CommitteeProject::progressOf($p->tasks); @endphp
        <div class="col-md-6 col-xl-4">
            <div class="cd-card">
                <div class="d-flex justify-content-between gap-2 mb-1">
                    <a href="{{ route('committee.projects.show', $p) }}" class="fw-bold">{{ $p->title }}</a>
                    <span class="cw-badge {{ ['preparation' => 'cw-badge--planned', 'en_cours' => 'cw-badge--doing', 'termine' => 'cw-badge--done'][$p->status] }}">{{ \App\Models\CommitteeProject::STATUSES[$p->status] }}</span>
                </div>
                <div class="small text-muted mb-2">{{ $p->event_date ? 'Le ' . $p->event_date->locale('fr')->translatedFormat('l j F Y') : 'Date à fixer' }}</div>
                @include('committee.projects._progress', ['p' => $prog])
            </div>
        </div>
    @empty
        <div class="col-12"><div class="cd-card" style="height: auto;"><p class="text-muted mb-0">Aucun projet pour l'instant.</p></div></div>
    @endforelse
</div>

@if ($myTasks->isNotEmpty())
    <div class="cd-card" style="height: auto;">
        <h2><i class="fas fa-user-check text-primary me-2" aria-hidden="true"></i>Mes tâches de projet</h2>
        <ul class="list-unstyled cw-list mb-0">
            @foreach ($myTasks as $t)
                <li class="d-flex flex-wrap gap-2 justify-content-between">
                    <span><a href="{{ route('committee.projects.show', [$t->project, 'onglet' => 'taches']) }}#tache-{{ $t->id }}">{{ $t->project->title }} · n° {{ $t->number }}</a> — {{ \Illuminate\Support\Str::limit($t->description, 90) }}</span>
                    <span class="small {{ $t->isLate() ? 'text-danger fw-bold' : 'text-muted' }}">{{ $t->due_on ? 'avant le ' . $t->due_on->format('d/m/Y') : '' }}</span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
@endsection
