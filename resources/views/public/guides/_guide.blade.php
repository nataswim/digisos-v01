{{--
    Mise en page commune des trois guides d'utilisation (adhérents, coachs, comité directeur).
    Variables :
      $current   : 'adherents' | 'coachs' | 'comite' (onglet actif)
      $eyebrow, $title, $lead
      $highlight : encadré mis en avant (facultatif) : title, text, points[], buttons[[label, url, icon, style]]
      $sections  : [id, icon, color, title, intro, steps[[title, text]], tip, links[[label, url]]]
      $faq       : [[question, réponse]]
    Dans les textes, **mot** s'affiche en gras (le reste est échappé).
--}}
@php
    $fmt = fn (?string $t) => $t === null ? '' : preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', e($t));
    $guides = [
        'adherents' => ['Adhérents et familles', 'fa-person-swimming', route('guide')],
        'coachs' => ['Coachs', 'fa-chalkboard-user', route('guide.coaches')],
        'comite' => ['Bénévoles du comité directeur', 'fa-landmark', route('guide.committee')],
    ];
@endphp

<x-public.hero :title="$title" :eyebrow="$eyebrow" icon="fa-life-ring" :lead="$lead" />

<section class="py-4 bg-white border-bottom">
    <div class="container-lg">
        <nav class="gd-tabs" aria-label="Choisir un guide">
            @foreach ($guides as $key => [$label, $icon, $url])
                <a href="{{ $url }}" class="gd-tab {{ $key === $current ? 'is-active' : '' }}" @if ($key === $current) aria-current="page" @endif>
                    <i class="fas {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container-lg">
        @if (! empty($highlight))
            <div class="gd-highlight mb-5" role="note" aria-labelledby="gd-highlight-title">
                <div class="gd-highlight__icon"><i class="fas {{ $highlight['icon'] ?? 'fa-bell' }}" aria-hidden="true"></i></div>
                <div class="gd-highlight__body">
                    <p class="gd-highlight__eyebrow">{{ $highlight['eyebrow'] ?? 'Indispensable' }}</p>
                    <h2 id="gd-highlight-title">{{ $highlight['title'] }}</h2>
                    <p class="mb-3">{!! $fmt($highlight['text']) !!}</p>
                    @if (! empty($highlight['points']))
                        <ul class="gd-highlight__points">
                            @foreach ($highlight['points'] as $point)
                                <li><i class="fas fa-check" aria-hidden="true"></i><span>{!! $fmt($point) !!}</span></li>
                            @endforeach
                        </ul>
                    @endif
                    @if (! empty($highlight['buttons']))
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            @foreach ($highlight['buttons'] as [$label, $url, $icon, $style])
                                <a href="{{ $url }}" class="gd-btn gd-btn--{{ $style }}"><i class="fas {{ $icon }} me-2" aria-hidden="true"></i>{{ $label }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <div class="row g-4">
            {{-- Sommaire --}}
            <div class="col-lg-3">
                <nav class="gd-toc" aria-labelledby="gd-toc-title">
                    <h2 id="gd-toc-title">Sommaire</h2>
                    <ol>
                        @foreach ($sections as $s)
                            <li><a href="#{{ $s['id'] }}">{{ $s['title'] }}</a></li>
                        @endforeach
                        <li><a href="#faq">Questions fréquentes</a></li>
                    </ol>
                </nav>
            </div>

            <div class="col-lg-9">
                @foreach ($sections as $s)
                    <section id="{{ $s['id'] }}" class="gd-section" style="--gd-color: {{ $s['color'] }};" aria-labelledby="{{ $s['id'] }}-titre">
                        <header class="gd-section__head">
                            <span class="gd-section__num">{{ $loop->iteration }}</span>
                            <div>
                                <h2 id="{{ $s['id'] }}-titre"><i class="fas {{ $s['icon'] }} me-2" aria-hidden="true"></i>{{ $s['title'] }}</h2>
                                @if (! empty($s['intro']))<p>{!! $fmt($s['intro']) !!}</p>@endif
                            </div>
                        </header>
                        <ol class="gd-steps">
                            @foreach ($s['steps'] as [$stepTitle, $stepText])
                                <li>
                                    <strong>{{ $stepTitle }}</strong>
                                    <span>{!! $fmt($stepText) !!}</span>
                                </li>
                            @endforeach
                        </ol>
                        @if (! empty($s['tip']))
                            <p class="gd-tip"><i class="fas fa-lightbulb" aria-hidden="true"></i><span>{!! $fmt($s['tip']) !!}</span></p>
                        @endif
                        @if (! empty($s['links']))
                            <p class="gd-links mb-0">
                                @foreach ($s['links'] as [$label, $url])
                                    <a href="{{ $url }}"><i class="fas fa-chevron-right" aria-hidden="true"></i>{{ $label }}</a>
                                @endforeach
                            </p>
                        @endif
                    </section>
                @endforeach

                {{-- Questions fréquentes --}}
                <section id="faq" class="gd-section gd-faq" style="--gd-color: #1c2111;" aria-labelledby="faq-titre">
                    <header class="gd-section__head">
                        <span class="gd-section__num"><i class="fas fa-question" aria-hidden="true"></i></span>
                        <div><h2 id="faq-titre">Questions fréquentes</h2></div>
                    </header>
                    <div class="accordion" id="gdFaq">
                        @foreach ($faq as $i => [$q, $r])
                            <div class="accordion-item">
                                <h3 class="accordion-header" id="gd-q-{{ $i }}">
                                    <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#gd-r-{{ $i }}" aria-expanded="false" aria-controls="gd-r-{{ $i }}">{{ $q }}</button>
                                </h3>
                                <div id="gd-r-{{ $i }}" class="accordion-collapse collapse" aria-labelledby="gd-q-{{ $i }}" data-bs-parent="#gdFaq">
                                    <div class="accordion-body">{!! $fmt($r) !!}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>
        </div>
    </div>
</section>

{{-- Besoin d'aide --}}
<section class="py-5 gd-help">
    <div class="container-lg text-center">
        <h2 class="fw-bold mb-2">Vous n'avez pas trouvé votre réponse ?</h2>
        <p class="mb-4">Le club vous répond : <a href="mailto:cnbb079@gmail.com">cnbb079@gmail.com</a> · <a href="tel:+33602350843">06 02 35 08 43</a></p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ route('contact') }}" class="gd-btn gd-btn--yellow"><i class="fas fa-envelope me-2" aria-hidden="true"></i>Contacter le club</a>
            <a href="{{ route('sections') }}" class="gd-btn gd-btn--ghost"><i class="fas fa-compass me-2" aria-hidden="true"></i>Toutes les rubriques</a>
        </div>
    </div>
</section>

@push('styles')
<style>
    .gd-tabs { display: flex; flex-wrap: wrap; gap: .6rem; justify-content: center; }
    .gd-tab { display: inline-flex; align-items: center; gap: .55rem; padding: .7rem 1.2rem; border-radius: .8rem; background: #f0f1f0; color: #1c2111; font-weight: 700; text-decoration: none; border: 2px solid transparent; transition: background-color .15s, color .15s; }
    .gd-tab i { color: #efa525; }
    .gd-tab:hover, .gd-tab:focus-visible { background: #000; color: #fff; }
    .gd-tab.is-active { background: #000; color: #fff; border-color: #efa525; }

    .gd-highlight { display: flex; gap: 1.4rem; align-items: flex-start; background: #000; color: #fff; border-radius: 1.1rem; padding: 2rem 2.2rem; border: 4px solid #efa525; box-shadow: 0 1rem 2.5rem rgb(0 0 0 / 20%); }
    .gd-highlight__icon { flex: none; width: 4rem; height: 4rem; border-radius: 1rem; background: #efa525; color: #000; display: inline-flex; align-items: center; justify-content: center; font-size: 1.8rem; }
    .gd-highlight__eyebrow { text-transform: uppercase; letter-spacing: .1em; font-weight: 800; color: #efa525; font-size: .85rem; margin: 0 0 .3rem; }
    .gd-highlight h2 { color: #fff; font-weight: 800; font-size: clamp(1.35rem, 2.6vw, 1.9rem); margin-bottom: .6rem; }
    .gd-highlight p { color: #e3e3e3; font-size: 1.05rem; }
    .gd-highlight__points { list-style: none; padding: 0; margin: 0; display: grid; gap: .45rem; }
    .gd-highlight__points li { display: flex; gap: .6rem; }
    .gd-highlight__points i { color: #efa525; margin-top: .3rem; }
    .gd-btn { display: inline-flex; align-items: center; font-weight: 800; padding: .75rem 1.3rem; border-radius: .7rem; text-decoration: none; border: 2px solid transparent; transition: background-color .15s, color .15s; }
    .gd-btn--yellow { background: #efa525; color: #1c2111; }
    .gd-btn--yellow:hover, .gd-btn--yellow:focus-visible { background: #ffc94d; color: #000; }
    .gd-btn--ghost { border-color: rgba(255, 255, 255, .8); color: #fff; }
    .gd-btn--ghost:hover, .gd-btn--ghost:focus-visible { background: #fff; color: #000; }
    .gd-btn:focus-visible { outline: 3px solid #fff; outline-offset: 2px; }

    .gd-toc { position: sticky; top: 1rem; background: #fff; border-radius: 1rem; padding: 1.1rem 1.2rem; box-shadow: 0 .5rem 1.5rem rgb(0 0 0 / 6%); }
    .gd-toc h2 { font-size: 1rem; font-weight: 800; margin-bottom: .6rem; }
    .gd-toc ol { margin: 0; padding-left: 1.2rem; }
    .gd-toc li { margin-bottom: .35rem; }
    .gd-toc a { color: #1c2111; text-decoration: none; }
    .gd-toc a:hover, .gd-toc a:focus-visible { text-decoration: underline; color: #24679a; }

    .gd-section { background: #fff; border-radius: 1rem; padding: 1.5rem 1.6rem; margin-bottom: 1.4rem; box-shadow: 0 .5rem 1.5rem rgb(0 0 0 / 6%); border-top: 6px solid var(--gd-color); scroll-margin-top: 1rem; }
    .gd-section__head { display: flex; gap: 1rem; align-items: flex-start; margin-bottom: 1rem; }
    .gd-section__num { flex: none; width: 2.6rem; height: 2.6rem; border-radius: 50%; background: var(--gd-color); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.1rem; }
    .gd-section h2 { font-size: 1.3rem; font-weight: 800; margin: .2rem 0 .3rem; color: #1c2111; }
    .gd-section h2 i { color: var(--gd-color); }
    .gd-section__head p { margin: 0; color: #4f5b63; }
    .gd-steps { list-style: none; counter-reset: gd; padding: 0; margin: 0; display: grid; gap: .8rem; }
    .gd-steps li { counter-increment: gd; position: relative; padding: .8rem 1rem .8rem 3.2rem; background: #f7f8f7; border-radius: .8rem; }
    .gd-steps li::before { content: counter(gd); position: absolute; left: .9rem; top: .8rem; width: 1.6rem; height: 1.6rem; border-radius: 50%; background: #000; color: #efa525; font-weight: 800; font-size: .85rem; display: flex; align-items: center; justify-content: center; }
    .gd-steps li > strong { display: block; margin-bottom: .15rem; }
    .gd-steps li > span strong { color: #1c2111; }
    .gd-steps li > span { color: #3d474e; }
    .gd-tip { display: flex; gap: .7rem; margin: 1rem 0 0; padding: .8rem 1rem; border-radius: .7rem; background: #fff6e3; border-left: 4px solid #efa525; }
    .gd-tip i { color: #c27a00; margin-top: .25rem; }
    .gd-links { display: flex; flex-wrap: wrap; gap: .5rem 1.2rem; margin-top: 1rem; }
    .gd-links a { font-weight: 700; text-decoration: none; color: #24679a; }
    .gd-links a i { color: #efa525; font-size: .75rem; margin-right: .35rem; }
    .gd-links a:hover, .gd-links a:focus-visible { text-decoration: underline; }
    .gd-faq .accordion-item { border: 0; border-bottom: 1px solid #e6e8e6; }
    .gd-faq .accordion-button:not(.collapsed) { background: #000; color: #fff; }
    .gd-faq .accordion-button:not(.collapsed)::after { filter: invert(1); }
    .gd-help { background: #12344d; color: #fff; }
    .gd-help h2 { color: #fff; }
    .gd-help a:not(.gd-btn) { color: #fff; }
    @media (max-width: 767.98px) {
        .gd-highlight { flex-direction: column; padding: 1.5rem 1.25rem; }
        .gd-section { padding: 1.2rem 1rem; }
        .gd-steps li { padding-left: 2.9rem; }
        .gd-toc { position: static; }
    }
    @media (prefers-reduced-motion: reduce) { .gd-tab, .gd-btn { transition: none; } }
</style>
@endpush
