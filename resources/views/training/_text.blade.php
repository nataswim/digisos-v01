{{--
    Description ou posture d'un exercice : bloc repliable sur fond clair, une puce par paragraphe.
    Variables : $title, $text, $kind ('desc' | 'tips'), $open (déplié d'office, facultatif)
--}}
@php $lignes = \App\Models\TrainingExercise::lines($text); @endphp
@if ($lignes)
    <details class="training-more training-more--{{ $kind }}" @if (! empty($open)) open @endif>
        <summary><span><i class="fas {{ $kind === 'tips' ? 'fa-person-rays' : 'fa-circle-info' }} me-2" aria-hidden="true"></i>{{ $title }}</span></summary>
        <ul class="training-more-list">
            @foreach ($lignes as $ligne)<li>{{ $ligne }}</li>@endforeach
        </ul>
    </details>
    @once
        @push('styles')
        <style>
            .training-more { border-radius: 10px; margin-bottom: .6rem; border: 1px solid transparent; }
            .training-more--desc { background: #EEF6FB; border-color: #d3e6f2; }
            .training-more--tips { background: #FDF5E4; border-color: #f2dfb8; }
            .training-more summary { list-style: none; cursor: pointer; padding: .7rem .9rem; font-weight: 700; color: #12344d; display: flex; align-items: center; justify-content: space-between; gap: .5rem; }
            .training-more summary::-webkit-details-marker { display: none; }
            .training-more summary::after { content: "\f078"; font-family: "Font Awesome 6 Free"; font-weight: 900; transition: transform .2s; color: #efa425; }
            .training-more[open] summary::after { transform: rotate(180deg); }
            .training-more--desc summary i { color: #2f80b8; }
            .training-more--tips summary i { color: #c9861a; }
            .training-more-list { margin: 0; padding: 0 .9rem .8rem 2.1rem; }
            .training-more-list li { margin-bottom: .3rem; }
            .training-more--desc .training-more-list li::marker { color: #2f80b8; }
            .training-more--tips .training-more-list li::marker { color: #c9861a; }
        </style>
        @endpush
    @endonce
@endif
