<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/** Limita pedidos de link e redefinicoes por endereco, para ninguem usar a tela para spam ou tentativa em massa. */
class LimitarRecuperacaoDeSenha
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('POST') && ($request->routeIs('password.email') || $request->routeIs('password.update'))) {
            $chave = 'recuperacao:'.$request->ip();

            if (RateLimiter::tooManyAttempts($chave, 6)) {
                abort(429, 'Muitas tentativas. Aguarde alguns minutos.');
            }
            RateLimiter::hit($chave, 600);
        }

        return $next($request);
    }
}
