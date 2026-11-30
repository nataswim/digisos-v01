@extends('layouts.admin')

@section('title', 'Comité directeur')

@section('content')
@php use App\Models\CommitteeMember as CM; @endphp
<div class="container-fluid">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="fas fa-landmark text-primary me-2" aria-hidden="true"></i>Comité directeur</h1>
            <p class="text-muted mb-0 small">Comptes autorisés à consulter les bilans du site (chiffres uniquement, sans nom ni donnée financière). Les administrateurs y ont toujours accès.</p>
        </div>
        <a href="{{ route('committee.dashboard') }}" class="btn btn-outline-primary">
            <i class="fas fa-eye me-1" aria-hidden="true"></i>Voir l'espace comité
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Membres ayant accès ({{ $members->count() }})</h2>
                    @if ($members->isEmpty())
                        <p class="text-muted mb-0">Aucun compte pour l'instant. Ajoutez les membres du comité avec le formulaire.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Compte</th>
                                        <th scope="col">Fonction</th>
                                        <th scope="col">Heures des coachs</th>
                                        <th scope="col">Accès donné</th>
                                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($members as $m)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ trim(($m->user->first_name ?? '') . ' ' . ($m->user->last_name ?? '')) ?: $m->user->name }}</div>
                                                <div class="small text-muted">{{ $m->user->email }} · {{ $m->user->role?->name ?? 'sans rôle' }}</div>
                                                @if ($m->user->status !== 'active')<span class="badge bg-warning text-dark">Compte inactif : pas d'accès</span>@endif
                                            </td>
                                            <td>
                                                <form method="POST" action="{{ route('admin.committee.update', $m) }}" class="d-flex gap-1">
                                                    @csrf @method('PATCH')
                                                    <label for="function-{{ $m->id }}" class="visually-hidden">Fonction</label>
                                                    <select id="function-{{ $m->id }}" name="function" class="form-select form-select-sm" onchange="this.form.submit()">
                                                        @foreach (CM::FUNCTIONS as $k => $label)
                                                            <option value="{{ $k }}" @selected($m->function === $k)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                    <noscript><button class="btn btn-sm btn-outline-primary">OK</button></noscript>
                                                </form>
                                            </td>
                                            <td>
                                                <form method="POST" action="{{ route('admin.committee.update', $m) }}">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="hr_access" value="{{ $m->hr_access ? 0 : 1 }}">
                                                    <button type="submit" class="btn btn-sm {{ $m->hr_access ? 'btn-success' : 'btn-outline-secondary' }}" aria-pressed="{{ $m->hr_access ? 'true' : 'false' }}">
                                                        <i class="fas {{ $m->hr_access ? 'fa-check' : 'fa-lock' }} me-1" aria-hidden="true"></i>{{ $m->hr_access ? 'Accès RH' : 'Pas d\'accès' }}
                                                    </button>
                                                </form>
                                            </td>
                                            <td class="small text-muted">{{ $m->created_at?->format('d/m/Y') }}@if ($m->grantor)<br>par {{ $m->grantor->name }}@endif</td>
                                            <td class="text-end">
                                                <form method="POST" action="{{ route('admin.committee.destroy', $m) }}" onsubmit="return confirm('Retirer l\'accès à l\'espace comité directeur ?');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="fas fa-user-slash me-1" aria-hidden="true"></i>Retirer l'accès
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card border-0 shadow-sm mt-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Dernières consultations</h2>
                    @if ($views->isEmpty())
                        <p class="text-muted mb-0 small">Aucune consultation.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm mb-0 small">
                                <thead><tr><th scope="col">Date</th><th scope="col">Compte</th><th scope="col">Page</th><th scope="col">Saison</th></tr></thead>
                                <tbody>
                                    @foreach ($views as $v)
                                        <tr>
                                            <td class="text-nowrap">{{ $v->created_at?->format('d/m/Y H:i') }}</td>
                                            <td>{{ $v->user?->name ?? 'Compte supprimé' }}</td>
                                            <td>{{ $pages[$v->page][0] ?? $v->page }}</td>
                                            <td>{{ $v->season }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Donner l'accès</h2>
                    <form method="POST" action="{{ route('admin.committee.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">E-mail du compte</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" required aria-describedby="email_aide">
                            <div id="email_aide" class="form-text">La personne doit déjà avoir un compte sur le site (adhérent, coach, visiteur…). Son rôle ne change pas.</div>
                        </div>
                        <div class="mb-3">
                            <label for="function" class="form-label fw-semibold">Fonction</label>
                            <select id="function" name="function" class="form-select">
                                @foreach (CM::FUNCTIONS as $k => $label)
                                    <option value="{{ $k }}" @selected(old('function', 'membre') === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="hr_access" value="1" id="hr_access" @checked(old('hr_access'))>
                            <label class="form-check-label" for="hr_access">Voir aussi les <strong>heures des coachs</strong> (RH)</label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-user-plus me-1" aria-hidden="true"></i>Donner l'accès</button>
                    </form>
                    <hr>
                    <p class="small text-muted mb-0">
                        Le membre trouve « Bilans du comité » dans le menu de son espace. Il voit les bilans chiffrés : adhérents et licences,
                        sportif, assiduité, vie du club et site. Aucun nom d'adhérent, aucune coordonnée, aucune donnée financière.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
