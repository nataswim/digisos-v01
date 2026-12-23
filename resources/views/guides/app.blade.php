{{-- « Comment utiliser l'application » : guide simple d'un espace (adhérent, visiteur, coach). Variables : $guide, $layout --}}
@extends($layout)

@section('title', "Comment utiliser l'application")

@section('content')
@php use App\Support\AppGuides as G; $isMember = in_array($guide['space'], ['member', 'visitor'], true); @endphp

@if ($isMember)
    <x-member.header title="Comment utiliser l'application" icon="fa-life-ring" :lead="$guide['lead']">
        <a href="{{ route($guide['space'] === 'visitor' ? 'visitor.dashboard' : 'user.dashboard') }}" class="btn btn-outline-light">
            <i class="fas fa-arrow-left me-2" aria-hidden="true"></i>Mon espace
        </a>
    </x-member.header>
@else
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <p class="text-uppercase small fw-semibold text-muted mb-1">Espace coachs</p>
            <h1 class="h3 fw-bold mb-1"><i class="fas fa-life-ring text-primary me-2" aria-hidden="true"></i>Comment utiliser l'application</h1>
            <p class="text-muted mb-0">{{ $guide['lead'] }}</p>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary d-print-none" onclick="window.print()"><i class="fas fa-print me-1" aria-hidden="true"></i>Imprimer</button>
    </div>
@endif

<div class="{{ $isMember ? 'py-4' : '' }} ag-guide">
    {{-- Première fois --}}
    <section class="ag-card ag-start mb-4" aria-labelledby="premiere-fois">
        <h2 id="premiere-fois" class="h4 fw-bold mb-3"><i class="fas fa-flag-checkered me-2" aria-hidden="true"></i>Première fois ? Commencez ici</h2>
        <ol class="ag-start-list">
            @foreach ($guide['start'] as [$icon, $titre, $texte])
                <li>
                    <span class="ag-num" aria-hidden="true">{{ $loop->iteration }}</span>
                    <div>
                        <h3 class="h6 fw-bold mb-1"><i class="fas {{ $icon }} me-1" aria-hidden="true"></i>{{ $titre }}</h3>
                        <p class="mb-0">{!! G::md($texte) !!}</p>
                    </div>
                </li>
            @endforeach
        </ol>
        @if (Route::has('app.install'))
            <a href="{{ route('app.install') }}" class="btn btn-sm btn-dark mt-2 d-print-none"><i class="fas fa-mobile-screen me-1" aria-hidden="true"></i>Installer l'application et activer les notifications</a>
        @endif
    </section>

    {{-- Je veux… --}}
    <section class="mb-4" aria-labelledby="je-veux">
        <h2 id="je-veux" class="h4 fw-bold mb-3"><i class="fas fa-hand-pointer me-2" aria-hidden="true"></i>Je veux…</h2>
        <div class="ag-tasks">
            @foreach ($guide['tasks'] as [$id, $icon, $titre, $etapes, $route, $cta])
                <details id="{{ $id }}" class="ag-card ag-task">
                    <summary>
                        <span class="ag-task-icon" aria-hidden="true"><i class="fas {{ $icon }}"></i></span>
                        <span class="ag-task-title">{{ $titre }}</span>
                        <i class="fas fa-chevron-down ag-chevron" aria-hidden="true"></i>
                    </summary>
                    <ol class="ag-steps">
                        @foreach ($etapes as $etape)<li>{!! G::md($etape) !!}</li>@endforeach
                    </ol>
                    @if ($route && Route::has($route))
                        <a href="{{ route($route, $route === 'user.messages.create' ? ['sujet' => "Demande d'information"] : []) }}" class="btn btn-primary btn-sm d-print-none">
                            Y aller : {{ $cta }} <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i>
                        </a>
                    @endif
                </details>
            @endforeach
        </div>
    </section>

    {{-- FAQ --}}
    <section id="faq" class="mb-4" aria-labelledby="faq-titre">
        <h2 id="faq-titre" class="h4 fw-bold mb-3"><i class="fas fa-circle-question me-2" aria-hidden="true"></i>Questions fréquentes</h2>
        @foreach ($guide['faq'] as [$question, $reponse])
            <details class="ag-card ag-faq">
                <summary><span>{{ $question }}</span><i class="fas fa-chevron-down ag-chevron" aria-hidden="true"></i></summary>
                <p class="mb-0 mt-2">{!! G::md($reponse) !!}</p>
            </details>
        @endforeach
    </section>

    @if ($guide['help'] && Route::has($guide['help'][0]))
        <div class="ag-card ag-help d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div><strong>Vous ne trouvez pas la réponse ?</strong><br>Écrivez au club : on vous répond dans « Mes messages ».</div>
            <a href="{{ route($guide['help'][0], $guide['help'][1]) }}" class="btn btn-primary d-print-none"><i class="fas fa-circle-question me-1" aria-hidden="true"></i>Demande d'information</a>
        </div>
    @endif
