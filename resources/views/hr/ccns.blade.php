@extends($layout)

@section('title', 'La convention collective du sport (CCNS)')

@section('content')
@php
    use App\Support\Ccns;
    use App\Support\AppGuides;
    $md = fn ($t) => AppGuides::md($t);
    $hr = \App\Support\CoachHr::canViewAll(auth()->user());
@endphp
<div class="{{ $space === 'coach' ? 'container-lg' : '' }} ccns">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3">
        <div>
            <p class="text-uppercase small fw-semibold text-muted mb-1">{{ $space === 'coach' ? 'Espace coach' : 'Comité directeur' }} · ressources humaines</p>
            <h1 class="h3 fw-bold mb-1"><i class="fas fa-scale-balanced text-primary me-2" aria-hidden="true"></i>La convention collective du sport (CCNS)</h1>
            <p class="text-muted small mb-0">IDCC 2511 · l'essentiel pour les dirigeants bénévoles et pour les salariés du club, avec les liens vers les textes et une FAQ.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 cd-noprint">
            @if ($space === 'committee')@include('committee._home-button')@endif
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="window.print()"><i class="fas fa-print me-1" aria-hidden="true"></i>Imprimer / PDF</button>
        </div>
    </div>

    <div class="ccns-intro mb-4">
        <p class="mb-2"><strong>La CCNS</strong> (convention collective nationale du sport, signée le 7 juillet 2005, IDCC 2511) fixe les règles du travail des <strong>salariés des clubs et structures sportives</strong> : contrat, classification et salaires, temps de travail, congés, maladie, prévoyance, formation. Elle complète le Code du travail : quand les deux prévoient une règle différente, c'est en principe <strong>la plus favorable au salarié</strong> qui s'applique.</p>
        <p class="small mb-0"><i class="fas fa-circle-info me-1" aria-hidden="true"></i>Cette page est un <strong>résumé d'information</strong> (vérifié en décembre 2026). Seul le <a href="{{ Ccns::LEGIFRANCE }}" target="_blank" rel="noopener">texte officiel sur Légifrance</a> fait foi.</p>
    </div>

    <nav class="ccns-jump mb-4 cd-noprint" aria-label="Sur cette page">
        <a href="#dirigeants"><i class="fas fa-landmark" aria-hidden="true"></i>Dirigeants bénévoles</a>
        <a href="#salaries"><i class="fas fa-user-tie" aria-hidden="true"></i>Salariés</a>
        <a href="#evenements"><i class="fas fa-people-roof" aria-hidden="true"></i>Événements familiaux</a>
        <a href="#conges-cnbb"><i class="fas fa-umbrella-beach" aria-hidden="true"></i>Congés au CNBB</a>
        <a href="#liens"><i class="fas fa-link" aria-hidden="true"></i>Liens</a>
        <a href="#faq"><i class="fas fa-circle-question" aria-hidden="true"></i>FAQ</a>
    </nav>

    <section id="dirigeants" class="mb-4" aria-labelledby="t-dirigeants">
        <h2 id="t-dirigeants" class="h5 fw-bold mb-3"><i class="fas fa-landmark me-2" aria-hidden="true"></i>Pour les dirigeants bénévoles (le club employeur)</h2>
        <div class="row g-3">
            @foreach (Ccns::employer() as [$icon, $titre, $texte])
                <div class="col-md-6"><div class="ccns-card h-100"><h3 class="h6 fw-bold"><i class="fas {{ $icon }} me-2" aria-hidden="true"></i>{{ $titre }}</h3><p class="mb-0">{!! $md($texte) !!}</p></div></div>
            @endforeach
        </div>
    </section>

    <section id="salaries" class="mb-4" aria-labelledby="t-salaries">
        <h2 id="t-salaries" class="h5 fw-bold mb-3"><i class="fas fa-user-tie me-2" aria-hidden="true"></i>Pour les salariés (coachs, éducateurs)</h2>
        <div class="row g-3">
            @foreach (Ccns::employee() as [$icon, $titre, $texte])
                <div class="col-md-6"><div class="ccns-card h-100"><h3 class="h6 fw-bold"><i class="fas {{ $icon }} me-2" aria-hidden="true"></i>{{ $titre }}</h3><p class="mb-0">{!! $md($texte) !!}</p></div></div>
            @endforeach
        </div>
    </section>

    <section id="evenements" class="mb-4" aria-labelledby="t-evenements">
        <h2 id="t-evenements" class="h5 fw-bold mb-2"><i class="fas fa-people-roof me-2" aria-hidden="true"></i>Congés pour événements familiaux</h2>
        <p class="small text-muted">Jours ouvrables, payés, sur justificatif. Quand le Code du travail prévoit plus que la CCNS (article 7.2), c'est la durée la plus longue qui s'applique.</p>
        <div class="table-responsive ccns-card p-0">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th scope="col">Événement</th><th scope="col">Durée</th><th scope="col">Source</th></tr></thead>
                <tbody>
                    @foreach (Ccns::familyLeaves() as [$evt, $duree, $source])
                        <tr><td>{{ $evt }}</td><td class="fw-bold text-nowrap">{{ $duree }}</td><td class="small text-muted">{{ $source }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section id="conges-cnbb" class="ccns-yellow mb-4" aria-labelledby="t-conges">
        <h2 id="t-conges" class="h5 fw-bold mb-2"><i class="fas fa-umbrella-beach me-2" aria-hidden="true"></i>Demander et accorder un congé au CNBB</h2>
        <ol class="mb-3">
            <li>Le salarié remplit sa demande dans <strong>Espace coach → Mes congés</strong> (type, dates, raison, justificatif).</li>
            <li>Le <strong>président</strong> reçoit une notification et répond : <strong>« Demande approuvée »</strong> ou <strong>« Demande rejetée »</strong>, avec un commentaire.</li>
            <li>Le salarié est prévenu ; le formulaire du club rempli se télécharge en <strong>PDF</strong>, à signer.</li>
        </ol>
        <div class="d-flex flex-wrap gap-2 cd-noprint">
            @if ($space === 'coach' && \App\Support\CoachHr::isTracked(auth()->user()))
                <a href="{{ route('coach.leaves.index') }}" class="btn btn-dark btn-sm"><i class="fas fa-umbrella-beach me-1" aria-hidden="true"></i>Mes congés</a>
            @endif
            @if ($space === 'committee' && $hr)
                <a href="{{ route('committee.leaves.index') }}" class="btn btn-dark btn-sm"><i class="fas fa-umbrella-beach me-1" aria-hidden="true"></i>Congés des salariés</a>
            @endif
        </div>
    </section>

    <section id="liens" class="mb-4" aria-labelledby="t-liens">
        <h2 id="t-liens" class="h5 fw-bold mb-3"><i class="fas fa-link me-2" aria-hidden="true"></i>Liens utiles</h2>
        <div class="row g-2">
            @foreach (Ccns::links() as [$titre, $url, $desc])
                <div class="col-md-6">
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="ccns-link">
                        <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                        <span><strong>{{ $titre }}</strong><br><small>{{ $desc }}</small></span>
                        <span class="visually-hidden"> (nouvel onglet)</span>
                    </a>
                </div>
            @endforeach
        </div>
    </section>

    <section id="faq" class="mb-4" aria-labelledby="t-faq">
        <h2 id="t-faq" class="h5 fw-bold mb-3"><i class="fas fa-circle-question me-2" aria-hidden="true"></i>Questions fréquentes</h2>
        @foreach (Ccns::faq() as [$q, $a])
            <details class="ccns-faq"><summary>{{ $q }}</summary><p class="mb-0">{!! $md($a) !!}</p></details>
        @endforeach
    </section>
</div>
@endsection

@push('styles')
<style>
    .ccns-intro { background: #eef5fb; border: 1px solid #d7e8f4; border-radius: 12px; padding: 1rem 1.2rem; }
    .ccns-card { background: #fff; border: 1px solid #e6edf3; border-radius: 12px; padding: 1rem 1.1rem; box-shadow: 0 2px 6px rgba(15, 47, 71, .05); }
    .ccns-card h3 i { color: #2e80b8; }
    .ccns-jump { display: flex; flex-wrap: wrap; gap: .5rem; }
    .ccns .ccns-jump a { display: inline-flex; gap: .4rem; align-items: center; padding: .4rem .8rem; border-radius: 999px; background: #eef5fb; color: #0f2f47; font-weight: 600; font-size: .9rem; text-decoration: none; }
    .ccns .ccns-jump a:hover, .ccns .ccns-jump a:focus-visible { background: #2e80b8; color: #fff; }
    .ccns-yellow { background-image: linear-gradient(129deg, #f9be38 85%, #2f80b8 0); color: #1c2111; border-radius: 15px 0 15px 0; padding: 1.1rem 1.25rem; }
    .ccns-yellow h2 { color: #1c2111; }
    .ccns .ccns-link { display: flex; gap: .7rem; align-items: flex-start; height: 100%; padding: .75rem .9rem; border-radius: 12px; border: 1px solid #d7e8f4; background: #fff; color: #0f2f47; text-decoration: none; }
    .ccns .ccns-link i { color: #2e80b8; margin-top: .2rem; }
    .ccns .ccns-link:hover, .ccns .ccns-link:focus-visible { border-color: #2e80b8; background: #eef5fb; }
    .ccns-faq { background: #fff; border: 1px solid #e6edf3; border-radius: 10px; padding: .7rem 1rem; margin-bottom: .5rem; }
    .ccns-faq summary { font-weight: 700; cursor: pointer; }
    .ccns-faq[open] summary { margin-bottom: .4rem; }
    @media print { .ccns-faq { break-inside: avoid; } }
</style>
@endpush

@push('scripts')
<script>
    window.addEventListener('beforeprint', () => document.querySelectorAll('.ccns-faq').forEach(d => d.open = true));
</script>
@endpush
