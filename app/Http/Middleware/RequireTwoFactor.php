<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Redaktion und Administration nur mit eingerichtetem zweitem Faktor (CX2, KONZEPT-ANMELDUNG). */
class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user !== null && ! $user->hasTwoFactor()) {
            if ($request->expectsJson() && ! $request->hasHeader('X-Inertia')) {
                abort(403, 'Zweiter Faktor nicht eingerichtet.');
            }

            return redirect('/konto/zweiter-faktor')->with('status', 'Bitte zuerst den zweiten Faktor einrichten.');
        }

        return $next($request);
    }
}
