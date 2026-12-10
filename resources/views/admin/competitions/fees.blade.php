@extends('layouts.admin')

@section('title', 'Frais et bilan — ' . $competition->title)

@section('content')
@php $e = fn ($c) => \App\Services\CompetitionFees::toEuros($c); @endphp
<div class="competitions-admin">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1">Frais et bilan</h1>
            <p class="mb-0 text-muted"><strong class="text-body">{{ $competition->title }}</strong> — {{ $competition->date_range }}, {{ $competition->city }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('committee.swimmers', ['saison' => $competition->season]) }}#competition-{{ $competition->id }}" class="btn btn-outline-danger btn-sm">
                <i class="fas fa-landmark me-1" aria-hidden="true"></i>Voir dans l'espace Comité
            </a>
            <a href="{{ route('admin.competitions.entries.index', $competition) }}" class="btn btn-outline-secondary btn-sm">Convocations et épreuves</a>
            <a href="{{ route('admin.competitions.program.edit', $competition) }}" class="btn btn-outline-secondary btn-sm">Grille du programme</a>
            <a href="{{ route('admin.competitions.edit', $competition) }}" class="btn btn-outline-secondary btn-sm">Encadrement (officiels, parents)</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-5">
            <form method="POST" action="{{ route('admin.competitions.fees.update', $competition) }}" class="card border-0 shadow-sm">
                @csrf
                @method('PUT')
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3"><i class="fas fa-euro-sign text-primary me-2" aria-hidden="true"></i>Tarifs de cette compétition</h2>
                    <div class="row g-3 mb-2">
                        <div class="col-6">
                            <label for="fee_event" class="form-label fw-semibold">Par épreuve</label>
                            <div class="input-group">
                                <input type="text" inputmode="decimal" id="fee_event" name="fee_event" class="form-control" value="{{ old('fee_event', $e($competition->fee_event_cents)) }}">
                                <span class="input-group-text">€</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <label for="fee_relay" class="form-label fw-semibold">Par équipe de relais</label>
                            <div class="input-group">
                                <input type="text" inputmode="decimal" id="fee_relay" name="fee_relay" class="form-control" value="{{ old('fee_relay', $e($competition->fee_relay_cents)) }}">
                                <span class="input-group-text">€</span>
                            </div>
                        </div>
                    </div>
                    <p class="form-text mt-0">Exemple : un nageur présent engagé sur 5 épreuves à 5 € = 25 €. Seuls les nageurs présents (confirmés) sont comptés ; les épreuves viennent des convocations.</p>

                    <h2 class="h6 fw-bold mt-4 mb-2"><i class="fas fa-people-group text-primary me-2" aria-hidden="true"></i>Équipes de relais engagées</h2>
                    @if ($relayLines->isEmpty())
                        <p class="small text-muted">Aucun relais au programme. Cochez les relais dans la <a href="{{ route('admin.competitions.program.edit', $competition) }}">grille du programme</a>, puis revenez ici.</p>
                    @else
                        <table class="table table-sm align-middle mb-1">
                            <thead><tr><th scope="col">Relais</th><th scope="col" style="width: 7rem;">Équipes</th></tr></thead>
                            <tbody>
                                @foreach ($relayLines as $i => $line)
                                    <tr>
                                        <td>
                                            <label for="relay-{{ $i }}" class="mb-0">{{ $line['title'] }}</label>
                                            @unless ($line['in_program'])<span class="badge text-bg-light border">retiré du programme</span>@endunless
                                            <input type="hidden" name="relays[{{ $i }}][swim_event_id]" value="{{ $line['swim_event_id'] }}">
                                            <input type="hidden" name="relays[{{ $i }}][gender]" value="{{ $line['gender'] }}">
                                        </td>
                                        <td><input type="number" min="0" max="20" id="relay-{{ $i }}" name="relays[{{ $i }}][teams]" class="form-control form-control-sm" value="{{ old("relays.$i.teams", $line['teams']) }}"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <p class="form-text mt-0">Frais des relais = équipes × tarif par équipe, à part des nageurs.</p>
                    @endif

                    <h2 class="h6 fw-bold mt-4 mb-2"><i class="fas fa-file-invoice text-primary me-2" aria-hidden="true"></i>Facture de l'organisateur</h2>
                    <div class="row g-3">
                        <div class="col-6">
                            <label for="invoiced" class="form-label">Montant facturé <span class="text-muted">(facultatif)</span></label>
                            <div class="input-group">
                                <input type="text" inputmode="decimal" id="invoiced" name="invoiced" class="form-control" value="{{ old('invoiced', $competition->invoiced_cents !== null ? $e($competition->invoiced_cents) : '') }}">
                                <span class="input-group-text">€</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <label for="fees_paid_on" class="form-label">Payé le <span class="text-muted">(vide = à payer)</span></label>
                            <input type="date" id="fees_paid_on" name="fees_paid_on" class="form-control" value="{{ old('fees_paid_on', $competition->fees_paid_on?->format('Y-m-d')) }}">
                        </div>
                    </div>

                    <h2 class="h6 fw-bold mt-4 mb-2"><i class="fas fa-note-sticky text-primary me-2" aria-hidden="true"></i>Notes du bilan</h2>
                    <label for="report_notes" class="visually-hidden">Notes du bilan</label>
                    <textarea id="report_notes" name="report_notes" rows="5" maxlength="5000" class="form-control" placeholder="Déroulement, résultats marquants, points à améliorer…">{{ old('report_notes', $competition->report_notes) }}</textarea>
                    <p class="form-text">Visible seulement par les administrateurs et le comité directeur.</p>

                    <button type="submit" class="btn btn-primary w-100 mt-2"><i class="fas fa-save me-1" aria-hidden="true"></i>Enregistrer et recalculer</button>
                </div>
            </form>
            <p class="small text-muted mt-3"><i class="fas fa-info-circle me-1" aria-hidden="true"></i>Officiels et parents accompagnateurs : onglet « Encadrement » de la compétition (rôles « Officiel » et « Parent accompagnateur »).</p>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Bilan</h2>
                    @include('competitions._fees-report', ['r' => $report])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
