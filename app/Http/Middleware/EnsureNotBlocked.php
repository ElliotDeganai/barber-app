<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** §9 — un client bloqué ne peut plus réserver (mais garde l'accès à son compte). */
class EnsureNotBlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->is_blocked) {
            return back()->with('error', "Votre compte ne permet plus la réservation en ligne. Contactez le salon.");
        }

        return $next($request);
    }
}
