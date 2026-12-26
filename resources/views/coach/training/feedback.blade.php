@extends('layouts.coach')

@section('title', 'Ressentis des nageurs')

@section('content')
@php
    use App\Models\TrainingCompletion as TC;
    use App\Models\TrainingSession as TS;
    use App\Http\Controllers\Coach\TrainingFeedbackController as FB;
    $params = array_filter(['du' => $from->toDateString(), 'au' => $to->toDateString(), 'groupe' => $groupId, 'nageur' => $swimmerId]);
@endphp
<div class="container-lg">
    <a href="{{ route('coach.training.index') }}" class="btn btn-sm btn-outline-secondary mb-3"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Séances</a>
    <h1 class="h3 fw-bold mb-1">Ressentis des nageurs</h1>
    <p class="text-muted">Ce que les nageurs (ou leurs parents) indiquent en cochant « Séance faite » : ressenti et commentaire.</p>

    <form method="GET" class="card border-0 shadow-sm mb-3">
        <div class="card-body d-flex flex-wrap gap-2 align-items-end">
            <input type="hidden" name="vue" value="{{ $view }}">
            <div><label for="du" class="form-label small mb-1">Du</label><input type="date" id="du" name="du" value="{{ $from->toDateString() }}" class="form-control"></div>
            <div><label for="au" class="form-label small mb-1">Au</label><input type="date" id="au" name="au" value="{{ $to->toDateString() }}" class="form-control"></div>
            <div><label for="groupe" class="form-label small mb-1">Groupe</label>
                <select id="groupe" name="groupe" class="form-select"><option value="">Tous</option>@foreach ($groups as $g)<option value="{{ $g->id }}" @selected($groupId === $g->id)>{{ $g->name }}</option>@endforeach</select></div>
            <div><label for="nageur" class="form-label small mb-1">Nageur</label>
                <select id="nageur" name="nageur" class="form-select"><option value="">Tous</option>@foreach ($swimmers as $sw)<option value="{{ $sw->id }}" @selected($swimmerId === $sw->id)>{{ $sw->last_name }} {{ $sw->first_name }}</option>@endforeach</select></div>
            <button class="btn btn-outline-primary">Afficher</button>
        </div>
    </form>

    <div class="row g-2 mb-3">
        @foreach ([
            ['Séances faites', $stats['done'] . ' / ' . $stats['assigned'], 'fa-circle-check', '#157a5a'],
            ['Ressenti moyen', FB::emoji($stats['average']) . ' ' . ($stats['average'] !== null ? number_format($stats['average'], 1, ',', '') . ' / 4' : ''), 'fa-face-smile', '#2f80b8'],
            ['« Difficile »', $stats['difficult'], 'fa-triangle-exclamation', '#b02a37'],
            ['Commentaires', $stats['comments'], 'fa-comment', '#c9861a'],
        ] as [$label, $value, $icon, $color])
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100"><div class="card-body py-2">
                    <div class="small text-muted"><i class="fas {{ $icon }} me-1" aria-hidden="true" style="color: {{ $color }}"></i>{{ $label }}</div>
                    <div class="h4 fw-bold mb-0">{{ $value }}</div>
                </div></div>
            </div>
        @endforeach
    </div>

    <ul class="nav nav-pills mb-3">
        <li class="nav-item"><a class="nav-link {{ $view === 'seance' ? 'active' : '' }}" href="{{ route('coach.training.feedback', $params + ['vue' => 'seance']) }}">Par séance</a></li>
        <li class="nav-item"><a class="nav-link {{ $view === 'nageur' ? 'active' : '' }}" href="{{ route('coach.training.feedback', $params + ['vue' => 'nageur']) }}">Par nageur</a></li>
    </ul>

    @if ($view === 'seance')
        @forelse ($sessions as $s)
            @php $avg = FB::average($s->completions); @endphp
            <section class="card border-0 shadow-sm mb-3" style="border-left: 5px solid {{ $s->type_color }} !important">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <div>
                            <span class="badge" style="background: {{ $s->type_color }}">{{ $s->type_label }}</span>
                            <h2 class="h6 fw-bold d-inline ms-1"><a href="{{ route('coach.training.show', $s) }}" class="text-reset">{{ $s->title }}</a></h2>
                            <div class="small text-muted">{{ $s->session_date->translatedFormat('l j F Y') }}</div>
                        </div>
                        <div class="text-end small">
                            <strong>{{ $s->completions->count() }} / {{ $s->swimmers->count() }}</strong> faite(s)
                            <div class="fs-5" title="Ressenti moyen">{{ FB::emoji($avg) }} @if ($avg !== null)<span class="small text-muted">{{ number_format($avg, 1, ',', '') }}</span>@endif</div>
                        </div>
                    </div>
                    @if ($s->completions->isNotEmpty())
                        <div class="d-flex flex-wrap gap-2 my-2">
                            @foreach (TC::FEELINGS as $val => [$emoji, $label, $color])
                                @php $n = $s->completions->where('feeling', $val)->count(); @endphp
                                @if ($n)<span class="badge rounded-pill" style="background: {{ $color }}">{{ $emoji }} {{ $label }} : {{ $n }}</span>@endif
                            @endforeach
                        </div>
                        <ul class="list-unstyled mb-0 small">
                            @foreach ($s->completions->sortBy('feeling') as $c)
                                <li class="py-1 border-top {{ $c->feeling === 1 ? 'fb-hard' : '' }}">
                                    <strong>{{ $c->swimmer?->full_name }}</strong> {{ $c->feeling_emoji }}
                                    @if ($c->comment)— « {{ $c->comment }} »@endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @php $pasFaite = $s->swimmers->whereNotIn('id', $s->completions->pluck('planning_swimmer_id')); @endphp
                    @if ($pasFaite->isNotEmpty() && ! $s->session_date->isFuture())
                        <p class="small text-muted mb-0 mt-2">Pas encore cochée : {{ $pasFaite->map->first_name->join(', ') }}</p>
                    @endif
                </div>
            </section>
        @empty
            <div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">Aucune séance publiée sur cette période.</div></div>
        @endforelse
    @else
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th scope="col">Nageur</th><th scope="col">Faites</th><th scope="col">Ressenti moyen</th><th scope="col">« Difficile »</th><th scope="col">Derniers commentaires</th></tr></thead>
                    <tbody>
                        @forelse ($bySwimmer as $row)
                            @php $avg = FB::average($row['done']); $hard = $row['done']->where('feeling', 1)->count(); @endphp
                            <tr>
                                <td class="fw-semibold text-nowrap">{{ $row['swimmer']->last_name }} {{ $row['swimmer']->first_name }}</td>
                                <td class="text-nowrap">{{ $row['done']->count() }} / {{ $row['assigned'] }}</td>
                                <td class="text-nowrap">{{ FB::emoji($avg) }} @if ($avg !== null)<small class="text-muted">{{ number_format($avg, 1, ',', '') }}</small>@endif</td>
                                <td>@if ($hard)<span class="badge bg-danger">{{ $hard }}</span>@else <span class="text-muted">0</span>@endif</td>
                                <td class="small">
                                    @foreach ($row['done']->filter(fn ($c) => filled($c->comment))->sortByDesc(fn ($c) => $c->session->session_date)->take(3) as $c)
                                        <div class="{{ $c->feeling === 1 ? 'fb-hard' : '' }}">{{ $c->feeling_emoji }} <span class="text-muted">{{ $c->session->session_date->format('d/m') }} · {{ \Illuminate\Support\Str::limit($c->session->title, 30) }} :</span> « {{ $c->comment }} »</div>
                                    @endforeach
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Aucun nageur concerné sur cette période.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection

@push('styles')<style>.fb-hard { background: #fdecee; border-radius: 4px; padding-left: .35rem; }</style>@endpush
