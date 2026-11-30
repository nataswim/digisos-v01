@extends('layouts.admin')

@section('title', 'RH coachs')

@section('content')
@php use App\Support\CoachHr as H; @endphp
<div class="container-fluid">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="fas fa-user-clock text-primary me-2" aria-hidden="true"></i>RH coachs</h1>
            <p class="text-muted mb-0 small">Les coachs de cette liste saisissent leurs heures et leurs frais (espace coach → Mes heures et frais). Pas de validation : chacun gère ses saisies.</p>
        </div>
        <a href="{{ route('committee.hr.index') }}" class="btn btn-outline-primary"><i class="fas fa-table me-1" aria-hidden="true"></i>Synthèse des heures</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Coachs suivis ({{ $tracked->count() }})</h2>
                    @forelse ($tracked as $c)
                        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between border-bottom py-2">
                            <div>
                                <a href="{{ route('committee.hr.show', $c) }}" class="fw-semibold">{{ $c->display_name }}</a>
                                <div class="small text-muted">{{ $c->email }} · {{ $c->role?->name }}</div>
                            </div>
                            <form method="POST" action="{{ route('admin.coach-hr.destroy', $c) }}" onsubmit="return confirm('Retirer ce coach de la liste ? Ses saisies sont conservées.');">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Retirer<span class="visually-hidden"> {{ $c->display_name }}</span></button>
                            </form>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Aucun coach pour l'instant.</p>
                    @endforelse

                    <form method="POST" action="{{ route('admin.coach-hr.store') }}" class="d-flex flex-wrap gap-2 align-items-end mt-3">
                        @csrf
                        <div class="flex-grow-1">
                            <label for="user_id" class="form-label small fw-semibold mb-1">Ajouter un coach (comptes coach ou admin)</label>
                            <select id="user_id" name="user_id" class="form-select" required>
                                <option value="">— choisir —</option>
                                @foreach ($candidates as $u)<option value="{{ $u->id }}">{{ $u->display_name }} ({{ $u->email }})</option>@endforeach
                            </select>
                        </div>
                        <button class="btn btn-primary">Ajouter</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Taux du club</h2>
                    <form method="POST" action="{{ route('admin.coach-hr.rates') }}">
                        @csrf @method('PUT')
                        <div class="mb-3">
                            <label for="km" class="form-label fw-semibold">Indemnité kilométrique (€ par km)</label>
                            <input type="number" id="km" name="km" step="0.001" min="0" max="5" required class="form-control" value="{{ number_format($rates['km'] / 100, 3, '.', '') }}">
                        </div>
                        <div class="mb-3">
                            <label for="meal" class="form-label fw-semibold">Forfait repas (€ par repas)</label>
                            <input type="number" id="meal" name="meal" step="0.01" min="0" max="200" required class="form-control" value="{{ number_format($rates['meal'] / 100, 2, '.', '') }}">
                        </div>
                        <div class="mb-3">
                            <label for="special" class="form-label fw-semibold">Forfait horaire spécial (€ par heure)</label>
                            <input type="number" id="special" name="special" step="0.01" min="0" max="500" required class="form-control" value="{{ number_format($rates['special'] / 100, 2, '.', '') }}" aria-describedby="special-aide">
                            <div id="special-aide" class="form-text">Appliqué aux heures de compétition et aux heures d'un jour férié.</div>
                        </div>
                        <button class="btn btn-primary w-100">Enregistrer les taux</button>
                        <p class="small text-muted mt-2 mb-0">Les nouveaux taux s'appliquent aux nouvelles saisies ; chaque ligne déjà saisie garde son taux.</p>
                    </form>
                    <hr>
                    <p class="small text-muted mb-0">Qui voit les heures de tous les coachs : les administrateurs, et les membres du comité avec « Accès RH » (Gestion → Comité directeur (accès)).</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
