{{-- Journal d'une recette ou d'un devis. Variable : $logs --}}
<div class="cd-card" style="height: auto;">
    <h2>Journal</h2>
    <ul class="list-unstyled small mb-0">
        @foreach ($logs as $log)
            <li class="border-bottom py-1">
                <span class="text-muted">{{ $log->created_at?->timezone('Europe/Paris')->format('d/m/Y H:i') }}</span> ·
                <strong>{{ \App\Models\TreasuryLog::ACTIONS[$log->action] ?? $log->action }}</strong> · {{ $log->user?->display_name ?? '—' }}
                @if ($log->details)<span class="text-muted">· {{ $log->details }}</span>@endif
            </li>
        @endforeach
    </ul>
</div>
