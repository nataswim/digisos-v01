<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Budget d'une catégorie de dépenses pour une saison (2026-2027), en centimes. */
class SpendingBudget extends Model
{
    protected $fillable = ['season', 'spending_category_id', 'amount_cents'];

    protected $casts = ['amount_cents' => 'integer'];
}
