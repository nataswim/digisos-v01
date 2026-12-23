@extends('layouts.coach')

@section('title', 'Mes congés')

@section('content')
@php use App\Models\LeaveRequest as L; @endphp
<div class="container-lg lv">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3">
        <div>
            <p class="text-uppercase small fw-semibold text-muted mb-1">Espace coach · RH</p>
            <h1 class="h3 fw-bold mb-1">Mes congés</h1>
            <p class="text-muted small mb-0">Formulaire de demande de congé du club : le président répond, vous êtes prévenu.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('coach.hours.index') }}" class="btn btn-sm btn-outline-primary">Mes heures</a>
            <a href="{{ route('coach.ccns') }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-scale-balanced me-1" aria-hidden="true"></i>Convention collective (CCNS)</a>
        </div>
    </div>

    @if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif
    @if ($presidents->isEmpty())
        <div class="alert alert-warning small">Aucun président n'est enregistré au comité directeur dans l'application : vos demandes sont gardées, mais personne n'est prévenu. Signalez-le à l'administrateur.</div>
    @endif

    <div class="row g-3 mb-4">
        {{-- Formulaire --}}
        <div class="col-lg-7">
            <section class="card border-0 shadow-sm h-100" aria-labelledby="lv-form">
                <div class="card-body">
                    <h2 id="lv-form" class="h5 fw-bold mb-3"><i class="fas fa-file-pen me-2 text-primary" aria-hidden="true"></i>Nouvelle demande de congé</h2>
                    <form method="POST" action="{{ route('coach.leaves.store') }}" enctype="multipart/form-data">
                        @csrf
                        <fieldset class="mb-3">
                            <legend class="form-label fw-semibold fs-6">Type d'absence sollicité</legend>
                            <div class="lv-types">
                                @foreach (L::TYPES as $key => [$label, $icon, $proof])
                                    <label class="lv-type">
                                        <input type="radio" name="type" value="{{ $key }}" @checked(old('type') === $key) required>
                                        <span><i class="fas {{ $icon }}" aria-hidden="true"></i>{{ $label }}@if ($proof)<small>justificatif</small>@endif</span>
                                    </label>
                                @endforeach
                            </div>
                            <div class="mt-2 lv-other" @if (old('type') !== 'autre') hidden @endif>
                                <label for="other_label" class="form-label small fw-semibold">Préciser, si autre</label>
                                <input id="other_label" name="other_label" class="form-control" maxlength="150" value="{{ old('other_label') }}">
                            </div>
                        </fieldset>
                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <label for="starts_on" class="form-label fw-semibold">Date d'absence : du</label>
                                <input type="date" id="starts_on" name="starts_on" class="form-control" value="{{ old('starts_on') }}" required>
                            </div>
                            <div class="col-sm-6">
                                <label for="ends_on" class="form-label fw-semibold">au (inclus)</label>
                                <input type="date" id="ends_on" name="ends_on" class="form-control" value="{{ old('ends_on') }}" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="reason" class="form-label fw-semibold">Raisons de l'absence</label>
                            <textarea id="reason" name="reason" rows="3" class="form-control" maxlength="3000">{{ old('reason') }}</textarea>
                        </div>
                        <div class="mb-3">
                            <label for="files" class="form-label fw-semibold">Justificatif (PDF ou photo)</label>
                            <input type="file" id="files" name="files[]" class="form-control" accept="application/pdf,image/jpeg,image/png" multiple>
                            <div class="form-text">Vous devez fournir un justificatif pour les congés autres que les congés maladie et congé annuel, <strong>au moins deux jours avant la date d'absence</strong>. Vous pourrez aussi l'ajouter plus tard.</div>
                        </div>
                        <button class="btn btn-primary"><i class="fas fa-paper-plane me-1" aria-hidden="true"></i>Envoyer la demande</button>
                    </form>
                </div>
            </section>
        </div>

        {{-- Total simple --}}
        <div class="col-lg-5">
            <section class="lv-total" aria-labelledby="lv-total">
                <h2 id="lv-total" class="h5 fw-bold mb-1">Jours pris · saison {{ $season }}</h2>
                <p class="small mb-3">Demandes approuvées, en jours ouvrables (lundi → samedi, hors fériés).</p>
                <p class="lv-total-num mb-3">{{ $totalDays }} <small>jour{{ $totalDays > 1 ? 's' : '' }}</small></p>
                @if ($totals->isNotEmpty())
                    <ul class="list-unstyled mb-0">
                        @foreach ($totals as $type => $n)
                            <li class="d-flex justify-content-between"><span>{{ L::TYPES[$type][0] ?? $type }}</span><strong>{{ $n }} j</strong></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>

    {{-- Mes demandes --}}
    <h2 class="h5 fw-bold mb-3">Mes demandes</h2>
    @forelse ($leaves as $leave)
        <article id="conge-{{ $leave->id }}" class="card border-0 shadow-sm mb-3 lv-item lv-item--{{ $leave->status }}">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 align-items-center mb-1">
                    <h3 class="h6 fw-bold mb-0"><i class="fas {{ $leave->type_icon }} me-1 text-primary" aria-hidden="true"></i>{{ $leave->type_label }}</h3>
                    <span class="badge bg-{{ $leave->status_color }} {{ $leave->status_color === 'warning' ? 'text-dark' : '' }}">{{ $leave->status_label }}</span>
                    @if ($leave->isPending() && $leave->proofMissing())<span class="badge bg-light text-danger border">Justificatif à joindre</span>@endif
                    <span class="ms-auto small text-muted">{{ $leave->days }} jour{{ $leave->days > 1 ? 's' : '' }} ouvrable{{ $leave->days > 1 ? 's' : '' }}</span>
                </div>
                <p class="mb-1">{{ ucfirst($leave->period_label) }}</p>
                @if ($leave->reason)<p class="small text-muted mb-1">{{ $leave->reason }}</p>@endif
                @if ($leave->decided_at)
                    <p class="small mb-1"><strong>Réponse du président</strong> ({{ $leave->decider?->display_name ?? '—' }}, le {{ $leave->decided_at->format('d/m/Y') }})@if ($leave->decision_comment) : {{ $leave->decision_comment }}@endif</p>
                @endif
                @if ($leave->files->isNotEmpty())
                    <p class="small mb-1"><i class="fas fa-paperclip me-1" aria-hidden="true"></i>@foreach ($leave->files as $f)<a href="{{ route('coach.leaves.file', [$leave, $f]) }}" target="_blank" rel="noopener">{{ $f->original_name }}</a>@if (! $loop->last), @endif @endforeach</p>
                @endif
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <a href="{{ route('coach.leaves.pdf', $leave) }}" class="btn btn-sm btn-outline-danger"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>Formulaire PDF</a>
                    @if ($leave->isPending())
                        <form method="POST" action="{{ route('coach.leaves.files.store', $leave) }}" enctype="multipart/form-data" class="d-flex gap-2 align-items-center">
                            @csrf
                            <label for="f-{{ $leave->id }}" class="visually-hidden">Ajouter un justificatif</label>
                            <input type="file" id="f-{{ $leave->id }}" name="files[]" class="form-control form-control-sm" accept="application/pdf,image/jpeg,image/png" required>
                            <button class="btn btn-sm btn-outline-primary text-nowrap">Ajouter le justificatif</button>
                        </form>
                        <form method="POST" action="{{ route('coach.leaves.destroy', $leave) }}" onsubmit="return confirm('Retirer cette demande ?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-secondary">Retirer la demande</button>
                        </form>
                    @endif
                </div>
            </div>
        </article>
    @empty
        <p class="text-muted">Aucune demande pour le moment.</p>
    @endforelse
