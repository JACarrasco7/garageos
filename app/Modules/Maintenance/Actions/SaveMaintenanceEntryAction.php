<?php

namespace App\Modules\Maintenance\Actions;

use App\Mail\WorkshopJobMail;
use App\Models\User;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenanceInterval;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Support\MaintenancePlan;
use App\Modules\Vehicle\Actions\SyncCurrentKmAction;
use App\Modules\Vehicle\Events\KmUpdated;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\Analytics;
use App\Support\MailQueue;
use App\Support\PhotoStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaveMaintenanceEntryAction
{
    public function __construct(private SyncCurrentKmAction $syncKm) {}

    /**
     * Crea la entrada o guarda los cambios de una que ya existe, con su factura.
     */
    public function execute(Vehicle $vehicle, array $data, ?UploadedFile $invoice, ?MaintenanceEntry $entry = null, ?User $author = null): MaintenanceEntry
    {
        $oldKm = $vehicle->current_km;
        $previousKm = $entry?->km_at_service;
        $firstEntry = $entry === null && ! MaintenanceEntry::whereHas(
            'vehicle.garage',
            fn ($query) => $query->where('user_id', $vehicle->garage->user_id),
        )->exists();

        $entry = DB::transaction(function () use ($vehicle, $data, $invoice, $entry, $author) {
            $oldDocument = $entry?->document;
            $isNew = $entry === null;
            $entry ??= $vehicle->maintenanceEntries()->make();
            $entry->fill(Arr::except($data, ['invoice', 'remove_invoice', 'next_date', 'next_km', 'photos', 'remove_photos', 'issue_id']));

            if ($isNew) {
                $entry->created_by = $author?->id;
            }

            if ($invoice) {
                $path = PhotoStore::storeDocument($invoice, "documents/{$vehicle->id}");

                // Sin DocumentUploaded: el OCR crearía otra entrada con la misma factura.
                $entry->document_id = $vehicle->documents()->create([
                    'type' => 'factura',
                    'title' => $data['title'],
                    'file_path' => $path,
                    'file_size' => Storage::disk('local')->size($path),
                    'mime_type' => Storage::disk('local')->mimeType($path),
                    'km_at_time' => $data['km_at_service'],
                    'document_date' => $data['service_date'],
                    'amount' => $data['cost'] ?? null,
                ])->id;
            } elseif ($data['remove_invoice'] ?? false) {
                $entry->document_id = null;
            }

            // Lo que confirmó el taller era esto y no otra cosa.
            if ($entry->isDirty(['type', 'title', 'km_at_service', 'service_date', 'workshop_id'])) {
                $entry->is_verified = false;
            }

            $askWorkshop = $entry->workshop_id !== null && $entry->isDirty('workshop_id');
            $entry->save();

            $this->remindNextTime($entry, $data['next_date'] ?? null, isset($data['next_km']) ? (int) $data['next_km'] : null);

            $this->savePhotos($entry, $data['photos'] ?? [], $data['remove_photos'] ?? []);

            $this->syncIssue($entry, isset($data['issue_id']) ? (int) $data['issue_id'] : null);

            if ($askWorkshop) {
                $this->askWorkshop($entry);
            }

            if ($oldDocument && $oldDocument->id !== $entry->document_id) {
                $oldDocument->delete();
            }

            return $entry;
        });

        if ($previousKm !== null && $previousKm !== $entry->km_at_service) {
            $this->syncKm->execute($vehicle, $previousKm);
        }

        if ($entry->km_at_service !== null && $entry->km_at_service > $vehicle->current_km) {
            $vehicle->update(['current_km' => $entry->km_at_service]);
            KmUpdated::dispatch($vehicle, $oldKm, $vehicle->current_km);
        }

        if ($firstEntry) {
            Analytics::record(Analytics::FIRST_ENTRY);
        }

        return $entry->unsetRelation('document');
    }

    /**
     * @param  array<int, UploadedFile>  $added
     * @param  array<int, int>  $removed
     */
    private function savePhotos(MaintenanceEntry $entry, array $added, array $removed): void
    {
        $entry->photos()->whereKey($removed)->get()->each->delete();

        if ($entry->photos()->count() + count($added) > MaintenancePhoto::MAX_PER_ENTRY) {
            throw ValidationException::withMessages(['photos' => 'Caben '.MaintenancePhoto::MAX_PER_ENTRY.' fotos por trabajo.']);
        }

        foreach ($added as $photo) {
            $entry->photos()->create([
                'file_path' => PhotoStore::store($photo, "maintenance/{$entry->vehicle_id}", 'local'),
            ]);
        }
    }

    /**
     * La avería marcada se cierra con este trabajo; si antes había otra, vuelve a abrirse.
     */
    private function syncIssue(MaintenanceEntry $entry, ?int $issueId): void
    {
        VehicleIssue::where('maintenance_entry_id', $entry->id)
            ->when($issueId, fn ($query) => $query->whereKeyNot($issueId))
            ->get()
            ->each
            ->reopen();

        if ($issueId) {
            $entry->vehicle->issues()->findOrFail($issueId)->close($entry);
        }
    }

    /**
     * El aviso lleva el nombre del trabajo, así que apuntar el siguiente mueve el mismo aviso.
     */
    private function remindNextTime(MaintenanceEntry $entry, ?string $date, ?int $km): void
    {
        if ($item = MaintenancePlan::itemForEntry($entry->vehicle, $entry)) {
            $this->remindPlanTask($entry, $item, $date, $km);

            return;
        }

        $next = ['trigger_date' => $date, 'trigger_km' => $km];

        if ($entry->type === 'aceite') {
            // Este aviso ya se ha colocado solo: lo que no se rellena se queda como está.
            $key = ['type' => 'aceite'];
            $next = array_filter($next);
        } else {
            $key = ['type' => 'custom', 'label' => Str::limit($entry->title, 77)];
        }

        if ($date || $km) {
            AlertRule::updateOrCreate(['vehicle_id' => $entry->vehicle_id, ...$key], [...$next, 'is_active' => true]);
        }
    }

    /**
     * Lo que el usuario escribe en «Avísame para la próxima vez» manda sobre el plan para esa tarea;
     * lo que deja vacío sigue saliendo del plan. Se usa el aviso de la tarea, sin crear otro.
     * Sin fecha ni km del usuario no se toca nada: de eso se encarga MaintenancePlanAlertSync.
     */
    private function remindPlanTask(MaintenanceEntry $entry, MaintenanceInterval $item, ?string $date, ?int $km): void
    {
        if (! $date && ! $km) {
            return;
        }

        $latest = MaintenancePlan::latestEntry($entry->vehicle, $item->type, $item->name);
        $due = $latest ? MaintenancePlan::nextDue($item, $latest) : ['km' => null, 'date' => null];

        $values = [
            'trigger_date' => $date ?: $due['date'],
            'trigger_km' => $km ?: $due['km'],
        ];

        $key = $item->type === 'aceite'
            ? ['vehicle_id' => $entry->vehicle_id, 'type' => 'aceite']
            : ['vehicle_id' => $entry->vehicle_id, 'maintenance_interval_id' => $item->id];

        $rule = AlertRule::firstOrNew($key);

        if (! $rule->exists) {
            $rule->fill($item->type === 'aceite'
                ? ['type' => 'aceite']
                : ['type' => 'custom', 'label' => Str::limit(MaintenancePlan::labelFor($item), 77)]);
        }

        $rule->fill([...$values, 'is_active' => true])->save();
    }

    /**
     * Avisa al taller del trabajo por confirmar: en la app y por correo si tiene dueño,
     * o solo por correo con enlace firmado si es una ficha del directorio sin dueño.
     */
    private function askWorkshop(MaintenanceEntry $entry): void
    {
        $workshop = Workshop::find($entry->workshop_id);

        if ($workshop === null) {
            return;
        }

        $ownerId = $workshop->user_id;
        $carOwnerId = $entry->vehicle->garage->user_id;

        if ($ownerId !== null && $ownerId === $carOwnerId) {
            return;
        }

        $entry->loadMissing('vehicle:id,brand,model,year');
        $vehicleName = trim(implode(' ', array_filter([
            $entry->vehicle->brand,
            $entry->vehicle->model,
            $entry->vehicle->year,
        ])));
        $dedupeKey = "workshop-job:{$entry->id}:{$workshop->id}:{$entry->updated_at?->getTimestamp()}";

        if ($ownerId !== null) {
            $owner = User::find($ownerId);

            if ($owner === null) {
                return;
            }

            Notification::create([
                'user_id' => $owner->id,
                'type' => 'taller',
                'title' => 'Un cliente te pide confirmar un trabajo',
                'body' => $entry->title,
                'channel' => 'in_app',
                'data' => ['url' => route('workshops.mine', [], false)],
            ]);

            MailQueue::dispatch(
                (string) $owner->email,
                new WorkshopJobMail(
                    $workshop->name,
                    $entry->title,
                    $vehicleName,
                    $entry->service_date->toDateString(),
                    $entry->km_at_service,
                    route('workshops.mine'),
                ),
                $dedupeKey,
            );

            return;
        }

        if (blank($workshop->email)) {
            return;
        }

        MailQueue::dispatch(
            (string) $workshop->email,
            new WorkshopJobMail(
                $workshop->name,
                $entry->title,
                $vehicleName,
                $entry->service_date->toDateString(),
                $entry->km_at_service,
                URL::temporarySignedRoute('workshops.quick.show', now()->addDays(Workshop::QUICK_ACCESS_DAYS), [
                    'workshop' => $workshop->id,
                ]),
                true,
            ),
            $dedupeKey,
        );
    }
}
