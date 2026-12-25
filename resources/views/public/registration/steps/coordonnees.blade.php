@php $h = fn ($k) => old($k, $r->h($k)); $minor = $r->swimmers->contains(fn ($s) => $s->isMinor()); @endphp
<form method="POST" action="{{ route('registration.save', [$r->token, 'coordonnees']) }}">
    @csrf
    <div class="rg-card">
        <h3>Adresse</h3>
        <div class="row g-2">
            <div class="col-12"><label class="form-label" for="address">Adresse</label><input id="address" name="address" class="form-control" value="{{ $h('address') }}" autocomplete="street-address" required></div>
            <div class="col-md-3"><label class="form-label" for="postal_code">Code postal</label><input id="postal_code" name="postal_code" class="form-control" value="{{ $h('postal_code') }}" inputmode="numeric" pattern="\d{5}" autocomplete="postal-code" required></div>
            <div class="col-md-9"><label class="form-label" for="city">Ville</label><input id="city" name="city" class="form-control" value="{{ $h('city') }}" autocomplete="address-level2" required></div>
        </div>
    </div>
    <div class="rg-card">
        <h3>E-mails et téléphones</h3>
        <p class="rg-help">L'e-mail est notre moyen de communication privilégié : vérifiez-le bien.</p>
        <div class="row g-2">
            <div class="col-md-6"><label class="form-label" for="email1">E-mail 1</label><input type="email" id="email1" name="email1" class="form-control" value="{{ old('email1', $r->contact_email) }}" autocomplete="email" required></div>
            <div class="col-md-6"><label class="form-label" for="email2">E-mail 2 <span class="rg-help">(facultatif)</span></label><input type="email" id="email2" name="email2" class="form-control" value="{{ $h('email2') }}"></div>
            <div class="col-md-3"><label class="form-label" for="mobile1">Portable 1</label><input type="tel" id="mobile1" name="mobile1" class="form-control" value="{{ $h('mobile1') }}" autocomplete="tel" required></div>
            <div class="col-md-3"><label class="form-label" for="mobile2">Portable 2</label><input type="tel" id="mobile2" name="mobile2" class="form-control" value="{{ $h('mobile2') }}"></div>
            <div class="col-md-3"><label class="form-label" for="phone_fixe1">Téléphone fixe 1</label><input type="tel" id="phone_fixe1" name="phone_fixe1" class="form-control" value="{{ $h('phone_fixe1') }}"></div>
            <div class="col-md-3"><label class="form-label" for="phone_fixe2">Téléphone fixe 2</label><input type="tel" id="phone_fixe2" name="phone_fixe2" class="form-control" value="{{ $h('phone_fixe2') }}"></div>
        </div>
    </div>
    <div class="rg-card">
        <h3>Responsable légal {{ $minor ? '' : '(pour un mineur)' }}</h3>
        <div class="row g-2">
            <div class="col-md-8"><label class="form-label" for="guardian_name">NOM et prénom du représentant légal</label><input id="guardian_name" name="guardian_name" class="form-control" value="{{ $h('guardian_name') }}" @if ($minor) required @endif></div>
            <div class="col-md-4"><label class="form-label" for="guardian_relation">Lien</label><input id="guardian_relation" name="guardian_relation" class="form-control" value="{{ $h('guardian_relation') }}" list="relations" placeholder="Mère, Père…">
                <datalist id="relations"><option value="Mère"><option value="Père"><option value="Responsable légal"><option value="Tuteur"></datalist></div>
        </div>
    </div>
    <div class="rg-card">
        <h3>Professions des parents <span class="rg-help">(facultatif)</span></h3>
        <div class="row g-2">
            <div class="col-md-6"><label class="form-label" for="father_job">Profession du père</label><input id="father_job" name="father_job" class="form-control" value="{{ $h('father_job') }}"></div>
            <div class="col-md-6"><label class="form-label" for="father_company">Société</label><input id="father_company" name="father_company" class="form-control" value="{{ $h('father_company') }}"></div>
            <div class="col-md-6"><label class="form-label" for="mother_job">Profession de la mère</label><input id="mother_job" name="mother_job" class="form-control" value="{{ $h('mother_job') }}"></div>
            <div class="col-md-6"><label class="form-label" for="mother_company">Société</label><input id="mother_company" name="mother_company" class="form-control" value="{{ $h('mother_company') }}"></div>
        </div>
    </div>
    <div class="rg-card">
        <h3>Attestation de paiement</h3>
        <div class="rg-choice">
            @foreach (['1' => 'Oui, je souhaite une attestation de paiement', '0' => 'Non'] as $k => $l)
                <label><input type="radio" name="payment_certificate" value="{{ $k }}" @checked((string) $h('payment_certificate') === (string) $k)>{{ $l }}</label>
            @endforeach
        </div>
    </div>
    <div class="rg-actions">
        <a href="{{ route('registration.step', [$r->token, 'adherents']) }}" class="btn btn-outline-secondary">← Retour</a>
        <button class="btn btn-rg">Enregistrer et continuer</button>
    </div>
</form>
