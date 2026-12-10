@extends($area === 'admin' ? 'layouts.admin' : 'layouts.committee')

@section('title', 'Simulations des heures des coachs')

@section('content')
@php use App\Support\CoachHr as H; $show = fn ($s) => $area === 'admin' ? route('admin.coach-hr.simulations.show', $s) : route('committee.hr.simulations.show', $s); @endphp
@if ($area === 'committee')
    @include('committee.work._head', ['title' => 'Simulations de saison', 'icon' => 'fa-calculator', 'lead' => 'Heures prévues d\'un coach sur une période : planning scolaire et vacances, compétitions, semaines retirées ou corrigées. Préparées par l\'administrateur.'])
    <p class="mb-3"><a href="{{ route('committee.hr.index') }}" class="small"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Heures réellement saisies</a></p>
@else
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="fas fa-calculator text-primary me-2" aria-hidden="true"></i>Simulations de saison</h1>
            <p class="text-muted small mb-0">Heures prévues d'un coach. Elles ne changent jamais les heures saisies par les coachs. Le comité (« Accès RH ») les consulte dans son espace.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.coach-hr.index') }}" class="btn btn-outline-secondary">RH coachs</a>
            <a href="{{ route('admin.coach-hr.simulations.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Nouvelle simulation</a>
        </div>
    </div>
@endif

<div class="{{ $area === 'admin' ? 'card border-0 shadow-sm' : 'cd-card' }}" style="height: auto;">
    <div class="{{ $area === 'admin' ? 'card-body' : '' }}">
        @if ($simulations->isEmpty())
            <p class="text-muted mb-0">Aucune simulation pour le moment.@if ($area === 'admin') Cliquez sur « Nouvelle simulation ».@endif</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th scope="col">Simulation</th><th scope="col">Coach</th><th scope="col">Période</th><th scope="col" class="text-end">Semaines</th><th scope="col" class="text-end">Total</th><th scope="col">Mise à jour</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($simulations as $s)
                            @php $t = $totals[$s->id]; @endphp
                            <tr>
                                <td><a href="{{ $show($s) }}" class="fw-semibold">{{ $s->title }}</a></td>
                                <td>{{ $s->coach?->display_name ?? '—' }}</td>
                                <td class="text-nowrap">{{ $s->starts_on->format('d/m/Y') }} → {{ $s->ends_on->format('d/m/Y') }}</td>
                                <td class="text-end">{{ $t['counted'] }}@if ($t['excluded'])<span class="text-muted small"> (+{{ $t['excluded'] }} retirée(s))</span>@endif</td>
                                <td class="text-end fw-bold text-nowrap">{{ H::duration($t['total']) }}</td>
                                <td class="small text-muted text-nowrap">{{ $s->updated_at->timezone('Europe/Paris')->format('d/m/Y H:i') }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ $show($s) }}" class="btn btn-sm btn-outline-primary">Voir</a>
                                    @if ($area === 'admin')
                                        <a href="{{ route('admin.coach-hr.simulations.edit', $s) }}" class="btn btn-sm btn-outline-secondary">Modifier</a>
                                        <form method="POST" action="{{ route('admin.coach-hr.simulations.duplicate', $s) }}" class="d-inline">@csrf
                                            <button class="btn btn-sm btn-outline-secondary">Dupliquer</button></form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
