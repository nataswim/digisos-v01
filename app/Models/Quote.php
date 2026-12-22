<?php

namespace App\Models;

use App\Http\Controllers\Committee\SpendingController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Devis reçu par le club.
 * Statuts : à décider → accepté / refusé (motif). Un devis à décider dont la date de validité est passée est « expiré ».
 * Accepter ou refuser : président·e, trésorier·e, trésorier·e adjoint·e ou admin. Un devis accepté peut devenir une dépense.
 */
class Quote extends Model
{
    public const KIND = 'quote';

    public const STATUSES = [
        'a_decider' => ['À décider', 'warning'],
        'accepte' => ['Accepté', 'success'],
        'refuse' => ['Refusé', 'danger'],
    ];

    protected $fillable = ['date', 'label', 'supplier', 'need', 'amount_cents', 'spending_category_id', 'valid_until', 'competition_id',
        'committee_project_id', 'notes', 'status', 'decided_by', 'decided_at', 'refusal_reason', 'spending_id', 'created_by', 'updated_by'];

    protected $casts = ['date' => 'date', 'valid_until' => 'date', 'decided_at' => 'datetime', 'amount_cents' => 'integer'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(SpendingCategory::class, 'spending_category_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(TreasuryFile::class, 'subject_id')->where('subject_type', self::KIND)->orderBy('id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(TreasuryLog::class, 'subject_id')->where('subject_type', self::KIND)->latest('id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function spending(): BelongsTo
    {
        return $this->belongsTo(Spending::class);
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(CommitteeProject::class, 'committee_project_id');
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->status === 'a_decider' && $this->valid_until && $this->valid_until->lt(today());
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->is_expired ? 'Expiré' : (self::STATUSES[$this->status][0] ?? $this->status);
    }

    public function getStatusColorAttribute(): string
    {
        return $this->is_expired ? 'secondary' : (self::STATUSES[$this->status][1] ?? 'secondary');
    }

    public function canEdit(User $user): bool
    {
        return $user->hasRole('admin') || ($this->created_by === $user->id && $this->status === 'a_decider');
    }

    /** Accepter ou refuser : bureau (président·e, trésorier·e, adjoint·e) ou admin. */
    public static function canDecide(User $user): bool
    {
        return $user->hasRole('admin') || in_array($user->committeeMembership?->function, SpendingController::BUDGET_FUNCTIONS, true);
    }
}
