<?php

namespace App\Modules\Vehicle\Actions;

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Documents\Models\Document;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Marketplace\Models\MarketplaceListing;
use App\Modules\Vehicle\Models\VehicleTransfer;
use App\Support\SecurityLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AcceptVehicleTransferAction
{
    /**
     * El coche cambia de dueño con su historial. Lo personal del anterior se borra, no se entrega.
     */
    public function execute(VehicleTransfer $transfer, User $newOwner): void
    {
        DB::transaction(function () use ($transfer, $newOwner) {
            $transfer = VehicleTransfer::pending()->lockForUpdate()->find($transfer->id);
            $vehicle = $transfer?->vehicle;

            if (! $transfer || $vehicle->garage->user_id !== $transfer->from_user_id) {
                throw ValidationException::withMessages(['transfer' => 'Este traspaso ya no está disponible.']);
            }

            if ($newOwner->id === $transfer->from_user_id) {
                throw ValidationException::withMessages(['transfer' => 'El coche ya es tuyo.']);
            }

            if (! $newOwner->canCreateVehicle()) {
                throw ValidationException::withMessages(['transfer' => 'Has llegado al límite de coches de tu plan.']);
            }

            $vehicle->documents()
                ->when(
                    $transfer->include_invoices,
                    fn ($query) => $query->whereNotIn('type', ['itv', 'factura']),
                    fn ($query) => $query->where('type', '!=', 'itv'),
                )
                ->get()
                ->each(fn (Document $document) => $document->delete());

            $vehicle->maintenanceEntries()->update([
                'notes' => null,
                'created_by' => null,
                ...($transfer->include_invoices ? [] : ['cost' => null]),
            ]);
            $vehicle->kmHistory()->update(['notes' => null, 'created_by' => null]);
            $parts = $vehicle->parts ?? [];
            unset($parts['notes']);
            $vehicle->expenses()->delete();

            if ($transfer->show_open_issues) {
                $vehicle->issues()->whereNotNull('closed_at')->get()->each->delete();
                $vehicle->issues()->whereNull('closed_at')->get()->each(function (VehicleIssue $issue) {
                    if ($issue->photo_path) {
                        Storage::disk('local')->delete($issue->photo_path);
                    }

                    $issue->fill(['photo_path' => null, 'description' => null, 'created_by' => null])->save();
                });
            } else {
                $vehicle->issues()->get()->each->delete();
            }

            $vehicle->members()->delete();
            $vehicle->shareVisits()->delete();
            $vehicle->shareLinks()->delete();
            ClubCar::where('vehicle_id', $vehicle->id)->get()->each->delete();
            $vehicle->alertRules()->where('type', 'seguro')->update(['trigger_date' => null, 'last_triggered' => null]);
            MarketplaceListing::where('vehicle_id', $vehicle->id)->where('status', 'active')->update(['status' => 'sold']);

            $vehicle->parts = $parts === [] ? null : $parts;
            $vehicle->update([
                'garage_id' => $newOwner->defaultGarage()->id,
                'qr_token' => Str::random(64),
                'share_invoices' => false,
                'share_itv' => false,
                'share_enabled' => true,
                'share_expires_at' => null,
                'share_issues' => false,
                'share_private' => false,
                'purchase_date' => null,
                'purchase_price' => null,
                'is_active' => true,
            ]);

            $transfer->update(['accepted_at' => now(), 'to_user_id' => $newOwner->id]);
            $vehicle->transfers()->pending()->delete();

            Notification::create([
                'user_id' => $transfer->from_user_id,
                'type' => 'traspaso',
                'title' => 'Traspaso completado',
                'body' => "{$vehicle->brand} {$vehicle->model} ({$vehicle->plate}) ya está en el garaje de su nuevo dueño.",
                'channel' => 'in_app',
            ]);
        });

        SecurityLog::record(SecurityLog::VEHICLE_TRANSFER_ACCEPTED, $newOwner->id);
    }
}
