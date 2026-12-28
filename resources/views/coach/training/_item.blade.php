{{-- Exercice d'une séance PPG / maison (formulaire). Variables : $i (clé), $item (array), $exercises --}}
@php $n = "content[items][{$i}]"; $id = "it{$i}"; $current = $exercises->firstWhere('id', $item['exercise_id'] ?? null); @endphp
<div class="card border-0 shadow-sm mb-3" data-item>
    <div class="card-body">
        <div class="d-flex flex-wrap gap-3 align-items-start">
            <img src="{{ $current?->image }}" alt="" class="tr-item-thumb" data-thumb @if (! $current?->image) hidden @endif>
            @php
                $parCategorie = $exercises->groupBy(fn ($e) => \App\Models\VideoExercise::groupOf($e));
                $cat = $current ? \App\Models\VideoExercise::groupOf($current) : null;
            @endphp
            <div class="flex-grow-1 row g-2" style="min-width: 260px">
                <div class="col-sm-5">
                    <label class="form-label small mb-0 fw-semibold" for="{{ $id }}-cat">1. Catégorie</label>
                    <select id="{{ $id }}-cat" class="form-select" data-exercise-cat>
                        <option value="">Choisir une catégorie…</option>
                        <optgroup label="Mes exercices">
                            @foreach ($parCategorie as $categorie => $liste)
                                <option value="{{ $categorie }}" @selected($cat === $categorie)>{{ $categorie }} ({{ $liste->count() }})</option>
                            @endforeach
                        </optgroup>
                        @if (($videoGroups ?? collect())->isNotEmpty())
                            <optgroup label="Bibliothèque vidéos">
                                @if ($videoSwim ?? 0)<option value="video:nageurs">★ Spécial nageurs ({{ $videoSwim }})</option>@endif
                                @foreach (\App\Models\VideoExercise::FOLDERS as $k => $label)
                                    @if ($videoGroups[$k] ?? 0)<option value="video:{{ $k }}">Vidéos · {{ $label }} ({{ $videoGroups[$k] }})</option>@endif
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                </div>
                <div class="col-sm-7">
                    <label class="form-label small mb-0 fw-semibold" for="{{ $id }}-ex">2. Exercice</label>
                    <select id="{{ $id }}-ex" name="{{ $n }}[exercise_id]" class="form-select" data-exercise @disabled(! $cat)>
                        <option value="">{{ $cat ? 'Choisir un exercice…' : "Choisissez d'abord une catégorie" }}</option>
                        @foreach ($cat ? $parCategorie[$cat] : [] as $exercise)
                            <option value="{{ $exercise->id }}" data-image="{{ $exercise->image }}" @selected(($item['exercise_id'] ?? null) == $exercise->id)>{{ $exercise->name }}{{ $exercise->level ? ' · niv. ' . $exercise->level : '' }}</option>
                        @endforeach
                    </select>
                    <input type="search" class="form-control form-control-sm mt-1" placeholder="Filtrer la liste…" aria-label="Filtrer la liste des exercices" data-exercise-filter hidden>
                    <a href="{{ $current ? route('coach.exercises.show', $current) : '#' }}" target="_blank" rel="noopener" class="small" data-exercise-link @if (! $current) hidden @endif><i class="fas fa-eye me-1" aria-hidden="true"></i>Voir la fiche de l'exercice<span class="visually-hidden"> (nouvel onglet)</span></a>
                </div>
            </div>
            <div class="d-flex gap-1 ms-auto">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-move="-1" title="Monter"><i class="fas fa-arrow-up" aria-hidden="true"></i><span class="visually-hidden">Monter l'exercice</span></button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-move="1" title="Descendre"><i class="fas fa-arrow-down" aria-hidden="true"></i><span class="visually-hidden">Descendre l'exercice</span></button>
                <button type="button" class="btn btn-sm btn-outline-danger" data-remove-item title="Retirer"><i class="fas fa-trash" aria-hidden="true"></i><span class="visually-hidden">Retirer l'exercice</span></button>
            </div>
        </div>
        <div class="row g-2 mt-1">
            <div class="col-4 col-md-2">
                <label class="form-label small mb-0" for="{{ $id }}-sets">Séries</label>
                <input type="number" id="{{ $id }}-sets" name="{{ $n }}[sets]" min="1" max="50" class="form-control form-control-sm" value="{{ $item['sets'] ?? 3 }}" data-calc>
            </div>
            <div class="col-4 col-md-2">
                <label class="form-label small mb-0" for="{{ $id }}-reps">Répétitions</label>
                <input type="number" id="{{ $id }}-reps" name="{{ $n }}[reps]" min="0" max="1000" class="form-control form-control-sm" value="{{ $item['reps'] ?? '' }}" data-calc>
            </div>
            <div class="col-4 col-md-2">
                <label class="form-label small mb-0" for="{{ $id }}-dur">ou durée (s)</label>
                <input type="number" id="{{ $id }}-dur" name="{{ $n }}[duration]" min="0" max="3600" step="5" class="form-control form-control-sm" value="{{ $item['duration'] ?? '' }}" data-calc>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-0" for="{{ $id }}-rs">Repos entre séries (s)</label>
                <input type="number" id="{{ $id }}-rs" name="{{ $n }}[rest_sets]" min="0" max="1800" step="5" class="form-control form-control-sm" value="{{ $item['rest_sets'] ?? '' }}" data-calc>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-0" for="{{ $id }}-ra">Repos après l'exercice (s)</label>
                <input type="number" id="{{ $id }}-ra" name="{{ $n }}[rest_after]" min="0" max="1800" step="5" class="form-control form-control-sm" value="{{ $item['rest_after'] ?? '' }}" data-calc>
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-0" for="{{ $id }}-load">Charge</label>
                <input type="text" id="{{ $id }}-load" name="{{ $n }}[load]" maxlength="100" class="form-control form-control-sm" value="{{ $item['load'] ?? '' }}" placeholder="Poids du corps, élastique moyen, 2 kg…">
            </div>
            <div class="col-md-8">
                <label class="form-label small mb-0" for="{{ $id }}-note">Consigne pour cette séance</label>
                <input type="text" id="{{ $id }}-note" name="{{ $n }}[note]" maxlength="255" class="form-control form-control-sm" value="{{ $item['note'] ?? '' }}" placeholder="Objectif, variante, point d'attention…">
            </div>
        </div>
    </div>
</div>
