{{-- En-tête commun des bilans : titre, choix de la saison, impression. Styles d'écran et d'impression. --}}
<div class="cd-head d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
    <div>
        <p class="text-uppercase small fw-semibold text-muted mb-1">
            Comité directeur @if ($membership) · {{ $membership->function_label }} @endif
        </p>
        <h1 class="h3 fw-bold mb-1"><i class="fas {{ $pageInfo[1] }} text-primary me-2" aria-hidden="true"></i>{{ $pageInfo[0] }}</h1>
        <p class="text-muted mb-0 small">Saison {{ $season }} (1<sup>er</sup> septembre → 31 août) · données du site au {{ now()->format('d/m/Y') }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-end cd-noprint">
        <form method="GET" action="{{ route('committee.' . $page) }}" class="d-flex gap-2 align-items-end">
            <div>
                <label for="saison" class="form-label small fw-semibold mb-1">Saison</label>
                <select id="saison" name="saison" class="form-select form-select-sm" style="min-width: 8.5rem;" onchange="this.form.submit()">
                    @foreach ($seasons as $s)
                        <option value="{{ $s }}" @selected($s === $season)>{{ $s }}</option>
                    @endforeach
                </select>
            </div>
            <noscript><button class="btn btn-sm btn-outline-primary" type="submit">Afficher</button></noscript>
        </form>
        <button type="button" class="btn btn-sm btn-primary" onclick="window.print()">
            <i class="fas fa-print me-1" aria-hidden="true"></i>Imprimer / PDF
        </button>
    </div>
</div>

<nav class="cd-tabs cd-noprint mb-4" aria-label="Bilans">
    @foreach (\App\Http\Controllers\Committee\CommitteeController::PAGES as $key => [$label, $icon])
        <a href="{{ route('committee.' . $key, ['saison' => $season]) }}" class="cd-tab {{ $key === 'swimmers' ? 'cd-tab--red' : '' }} {{ $key === $page ? 'is-active' : '' }}" @if ($key === $page) aria-current="page" @endif>
            <i class="fas {{ $icon }} me-1" aria-hidden="true"></i>{{ $label }}
        </a>
    @endforeach
</nav>

@include('committee._styles')

