<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Demande de congé</title>
<style>
    @page { margin: 1.6cm 1.8cm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5pt; color: #111; }
    .head { text-align: center; margin-bottom: 14px; }
    .club { font-weight: bold; font-size: 12pt; letter-spacing: .5px; }
    .addr { font-size: 9pt; color: #444; }
    h1 { text-align: center; font-size: 15pt; margin: 14px 0 16px; letter-spacing: 1px; }
    h2 { font-size: 11pt; background: #e9eef3; padding: 5px 8px; margin: 14px 0 8px; }
    .row { margin: 6px 0; }
    .lbl { font-weight: bold; }
    .box { display: inline-block; width: 11px; height: 11px; border: 1px solid #111; text-align: center; line-height: 10px; font-size: 9pt; margin-right: 6px; vertical-align: -1px; }
    table.types { width: 100%; border-collapse: collapse; }
    table.types td { padding: 3px 4px; width: 50%; }
    .note { font-size: 8.5pt; font-style: italic; color: #333; margin-top: 8px; }
    .sign { width: 100%; margin-top: 14px; border-collapse: collapse; }
    .sign td { width: 50%; vertical-align: top; padding: 4px 0; }
    .line { border-bottom: 1px solid #777; height: 34px; margin-right: 20px; }
    .muted { color: #555; font-size: 8.5pt; }
    .foot { position: fixed; bottom: -0.8cm; left: 0; right: 0; font-size: 8pt; color: #666; }
</style>
</head>
<body>
@php
    use App\Models\LeaveRequest as L;
    // Cases du formulaire papier (dans l'ordre) ; « Maladie » ajouté selon la CCNS
    $cases = ['annuel' => 'Congé annuel', 'maladie' => 'Congé maladie', 'non_paye' => 'Congé non payé', 'personnel' => 'Congé personnel', 'mariage' => 'Mariage / PACS', 'deces' => 'Sépulture (décès)', 'parental' => 'Congé maternité ou paternité'];
    $x = fn ($ok) => '<span class="box">' . ($ok ? 'X' : '&nbsp;') . '</span>';
@endphp
<div class="head">
    <div class="addr">40 Bd de la République · 79300 Bressuire</div>
    <div class="club">CERCLE DES NAGEURS DU BOCAGE BRESSUIRAIS</div>
</div>
<h1>FORMULAIRE DE DEMANDE DE CONGÉ</h1>

<h2>Information sur le congé</h2>
<div class="row"><span class="lbl">Nom de l'employé :</span> {{ $leave->user?->display_name ?? '—' }}</div>
<div class="row lbl">Type d'absence sollicité</div>
<table class="types">
    @foreach (array_chunk($cases, 2, true) as $pair)
        <tr>@foreach ($pair as $k => $label)<td>{!! $x($leave->type === $k) !!}{{ $label }}</td>@endforeach</tr>
    @endforeach
    <tr><td colspan="2">{!! $x($leave->type === 'autre') !!}Préciser, si autre : {{ $leave->type === 'autre' ? $leave->other_label : '' }}</td></tr>
</table>
<div class="row"><span class="lbl">Date d'absence :</span> du {{ $leave->starts_on->format('d/m/Y') }} au {{ $leave->ends_on->format('d/m/Y') }} <span class="muted">({{ $leave->days }} jour{{ $leave->days > 1 ? 's' : '' }} ouvrable{{ $leave->days > 1 ? 's' : '' }})</span></div>
<div class="row"><span class="lbl">Raisons de l'absence :</span> {{ $leave->reason ?: '—' }}</div>
<div class="row"><span class="lbl">Justificatif(s) :</span> {{ $leave->files->isNotEmpty() ? $leave->files->pluck('original_name')->join(', ') : 'aucun joint' }}</div>
<p class="note">Vous devez fournir un justificatif pour les congés autres que les congés maladie et congé annuel, au moins deux jours avant la date d'absence.</p>
<table class="sign"><tr>
    <td>Signature de l'employé :<div class="line"></div></td>
    <td>Date : {{ $leave->created_at->format('d/m/Y') }} <span class="muted">(demande envoyée dans l'application)</span></td>
</tr></table>

<h2>Réponse de l'Association</h2>
<div class="row">{!! $x($leave->status === 'approuvee') !!}Demande approuvée</div>
<div class="row">{!! $x($leave->status === 'rejetee') !!}Demande rejetée</div>
<div class="row"><span class="lbl">Commentaires :</span> {{ $leave->decision_comment ?: '' }}</div>
<table class="sign"><tr>
    <td>Signature du président de l'association :<div class="line"></div>@if ($leave->decider)<span class="muted">{{ $leave->decider->display_name }}</span>@endif</td>
    <td>Date : {{ $leave->decided_at?->format('d/m/Y') ?? '' }}</td>
</tr></table>

<div class="foot">Version 1-09/12/2024 · édité depuis l'application du club le {{ now()->format('d/m/Y') }}</div>
</body>
</html>
