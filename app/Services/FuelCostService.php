<?php

namespace App\Services;

use App\Jobs\SendFuelCostNotificationsJob;
use App\Models\FuelCalculation;
use App\Models\ShowSignup;
use Illuminate\Support\Facades\Log;
use App\Services\AuditService;

class FuelCostService
{
    public function __construct(
        private readonly RoutingService $routing
    ) {}

    /**
     * @param  ShowSignup[]  $confirmedPassengerSignups
     */
    public function calculate(ShowSignup $driverSignup, array $confirmedPassengerSignups): ?FuelCalculation
    {
        $route = $this->routing->buildDriverRoute($driverSignup, $confirmedPassengerSignups);

        if (! $route) {
            Log::warning('FuelCostService: route calculation failed', ['driver_signup_id' => $driverSignup->id]);
            return null;
        }

        $mpg = (float) $driverSignup->user->mpg;

        if ($mpg <= 0) {
            Log::warning('FuelCostService: driver has no MPG set', ['driver_signup_id' => $driverSignup->id]);
            return null;
        }

        $fuelPrice     = (float) SettingsService::get('fuel_price_per_litre', config('services.fuel.price_per_litre', 1.50));
        $distanceMiles = $route['total_distance_miles'];
        $totalLitres   = ($distanceMiles / $mpg) * 4.54609;
        $totalCost     = $totalLitres * $fuelPrice;
        $occupants     = 1 + count($confirmedPassengerSignups);
        $costPerPerson = $totalCost / $occupants;

        $calculation = FuelCalculation::updateOrCreate(
            ['show_id' => $driverSignup->show_id, 'driver_signup_id' => $driverSignup->id],
            [
                'total_distance_miles'  => $distanceMiles,
                'total_cost_gbp'        => round($totalCost, 2),
                'cost_per_person_gbp'   => round($costPerPerson, 2),
                'occupant_count'        => $occupants,
                'fuel_price_per_litre'  => $fuelPrice,
                'calculated_at'         => now(),
            ]
        );

        // Upsert individual passenger shares
        foreach ($confirmedPassengerSignups as $passengerSignup) {
            $calculation->passengerShares()->updateOrCreate(
                ['passenger_signup_id' => $passengerSignup->id],
                ['share_gbp' => round($costPerPerson, 2)]
            );
        }

        $fresh = $calculation->fresh('passengerShares');

        AuditService::log('fuel.calculated', $fresh, [], [
            'show_id'              => $driverSignup->show_id,
            'driver_signup_id'     => $driverSignup->id,
            'total_distance_miles' => $distanceMiles,
            'total_cost_gbp'       => round($totalCost, 2),
            'cost_per_person_gbp'  => round($costPerPerson, 2),
        ]);

        SendFuelCostNotificationsJob::dispatch($fresh);

        return $fresh;
    }
}
