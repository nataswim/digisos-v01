@extends('layouts.coach')

@section('title', 'Aperçu — ' . $session->title)

@section('content')
<div class="container-lg" style="max-width: 980px">
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3 d-print-none">
        <a href="{{ route('coach.training.index', ['semaine' => $session->session_date->copy()->startOfWeek()->toDateString()]) }}" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Séances
        </a>
        <a href="{{ route('coach.training.edit', $session) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit me-1" aria-hidden="true"></i>Modifier</a>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fas fa-print me-1" aria-hidden="true"></i>Imprimer</button>
        <span class="badge fs-6 ms-auto {{ $session->isInternal() ? 'bg-dark' : ($session->isPublished() ? 'bg-success' : 'bg-secondary') }}">{{ $session->isInternal() ? 'Fiche coachs' : \App\Models\TrainingSession::STATUSES[$session->status] }}</span>
    </div>

    @if ($session->isInternal())
    <div class="alert alert-light border d-print-none">
        <i class="fas fa-lock me-1" aria-hidden="true"></i>Fiche réservée aux coachs @if ($session->groups->isNotEmpty()) · {{ $session->groups->pluck('name')->join(', ') }}@endif.
    </div>
    @else
    <div class="alert alert-light border d-print-none">
        <i class="fas fa-users me-1" aria-hidden="true"></i>
        <strong>{{ $session->swimmers->count() }} nageur{{ $session->swimmers->count() > 1 ? 's' : '' }}</strong>
        @if ($session->groups->isNotEmpty())({{ $session->groups->pluck('name')->join(', ') }})@endif :
        {{ $session->swimmers->sortBy('last_name')->map->full_name->join(', ') ?: 'aucun nageur choisi' }}.
        @unless ($session->isPublished())<br><em>Brouillon : les nageurs ne voient pas encore la séance.</em>@endunless
    </div>
    @endif

    @include('training._detail', ['session' => $session, 'exercises' => $exercises])

    {{-- Suivi : séance faite par chaque nageur (indiqué par la famille ou le nageur), ressenti, commentaire --}}
    @if (! $session->isInternal() && $session->swimmers->isNotEmpty())
        @php $faits = $session->completions->keyBy('planning_swimmer_id'); @endphp
        <section class="card border-0 shadow-sm mt-4" aria-labelledby="suivi-seance">
            <div class="card-body p-4">
                <h2 id="suivi-seance" class="h5 fw-bold mb-1"><i class="fas fa-clipboard-check text-success me-2" aria-hidden="true"></i>Suivi : {{ $faits->count() }} / {{ $session->swimmers->count() }} séance(s) faite(s)</h2>
                <p class="small text-muted mb-3">Indiqué par le nageur ou sa famille depuis l'espace adhérent.</p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th scope="col">Nageur</th><th scope="col">Faite</th><th scope="col">Ressenti</th><th scope="col">Commentaire</th></tr></thead>
                        <tbody>
                            @foreach ($session->swimmers->sortBy('last_name') as $sw)
                                @php $c = $faits->get($sw->id); @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $sw->full_name }}</td>
                                    <td>@if ($c)<span class="badge text-bg-success">✓ {{ $c->done_at->timezone('Europe/Paris')->format('d/m') }}</span>@else<span class="badge text-bg-light border">pas encore</span>@endif</td>
                                    <td>@if ($c?->feeling)<span title="{{ $c->feeling_label }}">{{ $c->feeling_emoji }} {{ $c->feeling_label }}</span>@else<span class="text-muted">—</span>@endif</td>
                                    <td class="small">{{ $c?->comment ?: '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
</div>
@endsection
