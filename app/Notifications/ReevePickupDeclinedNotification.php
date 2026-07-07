<?php

namespace App\Notifications;

use App\Models\Show;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReevePickupDeclinedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Show $show,
        public readonly User $passenger,
        public readonly User $driver,
        public readonly bool $reSortFailed = false,
    ) {}

    // To add push or SMS: add channel class here
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $passengerSignup = $this->passenger->signups()->where('show_id', $this->show->id)->first();
        $location = $passengerSignup?->pickupLocation;
        $locationStr = $location
            ? "{$location->label} — {$location->address}"
            : 'No pickup location specified';

        $message = (new MailMessage)
            ->subject("{$this->passenger->name}'s pickup was declined — {$this->show->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("**{$this->driver->name}** has declined the pickup for **{$this->passenger->name}** on **{$this->show->name}**.")
            ->line("**Passenger:** {$this->passenger->name}")
            ->line("**Desired pickup location:** {$locationStr}")
            ->line("**Driver:** {$this->driver->name}");

        if ($this->reSortFailed) {
            $message->line("A re-sort was attempted but no alternative driver could be found. Manual intervention is required.");
        } else {
            $message->line("A re-sort is being attempted automatically.");
        }

        return $message
            ->action('View Show in Admin', route('admin.shows.show', $this->show))
            ->salutation('This email was sent by ' . config('app.name') . '. If you have questions, contact your ' . setting('email_contact_role', 'Group Reeve') . '.');
    }
}
