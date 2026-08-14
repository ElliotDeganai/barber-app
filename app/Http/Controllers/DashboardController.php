<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

/**
 * Point d'atterrissage après connexion.
 *
 * Breeze redirige vers RouteServiceProvider::HOME sans se soucier du rôle.
 * On aiguille ici : le barbier va au back office, le client à l'accueil.
 *
 * Volontairement un contrôleur et non une closure : les routes en closure
 * ne sont pas sérialisables, et `php artisan route:cache` échouerait au
 * déploiement.
 */
class DashboardController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        return redirect()->route(
            auth()->user()?->is_admin ? 'admin.dashboard' : 'home'
        );
    }
}
