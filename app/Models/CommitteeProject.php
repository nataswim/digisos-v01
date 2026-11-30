<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** Projet du club géré par le comité (ex. : meeting) : phases, tâches, planning des bénévoles. */
class CommitteeProject extends Model
{
    public const STATUSES = ['preparation' => 'En préparation', 'en_cours' => 'En cours', 'termine' => 'Terminé'];

    protected $fillable = ['title', 'event_date', 'description', 'status', 'created_by'];

    protected $casts = ['event_date' => 'date'];

    public function phases(): HasMany
    {
        return $this->hasMany(CommitteeProjectPhase::class)->orderBy('sort_order')->orderBy('id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(CommitteeProjectTask::class)->orderBy('number')->orderBy('id');
    }

    public function slots(): HasMany
    {
        return $this->hasMany(CommitteeProjectSlot::class)->orderBy('number')->orderBy('id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Avancement : tâches terminées / tâches hors annulées. */
    public static function progressOf(iterable $tasks): array
    {
        $tasks = collect($tasks)->where('status', '!=', 'annule');
        $done = $tasks->where('status', 'termine')->count();

        return [
            'total' => $tasks->count(), 'done' => $done,
            'doing' => $tasks->where('status', 'en_cours')->count(), 'todo' => $tasks->where('status', 'a_faire')->count(),
            'percent' => $tasks->count() ? (int) round($done / $tasks->count() * 100) : 0,
        ];
    }

    /**
     * Copie pour l'année suivante : phases, tâches (statut « À faire », dates, « fait le / par » et commentaires vidés,
     * notes complémentaires conservées) et créneaux bénévoles (affectations vidées).
     */
    public function duplicate(int $userId): self
    {
        return DB::transaction(function () use ($userId) {
            $copy = self::create([
                'title' => self::nextTitle($this->title), 'event_date' => null, 'description' => $this->description,
                'status' => 'preparation', 'created_by' => $userId,
            ]);
            $phaseMap = [];
            foreach ($this->phases as $phase) {
                $phaseMap[$phase->id] = $copy->phases()->create($phase->only(['title', 'description', 'sort_order']))->id;
            }
            foreach ($this->tasks as $t) {
                $copy->tasks()->create($t->only(['number', 'category', 'description', 'priority', 'responsible_user_id', 'responsible_name', 'people_needed', 'helpers', 'notes'])
                    + ['committee_project_phase_id' => $phaseMap[$t->committee_project_phase_id] ?? null, 'status' => 'a_faire']);
            }
            foreach ($this->slots as $s) {
                $copy->slots()->create($s->only(['number', 'day', 'schedule', 'task', 'required', 'min_count', 'remarks']));
            }

            return $copy;
        });
    }

    /** « Meeting 2026 » → « Meeting 2027 » ; sinon « … (copie) ». */
    public static function nextTitle(string $title): string
    {
        if (preg_match('/\b(20\d{2})\b(?!.*\b20\d{2}\b)/', $title, $m)) {
            return preg_replace('/\b' . $m[1] . '\b(?!.*\b20\d{2}\b)/', (string) ((int) $m[1] + 1), $title);
        }

        return $title . ' (copie)';
    }
}
