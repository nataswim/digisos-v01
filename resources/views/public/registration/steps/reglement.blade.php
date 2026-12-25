@php use App\Models\Membership as M; use App\Support\Registration as R; $p = $r->payment ?? []; $v = fn ($k, $d = null) => old($k, $p[$k] ?? $d); @endphp
<div class="rg-total mb-3">Total de la cotisation : <strong>{{ M::money($total) }}</strong> <span class="small">· plus un chèque de caution de 5,00 € pour la carte d'entrée, obligatoire et à part</span></div>
<form method="POST" action="{{ route('registration.save', [$r->token, 'reglement']) }}">
    @csrf
    <div class="rg-card">
        <h3>Moyen de règlement</h3>
        @foreach (R::PAYMENT_MODES as $k => $l)
            <div class="form-check mb-2"><input class="form-check-input" type="radio" name="mode" id="mode-{{ $k }}" value="{{ $k }}" @checked($v('mode') === $k)><label class="form-check-label" for="mode-{{ $k }}">{{ $l }}</label></div>
        @endforeach
    </div>
    <div class="rg-card">
        <h3>Chèques</h3>
        <div class="row g-2">
            <div class="col-md-3"><label class="form-label" for="cheques">Nombre de chèques</label>
                <select id="cheques" name="cheques" class="form-select">@foreach ([1, 2, 3, 4] as $n)<option value="{{ $n }}" @selected((int) $v('cheques', 1) === $n)>{{ $n }}</option>@endforeach</select></div>
            <div class="col-md-5"><label class="form-label" for="payer">Nom du payeur</label><input id="payer" name="payer" class="form-control" value="{{ $v('payer') }}"></div>
            <div class="col-md-4"><label class="form-label" for="bank">Banque</label><input id="bank" name="bank" class="form-control" value="{{ $v('bank') }}"></div>
        </div>
        @if ($v('mode') === 'cheques' && $total)
            <p class="small mt-2 mb-0">Échéancier : @foreach (R::chequePlan($r) as $date => $cents){{ M::money($cents) }} encaissé le {{ $date }}@if (! $loop->last) · @endif @endforeach</p>
        @endif
    </div>
    <div class="rg-card">
        <h3>Virement</h3>
        @if (config('club.registration.iban'))
            <p class="mb-1">{{ config('club.registration.bank') }} · IBAN <strong>{{ config('club.registration.iban') }}</strong> · BIC {{ config('club.registration.bic') }}</p>
        @else
            <p class="mb-1">Les coordonnées bancaires figurent sur la fiche d'inscription papier ; vous pouvez aussi les demander au club.</p>
        @endif
        <p class="rg-help mb-0">Indiquez le NOM de l'adhérent dans le libellé, et joignez le justificatif de virement (étape suivante).</p>
    </div>
    <div class="rg-card">
        <h3>Autres règlements <span class="rg-help">(facultatif)</span></h3>
        <div class="row g-2">
            <div class="col-md-3"><label class="form-label" for="coupons">Coupons sport (€)</label><input type="number" step="0.01" min="0" id="coupons" name="coupons" class="form-control" value="{{ $v('coupons') }}"></div>
            <div class="col-md-3"><label class="form-label" for="ancv">Chèques ANCV (€)</label><input type="number" step="0.01" min="0" id="ancv" name="ancv" class="form-control" value="{{ $v('ancv') }}"></div>
            <div class="col-md-3"><span class="form-label d-block">Pass'Sport</span><label class="mt-1"><input type="checkbox" name="pass_sport" value="1" @checked($v('pass_sport'))> J'ai un Pass'Sport</label></div>
            <div class="col-md-3"><label class="form-label" for="pass_sport_code">Code Pass'Sport</label><input id="pass_sport_code" name="pass_sport_code" class="form-control" value="{{ $v('pass_sport_code') }}"></div>
            <div class="col-12"><label class="form-label" for="details">Précisions</label><input id="details" name="details" class="form-control" value="{{ $v('details') }}" maxlength="500"></div>
        </div>
        <p class="rg-help mt-2 mb-0">Coupons sport et chèques ANCV acceptés jusqu'au 30/10. 10 € de pénalités pour les réinscriptions après le 30 septembre.</p>
    </div>
    <div class="rg-actions">
        <a href="{{ route('registration.step', [$r->token, 'autorisations']) }}" class="btn btn-outline-secondary">← Retour</a>
        <button class="btn btn-rg">Enregistrer et continuer</button>
    </div>
</form>
