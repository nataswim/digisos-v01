@extends('layouts.member')

@section('title', 'Mes compétitions')

@section('content')

<x-member.header
    title="Mes compétitions"
    icon="fa-trophy"
    lead="Convocations de vos nageurs : confirmez la présence, organisez le déplacement et le covoiturage.">
    <a href="{{ route('competitions.index') }}" class="btn btn-outline-light">
        <i class="fas fa-calendar-alt me-2" aria-hidden="true"></i>Calendrier des compétitions
    </a>
</x-member.header>

<section class="py-5 bg-light">
    <div class="container-lg member-competitions">

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $erreur)
                        <li>{{ $erreur }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (! $hasSwimmers)
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 text-center">
                    <i class="fas fa-user-friends fa-2x text-primary mb-3" aria-hidden="true"></i>
                    <h2 class="h5 fw-bold">Aucun nageur rattaché à votre compte</h2>
                    <p class="text-muted mb-3">
                        Pour recevoir et répondre aux convocations en ligne, demandez à l'entraîneur ou au secrétariat
                        de rattacher votre enfant (ou vous-même) à ce compte.
                    </p>
                    <a href="{{ route('contact') }}" class="btn btn-primary competitions-btn">Nous contacter</a>
                </div>
            </div>
        @elseif ($upcoming->isEmpty())
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 text-center text-muted">
                    <i class="fas fa-calendar-check fa-2x text-primary mb-3" aria-hidden="true"></i>
                    <p class="mb-0">Aucune convocation en cours. Les prochaines compétitions sont dans le <a href="{{ route('competitions.index') }}">calendrier</a>.</p>
                </div>
            </div>
        @endif

        {{-- Convocations à venir, regroupées par compétition --}}
        @foreach ($upcoming as $convocations)
            @php $competition = $convocations->first()->competition; @endphp
            <article class="card border-0 shadow-sm mb-4" aria-labelledby="competition-{{ $competition->id }}">
                <div class="card-header bg-white p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <h2 id="competition-{{ $competition->id }}" class="h5 fw-bold mb-1">
                                <a href="{{ route('competitions.show', $competition) }}" class="text-decoration-none">{{ $competition->title }}</a>
                            </h2>
                            <p class="mb-0 text-muted">
                                <i class="fas fa-calendar-alt me-1" aria-hidden="true"></i>{{ $competition->date_range }}
                                · <i class="fas fa-map-marker-alt me-1" aria-hidden="true"></i>{{ $competition->venue }}, {{ $competition->city }}
                            </p>
                        </div>
                        <span class="badge {{ $competition->state_badge }}">{{ $competition->state_label }}</span>
                    </div>
                    @if ($competition->response_deadline)
                        <p class="small mb-0 mt-2 {{ $competition->isOpenForResponses() ? 'text-body' : 'text-muted' }}">
                            <i class="fas fa-hourglass-half me-1 text-warning" aria-hidden="true"></i>
                            Réponse attendue avant le <strong>{{ $competition->response_deadline->locale('fr')->isoFormat('dddd D MMMM') }}</strong>
                            @if (! $competition->isOpenForResponses())
                                — réponses en ligne closes, contactez l'entraîneur pour tout changement.
                            @endif
                        </p>
                    @endif
                </div>

                <div class="card-body p-4">
                    @foreach ($convocations as $convocation)
                        <div id="convocation-{{ $convocation->id }}" class="member-convocation {{ $loop->last ? '' : 'border-bottom pb-4 mb-4' }}">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <h3 class="h6 fw-bold mb-0">{{ $convocation->swimmer->first_name }}</h3>
                                <span class="badge {{ $convocation->status_badge }}"><i class="fas {{ $convocation->status_icon }} me-1" aria-hidden="true"></i>{{ $convocation->status_label }}</span>
                                @if ($convocation->responded_at)
                                    <small class="text-muted">réponse du {{ $convocation->responded_at->format('d/m/Y') }}@if ($convocation->responder) par {{ $convocation->responder->id === auth()->id() ? 'vous' : $convocation->responder->name }}@endif</small>
                                @endif
                            </div>

                            @if ((int) session('answered') === $convocation->id)
                                <div class="alert alert-success py-2 small" role="status">
                                    <i class="fas fa-check-circle me-1" aria-hidden="true"></i>Réponse enregistrée, merci !
                                </div>
                            @endif

                            @if ($convocation->sorted_entries->isNotEmpty())
                                <p class="small mb-3">
                                    <span class="text-muted">Épreuves :</span>
                                    @foreach ($convocation->sorted_entries as $entry)
                                        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">{{ $entry->event->label }} · {{ $entry->entry_time ?? 'NT' }}</span>
                                    @endforeach
                                </p>
                            @else
                                <p class="small text-muted mb-3">Les épreuves seront précisées par l'entraîneur.</p>
                            @endif

                            @if ($convocation->canBeAnsweredByFamily())
                                @php
                                    $id = $convocation->id;
                                    $estCetteFiche = (int) old('attendance_id') === $id;
                                    $statut = $estCetteFiche ? old('status') : ($convocation->status === 'convoque' ? null : $convocation->status);
                                @endphp
                                <form method="POST" action="{{ route('user.competitions.respond', $convocation) }}" class="member-response" data-reponse>
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="attendance_id" value="{{ $id }}">

                                    <fieldset class="mb-3">
                                        <legend class="fs-6 fw-semibold mb-2">{{ $convocation->swimmer->first_name }} sera :</legend>
                                        <div class="d-flex flex-wrap gap-2">
                                            <input type="radio" class="btn-check" name="status" value="confirme" id="present-{{ $id }}" autocomplete="off" required @checked($statut === 'confirme')>
                                            <label class="btn btn-outline-success member-choice" for="present-{{ $id }}"><i class="fas fa-check me-1" aria-hidden="true"></i>Présent(e)</label>

                                            <input type="radio" class="btn-check" name="status" value="absent" id="absent-{{ $id }}" autocomplete="off" @checked($statut === 'absent')>
                                            <label class="btn btn-outline-secondary member-choice" for="absent-{{ $id }}"><i class="fas fa-times me-1" aria-hidden="true"></i>Absent(e)</label>
                                        </div>
                                    </fieldset>

                                    @include('user.competitions._travel-fields', [
                                        'others' => isset($travel[$competition->id]) ? $travel[$competition->id]['attendances']->where('id', '!=', $id)->values() : collect(),
                                    ])

                                    <div class="mb-3">
                                        <label for="commentaire-{{ $id }}" class="form-label small mb-1">Commentaire pour l'entraîneur <span class="text-muted">(facultatif)</span></label>
                                        <textarea class="form-control" rows="2" maxlength="500" name="family_comment" id="commentaire-{{ $id }}"
                                                  placeholder="ex. arrivée tardive le samedi, allergie…">{{ $estCetteFiche ? old('family_comment') : $convocation->family_comment }}</textarea>
                                    </div>

                                    <button type="submit" class="btn btn-primary competitions-btn">
                                        <i class="fas fa-paper-plane me-1" aria-hidden="true"></i>{{ $convocation->status === 'convoque' ? 'Envoyer ma réponse' : 'Modifier ma réponse' }}
                                    </button>
                                </form>
                            @else
                                <p class="small text-muted mb-0">
                                    <i class="fas fa-lock me-1" aria-hidden="true"></i>
                                    @if ($convocation->status === 'forfait')
                                        Forfait enregistré par l'encadrement.
                                    @else
                                        Les réponses en ligne sont closes : pour tout changement, contactez l'entraîneur.
                                    @endif
                                    @if ($convocation->travel_mode)
                                        <br><i class="fas fa-car me-1" aria-hidden="true"></i>{{ \App\Models\CompetitionAttendance::TRAVEL_SHORT[$convocation->travel_mode] }}
                                        @if ($convocation->travel_mode === 'covoiturage') : {{ $convocation->seats_offered }} place(s) à l'aller, {{ $convocation->seats_return }} au retour @endif
                                    @endif
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if (isset($travel[$competition->id]))
                    <div class="card-footer p-3 p-md-4 border-top member-travel-recap" id="deplacement-{{ $competition->id }}">
                        @include('competitions._travel-recap', [
                            'summary' => $travel[$competition->id],
                            'full' => \App\Services\CompetitionTravel::isStaff(auth()->user()),
                            'mine' => $myAttendanceIds,
                            'actions' => 'family',
                        ])
                    </div>
                @endif
            </article>
        @endforeach

        {{-- Historique --}}
        @if ($past->isNotEmpty())
            <section class="card border-0 shadow-sm" aria-labelledby="titre-historique">
                <div class="card-body p-4">
                    <h2 id="titre-historique" class="h5 fw-bold mb-3"><i class="fas fa-history text-primary me-2" aria-hidden="true"></i>Compétitions passées</h2>
                    <div class="table-responsive position-relative">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Date</th>
                                    <th scope="col">Compétition</th>
                                    <th scope="col">Nageur</th>
                                    <th scope="col">Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($past as $convocation)
                                    <tr>
                                        <td class="text-nowrap">{{ $convocation->competition->starts_on->format('d/m/Y') }}</td>
                                        <td><a href="{{ route('competitions.show', $convocation->competition) }}">{{ $convocation->competition->title }}</a></td>
                                        <td>{{ $convocation->swimmer->first_name }}</td>
                                        <td><span class="badge {{ $convocation->status_badge }}">{{ $convocation->status_label }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @endif
    </div>
</section>
@endsection

@push('styles')
<meta name="robots" content="noindex, nofollow">
<style>
    .competitions-btn,
    .competitions-btn i {
        background-color: #2f80b8;
        border-color: #2f80b8;
        color: #fff !important;
    }
    .competitions-btn i { background-color: transparent; }
    .member-competitions .member-choice { min-width: 140px; }
    .member-competitions [data-transport].is-hidden { display: none; }
    .member-competitions .member-convocation, .member-competitions [id^="deplacement-"] { scroll-margin-top: 110px; }
    /* « Notre déplacement » : carte bleu clair */
    .member-travel { background: #e8f3fc; border: 1px solid #b9d9f2; border-left: 6px solid #2f80b8; border-radius: 14px; padding: 1rem 1rem .75rem; }
    .member-travel-legend { font-size: 1.05rem; font-weight: 800; color: #1d5f8f; margin-bottom: .5rem; padding: 0; }
    .member-travel-with { display: grid; grid-template-columns: repeat(auto-fill, minmax(10rem, 1fr)); gap: .25rem .75rem; }
    .member-travel-with .form-check-input { width: 1.2em; height: 1.2em; cursor: pointer; }
    .member-travel-with .form-check-label { cursor: pointer; }
    /* « Déplacement et covoiturage » : carte vert clair */
    .member-travel-recap .travel-recap { background: #e9f7ef; border: 1px solid #b7e2c8; border-left: 6px solid #157a3c; border-radius: 14px; padding: 1rem; }
    .member-travel-recap .travel-recap > h3 { font-size: 1.05rem !important; font-weight: 800; color: #125f30; }
    .member-travel-recap { background: #fff; }
    .member-travel-option { border: 1px solid #e3e8ec; border-radius: 10px; padding: .55rem .75rem; margin-bottom: .4rem; background: #fff; }
    .member-travel-option:has(input[data-mode]:checked) { border-color: #2f80b8; background: #f2f8fd; }
    .member-travel-detail { margin: .4rem 0 .1rem 1.6rem; }
    .member-travel-detail.is-hidden { display: none; }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Le bloc transport n'a de sens que si le nageur est présent
    document.querySelectorAll('[data-reponse]').forEach(function (form) {
        var bloc = form.querySelector('[data-transport]');
        var maj = function () {
            var absent = form.querySelector('input[name="status"][value="absent"]');
            bloc.classList.toggle('is-hidden', absent && absent.checked);
        };
        form.querySelectorAll('input[name="status"]').forEach(function (r) { r.addEventListener('change', maj); });
        maj();
        // N'afficher que les précisions du déplacement choisi
        var details = function () {
            var choisi = form.querySelector('input[data-mode]:checked');
            form.querySelectorAll('[data-detail]').forEach(function (d) {
                d.classList.toggle('is-hidden', !choisi || d.dataset.detail !== choisi.value);
            });
        };
        form.querySelectorAll('input[data-mode]').forEach(function (r) { r.addEventListener('change', details); });
        details();
    });
});
</script>
@endpush
