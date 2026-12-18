{{-- Récapitulatif du déplacement et du covoiturage d'une compétition.
     Variables : $competition, $summary (CompetitionTravel::summary), $full (noms complets),
     $mine (ids des convocations suivies par le compte), $actions ('family', 'admin' ou null), $area (admin/editor, pour 'admin') --}}
@php
    use App\Models\CompetitionRide as Ride;
    use App\Services\CompetitionTravel as T;
    $mine = $mine ?? [];
    $actions = $actions ?? null;
    $nom = fn ($a) => T::name($a, $full);
    $rdv = T::mapLinks($competition->meeting_point);
    $lieu = T::mapLinks($competition->venue, $competition->city);
    // Mes voitures (familles qui conduisent) avec des places libres
    $mesVoitures = $summary['cars']->filter(fn ($c) => in_array($c['driver']->id, $mine, true));
    $peutRetirer = fn ($ride) => $actions === 'admin' || in_array($ride->driver_attendance_id, $mine, true) || in_array($ride->passenger_attendance_id, $mine, true);
@endphp
<section class="travel-recap" aria-labelledby="titre-deplacement-{{ $competition->id }}">
    <h3 id="titre-deplacement-{{ $competition->id }}" class="h6 fw-bold mb-2"><i class="fas fa-car text-primary me-2" aria-hidden="true"></i>Déplacement et covoiturage</h3>

    <div class="travel-places small mb-3">
        <div>
            <i class="fas fa-map-pin text-danger me-1" aria-hidden="true"></i>Rendez-vous :
            <strong>{{ $competition->meeting_point ?: 'à préciser par l\'encadrement' }}</strong>@if ($competition->departure_at), départ le {{ $competition->departure_at->locale('fr')->isoFormat('dddd D MMMM [à] H[h]mm') }}@endif
            @if ($rdv) · <a href="{{ $rdv['google'] }}" target="_blank" rel="noopener">Google Maps</a> · <a href="{{ $rdv['waze'] }}" target="_blank" rel="noopener">Waze</a>@endif
        </div>
        <div>
            <i class="fas fa-swimming-pool text-primary me-1" aria-hidden="true"></i>Compétition : <strong>{{ collect([$competition->venue, $competition->city])->filter()->implode(', ') }}</strong>
            @if ($lieu) · <a href="{{ $lieu['google'] }}" target="_blank" rel="noopener">Google Maps</a> · <a href="{{ $lieu['waze'] }}" target="_blank" rel="noopener">Waze</a>@endif
        </div>
    </div>

    {{-- Bilan par trajet --}}
    <div class="row g-2 mb-3">
        @foreach (Ride::LEGS as $leg => $label)
            @php $l = $summary['legs'][$leg]; $manque = $l['waiting']->count(); @endphp
            <div class="col-sm-6">
                <div class="travel-leg {{ $l['missing'] ? 'is-short' : ($manque ? 'is-pending' : 'is-ok') }}">
                    <div class="fw-bold">{{ $label }}</div>
                    <div class="small">{{ $l['offered'] }} place(s) proposée(s) · {{ $l['needed'] }} demandée(s) · {{ $l['placed'] }} placé(s)</div>
                    <div class="small fw-semibold">
                        @if ($l['missing'])
                            Il manque {{ $l['missing'] }} place(s)
                        @elseif ($manque)
                            {{ $manque }} nageur(s) à placer dans une voiture ({{ $l['free'] }} place(s) libre(s))
                        @elseif ($l['needed'])
                            Tout le monde a une place
                        @else
                            Aucune demande de place
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Voitures --}}
    @if ($summary['cars']->isNotEmpty())
        <h4 class="travel-title">Voitures ({{ $summary['cars']->count() }})</h4>
        <div class="row g-2 mb-3">
            @foreach ($summary['cars'] as $car)
                @php
                    $voitureDe = $car['passengers']->flatten(1)->pluck('attendance.id')->push($car['driver']->id)->all();
                    $voitPhone = $car['phone'] && ($actions === 'admin' || $full || array_intersect($voitureDe, $mine));
                @endphp
                <div class="col-md-6">
                    <div class="travel-car {{ in_array($car['driver']->id, $mine, true) ? 'is-mine' : '' }}">
                        <div class="fw-bold">Voiture de la famille de {{ $nom($car['driver']) }}</div>
                        @if ($voitPhone)<div class="small"><i class="fas fa-phone me-1" aria-hidden="true"></i><a href="tel:{{ preg_replace('/[^0-9+]/', '', $car['phone']) }}">{{ $car['phone'] }}</a></div>@endif
                        @foreach (Ride::LEGS as $leg => $label)
                            @if ($car['seats'][$leg])
                                <div class="small mt-1">
                                    <span class="text-muted">{{ $label }} ({{ $car['passengers'][$leg]->count() }}/{{ $car['seats'][$leg] }}) :</span>
                                    @forelse ($car['passengers'][$leg] as $p)
                                        <span class="travel-chip">
                                            {{ $nom($p['attendance']) }}
                                            @if ($actions && $peutRetirer($p['ride']))
                                                <form method="POST" action="{{ $actions === 'admin' ? route($area . '.competitions.travel.rides.destroy', [$competition, $p['ride']]) : route('user.competitions.rides.destroy', $p['ride']) }}" class="d-inline">
                                                    @csrf @method('DELETE')
                                                    <button class="travel-chip-x" title="Retirer de la voiture" aria-label="Retirer {{ $nom($p['attendance']) }} de la voiture ({{ mb_strtolower($label) }})">×</button>
                                                </form>
                                            @endif
                                        </span>
                                    @empty
                                        <span class="text-muted">places libres</span>
                                    @endforelse
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Cherchent encore une place --}}
    @foreach (Ride::LEGS as $leg => $label)
        @if ($summary['legs'][$leg]['waiting']->isNotEmpty())
            <h4 class="travel-title">Cherchent encore une place · {{ mb_strtolower($label) }}</h4>
            <ul class="travel-list mb-3">
                @foreach ($summary['legs'][$leg]['waiting'] as $a)
                    <li>
                        <strong>{{ $nom($a) }}</strong>
                        @if ($actions === 'family')
                            @foreach ($mesVoitures as $car)
                                @if ($car['free'][$leg] > 0 && $car['driver']->id !== $a->id)
                                    <form method="POST" action="{{ route('user.competitions.rides.store', $car['driver']) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="passenger" value="{{ $a->id }}">
                                        <input type="hidden" name="leg" value="{{ $leg }}">
                                        <button class="btn btn-sm btn-success py-0">Je l'emmène{{ $mesVoitures->count() > 1 ? ' (voiture de ' . $car['driver']->swimmer->first_name . ')' : '' }}</button>
                                    </form>
                                @endif
                            @endforeach
                        @elseif ($actions === 'admin')
                            @php $libres = $summary['cars']->filter(fn ($c) => $c['free'][$leg] > 0 && $c['driver']->id !== $a->id); @endphp
                            @if ($libres->isNotEmpty())
                                <form method="POST" action="{{ route($area . '.competitions.travel.rides.store', $competition) }}" class="d-inline-flex gap-1 align-items-center">
                                    @csrf
                                    <input type="hidden" name="passenger" value="{{ $a->id }}">
                                    <input type="hidden" name="leg" value="{{ $leg }}">
                                    <label class="visually-hidden" for="car-{{ $leg }}-{{ $a->id }}">Voiture pour {{ $nom($a) }}</label>
                                    <select name="driver" id="car-{{ $leg }}-{{ $a->id }}" class="form-select form-select-sm py-0" style="width: auto; min-width: 17rem;">
                                        @foreach ($libres as $c)<option value="{{ $c['driver']->id }}">Voiture de {{ $nom($c['driver']) }} ({{ $c['free'][$leg] }} libre(s))</option>@endforeach
                                    </select>
                                    <button class="btn btn-sm btn-success py-0">Placer</button>
                                </form>
                            @endif
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    @endforeach

    <div class="row g-3 small">
        @if ($summary['alone']->isNotEmpty())
            <div class="col-md-4">
                <h4 class="travel-title">Partent par leurs moyens</h4>
                <ul class="travel-list mb-0">
                    @foreach ($summary['alone'] as $row)
                        <li>{{ $nom($row['attendance']) }}@if ($row['with']->isNotEmpty()) <span class="text-muted">avec {{ T::names($row['with'], $full) }}</span>@endif</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if ($summary['direct']->isNotEmpty())
            <div class="col-md-4">
                <h4 class="travel-title">Directement sur place</h4>
                <p class="mb-0">{{ T::names($summary['direct'], $full) }}</p>
            </div>
        @endif
        @foreach ($summary['shared'] ?? [] as $sharedMode => $sharedList)
            <div class="col-md-4">
                <h4 class="travel-title">{{ \App\Models\CompetitionAttendance::SHARED_MODES[$sharedMode] }}</h4>
                <p class="mb-0">{{ T::names($sharedList, $full) }}</p>
            </div>
        @endforeach
        @if ($summary['unknown']->isNotEmpty())
            <div class="col-md-4">
                <h4 class="travel-title">Déplacement non précisé</h4>
                <p class="mb-0 text-muted">{{ T::names($summary['unknown'], $full) }}</p>
            </div>
        @endif
    </div>
    <p class="small text-muted mt-3 mb-0">
        Adultes accompagnateurs annoncés : <strong>{{ $summary['adults'] }}</strong>.
        @if ($actions === 'family')
            Si vous conduisez, cliquez « Je l'emmène » à côté d'un nageur : sa famille est prévenue sur l'application.
        @endif
    </p>
