{{-- Accès à l'espace comité directeur depuis l'espace adhérent / visiteur (affiché seulement aux membres du comité). --}}
@php
    $moi = auth()->user();
    $membre = $moi ? \App\Models\CommitteeMember::where('user_id', $moi->id)->first() : null;
    $fonction = $membre?->function_label;
@endphp
@if ($membre && $moi->canViewCommittee())
    <section class="card border-0 shadow-sm mb-4 comite-banner" aria-labelledby="bloc-comite">
        <div class="card-body p-3 p-md-4 d-flex flex-wrap align-items-center gap-3">
            <span class="comite-banner-icon" aria-hidden="true"><i class="fas fa-landmark"></i></span>
            <div class="flex-grow-1" style="min-width: 14rem;">
                <h2 id="bloc-comite" class="h6 fw-bold mb-1">Vous êtes bénévole au comité directeur{{ $fonction && $fonction !== 'Membre du comité directeur' ? ' · ' . $fonction : '' }}</h2>
                <p class="small mb-0">Consultez les bilans du club et suivez le travail du comité : réunions, votes, actions, votre fiche bénévole.</p>
            </div>
            <a href="{{ route('committee.dashboard') }}" class="btn btn-danger">
                <i class="fas fa-arrow-right me-1" aria-hidden="true"></i>Accéder à l'espace comité
            </a>
        </div>
    </section>
    @once
        @push('styles')
            <style>
                .comite-banner { border-left: 5px solid #b02a37 !important; background: #fff7f7; }
                .comite-banner-icon { width: 2.8rem; height: 2.8rem; border-radius: 50%; background: #b02a37; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
            </style>
        @endpush
    @endonce
@endif
