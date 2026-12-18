{{-- Déplacement d'un nageur convoqué : une seule réponse, avec ses précisions.
     Variables : $convocation, $id, $estCetteFiche (réaffichage après erreur), $others (autres nageurs attendus à la compétition) --}}
@php
    use App\Models\CompetitionAttendance as A;
    $val = fn ($champ, $defaut = null) => $estCetteFiche ? old($champ, $defaut) : ($convocation->{$champ} ?? $defaut);
    $mode = $val('travel_mode');
    $avec = array_map('intval', (array) ($estCetteFiche ? old('travel_with', []) : ($convocation->travel_with ?? [])));
    $competition = $convocation->competition;
    $rdv = \App\Services\CompetitionTravel::mapLinks($competition->meeting_point);
    $lieu = \App\Services\CompetitionTravel::mapLinks($competition->venue, $competition->city);
@endphp
<fieldset class="mb-3 member-travel" data-transport>
    <legend class="member-travel-legend"><i class="fas fa-car-side me-2" aria-hidden="true"></i>Notre déplacement</legend>

    @if ($competition->meeting_point || $competition->departure_at)
        <p class="small mb-2 member-travel-rdv">
            <i class="fas fa-map-pin me-1 text-danger" aria-hidden="true"></i>
            Rendez-vous du club :
            <strong>{{ $competition->meeting_point ?: 'lieu à préciser' }}</strong>@if ($competition->departure_at), départ le {{ $competition->departure_at->locale('fr')->isoFormat('dddd D MMMM [à] H[h]mm') }}@endif
            @if ($rdv)
                · <a href="{{ $rdv['google'] }}" target="_blank" rel="noopener">Itinéraire Google Maps</a> · <a href="{{ $rdv['waze'] }}" target="_blank" rel="noopener">Waze</a>
            @endif
        </p>
    @endif

    @if (A::isShared($convocation->travel_mode))
        <p class="alert alert-info small py-2 mb-2" role="status">
            <i class="fas fa-bus me-1" aria-hidden="true"></i>
            Déplacement organisé par l'encadrement : <strong>{{ A::SHARED_MODES[$convocation->travel_mode] }}</strong>.
            Vous n'avez rien à choisir ci-dessous, sauf si votre nageur se déplace autrement.
        </p>
    @endif

    <div class="member-travel-options">
        {{-- 1. Cherche une place --}}
        <div class="member-travel-option">
            <div class="form-check">
                <input class="form-check-input" type="radio" name="travel_mode" value="cherche_place" id="tm-place-{{ $id }}" @checked($mode === 'cherche_place') data-mode>
                <label class="form-check-label fw-semibold" for="tm-place-{{ $id }}">{{ A::TRAVEL_MODES['cherche_place'] }}</label>
            </div>
            <div class="member-travel-detail" data-detail="cherche_place">
                <span class="small text-muted me-2">Pour :</span>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="needs_seat" value="1" id="na-{{ $id }}" @checked($mode !== 'cherche_place' || $val('needs_seat'))>
                    <label class="form-check-label small" for="na-{{ $id }}">l'aller</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="needs_seat_return" value="1" id="nr-{{ $id }}" @checked($mode !== 'cherche_place' || $val('needs_seat_return'))>
                    <label class="form-check-label small" for="nr-{{ $id }}">le retour</label>
                </div>
            </div>
        </div>

        {{-- 2. Covoiturage au lieu de rendez-vous --}}
        <div class="member-travel-option">
            <div class="form-check">
                <input class="form-check-input" type="radio" name="travel_mode" value="covoiturage" id="tm-covoit-{{ $id }}" @checked($mode === 'covoiturage') data-mode>
                <label class="form-check-label fw-semibold" for="tm-covoit-{{ $id }}">{{ A::TRAVEL_MODES['covoiturage'] }}</label>
            </div>
            <div class="member-travel-detail" data-detail="covoiturage">
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-sm-auto">
                        <label for="pa-{{ $id }}" class="form-label small mb-1">Places proposées à l'aller</label>
                        <input type="number" class="form-control form-control-sm" style="max-width: 110px;" min="0" max="8" name="seats_offered" id="pa-{{ $id }}" value="{{ $mode === 'covoiturage' ? $val('seats_offered') : '' }}">
                    </div>
                    <div class="col-6 col-sm-auto">
                        <label for="pr-{{ $id }}" class="form-label small mb-1">Places au retour</label>
                        <input type="number" class="form-control form-control-sm" style="max-width: 110px;" min="0" max="8" name="seats_return" id="pr-{{ $id }}" value="{{ $mode === 'covoiturage' ? $val('seats_return') : '' }}">
                    </div>
                    <div class="col-sm">
                        <label for="tel-{{ $id }}" class="form-label small mb-1">Téléphone du conducteur <span class="text-muted">(facultatif)</span></label>
                        <input type="tel" class="form-control form-control-sm" style="max-width: 200px;" maxlength="20" name="driver_phone" id="tel-{{ $id }}" value="{{ $val('driver_phone') }}" autocomplete="tel">
                    </div>
                </div>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="share_phone" value="1" id="share-{{ $id }}" @checked($val('share_phone'))>
                    <label class="form-check-label small" for="share-{{ $id }}">J'accepte que mon numéro soit visible par les familles des nageurs de ma voiture (et par l'encadrement)</label>
                </div>
            </div>
        </div>

        {{-- 3. Part seul ou avec d'autres nageurs --}}
        <div class="member-travel-option">
            <div class="form-check">
                <input class="form-check-input" type="radio" name="travel_mode" value="seul" id="tm-seul-{{ $id }}" @checked($mode === 'seul') data-mode>
                <label class="form-check-label fw-semibold" for="tm-seul-{{ $id }}">Nous partons à la compétition seuls ou avec…</label>
            </div>
            <div class="member-travel-detail" data-detail="seul">
                @if ($others->isEmpty())
                    <p class="small text-muted mb-0">Aucun autre nageur engagé pour le moment.</p>
                @else
                    <p class="small text-muted mb-1">Cochez les nageurs que vous emmenez (facultatif) :</p>
                    <div class="member-travel-with">
                        @foreach ($others as $autre)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="travel_with[]" value="{{ $autre->id }}" id="avec-{{ $id }}-{{ $autre->id }}" @checked(in_array($autre->id, $avec, true))>
                                <label class="form-check-label" for="avec-{{ $id }}-{{ $autre->id }}">{{ $autre->swimmer->short_name }}</label>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- 4. Directement sur place --}}
        <div class="member-travel-option">
            <div class="form-check">
                <input class="form-check-input" type="radio" name="travel_mode" value="direct" id="tm-direct-{{ $id }}" @checked($mode === 'direct') data-mode>
                <label class="form-check-label fw-semibold" for="tm-direct-{{ $id }}">{{ A::TRAVEL_MODES['direct'] }}</label>
            </div>
            @if ($lieu)
                <div class="member-travel-detail" data-detail="direct">
                    <span class="small">{{ $competition->venue }}, {{ $competition->city }} ·
                        <a href="{{ $lieu['google'] }}" target="_blank" rel="noopener">Itinéraire Google Maps</a> · <a href="{{ $lieu['waze'] }}" target="_blank" rel="noopener">Waze</a></span>
                </div>
            @endif
        </div>
    </div>

    <div class="mt-2 d-flex align-items-center gap-2">
        <label for="adultes-{{ $id }}" class="form-label small mb-0">Adultes qui accompagnent {{ $convocation->swimmer->first_name }} :</label>
        <input type="number" class="form-control form-control-sm" style="max-width: 80px;" min="0" max="6" name="adults_count" id="adultes-{{ $id }}" value="{{ $val('adults_count', 0) }}">
    </div>
</fieldset>
