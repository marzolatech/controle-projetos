<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limita os pedidos da recuperacao de senha por endereco de rede, em separado para "pedir o link"
 * e "definir a nova senha". O limite e folgado de proposito: uma empresa inteira pode sair pelo
 * mesmo endereco, e o proprio Laravel ja segura um pedido por minuto para cada usuario.
 */
class LimitarRecuperacaoDeSenha
{
    private const MAXIMO = 20;

    private const JANELA_SEGUNDOS = 600;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('POST') && ($request->routeIs('password.email') || $request->routeIs('password.update'))) {
            $chave = 'recuperacao:'.$request->route()->getName().':'.$request->ip();

            if (RateLimiter::tooManyAttempts($chave, self::MAXIMO)) {
                $minutos = (int) ceil(RateLimiter::availableIn($chave) / 60);
                $mensagem = "Muitas tentativas. Aguarde cerca de {$minutos} minuto(s) e tente de novo.";

                if ($request->expectsJson()) {
                    return response()->json(['message' => $mensagem], 429);
                }

                return back()->withInput($request->only('email'))->withErrors(['email' => $mensagem]);
            }
            RateLimiter::hit($chave, self::JANELA_SEGUNDOS);
        }

        return $next($request);
    }
}
