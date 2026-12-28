@extends('layouts.coach')

@section('title', 'Séances en tableau')

@push('styles')
<style>
    .st-table th { white-space: nowrap; font-size: .8rem; text-transform: uppercase; letter-spacing: .02em; color: #64748b; }
    .st-table th a { color: inherit; text-decoration: none; }
    .st-table th a:hover { color: #0f172a; }
    .st-table td { vertical-align: middle; }
    .st-table .st-sticky { position: sticky; left: 0; background: #fff; z-index: 1; }
    .st-table .st-title { min-width: 220px; }
    .st-bar { position: sticky; bottom: 0; z-index: 5; }
</style>
@endpush

@section('content')
@php
    use App\Models\TrainingSession as TS;
    use App\Http\Controllers\Coach\TrainingTableController as TT;
    $base = array_filter(['du' => $f['periode'] ? null : $f['du']->toDateString(), 'au' => $f['periode'] ? null : $f['au']->toDateString(), 'periode' => $f['periode'], 'type' => $f['type'], 'groupe' => $f['groupe'], 'statut' => $f['statut'], 'q' => $f['q'] ?: null]);
    $sortLink = function (string $key, string $label) use ($base, $f) {
        $active = $f['tri'] === $key;
        $dir = $active && $f['sens'] === 'asc' ? 'desc' : 'asc';
        $icon = $active ? ($f['sens'] === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort text-black-50';
        $aria = $active ? ($f['sens'] === 'asc' ? 'ascending' : 'descending') : 'none';
        return ['url' => route('coach.training.table', $base + ['tri' => $key, 'sens' => $dir]), 'label' => $label, 'icon' => $icon, 'aria' => $aria];
    };
@endphp
<div class="container-xl">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Séances & entraînements</h1>
            <p class="text-muted mb-0">Du {{ $f['du']->translatedFormat('j F Y') }} au {{ $f['au']->translatedFormat('j F Y') }}</p>
        </div>
        <div class="btn-group" role="group" aria-label="Affichage">
            <a href="{{ route('coach.training.index') }}" class="btn btn-outline-primary"><i class="fas fa-calendar-week me-1" aria-hidden="true"></i>Semaine</a>
            <a href="{{ route('coach.training.table') }}" class="btn btn-primary" aria-current="page"><i class="fas fa-table-list me-1" aria-hidden="true"></i>Tableau</a>
        </div>
    </div>

    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="alert alert-warning">{{ session('error') }}</div>@endif
    @error('ids')<div class="alert alert-warning">{{ $message }}</div>@enderror

    {{-- Période et filtres --}}
    <form method="GET" class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Période">
                @foreach (TT::PERIODS as $key => $label)
                    <a href="{{ route('coach.training.table', array_filter(['periode' => $key, 'type' => $f['type'], 'groupe' => $f['groupe'], 'statut' => $f['statut'], 'q' => $f['q'] ?: null])) }}"
                       class="btn btn-sm {{ $f['periode'] === $key ? 'btn-primary' : 'btn-outline-secondary' }}" @if ($f['periode'] === $key) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </div>
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-2"><label for="du" class="form-label small mb-1">Du</label><input type="date" id="du" name="du" value="{{ $f['du']->toDateString() }}" class="form-control form-control-sm"></div>
                <div class="col-6 col-md-2"><label for="au" class="form-label small mb-1">Au</label><input type="date" id="au" name="au" value="{{ $f['au']->toDateString() }}" class="form-control form-control-sm"></div>
                <div class="col-6 col-md-2"><label for="type" class="form-label small mb-1">Type</label>
                    <select id="type" name="type" class="form-select form-select-sm"><option value="">Tous</option>@foreach (TS::TYPES as $k => [$l])<option value="{{ $k }}" @selected($f['type'] === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-6 col-md-2"><label for="groupe" class="form-label small mb-1">Groupe</label>
                    <select id="groupe" name="groupe" class="form-select form-select-sm"><option value="">Tous</option>@foreach ($groups as $g)<option value="{{ $g->id }}" @selected($f['groupe'] === $g->id)>{{ $g->name }}</option>@endforeach</select></div>
                <div class="col-6 col-md-1"><label for="statut" class="form-label small mb-1">Statut</label>
                    <select id="statut" name="statut" class="form-select form-select-sm"><option value="">Tous</option>@foreach (TS::STATUSES as $k => $l)<option value="{{ $k }}" @selected($f['statut'] === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-6 col-md-2"><label for="q" class="form-label small mb-1">Rechercher</label><input type="search" id="q" name="q" value="{{ $f['q'] }}" placeholder="Titre, objectif…" class="form-control form-control-sm"></div>
                <div class="col-12 col-md-1 d-grid"><button class="btn btn-sm btn-outline-primary">Filtrer</button></div>
            </div>
        </div>
    </form>

    {{-- Totaux --}}
    <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
        <span><strong>{{ $totals['count'] }}</strong> séance(s)</span>
        @if ($totals['km'])<span class="text-muted"><i class="fas fa-person-swimming me-1" style="color: {{ TS::TYPES['natation'][2] }}" aria-hidden="true"></i>{{ number_format($totals['km'], 1, ',', ' ') }} km nagés</span>@endif
        @if ($totals['hours'])<span class="text-muted"><i class="fas fa-dumbbell me-1" style="color: {{ TS::TYPES['ppg'][2] }}" aria-hidden="true"></i>{{ number_format($totals['hours'], 1, ',', ' ') }} h hors bassin</span>@endif
        <a href="{{ route('coach.training.table.csv', $base + ['du' => $f['du']->toDateString(), 'au' => $f['au']->toDateString(), 'tri' => $f['tri'], 'sens' => $f['sens']]) }}" class="btn btn-sm btn-outline-secondary ms-auto"><i class="fas fa-file-csv me-1" aria-hidden="true"></i>Exporter le tableau (CSV)</a>
    </div>

    @if ($sessions->isEmpty())
        <div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">
            <i class="fas fa-table-list fa-2x mb-3" aria-hidden="true"></i>
            <p class="mb-0">Aucune séance sur cette période{{ $f['type'] || $f['groupe'] || $f['statut'] || $f['q'] ? ' pour ces filtres' : '' }}.</p>
        </div></div>
    @else
        <form method="POST" action="{{ route('coach.training.table.bulk') }}" id="st-form">
            @csrf
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 st-table">
                        <caption class="visually-hidden">Séances du {{ $f['du']->format('d/m/Y') }} au {{ $f['au']->format('d/m/Y') }}</caption>
                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="st-sticky"><input type="checkbox" class="form-check-input" id="st-all" aria-label="Tout cocher"></th>
                                @foreach ([['date', 'Date'], ['type', 'Type'], ['titre', 'Titre']] as [$k, $l])
                                    @php $s = $sortLink($k, $l); @endphp
                                    <th scope="col" aria-sort="{{ $s['aria'] }}"><a href="{{ $s['url'] }}">{{ $l }} <i class="fas {{ $s['icon'] }}" aria-hidden="true"></i></a></th>
                                @endforeach
                                <th scope="col">Groupes</th>
                                @foreach ([['nageurs', 'Nageurs'], ['volume', 'Volume'], ['statut', 'Statut']] as [$k, $l])
                                    @php $s = $sortLink($k, $l); @endphp
                                    <th scope="col" aria-sort="{{ $s['aria'] }}" class="{{ $k === 'statut' ? '' : 'text-end' }}"><a href="{{ $s['url'] }}">{{ $l }} <i class="fas {{ $s['icon'] }}" aria-hidden="true"></i></a></th>
                                @endforeach
                                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sessions as $s)
                                @php [$tl, $ti, $tc] = TS::TYPES[$s->type]; @endphp
                                <tr>
                                    <td class="st-sticky"><input type="checkbox" name="ids[]" value="{{ $s->id }}" class="form-check-input st-check" aria-label="Choisir {{ $s->title }}"></td>
                                    <td class="text-nowrap">{{ $s->session_date->translatedFormat('D d/m') }}<span class="d-none d-xl-inline text-muted">/{{ $s->session_date->format('y') }}</span></td>
                                    <td class="text-nowrap"><span class="badge" style="background: {{ $tc }}"><i class="fas {{ $ti }} me-1" aria-hidden="true"></i>{{ ['natation' => 'Natation', 'ppg' => 'PPG', 'maison' => 'Maison', 'ecole' => 'École', 'divers' => 'Divers'][$s->type] ?? $tl }}</span></td>
                                    <td class="st-title"><a href="{{ route('coach.training.show', $s) }}" class="fw-semibold text-decoration-none">{{ $s->title }}</a>
                                        @if ($s->objective)<div class="small text-muted text-truncate" style="max-width: 320px">{{ $s->objective }}</div>@endif</td>
                                    <td class="small">{{ $s->groups->pluck('name')->implode(', ') ?: '—' }}</td>
                                    <td class="text-end">{{ $s->swimmers_count ?: '—' }}</td>
                                    <td class="text-end text-nowrap">{{ $s->volume_label ?? '—' }}</td>
                                    <td>@if ($s->isInternal())<span class="badge bg-light text-dark border">Coachs</span>@elseif ($s->isPublished())<span class="badge bg-success">Publiée</span>@else<span class="badge bg-secondary">Brouillon</span>@endif</td>
                                    <td class="text-end text-nowrap">
                                        <div class="btn-group">
                                            <a href="{{ route('coach.training.edit', $s) }}" class="btn btn-sm btn-outline-secondary" title="Modifier"><i class="fas fa-pen" aria-hidden="true"></i><span class="visually-hidden">Modifier {{ $s->title }}</span></a>
                                            <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false"><span class="visually-hidden">Autres actions pour {{ $s->title }}</span></button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li><a class="dropdown-item" href="{{ route('coach.training.show', $s) }}"><i class="fas fa-eye fa-fw me-2" aria-hidden="true"></i>Voir</a></li>
                                                <li><button type="submit" form="dup-{{ $s->id }}" class="dropdown-item"><i class="fas fa-copy fa-fw me-2" aria-hidden="true"></i>Dupliquer (une semaine plus tard)</button></li>
                                                <li><a class="dropdown-item" href="{{ route('coach.transfer.session', $s) }}"><i class="fas fa-file-export fa-fw me-2" aria-hidden="true"></i>Exporter (JSON)</a></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Actions groupées --}}
            <div class="st-bar card border-0 shadow mt-2 d-none" id="st-bar">
                <div class="card-body py-2 d-flex flex-wrap align-items-center gap-2">
                    <strong><span id="st-count">0</span> cochée(s)</strong>
                    <button name="action" value="publier" class="btn btn-sm btn-success"><i class="fas fa-paper-plane me-1" aria-hidden="true"></i>Publier</button>
                    <button name="action" value="brouillon" class="btn btn-sm btn-outline-secondary"><i class="fas fa-eye-slash me-1" aria-hidden="true"></i>Repasser en brouillon</button>
                    <button name="action" value="exporter" class="btn btn-sm btn-outline-primary"><i class="fas fa-file-export me-1" aria-hidden="true"></i>Exporter la sélection (JSON)</button>
                    <span class="small text-muted ms-auto">La publication prévient les familles des nageurs choisis.</span>
                </div>
            </div>
        </form>
        @foreach ($sessions as $s)
            <form method="POST" action="{{ route('coach.training.duplicate', $s) }}" id="dup-{{ $s->id }}" class="d-none">@csrf</form>
        @endforeach

        <div class="mt-3">{{ $sessions->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(() => {
    const all = document.getElementById('st-all');
    if (!all) return;
    const checks = [...document.querySelectorAll('.st-check')];
    const bar = document.getElementById('st-bar');
    const count = document.getElementById('st-count');
    const refresh = () => {
        const n = checks.filter(c => c.checked).length;
        count.textContent = n;
        bar.classList.toggle('d-none', n === 0);
        all.checked = n === checks.length;
        all.indeterminate = n > 0 && n < checks.length;
    };
    all.addEventListener('change', () => { checks.forEach(c => c.checked = all.checked); refresh(); });
    checks.forEach(c => c.addEventListener('change', refresh));
})();
</script>
@endpush
