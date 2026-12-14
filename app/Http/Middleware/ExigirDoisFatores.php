<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige 2FA confirmado (docs/03-seguranca-e-lgpd.md). Quem entra sem 2FA
 * ativo e levado a tela de ativacao antes de acessar qualquer area do sistema.
 */
class ExigirDoisFatores
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario && ! $usuario->temDoisFatoresConfirmado()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Ative a autenticacao em dois fatores.'], 403)
                : redirect()->route('seguranca.2fa');
        }

        return $next($request);
    }
}
