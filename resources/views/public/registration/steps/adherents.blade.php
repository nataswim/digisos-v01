@php
    $rows = old('s') ?? $r->swimmers->map(fn ($s) => $s->only(['id', 'last_name', 'first_name', 'birth_name', 'birth_place', 'sex', 'nationality', 'situation']) + ['birth_date' => $s->birth_date?->toDateString()])->values()->all();
    if (empty($rows)) { $rows = [['situation' => 'nouveau', 'nationality' => 'Française']]; }
@endphp
<p class="rg-help">Une famille peut inscrire plusieurs personnes dans le même dossier (jusqu'à {{ \App\Http\Controllers\PublicRegistrationController::MAX_SWIMMERS }}). Merci d'écrire lisiblement : le NOM sera mis en majuscules.</p>
<form method="POST" action="{{ route('registration.save', [$r->token, 'adherents']) }}" data-rg-swimmers>
    @csrf
    <div data-rg-list>
        @foreach ($rows as $i => $row)
            @include('public.registration.steps._swimmer', ['i' => $i, 'row' => $row])
        @endforeach
    </div>
    <template data-rg-template>@include('public.registration.steps._swimmer', ['i' => '__I__', 'row' => ['situation' => 'nouveau', 'nationality' => 'Française']])</template>
    <button type="button" class="btn btn-outline-dark" data-rg-add>+ Ajouter un adhérent</button>
    <div class="rg-actions">
        <a href="{{ route('registration.show', $r->token) }}" class="btn btn-outline-secondary">Récapitulatif</a>
        <button class="btn btn-rg">Enregistrer et continuer</button>
    </div>
</form>
@push('scripts')
<script>
    (() => {
        const form = document.querySelector('[data-rg-swimmers]');
        if (!form) return;
        const list = form.querySelector('[data-rg-list]');
        const tpl = form.querySelector('[data-rg-template]');
        let n = list.children.length;
        form.querySelector('[data-rg-add]').addEventListener('click', () => {
            if (list.children.length >= {{ \App\Http\Controllers\PublicRegistrationController::MAX_SWIMMERS }}) return;
            list.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__I__', n++));
            list.lastElementChild.querySelector('input').focus();
        });
    })();
</script>
@endpush
