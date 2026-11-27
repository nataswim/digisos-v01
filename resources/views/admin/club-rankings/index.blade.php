@extends('layouts.admin')

@section('title', 'Ranking du club')

@section('content')
@php use App\Models\ClubRanking as R; @endphp
<div class="container-fluid">
    @include('admin.club-rankings._nav', ['active' => 'index'])

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Saisons importées</h2>
                    @if ($scopes->isEmpty())
                        <p class="text-muted mb-3">Aucun classement pour l'instant.</p>
                        <a href="{{ route('admin.club-rankings.create') }}" class="btn btn-primary">
                            <i class="fas fa-file-import me-1" aria-hidden="true"></i>Importer une première saison
                        </a>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Saison</th>
                                        <th scope="col">Sexe</th>
                                        <th scope="col">Bassin</th>
                                        <th scope="col" class="text-end">Lignes</th>
                                        <th scope="col" class="text-end">Nageurs</th>
                                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($scopes as $s)
                                        <tr>
                                            <td class="fw-semibold text-nowrap">{{ R::seasonLabel($s->season) }}</td>
                                            <td>{{ R::SEXES[$s->sex] ?? $s->sex }}</td>
                                            <td>{{ $s->pool }} m</td>
                                            <td class="text-end">{{ $s->total }}</td>
                                            <td class="text-end">{{ $s->swimmers }}</td>
                                            <td class="text-end text-nowrap">
                                                <a href="{{ route('club-rankings.index', ['saison' => $s->season, 'sexe' => $s->sex, 'bassin' => $s->pool]) }}"
                                                   class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" title="Voir">
                                                    <i class="fas fa-eye" aria-hidden="true"></i><span class="visually-hidden">Voir {{ R::seasonLabel($s->season) }} (nouvel onglet)</span>
                                                </a>
                                                <form method="POST" action="{{ route('admin.club-rankings.destroy') }}" class="d-inline"
                                                      onsubmit="return confirm('Supprimer ce classement ({{ R::seasonLabel($s->season) }}, {{ R::SEXES[$s->sex] ?? $s->sex }}, {{ $s->pool }} m) ?');">
                                                    @csrf @method('DELETE')
                                                    <input type="hidden" name="season" value="{{ $s->season }}">
                                                    <input type="hidden" name="sex" value="{{ $s->sex }}">
                                                    <input type="hidden" name="pool" value="{{ $s->pool }}">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer">
                                                        <i class="fas fa-trash" aria-hidden="true"></i><span class="visually-hidden">Supprimer</span>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="form-text mb-0 mt-2">Réimporter une saison, un sexe et un bassin remplace leur classement : pas de doublon.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-1">Masquer un nageur</h2>
                    <p class="small text-muted">À la demande d'un nageur ou de sa famille : il disparaît de toutes les saisons, même après un nouvel import.</p>

                    <form method="GET" action="{{ route('admin.club-rankings.index') }}" class="input-group mb-3" role="search">
                        <label for="q" class="visually-hidden">Nom ou prénom</label>
                        <input type="search" id="q" name="q" value="{{ $search }}" class="form-control" placeholder="Nom ou prénom">
                        <button class="btn btn-outline-primary" type="submit"><i class="fas fa-search" aria-hidden="true"></i><span class="visually-hidden">Rechercher</span></button>
                    </form>

                    @if ($search !== '')
                        @forelse ($found as $f)
                            <div class="d-flex align-items-center justify-content-between border-bottom py-2">
                                <span>{{ mb_strtoupper($f->last_name) }} {{ $f->first_name }} <span class="text-muted small">({{ $f->birth_year }}) · {{ $f->total }} ligne(s)</span></span>
                                <form method="POST" action="{{ route('admin.club-rankings.visibility') }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="last_name" value="{{ $f->last_name }}">
                                    <input type="hidden" name="first_name" value="{{ $f->first_name }}">
                                    <input type="hidden" name="birth_year" value="{{ $f->birth_year }}">
                                    <input type="hidden" name="hidden" value="1">
                                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fas fa-eye-slash me-1" aria-hidden="true"></i>Masquer</button>
                                </form>
                            </div>
                        @empty
                            <p class="small text-muted">Aucun nageur trouvé.</p>
                        @endforelse
                    @endif

                    <h3 class="h6 fw-bold mt-4">Nageurs masqués ({{ $hidden->count() }})</h3>
                    @forelse ($hidden as $h)
                        <div class="d-flex align-items-center justify-content-between border-bottom py-2">
                            <span>{{ mb_strtoupper($h->last_name) }} {{ $h->first_name }} <span class="text-muted small">({{ $h->birth_year }})</span></span>
                            <form method="POST" action="{{ route('admin.club-rankings.visibility') }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="last_name" value="{{ $h->last_name }}">
                                <input type="hidden" name="first_name" value="{{ $h->first_name }}">
                                <input type="hidden" name="birth_year" value="{{ $h->birth_year }}">
                                <input type="hidden" name="hidden" value="0">
                                <button class="btn btn-sm btn-outline-success" type="submit"><i class="fas fa-eye me-1" aria-hidden="true"></i>Réafficher</button>
                            </form>
                        </div>
                    @empty
                        <p class="small text-muted mb-0">Aucun.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
