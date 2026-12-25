{{-- Bloc d'un adhérent. Variables : $i, $row --}}
<fieldset class="rg-card">
    <legend class="h6 fw-bold mb-3" style="color:#12344d">Adhérent{{ is_numeric($i) ? ' ' . ($i + 1) : '' }}</legend>
    @if (! empty($row['id']))<input type="hidden" name="s[{{ $i }}][id]" value="{{ $row['id'] }}">@endif
    <div class="row g-2">
        <div class="col-md-4"><label class="form-label" for="s{{ $i }}-ln">NOM</label><input id="s{{ $i }}-ln" name="s[{{ $i }}][last_name]" class="form-control" value="{{ $row['last_name'] ?? '' }}" maxlength="100" autocomplete="family-name"></div>
        <div class="col-md-4"><label class="form-label" for="s{{ $i }}-fn">Prénom</label><input id="s{{ $i }}-fn" name="s[{{ $i }}][first_name]" class="form-control" value="{{ $row['first_name'] ?? '' }}" maxlength="100" autocomplete="given-name"></div>
        <div class="col-md-4"><label class="form-label" for="s{{ $i }}-bn">Nom de naissance <span class="rg-help">(si différent)</span></label><input id="s{{ $i }}-bn" name="s[{{ $i }}][birth_name]" class="form-control" value="{{ $row['birth_name'] ?? '' }}" maxlength="100"></div>
        <div class="col-md-3"><label class="form-label" for="s{{ $i }}-bd">Né(e) le</label><input type="date" id="s{{ $i }}-bd" name="s[{{ $i }}][birth_date]" class="form-control" value="{{ $row['birth_date'] ?? '' }}"></div>
        <div class="col-md-3"><label class="form-label" for="s{{ $i }}-bp">à (lieu de naissance)</label><input id="s{{ $i }}-bp" name="s[{{ $i }}][birth_place]" class="form-control" value="{{ $row['birth_place'] ?? '' }}" maxlength="120"></div>
        <div class="col-md-3"><label class="form-label" for="s{{ $i }}-na">Nationalité</label><input id="s{{ $i }}-na" name="s[{{ $i }}][nationality]" class="form-control" value="{{ $row['nationality'] ?? '' }}" maxlength="60"></div>
        <div class="col-md-3">
            <span class="form-label d-block">Sexe</span>
            <div class="rg-choice">
                @foreach (['F' => 'F', 'M' => 'M'] as $k => $l)
                    <label><input type="radio" name="s[{{ $i }}][sex]" value="{{ $k }}" @checked(($row['sex'] ?? null) === $k)>{{ $l }}</label>
                @endforeach
            </div>
        </div>
        <div class="col-12">
            <span class="form-label d-block">Situation</span>
            <div class="rg-choice">
                @foreach (['nouveau' => 'Nouvel(le) adhérent(e) (joindre une photo)', 'renouvellement' => 'Renouvellement', 'retour' => 'Retour après une pause'] as $k => $l)
                    <label><input type="radio" name="s[{{ $i }}][situation]" value="{{ $k }}" @checked(($row['situation'] ?? 'nouveau') === $k)>{{ $l }}</label>
                @endforeach
            </div>
        </div>
        @if (! empty($row['id']))
            <div class="col-12"><label class="small text-danger"><input type="checkbox" name="s[{{ $i }}][remove]" value="1" class="me-1">Retirer cet adhérent du dossier</label></div>
        @endif
    </div>
</fieldset>
