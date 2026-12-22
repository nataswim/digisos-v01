@extends('layouts.member')

@section('title', 'Mes séances')

@section('content')
@php use App\Http\Controllers\User\MemberSessionController as MS; use App\Models\TrainingCompletion as TC; @endphp
<x-member.header
    title="Mes séances"
    icon="fa-list-check"
    lead="La liste des séances préparées par les coachs, dont les séances à faire seul (à la maison, préparation physique). Cochez-les une fois faites.">
    <a href="{{ route('user.training.index') }}" class="btn btn-outline-light">
        <i class="fas fa-calendar-days me-2" aria-hidden="true"></i>Calendrier
    </a>
</x-member.header>

<section class="py-5 bg-light">
    <div class="container-lg">
        @if ($swimmers->isEmpty())
            <div class="alert alert-warning">Aucun nageur n'est rattaché à votre compte : demandez au club de rattacher votre enfant (ou vous-même).</div>
        @else
            @if ($toDo)
                <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center" role="status">
                    <i class="fas fa-person-running" aria-hidden="true"></i>
                    <span><strong>{{ $toDo }} séance(s) individuelle(s) à faire</strong> : une fois faite, ouvrez la séance et cliquez sur « Séance faite ».</span>
                </div>
            @endif

            <form method="GET" class="card border-0 shadow-sm mb-4">
                <div class="card-body d-flex flex-wrap gap-2 align-items-end">
                    <div><label for="tri" class="form-label small fw-semibold mb-1">Trier par</label>
                        <select id="tri" name="tri" class="form-select form-select-sm" style="min-width: 14rem;">@foreach (MS::SORTS as $k => $l)<option value="{{ $k }}" @selected($filters['tri'] === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div><label for="periode" class="form-label small fw-semibold mb-1">Séances</label>
                        <select id="periode" name="periode" class="form-select form-select-sm" style="min-width: 11rem;">@foreach (MS::PERIODS as $k => $l)<option value="{{ $k }}" @selected($filters['periode'] === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div><label for="type" class="form-label small fw-semibold mb-1">Type</label>
                        <select id="type" name="type" class="form-select form-select-sm"><option value="">Tous</option>@foreach ($types as $k => [$l])<option value="{{ $k }}" @selected($filters['type'] === $k)>{{ $l }}</option>@endforeach</select></div>
                    @if ($swimmers->count() > 1)
                        <div><label for="nageur" class="form-label small fw-semibold mb-1">Nageur</label>
                            <select id="nageur" name="nageur" class="form-select form-select-sm"><option value="">Tous</option>@foreach ($swimmers as $sw)<option value="{{ $sw->id }}" @selected($filters['nageur'] === $sw->id)>{{ $sw->first_name }}</option>@endforeach</select></div>
                    @endif
                    <div class="form-check mb-1 ms-1">
                        <input class="form-check-input" type="checkbox" name="individuelles" value="1" id="individuelles" @checked($filters['individuelles'])>
                        <label class="form-check-label small" for="individuelles">Séances individuelles seulement</label>
                    </div>
                    <button class="btn btn-sm btn-primary">Afficher</button>
                </div>
            </form>

            <h2 class="h5 fw-bold mb-3">{{ $list->count() }} séance(s)</h2>
            @forelse ($groups as $type => $items)
                @if ($type !== '')
                    <h3 class="h6 fw-bold mt-4 mb-2" style="color: {{ \App\Models\TrainingSession::TYPES[$type][2] ?? '#0090D4' }}"><i class="fas {{ \App\Models\TrainingSession::TYPES[$type][1] ?? 'fa-dumbbell' }} me-1" aria-hidden="true"></i>{{ \App\Models\TrainingSession::TYPES[$type][0] ?? $type }} ({{ $items->count() }})</h3>
                @endif
                <ul class="list-unstyled mb-0">
                    @foreach ($items as $s)
                        @php $faits = $s->completions->keyBy('planning_swimmer_id'); $passee = $s->session_date->lt(today()); @endphp
                        <li class="mb-2">
                            <a href="{{ route('user.training.show', $s) }}" class="ms-item card border-0 shadow-sm text-decoration-none" style="--type-color: {{ $s->type_color }}">
                                <span class="card-body d-flex flex-wrap gap-3 align-items-center">
                                    <span class="ms-date text-center" aria-hidden="true"><strong>{{ $s->session_date->format('d') }}</strong>{{ $s->session_date->locale('fr')->isoFormat('MMM') }}</span>
                                    <span class="flex-grow-1 min-w-0">
                                        <span class="ms-type"><i class="fas {{ $s->type_icon }}" aria-hidden="true"></i> {{ $s->type_label }}</span>
                                        @if ($s->isIndividual())<span class="badge text-bg-warning ms-1">Individuelle</span>@endif
                                        <span class="d-block fw-bold text-dark">{{ $s->title }}</span>
                                        <span class="small text-muted">
                                            {{ ucfirst($s->session_date->translatedFormat('l j F')) }}@if ($s->time_range) · {{ $s->time_range }}@endif
                                            @if ($s->volume_label) · {{ $s->volume_label }}@endif
                                            @if ($s->objective) · {{ \Illuminate\Support\Str::limit($s->objective, 60) }}@endif
                                        </span>
                                    </span>
                                    <span class="d-flex flex-wrap gap-1 justify-content-end">
                                        @foreach ($s->swimmers as $sw)
                                            @php $c = $faits->get($sw->id); @endphp
                                            @if ($c)
                                                <span class="badge text-bg-success">✓ {{ $swimmers->count() > 1 ? $sw->first_name : 'Faite' }}@if ($c->feeling) {{ $c->feeling_emoji }}@endif</span>
                                            @elseif ($passee || $s->session_date->isToday())
                                                <span class="badge text-bg-warning">À faire{{ $swimmers->count() > 1 ? ' · ' . $sw->first_name : '' }}</span>
                                            @else
                                                <span class="badge text-bg-light border">{{ $swimmers->count() > 1 ? $sw->first_name : 'Prévue' }}</span>
                                            @endif
                                        @endforeach
                                    </span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @empty
            @endforelse
            @if ($list->isEmpty())
                <div class="card border-0 shadow-sm"><div class="card-body text-muted">Aucune séance pour ces critères.</div></div>
            @endif
        @endif
    </div>
</section>
@endsection

@push('styles')
<style>
    .ms-item { border-left: 6px solid var(--type-color) !important; border-radius: 12px; transition: transform .15s; }
    .ms-item:hover, .ms-item:focus { transform: translateY(-2px); }
    .ms-date { width: 3.2rem; line-height: 1.1; font-size: .8rem; text-transform: uppercase; color: #5b6b7c; }
    .ms-date strong { display: block; font-size: 1.4rem; color: #1d293d; }
    .ms-type { font-size: .75rem; font-weight: 700; text-transform: uppercase; color: var(--type-color); }
</style>
@endpush
