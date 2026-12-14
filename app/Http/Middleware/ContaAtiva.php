<?php

namespace App\Http\Middleware;

use App\Models\Auditoria;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Derruba a sessao de quem foi desativado (ou cuja empresa foi desativada) durante o uso. */
class ContaAtiva
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario && ! $usuario->podeAcessar()) {
            Auditoria::registrar('sessao_encerrada_conta_inativa', $usuario, [], $usuario->empresa_id, $usuario->id);
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        return $next($request);
    }
}
