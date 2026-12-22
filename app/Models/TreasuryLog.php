<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Journal des recettes et des devis. */
class TreasuryLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['subject_type', 'subject_id', 'user_id', 'action', 'details'];

    public const ACTIONS = [
        'create' => 'Ajout', 'update' => 'Modification', 'cash' => 'Encaissée', 'uncash' => 'Encaissement annulé',
        'cancel' => 'Annulée', 'restore' => 'Rétablie', 'accept' => 'Accepté', 'refuse' => 'Refusé', 'reopen' => 'Remis à décider',
        'convert' => 'Transformé en dépense', 'file_add' => 'Justificatif ajouté', 'file_open' => 'Justificatif ouvert',
        'file_delete' => 'Justificatif retiré', 'delete' => 'Suppression',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function add(string $type, ?int $id, string $action, ?string $details = null): void
    {
        static::create(['subject_type' => $type, 'subject_id' => $id, 'user_id' => auth()->id(), 'action' => $action,
            'details' => $details ? mb_substr($details, 0, 500) : null]);
    }
}
