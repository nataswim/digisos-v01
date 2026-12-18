@extends('layouts.admin')

@section('title', $spot->exists ? 'Modifier — ' . $spot->name : 'Ajouter un lieu')

@section('content')
@php
    use App\Models\SwimSpot as S;
    use App\Models\SwimSpotPool as P;
    $photos = old('photos', $spot->photos ?? []);
    $equip = old('equipment', $spot->equipment ?? []);
    $coords = old('coordinates', $spot->hasCoordinates() ? $spot->latitude . ', ' . $spot->longitude : '');
    $pools = old('pools', $spot->exists ? $spot->pools->map(fn ($p) => $p->only(['id', 'name', 'kind', 'setting', 'length', 'width', 'lanes', 'depth_min', 'depth_max', 'temperature', 'notes']))->all() : []);
    $pools = array_values($pools);
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="h3 mb-1">{{ $spot->exists ? $spot->name : 'Ajouter un lieu' }}</h1>
        @if ($spot->data_es_id)<p class="small text-muted mb-0"><i class="fas fa-database me-1" aria-hidden="true"></i>Importé du recensement (n° {{ $spot->data_es_id }}). Vos modifications ne seront jamais remplacées par un nouvel import.</p>@endif
    </div>
    <div class="d-flex gap-2">
        @if ($spot->exists && $spot->is_published)<a href="{{ route('swimspot.show', $spot) }}" class="btn btn-outline-secondary" target="_blank" rel="noopener"><i class="fas fa-eye me-1" aria-hidden="true"></i>Voir la fiche</a>@endif
        <a href="{{ route('admin.swimspots.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Où nager</a>
    </div>
</div>

@if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if ($errors->any())<div class="alert alert-danger" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

