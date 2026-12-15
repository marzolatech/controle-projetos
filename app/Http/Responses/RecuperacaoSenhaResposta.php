<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

/**
 * Resposta unica para "esqueci a senha": existindo o e-mail ou nao, a tela diz a mesma coisa,
 * para ninguem descobrir quem tem conta.
 */
class RecuperacaoSenhaResposta implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    public function __construct(protected string $status = '') {}

    public function toResponse($request)
    {
        $mensagem = 'Se o e-mail estiver cadastrado, enviamos um link para definir uma nova senha. Ele vale por '
            .(int) config('auth.passwords.users.expire').' minutos. Confira também a caixa de spam.';

        if ($request->wantsJson()) {
            return new JsonResponse(['message' => $mensagem], 200);
        }

        return back()->with('status', $mensagem);
    }
}
