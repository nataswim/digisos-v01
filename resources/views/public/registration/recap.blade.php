@extends('layouts.public')

@section('title', "Récapitulatif — pré-inscription " . $r->reference)

@section('content')
@php use App\Models\Membership as M; use App\Support\Registration as R; @endphp
@include('public.registration._head', ['title' => "Ma pré-inscription · " . $r->reference, 'season' => $r->season])

<div class="rg cd-data">
    <div class="container-lg py-4">
        @if ($r->isEditable())@include('public.registration._steps', ['step' => null])@endif

        <div class="rg-total mb-3 d-flex flex-wrap gap-3 align-items-center">
            <span class="me-auto">Statut : <strong>{{ $r->status_label }}</strong>@if ($r->submitted_at) · envoyé le {{ $r->submitted_at->format('d/m/Y') }}@endif</span>
            @if ($r->submitted_at)
                <a href="{{ route('registration.pdf', $r->token) }}" class="btn btn-warning fw-bold">Télécharger la fiche PDF</a>
            @elseif ($r->isEditable())
                @php $next = collect($done)->except('pieces')->search(false) ?: 'envoi'; @endphp
                <a href="{{ route('registration.step', [$r->token, $next]) }}" class="btn btn-warning fw-bold">Continuer ma pré-inscription</a>
            @endif
        </div>

        <h2 class="rg-title">Adhérents</h2>
        <div class="table-responsive mb-4">
            <table class="table align-middle">
                <thead><tr><th scope="col">Adhérent</th><th scope="col">Situation</th><th scope="col">Pratique</th><th scope="col">Formule</th><th scope="col">Montant</th></tr></thead>
                <tbody>
                    @forelse ($r->swimmers as $s)
                        <tr>
                            <td><strong>{{ $s->last_name }}</strong> {{ $s->first_name }}<br><small>{{ $s->birth_date?->format('d/m/Y') }}</small></td>
                            <td>{{ M::SITUATIONS[$s->situation] ?? '' }}</td>
                            <td>{{ \App\Models\RegistrationSwimmer::PRACTICES[$s->practice] ?? '—' }}</td>
                            <td>{{ $s->category?->label ?? '—' }}</td>
                            <td>{{ M::money($s->amount_cents) }}@if ($s->discount_cents)<br><small>remise −{{ M::money($s->discount_cents) }}</small>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">Aucun adhérent pour l'instant.</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr><th colspan="4">Total</th><th>{{ M::money($total) }} <small class="fw-normal">+ caution 5,00 €</small></th></tr></tfoot>
            </table>
        </div>

        @if ($r->submitted_at)
            <h2 class="rg-title">À déposer au club</h2>
            <ul class="mb-2">@foreach (R::checklist($r) as $item)<li>{{ $item }}</li>@endforeach</ul>
            <p class="mb-4"><strong>Où :</strong> {{ config('club.registration.deposit') }}. Tout dossier incomplet lors de l'inscription sera refusé.</p>
        @endif
        <p class="small text-muted">Gardez le lien de cette page : il donne accès à votre dossier. Une question ? <a href="{{ route('contact') }}">Contactez le club</a>.</p>
    </div>
</div>
@endsection

@include('public.registration._styles')
