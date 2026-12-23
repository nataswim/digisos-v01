@extends('layouts.committee')

@section('title', 'Demande de congé')

@section('content')
@include('committee.work._head', ['title' => 'Demande de congé · ' . ($leave->user?->display_name ?? 'Compte supprimé'), 'icon' => 'fa-umbrella-beach'])

@if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif

<p class="cd-noprint"><a href="{{ route('committee.leaves.index') }}"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Congés des salariés</a></p>

<div class="row g-3">
    <div class="col-lg-7">
        <section class="cd-card mb-3" style="height: auto;" aria-labelledby="lv-info">
            <h2 id="lv-info"><i class="fas fa-circle-info text-primary me-2" aria-hidden="true"></i>Information sur le congé</h2>
            <dl class="row mb-0">
                <dt class="col-sm-4">Nom de l'employé</dt><dd class="col-sm-8">{{ $leave->user?->display_name ?? '—' }}</dd>
                <dt class="col-sm-4">Type d'absence</dt><dd class="col-sm-8"><i class="fas {{ $leave->type_icon }} me-1 text-primary" aria-hidden="true"></i>{{ $leave->type_label }}</dd>
                <dt class="col-sm-4">Date d'absence</dt><dd class="col-sm-8">{{ ucfirst($leave->period_label) }}</dd>
                <dt class="col-sm-4">Jours ouvrables</dt><dd class="col-sm-8">{{ $leave->days }} @if ($leave->days !== $computedDays)<span class="small text-muted">(calcul automatique : {{ $computedDays }})</span>@endif</dd>
                <dt class="col-sm-4">Raisons de l'absence</dt><dd class="col-sm-8">{!! $leave->reason ? nl2br(e($leave->reason)) : '<span class="text-muted">—</span>' !!}</dd>
                <dt class="col-sm-4">Demandé le</dt><dd class="col-sm-8">{{ $leave->created_at->format('d/m/Y à H:i') }} @if ($leave->isLate())<span class="badge bg-light text-dark border">moins de 2 jours avant</span>@endif</dd>
                <dt class="col-sm-4">Justificatifs</dt>
                <dd class="col-sm-8">
                    @forelse ($leave->files as $f)
                        <div><i class="fas fa-paperclip me-1" aria-hidden="true"></i><a href="{{ route('committee.leaves.file', [$leave, $f]) }}" target="_blank" rel="noopener">{{ $f->original_name }}</a></div>
                    @empty
                        @if ($leave->proofMissing())<span class="badge bg-light text-danger border">Justificatif manquant</span>@else<span class="text-muted">Non demandé pour ce type</span>@endif
                    @endforelse
                </dd>
                <dt class="col-sm-4">Déjà pris sur la saison</dt><dd class="col-sm-8">{{ $seasonTaken }} jour(s) approuvé(s), hors cette demande</dd>
            </dl>
            <a href="{{ route('committee.leaves.pdf', $leave) }}" class="btn btn-sm btn-outline-danger mt-3 cd-noprint"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>Formulaire PDF à signer</a>
        </section>

        @if ($others->isNotEmpty())
            <section class="cd-card mb-3" style="height: auto;" aria-labelledby="lv-others">
                <h2 id="lv-others"><i class="fas fa-users text-primary me-2" aria-hidden="true"></i>Autres absences sur la même période</h2>
                <ul class="mb-0">@foreach ($others as $o)<li>{{ $o->user?->display_name }} · {{ $o->type_label }} · {{ $o->period_label }} ({{ mb_strtolower($o->status_label) }})</li>@endforeach</ul>
            </section>
        @endif
    </div>

    <div class="col-lg-5">
        <section class="cd-card lv-answer" style="height: auto;" aria-labelledby="lv-answer">
            <h2 id="lv-answer"><i class="fas fa-stamp me-2" aria-hidden="true"></i>Réponse de l'Association</h2>
            @if ($leave->decided_at)
                <p class="mb-2"><span class="badge bg-{{ $leave->status_color }}">{{ $leave->status_label }}</span> par {{ $leave->decider?->display_name ?? '—' }} le {{ $leave->decided_at->format('d/m/Y') }}</p>
                @if ($leave->decision_comment)<p class="mb-3"><strong>Commentaires :</strong> {{ $leave->decision_comment }}</p>@endif
            @endif
            @if ($isPresident)
                <form method="POST" action="{{ route('committee.leaves.decide', $leave) }}">
                    @csrf @method('PUT')
                    <fieldset class="mb-3">
                        <legend class="form-label fw-semibold fs-6">{{ $leave->decided_at ? 'Modifier la réponse' : 'Votre réponse' }}</legend>
                        <div class="form-check"><input class="form-check-input" type="radio" name="status" id="st-ok" value="approuvee" @checked(old('status', $leave->status) === 'approuvee')><label class="form-check-label fw-semibold" for="st-ok">Demande approuvée</label></div>
                        <div class="form-check"><input class="form-check-input" type="radio" name="status" id="st-no" value="rejetee" @checked(old('status', $leave->status) === 'rejetee')><label class="form-check-label fw-semibold" for="st-no">Demande rejetée</label></div>
                    </fieldset>
                    <div class="mb-3">
                        <label for="decision_comment" class="form-label fw-semibold">Commentaires</label>
                        <textarea id="decision_comment" name="decision_comment" rows="3" class="form-control" maxlength="3000">{{ old('decision_comment', $leave->decision_comment) }}</textarea>
                        <div class="form-text">Obligatoire en cas de refus. Le salarié le voit.</div>
                    </div>
                    <div class="mb-3">
                        <label for="days" class="form-label fw-semibold">Jours ouvrables retenus</label>
                        <input type="number" id="days" name="days" class="form-control" style="max-width: 8rem;" min="0" max="400" value="{{ old('days', $leave->days) }}" required>
                        <div class="form-text">Calcul automatique : {{ $computedDays }}. Corrigez si besoin (temps partiel, demi-journée…).</div>
                    </div>
                    <button class="btn btn-dark"><i class="fas fa-check me-1" aria-hidden="true"></i>Enregistrer la réponse</button>
                    <p class="small mb-0 mt-2">Le salarié est prévenu sur son téléphone et dans « Mes congés ».</p>
                </form>
            @else
                <p class="small mb-0">Seul le <strong>président</strong> répond aux demandes de congé.</p>
            @endif
        </section>
    </div>
</div>
@endsection

@push('styles')
<style>
    .lv-answer { background-image: linear-gradient(129deg, #f9be38 85%, #2f80b8 0) !important; color: #1c2111; border-radius: 15px 0 15px 0 !important; }
    .lv-answer h2 { color: #1c2111 !important; }
    .lv-answer form, .lv-answer > p { padding-right: 12%; }
</style>
@endpush
