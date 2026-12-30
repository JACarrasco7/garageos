<?php

namespace App\Modules\Vehicle\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class VehicleSpecResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'technical_variant' => $this->technical_variant,
            'engine_code' => $this->engine_code,
            'engine_cc' => $this->engine_cc,
            'cylinders' => $this->cylinders,
            'power_hp' => $this->power_hp,
            'fiscal_power' => $this->fiscal_power,
            'torque_nm' => $this->torque_nm,
            'transmission' => $this->transmission,
            'drive' => $this->drive,
            'gears' => $this->gears,
            'doors' => $this->doors,
            'seats' => $this->seats,
            'homologation_code' => $this->homologation_code,
            'kerb_weight' => $this->kerb_weight,
            'gross_weight' => $this->gross_weight,
            'axle_weight_front' => $this->axle_weight_front,
            'axle_weight_rear' => $this->axle_weight_rear,
            'trailer_weight_unbraked' => $this->trailer_weight_unbraked,
            'trailer_weight_braked' => $this->trailer_weight_braked,
            'length_mm' => $this->length_mm,
            'width_mm' => $this->width_mm,
            'height_mm' => $this->height_mm,
            'wheelbase_mm' => $this->wheelbase_mm,
            'front_track_mm' => $this->front_track_mm,
            'rear_track_mm' => $this->rear_track_mm,
            'tire_size_standard' => $this->tire_size_standard,
            'tire_size_alternate' => $this->tire_size_alternate,
        ];
    }
}
