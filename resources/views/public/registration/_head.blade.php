{{-- En-tête commun du dossier en ligne. Variables : $title, $lead (facultatif) --}}
<x-public.hero class="cd-hero" :video="false" :title="$title" eyebrow="Inscription au CNBB · saison {{ $season ?? ($r->season ?? '') }}" icon="fa-water" :lead="$lead ?? null" />
