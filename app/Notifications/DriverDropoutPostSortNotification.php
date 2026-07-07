<?php

namespace App\Notifications;

use App\Models\Show;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DriverDropoutPostSortNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Show $show,
        public readonly User $driver,
        public readonly int $affectedCount,
    ) {}

    // To add push or SMS: add channel class here
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Driver cancelled post-sort: {$this->show->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("**{$this->driver->name}** has cancelled their sign-up for **{$this->show->name}** after the car sort had already run.")
            ->line("**Affected passengers:** {$this->affectedCount}")
            ->line("A re-sort is being attempted automatically for the affected passengers. You will receive a follow-up if any passenger cannot be reassigned.")
            ->action('View Show in Admin', route('admin.shows.show', $this->show))
            ->salutation('This email was sent by ' . config('app.name') . '. If you have questions, contact your ' . setting('email_contact_role', 'Group Reeve') . '.');
    }
}
