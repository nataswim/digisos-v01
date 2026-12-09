<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\PlanningGroup;
use App\Models\Post;
use App\Models\PushBroadcast;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\WebPush\WebPush;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Envoyer une notification à la main (admin et coachs) : séance annulée, changement d'horaire, information du club.
 *  - destinataires : tous les comptes (et les téléphones sans compte pour les infos du club), les familles de certains groupes,
 *    ou des comptes choisis (liste des membres ayant l'application, ou tous les comptes) ;
 *  - chaque compte visé la retrouve dans « Mes notifications » (cloche), même sans l'application ;
 *  - aperçu en direct, essai sur ses propres téléphones, liens rapides, compteurs reçues / échecs dans l'historique.
 */
class PushBroadcastController extends Controller
{
    public const CATEGORIES = [
        'horaires' => 'Séance annulée / changement d\'horaire',
        'club' => 'Information ou actualité du club',
    ];

    public function create(Request $request, WebPush $webPush): View
    {
        // Comptes cochés d'avance (bouton « Notifier » de la liste des comptes de l'admin)
        $preselected = array_values(array_unique(array_map('intval', (array) $request->input('users', []))));

        $accounts = User::where('status', 'active')
            ->with(['role:id,name', 'planningSwimmers:id,first_name'])
            ->withCount('pushSubscriptions')
            ->orderByDesc('push_subscriptions_count')->orderBy('last_name')->orderBy('first_name')->orderBy('name')
            ->get(['id', 'name', 'first_name', 'last_name', 'email', 'role_id']);

        return view('push.broadcast', [
            'area' => $request->user()->hasRole('admin') ? 'admin' : 'coach',
            'categories' => self::CATEGORIES,
            'groups' => PlanningGroup::active()->ordered()->get(),
            'accounts' => $accounts,
            'preselected' => $preselected,
            'history' => PushBroadcast::with('author')->latest()->limit(20)->get(),
            'stats' => [
                'accounts' => PushSubscription::whereNotNull('user_id')->distinct('user_id')->count('user_id'),
                'devices' => PushSubscription::whereNotNull('user_id')->count(),
                'guests' => PushSubscription::whereNull('user_id')->count(),
                'myDevices' => $request->user()->pushSubscriptions()->count(),
            ],
            'configured' => $webPush->isConfigured(),
            'quickLinks' => $this->quickLinks(),
        ]);
    }

    public function store(Request $request, WebPush $webPush): RedirectResponse
    {
        $data = $request->validate($this->rules() + [
            'audience' => ['required', Rule::in(['all', 'groups', 'users'])],
            'groups' => ['required_if:audience,groups', 'array'],
            'groups.*' => ['integer', 'exists:planning_groups,id'],
            'users' => ['required_if:audience,users', 'array', 'max:1000'],
            'users.*' => ['integer', 'exists:users,id'],
        ], $this->messages() + [
            'groups.required_if' => 'Choisissez au moins un groupe.',
            'users.required_if' => 'Cochez au moins un compte dans la liste.',
        ]);

        $groupIds = $data['audience'] === 'groups' ? array_map('intval', $data['groups']) : null;
        $userIds = $data['audience'] === 'users' ? array_values(array_unique(array_map('intval', $data['users']))) : null;

        $users = match ($data['audience']) {
            'groups' => User::where('status', 'active')->whereHas('planningSwimmers', fn ($q) => $q->where('is_active', true)
                ->whereHas('groups', fn ($g) => $g->whereIn('planning_groups.id', $groupIds)))->get(),
            'users' => User::where('status', 'active')->whereIn('id', $userIds)->get(),
            default => User::where('status', 'active')->get(),
        };

        if ($data['audience'] !== 'all' && $users->isEmpty()) {
            return back()->withInput()->withErrors(['audience' => 'Aucun compte actif parmi les destinataires choisis.']);
        }

        $message = $this->message($data);

        $broadcast = PushBroadcast::create([
            'user_id' => $request->user()->id,
            'category' => $data['category'],
            'title' => $data['title'],
            'body' => $data['body'],
            'url' => $this->absoluteUrl($data['url'] ?? null),
            'group_ids' => $groupIds,
            'user_ids' => $userIds,
        ]);

        // « À tous » + infos du club : aussi les téléphones sans compte
        $result = $webPush->toUsers($users, $data['category'], $message, $data['audience'] === 'all', $broadcast->id);

        $broadcast->update([
            'recipients' => $users->count(),
            'devices' => $result['devices'],
            'sent' => $result['sent'],
            'failed' => $result['failed'],
            'guests' => $result['guests'],
        ]);

        return redirect()->route('push.broadcast.create')->with('success',
            "Notification envoyée : {$result['sent']} téléphone(s) atteint(s)"
            . ($result['failed'] ? ", {$result['failed']} échec(s)" : '')
            . ", ajoutée dans « Mes notifications » de {$result['inbox']} compte(s).");
    }

    /** Essai : seulement sur les téléphones du compte connecté, sans historique ni « Mes notifications ». */
    public function test(Request $request, WebPush $webPush): RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());
        $devices = $request->user()->pushSubscriptions()->get();

        if ($devices->isEmpty()) {
            return back()->withInput()->with('error',
                'Aucun téléphone : activez d\'abord les notifications sur votre téléphone (menu « Sur mon téléphone › Application et notifications »).');
        }

        $message = $this->message($data);
        $message['title'] = mb_substr('[Essai] ' . $message['title'], 0, 80);
        $message['tag'] = 'essai';
        $sent = $webPush->send($devices, $message);

        return back()->withInput()->with($sent ? 'success' : 'error', $sent
            ? "Essai envoyé sur vos téléphones : {$sent} reçu(s) sur {$devices->count()}."
            : 'L\'essai n\'a pu être remis à aucun de vos téléphones. Désactivez puis réactivez les notifications sur votre téléphone.');
    }

    private function message(array $data): array
    {
        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'url' => $this->absoluteUrl($data['url'] ?? null) ?: ($data['category'] === 'horaires' ? route('schedule') : route('home')),
        ];
    }

    /** Liens rapides vers des pages du site (adresses relatives) */
    private function quickLinks(): array
    {
        $links = [];
        foreach ([
            'Accueil du site' => 'home',
            'Groupes et horaires' => 'schedule',
            'Calendrier des compétitions' => 'competitions.index',
            'Mes compétitions (familles)' => 'user.competitions.index',
            'Mes messages (familles)' => 'user.messages.index',
            'Mes notifications' => 'notifications.inbox',
            'Ranking du club' => 'club-rankings.index',
            'Records du club' => 'records.index',
            'Boutique' => 'shop.index',
            'Application et notifications' => 'app.install',
        ] as $label => $route) {
            if (Route::has($route)) {
                $links[$label] = route($route, [], false);
            }
        }

        if ($next = Competition::published()->upcoming()->first()) {
            $links['Prochaine compétition : ' . str($next->title)->limit(40)] = route('competitions.show', $next, false);
        }

        if (Route::has('posts.public.show')) {
            Post::where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())
                ->latest('published_at')->limit(5)->get()
                ->each(function ($post) use (&$links) {
                    $links['Actualité : ' . str(strip_tags((string) $post->name))->limit(45)] = route('posts.public.show', $post, false);
                });
        }

        return $links;
    }

    private function absoluteUrl(?string $url): ?string
    {
        return filled($url) && str_starts_with($url, '/') ? url($url) : ($url ?: null);
    }

    private function rules(): array
    {
        return [
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'title' => ['required', 'string', 'max:80'],
            'body' => ['required', 'string', 'max:240'],
            'url' => ['nullable', 'string', 'max:255', 'regex:#^(/|https?://)#'],
        ];
    }

    private function messages(): array
    {
        return ['url.regex' => 'Le lien doit commencer par / (page du site) ou https://.'];
    }
}
