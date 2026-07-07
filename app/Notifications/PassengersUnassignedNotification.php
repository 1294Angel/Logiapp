<?php

namespace App\Notifications;

use App\Models\Group;
use App\Models\Show;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PassengersUnassignedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Show $show,
        public readonly Group $group,
        public readonly array $unassignedSignups,
    ) {}

    // To add push or SMS: add channel class here
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $count = count($this->unassignedSignups);

        $message = (new MailMessage)
            ->subject("Action required: unassigned passengers for {$this->show->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("The auto-sort for **{$this->show->name}** ({$this->group->name}) has completed, but **{$count} passenger(s)** could not be assigned to a car.")
            ->line("**Unassigned members:**");

        foreach ($this->unassignedSignups as $signup) {
            $name = $signup->user?->name ?? 'Unknown';
            $message->line("• {$name}");
        }

        return $message
            ->action('View Show in Admin', route('admin.shows.show', $this->show))
            ->line('Please review and manually assign these passengers or contact them directly.')
            ->salutation('This email was sent by ' . config('app.name') . '. If you have questions, contact your ' . setting('email_contact_role', 'Group Reeve') . '.');
    }
}
