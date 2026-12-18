<?php

namespace App\Notifications;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The lifetime travels with the job, so a queue worker started before a
     * config change still renders the right value.
     */
    public function __construct(
        public readonly Organization $organization,
        public readonly string $url,
        public readonly int $expiresInHours,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Convite para acessar {$this->organization->name}")
            ->greeting("Olá, {$notifiable->name}!")
            ->line("Você foi convidado para acessar {$this->organization->name} no ".config('platform.name').'.')
            ->line('Para começar, defina a sua senha:')
            ->action('Definir senha', $this->url)
            ->line("O link vale por {$this->expiresInHours} horas. Depois disso, peça um novo convite ao administrador.");
    }
}
