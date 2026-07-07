<?php

namespace App\Notifications;

use App\Models\FuelCalculation;
use App\Models\ShowSignup;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FuelCostNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly FuelCalculation $calculation,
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
        $calc = $this->calculation;
        $show = $calc->show ?? $this->signup->show;

        $message = (new MailMessage)
            ->subject("Fuel cost summary for {$show->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Here is the fuel cost summary for **{$show->name}**.")
            ->line("**Total distance:** {$calc->total_distance_miles} miles")
            ->line("**Total fuel cost:** £" . number_format($calc->total_cost_gbp, 2))
            ->line("**Collect from each passenger:** £" . number_format($calc->cost_per_person_gbp, 2))
            ->line("---")
            ->line("**Passenger breakdown:**");

        $calc->passengerShares->each(function ($share) use ($message) {
            $name = $share->passengerSignup?->user?->name ?? 'Unknown';
            $message->line("• {$name} — £" . number_format($share->share_gbp, 2));
        });

        return $message
            ->action('View Show Details', route('member.shows.show', $show))
            ->salutation('This email was sent by ' . config('app.name') . '. If you have questions, contact your ' . setting('email_contact_role', 'Group Reeve') . '.');
    }

    private function passengerMail(object $notifiable): MailMessage
    {
        $calc = $this->calculation;
        $show = $calc->show ?? $this->signup->show;

        $driverFirstName = $calc->driverSignup?->user
            ? explode(' ', $calc->driverSignup->user->name)[0]
            : 'your driver';

        $myShare = $calc->passengerShares()
            ->where('passenger_signup_id', $this->signup->id)
            ->first();

        $amount = $myShare ? '£' . number_format($myShare->share_gbp, 2) : 'to be confirmed';

        // Future: send payment link here

        return (new MailMessage)
            ->subject("Your fuel contribution for {$show->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("The fuel cost for **{$show->name}** has been calculated.")
            ->line("Your contribution to **{$driverFirstName}** is: **{$amount}**")
            ->line("Please arrange payment directly with your driver at your convenience.")
            ->action('View Show Details', route('member.shows.show', $show))
            ->salutation('This email was sent by ' . config('app.name') . '. If you have questions, contact your ' . setting('email_contact_role', 'Group Reeve') . '.');
    }
}
