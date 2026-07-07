<?php

namespace App\Notifications;

use App\Models\Show;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PickupDeclinedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Show $show) {}

    // To add push or SMS: add channel class here
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Update on your travel arrangements for {$this->show->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("We wanted to let you know that your pickup arrangement for **{$this->show->name}** is being reviewed.")
            ->line("Your Reeve will be in touch if any action is needed on your part.")
            ->action('View Show Details', route('member.shows.show', $this->show))
            ->salutation('This email was sent by ' . config('app.name') . '. If you have questions, contact your ' . setting('email_contact_role', 'Group Reeve') . '.');
    }
}
