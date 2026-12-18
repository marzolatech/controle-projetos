<?php

namespace App\Notifications;

use App\Models\Projeto;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Aviso de mencao em comentario: so o codigo do projeto e quem escreveu, nunca o texto. */
class MencaoNotification extends Notification
{
    public function __construct(private readonly Projeto $projeto, private readonly string $autor)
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
            ->subject('Você foi mencionado em '.$this->projeto->codigo)
            ->greeting('Olá, '.$notificavel->name.'!')
            ->line($this->autor.' mencionou você em uma conversa do projeto '.$this->projeto->codigo.'.')
            ->action('Abrir a conversa', route('projetos.conversa', $this->projeto))
            ->salutation('Equipe Marzola Tech');
    }
}
