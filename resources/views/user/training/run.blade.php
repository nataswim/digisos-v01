@extends('layouts.member')

@section('title', 'Lancer : ' . $session->title)

@section('content')
@php use App\Models\TrainingCompletion as TC; $faisable = ! $session->session_date->isAfter(today()); @endphp
<section class="run-wrap" style="--type-color: {{ $session->type_color }}">
    <div class="d-flex align-items-center gap-2 mb-2">
        <a href="{{ route('user.training.show', $session) }}" class="btn btn-sm btn-outline-secondary" data-run-quit><i class="fas fa-xmark me-1" aria-hidden="true"></i>Quitter</a>
        <strong class="text-truncate">{{ $session->title }}</strong>
    </div>

    {{-- Écran d'accueil --}}
    <div class="run-card text-center" data-screen="start">
        <h1 class="h3 fw-bold mb-2">Prêt ?</h1>
        @php $parTour = intdiv(count($plan), $rounds); @endphp
        <p class="mb-1">{{ $parTour }} exercice{{ $parTour > 1 ? 's' : '' }} à enchaîner{{ $rounds > 1 ? ' (' . $rounds . ' tours)' : '' }}@if ($session->total_duration) · ≈ {{ $session->total_duration }} min @endif</p>
        <p class="small text-muted">Montez le son : un bip annonce la fin de chaque effort et de chaque récup. L'écran reste allumé pendant la séance.</p>
        <button type="button" class="btn run-btn-main btn-lg px-5" data-run-start><i class="fas fa-play me-2" aria-hidden="true"></i>C'est parti</button>
    </div>

    {{-- Exercice en cours --}}
    <div class="run-card p-0 overflow-hidden" data-screen="run" hidden>
        <div class="run-progress" aria-hidden="true"><span data-progress></span></div>
        <div class="px-3 pt-3">
            <p class="small text-muted mb-1" data-position></p>
            <h1 class="h4 fw-bold mb-1" data-name></h1>
            <p class="small mb-2" data-meta></p>
        </div>

        <div class="run-band" data-band aria-live="polite">
            <div class="run-phase" data-phase></div>
            <div class="run-big" data-big></div>
            <div class="run-sub" data-sub></div>
        </div>

        <div class="p-3">
            <p class="run-note mb-3" data-note hidden></p>
            <figure class="run-figure mb-3" data-figure hidden><video muted loop playsinline preload="auto" data-video hidden></video><img src="" alt="" data-image hidden></figure>

            <div class="d-grid gap-2 mb-3">
                <button type="button" class="btn run-btn-main btn-lg" data-run-done hidden><i class="fas fa-check me-2" aria-hidden="true"></i>Série terminée</button>
                <div class="run-ctrl">
                    <button type="button" class="btn btn-outline-secondary" data-run-prev><i class="fas fa-backward-step me-1" aria-hidden="true"></i>Retour</button>
                    <button type="button" class="btn btn-outline-secondary" data-run-pause><i class="fas fa-pause me-1" aria-hidden="true"></i>Pause</button>
                    <button type="button" class="btn btn-outline-secondary" data-run-skip>Passer<i class="fas fa-forward-step ms-1" aria-hidden="true"></i></button>
                </div>
            </div>
            <p class="small text-muted mb-2" data-next></p>

            <details class="run-more" data-desc-wrap hidden><summary>Description de l'exercice</summary><ul data-desc></ul></details>
            <details class="run-more run-more--tips" data-tips-wrap hidden><summary>Posture et conseils</summary><ul data-tips></ul></details>
        </div>
    </div>

    {{-- Fin --}}
    <div class="run-card" data-screen="end" hidden>
        <div class="text-center mb-3">
            <div class="run-bravo" aria-hidden="true">🎉</div>
            <h1 class="h3 fw-bold mb-1">Bravo, séance terminée&nbsp;!</h1>
            <p class="text-muted mb-0">Dites au coach comment ça s'est passé.</p>
        </div>
        @foreach ($session->swimmers as $sw)
            @php $done = $completions->get($sw->id); @endphp
            <div class="border rounded p-3 mb-3">
                <strong class="d-block mb-2">{{ $sw->first_name }}</strong>
                @if (! $faisable)
                    <p class="small text-muted mb-0">Séance prévue le {{ $session->session_date->format('d/m/Y') }} : vous pourrez la cocher à partir de cette date.</p>
                @else
                    <form method="POST" action="{{ route('user.training.complete', $session) }}">
                        @csrf
                        <input type="hidden" name="planning_swimmer_id" value="{{ $sw->id }}">
                        <input type="hidden" name="retour" value="fiche">
                        <fieldset class="mb-2">
                            <legend class="small fw-semibold mb-1">Ressenti</legend>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach (TC::FEELINGS as $val => [$emoji, $label])
                                    <input type="radio" class="btn-check" name="feeling" id="rf-{{ $sw->id }}-{{ $val }}" value="{{ $val }}" @checked($done?->feeling === $val)>
                                    <label class="btn btn-outline-secondary" for="rf-{{ $sw->id }}-{{ $val }}"><span aria-hidden="true">{{ $emoji }}</span> {{ $label }}</label>
                                @endforeach
                            </div>
                        </fieldset>
                        <label for="rc-{{ $sw->id }}" class="small fw-semibold mb-1">Ressenti, difficulté, suggestion… <span class="fw-normal text-muted">(facultatif, lu par le coach)</span></label>
                        <textarea id="rc-{{ $sw->id }}" name="comment" maxlength="500" rows="2" class="form-control mb-2" placeholder="Ex. : exercice 3 trop dur, gêne à l'épaule, j'ai aimé le gainage…">{{ $done?->comment }}</textarea>
                        <button class="btn btn-success w-100"><i class="fas fa-check me-1" aria-hidden="true"></i>Séance faite</button>
                    </form>
                @endif
            </div>
        @endforeach
        <a href="{{ route('user.training.show', $session) }}" class="btn btn-link w-100">Revenir à la fiche</a>
    </div>
</section>

<script type="application/json" id="run-plan">@json($plan)</script>
<script>window.RUN_ROUNDS = {{ (int) $rounds }};</script>
@endsection

@push('styles')
<style>
    .run-wrap { max-width: 640px; margin: 0 auto; padding: 1rem .75rem 2rem; overflow-x: hidden; }
    .run-ctrl { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .5rem; }
    .run-ctrl .btn { padding: .55rem .25rem; font-size: .95rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .run-ctrl .btn[hidden] { display: none; }
    .run-card { background: #fff; border-radius: 16px; box-shadow: 0 4px 18px rgba(18, 52, 77, .12); padding: 1.5rem; }
    .run-btn-main { background: #12344d; color: #fff; font-weight: 800; border-radius: 12px; }
    .run-btn-main:hover, .run-btn-main:focus { background: #0b2436; color: #efa425; }
    .run-progress { height: 6px; background: #e5e9ec; }
    .run-progress span { display: block; height: 100%; width: 0; background: #efa425; transition: width .3s; }
    .run-band { background: #35434b; color: #fff; text-align: center; padding: 1rem .75rem 1.1rem; transition: background .3s; }
    .run-band.is-rest { background: #2f80b8; }
    .run-band.is-last { background: #b02a37; }
    .run-phase { text-transform: uppercase; letter-spacing: .06em; font-size: .85rem; color: #efa425; font-weight: 800; }
    .run-band.is-rest .run-phase, .run-band.is-last .run-phase { color: #fff; }
    .run-big { font-size: clamp(3rem, 18vw, 5.5rem); font-weight: 800; line-height: 1.05; font-variant-numeric: tabular-nums; }
    .run-sub { font-size: 1rem; color: #e3e8eb; }
    .run-note { background: #F0F9FF; border-left: 4px solid var(--type-color); border-radius: 6px; padding: .5rem .75rem; }
    .run-figure { text-align: center; margin: 0; }
    .run-figure video { display: block; width: 100%; max-height: 38vh; object-fit: contain; border-radius: 10px; background: #fff; }
    .run-figure img { max-width: 100%; max-height: 34vh; object-fit: contain; border-radius: 10px; background: #F1F5F9; }
    .run-more { border-radius: 10px; margin-bottom: .5rem; background: #EEF6FB; }
    .run-more--tips { background: #FDF5E4; }
    .run-more summary { padding: .6rem .8rem; font-weight: 700; color: #12344d; cursor: pointer; }
    .run-more ul { margin: 0; padding: 0 .8rem .7rem 2rem; }
    .run-bravo { font-size: 3.5rem; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var plan = JSON.parse(document.getElementById('run-plan').textContent || '[]');
    if (!plan.length) return;
    var $ = function (s) { return document.querySelector(s); };
    var screens = { start: $('[data-screen="start"]'), run: $('[data-screen="run"]'), end: $('[data-screen="end"]') };
    function show(name) { Object.keys(screens).forEach(function (k) { screens[k].hidden = k !== name; }); window.scrollTo(0, 0); }

    // ----- Étapes : effort (chrono ou répétitions), récup entre séries, récup fin série -----
    var steps = [];
    plan.forEach(function (ex, i) {
        for (var s = 1; s <= ex.sets; s++) {
            steps.push({ ex: i, set: s, kind: 'effort', seconds: ex.duration || 0 });
            if (s < ex.sets && ex.rest_sets) steps.push({ ex: i, set: s, kind: 'rest', seconds: ex.rest_sets });
        }
        if (ex.rest_after && i < plan.length - 1) steps.push({ ex: i, set: ex.sets, kind: 'rest_after', seconds: ex.rest_after });
    });

    // ----- Son, vibration, écran allumé -----
    var audio = null, wakeLock = null;
    function beep(freq, ms) {
        try {
            audio = audio || new (window.AudioContext || window.webkitAudioContext)();
            var o = audio.createOscillator(), g = audio.createGain();
            o.frequency.value = freq; o.type = 'sine'; o.connect(g); g.connect(audio.destination);
            g.gain.setValueAtTime(0.35, audio.currentTime);
            g.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + ms / 1000);
            o.start(); o.stop(audio.currentTime + ms / 1000);
        } catch (e) {}
    }
    function signal() { beep(880, 600); setTimeout(function () { beep(1175, 500); }, 250); if (navigator.vibrate) navigator.vibrate([250, 100, 250]); }
    function keepAwake() { if ('wakeLock' in navigator) navigator.wakeLock.request('screen').then(function (l) { wakeLock = l; }).catch(function () {}); }
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible' && !screens.run.hidden) keepAwake(); });

    // ----- Affichage -----
    var idx = 0, remaining = 0, endAt = 0, timer = null, paused = false, lastShown = -1;
    var el = {
        progress: $('[data-progress]'), position: $('[data-position]'), name: $('[data-name]'), meta: $('[data-meta]'),
        band: $('[data-band]'), phase: $('[data-phase]'), big: $('[data-big]'), sub: $('[data-sub]'),
        note: $('[data-note]'), figure: $('[data-figure]'), image: $('[data-image]'), video: $('[data-video]'), done: $('[data-run-done]'),
        pause: $('[data-run-pause]'), next: $('[data-next]'),
        descWrap: $('[data-desc-wrap]'), desc: $('[data-desc]'), tipsWrap: $('[data-tips-wrap]'), tips: $('[data-tips]')
    };
    function fmt(sec) { sec = Math.max(0, Math.ceil(sec)); var m = Math.floor(sec / 60), s = sec % 60; return m ? m + ':' + (s < 10 ? '0' : '') + s : String(s); }
    function dur(sec) { return sec < 60 ? sec + ' s' : Math.floor(sec / 60) + ' min' + (sec % 60 ? ' ' + (sec % 60 < 10 ? '0' : '') + (sec % 60) : ''); }
    function liste(ul, wrap, items) { ul.innerHTML = ''; (items || []).forEach(function (t) { var li = document.createElement('li'); li.textContent = t; ul.appendChild(li); }); wrap.hidden = !(items && items.length); }
    function label(step) {
        var ex = plan[step.ex];
        if (step.kind === 'rest') return 'Récup ' + dur(step.seconds);
        if (step.kind === 'rest_after') return 'Récup fin série ' + dur(step.seconds);
        return ex.name + ' (série ' + step.set + '/' + ex.sets + (ex.duration ? ', ' + dur(ex.duration) : (ex.reps ? ', ' + ex.reps + ' rép.' : '')) + ')';
    }

    function render() {
        var step = steps[idx], ex = plan[step.ex];
        el.progress.style.width = Math.round(idx / steps.length * 100) + '%';
        var tours = window.RUN_ROUNDS || 1, parTour = Math.max(1, Math.round(plan.length / tours));
        el.position.textContent = 'Exercice ' + (step.ex % parTour + 1) + ' / ' + parTour + (tours > 1 ? ' · tour ' + ex.round + ' / ' + tours : '');
        if (lastShown !== step.ex) {
            el.name.textContent = ex.name;
            var meta = [];
            if (ex.level) meta.push('Niveau ' + ex.level + '/5');
            if (ex.load) meta.push('Charge : ' + ex.load);
            el.meta.textContent = meta.join(' · ');
            el.note.hidden = !ex.note; el.note.textContent = ex.note ? 'Consigne du coach : ' + ex.note : '';
            el.figure.hidden = !(ex.image || ex.video);
            el.video.hidden = !ex.video; el.image.hidden = !!ex.video || !ex.image;
            if (ex.video) { if (el.video.getAttribute('src') !== ex.video) { el.video.src = ex.video; } el.video.setAttribute('aria-label', 'Vidéo : ' + ex.name); el.video.muted = true; var pv = el.video.play(); if (pv) pv.catch(function () {}); }
            else { el.video.pause(); el.video.removeAttribute('src'); }
            if (!ex.video && ex.image) { el.image.src = ex.image; el.image.alt = 'Illustration : ' + ex.name; }
            liste(el.desc, el.descWrap, ex.description); liste(el.tips, el.tipsWrap, ex.tips);
            lastShown = step.ex;
        }
        el.band.classList.toggle('is-rest', step.kind !== 'effort');
        el.band.classList.remove('is-last');
        if (step.kind === 'effort') {
            el.phase.textContent = 'Série ' + step.set + ' / ' + ex.sets;
            if (step.seconds) { el.big.textContent = fmt(remaining); el.sub.textContent = step.seconds < 60 ? 'secondes d\u2019effort' : 'minutes d\u2019effort'; }
            else { el.big.textContent = ex.reps ? ex.reps : '—'; el.sub.textContent = ex.reps ? 'répétitions' : 'à votre rythme'; }
        } else {
            el.phase.textContent = step.kind === 'rest' ? 'Récup' : 'Récup fin série';
            el.big.textContent = fmt(remaining); el.sub.textContent = step.seconds < 60 ? 'secondes' : 'minutes';
        }
        var chrono = step.seconds > 0;
        el.done.hidden = chrono;
        el.pause.hidden = !chrono;
        el.pause.innerHTML = paused ? '<i class="fas fa-play me-1" aria-hidden="true"></i>Reprendre' : '<i class="fas fa-pause me-1" aria-hidden="true"></i>Pause';
        var n = steps[idx + 1];
        el.next.textContent = n ? 'Ensuite : ' + label(n) : 'Ensuite : fin de la séance';
    }

    function go(i) {
        clearInterval(timer); paused = false;
        if (i >= steps.length) { finish(); return; }
        idx = Math.max(0, i);
        var step = steps[idx];
        remaining = step.seconds;
        if (step.seconds) { endAt = Date.now() + step.seconds * 1000; timer = setInterval(tick, 200); }
        render();
    }
    var bipped = {};
    function tick() {
        if (paused) return;
        remaining = (endAt - Date.now()) / 1000;
        var r = Math.ceil(remaining);
        if (r <= 3 && r > 0 && !bipped[idx + '-' + r]) { bipped[idx + '-' + r] = 1; beep(660, 120); el.band.classList.add('is-last'); }
        if (remaining <= 0) { signal(); go(idx + 1); return; }
        el.big.textContent = fmt(remaining);
    }
    function finish() {
        clearInterval(timer);
        el.progress.style.width = '100%';
        signal();
        if (wakeLock) { try { wakeLock.release(); } catch (e) {} }
        show('end');
    }

    $('[data-run-start]').addEventListener('click', function () { beep(880, 80); keepAwake(); show('run'); go(0); });
    el.done.addEventListener('click', function () { beep(880, 120); go(idx + 1); });
    $('[data-run-skip]').addEventListener('click', function () { go(idx + 1); });
    $('[data-run-prev]').addEventListener('click', function () { go(idx - 1); });
    el.pause.addEventListener('click', function () {
        if (!steps[idx].seconds) return;
        if (paused) { endAt = Date.now() + remaining * 1000; paused = false; } else { paused = true; }
        render();
    });
    $('[data-run-quit]').addEventListener('click', function (e) {
        if (!screens.run.hidden && !confirm('Quitter la séance en cours ?')) e.preventDefault();
    });
})();
</script>
@endpush
