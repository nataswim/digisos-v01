<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Notification envoyée à la main (séance annulée, changement d'horaire, info du club) : à tous, à des groupes ou à des comptes choisis. */
class PushBroadcast extends Model
{
    protected $fillable = ['user_id', 'category', 'title', 'body', 'url', 'group_ids', 'user_ids', 'recipients', 'devices', 'sent', 'failed', 'guests'];

    protected $casts = ['group_ids' => 'array', 'user_ids' => 'array'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
