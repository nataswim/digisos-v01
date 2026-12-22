<?php

namespace App\Services\WebPush;

use App\Models\AppNotification;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Envoi des notifications de l'application (Web Push, Android et iPhone) aux téléphones abonnés.
 * Ne lève jamais d'exception : une notification qui échoue ne doit pas bloquer l'action du site.
 */
class WebPush
{
    /** Types de notifications, réglables par chaque compte. */
    public const TYPES = [
        'messages' => 'Nouveaux messages',
        'convocations' => 'Convocations et rappels de compétition',
        'seances' => 'Séances : rappel la veille et nouvelles séances du coach',
        'horaires' => 'Séance annulée ou changement d\'horaire',
        'club' => 'Actualités et informations du club',
    ];

    public function isConfigured(): bool
    {
        return (bool) (config('services.webpush.public_key') && config('services.webpush.private_key'));
    }

    public function publicKey(): ?string
    {
        return config('services.webpush.public_key');
    }

    /** Types que les téléphones sans compte peuvent recevoir (envois « à tous ») */
    public const GUEST_TYPES = ['club'];

    /**
     * Envoie à des comptes, en respectant leur choix pour ce type. La notification est aussi copiée dans
     * « Mes notifications » de chaque compte actif visé (types AppNotification::INBOX_TYPES), même sans téléphone abonné.
     *
     * @param  iterable<User>|User  $users
     * @param  array{title: string, body?: string, url?: string, tag?: string}  $message
     * @param  bool  $guests  envoyer aussi aux téléphones sans compte (types GUEST_TYPES seulement)
     * @return array{recipients: int, devices: int, sent: int, failed: int, inbox: int, guests: int}
     */
    public function toUsers(iterable|User $users, string $type, array $message, bool $guests = false, ?int $broadcastId = null): array
    {
        $active = collect($users instanceof User ? [$users] : $users)
            ->filter(fn ($u) => $u instanceof User && $u->status === 'active')
            ->unique('id');

        $inbox = 0;
        try {
            $inbox = AppNotification::record($active, $type, $message, $broadcastId);
        } catch (\Throwable $e) {
            Log::warning('Notification : copie dans « Mes notifications » impossible', ['error' => $e->getMessage()]);
        }

        $wanted = $active->filter(fn (User $u) => $u->wantsPush($type));
        $subscriptions = PushSubscription::whereIn('user_id', $wanted->pluck('id'))->get();
        $guestCount = 0;
        if ($guests && in_array($type, self::GUEST_TYPES, true)) {
            $guestSubs = PushSubscription::whereNull('user_id')->get();
            $guestCount = $guestSubs->count();
            $subscriptions = $subscriptions->concat($guestSubs);
        }

        $sent = $this->send($subscriptions, $message);

        return [
            'recipients' => $subscriptions->pluck('user_id')->filter()->unique()->count(),
            'devices' => $subscriptions->count(),
            'sent' => $sent,
            'failed' => max(0, $subscriptions->count() - $sent),
            'inbox' => $inbox,
            'guests' => $guestCount,
        ];
    }

    /**
     * @param  Collection<int, PushSubscription>  $subscriptions
     * @return int nombre de téléphones atteints
     */
    public function send(Collection $subscriptions, array $message): int
    {
        if (! $this->isConfigured() || $subscriptions->isEmpty()) {
            return 0;
        }

        $payload = json_encode(array_filter([
            'title' => mb_substr($message['title'] ?? 'CNBB', 0, 80),
            'body' => mb_substr($message['body'] ?? '', 0, 240),
            'url' => $message['url'] ?? url('/'),
            'tag' => $message['tag'] ?? null,
        ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $public = config('services.webpush.public_key');
        $private = config('services.webpush.private_key');
        $subject = config('services.webpush.subject') ?: config('app.url');
        $sent = 0;

        foreach ($subscriptions->chunk(20) as $chunk) {
            $requests = [];
            foreach ($chunk as $sub) {
                try {
                    $requests[$sub->id] = [
                        'body' => WebPushCrypto::encrypt($payload, $sub->public_key, $sub->auth_token),
                        'auth' => WebPushCrypto::vapidHeader($sub->endpoint, $public, $private, $subject),
                        'sub' => $sub,
                    ];
                } catch (\Throwable $e) {
                    Log::warning('Notification : abonnement illisible, supprimé', ['subscription' => $sub->id, 'error' => $e->getMessage()]);
                    $sub->delete();
                }
            }

            try {
                $responses = Http::pool(function (Pool $pool) use ($requests) {
                    foreach ($requests as $id => $r) {
                        $pool->as((string) $id)->timeout(10)->withHeaders([
                            'Authorization' => $r['auth'],
                            'TTL' => '86400',
                            'Urgency' => 'normal',
                            'Content-Encoding' => 'aes128gcm',
                        ])->withBody($r['body'], 'application/octet-stream')->post($r['sub']->endpoint);
                    }
                });
            } catch (\Throwable $e) {
                Log::warning('Notification : envoi impossible', ['error' => $e->getMessage()]);

                continue;
            }

            foreach ($requests as $id => $r) {
                $response = $responses[(string) $id] ?? null;
                if ($response instanceof \Illuminate\Http\Client\Response && $response->successful()) {
                    $sent++;
                    $r['sub']->forceFill(['last_success_at' => now()])->save();
                } elseif ($response instanceof \Illuminate\Http\Client\Response && in_array($response->status(), [404, 410], true)) {
                    // Le téléphone s'est désabonné ou l'application a été supprimée.
                    $r['sub']->delete();
                } else {
                    Log::info('Notification non remise', ['subscription' => $id, 'status' => $response instanceof \Illuminate\Http\Client\Response ? $response->status() : 'erreur réseau']);
                }
            }
        }

        return $sent;
    }
}
