<?php

namespace App\Notifications;

use App\Models\Show;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ShowNowPublicNotification extends Notification implements ShouldQueue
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
        $show = $this->show;
        $dates = $show->start_date->format('d F Y');
        if ($show->start_date->ne($show->end_date)) {
            $dates .= ' – ' . $show->end_date->format('d F Y');
        }

        return (new MailMessage)
            ->subject("{$show->name} is now open for sign-ups")
            ->greeting("Hello {$notifiable->name},")
            ->line("{$show->name} is now open for sign-ups!")
            ->line("**Location:** {$show->location_name}, {$show->location_address}")
            ->line("**Date(s):** {$dates}")
            ->action('Sign Up Now', url("/shows/{$show->slug}"))
            ->line('Sign up as soon as possible to secure your spot and car arrangement.')
            ->salutation('This email was sent by ' . config('app.name') . '. If you have questions, contact your ' . setting('email_contact_role', 'Group Reeve') . '.');
    }
}
