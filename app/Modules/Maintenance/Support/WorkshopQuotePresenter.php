<?php

namespace App\Modules\Maintenance\Support;

use App\Modules\Maintenance\Models\WorkshopQuote;

class WorkshopQuotePresenter
{
    public static function clientView(WorkshopQuote $quote): array
    {
        $vehicle = $quote->relationLoaded('vehicle')
            ? $quote->vehicle
            : $quote->vehicle()->with('garage:id,user_id')->first();

        $vehicle?->loadMissing('garage:id,user_id');

        $canLog = $quote->status === WorkshopQuote::STATUS_ACCEPTED
            && $quote->vehicle_id !== null
            && $vehicle !== null
            && $vehicle->garage?->user_id === $quote->user_id;

        return [
            ...self::base($quote),
            'can_log' => $canLog,
            'workshop' => [
                'id' => $quote->workshop->id,
                'name' => $quote->workshop->name,
                'city' => $quote->workshop->city,
                'is_verified' => $quote->workshop->is_verified,
            ],
        ];
    }

    public static function workshopView(WorkshopQuote $quote): array
    {
        return [
            ...self::base($quote),
            'client' => $quote->user->name,
        ];
    }

    private static function base(WorkshopQuote $quote): array
    {
        return [
            'id' => $quote->id,
            'work_type' => $quote->work_type,
            'message' => $quote->message,
            'status' => $quote->status,
            'amount' => $quote->amount === null ? null : (float) $quote->amount,
            'response_note' => $quote->response_note,
            'decline_reason' => $quote->decline_reason,
            'valid_until' => $quote->valid_until?->toDateString(),
            'is_expired' => $quote->isExpired(),
            'date' => $quote->created_at->toDateString(),
            'answered_date' => $quote->responded_at?->toDateString(),
            'vehicle_id' => $quote->vehicle_id,
            'maintenance_entry_id' => $quote->maintenance_entry_id,
            'vehicle' => [
                'brand' => $quote->vehicle_brand,
                'model' => $quote->vehicle_model,
                'year' => $quote->vehicle_year,
                'fuel_type' => $quote->vehicle_fuel_type,
                'engine_cc' => $quote->vehicle_engine_cc,
                'power_hp' => $quote->vehicle_power_hp,
                'km' => $quote->vehicle_km,
                'plate' => $quote->plate,
                'vin' => $quote->vin,
            ],
        ];
    }
}
