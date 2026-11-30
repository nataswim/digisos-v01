<?php

namespace App\Console\Commands;

use App\Services\WebPush\WebPushCrypto;
use Illuminate\Console\Command;

/** Crée les clés VAPID des notifications, à copier une seule fois dans le .env (ne jamais les changer ensuite). */
class WebPushKeys extends Command
{
    protected $signature = 'cnbb:webpush-keys {--force : Remplacer des clés déjà présentes (tous les téléphones devront se réabonner)}';

    protected $description = 'Créer les clés des notifications de l\'application (VAPID)';

    public function handle(): int
    {
        if (config('services.webpush.public_key') && ! $this->option('force')) {
            $this->warn('Des clés existent déjà dans le .env : ne les changez pas, sinon les téléphones abonnés ne recevront plus rien.');

            return self::SUCCESS;
        }

        $keys = WebPushCrypto::generateKeys();
        $this->info('Ajoutez ces 3 lignes au fichier .env (clé privée : à garder secrète, jamais sur GitHub) :');
        $this->line('');
        $this->line('VAPID_PUBLIC_KEY=' . $keys['public']);
        $this->line('VAPID_PRIVATE_KEY=' . $keys['private']);
        $this->line('VAPID_SUBJECT=' . rtrim((string) config('app.url'), '/'));
        $this->line('');
        $this->info('Puis : php artisan optimize:clear');

        return self::SUCCESS;
    }
}
