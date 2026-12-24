{{-- Une séance à venir avec les boutons Présent / Absent. Variables : $swimmer, $row (slot, date, starts, intent), $reasons --}}
@php
    $intent = $row['intent'];
    $etat = $intent?->status ?? 'attendu';
    $id = 'pi-' . $swimmer->id . '-' . $row['slot']->id . '-' . $row['date']->format('Ymd');
    $extra = $row['extra'] ?? false;   // séance « en plus » (pas un de ses jours d'entraînement)
@endphp
<li class="pi-session pi-session--{{ $etat }} {{ $extra ? 'pi-session--extra' : '' }}" id="{{ $id }}">
    <div class="pi-when">
        <span class="pi-day">{{ ucfirst($row['date']->locale('fr')->translatedFormat('l j F')) }}</span>
        <span class="pi-time">{{ $row['slot']->time_range }} · {{ $row['slot']->group?->name }}</span>
        @if ($row['slot']->location)<span class="pi-place"><i class="fas fa-location-dot me-1" aria-hidden="true"></i>{{ $row['slot']->location }}</span>@endif
    </div>

    <div class="pi-state" aria-live="polite">
        @if ($extra)
            <span class="badge pi-badge pi-badge--extra"><i class="fas fa-plus me-1" aria-hidden="true"></i>Vient en plus</span>
        @elseif ($etat === 'absent')
            <span class="badge pi-badge pi-badge--absent"><i class="fas fa-user-xmark me-1" aria-hidden="true"></i>Absent(e)</span>
            @if ($intent->reason || $intent->comment)
                <span class="small text-muted d-block">{{ $reasons[$intent->reason] ?? '' }}{{ $intent->reason && $intent->comment ? ' · ' : '' }}{{ $intent->comment }}</span>
            @endif
        @elseif ($etat === 'present')
            <span class="badge pi-badge pi-badge--present"><i class="fas fa-user-check me-1" aria-hidden="true"></i>Présent(e) confirmé</span>
        @else
            <span class="badge pi-badge pi-badge--attendu"><i class="fas fa-user-clock me-1" aria-hidden="true"></i>Attendu(e)</span>
        @endif
        @if ($intent?->responder)
            <span class="small text-muted d-block">Réponse de {{ $intent->responder->first_name ?: $intent->responder->name }}, {{ $intent->updated_at->format('d/m à H:i') }}</span>
        @endif
    </div>

    <div class="pi-actions">
        @if ($extra)
            <form method="POST" action="{{ route('user.presence-intents.update') }}#{{ $id }}">
                @csrf @method('PUT')
                <input type="hidden" name="swimmer" value="{{ $swimmer->id }}">
                <input type="hidden" name="slot" value="{{ $row['slot']->id }}">
                <input type="hidden" name="date" value="{{ $row['date']->toDateString() }}">
                <input type="hidden" name="status" value="absent">
                <button type="submit" class="btn btn-outline-secondary pi-btn"><i class="fas fa-xmark me-1" aria-hidden="true"></i>Ne vient plus<span class="visually-hidden"> le {{ $row['date']->format('d/m') }}</span></button>
            </form>
        @else
        @if ($etat !== 'present')
            <form method="POST" action="{{ route('user.presence-intents.update') }}#{{ $id }}">
                @csrf @method('PUT')
                <input type="hidden" name="swimmer" value="{{ $swimmer->id }}">
                <input type="hidden" name="slot" value="{{ $row['slot']->id }}">
                <input type="hidden" name="date" value="{{ $row['date']->toDateString() }}">
                <input type="hidden" name="status" value="present">
                <button type="submit" class="btn btn-success pi-btn">
                    <i class="fas fa-check me-1" aria-hidden="true"></i>Présent<span class="visually-hidden"> le {{ $row['date']->format('d/m') }}</span>
                </button>
            </form>
        @endif
        @if ($etat !== 'absent')
            <details class="pi-absent">
                <summary class="btn btn-outline-danger pi-btn"><i class="fas fa-xmark me-1" aria-hidden="true"></i>Absent<span class="visually-hidden"> le {{ $row['date']->format('d/m') }}</span></summary>
                <form method="POST" action="{{ route('user.presence-intents.update') }}#{{ $id }}" class="pi-absent-form">
                    @csrf @method('PUT')
                    <input type="hidden" name="swimmer" value="{{ $swimmer->id }}">
                    <input type="hidden" name="slot" value="{{ $row['slot']->id }}">
                    <input type="hidden" name="date" value="{{ $row['date']->toDateString() }}">
                    <input type="hidden" name="status" value="absent">
                    <label for="{{ $id }}-reason" class="form-label small fw-semibold mb-1">Motif (facultatif)</label>
                    <select id="{{ $id }}-reason" name="reason" class="form-select form-select-sm mb-2">
                        <option value="">—</option>
                        @foreach ($reasons as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                    </select>
                    <label for="{{ $id }}-comment" class="form-label small fw-semibold mb-1">Message à l'entraîneur (facultatif)</label>
                    <input type="text" id="{{ $id }}-comment" name="comment" maxlength="255" class="form-control form-control-sm mb-2">
                    <button type="submit" class="btn btn-danger btn-sm w-100">Confirmer l'absence</button>
                </form>
            </details>
        @endif
        @endif
    </div>
</li>
