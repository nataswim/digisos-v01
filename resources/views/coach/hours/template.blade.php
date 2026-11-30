@extends('layouts.coach')

@section('title', 'Ma semaine type')

@section('content')
@php use App\Support\CoachHr as H; $jours = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche']; @endphp
<div class="container-lg">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3">
        <div>
            <p class="text-uppercase small fw-semibold text-muted mb-1">Espace coach · RH</p>
            <h1 class="h3 fw-bold mb-1"><i class="fas fa-calendar-week text-primary me-2" aria-hidden="true"></i>Ma semaine type</h1>
            <p class="text-muted small mb-0">Vos horaires habituels, en période scolaire et pendant les vacances. Le bouton « Remplir cette semaine » les recopie, puis vous corrigez.</p>
        </div>
        <a href="{{ route('coach.hours.index') }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Mes heures et frais</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    <div class="row g-4">
        @foreach (H::PERIODS as $period => $label)
            <div class="col-lg-6">
                <section class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h2 class="h6 fw-bold">{{ $label }}</h2>
                        <ul class="list-unstyled mb-3">
                            @forelse ($lines->get($period, collect()) as $l)
                                <li class="d-flex flex-wrap gap-2 align-items-center py-1 border-bottom">
                                    <span class="fw-semibold" style="min-width: 5.5rem;">{{ $jours[$l->day_of_week] }}</span>
                                    <span class="font-monospace">{{ $l->starts_at }} – {{ $l->ends_at }}</span>
                                    <span>{{ H::ACTIVITIES[$l->activity] ?? $l->activity }}</span>
                                    @if ($l->comment)<span class="small text-muted">· {{ $l->comment }}</span>@endif
                                    <form method="POST" action="{{ route('coach.hours.template.destroy', $l) }}" class="ms-auto">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-link text-danger py-0">Retirer<span class="visually-hidden"> {{ $jours[$l->day_of_week] }} {{ $l->starts_at }}</span></button>
                                    </form>
                                </li>
                            @empty
                                <li class="small text-muted">Aucune ligne.</li>
                            @endforelse
                        </ul>
                        <form method="POST" action="{{ route('coach.hours.template.store') }}" class="row g-2 align-items-end">
                            @csrf
                            <input type="hidden" name="period" value="{{ $period }}">
                            <div class="col-6 col-md-4"><label for="{{ $period }}-d" class="form-label small fw-semibold mb-1">Jour</label>
                                <select id="{{ $period }}-d" name="day_of_week" class="form-select form-select-sm">@foreach ($jours as $k => $j)<option value="{{ $k }}">{{ $j }}</option>@endforeach</select></div>
                            <div class="col-3 col-md-2"><label for="{{ $period }}-s" class="form-label small fw-semibold mb-1">Début</label><input type="time" id="{{ $period }}-s" name="starts_at" required class="form-control form-control-sm"></div>
                            <div class="col-3 col-md-2"><label for="{{ $period }}-f" class="form-label small fw-semibold mb-1">Fin</label><input type="time" id="{{ $period }}-f" name="ends_at" required class="form-control form-control-sm"></div>
                            <div class="col-8 col-md-3"><label for="{{ $period }}-a" class="form-label small fw-semibold mb-1">Activité</label>
                                <select id="{{ $period }}-a" name="activity" class="form-select form-select-sm">@foreach (H::ACTIVITIES as $k => $a)<option value="{{ $k }}">{{ $a }}</option>@endforeach</select></div>
                            <div class="col-4 col-md-1"><button class="btn btn-sm btn-primary w-100" title="Ajouter">+<span class="visually-hidden"> Ajouter</span></button></div>
                        </form>
                    </div>
                </section>
            </div>
        @endforeach
    </div>
</div>
@endsection
