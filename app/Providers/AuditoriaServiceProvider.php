<?php

namespace App\Providers;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

/** Registra na trilha os eventos de autenticacao (sem senhas, codigos ou tokens). */
class AuditoriaServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(Login::class, fn (Login $e) => Auditoria::registrar('login', $e->user, [], $e->user->empresa_id ?? null, $e->user->getAuthIdentifier()));
        Event::listen(Logout::class, function (Logout $e) {
            if ($e->user) {
                Auditoria::registrar('logout', $e->user, [], $e->user->empresa_id ?? null, $e->user->getAuthIdentifier());
            }
        });
        Event::listen(Failed::class, fn (Failed $e) => Auditoria::registrar(
            'login_falhou',
            null,
            ['email' => mb_substr((string) ($e->credentials['email'] ?? ''), 0, 255)],
            null,
            $e->user?->getAuthIdentifier(),
        ));
        Event::listen(TwoFactorAuthenticationConfirmed::class, fn ($e) => $this->doisFatores('2fa_ativado', $e->user));
        Event::listen(TwoFactorAuthenticationDisabled::class, fn ($e) => $this->doisFatores('2fa_desativado', $e->user));
        Event::listen(RecoveryCodeReplaced::class, fn ($e) => $this->doisFatores('codigo_recuperacao_usado', $e->user));
    }

    private function doisFatores(string $acao, User $usuario): void
    {
        Auditoria::registrar($acao, $usuario, [], $usuario->empresa_id, $usuario->id);
    }
}
