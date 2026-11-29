<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Compte autorisé à consulter l'espace comité directeur (accès donné par un administrateur). */
class CommitteeMember extends Model
{
    public const FUNCTIONS = [
        'president' => 'Président·e',
        'vice_president' => 'Vice-président·e',
        'tresorier' => 'Trésorier·e',
        'tresorier_adjoint' => 'Trésorier·e adjoint·e',
        'secretaire' => 'Secrétaire',
        'secretaire_adjoint' => 'Secrétaire adjoint·e',
        'membre' => 'Membre du comité directeur',
    ];

    protected $fillable = ['user_id', 'function', 'granted_by'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function grantor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function getFunctionLabelAttribute(): string
    {
        return self::FUNCTIONS[$this->function] ?? $this->function;
    }
}
