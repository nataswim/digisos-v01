<?php

namespace App\Http\Controllers;

use App\Models\PlanningGroup;
use App\Models\PushBroadcast;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\WebPush\WebPush;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Envoyer une notification à la main (admin et coachs) : séance annulée, changement d'horaire,
 * information du club. À tous les téléphones abonnés, aux familles de certains groupes ou à des comptes choisis dans une liste.
 */
class PushBroadcastController extends Controller
{
    public const CATEGORIES = [
        'horaires' => 'Séance annulée / changement d\'horaire',
        'club' => 'Information ou actualité du club',
    ];

    public function create(Request $request, WebPush $webPush): View
    {
        return view('push.broadcast', [
            'area' => $request->user()->hasRole('admin') ? 'admin' : 'coach',
            'categories' => self::CATEGORIES,
            'groups' => PlanningGroup::active()->ordered()->get(),
            // Comptes joignables (au moins un téléphone abonné), avec les nageurs suivis pour retrouver les familles
            'accounts' => User::whereHas('pushSubscriptions')->with(['role:id,name', 'planningSwimmers:id,first_name'])
                ->withCount('pushSubscriptions')->orderBy('last_name')->orderBy('first_name')->orderBy('name')
                ->get(['id', 'name', 'first_name', 'last_name', 'role_id']),
            'history' => PushBroadcast::with('author')->latest()->limit(20)->get(),
            'stats' => [
                'accounts' => PushSubscription::distinct('user_id')->count('user_id'),
                'devices' => PushSubscription::count(),
            ],
            'configured' => $webPush->isConfigured(),
            // Dernières actualités : leur lien peut être repris dans la notification
            'posts' => \App\Models\Post::where('status', 'published')->whereNotNull('published_at')
                ->where('published_at', '<=', now())->latest('published_at')->limit(5)->get(),
        ]);
    }

    public function store(Request $request, WebPush $webPush): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'title' => ['required', 'string', 'max:80'],
            'body' => ['required', 'string', 'max:240'],
            'url' => ['nullable', 'string', 'max:255', 'regex:#^(/|https?://)#'],
            'audience' => ['required', Rule::in(['all', 'groups', 'users'])],
            'groups' => ['required_if:audience,groups', 'array'],
            'groups.*' => ['integer', 'exists:planning_groups,id'],
            'users' => ['required_if:audience,users', 'array', 'max:500'],
            'users.*' => ['integer', 'exists:users,id'],
        ], [
            'groups.required_if' => 'Choisissez au moins un groupe.',
            'users.required_if' => 'Cochez au moins un compte dans la liste.',
            'url.regex' => 'Le lien doit commencer par / (page du site) ou https://.',
        ]);

        $groupIds = $data['audience'] === 'groups' ? array_map('intval', $data['groups']) : null;
        $userIds = $data['audience'] === 'users' ? array_values(array_unique(array_map('intval', $data['users']))) : null;
        $users = match ($data['audience']) {
            'groups' => User::whereHas('planningSwimmers', fn ($q) => $q->where('is_active', true)
                ->whereHas('groups', fn ($g) => $g->whereIn('planning_groups.id', $groupIds)))->whereHas('pushSubscriptions')->get(),
            'users' => User::whereIn('id', $userIds)->whereHas('pushSubscriptions')->get(),
            default => User::whereHas('pushSubscriptions')->get(),
        };

        $url = $data['url'] ?? null;
        if ($url && str_starts_with($url, '/')) {
            $url = url($url);
        }
        $result = $webPush->toUsers($users, $data['category'], [
            'title' => $data['title'],
            'body' => $data['body'],
            'url' => $url ?: ($data['category'] === 'horaires' ? route('schedule') : route('home')),
        ]);

        PushBroadcast::create([
            'user_id' => $request->user()->id,
            'category' => $data['category'],
            'title' => $data['title'],
            'body' => $data['body'],
            'url' => $url,
            'group_ids' => $groupIds,
            'user_ids' => $userIds,
            'recipients' => $result['recipients'],
            'devices' => $result['sent'],
        ]);

        return redirect()->route('push.broadcast.create')->with('success',
            "Notification envoyée : {$result['recipients']} compte(s), {$result['sent']} téléphone(s) atteint(s).");
    }
}
