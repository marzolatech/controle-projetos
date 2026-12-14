<?php

namespace App\Actions\Fortify;

use App\Models\Auditoria;
use App\Models\DispositivoConfiavel;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;

/**
 * Igual ao do Fortify, com uma excecao: se este navegador e um dispositivo confiavel valido
 * do usuario, a senha basta e o desafio de 2FA e pulado. A senha continua sendo conferida
 * antes (validateCredentials), com limite de tentativas e auditoria de falhas.
 */
class DesafioDoisFatoresComConfianca extends RedirectIfTwoFactorAuthenticatable
{
    public function handle($request, $next)
    {
        $usuario = $this->validateCredentials($request);

        if ($usuario && $usuario->temDoisFatoresConfirmado()) {
            if ($dispositivo = DispositivoConfiavel::valido($usuario, $request)) {
                $dispositivo->forceFill(['ultimo_uso_em' => now()])->save();
                Auditoria::registrar('login_dispositivo_confiavel', $usuario, ['dispositivo' => $dispositivo->nome], $usuario->empresa_id, $usuario->id);

                return $next($request);
            }

            return $this->twoFactorChallengeResponse($request, $usuario);
        }

        return $next($request);
    }
}
