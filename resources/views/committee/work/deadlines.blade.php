@extends('layouts.committee')

@section('title', 'Échéancier')

@section('content')
@php use App\Models\CommitteeDeadline as D; $badge = ['late' => 'late', 'soon' => 'doing', 'later' => 'planned', 'done' => 'done']; @endphp
@include('committee.work._head', ['title' => 'Échéancier administratif', 'icon' => 'fa-calendar-day', 'lead' => 'Les dates à ne pas oublier. Une échéance passe en « Bientôt » quand le rappel commence.'])

<div class="cd-card mb-4 cd-noprint" style="height: auto;">
    <details @if ($errors->any()) open @endif>
        <summary class="btn btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Nouvelle échéance</summary>
        <form method="POST" action="{{ route('committee.deadlines.store') }}" class="mt-3">
            @csrf
            @include('committee.work._deadline-fields', ['members' => $members, 'prefix' => 'ndl'])
            <button class="btn btn-primary btn-sm mt-2">Ajouter</button>
        </form>
    </details>
</div>

<div class="cd-card mb-4" style="height: auto;">
    <h2>À faire</h2>
    @forelse ($pending as $dl)
        @php $s = $dl->state(); @endphp
        <div class="d-flex flex-wrap gap-2 align-items-start justify-content-between py-2 border-bottom">
            <div class="flex-grow-1" style="min-width: 14rem;">
                <span class="fw-semibold">{{ $dl->title }}</span>
                <div class="small text-muted">Avant le {{ $dl->due_on->format('d/m/Y') }} ({{ $dl->due_on->locale('fr')->diffForHumans(today(), ['syntax' => \Carbon\CarbonInterface::DIFF_RELATIVE_TO_NOW, 'parts' => 1]) }})@if ($dl->responsible) · {{ $dl->responsible->display_name }}@endif</div>
                @if ($dl->details)<div class="small cw-text">{{ $dl->details }}</div>@endif
            </div>
            <div class="d-flex flex-wrap gap-1 align-items-center">
                <span class="cw-badge cw-badge--{{ $badge[$s] }}">{{ D::STATES[$s] }}</span>
                <form method="POST" action="{{ route('committee.deadlines.toggle', $dl) }}" class="cd-noprint">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-success py-0">Fait<span class="visually-hidden"> : {{ $dl->title }}</span></button></form>
                <a href="{{ route('committee.deadlines.edit', $dl) }}" class="btn btn-sm btn-link py-0 cd-noprint">Modifier<span class="visually-hidden"> : {{ $dl->title }}</span></a>
            </div>
        </div>
    @empty
        <p class="text-muted small mb-0">Aucune échéance à venir.</p>
    @endforelse
</div>

@if ($done->isNotEmpty())
    <div class="cd-card" style="height: auto;">
        <h2>Faites récemment</h2>
        @foreach ($done as $dl)
            <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between py-1 small">
                <span><span class="text-decoration-line-through">{{ $dl->title }}</span> <span class="text-muted">· faite le {{ $dl->done_at->format('d/m/Y') }}</span></span>
                <form method="POST" action="{{ route('committee.deadlines.toggle', $dl) }}" class="cd-noprint">@csrf @method('PATCH')<button class="btn btn-sm btn-link py-0">Rouvrir<span class="visually-hidden"> : {{ $dl->title }}</span></button></form>
            </div>
        @endforeach
    </div>
@endif
@endsection
