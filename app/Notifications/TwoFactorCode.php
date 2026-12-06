<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TwoFactorCode extends Notification
{
    use Queueable;

    public function __construct(private readonly string $code)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your PriceShare login code')
            ->line("Your two-factor code is: {$this->code}")
            ->line('This code expires in 10 minutes.');
    }

    public function toArray(object $notifiable): array
    {
        return ['type' => 'two_factor', 'message' => 'A two-factor login code was sent.'];
    }
}
