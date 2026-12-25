{{-- Barre des étapes. Variables : $r, $done, $step (facultatif) --}}
<nav class="rg-steps" aria-label="Étapes du dossier">
    @foreach (\App\Support\Registration::STEPS as $key => [$short, $long])
        @php $cls = ($step ?? null) === $key ? 'is-active' : (($done[$key] ?? false) && $key !== 'pieces' ? 'is-done' : ''); @endphp
        <a href="{{ route('registration.step', [$r->token, $key]) }}" class="{{ $cls }}" @if (($step ?? null) === $key) aria-current="step" @endif>
            <small>Étape {{ $loop->iteration }}{{ ($done[$key] ?? false) && $key !== 'pieces' ? ' · faite' : '' }}</small>{{ $short }}
        </a>
    @endforeach
</nav>
