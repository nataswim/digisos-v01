{{-- Encadré « réservé aux familles des nageurs engagés ». Variable : $quoi (ce qui est masqué) --}}
<div class="alert alert-info d-flex align-items-start gap-2 mb-0" role="note">
    <i class="fas fa-lock mt-1" aria-hidden="true"></i>
    <div>
        {{ $quoi }} : informations réservées aux familles des nageurs engagés et à l'encadrement.
        @guest
            <a href="{{ route('login') }}" class="alert-link">Connectez-vous</a> pour les consulter si l'un de vos nageurs est convoqué.
        @endguest
    </div>
</div>
