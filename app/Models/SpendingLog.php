<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Journal des dépenses : création, modification, validation, refus, paiement, justificatifs (ajout, ouverture, retrait), suppression. */
class SpendingLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['spending_id', 'user_id', 'action', 'details'];

    public const ACTIONS = [
        'create' => 'Ajout', 'update' => 'Modification', 'validate' => 'Validation', 'refuse' => 'Refus', 'pay' => 'Payée',
        'unpay' => 'Paiement annulé', 'reopen' => 'Remise à valider', 'file_add' => 'Justificatif ajouté', 'file_open' => 'Justificatif ouvert',
        'file_delete' => 'Justificatif retiré', 'delete' => 'Suppression',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function add(?Spending $s, string $action, ?string $details = null, ?int $spendingId = null): void
    {
        static::create(['spending_id' => $s?->id ?? $spendingId, 'user_id' => auth()->id(), 'action' => $action, 'details' => $details ? mb_substr($details, 0, 500) : null]);
    }
}
