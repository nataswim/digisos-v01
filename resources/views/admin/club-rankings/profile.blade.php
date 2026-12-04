@extends('layouts.admin')

@section('title', 'Fiche — ' . $row->display_full_name)

@section('content')
<div class="container-fluid">
    @include('admin.club-rankings._nav', ['active' => 'index'])

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Fiche publique de {{ $row->display_full_name }}</h1>
            <p class="text-muted mb-0">{{ $row->birth_year ? 'Né(e) en ' . $row->birth_year : 'Année de naissance inconnue' }} · adresse : <code>{{ $row->profile_url }}</code></p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ $row->profile_url }}" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">Voir la fiche</a>
            <a href="{{ route('admin.club-rankings.index') }}" class="btn btn-outline-secondary btn-sm">Retour</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    <form method="POST" action="{{ route('admin.club-rankings.profile.update') }}" enctype="multipart/form-data" class="row g-4">
        @csrf
        <input type="hidden" name="last_name" value="{{ $row->last_name }}">
        <input type="hidden" name="first_name" value="{{ $row->first_name }}">
        <input type="hidden" name="birth_year" value="{{ $row->birth_year }}">

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Photo</h2>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="rk-admin-photo">
                            @if ($profile?->photo_url)
                                <img src="{{ $profile->photo_url }}" alt="Photo actuelle de {{ $row->display_full_name }}">
                            @else
                                <span aria-hidden="true">{{ mb_strtoupper(mb_substr((string) $row->first_name, 0, 1) . mb_substr((string) $row->last_name, 0, 1)) }}</span>
                            @endif
                        </div>
                        <div class="small text-muted">Recadrée automatiquement en carré (600 × 600). JPG, PNG ou WebP, 8 Mo au maximum.</div>
                    </div>
                    <label for="photo" class="form-label small fw-semibold">{{ $profile?->photo_url ? 'Remplacer la photo' : 'Ajouter une photo' }}</label>
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control mb-2">
                    @if ($profile?->photo_url)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="remove_photo">
                            <label class="form-check-label small" for="remove_photo">Supprimer la photo</label>
                        </div>
                    @endif
                    <p class="small text-muted mt-3 mb-0">Le club a les droits à l'image : la photo est publique et peut apparaître dans Google et dans les partages (Facebook, WhatsApp).</p>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Lien « En savoir plus »</h2>
                    <label for="link_url" class="form-label small fw-semibold">Adresse du site</label>
                    <input type="url" id="link_url" name="link_url" maxlength="500" class="form-control mb-3" value="{{ old('link_url', $profile?->link_url) }}" placeholder="https://…">
                    <label for="link_label" class="form-label small fw-semibold">Texte du bouton</label>
                    <input type="text" id="link_label" name="link_label" maxlength="60" class="form-control mb-1" list="rk-labels" value="{{ old('link_label', $profile?->link_label) }}" placeholder="{{ $globalLink['label'] ?: \App\Models\ClubRankingProfile::DEFAULT_LABEL }}">
                    <datalist id="rk-labels"><option value="En savoir plus"><option value="Plus d'infos"><option value="Son site"><option value="Sa page FFN"></datalist>
                    <p class="small text-muted">Sans texte : « {{ $globalLink['label'] ?: \App\Models\ClubRankingProfile::DEFAULT_LABEL }} ».</p>
                    <div class="border rounded-3 bg-light p-3 small mb-0">
                        @if ($globalLink['url'])
                            Sans adresse, la fiche affiche le <strong>lien général</strong> : <a href="{{ $globalLink['url'] }}" target="_blank" rel="noopener">{{ $globalLink['label'] ?: \App\Models\ClubRankingProfile::DEFAULT_LABEL }}</a>
                            (<a href="{{ route('admin.club-rankings.index') }}#lien-general">modifier</a>).
                        @else
                            Sans adresse, aucun bouton n'est affiché. Vous pouvez définir un <a href="{{ route('admin.club-rankings.index') }}#lien-general">lien général</a> pour toutes les fiches.
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <button class="btn btn-primary"><i class="fas fa-check me-1" aria-hidden="true"></i>Enregistrer la fiche</button>
        </div>
    </form>
</div>
@endsection

@push('styles')
<style>
    .rk-admin-photo { width: 110px; height: 110px; flex: 0 0 110px; border-radius: 50%; overflow: hidden; background: linear-gradient(135deg, #2f80b8, #24679a);
                      display: flex; align-items: center; justify-content: center; color: #fff; font-size: 2rem; font-weight: 800; }
    .rk-admin-photo img { width: 100%; height: 100%; object-fit: cover; }
</style>
@endpush
