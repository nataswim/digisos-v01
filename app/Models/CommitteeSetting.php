<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Textes du comité modifiables (ex. : charte du bénévole). */
class CommitteeSetting extends Model
{
    protected $fillable = ['key', 'value', 'updated_by'];

    public static function get(string $key): ?string
    {
        return self::where('key', $key)->value('value');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