</div>
@endsection

@push('styles')
<style>
    .ag-guide { font-size: 1.05rem; }
    .ag-card { background: #fff; border-radius: 14px; box-shadow: 0 2px 10px rgba(15, 47, 71, .07); padding: 1.1rem 1.25rem; }
    .ag-start { background-image: linear-gradient(129deg, #f9be38 85%, #2f80b8 0); color: #1c2111; border-radius: 15px 0 15px 0; }
    .ag-start h2, .ag-start h3 { color: #1c2111; }
    .ag-start-list { list-style: none; padding: 0; margin: 0 0 .5rem; display: grid; gap: .9rem; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); padding-right: 10%; }
    .ag-start-list li { display: flex; gap: .75rem; align-items: flex-start; }
    .ag-num { flex: 0 0 2.2rem; height: 2.2rem; border-radius: 50%; background: #1c2111; color: #f9be38; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; }
    .ag-tasks { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); align-items: start; }
    .ag-task summary, .ag-faq summary { list-style: none; cursor: pointer; display: flex; align-items: center; gap: .75rem; font-weight: 700; color: #1d293d; }
    .ag-task summary::-webkit-details-marker, .ag-faq summary::-webkit-details-marker { display: none; }
    .ag-task summary:focus-visible, .ag-faq summary:focus-visible { outline: 3px solid #2e80b8; outline-offset: 4px; border-radius: 6px; }
    .ag-task-icon { flex: 0 0 2.6rem; height: 2.6rem; border-radius: 12px; background: #eef5fb; color: #2e80b8; display: inline-flex; align-items: center; justify-content: center; font-size: 1.15rem; }
    .ag-task-title { flex: 1; }
    .ag-chevron { color: #7a8796; transition: transform .2s; margin-left: auto; }
    details[open] > summary .ag-chevron { transform: rotate(180deg); }
    .ag-task[open] { box-shadow: 0 6px 18px rgba(46, 128, 184, .18); }
    .ag-steps { margin: .9rem 0 .9rem; padding-left: 1.4rem; line-height: 1.6; }
    .ag-steps li { margin-bottom: .35rem; }
    .ag-faq { margin-bottom: .6rem; }
    .ag-faq p { color: #3b4656; line-height: 1.6; }
    .ag-help { background: #eef5fb; }
    @media print {
        .ag-guide details > *:not(summary) { display: block !important; }
        .ag-card { box-shadow: none; border: 1px solid #ccd6e0; break-inside: avoid; }
    }
</style>
@endpush

@push('scripts')
<script>
    // Lien vers une fiche (#convocation…) : elle s'ouvre et s'affiche
    (function () {
        function ouvrir() {
            var id = decodeURIComponent(location.hash.slice(1));
            var el = id && document.getElementById(id);
            if (el && el.tagName === 'DETAILS') { el.open = true; el.scrollIntoView({ block: 'start' }); }
        }
        window.addEventListener('hashchange', ouvrir);
        ouvrir();
        // Impression : toutes les fiches ouvertes
        window.addEventListener('beforeprint', function () { document.querySelectorAll('.ag-guide details').forEach(function (d) { d.open = true; }); });
    })();
</script>
@endpush
