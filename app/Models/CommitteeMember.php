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

    protected $fillable = ['user_id', 'function', 'hr_access', 'granted_by'];

    protected $casts = ['hr_access' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function grantor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    /** Comptes actifs du comité, dans l'ordre des fonctions puis du nom. */
    public static function activeUsers(): \Illuminate\Support\Collection
    {
        $order = array_flip(array_keys(self::FUNCTIONS));

        return self::with('user')->get()
            ->filter(fn ($m) => $m->user && $m->user->status === 'active')
            ->sortBy(fn ($m) => sprintf('%02d %s', $order[$m->function] ?? 99, $m->user->display_name))
            ->map(function ($m) {
                $m->user->setAttribute('committee_function', $m->function_label);

                return $m->user;
            })->values();
    }

    public function getFunctionLabelAttribute(): string
    {
        return self::FUNCTIONS[$this->function] ?? $this->function;
    }
}