</div>
@endsection

@push('styles')
<style>
    .lv-types { display: grid; gap: .45rem; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); }
    .lv-type { position: relative; cursor: pointer; margin: 0; }
    .lv-type input { position: absolute; opacity: 0; }
    .lv-type span { display: flex; gap: .5rem; align-items: center; flex-wrap: wrap; padding: .55rem .75rem; border-radius: 10px; border: 1px solid #d7e8f4; background: #f7fbfe; font-weight: 600; height: 100%; }
    .lv-type span i { color: #2e80b8; width: 1.1rem; text-align: center; }
    .lv-type span small { margin-left: auto; font-weight: 500; color: #8a5a00; font-size: .72rem; }
    .lv-type input:checked + span { background: #2e80b8; color: #fff; border-color: #2e80b8; }
    .lv-type input:checked + span i, .lv-type input:checked + span small { color: #fff; }
    .lv-type input:focus-visible + span { outline: 3px solid #f9be38; outline-offset: 2px; }
    .lv-total { background-image: linear-gradient(129deg, #f9be38 85%, #2f80b8 0); color: #1c2111; border-radius: 15px 0 15px 0; padding: 1.2rem 1.3rem; box-shadow: 0 5px 6px 4px rgba(0, 0, 0, .05); }
    .lv-total ul { padding-right: 15%; }
    .lv-total-num { font-size: 2.6rem; font-weight: 800; line-height: 1; }
    .lv-total-num small { font-size: 1rem; font-weight: 600; }
    .lv-item { border-left: 4px solid #f9be38 !important; }
    .lv-item--approuvee { border-left-color: #198754 !important; }
    .lv-item--rejetee { border-left-color: #dc3545 !important; }
</style>
@endpush

@push('scripts')
<script>
    document.querySelectorAll('.lv-type input').forEach(r => r.addEventListener('change', () => {
        const other = document.querySelector('.lv-other');
        if (other) other.hidden = document.querySelector('.lv-type input:checked')?.value !== 'autre';
    }));
</script>
@endpush
