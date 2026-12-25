@php use App\Models\Membership as M; @endphp
<form method="POST" action="{{ route('registration.save', [$r->token, 'pratique']) }}">
    @csrf
    @foreach ($r->swimmers as $s)
        <div class="rg-card">
            <h3>{{ $s->first_name }} {{ $s->last_name }} <span class="rg-help">· {{ $s->birth_date?->format('d/m/Y') }}</span></h3>
            <div class="row g-3">
                <div class="col-md-4">
                    <span class="form-label d-block">Pratique</span>
                    <div class="rg-choice">
                        @foreach (\App\Models\RegistrationSwimmer::PRACTICES as $k => $l)
                            <label><input type="radio" name="p[{{ $s->id }}][practice]" value="{{ $k }}" @checked(old("p.{$s->id}.practice", $s->practice) === $k)>{{ $l }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="cat-{{ $s->id }}">Formule (tarif licence FFN comprise)</label>
                    <select id="cat-{{ $s->id }}" name="p[{{ $s->id }}][member_category_id]" class="form-select">
                        <option value="">Choisir…</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}" @selected((int) old("p.{$s->id}.member_category_id", $s->member_category_id) === $c->id)>{{ $c->label }} — {{ M::money($c->price_cents) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="grp-{{ $s->id }}">Groupe souhaité <span class="rg-help">(facultatif)</span></label>
                    <input id="grp-{{ $s->id }}" name="p[{{ $s->id }}][group_wish]" class="form-control" list="groupes" value="{{ old("p.{$s->id}.group_wish", $s->group_wish) }}">
                </div>
            </div>
            @if ($s->price_cents)
                <p class="small mb-0 mt-2">Tarif : {{ M::money($s->price_cents) }}@if ($s->discount_cents) · remise famille −{{ M::money($s->discount_cents) }}@endif · <strong>{{ M::money($s->amount_cents) }}</strong></p>
            @endif
        </div>
    @endforeach
    <datalist id="groupes">@foreach ($groups as $g)<option value="{{ $g }}">@endforeach</datalist>
    <p class="rg-help">Le groupe définitif est fixé par les entraîneurs, en accord avec la famille. Aide : <a href="{{ route('parcours') }}#trouver" target="_blank" rel="noopener">Trouver mon groupe</a>. Remise famille : −10 € pour 2 adhésions, −10 % chacune à partir de 3 (confirmée par le club).</p>
    @if ($total)<div class="rg-total mb-2">Total de la cotisation : <strong>{{ M::money($total) }}</strong> <span class="small">(+ caution de 5,00 € pour la carte d'entrée, à part)</span></div>@endif
    <div class="rg-actions">
        <a href="{{ route('registration.step', [$r->token, 'coordonnees']) }}" class="btn btn-outline-secondary">← Retour</a>
        <button class="btn btn-rg">Enregistrer et continuer</button>
    </div>
</form>
