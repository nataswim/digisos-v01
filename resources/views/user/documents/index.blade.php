@extends('layouts.member')

@section('title', 'Mes documents')

@section('content')
@php use App\Models\Membership as M; use App\Http\Controllers\User\MemberDocumentController as D; @endphp
<x-member.header
    title="Mes documents"
    icon="fa-file-pdf"
    lead="Vos attestations d'adhésion et de paiement à télécharger (employeur, comité d'entreprise, mutuelle…) et l'état de votre dossier.">
    <a href="{{ route('user.dashboard') }}" class="btn btn-outline-light">
        <i class="fas fa-arrow-left me-2" aria-hidden="true"></i>Mon espace
    </a>
</x-member.header>

<section class="py-5 bg-light">
    <div class="container-lg">
        @forelse ($members as $member)
            @php $courante = $member->memberships->firstWhere('season', $season); @endphp
            <article class="card border-0 shadow-sm mb-4" aria-labelledby="adh-{{ $member->id }}">
                <div class="card-body p-4">
                    <h2 id="adh-{{ $member->id }}" class="h5 fw-bold mb-3"><i class="fas fa-id-card text-primary me-2" aria-hidden="true"></i>{{ $member->full_name }}</h2>

                    @if ($courante && $courante->status !== 'abandon')
                        @php
                            $manquantes = $courante->missingFileItems();
                            $mineur = $member->isMinor($season);
                            $certif = $courante->certificateAlert();
                        @endphp
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <div class="p-3 rounded h-100 {{ $manquantes ? 'bg-warning-subtle' : 'bg-success-subtle' }}">
                                    <div class="fw-semibold mb-1"><i class="fas {{ $manquantes ? 'fa-triangle-exclamation' : 'fa-circle-check' }} me-1" aria-hidden="true"></i>Dossier {{ $season }}</div>
                                    <div class="small">{{ $manquantes ? 'À compléter : ' . implode(', ', $manquantes) . '.' : 'Complet : merci !' }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 rounded h-100 {{ $certif ? 'bg-danger-subtle' : 'bg-success-subtle' }}">
                                    <div class="fw-semibold mb-1"><i class="fas fa-notes-medical me-1" aria-hidden="true"></i>{{ $mineur ? 'Questionnaire de santé' : 'Certificat médical' }}</div>
                                    <div class="small">
                                        @if ($mineur)
                                            Mineur : questionnaire de santé à remplir à chaque saison avec le dossier.
                                        @elseif ($certif)
                                            {{ $certif }} : apportez un nouveau certificat au club.
                                        @else
                                            Certificat de {{ $courante->medical_certificate_year }}, valable jusqu'à la saison {{ $courante->medical_certificate_year + 2 }}-{{ $courante->medical_certificate_year + 3 }}.
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    @php $adhesions = $member->memberships->filter(fn ($m) => D::available($m, 'adhesion')); @endphp
                    @if ($adhesions->isEmpty())
                        <p class="text-muted mb-0">Pas encore d'attestation : elles sont disponibles dès que l'adhésion est enregistrée par le club.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead><tr><th scope="col">Saison</th><th scope="col">Catégorie</th><th scope="col">Attestations (PDF)</th></tr></thead>
                                <tbody>
                                    @foreach ($adhesions as $m)
                                        <tr>
                                            <th scope="row">{{ $m->season }}</th>
                                            <td class="small">{{ $m->category?->label ?? '—' }}</td>
                                            <td><div class="d-flex flex-wrap gap-2">
                                                <a href="{{ route('user.documents.download', [$m, 'adhesion']) }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-file-arrow-down me-1" aria-hidden="true"></i>Adhésion<span class="visually-hidden"> {{ $m->season }}</span></a>
                                                @if (D::available($m, 'paiement'))
                                                    <a href="{{ route('user.documents.download', [$m, 'paiement']) }}" class="btn btn-sm btn-outline-success">
                                                        <i class="fas fa-file-invoice me-1" aria-hidden="true"></i>Paiement<span class="visually-hidden"> {{ $m->season }}</span></a>
                                                @else
                                                    <span class="small text-muted align-self-center">paiement : aucun règlement enregistré</span>
                                                @endif
                                            </div></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </article>
        @empty
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 text-center">
                    <i class="fas fa-id-card fa-2x text-primary mb-3" aria-hidden="true"></i>
                    <h2 class="h5 fw-bold">Aucune fiche adhérent rattachée à votre compte</h2>
                    <p class="text-muted mb-3">Demandez au secrétariat de rattacher votre fiche (ou celle de votre enfant) à ce compte.</p>
                    <a href="{{ route('user.messages.create', ['sujet' => "Demande d'information"]) }}" class="btn btn-primary">Demande d'information</a>
                </div>
            </div>
        @endforelse
        <p class="small text-muted"><i class="fas fa-circle-info me-1" aria-hidden="true"></i>Une erreur sur une attestation (montant, catégorie, nom) ? Faites une <a href="{{ route('user.messages.create', ['sujet' => 'Attestation']) }}">demande d'information</a> au club.</p>
    </div>
</section>
@endsection
