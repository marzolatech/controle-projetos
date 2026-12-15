<?php

namespace App\Notifications;

use App\Models\Convite;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConviteNotification extends Notification
{
    public function __construct(private readonly string $token, private readonly string $empresa, private readonly string $nome)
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
        return (new MailMessage)
            ->subject('Convite de acesso ao sistema')
            ->greeting('Olá, '.$this->nome.'!')
            ->line("Você foi convidado(a) para acessar o sistema de engenharia da empresa {$this->empresa}.")
            ->action('Criar minha conta', route('convite.mostrar', $this->token))
            ->line('O link vale por '.Convite::VALIDADE_HORAS.' horas e só pode ser usado uma vez. No primeiro acesso você também cadastrará o autenticador (2FA).')
            ->line('Se você não esperava este convite, ignore este e-mail.')
            ->salutation('Equipe Marzola Tech');
    }
}
