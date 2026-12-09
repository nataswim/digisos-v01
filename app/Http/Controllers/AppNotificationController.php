<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * « Mes notifications » (cloche de l'espace connecté) : notifications reçues par le compte
 * (convocations, séance annulée ou changement d'horaire, infos du club), même sans l'application.
 * Ouvrir la page marque tout comme lu.
 */
class AppNotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $notifications = AppNotification::where('user_id', $user->id)->latest()->latest('id')->paginate(20);
        $unreadIds = AppNotification::where('user_id', $user->id)->unread()->pluck('id')->all();

        if ($unreadIds) {
            AppNotification::whereIn('id', $unreadIds)->update(['read_at' => now()]);
        }

        $slug = $user->role?->slug;

        return view('notifications.inbox', [
            'notifications' => $notifications,
            'unreadIds' => $unreadIds,
            'layout' => match ($slug) {
                'admin' => 'layouts.admin',
                'editor' => 'layouts.editor',
                'coach' => 'layouts.coach',
                default => 'layouts.user',
            },
            'hasDevice' => $user->pushSubscriptions()->exists(),
        ]);
    }
}
