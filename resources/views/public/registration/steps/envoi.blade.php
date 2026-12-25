@php use App\Models\Membership as M; use App\Models\RegistrationSwimmer as RS; use App\Support\Registration as R; @endphp
<div class="table-responsive mb-3">
    <table class="table align-middle">
        <thead><tr><th scope="col">Adhérent</th><th scope="col">Situation</th><th scope="col">Pratique</th><th scope="col">Formule</th><th scope="col">Montant</th></tr></thead>
        <tbody>
            @foreach ($r->swimmers as $s)
                <tr>
                    <td><strong>{{ $s->last_name }}</strong> {{ $s->first_name }}<br><small>{{ $s->birth_date?->format('d/m/Y') }}</small></td>
                    <td>{{ M::SITUATIONS[$s->situation] ?? '' }}</td>
                    <td>{{ RS::PRACTICES[$s->practice] ?? '—' }}</td>
                    <td>{{ $s->category?->label ?? '—' }}</td>
                    <td>{{ M::money($s->amount_cents) }}@if ($s->discount_cents)<br><small>remise −{{ M::money($s->discount_cents) }}</small>@endif</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr><th colspan="4">Total de la cotisation</th><th>{{ M::money($total) }} <small class="fw-normal">+ caution 5,00 €</small></th></tr></tfoot>
    </table>
</div>

<div class="rg-card">
    <h3>À apporter au club</h3>
    <ul class="mb-2">@foreach (R::checklist($r) as $item)<li>{{ $item }}</li>@endforeach</ul>
    <p class="rg-help mb-0">Les documents de santé (questionnaire, certificat médical, fiche sanitaire) vous sont demandés directement par le club : ils ne se remplissent pas sur le site.</p>
</div>

<form method="POST" action="{{ route('registration.finish', $r->token) }}">
    @csrf
    <div class="rg-actions">
        <a href="{{ route('registration.step', [$r->token, 'pieces']) }}" class="btn btn-outline-secondary">← Retour</a>
        <button class="btn btn-rg">Envoyer ma pré-inscription et télécharger le PDF</button>
    </div>
    <p class="rg-help mt-2">Après le téléchargement : imprimez la fiche, signez-la à la main et déposez-la au club avec le règlement. Votre récapitulatif reste disponible : <a href="{{ route('registration.show', $r->token) }}">voir le récapitulatif</a>.</p>
</form>
