<?php

namespace App\Notifications;

use App\Models\Group;
use App\Models\Show;
use App\Models\ShowSignup;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ManualInterventionRequiredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Show $show,
        public readonly Group $group,
        public readonly ShowSignup $affectedSignup,
        public readonly string $reason = 'unknown',
    ) {}

    // To add push or SMS: add channel class here
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $passengerName = $this->affectedSignup->user?->name ?? 'Unknown';

        $reasonText = match ($this->reason) {
            'driver_dropout' => 'their driver cancelled after the sort had run',
            'pickup_declined' => 'their pickup was declined by their driver',
            default           => 'an issue occurred with their car assignment',
        };

        return (new MailMessage)
            ->subject("Manual action needed: {$this->show->name} — {$this->group->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Manual intervention is required for **{$passengerName}** for **{$this->show->name}** ({$this->group->name}).")
            ->line("**Affected member:** {$passengerName}")
            ->line("**Reason:** A re-sort was attempted after {$reasonText}, but no alternative driver could be found.")
            ->action('View Show in Admin', route('admin.shows.show', $this->show))
            ->line('Please manually assign this passenger or contact them directly.')
            ->salutation('This email was sent by ' . config('app.name') . '. If you have questions, contact your ' . setting('email_contact_role', 'Group Reeve') . '.');
    }
}
