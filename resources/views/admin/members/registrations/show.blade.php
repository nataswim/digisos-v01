@extends($layout)

@section('title', 'Pré-inscription ' . $r->reference)

@section('content')
@php use App\Models\RegistrationRequest as RR; use App\Models\RegistrationSwimmer as RS; use App\Models\Membership as M; use App\Support\Registration as R; $h = $r->household ?? []; $p = $r->payment ?? []; @endphp
<div class="container-fluid">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <h1 class="h3 fw-bold mb-0">Pré-inscription {{ $r->reference }} <span class="badge bg-{{ $r->status_color }} fs-6 align-middle {{ in_array($r->status_color, ['light', 'warning']) ? 'text-dark' : '' }}">{{ $r->status_label }}</span></h1>
        <div class="d-flex gap-2">
            <a href="{{ route($area . '.members.registrations.index', ['saison' => $r->season]) }}" class="btn btn-sm btn-outline-secondary">← Pré-inscriptions</a>
            <a href="{{ route($area . '.members.registrations.pdf', $r) }}" class="btn btn-sm btn-outline-danger">PDF</a>
        </div>
    </div>
    @include('admin.members._nav', ['season' => $r->season])

    <div class="row g-3">
        <div class="col-xl-8">
            <section class="card border-0 shadow-sm mb-3"><div class="card-body">
                <h2 class="h5 fw-bold">Adhérents</h2>
                @foreach ($r->swimmers as $s)
                    @php $match = $s->member ?? $matches[$s->id]; @endphp
                    <div class="border rounded p-3 mb-2">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <div><strong>{{ $s->last_name }}</strong> {{ $s->first_name }} <span class="small text-muted">· {{ $s->birth_date?->format('d/m/Y') }}@if ($s->birth_place) à {{ $s->birth_place }}@endif · {{ $s->sex }} · {{ $s->nationality }}@if ($s->birth_name) · né(e) {{ $s->birth_name }}@endif</span></div>
                            <div class="small">@if ($match)<a href="{{ route($area . '.members.show', $match) }}">{{ $s->member ? 'Fiche liée' : 'Fiche existante trouvée' }}</a>@else <span class="text-muted">Nouvelle fiche</span>@endif</div>
                        </div>
                        <div class="row small mt-2 g-2">
                            <div class="col-sm-6 col-lg-3"><span class="text-muted d-block">Situation · pratique</span>{{ M::SITUATIONS[$s->situation] ?? '' }} · {{ RS::PRACTICES[$s->practice] ?? '—' }}</div>
                            <div class="col-sm-6 col-lg-3"><span class="text-muted d-block">Formule</span>{{ $s->category?->label ?? '—' }}@if ($s->group_wish)<br>souhait : {{ $s->group_wish }}@endif</div>
                            <div class="col-sm-4 col-lg-2"><span class="text-muted d-block">Montant</span>{{ M::money($s->amount_cents) }}@if ($s->discount_cents) <span class="text-muted">(−{{ M::money($s->discount_cents) }})</span>@endif</div>
                            <div class="col-sm-4 col-lg-2"><span class="text-muted d-block">Droit à l'image</span>{{ $s->image_rights === null ? '—' : ($s->image_rights ? 'Oui' : 'Non') }}</div>
                        </div>
                    </div>
                @endforeach
                <p class="fw-bold mb-0 mt-2">Total : {{ M::money($total) }} <small class="fw-normal">+ caution 5 €</small></p>
            </div></section>

            <section class="card border-0 shadow-sm mb-3"><div class="card-body">
                <h2 class="h5 fw-bold">Coordonnées</h2>
                <dl class="row mb-0 small">
                    <dt class="col-sm-3">Adresse</dt><dd class="col-sm-9">{{ $h['address'] ?? '' }}, {{ $h['postal_code'] ?? '' }} {{ $h['city'] ?? '' }}</dd>
                    <dt class="col-sm-3">E-mails</dt><dd class="col-sm-9">{{ $r->contact_email }}@if (! empty($h['email2'])) · {{ $h['email2'] }}@endif</dd>
                    <dt class="col-sm-3">Téléphones</dt><dd class="col-sm-9">{{ collect([$h['mobile1'] ?? null, $h['mobile2'] ?? null, $h['phone_fixe1'] ?? null, $h['phone_fixe2'] ?? null])->filter()->implode(' · ') }}</dd>
                    <dt class="col-sm-3">Responsable légal</dt><dd class="col-sm-9">{{ $h['guardian_name'] ?? '—' }}@if (! empty($h['guardian_relation'])) ({{ $h['guardian_relation'] }})@endif</dd>
                    <dt class="col-sm-3">Professions</dt><dd class="col-sm-9">Père : {{ $h['father_job'] ?? '—' }}@if (! empty($h['father_company'])) ({{ $h['father_company'] }})@endif · Mère : {{ $h['mother_job'] ?? '—' }}@if (! empty($h['mother_company'])) ({{ $h['mother_company'] }})@endif</dd>
                    <dt class="col-sm-3">Attestation de paiement</dt><dd class="col-sm-9">{{ ($h['payment_certificate'] ?? '') === '1' ? 'Oui' : 'Non' }}</dd>
                    <dt class="col-sm-3">Signataire</dt><dd class="col-sm-9">{{ data_get($r->authorizations, 'signer', '—') }} · autorisations : {{ collect(['adhesion' => 'adhésion', 'urgence' => 'urgence médicale', 'reglement' => 'règlement intérieur', 'antidopage' => 'antidopage'])->filter(fn ($l, $k) => data_get($r->authorizations, $k))->implode(', ') ?: '—' }}</dd>
                    <dt class="col-sm-3">Règlement</dt><dd class="col-sm-9">{{ R::PAYMENT_MODES[$p['mode'] ?? ''] ?? '—' }}@if (($p['mode'] ?? '') === 'cheques') · {{ $p['cheques'] ?? 1 }} chèque(s), payeur {{ $p['payer'] ?? '—' }}, banque {{ $p['bank'] ?? '—' }}@endif @if (! empty($p['pass_sport'])) · Pass'Sport {{ $p['pass_sport_code'] ?? '' }}@endif @if (! empty($p['coupons'])) · coupons {{ $p['coupons'] }} €@endif @if (! empty($p['ancv'])) · ANCV {{ $p['ancv'] }} €@endif @if (! empty($p['details']))<br>{{ $p['details'] }}@endif</dd>
                </dl>
            </div></section>

            <section class="card border-0 shadow-sm mb-3"><div class="card-body">
                <h2 class="h5 fw-bold">Pièces jointes en ligne</h2>
                @forelse ($r->files as $f)
                    <div><a href="{{ route($area . '.members.registrations.file', [$r, $f]) }}" target="_blank" rel="noopener">{{ $f->kind_label }}@if ($f->swimmer) · {{ $f->swimmer->first_name }}@endif — {{ $f->original_name }}</a></div>
                @empty
                    <p class="text-muted mb-0">Aucune : pièces attendues sur papier.</p>
                @endforelse
                <h3 class="h6 fw-bold mt-3">Pièces attendues au dossier papier</h3>
                <ul class="small mb-0">@foreach ($checklist as $item)<li>{{ $item }}</li>@endforeach</ul>
            </div></section>
        </div>

        <div class="col-xl-4">
            <section class="card border-0 shadow-sm mb-3"><div class="card-body">
                <h2 class="h5 fw-bold">Suivi</h2>
                <p class="small mb-2">Envoyé le {{ $r->submitted_at?->format('d/m/Y H:i') ?? '—' }}@if ($r->paper_received_at) · papier reçu le {{ $r->paper_received_at->format('d/m/Y') }}@endif @if ($r->imported_at) · enregistré le {{ $r->imported_at->format('d/m/Y') }}@endif</p>
                <form method="POST" action="{{ route($area . '.members.registrations.update', $r) }}">
                    @csrf @method('PUT')
                    <label for="status" class="form-label fw-semibold">Statut</label>
                    <select id="status" name="status" class="form-select mb-2">@foreach (RR::STATUSES as $k => [$label]) <option value="{{ $k }}" @selected($r->status === $k)>{{ $label }}</option>@endforeach</select>
                    <label for="notes" class="form-label fw-semibold">Notes internes</label>
                    <textarea id="notes" name="notes" class="form-control mb-2" rows="3">{{ $r->notes }}</textarea>
                    <button class="btn btn-primary btn-sm">Enregistrer</button>
                </form>
            </div></section>

            <section class="card border-0 shadow-sm mb-3"><div class="card-body">
                <h2 class="h5 fw-bold">Enregistrer dans les adhérents</h2>
                <p class="small">Crée ou met à jour la fiche de chaque adhérent, son adhésion {{ $r->season }} (formule, tarif, remise, Pass'Sport, observations) et l'échéancier des règlements (non encaissés). Les fiches existantes sont retrouvées par nom, prénom et date de naissance.</p>
                <form method="POST" action="{{ route($area . '.members.registrations.import', $r) }}" onsubmit="return confirm('Enregistrer cette pré-inscription dans les adhérents ?')">
                    @csrf
                    <button class="btn btn-success btn-sm" @disabled(! $r->submitted_at)>{{ $r->imported_at ? 'Mettre à jour les adhérents' : 'Enregistrer dans les adhérents' }}</button>
                </form>
            </div></section>

            <form method="POST" action="{{ route($area . '.members.registrations.destroy', $r) }}" onsubmit="return confirm('Supprimer définitivement cette pré-inscription et ses pièces jointes ?')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger btn-sm">Supprimer la pré-inscription</button>
            </form>
        </div>
    </div>
</div>
@endsection
