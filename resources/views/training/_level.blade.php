{{-- Niveau d'un exercice (1 à 5) : pastilles. Variables : $level, $small (facultatif) --}}
@if ($level)
    <span class="tr-level {{ ! empty($small) ? 'tr-level-sm' : '' }}" title="Niveau {{ $level }} · {{ \App\Models\TrainingExercise::LEVELS[$level] ?? '' }}">
        <span class="visually-hidden">Niveau {{ $level }} sur 5 · {{ \App\Models\TrainingExercise::LEVELS[$level] ?? '' }}</span>
        <span aria-hidden="true">Niv. {{ $level }} @for ($n = 1; $n <= 5; $n++)<i class="tr-dot {{ $n <= $level ? 'on' : '' }}"></i>@endfor</span>
    </span>
    @once
        @push('styles')
        <style>
            .tr-level { display: inline-flex; align-items: center; gap: .15rem; font-size: .8rem; font-weight: 700; color: #12344d; white-space: nowrap; }
            .tr-level .tr-dot { display: inline-block; width: .55rem; height: .55rem; margin-left: .12rem; border-radius: 50%; background: #d5dde3; }
            .tr-level .tr-dot.on { background: #efa425; }
            .tr-level-sm { font-size: .72rem; }
        </style>
        @endpush
    @endonce
@endif
