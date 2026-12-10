@extends('layouts.committee')

@section('title', 'Heures des coachs')

@section('content')
@php use App\Support\CoachHr as H; $fmt = fn ($m) => $m ? H::duration($m) : '–'; @endphp
@include('committee.work._head', ['title' => 'Heures des coachs — saison ' . $season, 'icon' => 'fa-user-clock', 'lead' => 'Synthèse des heures saisies par les coachs : semaine, mois et total de la saison.'])

<form method="GET" class="d-flex flex-wrap gap-2 align-items-end mb-4 cd-noprint">
    <div>
        <label for="saison" class="form-label small fw-semibold mb-1">Saison</label>
        <select id="saison" name="saison" class="form-select form-select-sm" onchange="this.form.submit()">
            @foreach ($seasons as $s)<option value="{{ $s }}" @selected($s === $season)>{{ $s }}</option>@endforeach
        </select>
    </div>
    <noscript><button class="btn btn-sm btn-outline-primary">Afficher</button></noscript>
    <a href="{{ route('committee.hr.simulations.index') }}" class="btn btn-sm btn-primary ms-auto"><i class="fas fa-calculator me-1" aria-hidden="true"></i>Simulations de saison</a>
</form>

@if ($coaches->isEmpty())
    <div class="cd-card" style="height: auto;"><p class="text-muted mb-0">Aucun coach suivi. L'admin les choisit dans Gestion → RH coachs.</p></div>
@else
    <div class="cd-card mb-4" style="height: auto;">
        <h2>Récapitulatif</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 cd-table">
                <thead><tr><th scope="col">Coach</th><th scope="col" class="text-end">Cette semaine</th><th scope="col" class="text-end">Ce mois</th><th scope="col" class="text-end">Saison</th><th scope="col" class="text-end">dont vacances</th><th scope="col" class="text-end">dont compétition / férié</th><th scope="col" class="text-end">dont forfaits</th><th scope="col"><span class="visually-hidden">Détail</span></th></tr></thead>
                <tbody>
                    @foreach ($coaches as $c)
                        @php $g = $grid[$c->id]; @endphp
                        <tr>
                            <td class="fw-semibold">{{ $c->display_name }}</td>
                            <td class="text-end">{{ $fmt($g['week']) }}</td>
                            <td class="text-end">{{ $fmt($g['month']) }}</td>
                            <td class="text-end fw-bold">{{ $fmt($g['season']) }}</td>
                            <td class="text-end">{{ $fmt($g['vacances']) }}</td>
                            <td class="text-end">{{ $fmt($g['special']) }}</td>
                            <td class="text-end">{{ $fmt($g['packages']) }}</td>
                            <td class="text-end text-nowrap cd-noprint"><a href="{{ route('committee.hr.show', $c) }}" class="btn btn-sm btn-outline-primary">Détail<span class="visually-hidden"> : {{ $c->display_name }}</span></a></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="fw-bold"><td>Total</td>
                        <td class="text-end">{{ $fmt($grid->sum('week')) }}</td><td class="text-end">{{ $fmt($grid->sum('month')) }}</td>
                        <td class="text-end">{{ $fmt($grid->sum('season')) }}</td><td class="text-end">{{ $fmt($grid->sum('vacances')) }}</td><td class="text-end">{{ $fmt($grid->sum('special')) }}</td><td class="text-end">{{ $fmt($grid->sum('packages')) }}</td><td></td></tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="cd-card" style="height: auto;">
                <h2>Par semaine</h2>
                <div class="table-responsive" style="max-height: 32rem;">
                    <table class="table table-sm align-middle mb-0 cd-table">
                        <thead><tr><th scope="col">Semaine du</th>@foreach ($coaches as $c)<th scope="col" class="text-end">{{ $c->first_name ?: $c->display_name }}</th>@endforeach<th scope="col" class="text-end">Total</th></tr></thead>
                        <tbody>
                            @foreach ($weeks as $w)
                                @php $k = $w->toDateString(); $tot = $coaches->sum(fn ($c) => $grid[$c->id]['weeks'][$k]); @endphp
                                <tr>
                                    <td class="text-nowrap">{{ $w->format('d/m/Y') }}</td>
                                    @foreach ($coaches as $c)
                                        <td class="text-end"><a href="{{ route('committee.hr.show', [$c, 'semaine' => $k]) }}" class="text-decoration-none">{{ $fmt($grid[$c->id]['weeks'][$k]) }}</a></td>
                                    @endforeach
                                    <td class="text-end fw-semibold">{{ $fmt($tot) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="cd-card" style="height: auto;">
                <h2>Par mois</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 cd-table">
                        <thead><tr><th scope="col">Mois</th>@foreach ($coaches as $c)<th scope="col" class="text-end">{{ $c->first_name ?: $c->display_name }}</th>@endforeach<th scope="col" class="text-end">Total</th></tr></thead>
                        <tbody>
                            @foreach ($months as $m)
                                @php $k = $m->format('Y-m'); $tot = $coaches->sum(fn ($c) => $grid[$c->id]['months'][$k]); @endphp
                                <tr>
                                    <td class="text-nowrap">{{ ucfirst($m->locale('fr')->translatedFormat('F Y')) }}</td>
                                    @foreach ($coaches as $c)<td class="text-end">{{ $fmt($grid[$c->id]['months'][$k]) }}</td>@endforeach
                                    <td class="text-end fw-semibold">{{ $fmt($tot) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
