<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un téléphone (ou navigateur) abonné aux notifications pour un compte. */
class PushSubscription extends Model
{
    protected $fillable = ['user_id', 'endpoint', 'endpoint_hash', 'public_key', 'auth_token', 'device', 'last_success_at'];

    protected $casts = ['last_success_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function hashFor(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }

    /** « iPhone », « Android », « Ordinateur » d'après le navigateur. */
    public static function deviceFrom(?string $userAgent): string
    {
        $ua = (string) $userAgent;

        return match (true) {
            (bool) preg_match('/iPhone|iPad|iPod/i', $ua) => 'iPhone / iPad',
            (bool) preg_match('/Android/i', $ua) => 'Android',
            default => 'Ordinateur',
        };
    }
}
