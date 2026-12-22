{{-- Champs communs : compétition et projet liés. Variables : $model, $competitions, $projects --}}
<div class="col-sm-6 col-lg-3">
    <label for="competition_id" class="form-label">Compétition liée</label>
    <select id="competition_id" name="competition_id" class="form-select">
        <option value="">—</option>
        @foreach ($competitions as $c)<option value="{{ $c->id }}" @selected((int) old('competition_id', $model->competition_id) === $c->id)>{{ $c->starts_on->format('d/m/y') }} · {{ \Illuminate\Support\Str::limit($c->title, 40) }}</option>@endforeach
    </select>
</div>
<div class="col-sm-6 col-lg-3">
    <label for="committee_project_id" class="form-label">Projet lié</label>
    <select id="committee_project_id" name="committee_project_id" class="form-select">
        <option value="">—</option>
        @foreach ($projects as $p)<option value="{{ $p->id }}" @selected((int) old('committee_project_id', $model->committee_project_id) === $p->id)>{{ \Illuminate\Support\Str::limit($p->title, 40) }}</option>@endforeach
    </select>
</div>
