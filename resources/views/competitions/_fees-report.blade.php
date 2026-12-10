{{-- Bilan d'une compétition : frais (nageurs présents, relais à part), réunions, officiels, parents accompagnateurs, notes.
     Variable : $r = CompetitionFees::report(). Utilisé dans l'admin (Frais et bilan) et l'espace Comité directeur. --}}
@php $m = fn ($c) => \App\Services\CompetitionFees::money($c); @endphp
<div class="fees-report">
    <div class="fees-kpis">
        <div class="fees-kpi"><span>Réunions</span><strong>{{ $r['sessions'] }}</strong></div>
        <div class="fees-kpi"><span>Nageurs présents</span><strong>{{ $r['swimmers']->count() }}</strong></div>
        <div class="fees-kpi"><span>Épreuves engagées</span><strong>{{ $r['entries'] }}</strong></div>
        <div class="fees-kpi"><span>Équipes de relais</span><strong>{{ $r['teams'] }}</strong></div>
        <div class="fees-kpi fees-kpi--total"><span>Total des frais</span><strong>{{ $m($r['total']) }}</strong></div>
    </div>

    <h4 class="fees-h"><i class="fas fa-person-swimming me-1" aria-hidden="true"></i>Frais par nageur
        <small>({{ $m($r['fee']) }} par épreuve · nageurs présents seulement)</small></h4>
    @if ($r['swimmers']->isEmpty())
        <p class="small text-muted">Aucun nageur présent (confirmé).</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm align-middle fees-table">
                <thead><tr><th scope="col">Nageur</th><th scope="col">Épreuves</th><th scope="col" class="text-end">Nb</th><th scope="col" class="text-end">Montant</th></tr></thead>
                <tbody>
                    @foreach ($r['swimmers'] as $s)
                        <tr>
                            <td class="fw-semibold text-nowrap">{{ $s['name'] }}</td>
                            <td class="small text-muted">{{ implode(' · ', $s['events']) ?: '—' }}</td>
                            <td class="text-end">{{ $s['count'] }}</td>
                            <td class="text-end text-nowrap">{{ $m($s['amount']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr><th colspan="2">Sous-total nageurs</th><th class="text-end">{{ $r['entries'] }}</th><th class="text-end text-nowrap">{{ $m($r['swimmersTotal']) }}</th></tr></tfoot>
            </table>
        </div>
    @endif

    <h4 class="fees-h"><i class="fas fa-people-group me-1" aria-hidden="true"></i>Frais des relais
        <small>({{ $m($r['relayFee']) }} par équipe · à part des nageurs)</small></h4>
    @if ($r['relays']->isEmpty())
        <p class="small text-muted">Aucune équipe de relais.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm align-middle fees-table">
                <thead><tr><th scope="col">Relais</th><th scope="col" class="text-end">Équipes</th><th scope="col" class="text-end">Montant</th></tr></thead>
                <tbody>
                    @foreach ($r['relays'] as $relay)
                        <tr><td class="fw-semibold">{{ $relay['title'] }}</td><td class="text-end">{{ $relay['teams'] }}</td><td class="text-end text-nowrap">{{ $m($relay['amount']) }}</td></tr>
                    @endforeach
                </tbody>
                <tfoot><tr><th>Sous-total relais</th><th class="text-end">{{ $r['teams'] }}</th><th class="text-end text-nowrap">{{ $m($r['relaysTotal']) }}</th></tr></tfoot>
            </table>
        </div>
    @endif

    <div class="fees-total">
        <span>Total : nageurs {{ $m($r['swimmersTotal']) }} + relais {{ $m($r['relaysTotal']) }}</span>
        <strong>{{ $m($r['total']) }}</strong>
    </div>
    <p class="small mb-3">
        @if ($r['invoiced'] !== null)
            Facturé par l'organisateur : <strong>{{ $m($r['invoiced']) }}</strong>
            @if ($r['invoiced'] !== $r['total'])<span class="text-muted">(écart {{ $m(abs($r['invoiced'] - $r['total'])) }})</span>@endif ·
        @endif
        @if ($r['paidOn'])
            <span class="badge text-bg-success">Payé le {{ $r['paidOn']->format('d/m/Y') }}</span>
        @elseif ($r['total'] > 0 || $r['invoiced'])
            <span class="badge text-bg-warning">À payer</span>
        @endif
    </p>

    <div class="row g-3">
        <div class="col-md-6">
            <h4 class="fees-h"><i class="fas fa-flag-checkered me-1" aria-hidden="true"></i>Officiels ({{ $r['officials']->count() }})</h4>
            @if ($r['officials']->isEmpty())<p class="small text-muted mb-0">Aucun officiel.</p>@else
                <ul class="small mb-0 ps-3">@foreach ($r['officials'] as $n)<li>{{ $n }}</li>@endforeach</ul>
            @endif
        </div>
        <div class="col-md-6">
            <h4 class="fees-h"><i class="fas fa-user-group me-1" aria-hidden="true"></i>Parents accompagnateurs ({{ $r['parents']->count() }})</h4>
            @if ($r['parents']->isEmpty())<p class="small text-muted mb-0">Aucun parent accompagnateur.</p>@else
                <ul class="small mb-0 ps-3">@foreach ($r['parents'] as $n)<li>{{ $n }}</li>@endforeach</ul>
            @endif
        </div>
    </div>

    @if ($r['notes'])
        <h4 class="fees-h mt-3"><i class="fas fa-note-sticky me-1" aria-hidden="true"></i>Notes</h4>
        <div class="fees-notes small">{!! nl2br(e($r['notes'])) !!}</div>
    @endif
</div>

@once
@push('styles')
<style>
    .fees-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: .5rem; margin-bottom: 1rem; }
    .fees-kpi { background: #f3f6f9; border-radius: 10px; padding: .55rem .75rem; }
    .fees-kpi span { display: block; font-size: .75rem; color: #5b6770; text-transform: uppercase; letter-spacing: .03em; }
    .fees-kpi strong { font-size: 1.25rem; }
    .fees-kpi--total { background: #0d47a1; color: #fff; }
    .fees-kpi--total span { color: #dbe7ff; }
    .fees-h { font-size: .95rem; font-weight: 700; margin: 1rem 0 .5rem; }
    .fees-h small { font-weight: 400; color: #6c757d; font-size: .8rem; }
    .fees-table tfoot th { border-top: 2px solid #ccd; }
    .fees-total { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .5rem; background: #fff4dd; border-left: 5px solid #efa525; border-radius: 8px; padding: .6rem .9rem; margin: .5rem 0; }
    .fees-total strong { font-size: 1.3rem; }
    .fees-notes { background: #f8f9fa; border-radius: 8px; padding: .6rem .8rem; }
</style>
@endpush
@endonce
