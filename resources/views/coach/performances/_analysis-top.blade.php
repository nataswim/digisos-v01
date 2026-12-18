{{-- Classement simple (analyse de la saison). Variables : $rows (swimmer + valeurs), $cols [[libellé, clé, principal]], $link --}}
@if ($rows->isEmpty())
    <p class="text-muted mb-0">Aucune course cette saison.</p>
@else
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th scope="col">#</th><th scope="col">Nageur</th>@foreach ($cols as [$label])<th scope="col" class="text-end">{{ $label }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($rows->take(15) as $i => $r)
                <tr><td class="text-muted">{{ $i + 1 }}</td><td>{!! $link($r['swimmer']) !!}</td>
                    @foreach ($cols as [$label, $key, $main])<td class="text-end {{ $main ? 'fw-bold' : '' }}">{{ $r[$key] }}</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table></div>
    @if ($rows->count() > 15)
        <details class="mt-2"><summary class="small">Voir les {{ $rows->count() - 15 }} autres</summary>
            <table class="table table-sm mb-0"><tbody>
                @foreach ($rows->slice(15)->values() as $i => $r)
                    <tr><td class="text-muted">{{ $i + 16 }}</td><td>{!! $link($r['swimmer']) !!}</td>@foreach ($cols as [$label, $key])<td class="text-end">{{ $r[$key] }}</td>@endforeach</tr>
                @endforeach
            </tbody></table>
        </details>
    @endif
@endif
