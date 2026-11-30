@php use App\Models\CommitteeProjectTask as T; @endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>{{ $project->title }}</title>
<style>
    @page { margin: 12mm 10mm 14mm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 8pt; color: #1c2111; }
    h1 { font-size: 14pt; margin: 0 0 1mm; color: #1d5f8c; }
    .sub { color: #555; margin: 0 0 3mm; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #d5dde3; padding: 1.2mm 1.5mm; text-align: left; vertical-align: top; }
    th { background: #eef4f8; font-size: 7.5pt; }
    .phase td { background: #1d5f8c; color: #fff; font-weight: bold; font-size: 9pt; }
    .phase td span { font-weight: normal; font-size: 7.5pt; }
    .r { text-align: right; white-space: nowrap; }
    .late { color: #b02a37; font-weight: bold; }
    .done { color: #157a5a; }
    .short { background: #fff1f1; }
    .tot td { font-weight: bold; background: #f6f8fa; }
    .foot { position: fixed; bottom: -9mm; left: 0; right: 0; font-size: 7pt; color: #777; text-align: center; }
</style>
</head>
<body>
<div class="foot">CNBB — {{ $project->title }} · édité le {{ now()->format('d/m/Y à H:i') }} · document interne du comité</div>
<h1>{{ $project->title }} — {{ $what === 'benevoles' ? 'planning des bénévoles' : 'planning des tâches' }}</h1>
<p class="sub">{{ $project->event_date ? ucfirst($project->event_date->locale('fr')->translatedFormat('l j F Y')) . ' · ' : '' }}Avancement : {{ $progress['percent'] }} % ({{ $progress['done'] }} tâche(s) terminée(s) sur {{ $progress['total'] }})</p>

@if ($what === 'taches')
    @php $order = $project->phases->pluck('id')->push(null); @endphp
    <table>
        <thead><tr><th>N°</th><th>Catégorie</th><th style="width: 24%;">Description</th><th>Priorité</th><th>Responsable</th><th>Nb</th><th>Accompagnants</th><th>Date limite</th><th>Statut</th><th>Fait le / par</th><th style="width: 16%;">Commentaire / notes</th></tr></thead>
        <tbody>
            @foreach ($order as $phaseId)
                @php $ph = $project->phases->firstWhere('id', $phaseId); $list = $project->tasks->where('committee_project_phase_id', $phaseId); @endphp
                @continue(! $ph && $list->isEmpty())
                <tr class="phase"><td colspan="11">{{ $ph?->title ?? 'Sans phase' }}@if ($ph?->description) <span>— {{ $ph->description }}</span>@endif</td></tr>
                @foreach ($list as $t)
                    <tr>
                        <td>{{ $t->number }}</td>
                        <td>{{ $t->category }}</td>
                        <td>{{ $t->description }}</td>
                        <td>{{ T::PRIORITIES[$t->priority] }}</td>
                        <td>{{ $t->responsible_label }}</td>
                        <td class="r">{{ $t->people_needed }}</td>
                        <td>{{ $t->helpers }}</td>
                        <td class="{{ $t->isLate() ? 'late' : '' }}">{{ $t->due_on?->format('d/m/Y') }}</td>
                        <td class="{{ $t->status === 'termine' ? 'done' : '' }}">{{ T::STATUSES[$t->status] }}</td>
                        <td>{{ $t->done_on?->format('d/m/Y') }} {{ $t->done_by }}</td>
                        <td>{{ $t->comment }}@if ($t->notes)<br><i>{{ $t->notes }}</i>@endif</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
@else
    <table>
        <thead><tr><th>N°</th><th>Jour / moment</th><th>Horaire</th><th style="width: 24%;">Tâche</th><th>Bénévoles requis</th><th class="r">Nb mini</th><th style="width: 20%;">Bénévole(s) affecté(s)</th><th style="width: 22%;">Remarques</th></tr></thead>
        <tbody>
            @foreach ($project->slots as $s)
                <tr class="{{ $s->isShort() ? 'short' : '' }}">
                    <td>{{ $s->number }}</td><td>{{ $s->day }}</td><td>{{ $s->schedule }}</td><td>{{ $s->task }}</td><td>{{ $s->required }}</td><td class="r">{{ $s->min_count }}</td>
                    <td>{{ implode(', ', $s->volunteerNames()) }}@if ($s->isShort())<br><span class="late">Il manque {{ $s->min_count - count($s->volunteerNames()) }}</span>@endif</td>
                    <td>{{ $s->remarks }}</td>
                </tr>
            @endforeach
            <tr class="tot"><td colspan="5">Total minimum de bénévoles nécessaires</td><td class="r">{{ $project->slots->sum('min_count') }}</td><td colspan="2"></td></tr>
        </tbody>
    </table>
@endif
</body>
</html>
