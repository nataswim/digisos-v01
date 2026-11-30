<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tâche d'un projet : catégorie, priorité, responsable (membre du comité ou nom libre), date limite, statut… */
class CommitteeProjectTask extends Model
{
    public const PRIORITIES = ['haute' => 'Haute', 'moyenne' => 'Moyenne', 'basse' => 'Basse'];

    public const STATUSES = ['a_faire' => 'À faire', 'en_cours' => 'En cours', 'termine' => 'Terminé', 'annule' => 'Annulé'];

    protected $fillable = ['committee_project_id', 'committee_project_phase_id', 'number', 'category', 'description', 'priority',
        'responsible_user_id', 'responsible_name', 'people_needed', 'helpers', 'due_on', 'status', 'done_on', 'done_by', 'comment', 'notes'];

    protected $casts = ['due_on' => 'date', 'done_on' => 'date', 'people_needed' => 'integer', 'number' => 'integer'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(CommitteeProject::class, 'committee_project_id');
    }

    public function phase(): BelongsTo
    {
        return $this->belongsTo(CommitteeProjectPhase::class, 'committee_project_phase_id');
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function getResponsibleLabelAttribute(): ?string
    {
        return $this->responsibleUser?->display_name ?? $this->responsible_name;
    }

    public function isLate(): bool
    {
        return $this->due_on && $this->due_on->lt(today()) && in_array($this->status, ['a_faire', 'en_cours'], true);
    }
}
