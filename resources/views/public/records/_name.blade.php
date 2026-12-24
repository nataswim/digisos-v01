{{-- « NOM Prénom (2009) » → NOM en gras (style European Aquatics). Variable : $name --}}
@php $m = preg_match('/^((?:[A-ZÀ-ÖØ-Þ][A-ZÀ-ÖØ-Þ\'’\-]+\s?)+)\s+(.+)$/u', (string) $name, $p) ? $p : null; @endphp
@if ($m)<strong>{{ trim($m[1]) }}</strong> {{ $m[2] }}@else{{ $name }}@endif
