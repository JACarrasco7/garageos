<?php

namespace App\Modules\Maintenance\Actions;

use App\Mail\WorkshopQuoteRequestMail;
use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\UserMailer;

class CreateWorkshopQuoteAction
{
    /**
     * Guarda una foto de lo que el cliente acepta compartir: matrícula y bastidor solo si lo marca.
     */
    public function execute(User $user, Workshop $workshop, Vehicle $vehicle, array $data): WorkshopQuote
    {
        $vehicle->loadMissing('specs');

        $quote = $workshop->quotes()->create([
            'user_id' => $user->id,
            'vehicle_id' => $vehicle->id,
            'work_type' => $data['work_type'],
            'message' => $data['message'],
            'vehicle_brand' => $vehicle->brand,
            'vehicle_model' => $vehicle->model,
            'vehicle_year' => $vehicle->year,
            'vehicle_fuel_type' => $vehicle->fuel_type?->value,
            'vehicle_engine_cc' => $vehicle->specs?->engine_cc,
            'vehicle_power_hp' => $vehicle->specs?->power_hp,
            'vehicle_km' => $vehicle->current_km,
            'plate' => ! empty($data['share_plate']) ? $vehicle->plate : null,
            'vin' => ! empty($data['share_vin']) ? $vehicle->vin : null,
            'status' => WorkshopQuote::STATUS_PENDING,
        ]);

        $this->notifyWorkshop($quote->load('workshop.user'));

        return $quote;
    }

    /**
     * El taller se entera en la app y también por correo. Un fallo del correo no rompe la petición.
     */
    private function notifyWorkshop(WorkshopQuote $quote): void
    {
        $owner = $quote->workshop?->user;

        if ($owner === null || $owner->id === $quote->user_id) {
            return;
        }

        Notification::create([
            'user_id' => $owner->id,
            'type' => 'taller',
            'title' => 'Un cliente te pide presupuesto',
            'body' => MaintenanceEntry::typeLabel((string) $quote->work_type).' · '.trim($quote->vehicle_brand.' '.$quote->vehicle_model),
            'channel' => 'in_app',
            'data' => ['url' => route('workshops.mine', [], false)],
        ]);

        UserMailer::queue(
            $owner,
            new WorkshopQuoteRequestMail($quote),
            'presupuesto',
            'quote-request:'.$quote->id,
        );
    }
}
