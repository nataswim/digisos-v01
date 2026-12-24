{{-- Jours d'entraînement d'un nageur (famille : Mes présences ; coach : fiche d'assiduité). Variables : $swimmer, $periods (TrainingDays::periodsFor), $todo, $action, $family --}}
@if ($periods->isNotEmpty())
                            <div id="jours-{{ $swimmer->id }}" class="pi-days {{ $todo ? 'pi-days--todo' : '' }} mb-3">
                                <div class="pi-days-inner">
                                    <h3 class="h6 fw-bold mb-2"><i class="fas fa-calendar-week me-1" aria-hidden="true"></i>Jours d'entraînement de {{ $swimmer->first_name }}</h3>
                                    @if ($todo)
                                        <p class="small mb-2">@if ($family ?? false)Indiquez les créneaux où {{ $swimmer->first_name }} vient <strong>habituellement</strong> : seules ces séances vous seront demandées, et ses statistiques seront calculées sur ses jours.@else Jours pas encore indiqués par la famille.@endif Pour l'instant, tous les créneaux du groupe sont comptés.</p>
                                    @endif
                                    <dl class="mb-2">
                                        @foreach ($periods as $period => $p)
                                            <dt>{{ $p['label'] }}</dt><dd>{{ $p['summary'] }}</dd>
                                        @endforeach
                                    </dl>
                                    <details @if ($todo && ($family ?? false)) open @endif>
                                        <summary>{{ $todo ? 'Choisir ses jours' : 'Modifier ses jours' }}</summary>
                                        @foreach ($periods as $period => $p)
                                            <form method="POST" action="{{ $action }}" class="mt-3">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="period" value="{{ $period }}">
                                                <fieldset>
                                                    <legend class="small fw-bold mb-2">{{ $p['label'] }} : cochez ses créneaux</legend>
                                                    <div class="pi-slot-choices">
                                                        @foreach ($p['slots'] as $slot)
                                                            <label class="pi-slot-choice">
                                                                <input type="checkbox" name="slots[]" value="{{ $slot->id }}" @checked(in_array($slot->id, $p['chosen']))>
                                                                <span>{{ $slot->day_name }} {{ $slot->time_range }}<small>{{ $slot->group?->name }}@if ($slot->location) · {{ $slot->location }}@endif</small></span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </fieldset>
                                                <button type="submit" class="btn btn-dark btn-sm mt-2"><i class="fas fa-check me-1" aria-hidden="true"></i>Enregistrer ({{ mb_strtolower($p['label']) }})</button>
                                                <span class="small d-block mt-1">Aucune case cochée = ne vient pas sur cette période.</span>
                                            </form>
                                        @endforeach
                                    </details>
                                </div>
                            </div>
                        @endif
@once
@push('styles')
<style>
    .pi-days { border: 1px solid #d7e8f4; background: #f4f9fd; border-radius: 12px; padding: .8rem 1rem; }
    .pi-days--todo { background-image: linear-gradient(129deg, #f9be38 85%, #2f80b8 0); border: 0; color: #1c2111; border-radius: 15px 0 15px 0; }
    .pi-days--todo .pi-days-inner { padding-right: 12%; }
    .pi-days dl { display: grid; grid-template-columns: max-content 1fr; gap: .2rem .8rem; margin: 0; }
    .pi-days dt { font-weight: 600; font-size: .9rem; }
    .pi-days dd { margin: 0; font-size: .9rem; }
    .pi-days summary { cursor: pointer; font-weight: 700; }
    .pi-slot-choices { display: grid; gap: .4rem; grid-template-columns: repeat(auto-fill, minmax(12.5rem, 1fr)); }
    .pi-slot-choice { position: relative; margin: 0; cursor: pointer; }
    .pi-slot-choice input { position: absolute; opacity: 0; }
    .pi-slot-choice span { display: block; padding: .5rem .7rem; border-radius: 10px; border: 1px solid #c9dceb; background: #fff; color: #0f2f47; font-weight: 600; }
    .pi-slot-choice span small { display: block; font-weight: 500; color: #555; }
    .pi-slot-choice input:checked + span { background: #2e80b8; border-color: #2e80b8; color: #fff; }
    .pi-slot-choice input:checked + span small { color: #e6f1f9; }
    .pi-slot-choice input:focus-visible + span { outline: 3px solid #f9be38; outline-offset: 2px; }
</style>
@endpush
@endonce
