<?php

namespace App\Jobs;

use App\Models\FuelCalculation;
use App\Notifications\FuelCostNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class SendFuelCostNotificationsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly FuelCalculation $calculation) {}

    public function handle(): void
    {
        $calculation = $this->calculation->load(['driverSignup.user', 'passengerShares.passengerSignup.user', 'show']);

        $driverSignup = $calculation->driverSignup;

        // Notify driver
        if ($driverSignup?->user) {
            Notification::send(
                collect([$driverSignup->user]),
                new FuelCostNotification($calculation, $driverSignup)
            );
        }

        // Notify each passenger
        foreach ($calculation->passengerShares as $share) {
            $passengerSignup = $share->passengerSignup;
            if ($passengerSignup?->user) {
                Notification::send(
                    collect([$passengerSignup->user]),
                    new FuelCostNotification($calculation, $passengerSignup)
                );
            }
        }
    }
}
