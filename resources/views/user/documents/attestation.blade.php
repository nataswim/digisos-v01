@php use App\Models\Membership as M; $paiement = $kind === 'paiement'; @endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Attestation {{ $paiement ? 'de paiement' : "d'adhésion" }} — {{ $member->full_name }} — {{ $membership->season }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; color: #1d293d; font-size: 11.5px; line-height: 1.55; margin: 10px 24px; }
    .head { border-bottom: 3px solid #2e80b8; padding-bottom: 10px; margin-bottom: 26px; }
    .head img { width: 110px; vertical-align: middle; }
    .head .club { display: inline-block; vertical-align: middle; margin-left: 14px; }
    h1 { font-size: 17px; text-align: center; margin: 26px 0; letter-spacing: .04em; }
    table { width: 100%; border-collapse: collapse; margin: 12px 0; }
    th, td { border: 1px solid #cad5e2; padding: 6px 8px; text-align: left; }
    th { background: #f1f5f9; width: 60%; }
    .total th, .total td { font-weight: bold; }
    .sign { margin-top: 44px; text-align: right; }
    .foot { margin-top: 40px; font-size: 9.5px; color: #6c7a89; border-top: 1px solid #dde3ea; padding-top: 6px; }
</style>
</head>
<body>
    <div class="head">
        @php $logo = public_path('assets/images/logo/cnbb-logo-800.png'); @endphp
        @if (is_file($logo))<img src="{{ $logo }}" alt="Logo du CNBB">@endif
        <div class="club">
            <strong>Cercle des Nageurs du Bocage Bressuirais</strong><br>
            {{ config('club.dons.adresse') }}<br>
            Association affiliée à la Fédération Française de Natation
        </div>
    </div>

    <h1>ATTESTATION {{ $paiement ? 'DE PAIEMENT' : "D'ADHÉSION" }}</h1>

    @if ($paiement)
        <p>
            Le Cercle des Nageurs du Bocage Bressuirais atteste que <strong>{{ $member->full_name }}</strong>@if ($member->birth_date), né(e) le {{ $member->birth_date->format('d/m/Y') }}@endif,
            est adhérent(e) du club pour la saison <strong>{{ $membership->season }}</strong>@if ($membership->category) (catégorie {{ $membership->category->label }})@endif,
            et que la cotisation a été réglée comme suit :
        </p>
        <table>
            <tr><th>Cotisation (licence FFN incluse)</th><td>{{ M::money($membership->price_cents) }}</td></tr>
            @if ($membership->discount_cents)<tr><th>Remise</th><td>− {{ M::money($membership->discount_cents) }}</td></tr>@endif
            <tr class="total"><th>Montant dû</th><td>{{ M::money($membership->amount_cents) }}</td></tr>
            @if ($membership->pass_sport && $membership->pass_sport_cents)<tr><th>Pass'Sport</th><td>{{ M::money($membership->pass_sport_cents) }}</td></tr>@endif
            @foreach ($membership->payments as $p)
                <tr><th>{{ $p->method_label }}@if ($p->cashed_on) du {{ $p->cashed_on->format('d/m/Y') }}@endif</th><td>{{ M::money($p->amount_cents) }}</td></tr>
            @endforeach
            <tr class="total"><th>Total réglé</th><td>{{ M::money($membership->paid_cents + ($membership->pass_sport ? $membership->pass_sport_cents : 0)) }}</td></tr>
            @if ($membership->due_cents)<tr><th>Reste à payer</th><td>{{ M::money($membership->due_cents) }}</td></tr>@endif
        </table>
    @else
        <p>
            Le Cercle des Nageurs du Bocage Bressuirais atteste que <strong>{{ $member->full_name }}</strong>@if ($member->birth_date), né(e) le {{ $member->birth_date->format('d/m/Y') }}@endif,
            est adhérent(e) du club pour la saison sportive <strong>{{ $membership->season }}</strong>
            (du 1<sup>er</sup> septembre {{ substr($membership->season, 0, 4) }} au 31 août {{ substr($membership->season, 5, 4) }})@if ($membership->category), dans la catégorie <strong>{{ $membership->category->label }}</strong>@endif.
        </p>
        <p>Le club pratique la natation sportive au sein de la Fédération Française de Natation.</p>
    @endif

    <p>Attestation délivrée à la demande de l'intéressé(e) pour faire valoir ce que de droit.</p>

    <div class="sign">
        Fait à Bressuire, le {{ today()->locale('fr')->translatedFormat('j F Y') }}<br>
        Pour le club, le bureau
    </div>

    <p class="foot">Document édité depuis l'espace adhérent du site du club, le {{ now()->timezone('Europe/Paris')->format('d/m/Y à H:i') }}.</p>
</body>
</html>
