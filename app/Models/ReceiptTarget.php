<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Objectif de recettes par catégorie et par saison. */
class ReceiptTarget extends Model
{
    protected $fillable = ['season', 'receipt_category_id', 'amount_cents'];

    protected $casts = ['amount_cents' => 'integer'];
}
