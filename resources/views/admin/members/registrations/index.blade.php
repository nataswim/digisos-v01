@extends($layout)

@section('title', 'Pré-inscriptions en ligne ' . $season)

@section('content')
@php use App\Models\RegistrationRequest as RR; use App\Models\Membership as M; @endphp
<div class="container-fluid">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <h1 class="h3 fw-bold mb-0">Pré-inscriptions en ligne — {{ $season }}</h1>
        <form method="GET" class="d-flex gap-2">
            <label for="saison" class="visually-hidden">Saison</label>
            <select id="saison" name="saison" class="form-select" onchange="this.form.submit()">@foreach ($seasons as $s)<option value="{{ $s }}" @selected($s === $season)>{{ $s }}</option>@endforeach</select>
        </form>
    </div>
    @include('admin.members._nav', ['season' => $season])

    <p class="small text-muted">Les familles se pré-inscrivent sur <a href="{{ route('registration.start') }}" target="_blank" rel="noopener">{{ route('registration.start') }}</a>, puis déposent la fiche signée et le règlement. Aucune donnée de santé n'est demandée en ligne.</p>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route($area . '.members.registrations.index', ['saison' => $season]) }}" class="btn btn-sm {{ ! $status ? 'btn-dark' : 'btn-outline-dark' }}">Tous (hors brouillons)</a>
        @foreach (RR::STATUSES as $k => [$label, $color])
            <a href="{{ route($area . '.members.registrations.index', ['saison' => $season, 'statut' => $k]) }}" class="btn btn-sm {{ $status === $k ? 'btn-dark' : 'btn-outline-dark' }}">{{ $label }} <span class="badge bg-{{ $color }} {{ in_array($color, ['light', 'warning']) ? 'text-dark' : '' }}">{{ $counts[$k] ?? 0 }}</span></a>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th scope="col">Référence</th><th scope="col">Adhérents</th><th scope="col">Contact</th><th scope="col">Envoyé le</th><th scope="col">Pièces</th><th scope="col">Statut</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($requests as $req)
                        <tr>
                            <td class="fw-semibold text-nowrap">{{ $req->reference }}</td>
                            <td>@foreach ($req->swimmers as $s)<div>{{ $s->last_name }} {{ $s->first_name }} <span class="small text-muted">· {{ M::SITUATIONS[$s->situation] ?? '' }}</span></div>@endforeach</td>
                            <td class="small">{{ $req->contact_email }}<br>{{ $req->h('mobile1') }}</td>
                            <td class="small text-nowrap">{{ $req->submitted_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="text-center">{{ $req->files_count ?: '' }}</td>
                            <td><span class="badge bg-{{ $req->status_color }} {{ in_array($req->status_color, ['light', 'warning']) ? 'text-dark' : '' }}">{{ $req->status_label }}</span></td>
                            <td class="text-end"><a href="{{ route($area . '.members.registrations.show', $req) }}" class="btn btn-sm btn-outline-primary">Ouvrir</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Aucune pré-inscription.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
