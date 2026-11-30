<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Échéance administrative (dossier de subvention, affiliation, assurance, AG…), avec rappel affiché X jours avant. */
class CommitteeDeadline extends Model
{
    protected $fillable = ['title', 'due_on', 'details', 'responsible_id', 'remind_days', 'done_at', 'created_by'];

    protected $casts = ['due_on' => 'date', 'done_at' => 'datetime', 'remind_days' => 'integer'];

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    public function scopePending(Builder $q): Builder
    {
        return $q->whereNull('done_at');
    }

    /** late | soon | later | done */
    public function state(): string
    {
        if ($this->done_at) {
            return 'done';
        }
        if ($this->due_on->lt(today())) {
            return 'late';
        }

        return $this->due_on->lte(today()->addDays($this->remind_days)) ? 'soon' : 'later';
    }

    public const STATES = ['late' => 'Dépassée', 'soon' => 'Bientôt', 'later' => 'À venir', 'done' => 'Faite'];
}
