<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Auth\Access\AuthorizationException;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!$request->user()) {
            throw new \Illuminate\Auth\AuthenticationException();
        }

        $rolesArray = is_array($roles[0] ?? null) ? $roles[0] : $roles;
        $rolesArray = explode('|', implode('|', $rolesArray));

        if (!$request->user()->hasAnyRole($rolesArray)) {
            throw new AuthorizationException('Accès refusé. Rôle insuffisant.');
        }

        return $next($request);
    }
}
