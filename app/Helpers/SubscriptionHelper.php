<?php

namespace App\Helpers;

use App\Models\User;

class SubscriptionHelper
{
    public static function getPlan(User $user): ?array
    {
        $planKey = $user->getPlanKey();
        $planConfig = config("subscription.plans.{$planKey}");

        if (! $planConfig) {
            return [
                'id' => 'free',
                'name' => 'Gratuito',
                'vehicle_limit' => config('subscription.features.vehicles.create.limits.free', 3),
                'features' => ['marketplace.view', 'vehicles.create'],
            ];
        }

        $vehicleLimit = config("subscription.features.vehicles.create.limits.{$planKey}");

        return array_merge($planConfig, [
            'id' => $planKey,
            'vehicle_limit' => $vehicleLimit,
        ]);
    }

    public static function canAddVehicle(User $user): bool
    {
        $plan = self::getPlan($user);

        if ($plan['vehicle_limit'] === null) {
            return true; // Unlimited
        }

        $currentCount = $user->garages()->withCount('vehicles')->get()->sum('vehicles_count');

        return $currentCount < $plan['vehicle_limit'];
    }

    public static function getRemainingVehicles(User $user): ?int
    {
        $plan = self::getPlan($user);

        if ($plan['vehicle_limit'] === null) {
            return null; // Unlimited
        }

        $currentCount = $user->garages()->withCount('vehicles')->get()->sum('vehicles_count');

        return max(0, $plan['vehicle_limit'] - $currentCount);
    }
}
