<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = $request->user();

        if ($role === 'admin' && !$user->esAdmin()) {
            abort(403, 'Acceso denegado. Se requiere rol de Administrador.');
        }

        if ($role === 'cliente' && !$user->esCliente()) {
            abort(403, 'Acceso denegado. Se requiere rol de Cliente.');
        }

        return $next($request);
    }
}