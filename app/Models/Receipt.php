<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Recette du club saisie par un membre du comité directeur.
 * Statuts : attendue → encaissée (date et mode) ; ou annulée. Une recette attendue dont la date est passée est « en retard ».
 * L'auteur modifie ou supprime tant qu'elle n'est pas encaissée ; ensuite, l'admin seulement.
 */
class Receipt extends Model
{
    public const KIND = 'receipt';

    public const STATUSES = [
        'attendue' => ['Attendue', 'warning'],
        'encaissee' => ['Encaissée', 'success'],
        'annulee' => ['Annulée', 'secondary'],
    ];

    public const PAYMENT_METHODS = ['virement' => 'Virement', 'cheque' => 'Chèque', 'especes' => 'Espèces', 'carte' => 'Carte bancaire', 'autre' => 'Autre'];

    protected $fillable = ['date', 'label', 'payer', 'amount_cents', 'receipt_category_id', 'payment_method', 'competition_id',
        'committee_project_id', 'notes', 'status', 'cashed_on', 'cashed_by', 'created_by', 'updated_by'];

    protected $casts = ['date' => 'date', 'cashed_on' => 'date', 'amount_cents' => 'integer'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ReceiptCategory::class, 'receipt_category_id');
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

    public function casher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashed_by');
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(CommitteeProject::class, 'committee_project_id');
    }

    public function getIsLateAttribute(): bool
    {
        return $this->status === 'attendue' && $this->date->lt(today());
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->is_late ? 'En retard' : (self::STATUSES[$this->status][0] ?? $this->status);
    }

    public function getStatusColorAttribute(): string
    {
        return $this->is_late ? 'danger' : (self::STATUSES[$this->status][1] ?? 'secondary');
    }

    public function canEdit(User $user): bool
    {
        return $user->hasRole('admin') || ($this->created_by === $user->id && $this->status !== 'encaissee');
    }
}
