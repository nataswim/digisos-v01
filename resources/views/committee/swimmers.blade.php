@extends('layouts.committee')

@section('title', 'Nageurs par compétition')

@section('content')
@include('committee._head')
@php
    $sum = $data['summary'];
    $m = fn ($c) => \App\Services\CompetitionFees::money($c);
@endphp

@if ($data['competitions']->isEmpty())
    <div class="cd-card"><p class="text-muted small mb-0">Aucune compétition pour cette saison.</p></div>
@else
    {{-- Récapitulatif de la saison --}}
    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Frais de la saison', 'value' => $m($sum['total']), 'color' => '#0d47a1', 'icon' => 'fa-euro-sign'])</div>
        <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Dont nageurs · relais', 'value' => $m($sum['swimmersTotal']), 'color' => '#157a5a'])
            <div class="small text-muted mt-1">Relais : {{ $m($sum['relaysTotal']) }}</div></div>
        <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Épreuves engagées · équipes de relais', 'value' => $sum['entries'] . ' · ' . $sum['teams'], 'color' => '#b84d0e'])</div>
        <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Coût moyen par nageur', 'value' => $m($sum['average']), 'color' => '#7b1fa2'])
            <div class="small text-muted mt-1">{{ $sum['swimmers'] }} nageur(s) présent(s) au moins une fois</div></div>
    </div>
    <div class="cd-card mb-4" style="height: auto;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <strong class="me-1">Par catégorie :</strong>
                @foreach ($sum['byCategory'] as $cat)
                    <span class="badge rounded-pill" style="background: {{ $cat['color'] }};">{{ $cat['label'] }} · {{ $cat['count'] }} · {{ $m($cat['total']) }}</span>
                @endforeach
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <span class="small">Facturé : <strong>{{ $m($sum['invoiced']) }}</strong> · Reste à payer : <strong class="text-danger">{{ $m($sum['toPay']) }}</strong></span>
                <a href="{{ route('committee.swimmers.csv', ['saison' => $season]) }}" class="btn btn-sm btn-outline-dark cd-noprint"><i class="fas fa-file-csv me-1" aria-hidden="true"></i>Export CSV</a>
            </div>
        </div>
    </div>

    {{-- Les 10 nageurs avec le plus de frais d'engagement --}}
    @if ($data['topCost']->isNotEmpty())
        @php $max = max(1, $data['topCost']->max('amount')); @endphp
        <section class="cd-card mb-4" style="height: auto;" aria-labelledby="top-frais">
            <h2 id="top-frais"><i class="fas fa-ranking-star text-primary me-2" aria-hidden="true"></i>Les {{ $data['topCost']->count() }} nageurs avec le plus de frais de compétition</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-1 cd-table">
                    <thead><tr><th scope="col" style="width: 2.5rem;">#</th><th scope="col">Nageur</th><th scope="col" class="text-center">Compétitions</th><th scope="col" class="text-center">Épreuves</th><th scope="col" class="text-end">Frais</th><th scope="col" style="width: 28%;"><span class="visually-hidden">Part</span></th></tr></thead>
                    <tbody>
                        @foreach ($data['topCost'] as $i => $t)
                            <tr>
                                <td class="fw-bold text-muted">{{ $i + 1 }}</td>
                                <th scope="row" class="fw-semibold">{{ $t['name'] }}</th>
                                <td class="text-center">{{ $t['competitions'] }}</td>
                                <td class="text-center">{{ $t['entries'] }}</td>
                                <td class="text-end fw-bold">{{ $m($t['amount']) }}</td>
                                <td><div class="progress" style="height: .5rem;" role="presentation"><div class="progress-bar" style="width: {{ round($t['amount'] * 100 / $max) }}%; background: #0d47a1;"></div></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="small text-muted mb-0">Engagements individuels seulement : les relais sont facturés par équipe et ne sont pas répartis entre les nageurs.</p>
        </section>
    @endif

    {{-- Une fiche par compétition --}}
    @foreach ($data['competitions'] as $c)
        @php
            $r = $data['reports'][$c->id];
            $nom = fn ($a) => $a->swimmer?->short_name ?? 'Nageur supprimé';
            $groupes = [
                ['Présents', '#157a5a', 'fa-user-check', $c->attendances->where('status', 'confirme')->map($nom)],
                ['Absents', '#b02a37', 'fa-user-xmark', $c->attendances->whereIn('status', ['absent', 'forfait'])->map(fn ($a) => $nom($a) . ($a->status === 'forfait' ? ' (forfait)' : ''))],
                ['Sans réponse', '#8a5a00', 'fa-user-clock', $c->attendances->where('status', 'convoque')->map($nom)],
            ];
        @endphp
        <article class="cd-card mb-3 comp-fiche" id="competition-{{ $c->id }}" style="height: auto;">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <h3 class="h6 fw-bold mb-0">
                    {{ $c->title }} <span class="badge" style="background: {{ $c->category_color }};">{{ $c->category_label }}</span>
                    <span class="text-muted fw-normal d-block small mt-1">{{ $c->date_range }} · {{ $c->city }} · {{ $r['sessions'] }} réunion(s) · total des frais <strong class="text-body">{{ $m($r['total']) }}</strong></span>
                </h3>
                <div class="d-flex gap-2 cd-noprint">
                    <a href="{{ route('committee.swimmers.pdf', $c) }}" class="btn btn-sm btn-outline-danger"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>PDF du bilan</a>
                    @if (auth()->user()->hasRole('admin'))
                        <a href="{{ route('admin.competitions.fees.edit', $c) }}" class="btn btn-sm btn-outline-success"><i class="fas fa-pen me-1" aria-hidden="true"></i>Modifier les frais</a>
                    @endif
                </div>
            </div>

            @if ($c->attendances->isEmpty())
                <p class="small text-muted">Aucun nageur convoqué.</p>
            @else
                <div class="row g-3 mb-2">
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

            @php $res = app(\App\Services\CompetitionResults::class)->display($c, true)['stats']; @endphp
            @if ($res)
                <p class="small mb-2 comp-resultats">
                    <i class="fas fa-medal text-warning me-1" aria-hidden="true"></i><strong>Résultats :</strong>
                    {{ $res['swimmers'] }} nageur(s) · {{ $res['starts'] }} course(s) · <strong>{{ $res['podiums'] }} podium(s)</strong> dont {{ $res['gold'] }} victoire(s) · <strong>{{ $res['records'] }} record(s) perso</strong>
                    · <a href="{{ route('competitions.show', $c) }}#resultats" class="cd-noprint">voir le détail</a>
                </p>
            @endif

            <details class="comp-bilan" @if ($r['total'] > 0 || $r['invoiced'] || $r['notes']) open @endif>
                <summary class="fw-bold">Frais et bilan détaillés @if (! $r['total'])<span class="fw-normal text-muted small">(aucun frais saisi)</span>@endif</summary>
                <div class="pt-2">@include('competitions._fees-report', ['r' => $r])</div>
            </details>
        </article>
    @endforeach
    <p class="small text-muted"><i class="fas fa-lock me-1" aria-hidden="true"></i>Page réservée aux administrateurs et au comité directeur. Les frais sont saisis par l'administrateur dans « Compétitions › Frais et bilan ».</p>
@endif
@endsection

@push('styles')
<style>
    .comp-bilan > summary { cursor: pointer; color: #0d47a1; margin: .5rem 0; }
    @media print { .comp-fiche { break-inside: avoid; } }
</style>
@endpush
