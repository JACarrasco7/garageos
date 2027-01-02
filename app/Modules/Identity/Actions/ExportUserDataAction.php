<?php

namespace App\Modules\Identity\Actions;

use App\Models\Contact;
use App\Models\User;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Alerts\Models\PushSubscription;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Models\UserBlock;
use App\Modules\Community\Models\UserFollow;
use App\Modules\Documents\Models\Document;
use App\Modules\Expenses\Models\VehicleExpense;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Messaging\Models\Message;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Vehicle\Models\KmHistory;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\VehicleImport\Models\VehicleImport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

class ExportUserDataAction
{
    public const DIRECTORY = 'exports';

    /**
     * Create a ZIP with one CSV per section plus the uploaded files. Returns its file name.
     */
    public function execute(User $user): string
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory(self::DIRECTORY);

        $filename = "user-data-{$user->id}-".now()->format('Y-m-d').'.zip';
        $zip = new ZipArchive;

        if ($zip->open($disk->path(self::DIRECTORY.'/'.$filename), ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear la copia de los datos.');
        }

        $ownedBy = fn (Builder $query) => $query->where('user_id', $user->id);
        $documents = Document::whereHas('vehicle.garage', $ownedBy)->with('vehicle')->get();
        $vehicles = Vehicle::whereHas('garage', $ownedBy)->get();

        $zip->addFromString('cuenta.csv', $this->csv(
            [
                'Nombre', 'Correo', 'Alta', 'Lectura de facturas con IA', 'Fecha del permiso de IA',
                'Lectura de documentos con IA', 'Fecha del permiso de documentos con IA',
                'Quién puede escribirme', 'Cuenta suspendida', 'Suspendida hasta', 'Motivo de la suspensión',
                'Verificación en dos pasos',
            ],
            [[
                $user->name,
                $user->email,
                $user->created_at?->format('Y-m-d'),
                $user->ai_invoice_consent_at !== null ? 'Sí' : 'No',
                $user->ai_invoice_consent_at?->toIso8601String(),
                $user->hasAiDocumentConsent() ? 'Sí' : 'No',
                $user->ai_document_consent_at?->toIso8601String(),
                User::MESSAGE_POLICIES[$user->message_policy ?? 'all'] ?? 'Todos',
                $user->isSuspended() ? 'Sí' : 'No',
                $user->isSuspended() ? $user->suspended_until?->toIso8601String() : null,
                $user->isSuspended() ? $user->suspension_reason : null,
                $user->hasTwoFactor() ? 'Sí' : 'No',
            ]],
        ));

        $blocked = UserBlock::query()
            ->where('blocker_id', $user->id)
            ->with('blocked:id,name')
            ->latest('id')
            ->get()
            ->filter(fn (UserBlock $block) => $block->blocked !== null);

        $zip->addFromString('bloqueados.csv', $this->csv(
            ['Nombre', 'Desde'],
            $blocked->map(fn (UserBlock $block) => [
                $block->blocked->shortName(),
                $block->created_at?->format('Y-m-d'),
            ])->all(),
        ));

        $waitlisted = DB::table('meetup_waitlist')
            ->join('meetups', 'meetups.id', '=', 'meetup_waitlist.meetup_id')
            ->where('meetup_waitlist.user_id', $user->id)
            ->orderBy('meetup_waitlist.id')
            ->get(['meetups.title', 'meetups.city', 'meetups.starts_at', 'meetup_waitlist.created_at']);

        $zip->addFromString('lista-de-espera.csv', $this->csv(
            ['Quedada', 'Ciudad', 'Fecha de la quedada', 'Apuntado el'],
            $waitlisted->map(fn ($row) => [
                $row->title, $row->city, $row->starts_at, $row->created_at,
            ])->all(),
        ));

        $followed = UserFollow::query()
            ->where('follower_id', $user->id)
            ->with('followed:id,name')
            ->latest('id')
            ->get()
            ->filter(fn (UserFollow $follow) => $follow->followed !== null);

        $zip->addFromString('siguiendo.csv', $this->csv(
            ['Nombre', 'Desde'],
            $followed->map(fn (UserFollow $follow) => [
                $follow->followed->shortName(),
                $follow->created_at?->format('Y-m-d'),
            ])->all(),
        ));

        $zip->addFromString('coches.csv', $this->csv(
            ['Matrícula', 'Marca', 'Modelo', 'Año', 'Combustible', 'Kilómetros'],
            $vehicles->map(fn (Vehicle $vehicle) => [
                $vehicle->plate, $vehicle->brand, $vehicle->model, $vehicle->year, $vehicle->fuel_type?->value, $vehicle->current_km,
            ])->all(),
        ));

        $zip->addFromString('piezas.csv', $this->csv(
            [
                'Matrícula', 'Aceite', 'Litros', 'Filtro de aceite', 'Filtro de aire', 'Filtro de habitáculo',
                'Filtro de combustible', 'Neumáticos delanteros', 'Neumáticos traseros', 'Presión delantera (bar)',
                'Presión trasera (bar)', 'Batería (Ah)', 'Arranque (A)', 'Escobillas', 'Notas',
            ],
            $vehicles->filter(fn (Vehicle $vehicle) => filled($vehicle->parts))->map(fn (Vehicle $vehicle) => [
                $vehicle->plate,
                $vehicle->parts['oil_spec'] ?? null,
                $vehicle->parts['oil_liters'] ?? null,
                $vehicle->parts['filter_oil'] ?? null,
                $vehicle->parts['filter_air'] ?? null,
                $vehicle->parts['filter_cabin'] ?? null,
                $vehicle->parts['filter_fuel'] ?? null,
                $vehicle->parts['tire_front'] ?? null,
                $vehicle->parts['tire_rear'] ?? null,
                $vehicle->parts['pressure_front'] ?? null,
                $vehicle->parts['pressure_rear'] ?? null,
                $vehicle->parts['battery_ah'] ?? null,
                $vehicle->parts['battery_cranking_amps'] ?? null,
                $vehicle->parts['wipers'] ?? null,
                $vehicle->parts['notes'] ?? null,
            ])->all(),
        ));

        $entries = MaintenanceEntry::whereHas('vehicle.garage', $ownedBy)->with(['vehicle', 'creator:id,name'])->get();

        $zip->addFromString('mantenimientos.csv', $this->csv(
            ['Matrícula', 'Tipo', 'Título', 'Descripción', 'Fecha', 'Kilómetros', 'Coste', 'Notas', 'Apuntado por'],
            $entries->map(fn (MaintenanceEntry $entry) => [
                $entry->vehicle->plate, $entry->type, $entry->title, $entry->description,
                $entry->service_date?->format('Y-m-d'), $entry->km_at_service, $entry->cost, $entry->notes,
                $entry->created_by ? $entry->creator?->attributionName() : null,
            ])->all(),
        ));

        $zip->addFromString('itv.csv', $this->csv(
            ['Matrícula', 'Fecha', 'Kilómetros', 'Estación', 'Resultado', 'Defectos', 'Apuntado por'],
            $entries
                ->filter(fn (MaintenanceEntry $entry) => $entry->type === 'itv' || filled($entry->itv_result))
                ->map(fn (MaintenanceEntry $entry) => [
                    $entry->vehicle->plate,
                    $entry->service_date?->format('Y-m-d'),
                    $entry->km_at_service,
                    $entry->itv_station,
                    $entry->itv_result,
                    filled($entry->itv_defects) ? json_encode($entry->itv_defects, JSON_UNESCAPED_UNICODE) : null,
                    $entry->created_by ? $entry->creator?->attributionName() : null,
                ])->all(),
        ));

        $zip->addFromString('documentos.csv', $this->csv(
            ['Matrícula', 'Tipo', 'Título', 'Fecha', 'Caduca', 'Importe', 'Fichero'],
            $documents->map(fn (Document $document) => [
                $document->vehicle->plate, $document->type, $document->title, $document->document_date?->format('Y-m-d'),
                $document->expiry_date?->format('Y-m-d'), $document->amount, $this->nameInZip($document),
            ])->all(),
        ));

        foreach ($documents as $document) {
            if ($document->file_path && $disk->exists($document->file_path)) {
                $zip->addFile($disk->path($document->file_path), $this->nameInZip($document));
            }
        }

        $photos = MaintenancePhoto::whereHas('entry.vehicle.garage', $ownedBy)->with('entry.vehicle')->get();

        foreach ($photos as $photo) {
            if ($disk->exists($photo->file_path)) {
                $zip->addFile($disk->path($photo->file_path), "fotos-de-trabajos/{$photo->entry->vehicle->plate}-{$photo->entry->service_date->format('Y-m-d')}-{$photo->id}.jpg");
            }
        }

        $vehiclePhotos = VehiclePhoto::whereIn('vehicle_id', $vehicles->pluck('id'))->with('vehicle')->get();
        $zip->addFromString('fotos-de-coches.csv', $this->csv(
            ['Matrícula', 'Categoría', 'Fichero'],
            $vehiclePhotos->map(fn (VehiclePhoto $photo) => [
                $photo->vehicle->plate, $photo->category, basename($photo->file_path),
            ])->all(),
        ));

        foreach ($vehiclePhotos as $photo) {
            if ($photo->isExternal()) {
                continue;
            }

            $photoDisk = Storage::disk($photo->diskName());
            $name = "fotos-de-coches/{$photo->vehicle_id}-{$photo->id}-".basename($photo->file_path);

            if ($photoDisk->exists($photo->file_path)) {
                $zip->addFile($photoDisk->path($photo->file_path), $name);
            }

            if ($photoDisk->exists($photo->thumbnailPath())) {
                $zip->addFile($photoDisk->path($photo->thumbnailPath()), "fotos-de-coches/{$photo->vehicle_id}-{$photo->id}-thumb.jpg");
            }
        }

        $issues = VehicleIssue::whereIn('vehicle_id', $vehicles->pluck('id'))->with(['vehicle', 'creator:id,name'])->get();
        $zip->addFromString('averias.csv', $this->csv(
            ['Matrícula', 'Título', 'Descripción', 'Fecha', 'Kilómetros', 'Fichero', 'Apuntado por'],
            $issues->map(fn (VehicleIssue $issue) => [
                $issue->vehicle->plate, $issue->title, $issue->description, $issue->reported_date?->format('Y-m-d'),
                $issue->km, $issue->photo_path ? basename($issue->photo_path) : null,
                $issue->created_by ? $issue->creator?->attributionName() : null,
            ])->all(),
        ));

        foreach ($issues as $issue) {
            if ($issue->photo_path && $disk->exists($issue->photo_path)) {
                $zip->addFile($disk->path($issue->photo_path), "averias/{$issue->id}-".basename($issue->photo_path));
            }
        }

        $zip->addFromString('gastos.csv', $this->csv(
            ['Matrícula', 'Categoría', 'Importe', 'Fecha', 'Kilómetros', 'Litros', 'Notas'],
            VehicleExpense::whereIn('vehicle_id', $vehicles->pluck('id'))->with('vehicle')->get()->map(fn (VehicleExpense $expense) => [
                $expense->vehicle->plate, $expense->category, $expense->amount, $expense->spent_at?->format('Y-m-d'),
                $expense->km, $expense->litres, $expense->notes,
            ])->all(),
        ));

        $zip->addFromString('kilometraje.csv', $this->csv(
            ['Matrícula', 'Kilómetros', 'Fecha', 'Origen', 'Notas', 'Apuntado por'],
            KmHistory::whereIn('vehicle_id', $vehicles->pluck('id'))->with(['vehicle', 'creator:id,name'])->get()->map(fn (KmHistory $km) => [
                $km->vehicle->plate, $km->km, $km->recorded_at?->format('Y-m-d'), $km->source, $km->notes,
                $km->created_by ? $km->creator?->attributionName() : null,
            ])->all(),
        ));

        $zip->addFromString('mensajes.csv', $this->csv(
            ['Fecha', 'Conversación', 'Mensaje'],
            Message::where('sender_id', $user->id)->with('conversation.listing:id,title')->latest('id')->get()->map(fn (Message $message) => [
                $message->created_at?->format('Y-m-d H:i'),
                $message->conversation?->listing?->title ?? $message->conversation?->subject,
                $message->content,
            ])->all(),
        ));

        $zip->addFromString('avisos.csv', $this->csv(
            ['Matrícula', 'Tipo', 'Etiqueta', 'Fecha', 'Kilómetros', 'Antelación días', 'Antelación km', 'Activo'],
            AlertRule::whereIn('vehicle_id', $vehicles->pluck('id'))->with('vehicle')->get()->map(fn (AlertRule $rule) => [
                $rule->vehicle?->plate, $rule->type, $rule->label, $rule->trigger_date?->format('Y-m-d'),
                $rule->trigger_km, $rule->advance_days, $rule->advance_km, $rule->is_active ? 'Sí' : 'No',
            ])->all(),
        ));

        $zip->addFromString('notificaciones.csv', $this->csv(
            ['Fecha', 'Tipo', 'Título', 'Texto', 'Canal', 'Leído'],
            Notification::where('user_id', $user->id)->latest('id')->get()->map(fn (Notification $notification) => [
                $notification->created_at?->format('Y-m-d H:i'), $notification->type, $notification->title,
                $notification->body, $notification->channel, $notification->read_at ? 'Sí' : 'No',
            ])->all(),
        ));

        $zip->addFromString('dispositivos-avisos.csv', $this->csv(
            ['Alta', 'Dirección del servicio de avisos', 'Navegador', 'Último uso'],
            PushSubscription::where('user_id', $user->id)->latest('id')->get()->map(fn (PushSubscription $subscription) => [
                $subscription->created_at?->format('Y-m-d H:i'),
                $subscription->endpoint,
                $subscription->user_agent,
                $subscription->last_used_at?->format('Y-m-d H:i'),
            ])->all(),
        ));

        $zip->addFromString('presupuestos.csv', $this->csv(
            ['Matrícula', 'Taller', 'Tipo de trabajo', 'Mensaje', 'Estado', 'Importe', 'Respuesta', 'Respondido', 'Validez', 'Motivo del taller'],
            WorkshopQuote::where('user_id', $user->id)->with(['workshop:id,name', 'vehicle:id,plate'])->latest('id')->get()->map(fn (WorkshopQuote $quote) => [
                $quote->vehicle?->plate, $quote->workshop?->name, $quote->work_type, $quote->message,
                $quote->status, $quote->amount, $quote->response_note, $quote->responded_at?->format('Y-m-d H:i'),
                $quote->valid_until?->toDateString(), $quote->decline_reason,
            ])->all(),
        ));

        $contact = Contact::where('user_id', $user->id)->first();
        $zip->addFromString('contacto.csv', $this->csv(
            ['Teléfono', 'Dirección', 'Código postal', 'Ciudad', 'Provincia', 'País', 'Visible en el perfil'],
            [[
                $contact?->phone, $contact?->address, $contact?->postal_code, $contact?->city,
                $contact?->province, $contact?->country, $contact?->is_public ? 'Sí' : 'No',
            ]],
        ));

        $zip->addFromString('club.csv', $this->csv(
            ['Matrícula', 'Texto', 'Fecha'],
            ClubCar::where('user_id', $user->id)->with('vehicle')->get()->map(fn (ClubCar $car) => [
                $car->vehicle?->plate, $car->body, $car->created_at?->format('Y-m-d'),
            ])->all(),
        ));

        $routes = TripRoute::where('user_id', $user->id)->get();
        $zip->addFromString('rutas.csv', $this->csv(
            ['Título', 'Descripción', 'Región', 'Kilómetros', 'Fecha'],
            $routes->map(fn (TripRoute $route) => [
                $route->title, $route->description, $route->region, $route->distance_km, $route->created_at?->format('Y-m-d'),
            ])->all(),
        ));

        $meetups = Meetup::where('user_id', $user->id)->get();
        $zip->addFromString('quedadas.csv', $this->csv(
            ['Título', 'Descripción', 'Lugar', 'Ciudad', 'Fecha'],
            $meetups->map(fn (Meetup $meetup) => [
                $meetup->title, $meetup->description, $meetup->place, $meetup->city, $meetup->starts_at?->format('Y-m-d H:i'),
            ])->all(),
        ));

        $zip->addFromString('foro.csv', $this->csv(
            ['Tipo', 'Título', 'Texto', 'Fecha'],
            [
                ...ForumTopic::where('user_id', $user->id)->get()->map(fn (ForumTopic $topic) => [
                    'Tema', $topic->title, $topic->body, $topic->created_at?->format('Y-m-d'),
                ])->all(),
                ...ForumReply::where('user_id', $user->id)->with('topic:id,title')->get()->map(fn (ForumReply $reply) => [
                    'Respuesta', $reply->topic?->title, $reply->body, $reply->created_at?->format('Y-m-d'),
                ])->all(),
            ],
        ));

        $imports = VehicleImport::where('user_id', $user->id)->with('importDocuments')->get();

        $zip->addFromString('importaciones.csv', $this->csv(
            ['Marca', 'Modelo', 'Año', 'Bastidor', 'Matrícula de origen', 'Compra', 'Llegada', 'Paso'],
            $imports->map(fn (VehicleImport $import) => [
                $import->brand, $import->model, $import->year, $import->vin, $import->plate_original,
                $import->purchase_date?->format('Y-m-d'), $import->arrival_date?->format('Y-m-d'), $import->current_step->label(),
            ])->all(),
        ));

        foreach ($imports->flatMap->importDocuments as $document) {
            if ($disk->exists($document->file_path)) {
                $zip->addFile($disk->path($document->file_path), "importaciones/{$document->id}-".basename($document->file_path));
            }
        }

        $zip->close();

        return $filename;
    }

    private function nameInZip(Document $document): string
    {
        return "documentos/{$document->id}-".basename((string) $document->file_path);
    }

    /**
     * Semicolons and BOM so that Excel in Spanish opens it straight away.
     */
    private function csv(array $headings, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");

        foreach ([$headings, ...$rows] as $row) {
            fputcsv($handle, array_map($this->safeCell(...), $row), ';', '"', '');
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Text starting with =, +, - or @ would run as a formula in a spreadsheet.
     */
    private function safeCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) && ! is_numeric($value) ? "'".$value : $value;
    }
}
