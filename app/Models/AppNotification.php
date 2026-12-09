<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * « Mes notifications » (cloche de l'espace connecté) : copie des notifications envoyées à un compte,
 * qu'il ait l'application ou non. Les nouveaux messages et les rappels de séance n'y sont pas copiés
 * (la messagerie a sa propre pastille, les rappels du soir ne servent que la veille).
 */
class AppNotification extends Model
{
    /** Types copiés dans « Mes notifications » */
    public const INBOX_TYPES = ['convocations', 'horaires', 'club'];

    /** Icône et couleur de chaque type */
    public const LOOK = [
        'convocations' => ['fa-trophy', '#efa525'],
        'horaires' => ['fa-clock', '#d63384'],
        'club' => ['fa-bullhorn', '#2f80b8'],
        'messages' => ['fa-envelope', '#198754'],
        'seances' => ['fa-person-swimming', '#0dcaf0'],
    ];

    protected $fillable = ['user_id', 'push_broadcast_id', 'type', 'title', 'body', 'url', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public static function unreadCountFor(?User $user): int
    {
        return $user ? static::where('user_id', $user->id)->unread()->count() : 0;
    }

    /**
     * Copie une notification dans « Mes notifications » de plusieurs comptes (insertion groupée).
     *
     * @param  Collection<int, User>|iterable<User>  $users
     * @return int nombre de comptes
     */
    public static function record(iterable $users, string $type, array $message, ?int $broadcastId = null): int
    {
        if (! in_array($type, self::INBOX_TYPES, true)) {
            return 0;
        }

        $now = now();
        $rows = collect($users)->filter(fn ($u) => $u instanceof User)->unique('id')
            ->map(fn (User $u) => [
                'user_id' => $u->id,
                'push_broadcast_id' => $broadcastId,
                'type' => $type,
                'title' => mb_substr((string) ($message['title'] ?? 'CNBB'), 0, 80),
                'body' => isset($message['body']) ? mb_substr((string) $message['body'], 0, 240) : null,
                'url' => isset($message['url']) ? mb_substr((string) $message['url'], 0, 500) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ])->values();

        foreach ($rows->chunk(200) as $chunk) {
            static::insert($chunk->all());
        }

        return $rows->count();
    }

    public function icon(): string
    {
        return self::LOOK[$this->type][0] ?? 'fa-bell';
    }

    public function color(): string
    {
        return self::LOOK[$this->type][1] ?? '#6c757d';
    }
}
