<?php

namespace App\Notifications;

use App\Models\Show;
use App\Models\ShowSignup;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ShowReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Show $show,
        public readonly ShowSignup $signup,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $show   = $this->show;
        $signup = $this->signup;
        $days   = $show->start_date->diffInDays(now());

        $dates = $show->start_date->format('d F Y');
        if ($show->start_date->ne($show->end_date)) {
            $dates .= ' – ' . $show->end_date->format('d F Y');
        }

        $mail = (new MailMessage)
            ->subject("{$show->name} is in {$days} day" . ($days === 1 ? '' : 's'))
            ->greeting("Hello {$notifiable->name},")
            ->line("A reminder that **{$show->name}** is coming up.")
            ->line("**Date(s):** {$dates}")
            ->line("**Location:** {$show->location_name}, {$show->location_address}")
            ->line("**Your role:** " . ucfirst($signup->role));

        if ($signup->role === 'driver' && $signup->pickupLocation === null) {
            $mail->line('Check your assigned passengers on the show page.');
        } elseif ($signup->pickupLocation) {
            $mail->line("**Your pickup:** {$signup->pickupLocation->label} — {$signup->pickupLocation->address}");
        }

        if ($signup->notes) {
            $mail->line("**Your notes:** {$signup->notes}");
        }

        return $mail
            ->action('View Show', url("/shows/{$show->slug}"))
            ->salutation('This email was sent by ' . config('app.name') . '. If you have questions, contact your ' . setting('email_contact_role', 'Group Reeve') . '.');
    }
}
