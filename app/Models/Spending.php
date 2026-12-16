<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Dépense du club saisie par un membre du comité directeur.
 * Statuts : à valider → validée (par un autre membre du comité) → payée ; ou refusée (motif).
 * L'auteur modifie ou supprime tant qu'elle est à valider ou refusée ; ensuite, l'admin seulement.
 */
class Spending extends Model
{
    public const STATUSES = [
        'a_valider' => ['À valider', 'warning'],
        'validee' => ['Validée', 'info'],
        'payee' => ['Payée', 'success'],
        'refusee' => ['Refusée', 'danger'],
    ];

    public const PAYMENT_METHODS = ['virement' => 'Virement', 'cheque' => 'Chèque', 'carte' => 'Carte du club', 'prelevement' => 'Prélèvement', 'especes' => 'Espèces'];

    protected $fillable = ['date', 'label', 'supplier', 'amount_cents', 'spending_type_id', 'spending_category_id', 'payment_method', 'competition_id',
        'committee_project_id', 'notes', 'status', 'validated_by', 'validated_at', 'refusal_reason', 'paid_on', 'paid_by', 'created_by', 'updated_by'];

    protected $casts = ['date' => 'date', 'paid_on' => 'date', 'validated_at' => 'datetime', 'amount_cents' => 'integer'];

    public function type(): BelongsTo
    {
        return $this->belongsTo(SpendingType::class, 'spending_type_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(SpendingCategory::class, 'spending_category_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(SpendingFile::class)->orderBy('id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(SpendingLog::class)->latest('id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(CommitteeProject::class, 'committee_project_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'secondary';
    }

    public static function money(?int $cents): string
    {
        return number_format(($cents ?? 0) / 100, 2, ',', ' ') . ' €';
    }

    /** Saison 2026-2027 d'une date (1er septembre → 31 août). */
    public static function seasonOf(\DateTimeInterface $d): string
    {
        $y = (int) $d->format('Y');

        return (int) $d->format('n') >= 9 ? $y . '-' . ($y + 1) : ($y - 1) . '-' . $y;
    }

    public function canEdit(User $user): bool
    {
        return $user->hasRole('admin') || ($this->created_by === $user->id && in_array($this->status, ['a_valider', 'refusee'], true));
    }

    /** Valider ou refuser : un membre du comité autre que l'auteur (l'admin aussi). */
    public function canReview(User $user): bool
    {
        return $this->status === 'a_valider' && ($user->hasRole('admin') || $this->created_by !== $user->id);
    }
}
