{{-- Une action avec ses boutons de statut. Variable : $task --}}
<li class="d-flex flex-wrap gap-2 align-items-start justify-content-between">
    <div class="flex-grow-1" style="min-width: 14rem;">
        <div class="fw-semibold {{ $task->status === 'done' ? 'text-decoration-line-through text-muted' : '' }}">{{ $task->title }}</div>
        <div class="small text-muted">
            <i class="fas fa-user me-1" aria-hidden="true"></i>{{ $task->assignee?->display_name ?? 'À attribuer' }}
            @if ($task->due_on) · <i class="far fa-calendar me-1" aria-hidden="true"></i>pour le {{ $task->due_on->format('d/m/Y') }}@endif
            @if ($task->meeting && empty($hideMeeting)) · <a href="{{ route('committee.meetings.show', $task->meeting) }}">{{ $task->meeting->title }}</a>@endif
        </div>
        @if ($task->details)<div class="small cw-text mt-1">{{ $task->details }}</div>@endif
    </div>
    <div class="d-flex flex-wrap gap-1 align-items-center">
        @if ($task->isLate())<span class="cw-badge cw-badge--late">En retard</span>@endif
        <span class="cw-badge cw-badge--{{ $task->status }}">{{ \App\Models\CommitteeTask::STATUSES[$task->status] }}</span>
        @foreach (\App\Models\CommitteeTask::STATUSES as $k => $label)
            @continue($k === $task->status)
            <form method="POST" action="{{ route('committee.tasks.status', $task) }}" class="cd-noprint">
                @csrf @method('PATCH')
                <input type="hidden" name="status" value="{{ $k }}">
                <button class="btn btn-sm btn-outline-secondary py-0">{{ $label }}<span class="visually-hidden"> : {{ $task->title }}</span></button>
            </form>
        @endforeach
        <a href="{{ route('committee.tasks.edit', $task) }}" class="btn btn-sm btn-link py-0 cd-noprint">Modifier<span class="visually-hidden"> : {{ $task->title }}</span></a>
    </div>
</li>
