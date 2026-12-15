<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Contracts\FailedPasswordResetResponse;
use Laravel\Fortify\Contracts\PasswordResetResponse;

class SenhaRedefinidaResposta implements FailedPasswordResetResponse, PasswordResetResponse
{
    public function __construct(protected string $status = '') {}

    public function toResponse($request)
    {
        if ($this->status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'Senha redefinida. Entre com a nova senha.');
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'Este link é inválido ou expirou. Peça um novo em "Esqueceu a senha?".']);
    }
}
