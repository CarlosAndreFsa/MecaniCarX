<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->active) {
            abort(403, 'Usuário inativo.');
        }

        if ($user->role !== 'super-admin') {
            $user->loadMissing('company');

            if (! $user->company?->active) {
                abort(403, 'A empresa vinculada está bloqueada. Entre em contato com o suporte.');
            }
        }

        return $next($request);
    }
}
