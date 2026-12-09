<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Services\WebPush\WebPush;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Application installable (PWA) : page d'installation (Android / iPhone) et réglage des notifications
 * du compte connecté (abonnement de chaque téléphone, choix des notifications, essai).
 */
class PushController extends Controller
{
    public function show(Request $request, WebPush $webPush): View
    {
        $user = $request->user();

        return view('public.application', [
            'types' => WebPush::TYPES,
            'preferences' => $user?->pushPreferences(),
            'devices' => $user?->pushSubscriptions()->latest()->get() ?? collect(),
            'publicKey' => $webPush->isConfigured() ? $webPush->publicKey() : null,
        ]);
    }

    /**
     * Enregistre le téléphone (abonnement envoyé par le navigateur).
     * Compte connecté : le téléphone lui est rattaché (le dernier compte connecté dessus).
     * Visiteur sans compte : téléphone anonyme, qui ne reçoit que les infos du club envoyées à tous ;
     * un téléphone déjà rattaché à un compte le reste (simple déconnexion).
     */
    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:1000', 'starts_with:https://'],
            'keys.p256dh' => ['required', 'string', 'max:120'],
            'keys.auth' => ['required', 'string', 'max:60'],
        ]);

        $sub = PushSubscription::firstOrNew(['endpoint_hash' => PushSubscription::hashFor($data['endpoint'])]);
        $sub->fill([
            'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
            'device' => PushSubscription::deviceFrom($request->userAgent()),
        ]);
        if ($request->user()) {
            $sub->user_id = $request->user()->id;
        }
        $sub->save();

        return response()->json(['ok' => true, 'account' => (bool) $sub->user_id]);
    }

    /** Retire un téléphone : celui du navigateur (adresse d'abonnement) ou un téléphone du compte (liste « Mes téléphones »). */
    public function unsubscribe(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate(['endpoint' => ['nullable', 'string', 'max:1000'], 'id' => ['nullable', 'integer']]);

        if ($request->filled('id')) {
            abort_unless($request->user(), 403);
            $request->user()->pushSubscriptions()->whereKey($request->integer('id'))->delete();
        } elseif ($request->filled('endpoint')) {
            // Seul le navigateur abonné connaît cette adresse : il peut toujours se désabonner
            PushSubscription::where('endpoint_hash', PushSubscription::hashFor((string) $request->input('endpoint')))->delete();
        }

        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : back()->with('success', 'Ce téléphone ne recevra plus de notifications.');
    }

    public function preferences(Request $request): RedirectResponse
    {
        $request->validate(['types' => ['nullable', 'array'], 'types.*' => ['string']]);
        $chosen = (array) $request->input('types', []);
        $user = $request->user();

        $prefs = $user->preferences ?? [];
        $prefs['push'] = collect(array_keys(WebPush::TYPES))->mapWithKeys(fn ($t) => [$t => in_array($t, $chosen, true)])->all();
        $user->forceFill(['preferences' => $prefs])->save();

        return redirect()->to(route('app.install') . '#notifications')->with('success', 'Vos choix de notifications sont enregistrés.');
    }

    /** Notification d'essai sur tous les téléphones du compte. */
    public function test(Request $request, WebPush $webPush): JsonResponse
    {
        $subs = $request->user()->pushSubscriptions()->get();
        $sent = $webPush->send($subs, [
            'title' => 'CNBB — notifications activées',
            'body' => 'Tout fonctionne : vous recevrez ici les informations du club.',
            'url' => route('app.install'),
            'tag' => 'essai',
        ]);

        return response()->json(['sent' => $sent, 'devices' => $subs->count()]);
    }
}
