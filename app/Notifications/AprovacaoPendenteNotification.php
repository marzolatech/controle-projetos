<?php

namespace App\Notifications;

use App\Models\Projeto;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Aviso (so codigo do projeto, sem dados sensiveis) de que ha uma aprovacao de fase esperando a pessoa. */
class AprovacaoPendenteNotification extends Notification
{
    public function __construct(private readonly Projeto $projeto, private readonly bool $atrasada)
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
            ->subject(($this->atrasada ? 'Aprovação atrasada: ' : 'Aprovação pendente: ').$this->projeto->codigo)
            ->greeting('Olá, '.$notificavel->name.'!')
            ->line($this->atrasada
                ? 'A sua aprovação de fase do projeto '.$this->projeto->codigo.' passou do prazo.'
                : 'Há uma aprovação de fase do projeto '.$this->projeto->codigo.' esperando por você.')
            ->action('Abrir o projeto', route('projetos.aprovacao', $this->projeto))
            ->salutation('Equipe Marzola Tech');
    }
}