</section>

@once
    @push('styles')
    <style>
        .travel-recap .travel-title { font-size: .8rem; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; color: #5a6270; margin: .25rem 0 .4rem; }
        .travel-leg { border-radius: 10px; padding: .6rem .8rem; border-left: 5px solid; background: #fff; box-shadow: 0 1px 3px rgb(0 0 0 / 7%); }
        .travel-leg.is-ok { border-color: #157a3c; }
        .travel-leg.is-short { border-color: #c0392b; background: #fdf3f2; }
        .travel-leg.is-pending { border-color: #e08a00; background: #fff8ec; }
        .travel-car { border: 1px solid #dfe6ec; border-radius: 10px; padding: .6rem .8rem; background: #fff; height: 100%; }
        .travel-car.is-mine { border-color: #2f80b8; box-shadow: 0 0 0 2px rgb(47 128 184 / 20%); }
        .travel-chip { display: inline-flex; align-items: center; gap: .2rem; background: #e6f1fb; color: #1d5f8f; border-radius: 999px; padding: .05rem .55rem; margin: .1rem .1rem 0 0; font-weight: 600; }
        .travel-chip-x { border: 0; background: transparent; color: #c0392b; font-weight: 800; padding: 0 .1rem; line-height: 1; }
        .travel-list { list-style: none; padding: 0; }
        .travel-list li { padding: .2rem 0; display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; border-bottom: 1px dashed #e5e7eb; }
        .travel-places div + div { margin-top: .15rem; }
    </style>
    @endpush
@endonce
