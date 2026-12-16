<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catégorie de dépense (matériel sportif, déplacements…), avec une couleur ; modifiable par l'admin. */
class SpendingCategory extends Model
{
    protected $fillable = ['name', 'color', 'sort_order', 'is_active'];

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
