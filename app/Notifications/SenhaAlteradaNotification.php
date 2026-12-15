<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SenhaAlteradaNotification extends Notification
{
    public function __construct(private readonly bool $autenticadorRemovido = false)
    {
        $this->locale('pt_BR');
    }

    /** @return list<string> */
    public function via(object $notificavel): array
    {
        return ['mail'];
    }

    public function toMail(object $notificavel): MailMessage
    {
        $mensagem = (new MailMessage)
            ->subject('A senha da sua conta foi alterada')
            ->greeting('Olá, '.$notificavel->name.'!')
            ->line('A senha da sua conta foi alterada em '.now()->timezone('America/Sao_Paulo')->format('d/m/Y H:i').'.');

        if ($this->autenticadorRemovido) {
            $mensagem->line('O autenticador anterior foi removido. Cadastre um novo no próximo login.');
        }

        return $mensagem
            ->line('Se não foi você, avise imediatamente o administrador da sua empresa.')
            ->salutation('Equipe Marzola Tech');
    }
}
