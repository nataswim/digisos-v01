@php $a = $r->authorizations ?? []; $competitor = $r->swimmers->contains('practice', 'competition'); @endphp
<form method="POST" action="{{ route('registration.save', [$r->token, 'autorisations']) }}">
    @csrf
    <div class="rg-card">
        <h3>Je soussigné(e)</h3>
        <label class="form-label" for="signer">NOM et prénom (responsable légal pour un mineur)</label>
        <input id="signer" name="signer" class="form-control mb-3" value="{{ old('signer', $a['signer'] ?? $r->h('guardian_name')) }}" required>
        @foreach (\App\Support\Registration::AUTHORIZATIONS as $k => $text)
            @continue($k === 'antidopage' && ! $competitor)
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="auth[{{ $k }}]" value="1" id="auth-{{ $k }}" @checked(old("auth.$k", $a[$k] ?? false))>
                <label class="form-check-label" for="auth-{{ $k }}">{{ $text }}@if ($k === 'reglement') — <a href="{{ url('/fiches/inscription-adhesion') }}" target="_blank" rel="noopener">lire le règlement</a>@endif</label>
            </div>
        @endforeach
    </div>
    <div class="rg-card">
        <h3>Droit à l'image</h3>
        <p class="rg-help">Photos de l'adhérent prises par le club et diffusées (calendrier, site, journaux…). Votre choix n'a aucune conséquence sur l'inscription.</p>
        @foreach ($r->swimmers as $s)
            <div class="mb-2"><strong>{{ $s->first_name }}</strong>
                <div class="rg-choice mt-1">
                    @foreach (['1' => "J'autorise", '0' => "Je n'autorise pas"] as $k => $l)
                        <label><input type="radio" name="img[{{ $s->id }}]" value="{{ $k }}" @checked((string) old("img.{$s->id}", $s->image_rights === null ? '' : (int) $s->image_rights) === (string) $k)>{{ $l }}</label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    <div class="rg-actions">
        <a href="{{ route('registration.step', [$r->token, 'pratique']) }}" class="btn btn-outline-secondary">← Retour</a>
        <button class="btn btn-rg">Enregistrer et continuer</button>
    </div>
</form>
