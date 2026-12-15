<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RedefinirSenhaNotification extends Notification
{
    public function __construct(
        private readonly string $token,
        private readonly ?string $porAdministrador = null,
        private readonly bool $redefine2fa = false,
    ) {
        $this->locale('pt_BR');
    }

    /** @return list<string> */
    public function via(object $notificavel): array
    {
        return ['mail'];
    }

    public function toMail(object $notificavel): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notificavel->email]);
        $minutos = (int) config('auth.passwords.users.expire');

        $mensagem = (new MailMessage)
            ->subject($this->porAdministrador ? 'Redefinição do seu acesso' : 'Redefinição de senha')
            ->greeting('Olá, '.$notificavel->name.'!');

        if ($this->porAdministrador) {
            $mensagem->line($this->porAdministrador.' pediu a redefinição do seu acesso ao sistema.');
            if ($this->redefine2fa) {
                $mensagem->line('Ao definir a nova senha, o autenticador atual será removido e você cadastrará um novo no próximo login.');
            }
        } else {
            $mensagem->line('Recebemos um pedido para redefinir a senha da sua conta.');
        }

        return $mensagem
            ->action('Definir nova senha', $url)
            ->line("O link vale por {$minutos} minutos e só pode ser usado uma vez.")
            ->line('Se você não esperava este e-mail, ignore-o: a senha continua a mesma. Mesmo com a senha nova, o login continua exigindo o código do autenticador.')
            ->salutation('Equipe Marzola Tech');
    }
}
