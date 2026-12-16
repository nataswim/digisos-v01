<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Type de dépense (facture fournisseur, achat, note de frais…), modifiable par l'admin. */
class SpendingType extends Model
{
    protected $fillable = ['name', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];

    public function scopeOrdered($q)
    {
        return $q->orderBy('sort_order')->orderBy('name');
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }
}
