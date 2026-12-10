<?php

namespace App\Http\Controllers\Admin\Competitions;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\CompetitionRelayTeam;
use App\Services\CompetitionFees;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Frais et bilan d'une compétition (administrateurs) : tarifs par épreuve et par équipe de relais,
 * équipes de relais engagées, notes, montant facturé et paiement. Le bilan est lu par le comité directeur.
 */
class CompetitionFeeController extends Controller
{
    private const MONEY = ['nullable', 'regex:/^\d{1,5}([.,]\d{1,2})?$/'];

    public function edit(Competition $competition, CompetitionFees $fees): View
    {
        CompetitionFees::load(new \Illuminate\Database\Eloquent\Collection([$competition]));

        return view('admin.competitions.fees', [
            'competition' => $competition,
            'relayLines' => CompetitionFees::relayLines($competition),
            'report' => $fees->report($competition),
        ]);
    }

    public function update(Request $request, Competition $competition): RedirectResponse
    {
        $data = $request->validate([
            'fee_event' => self::MONEY,
            'fee_relay' => self::MONEY,
            'invoiced' => self::MONEY,
            'fees_paid_on' => ['nullable', 'date'],
            'report_notes' => ['nullable', 'string', 'max:5000'],
            'relays' => ['nullable', 'array', 'max:60'],
            'relays.*.swim_event_id' => ['required', 'integer', 'exists:swim_events,id'],
            'relays.*.gender' => ['required', 'in:F,M,X'],
            'relays.*.teams' => ['nullable', 'integer', 'between:0,20'],
        ], [
            'fee_event.regex' => 'Tarif par épreuve : un montant en euros, par ex. 5 ou 5,50.',
            'fee_relay.regex' => 'Tarif par relais : un montant en euros, par ex. 8 ou 8,50.',
            'invoiced.regex' => 'Montant facturé : un montant en euros, par ex. 125 ou 125,50.',
            'relays.*.teams.between' => 'Le nombre d\'équipes d\'un relais doit être entre 0 et 20.',
        ]);

        $competition->update([
            'fee_event_cents' => CompetitionFees::toCents($data['fee_event'] ?? null),
            'fee_relay_cents' => CompetitionFees::toCents($data['fee_relay'] ?? null),
            'invoiced_cents' => filled($data['invoiced'] ?? null) ? CompetitionFees::toCents($data['invoiced']) : null,
            'fees_paid_on' => $data['fees_paid_on'] ?? null,
            'report_notes' => $data['report_notes'] ?? null,
        ]);

        foreach ($data['relays'] ?? [] as $relay) {
            $teams = (int) ($relay['teams'] ?? 0);
            $keys = ['competition_id' => $competition->id, 'swim_event_id' => $relay['swim_event_id'], 'gender' => $relay['gender']];
            $teams > 0
                ? CompetitionRelayTeam::updateOrCreate($keys, ['teams' => $teams])
                : CompetitionRelayTeam::where($keys)->delete();
        }

        return redirect()->route('admin.competitions.fees.edit', $competition)->with('success', 'Frais et bilan enregistrés.');
    }
}
