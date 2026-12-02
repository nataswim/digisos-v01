@extends('layouts.admin')

@section('title', 'Tableau de bord')

@section('content')
@php
    // Écart avec la saison précédente : « +12 vs 190 la saison précédente »
    $delta = function ($pair, $suffix = '') {
        [$now, $prev] = $pair;
        if ($now === null || $prev === null) {
            return null;
        }
        $d = round($now - $prev, 1);

        return ['class' => $d > 0 ? 'up' : ($d < 0 ? 'down' : 'same'), 'text' => ($d > 0 ? '+' : '') . $d . $suffix . ' vs ' . $prev . $suffix . ' la saison précédente'];
    };
    $name = fn ($u) => trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')) ?: $u->name;
    // Couleur de fond par rubrique (les rubriques inconnues prennent le gris)
    $colors = ['Accès rapide' => 'slate', 'Contenus' => 'blue', 'Multimédia' => 'violet', 'Sportif' => 'green',
               'Gestion' => 'orange', 'Site public' => 'teal', 'Comité directeur' => 'red', 'Sur mon téléphone' => 'pink'];
@endphp
<div class="container-fluid adm-dash">
    @include('messages._dashboard', ['index' => 'admin.messages.index', 'show' => 'admin.messages.show'])

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 fw-bold mb-0">Tableau de bord</h1>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex gap-2 align-items-center">
                <label for="saison" class="small fw-semibold mb-0">Saison</label>
                <select id="saison" name="saison" class="form-select form-select-sm" style="min-width: 8.5rem;" onchange="this.form.submit()">
                    @foreach ($seasons as $s)<option value="{{ $s }}" @selected($s === $season)>{{ $s }}</option>@endforeach
                </select>
                <noscript><button class="btn btn-sm btn-outline-secondary">Afficher</button></noscript>
            </form>
            <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener">Voir le site</a>
        </div>
    </div>

    {{-- ===================================================== chiffres clés --}}
    <section aria-labelledby="titre-chiffres" class="mb-4">
        <h2 id="titre-chiffres" class="visually-hidden">Chiffres clés de la saison {{ $season }}</h2>
        <div class="row g-3">
            @php $d = $delta($kpi['members']); @endphp
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('admin.members.index') }}" class="adm-kpi" style="--k:#2f80b8">
                    <span class="adm-kpi-label">Adhérents</span>
                    <span class="adm-kpi-value">{{ $kpi['members'][0] }}</span>
                    @if ($d)<span class="adm-kpi-line adm-{{ $d['class'] }}">{{ $d['text'] }}</span>@endif
                    <span class="adm-kpi-line">{{ $kpi['membersWithAccount']['with'] }} avec un compte sur l'application</span>
                </a>
            </div>
            @php $d = $delta($kpi['licenses']); @endphp
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('admin.ffn-licenses.index') }}" class="adm-kpi" style="--k:#157a5a">
                    <span class="adm-kpi-label">Licenciés FFN</span>
                    <span class="adm-kpi-value">{{ $kpi['licenses'][0] }}</span>
                    @if ($d)<span class="adm-kpi-line adm-{{ $d['class'] }}">{{ $d['text'] }}</span>@endif
                </a>
            </div>
            @php $d = $delta($kpi['competitions']); @endphp
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('admin.competitions.index') }}" class="adm-kpi" style="--k:#b84d0e">
                    <span class="adm-kpi-label">Compétitions</span>
                    <span class="adm-kpi-value">{{ $kpi['competitions'][0] }}</span>
                    @if ($d)<span class="adm-kpi-line adm-{{ $d['class'] }}">{{ $d['text'] }}</span>@endif
                    <span class="adm-kpi-line"><strong>{{ $kpi['competitionsPast'] }}</strong> passée(s) · <strong>{{ $kpi['competitionsUpcoming'] }}</strong> à venir</span>
                </a>
            </div>
            @php $d = $delta($kpi['attendance'], ' %'); @endphp
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('coach.assiduity.index') }}" class="adm-kpi" style="--k:#7d3c98">
                    <span class="adm-kpi-label">Taux de présence</span>
                    <span class="adm-kpi-value">{{ $kpi['attendance'][0] !== null ? $kpi['attendance'][0] . ' %' : '–' }}</span>
                    @if ($d)<span class="adm-kpi-line adm-{{ $d['class'] }}">{{ $d['text'] }}</span>@endif
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('admin.users.index') }}" class="adm-kpi" style="--k:#24679a">
                    <span class="adm-kpi-label">Comptes sur l'application</span>
                    <span class="adm-kpi-value">{{ $kpi['accounts']['total'] }}</span>
                    <span class="adm-kpi-line">{{ $kpi['accounts']['created'] }} créé(s) pendant la saison</span>
                    <span class="adm-kpi-line">
                        @foreach ($kpi['accounts']['byGroup'] as $label => $n)<span class="text-nowrap">{{ $label }} <strong>{{ $n }}</strong></span>@if (! $loop->last) · @endif @endforeach
                    </span>
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('admin.planning.swimmers.index') }}" class="adm-kpi" style="--k:#efa525">
                    <span class="adm-kpi-label">Nageurs actifs (planning)</span>
                    <span class="adm-kpi-value">{{ $kpi['swimmers'] }}</span>
                    <span class="adm-kpi-line">{{ $kpi['groups'] }} groupe(s) actif(s)</span>
                </a>
            </div>
            @php $pub = collect($kpi['published']); @endphp
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('admin.posts.index') }}" class="adm-kpi" style="--k:#0d8a8a">
                    <span class="adm-kpi-label">Publications de la saison</span>
                    <span class="adm-kpi-value">{{ $pub->sum() }}</span>
                    <span class="adm-kpi-line">
                        @foreach ($pub->filter() as $label => $n)<span class="text-nowrap">{{ $label }} <strong>{{ $n }}</strong></span>@if (! $loop->last) · @endif @endforeach
                        @if ($pub->filter()->isEmpty()) Aucune publication pendant la saison @endif
                    </span>
                    <span class="adm-kpi-line">{{ collect($kpi['online'])->sum() }} contenus en ligne au total · {{ $kpi['downloads'] }} téléchargement(s)</span>
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('admin.messages.index') }}" class="adm-kpi" style="--k:#c0392b">
                    <span class="adm-kpi-label">Messagerie de la saison</span>
                    <span class="adm-kpi-value">{{ $kpi['messages']['conversations'] }}</span>
                    <span class="adm-kpi-line">conversation(s)</span>
                    <span class="adm-kpi-line">{{ $kpi['messages']['announcements'] }} annonce(s) envoyée(s) à {{ $kpi['messages']['recipients'] }} destinataire(s)</span>
                </a>
            </div>
        </div>
    </section>

    {{-- ===================================================== activité récente --}}
    <section aria-labelledby="titre-recent" class="mb-4">
        <h2 id="titre-recent" class="visually-hidden">Activité récente</h2>
        <div class="row g-3">
            <div class="col-lg-4">
                <div class="adm-list">
                    <h3>Derniers adhérents connectés</h3>
                    <ul>
                        @forelse ($recent['logins'] as $u)
                            <li><a href="{{ route('admin.users.show', $u) }}">{{ $name($u) }}</a><span>{{ $u->last_login_at->timezone('Europe/Paris')->locale('fr')->diffForHumans() }}</span></li>
                        @empty
                            <li class="text-muted">Aucune connexion pour le moment.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="adm-list">
                    <h3>Dernières adhésions</h3>
                    <ul>
                        @forelse ($recent['memberships'] as $m)
                            <li>
                                @if ($m->member)<a href="{{ route('admin.members.show', $m->member) }}">{{ $m->member->first_name }} {{ $m->member->last_name }}</a>@else <span>—</span> @endif
                                <span>{{ \App\Models\Membership::SITUATIONS[$m->situation] ?? '' }} · {{ $m->created_at->timezone('Europe/Paris')->format('d/m/Y') }}</span>
                            </li>
                        @empty
                            <li class="text-muted">Aucune adhésion enregistrée.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="adm-list">
                    <h3>Derniers comptes créés</h3>
                    <ul>
                        @forelse ($recent['accounts'] as $u)
                            <li><a href="{{ route('admin.users.show', $u) }}">{{ $name($u) }}</a><span>{{ $u->role?->name ?? 'Sans rôle' }} · {{ $u->created_at->timezone('Europe/Paris')->format('d/m/Y') }}</span></li>
                        @empty
                            <li class="text-muted">Aucun compte.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- ===================================================== rubriques --}}
    @foreach ($sections as $section)
        <section class="adm-section adm-section--{{ $colors[$section['title']] ?? 'slate' }}" aria-labelledby="rubrique-{{ $loop->index }}">
            <h2 id="rubrique-{{ $loop->index }}" class="adm-section-title">{{ $section['title'] }}</h2>
            <div class="row g-3">
                @foreach ($section['cards'] as $card)
                    <div class="col-sm-6 col-lg-4 col-xxl-3">
                        <div class="adm-card">
                            <a href="{{ $card['url'] }}" class="adm-card-title" @if ($card['external']) target="_blank" rel="noopener" @endif>
                                {{ $card['label'] }}
                                @if ($card['badge'])<span class="badge bg-danger ms-1">{{ $card['badge'] }}</span>@endif
                            </a>
                            @if ($card['count'])<div class="adm-card-count">{{ $card['count'] }}</div>@endif
                            @if ($card['links'])
                                <ul class="adm-card-links">
                                    @foreach ($card['links'] as $link)
                                        <li><a href="{{ $link['url'] }}" @if ($link['external']) target="_blank" rel="noopener" @endif>{{ $link['label'] }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
@endsection

@push('styles')
<style>
    /* Chiffres clés */
    .adm-kpi { display: flex; flex-direction: column; gap: .15rem; height: 100%; padding: .9rem 1rem; background: #fff; border-radius: 12px;
               border-left: 5px solid var(--k); box-shadow: 0 1px 3px rgb(0 0 0 / 8%); color: #1c2111; text-decoration: none; }
    .adm-kpi:hover, .adm-kpi:focus-visible { box-shadow: 0 6px 16px rgb(0 0 0 / 12%); color: #1c2111; }
    .adm-kpi-label { font-size: .85rem; font-weight: 700; color: var(--k); }
    .adm-kpi-value { font-size: 1.9rem; font-weight: 800; line-height: 1.1; }
    .adm-kpi-line { font-size: .8rem; color: #5a6270; }
    .adm-up { color: #157a3c; font-weight: 600; }
    .adm-down { color: #c0392b; font-weight: 600; }

    /* Listes récentes */
    .adm-list { background: #fff; border-radius: 12px; padding: .9rem 1rem; box-shadow: 0 1px 3px rgb(0 0 0 / 8%); height: 100%; }
    .adm-list h3 { font-size: .95rem; font-weight: 800; margin-bottom: .5rem; }
    .adm-list ul { list-style: none; margin: 0; padding: 0; }
    .adm-list li { display: flex; justify-content: space-between; gap: .5rem; padding: .3rem 0; border-top: 1px solid #eef1f3; font-size: .88rem; }
    .adm-list li:first-child { border-top: 0; }
    .adm-list li span { color: #6b7280; font-size: .8rem; text-align: right; }

    /* Rubriques : un fond de couleur par rubrique, cartes blanches sans icône */
    .adm-section { --bg: #eef1f4; --c: #475569; background: var(--bg); border-radius: 16px; padding: 1rem 1rem 1.1rem; margin-bottom: 1.25rem; }
    .adm-section--slate  { --bg: #eef1f4; --c: #334155; }
    .adm-section--blue   { --bg: #e6f1fb; --c: #1d5f8f; }
    .adm-section--violet { --bg: #f1eafb; --c: #6a35a8; }
    .adm-section--green  { --bg: #e5f6ec; --c: #157a3c; }
    .adm-section--orange { --bg: #fff1e2; --c: #b45309; }
    .adm-section--teal   { --bg: #e2f6f5; --c: #0d7377; }
    .adm-section--red    { --bg: #fdeaea; --c: #b42318; }
    .adm-section--pink   { --bg: #fde9f3; --c: #a3155c; }
    .adm-section-title { font-size: 1.05rem; font-weight: 800; color: var(--c); text-transform: uppercase; letter-spacing: .04em; margin-bottom: .75rem; }
    .adm-card { background: #fff; border-radius: 12px; padding: .75rem .9rem; height: 100%; border-top: 3px solid var(--c); box-shadow: 0 1px 2px rgb(0 0 0 / 6%); }
    .adm-card-title { display: block; font-weight: 800; color: #1c2111; text-decoration: none; }
    .adm-card-title:hover, .adm-card-title:focus-visible { color: var(--c); text-decoration: underline; }
    .adm-card-count { font-size: .8rem; color: #6b7280; }
    .adm-card-links { list-style: none; margin: .4rem 0 0; padding: 0; display: flex; flex-wrap: wrap; gap: .25rem .4rem; }
    .adm-card-links a { display: inline-block; font-size: .82rem; padding: .15rem .5rem; border-radius: 999px; background: var(--bg); color: var(--c); text-decoration: none; }
    .adm-card-links a:hover, .adm-card-links a:focus-visible { background: var(--c); color: #fff; }
</style>
@endpush
