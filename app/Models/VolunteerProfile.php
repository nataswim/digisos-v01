<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fiche du bénévole (membre du comité) : rôle, missions, actions et interventions, responsabilités,
 * disponibilités et compétences. Le comité définit le cadre ; le bénévole complète et valide sa fiche.
 */
class VolunteerProfile extends Model
{
    /** Champs du cadre : les modifier demande une nouvelle validation par le bénévole. */
    public const FRAME = ['role', 'mission_type_ids', 'missions', 'actions', 'responsibilities'];

    protected $fillable = ['user_id', 'role', 'mission_type_ids', 'missions', 'actions', 'responsibilities', 'availability', 'skills',
        'content_updated_at', 'validated_at', 'updated_by'];

    protected $casts = ['mission_type_ids' => 'array', 'content_updated_at' => 'datetime', 'validated_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function missionTypes()
    {
        return CommitteeMissionType::whereIn('id', $this->mission_type_ids ?? [])->orderBy('sort_order')->get();
    }

    /** validated | to_validate | empty */
    public function state(): string
    {
        if (! $this->role && ! $this->missions && empty($this->mission_type_ids) && ! $this->responsibilities) {
            return 'empty';
        }

        return $this->validated_at && (! $this->content_updated_at || $this->validated_at->gte($this->content_updated_at)) ? 'validated' : 'to_validate';
    }

    public const STATES = ['validated' => 'Validée par le bénévole', 'to_validate' => 'À valider par le bénévole', 'empty' => 'À compléter par le comité'];
}
