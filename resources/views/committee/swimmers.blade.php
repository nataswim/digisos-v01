@extends('layouts.committee')

@section('title', 'Nageurs par compétition')

@section('content')
@include('committee._head')

@if ($data['competitions']->isEmpty())
    <div class="cd-card"><p class="text-muted small mb-0">Aucune compétition pour cette saison.</p></div>
@endif

{{-- Nageurs de chaque compétition : présents, absents, sans réponse (prénom + initiale du nom) --}}
@if ($data['competitions']->isNotEmpty())
    @foreach ($data['competitions'] as $c)
        @php
            $nom = fn ($a) => $a->swimmer?->short_name ?? 'Nageur supprimé';
            $groupes = [
                ['Présents', '#157a5a', 'fa-user-check', $c->attendances->where('status', 'confirme')->map($nom)],
                ['Absents', '#b02a37', 'fa-user-xmark', $c->attendances->whereIn('status', ['absent', 'forfait'])->map(fn ($a) => $nom($a) . ($a->status === 'forfait' ? ' (forfait)' : ''))],
                ['Sans réponse', '#8a5a00', 'fa-user-clock', $c->attendances->where('status', 'convoque')->map($nom)],
            ];
        @endphp
        <div class="cd-card mb-3" style="height: auto;">
            <h3 class="h6 fw-bold mb-3">
                {{ $c->title }} <span class="text-muted fw-normal">· {{ $c->date_range }} · {{ $c->city }}</span>
            </h3>
            @if ($c->attendances->isEmpty())
                <p class="small text-muted mb-0">Aucun nageur convoqué.</p>
            @else
                <div class="row g-3">
                    @foreach ($groupes as [$titre, $couleur, $icone, $noms])
                        <div class="col-md-4">
                            <h4 class="fw-bold text-uppercase mb-2" style="font-size: .82rem; color: {{ $couleur }};">
                                <i class="fas {{ $icone }} me-1" aria-hidden="true"></i>{{ $titre }} ({{ $noms->count() }})
                            </h4>
                            @if ($noms->isEmpty())
                                <p class="small text-muted mb-0">—</p>
                            @else
                                <ul class="list-unstyled small mb-0">
                                    @foreach ($noms->sort(fn ($a, $b) => strcoll($a, $b)) as $n)<li>{{ $n }}</li>@endforeach
                                </ul>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach
    <p class="small text-muted"><i class="fas fa-lock me-1" aria-hidden="true"></i>Liste réservée au comité directeur : prénom et initiale du nom uniquement.</p>
@endif
@endsection
