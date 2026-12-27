<?php

namespace App\Modules\Maintenance\Support;

use App\Modules\Maintenance\Models\WorkshopQuote;

class WorkshopQuotePresenter
{
    public static function clientView(WorkshopQuote $quote): array
    {
        return [
            ...self::base($quote),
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
            'date' => $quote->created_at->toDateString(),
            'answered_date' => $quote->responded_at?->toDateString(),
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