<form method="POST" action="{{ $spot->exists ? route('admin.swimspots.update', $spot) : route('admin.swimspots.store') }}">
    @csrf
    @if ($spot->exists) @method('PUT') @endif

    <div class="row g-4">
        <div class="col-lg-8">
            {{-- Identité et adresse --}}
            <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4">
                <h2 class="h6 fw-bold mb-3">Le lieu</h2>
                <div class="row g-3">
                    <div class="col-md-8"><label for="name" class="form-label fw-semibold">Nom</label><input id="name" name="name" required maxlength="160" class="form-control" value="{{ old('name', $spot->name) }}"></div>
                    <div class="col-md-4"><label for="type" class="form-label fw-semibold">Type</label>
                        <select id="type" name="type" class="form-select">@foreach (S::TYPES as $k => [$l])<option value="{{ $k }}" @selected(old('type', $spot->type) === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-12"><label for="address" class="form-label">Adresse</label><input id="address" name="address" maxlength="255" class="form-control" value="{{ old('address', $spot->address) }}"></div>
                    <div class="col-md-3"><label for="postal_code" class="form-label">Code postal</label><input id="postal_code" name="postal_code" maxlength="10" class="form-control" value="{{ old('postal_code', $spot->postal_code) }}"></div>
                    <div class="col-md-5"><label for="city" class="form-label">Ville</label><input id="city" name="city" maxlength="120" class="form-control" value="{{ old('city', $spot->city) }}"></div>
                    <div class="col-md-4"><label for="department" class="form-label">Département</label>
                        <select id="department" name="department" class="form-select"><option value="">—</option>@foreach (S::DEPARTMENTS as $k => $l)<option value="{{ $k }}" @selected(old('department', $spot->department) === $k)>{{ $k }} · {{ $l }}</option>@endforeach</select></div>
                    <div class="col-12">
                        <label for="coordinates" class="form-label">Position sur la carte</label>
                        <input id="coordinates" name="coordinates" maxlength="500" class="form-control" value="{{ $coords }}" placeholder="46.8406, -0.4886 — ou collez un lien Google Maps">
                        <div class="form-text">Dans Google Maps : clic droit sur le lieu, puis cliquez sur les coordonnées pour les copier. Sans position, le lieu n'apparaît pas sur la carte.</div>
                    </div>
                    <div class="col-md-5"><label for="phone" class="form-label">Téléphone</label><input id="phone" name="phone" maxlength="40" class="form-control" value="{{ old('phone', $spot->phone) }}"></div>
                    <div class="col-md-7"><label for="website" class="form-label">Site officiel</label><input type="url" id="website" name="website" maxlength="500" class="form-control" value="{{ old('website', $spot->website) }}" placeholder="https://…"></div>
                    <div class="col-12"><label for="description" class="form-label">Présentation</label><textarea id="description" name="description" rows="4" maxlength="5000" class="form-control">{{ old('description', $spot->description) }}</textarea></div>
                </div>
            </div></div>

            {{-- Infos pratiques --}}
            <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4">
                <h2 class="h6 fw-bold mb-3">Infos pratiques</h2>
                <div class="row g-3">
                    <div class="col-md-5"><label for="opening_period" class="form-label fw-semibold">Ouverture</label>
                        <select id="opening_period" name="opening_period" class="form-select">@foreach (S::PERIODS as $k => $l)<option value="{{ $k }}" @selected(old('opening_period', $spot->opening_period) === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-md-7"><label for="period_note" class="form-label">Précision</label><input id="period_note" name="period_note" maxlength="255" class="form-control" value="{{ old('period_note', $spot->period_note) }}" placeholder="Ex. : de mi-juin à fin août"></div>
                    <div class="col-12"><label for="opening_hours" class="form-label">Horaires d'ouverture au public</label><textarea id="opening_hours" name="opening_hours" rows="4" class="form-control" placeholder="Lundi : 12 h – 13 h 30&#10;Mercredi : 14 h – 18 h…">{{ old('opening_hours', $spot->opening_hours) }}</textarea><div class="form-text">Les horaires changent souvent : pensez à indiquer le site officiel.</div></div>
                    <div class="col-md-6"><label for="prices" class="form-label">Tarifs</label><textarea id="prices" name="prices" rows="3" class="form-control" placeholder="Adulte : 4 €&#10;Enfant : 2,50 €">{{ old('prices', $spot->prices) }}</textarea></div>
                    <div class="col-md-6"><label for="rules" class="form-label">Règles</label><textarea id="rules" name="rules" rows="3" class="form-control" placeholder="Bonnet obligatoire, short de bain interdit…">{{ old('rules', $spot->rules) }}</textarea></div>
                    <div class="col-12"><label for="access" class="form-label">Accès et stationnement</label><textarea id="access" name="access" rows="2" class="form-control">{{ old('access', $spot->access) }}</textarea></div>
                </div>
                <fieldset class="mt-3">
                    <legend class="form-label fw-semibold fs-6">Équipements</legend>
                    <div class="row g-1">
                        @foreach (S::EQUIPMENT as $k => [$l, $icon])
                            <div class="col-sm-6 col-md-4"><div class="form-check">
                                <input class="form-check-input" type="checkbox" name="equipment[]" value="{{ $k }}" id="eq-{{ $k }}" @checked(in_array($k, $equip, true))>
                                <label class="form-check-label" for="eq-{{ $k }}"><i class="fas {{ $icon }} fa-fw text-primary me-1" aria-hidden="true"></i>{{ $l }}</label>
                            </div></div>
                        @endforeach
                    </div>
                </fieldset>
            </div></div>

            {{-- Bassins --}}
            <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4">
                <h2 class="h6 fw-bold mb-1">Bassins</h2>
                <p class="small text-muted">Laissez le nom vide pour ignorer une ligne. Cochez « Supprimer » pour retirer un bassin.</p>
                @foreach (array_merge($pools, [[], []]) as $i => $p)
                    <div class="border rounded-3 p-3 mb-2 {{ empty($p['name'] ?? null) ? 'bg-light' : '' }}">
                        <input type="hidden" name="pools[{{ $i }}][id]" value="{{ $p['id'] ?? '' }}">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-4"><label class="form-label small mb-0" for="pool-{{ $i }}-name">Nom</label><input id="pool-{{ $i }}-name" name="pools[{{ $i }}][name]" maxlength="160" class="form-control form-control-sm" value="{{ $p['name'] ?? '' }}" placeholder="{{ empty($p) ? 'Nouveau bassin…' : '' }}"></div>
                            <div class="col-md-3"><label class="form-label small mb-0" for="pool-{{ $i }}-kind">Type</label>
                                <select id="pool-{{ $i }}-kind" name="pools[{{ $i }}][kind]" class="form-select form-select-sm">@foreach (P::KINDS as $k => $l)<option value="{{ $k }}" @selected(($p['kind'] ?? 'sportif') === $k)>{{ $l }}</option>@endforeach</select></div>
                            <div class="col-md-2"><label class="form-label small mb-0" for="pool-{{ $i }}-setting">Couvert ?</label>
                                <select id="pool-{{ $i }}-setting" name="pools[{{ $i }}][setting]" class="form-select form-select-sm"><option value="">—</option>@foreach (P::SETTINGS as $k => $l)<option value="{{ $k }}" @selected(($p['setting'] ?? null) === $k)>{{ $l }}</option>@endforeach</select></div>
                            <div class="col-6 col-md-1"><label class="form-label small mb-0" for="pool-{{ $i }}-length">Long. (m)</label><input id="pool-{{ $i }}-length" name="pools[{{ $i }}][length]" inputmode="decimal" class="form-control form-control-sm" value="{{ isset($p['length']) ? P::num((float) $p['length']) : '' }}"></div>
                            <div class="col-6 col-md-1"><label class="form-label small mb-0" for="pool-{{ $i }}-width">Larg. (m)</label><input id="pool-{{ $i }}-width" name="pools[{{ $i }}][width]" inputmode="decimal" class="form-control form-control-sm" value="{{ isset($p['width']) ? P::num((float) $p['width']) : '' }}"></div>
                            <div class="col-6 col-md-1"><label class="form-label small mb-0" for="pool-{{ $i }}-lanes">Couloirs</label><input id="pool-{{ $i }}-lanes" name="pools[{{ $i }}][lanes]" inputmode="numeric" class="form-control form-control-sm" value="{{ $p['lanes'] ?? '' }}"></div>
                            <div class="col-6 col-md-2"><label class="form-label small mb-0" for="pool-{{ $i }}-dmin">Prof. min (m)</label><input id="pool-{{ $i }}-dmin" name="pools[{{ $i }}][depth_min]" inputmode="decimal" class="form-control form-control-sm" value="{{ isset($p['depth_min']) ? P::num((float) $p['depth_min']) : '' }}"></div>
                            <div class="col-6 col-md-2"><label class="form-label small mb-0" for="pool-{{ $i }}-dmax">Prof. max (m)</label><input id="pool-{{ $i }}-dmax" name="pools[{{ $i }}][depth_max]" inputmode="decimal" class="form-control form-control-sm" value="{{ isset($p['depth_max']) ? P::num((float) $p['depth_max']) : '' }}"></div>
                            <div class="col-6 col-md-2"><label class="form-label small mb-0" for="pool-{{ $i }}-temp">Temp. (°C)</label><input id="pool-{{ $i }}-temp" name="pools[{{ $i }}][temperature]" inputmode="numeric" class="form-control form-control-sm" value="{{ $p['temperature'] ?? '' }}"></div>
                            <div class="col-md-5"><label class="form-label small mb-0" for="pool-{{ $i }}-notes">Remarque</label><input id="pool-{{ $i }}-notes" name="pools[{{ $i }}][notes]" maxlength="1000" class="form-control form-control-sm" value="{{ $p['notes'] ?? '' }}"></div>
                            @if (! empty($p['id']))
                                <div class="col-md-1"><div class="form-check"><input class="form-check-input" type="checkbox" name="pools[{{ $i }}][delete]" value="1" id="pool-{{ $i }}-del"><label class="form-check-label small text-danger" for="pool-{{ $i }}-del">Supprimer</label></div></div>
                            @endif
                        </div>
                    </div>
                @endforeach
                <p class="small text-muted mb-0">Besoin de plus de lignes ? Enregistrez : deux lignes vides réapparaissent.</p>
            </div></div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4">
                <h2 class="h6 fw-bold mb-3">Publication</h2>
                <div class="form-check form-switch mb-2"><input type="hidden" name="is_published" value="0"><input class="form-check-input" type="checkbox" name="is_published" value="1" id="is_published" @checked(old('is_published', $spot->is_published))><label class="form-check-label" for="is_published">Publié sur « Où nager »</label></div>
                <div class="form-check form-switch mb-1"><input type="hidden" name="is_featured" value="0"><input class="form-check-input" type="checkbox" name="is_featured" value="1" id="is_featured" @checked(old('is_featured', $spot->is_featured))><label class="form-check-label" for="is_featured"><strong>À la une</strong> (en haut de « Où nager » et après chaque fiche)</label></div>
                <div class="d-flex align-items-center gap-2 mb-2 ms-5"><label for="featured_order" class="small text-muted mb-0">Ordre</label><input type="number" min="0" max="999" id="featured_order" name="featured_order" class="form-control form-control-sm" style="width: 5.5rem;" value="{{ old('featured_order', $spot->featured_order ?? 0) }}"></div>
                <div class="form-check form-switch mb-3"><input type="hidden" name="is_club" value="0"><input class="form-check-input" type="checkbox" name="is_club" value="1" id="is_club" @checked(old('is_club', $spot->is_club))><label class="form-check-label" for="is_club">Piscine du club (mise en avant)</label></div>
                <label for="slug" class="form-label small">Adresse de la page</label>
                <div class="input-group input-group-sm"><span class="input-group-text">/swimspot/</span><input id="slug" name="slug" maxlength="180" class="form-control" value="{{ old('slug', $spot->slug) }}" placeholder="automatique"></div>
            </div></div>

            <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4">
                <h2 class="h6 fw-bold mb-1">Clubs de natation locaux</h2>
                <p class="small text-muted">Les clubs qui nagent dans ce lieu : nom et site internet.</p>
                @php $clubs = array_values(old('clubs', $spot->clubs ?? [])); @endphp
                @foreach (array_merge($clubs, [[], []]) as $i => $c)
                    <div class="border rounded-3 p-2 mb-2 {{ empty($c['name'] ?? null) ? 'bg-light' : '' }}">
                        <label class="form-label small mb-0" for="club-{{ $i }}-name">Nom du club</label>
                        <input id="club-{{ $i }}-name" name="clubs[{{ $i }}][name]" maxlength="160" class="form-control form-control-sm mb-1" value="{{ $c['name'] ?? '' }}" placeholder="{{ empty($c) ? 'Nouveau club…' : '' }}">
                        <label class="form-label small mb-0" for="club-{{ $i }}-url">Site internet</label>
                        <input type="url" id="club-{{ $i }}-url" name="clubs[{{ $i }}][url]" maxlength="500" class="form-control form-control-sm" value="{{ $c['url'] ?? '' }}" placeholder="https://…">
                    </div>
                @endforeach
                <p class="small text-muted mb-0">Nom vide = ligne ignorée. Enregistrez pour avoir d'autres lignes.</p>
            </div></div>

            <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4">
                <h2 class="h6 fw-bold mb-1">Photos</h2>
                <p class="small text-muted">Jusqu'à 8 photos de la médiathèque ; la première sert de vignette.</p>
                @for ($i = 0; $i < 8; $i++)
                    @php $ph = $photos[$i] ?? ''; @endphp
                    <div class="d-flex gap-2 align-items-center mb-2">
                        <img src="{{ $ph }}" alt="" id="photo-preview-{{ $i }}" class="rounded border" style="width: 56px; height: 42px; object-fit: cover;" @if (! $ph) hidden @endif>
                        <div class="input-group input-group-sm">
                            <label class="visually-hidden" for="photo-{{ $i }}">Photo {{ $i + 1 }}</label>
                            <input type="text" id="photo-{{ $i }}" name="photos[]" maxlength="500" class="form-control" value="{{ $ph }}" placeholder="Photo {{ $i + 1 }}">
                            <button type="button" class="btn btn-primary" onclick="openMediaSelector('photo-{{ $i }}', 'photo-preview-{{ $i }}')" title="Choisir dans la médiathèque"><i class="fas fa-images" aria-hidden="true"></i><span class="visually-hidden">Choisir la photo {{ $i + 1 }} dans la médiathèque</span></button>
                        </div>
                    </div>
                @endfor
            </div></div>

            <div class="d-grid gap-2">
                <button class="btn btn-primary btn-lg"><i class="fas fa-save me-1" aria-hidden="true"></i>Enregistrer</button>
            </div>
        </div>
    </div>
</form>

@if ($spot->exists)
    <form method="POST" action="{{ route('admin.swimspots.destroy', $spot) }}" class="mt-4 text-end" onsubmit="return confirm('Supprimer ce lieu et ses bassins ?');">
        @csrf @method('DELETE')
        <button class="btn btn-outline-danger btn-sm"><i class="fas fa-trash me-1" aria-hidden="true"></i>Supprimer ce lieu</button>
    </form>
@endif
@endsection

@push('scripts')
<script>
// Aperçu des photos : se met à jour quand l'adresse change (médiathèque ou saisie)
document.querySelectorAll('input[name="photos[]"]').forEach((input, i) => {
    input.addEventListener('change', () => {
        const img = document.getElementById('photo-preview-' + i);
        img.src = input.value; img.hidden = ! input.value;
    });
});
</script>
@endpush
