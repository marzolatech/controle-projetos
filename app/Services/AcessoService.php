<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\Convite;
use App\Models\User;
use App\Notifications\ConviteNotification;
use App\Notifications\RedefinirSenhaNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AcessoService
{
    /**
     * Envia o convite por e-mail quando o e-mail esta ligado.
     *
     * @return bool true se foi enviado (nesse caso o link nao deve ser mostrado na tela)
     */
    public static function enviarConvite(Convite $convite, string $token): bool
    {
        if (! config('seguranca.email_ativo')) {
            return false;
        }

        try {
            Notification::route('mail', $convite->email)
                ->notify(new ConviteNotification($token, $convite->empresa->nome, $convite->nome));
        } catch (\Throwable $e) {
            report($e);

            return false; // sem e-mail, cai no link unico na tela
        }

        return true;
    }

    /**
     * O administrador pede o reenvio do acesso: o link vai para o e-mail da propria pessoa, e o
     * administrador nunca ve nem define senha. Com $redefine2fa, o autenticador sai ao definir a senha.
     *
     * @throws ValidationException
     */
    public static function reenviar(User $alvo, User $por, bool $redefine2fa): void
    {
        if (! config('seguranca.email_ativo')) {
            self::falhar('O envio de e-mail ainda não está configurado.');
        }
        if (! $alvo->podeAcessar()) {
            self::falhar('Esta conta está desativada.');
        }
        if ($alvo->id === $por->id) {
            self::falhar('Use "Esqueceu a senha?" na tela de login para a sua própria conta.');
        }

        $chave = 'reenviar-acesso:'.$alvo->id;
        if (RateLimiter::tooManyAttempts($chave, 3)) {
            self::falhar('Já foram enviados vários links para este usuário. Aguarde alguns minutos.');
        }
        RateLimiter::hit($chave, 600);

        $alvo->forceFill(['redefinir_2fa_pendente' => $redefine2fa])->save();
        $token = Password::broker()->createToken($alvo);

        try {
            $alvo->notify(new RedefinirSenhaNotification($token, $por->name, $redefine2fa));
        } catch (\Throwable $e) {
            report($e);
            self::falhar('Não foi possível enviar o e-mail agora. Tente de novo em instantes.');
        }

        Auditoria::registrar('acesso_reenviado', $alvo, ['redefine_2fa' => $redefine2fa, 'por' => $por->email], $alvo->empresa_id, $por->id);
    }

    private static function falhar(string $mensagem): never
    {
        throw ValidationException::withMessages(['usuario' => $mensagem]);
    }
}
