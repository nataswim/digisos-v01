{{-- Barre d'avancement. Variable : $p (progressOf) --}}
<div class="pj-progress" role="img" aria-label="{{ $p['percent'] }} % des tâches terminées ({{ $p['done'] }} sur {{ $p['total'] }})">
    <div class="pj-progress-bar" style="width: {{ $p['percent'] }}%;"></div>
</div>
<div class="small text-muted mt-1">{{ $p['percent'] }} % · {{ $p['done'] }} terminée(s), {{ $p['doing'] }} en cours, {{ $p['todo'] }} à faire</div>
