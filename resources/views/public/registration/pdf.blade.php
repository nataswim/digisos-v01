<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Pré-inscription {{ $r->reference }}</title>
<style>
    @page { margin: 1.3cm 1.5cm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #111; }
    .page { page-break-after: always; }
    .page:last-child { page-break-after: auto; }
    .head { text-align: center; font-size: 8.5pt; color: #333; margin-bottom: 4px; }
    h1 { text-align: center; font-size: 14pt; margin: 4px 0 10px; letter-spacing: .5px; }
    h2 { font-size: 10.5pt; background: #12344d; color: #fff; padding: 4px 7px; margin: 10px 0 6px; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 3px 5px; vertical-align: top; }
    .grid td { border-bottom: 1px dotted #999; }
    .lbl { color: #444; width: 32%; }
    .box { display: inline-block; width: 10px; height: 10px; border: 1px solid #111; text-align: center; line-height: 9px; font-size: 8pt; margin-right: 4px; vertical-align: -1px; }
    .qs td, .qs th { border: 1px solid #bbb; }
    .qs th { background: #eee; text-align: left; }
    .sign { margin-top: 10px; }
    .sign td { width: 50%; }
    .line { border-bottom: 1px solid #777; height: 34px; margin-right: 18px; }
    .muted { color: #555; font-size: 8pt; }
    .warn { border: 1px solid #b02a37; padding: 5px 7px; font-weight: bold; text-align: center; margin: 8px 0; }
    .ref { position: fixed; bottom: -0.7cm; left: 0; right: 0; font-size: 7.5pt; color: #666; text-align: right; }
</style>
</head>
<body>
@php
    use App\Models\Membership as M;
    use App\Support\Registration as R;
    $x = fn ($ok) => '<span class="box">' . ($ok ? 'X' : '&nbsp;') . '</span>';
    $h = $r->household ?? [];
    $a = $r->authorizations ?? [];
    $p = $r->payment ?? [];
@endphp
<div class="ref">Pré-inscription en ligne {{ $r->reference }} · saison {{ $r->season }} · édité le {{ now()->format('d/m/Y') }}</div>

@foreach ($r->swimmers as $s)
    {{-- ===== Fiche d'inscription ===== --}}
    <div class="page">
        <div class="head">{{ config('club.registration.address') }} · www.cnbb79.fr · {{ config('club.registration.email') }}</div>
        <h1>FICHE D'INSCRIPTION SAISON {{ $r->season }}</h1>
        <table class="grid">
            <tr><td class="lbl">NOM et prénom de l'adhérent(e)</td><td><strong>{{ $s->last_name }}</strong> {{ $s->first_name }}</td></tr>
            <tr><td class="lbl">Nom de naissance</td><td>{{ $s->birth_name }}</td></tr>
            <tr><td class="lbl">Né(e) le / à</td><td>{{ $s->birth_date?->format('d/m/Y') }} à {{ $s->birth_place }} · Sexe : {!! $x($s->sex === 'F') !!}F {!! $x($s->sex === 'M') !!}M · Nationalité : {{ $s->nationality }}</td></tr>
            <tr><td class="lbl">Représentant légal (mineur)</td><td>{{ $s->isMinor() ? ($h['guardian_name'] ?? '') . (! empty($h['guardian_relation']) ? ' (' . $h['guardian_relation'] . ')' : '') : '' }}</td></tr>
            <tr><td class="lbl">Nouvel(le) adhérent(e)</td><td>{!! $x($s->situation === 'nouveau') !!}oui (joindre une photo) {!! $x($s->situation !== 'nouveau') !!}non</td></tr>
            <tr><td class="lbl">Adresse</td><td>{{ $h['address'] ?? '' }}, {{ $h['postal_code'] ?? '' }} {{ $h['city'] ?? '' }}</td></tr>
            <tr><td class="lbl">E-mail 1 / E-mail 2</td><td>{{ $r->contact_email }}@if (! empty($h['email2'])) / {{ $h['email2'] }}@endif</td></tr>
            <tr><td class="lbl">Portables 1 / 2</td><td>{{ $h['mobile1'] ?? '' }}@if (! empty($h['mobile2'])) / {{ $h['mobile2'] }}@endif</td></tr>
            <tr><td class="lbl">Téléphones fixes 1 / 2</td><td>{{ $h['phone_fixe1'] ?? '' }}@if (! empty($h['phone_fixe2'])) / {{ $h['phone_fixe2'] }}@endif</td></tr>
            <tr><td class="lbl">Profession du père / société</td><td>{{ $h['father_job'] ?? '' }}@if (! empty($h['father_company'])) — {{ $h['father_company'] }}@endif</td></tr>
            <tr><td class="lbl">Profession de la mère / société</td><td>{{ $h['mother_job'] ?? '' }}@if (! empty($h['mother_company'])) — {{ $h['mother_company'] }}@endif</td></tr>
            <tr><td class="lbl">Attestation de paiement</td><td>{!! $x(($h['payment_certificate'] ?? '') === '1') !!}OUI {!! $x(($h['payment_certificate'] ?? '') === '0') !!}NON</td></tr>
            <tr><td class="lbl">Pratique · formule</td><td>{{ \App\Models\RegistrationSwimmer::PRACTICES[$s->practice] ?? '' }} · {{ $s->category?->label }} · {{ M::money($s->amount_cents) }}@if ($s->discount_cents) (remise famille −{{ M::money($s->discount_cents) }})@endif @if ($s->group_wish)· groupe souhaité : {{ $s->group_wish }}@endif</td></tr>
        </table>

        <h2>AUTORISATIONS &amp; RÈGLEMENT INTÉRIEUR</h2>
        <p>Je soussigné(e) <strong>{{ $a['signer'] ?? '…………………………………' }}</strong>, responsable légal de <strong>{{ $s->first_name }} {{ $s->last_name }}</strong> :</p>
        <p>{!! $x($a['adhesion'] ?? false) !!}autorise ma fille, mon fils (ou moi-même) à adhérer au CNBB — {{ $s->practice === 'competition' ? 'en compétition' : 'en loisirs' }}.</p>
        <p>{!! $x($a['urgence'] ?? false) !!}autorise les responsables du CNBB à faire pratiquer toute intervention médicale et chirurgicale en cas d'urgence.</p>
        <p>{!! $x($a['reglement'] ?? false) !!}certifie avoir pris connaissance du règlement intérieur et sportif.</p>
        <p>{!! $x($s->image_rights === true) !!}autorise {!! $x($s->image_rights === false) !!}n'autorise pas les responsables du CNBB à prendre et à diffuser des photos (calendrier, site, journaux…).</p>
        @if ($s->practice === 'competition')<p>{!! $x($a['antidopage'] ?? false) !!}autorise un contrôle antidopage pour les compétiteurs.</p>@endif
        <table class="sign"><tr>
            <td>Fait à : ……………………………… le ……………………</td>
            <td>Signature :<div class="line"></div></td>
        </tr></table>
        <div class="warn">TOUT DOSSIER INCOMPLET LORS DE L'INSCRIPTION SERA REFUSÉ</div>
    </div>

@endforeach

{{-- ===== Règlement et pièces ===== --}}
<div class="page">
    <div class="head">{{ config('club.registration.address') }}</div>
    <h1>RÈGLEMENT ET PIÈCES À DÉPOSER</h1>
    <table class="qs">
        <tr><th>Adhérent</th><th>Formule</th><th>Tarif</th><th>Remise</th><th>Montant</th></tr>
        @foreach ($r->swimmers as $s)
            <tr><td>{{ $s->last_name }} {{ $s->first_name }}</td><td>{{ $s->category?->label }}</td><td>{{ M::money($s->price_cents) }}</td><td>{{ $s->discount_cents ? '−' . M::money($s->discount_cents) : '' }}</td><td>{{ M::money($s->amount_cents) }}</td></tr>
        @endforeach
        <tr><th colspan="4">Total de la cotisation</th><th>{{ M::money($total) }}</th></tr>
    </table>
    <p><strong>Moyen choisi :</strong> {{ R::PAYMENT_MODES[$p['mode'] ?? ''] ?? '—' }}</p>
    @if (($p['mode'] ?? null) === 'cheques')
        <p>Payeur : {{ $p['payer'] ?? '' }} · Banque : {{ $p['bank'] ?? '' }}</p>
        <table class="qs"><tr><th>Encaissement</th><th>N° de chèque</th><th>Montant</th></tr>
            @foreach (R::chequePlan($r) as $date => $cents)<tr><td>{{ $date }}</td><td></td><td>{{ M::money($cents) }}</td></tr>@endforeach
        </table>
    @endif
    @if (($p['mode'] ?? null) === 'virement')
        <p>Virement{{ config('club.registration.iban') ? ' : ' . config('club.registration.bank') . ' · IBAN ' . config('club.registration.iban') . ' · BIC ' . config('club.registration.bic') : '' }}. Joindre le justificatif de virement.</p>
    @endif
    @if (! empty($p['coupons']) || ! empty($p['ancv']) || ! empty($p['pass_sport']))
        <p>Autres : @if (! empty($p['coupons']))coupons sport {{ number_format((float) $p['coupons'], 2, ',', ' ') }} € · @endif @if (! empty($p['ancv']))ANCV {{ number_format((float) $p['ancv'], 2, ',', ' ') }} € · @endif @if (! empty($p['pass_sport']))Pass'Sport {{ $p['pass_sport_code'] ?? '' }}@endif</p>
    @endif
    @if (! empty($p['details']))<p>Précisions : {{ $p['details'] }}</p>@endif
    <p class="muted">Coupons sport et chèques ANCV acceptés jusqu'au 30/10. Chèque de caution pour la carte d'entrée : 5,00 €, obligatoire et à part. 10 € de pénalités pour les réinscriptions après le 30 septembre.</p>

    <h2>PIÈCES À JOINDRE</h2>
    @foreach (R::checklist($r) as $item)<p>{!! $x(false) !!}{{ $item }}</p>@endforeach
    @if ($r->files->isNotEmpty())<p class="muted">Déjà joint en ligne : {{ $r->files->map(fn ($f) => $f->kind_label)->unique()->implode(', ') }}.</p>@endif
    <h2>OÙ DÉPOSER LE DOSSIER</h2>
    <p>{{ config('club.registration.deposit') }}.</p>
    <div class="warn">TOUT DOSSIER INCOMPLET LORS DE L'INSCRIPTION SERA REFUSÉ</div>
</div>
</body>
</html>
