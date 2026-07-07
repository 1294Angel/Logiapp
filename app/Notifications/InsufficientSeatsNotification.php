<?php

namespace App\Notifications;

use App\Models\Group;
use App\Models\Show;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InsufficientSeatsNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Show $show,
        public readonly Group $group,
        public readonly int $driverSeats,
        public readonly int $passengerCount,
    ) {}

    // To add push or SMS: add channel class here
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $shortfall = $this->passengerCount - $this->driverSeats;

        return (new MailMessage)
            ->subject("Warning: not enough seats for {$this->show->name} — {$this->group->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("There are not enough car seats available for **{$this->show->name}** ({$this->group->name}).")
            ->line("**Total passengers:** {$this->passengerCount}")
            ->line("**Total available seats:** {$this->driverSeats}")
            ->line("**Shortfall:** {$shortfall} seat(s)")
            ->action('View Show in Admin', route('admin.shows.show', $this->show))
            ->line('You may need to arrange additional transport or contact members directly.')
            ->salutation('This email was sent by ' . config('app.name') . '. If you have questions, contact your ' . setting('email_contact_role', 'Group Reeve') . '.');
    }
}
