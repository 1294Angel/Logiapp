<?php

namespace App\Notifications;

use App\Models\Show;
use App\Models\ShowSignup;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CarAssignmentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Show $show,
        public readonly ShowSignup $signup,
    ) {}

    // To add push or SMS: add channel class here
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->signup->role === 'driver'
            ? $this->driverMail($notifiable)
            : $this->passengerMail($notifiable);
    }

    private function driverMail(object $notifiable): MailMessage
    {
        $show = $this->show;
        $message = (new MailMessage)
            ->subject("Your car assignments for {$show->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("The car assignments for **{$show->name}** are ready.")
            ->line("The following passengers have been assigned to your car:");

        $passengers = $this->signup->passengerAssignments()
            ->with(['passengerSignup.user', 'passengerSignup.pickupLocation'])
            ->get();

        foreach ($passengers as $assignment) {
            $passengerName = $assignment->passengerSignup?->user?->name ?? 'Unknown';
            $location = $assignment->passengerSignup?->pickupLocation;
            $locationStr = $location
                ? "{$location->label} — {$location->address}"
                : 'No pickup location specified';
            $message->line("• **{$passengerName}** — {$locationStr}");
        }

        return $message
            ->action('Confirm or Decline Pickups', route('member.shows.pickups.index', $show))
            ->line('Please confirm or decline each pickup at your earliest convenience.')
            ->salutation('This email was sent by ' . config('app.name') . '. If you have questions, contact your ' . setting('email_contact_role', 'Group Reeve') . '.');
    }

    private function passengerMail(object $notifiable): MailMessage
    {
        $show = $this->show;

        $driverSignup = $this->signup->carAssignment?->driverSignup;
        $driverFirstName = $driverSignup?->user
            ? explode(' ', $driverSignup->user->name)[0]
            : 'your driver';

        return (new MailMessage)
            ->subject("You've been assigned to a car for {$show->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("You have been assigned to a car for **{$show->name}**.")
            ->line("Your driver is **{$driverFirstName}**. They will confirm pickup details shortly.")
            ->action('View Show Details', route('member.shows.show', $show))
            ->line('You will receive another email once your pickup is confirmed.')
            ->salutation('This email was sent by ' . config('app.name') . '. If you have questions, contact your ' . setting('email_contact_role', 'Group Reeve') . '.');
    }
}
