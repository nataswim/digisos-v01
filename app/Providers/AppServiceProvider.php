<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
       // Configuration de la pagination Bootstrap 5
        Paginator::defaultView('pagination::bootstrap-5');
        Paginator::defaultSimpleView('pagination::simple-bootstrap-5');

Gate::define('access-admin', fn (User $user) =>
        $user->status === 'active' && $user->hasRole('admin')
    );

    Gate::define('access-editor', fn (User $user) =>
        $user->status === 'active' && in_array($user->role?->slug, ['admin', 'editor'], true)
    );

    // Espace coachs : coachs et administrateurs
    // Espace comité directeur : administrateurs et comptes autorisés par l'admin, quel que soit leur rôle
    Gate::define('access-committee', fn (User $user) => $user->canViewCommittee());
    // Heures des coachs : admin et membres du comité « Accès RH coachs »
    Gate::define('view-coach-hr', fn (User $user) => \App\Support\CoachHr::canViewAll($user));

    Gate::define('access-coach', fn (User $user) =>
        $user->status === 'active' && in_array($user->role?->slug, ['admin', 'coach'], true)
    );

    }
}
