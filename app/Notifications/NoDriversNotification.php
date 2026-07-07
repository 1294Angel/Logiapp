<?php

namespace App\Notifications;

use App\Models\Group;
use App\Models\Show;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NoDriversNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Show $show,
        public readonly Group $group,
    ) {}

    // To add push or SMS: add channel class here
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $passengerCount = $this->show->signups()
            ->where('status', 'confirmed')
            ->where('role', 'passenger')
            ->whereHas('user', fn ($q) => $q->where('group_id', $this->group->id))
            ->count();

        return (new MailMessage)
            ->subject("No drivers signed up for {$this->show->name} — {$this->group->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("No drivers have signed up for **{$this->show->name}** ({$this->group->name}).")
            ->line("**Passengers waiting for transport:** {$passengerCount}")
            ->line("Without drivers, passengers cannot be assigned to cars. Please encourage members to sign up as drivers, or arrange alternative transport.")
            ->action('View Sign-Up Page', url("/shows/{$this->show->slug}"))
            ->salutation('This email was sent by ' . config('app.name') . '. If you have questions, contact your ' . setting('email_contact_role', 'Group Reeve') . '.');
    }
}
