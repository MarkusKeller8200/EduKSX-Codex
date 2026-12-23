<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class KontoEingeladen extends Notification
{
    public function __construct(private readonly string $link) {}

    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)->subject('Ihr Konto beim EduKSX-Codex')->greeting('Guten Tag')
            ->line('Für Sie wurde ein Konto beim EduKSX-Codex angelegt. Der Link gilt drei Tage.')
            ->action('Passwort setzen', $this->link)->salutation('EduKSX-Codex');
    }
}
