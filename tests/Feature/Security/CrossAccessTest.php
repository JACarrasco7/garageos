<?php

use App\Models\User;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Documents\Models\Document;
use App\Modules\Expenses\Models\VehicleExpense;
use App\Modules\Guides\Models\Guide;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopClaim;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Maintenance\Models\WorkshopReview;
use App\Modules\Marketplace\Models\MarketplaceListing;
use App\Modules\Marketplace\Models\SaleReport;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Messaging\Models\Message;
use App\Modules\Providers\Models\Provider;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Vehicle\Models\KmHistory;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\Vehicle\Models\VehicleShareLink;
use App\Modules\Vehicle\Models\VehicleTransfer;
use App\Modules\VehicleImport\Enums\ImportStep;
use App\Modules\VehicleImport\Models\ImportCalculation;
use App\Modules\VehicleImport\Models\ImportPaymentMilestone;
use App\Modules\VehicleImport\Models\TransportEvent;
use App\Modules\VehicleImport\Models\VehicleImport;
use App\Modules\VehicleImport\Models\VehicleImportOffer;
use App\Modules\VehicleImport\Models\VehicleImportRequest;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    config(['billing.peer_payments_enabled' => true]);

    Storage::fake('local');
    Storage::fake('public');
    Queue::fake();

    $this->owner = User::factory()->create(['name' => 'Ana Dueña', 'email' => 'ana@example.test']);
    $this->intruder = User::factory()->create(['name' => 'Beto Intruso', 'email' => 'beto@example.test']);
    $this->third = User::factory()->create(['name' => 'Carla Tercera', 'email' => 'carla@example.test']);

    $this->garage = Garage::factory()->for($this->owner)->create(['name' => 'Garaje de Ana']);
    $this->vehicle = Vehicle::factory()->for($this->garage)->create([
        'plate' => '1111AAA',
        'vin' => 'WVWZZZ1KZAW000001',
        'brand' => 'Seat',
        'model' => 'León',
        'year' => 2020,
        'fuel_type' => 'gasolina',
        'current_km' => 50000,
        'purchase_price' => 12345,
        'share_history' => true,
        'share_invoices' => true,
        'is_active' => true,
    ]);

    $this->photo = VehiclePhoto::factory()->create([
        'vehicle_id' => $this->vehicle->id,
        'category' => 'principal',
        'file_path' => "vehicles/{$this->vehicle->id}/principal.jpg",
        'sort_order' => 1,
    ]);
    $this->privatePhoto = VehiclePhoto::factory()->create([
        'vehicle_id' => $this->vehicle->id,
        'category' => 'daño',
        'file_path' => "vehicles/{$this->vehicle->id}/dano.jpg",
        'sort_order' => 2,
    ]);

    Storage::disk('local')->put("documents/{$this->vehicle->id}/factura.pdf", 'factura');
    $this->document = Document::create([
        'vehicle_id' => $this->vehicle->id,
        'type' => 'factura',
        'title' => 'Factura de Ana',
        'file_path' => "documents/{$this->vehicle->id}/factura.pdf",
        'file_size' => 7,
        'mime_type' => 'application/pdf',
    ]);

    $this->workshop = Workshop::factory()->create([
        'user_id' => $this->owner->id,
        'name' => 'Taller de Ana',
        'is_verified' => true,
    ]);

    $this->entry = MaintenanceEntry::create([
        'vehicle_id' => $this->vehicle->id,
        'document_id' => $this->document->id,
        'workshop_id' => $this->workshop->id,
        'type' => 'aceite',
        'title' => 'Cambio de aceite de Ana',
        'km_at_service' => 50000,
        'service_date' => '2026-01-10',
        'cost' => 120,
        'is_verified' => true,
    ]);

    Storage::disk('local')->put('maintenance/foto.jpg', 'foto');
    $this->maintenancePhoto = MaintenancePhoto::create([
        'maintenance_entry_id' => $this->entry->id,
        'file_path' => 'maintenance/foto.jpg',
    ]);

    $this->interval = $this->vehicle->maintenancePlanItems()->create([
        'type' => 'aceite',
        'interval_km' => 10000,
        'interval_months' => 12,
    ]);

    Storage::disk('local')->put('issues/foto.jpg', 'foto');
    $this->issue = VehicleIssue::create([
        'vehicle_id' => $this->vehicle->id,
        'title' => 'Avería de Ana',
        'description' => 'Ruido',
        'reported_date' => '2026-01-05',
        'km' => 50000,
        'photo_path' => 'issues/foto.jpg',
    ]);

    $this->expense = VehicleExpense::create([
        'vehicle_id' => $this->vehicle->id,
        'category' => 'combustible',
        'amount' => 50,
        'spent_at' => '2026-01-10',
    ]);

    $this->alertRule = AlertRule::create([
        'vehicle_id' => $this->vehicle->id,
        'type' => 'itv',
        'trigger_date' => now()->addDays(10),
        'advance_days' => 15,
    ]);

    $this->notification = Notification::create([
        'user_id' => $this->owner->id,
        'vehicle_id' => $this->vehicle->id,
        'type' => 'itv',
        'title' => 'ITV de Ana',
        'body' => 'Vence pronto',
        'channel' => 'in_app',
    ]);

    $this->reading = KmHistory::factory()->create([
        'vehicle_id' => $this->vehicle->id,
        'km' => 49000,
        'recorded_at' => '2025-12-01',
        'source' => 'manual',
    ]);

    $this->member = VehicleMember::create([
        'vehicle_id' => $this->vehicle->id,
        'user_id' => $this->third->id,
        'invited_by' => $this->owner->id,
        'token' => Str::random(64),
        'expires_at' => now()->addDays(7),
        'accepted_at' => now(),
    ]);
    $this->invite = VehicleMember::create([
        'vehicle_id' => $this->vehicle->id,
        'user_id' => null,
        'invited_by' => $this->owner->id,
        'token' => Str::random(64),
        'expires_at' => now()->addDays(7),
    ]);
    $this->shareLink = VehicleShareLink::create([
        'vehicle_id' => $this->vehicle->id,
        'name' => 'Enlace de Ana',
        'token' => Str::random(64),
        'can_view_history' => true,
    ]);
    $this->transfer = VehicleTransfer::create([
        'vehicle_id' => $this->vehicle->id,
        'from_user_id' => $this->owner->id,
        'token' => Str::random(64),
        'include_invoices' => true,
        'expires_at' => now()->addDays(14),
    ]);

    $this->review = WorkshopReview::create([
        'workshop_id' => $this->workshop->id,
        'user_id' => $this->third->id,
        'rating' => 5,
        'comment' => 'Bien',
        'work_type' => 'aceite',
    ]);
    $this->quote = WorkshopQuote::create([
        'workshop_id' => $this->workshop->id,
        'user_id' => $this->owner->id,
        'vehicle_id' => $this->vehicle->id,
        'work_type' => 'aceite',
        'message' => 'Quiero presupuesto',
        'vehicle_brand' => 'Seat',
        'vehicle_model' => 'León',
    ]);
    $this->claim = WorkshopClaim::create([
        'workshop_id' => $this->workshop->id,
        'user_id' => $this->third->id,
        'message' => 'Reclamación de prueba',
        'phone' => '600000000',
        'status' => WorkshopClaim::STATUS_PENDING,
    ]);

    $this->listing = MarketplaceListing::create([
        'user_id' => $this->owner->id,
        'vehicle_id' => $this->vehicle->id,
        'title' => 'Seat León de Ana',
        'description' => 'Muy cuidado',
        'price' => 9000,
        'currency' => 'EUR',
        'is_negotiable' => true,
        'location_city' => 'Huelva',
        'location_region' => 'Huelva',
        'status' => 'active',
        'expires_at' => now()->addDays(60),
    ]);

    $this->conversation = Conversation::create([
        'buyer_id' => $this->third->id,
        'seller_id' => $this->owner->id,
        'listing_id' => $this->listing->id,
        'subject' => 'Consulta sobre el coche',
        'status' => 'active',
        'last_message_at' => now(),
    ]);
    Message::create([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->third->id,
        'content' => '¿Sigue disponible?',
    ]);

    $this->provider = Provider::create([
        'user_id' => $this->owner->id,
        'business_name' => 'Proveedor de Ana',
        'type' => 'taller',
        'bio' => 'Bio pública',
        'is_verified' => true,
        'stripe_account_id' => 'acct_secret_ana',
    ]);
    $this->unverifiedProvider = Provider::create([
        'user_id' => $this->owner->id,
        'business_name' => 'Proveedor sin verificar',
        'type' => 'taller',
        'is_verified' => false,
    ]);

    $this->guide = Guide::create([
        'author_id' => $this->owner->id,
        'title' => 'Guía de Ana',
        'slug' => 'guia-de-ana',
        'summary' => 'Resumen',
        'body' => 'Cuerpo de la guía',
        'published_at' => now()->subDay(),
    ]);

    $this->tripRoute = TripRoute::create([
        'user_id' => $this->owner->id,
        'title' => 'Ruta de Ana',
        'region' => 'Huelva',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ]);
    $this->meetup = Meetup::create([
        'user_id' => $this->owner->id,
        'title' => 'Quedada de Ana',
        'description' => 'Descripción',
        'place' => 'Plaza',
        'city' => 'Huelva',
        'starts_at' => now()->addWeek(),
    ]);
    Storage::disk('local')->put('forum/quedada.jpg', 'foto');
    $this->meetupPhoto = $this->meetup->photos()->create(['file_path' => 'forum/quedada.jpg', 'user_id' => $this->owner->id]);
    $this->comment = $this->tripRoute->comments()->create([
        'user_id' => $this->owner->id,
        'body' => 'Comentario de Ana',
    ]);
    $this->clubCar = ClubCar::create([
        'vehicle_id' => $this->vehicle->id,
        'user_id' => $this->owner->id,
        'body' => 'Mi Seat León',
    ]);
    $this->topic = ForumTopic::create([
        'user_id' => $this->owner->id,
        'category' => 'general',
        'title' => 'Tema de Ana',
        'body' => 'Contenido del tema de Ana',
        'last_activity_at' => now(),
    ]);
    $this->reply = $this->topic->replies()->create([
        'user_id' => $this->owner->id,
        'body' => 'Respuesta de Ana',
    ]);
    Storage::disk('local')->put('forum/foto.jpg', 'foto');
    $this->forumPhoto = $this->reply->photos()->create(['file_path' => 'forum/foto.jpg']);

    $this->saleReport = SaleReport::create([
        'vehicle_id' => $this->vehicle->id,
        'token' => 'informe-de-ana',
        'score' => 90,
        'is_active' => true,
        'expires_at' => now()->addDays(30),
    ]);

    $this->exportFile = "user-data-{$this->owner->id}-2026-12-27.zip";
    Storage::disk('local')->put('exports/'.$this->exportFile, 'zip');

    $this->import = VehicleImport::create([
        'user_id' => $this->owner->id,
        'brand' => 'BMW',
        'model' => 'Serie 3',
        'year' => 2020,
        'origin_country' => 'DE',
        'current_step' => ImportStep::PURCHASE,
        'status' => 'pending',
        'step_completion' => [],
    ]);
    Storage::disk('local')->put("import-documents/{$this->import->id}/papel.pdf", 'pdf');
    $this->importDocument = $this->import->importDocuments()->create([
        'step' => 'purchase',
        'type' => 'compraventa',
        'file_path' => "import-documents/{$this->import->id}/papel.pdf",
    ]);
    $this->calculation = ImportCalculation::create([
        'user_id' => $this->owner->id,
        'purchase_price' => 1000,
        'breakdown' => [],
    ]);
    $this->milestone = ImportPaymentMilestone::create([
        'vehicle_import_id' => $this->import->id,
        'milestone' => 'H1_reserva',
        'amount' => 100,
        'status' => 'pending',
    ]);
    TransportEvent::create([
        'vehicle_import_id' => $this->import->id,
        'status' => 'pickup_scheduled',
        'occurred_at' => now(),
    ]);
    $this->importRequest = VehicleImportRequest::create([
        'user_id' => $this->owner->id,
        'brand' => 'BMW',
        'model' => 'Serie 3',
        'status' => 'open',
    ]);
    $this->offer = VehicleImportOffer::create([
        'vehicle_import_request_id' => $this->importRequest->id,
        'user_id' => $this->third->id,
        'price' => 1000,
        'status' => 'pending',
    ]);

    $this->protectedRoutes = [
        'admin.claims.approve' => ['PUT', route('admin.claims.approve', $this->claim)],
        'admin.claims.reject' => ['PUT', route('admin.claims.reject', $this->claim)],
        'alert-rules.update' => ['PUT', route('alert-rules.update', $this->alertRule)],
        'alert-rules.complete' => ['POST', route('alert-rules.complete', $this->alertRule)],
        'alert-rules.destroy' => ['DELETE', route('alert-rules.destroy', $this->alertRule)],
        'alert-rules.store' => ['POST', route('alert-rules.store', $this->vehicle)],
        'alerts.read' => ['POST', route('alerts.read', $this->notification)],
        'club.edit' => ['GET', route('club.edit', $this->vehicle)],
        'club.save' => ['PUT', route('club.save', $this->vehicle)],
        'club.destroy' => ['DELETE', route('club.destroy', $this->vehicle)],
        // Cada uno ve la actividad de su cuenta; sin sesión lleva a iniciar sesión.
        'community.activity' => ['GET', route('community.activity'), [200]],
        // El buscador común está abierto a cualquier cuenta, pero no filtra datos de otros.
        'community.search' => ['GET', route('community.search', ['q' => 'hola']), [200]],
        'community.visibility' => ['PUT', route('community.visibility', ['type' => 'topic', 'id' => $this->topic->id])],
        'community.moderation.suspend' => ['POST', route('community.moderation.suspend', $this->owner)],
        'community.moderation.lift' => ['DELETE', route('community.moderation.lift', $this->owner)],
        'community.photos.destroy' => ['DELETE', route('community.photos.destroy', $this->forumPhoto)],
        'community.photos.destroy.meetup' => ['DELETE', route('community.photos.destroy', $this->meetupPhoto)],
        'community.replies.update' => ['PUT', route('community.replies.update', $this->reply)],
        'community.replies.destroy' => ['DELETE', route('community.replies.destroy', $this->reply)],
        'community.comments.destroy' => ['DELETE', route('community.comments.destroy', $this->comment)],
        'community.update' => ['PUT', route('community.update', ['topic' => $this->topic->id])],
        'community.destroy' => ['DELETE', route('community.destroy', ['topic' => $this->topic->id])],
        'community.edit' => ['GET', route('community.edit', ['topic' => $this->topic->id])],
        'community.lock' => ['PUT', route('community.lock', ['topic' => $this->topic->id])],
        'community.solution.update' => ['PUT', route('community.solution.update', ['topic' => $this->topic->id])],
        'community.solution.destroy' => ['DELETE', route('community.solution.destroy', ['topic' => $this->topic->id])],
        // Solo cambian la cuenta de quien llama; con sesión ajena no tocan los datos de Ana.
        'ai-document-consent.store' => ['POST', route('ai-document-consent.store'), [302]],
        'ai-document-consent.destroy' => ['DELETE', route('ai-document-consent.destroy'), [302]],
        'data-export.download' => ['GET', route('data-export.download', $this->exportFile), [404]],
        'documents.show' => ['GET', route('documents.show', $this->document)],
        'documents.destroy' => ['DELETE', route('documents.destroy', $this->document)],
        'documents.file' => ['GET', route('documents.file', $this->document)],
        'documents.vehicle.index' => ['GET', route('documents.vehicle.index', $this->vehicle)],
        'documents.store' => ['POST', route('documents.store', $this->vehicle)],
        'documents.create' => ['GET', route('documents.create', $this->vehicle)],
        'documents.read.create' => ['GET', route('documents.read.create', $this->vehicle)],
        'documents.read.analyze' => ['POST', route('documents.read.analyze', $this->vehicle)],
        'documents.read.store' => ['POST', route('documents.read.store', $this->vehicle)],
        'vehicles.specs.update' => ['PUT', route('vehicles.specs.update', $this->vehicle)],
        'expenses.update' => ['PUT', route('expenses.update', $this->expense)],
        'expenses.destroy' => ['DELETE', route('expenses.destroy', $this->expense)],
        'expenses.index' => ['GET', route('expenses.index', $this->vehicle)],
        'expenses.store' => ['POST', route('expenses.store', $this->vehicle)],
        'garages.show' => ['GET', route('garages.show', $this->garage)],
        'garages.update' => ['PUT', route('garages.update', $this->garage)],
        'garages.destroy' => ['DELETE', route('garages.destroy', $this->garage)],
        'guides.update' => ['PUT', route('guides.update', $this->guide)],
        'guides.destroy' => ['DELETE', route('guides.destroy', $this->guide)],
        'guides.edit' => ['GET', route('guides.edit', $this->guide)],
        'imports.calculator.destroy' => ['DELETE', route('imports.calculator.destroy', $this->calculation)],
        'import.documents.show' => ['GET', route('import.documents.show', $this->importDocument)],
        'import.documents.destroy' => ['DELETE', route('import.documents.destroy', $this->importDocument)],
        'import.payments.milestone.release' => ['POST', route('import.payments.milestone.release', $this->milestone)],
        'imports.show' => ['GET', route('imports.show', $this->import)],
        'imports.update' => ['PUT', route('imports.update', $this->import)],
        'imports.destroy' => ['DELETE', route('imports.destroy', $this->import)],
        'import.confirm-delivery' => ['POST', route('import.confirm-delivery', $this->import)],
        'import.documents.store' => ['POST', route('import.documents.store', $this->import)],
        'imports.finish' => ['POST', route('imports.finish', $this->import)],
        'import.payments.milestone.create' => ['POST', route('import.payments.milestone.create', $this->import)],
        'imports.steps.toggle' => ['POST', route('imports.steps.toggle', ['import' => $this->import, 'step' => 'purchase'])],
        'imports.temporary-plate' => ['POST', route('imports.temporary-plate', $this->import)],
        'import.tracking.index' => ['GET', route('import.tracking.index', $this->import)],
        'import.tracking.store' => ['POST', route('import.tracking.store', $this->import)],
        'vehicle-import.offers.accept' => ['POST', route('vehicle-import.offers.accept', $this->offer)],
        'issues.destroy' => ['DELETE', route('issues.destroy', $this->issue)],
        'issues.close' => ['PUT', route('issues.close', $this->issue)],
        'issues.photo' => ['GET', route('issues.photo', $this->issue)],
        'issues.reopen' => ['PUT', route('issues.reopen', $this->issue)],
        'issues.store' => ['POST', route('issues.store', $this->vehicle)],
        'vehicles.km.destroy' => ['DELETE', route('vehicles.km.destroy', $this->reading)],
        'vehicles.km.store' => ['POST', route('vehicles.km.store', $this->vehicle)],
        'maintenance.photo' => ['GET', route('maintenance.photo', $this->maintenancePhoto)],
        'maintenance.update' => ['PUT', route('maintenance.update', $this->entry)],
        'maintenance.destroy' => ['DELETE', route('maintenance.destroy', $this->entry)],
        'maintenance.edit' => ['GET', route('maintenance.edit', $this->entry)],
        'maintenance.invoice' => ['GET', route('maintenance.invoice', $this->entry)],
        'maintenance.vehicle.index' => ['GET', route('maintenance.vehicle.index', $this->vehicle)],
        'maintenance.store' => ['POST', route('maintenance.store', $this->vehicle)],
        'maintenance-plan.store' => ['POST', route('maintenance-plan.store', $this->vehicle)],
        'maintenance-plan.propose' => ['POST', route('maintenance-plan.propose', $this->vehicle)],
        'maintenance-plan.update' => ['PUT', route('maintenance-plan.update', ['vehicle' => $this->vehicle, 'interval' => $this->interval])],
        'maintenance-plan.destroy' => ['DELETE', route('maintenance-plan.destroy', ['vehicle' => $this->vehicle, 'interval' => $this->interval])],
        'maintenance-plan.confirm' => ['POST', route('maintenance-plan.confirm', ['vehicle' => $this->vehicle, 'interval' => $this->interval])],
        'maintenance.bulk' => ['GET', route('maintenance.bulk', $this->vehicle)],
        'maintenance.bulk.store' => ['POST', route('maintenance.bulk.store', $this->vehicle)],
        'maintenance.create' => ['GET', route('maintenance.create', $this->vehicle)],
        'itv.store' => ['POST', route('itv.store', $this->vehicle)],
        'itv.settings' => ['PUT', route('itv.settings', $this->vehicle)],
        'workshops.confirm' => ['PUT', route('workshops.confirm', $this->entry)],
        'workshops.claim' => ['POST', route('workshops.claim', $this->workshop)],
        'workshops.profile' => ['PUT', route('workshops.profile', $this->workshop)],
        'workshops.reviews.reply' => ['PUT', route('workshops.reviews.reply', ['workshop' => $this->workshop, 'review' => $this->review])],
        'workshops.reviews.reply.destroy' => ['DELETE', route('workshops.reviews.reply.destroy', ['workshop' => $this->workshop, 'review' => $this->review])],
        'workshops.verify' => ['PUT', route('workshops.verify', $this->workshop)],
        'quotes.respond' => ['PUT', route('quotes.respond', $this->quote)],
        'quotes.decline' => ['PUT', route('quotes.decline', $this->quote)],
        'quotes.cancel' => ['PUT', route('quotes.cancel', $this->quote)],
        'quotes.accept' => ['PUT', route('quotes.accept', $this->quote)],
        'quotes.reject' => ['PUT', route('quotes.reject', $this->quote)],
        'marketplace.update' => ['PATCH', route('marketplace.update', $this->listing)],
        'marketplace.destroy' => ['DELETE', route('marketplace.destroy', $this->listing)],
        'marketplace.edit' => ['GET', route('marketplace.edit', $this->listing)],
        'messaging.show' => ['GET', route('messaging.show', $this->conversation)],
        'messaging.archive' => ['POST', route('messaging.archive', $this->conversation)],
        'messaging.read' => ['POST', route('messaging.read', $this->conversation)],
        'messaging.reply' => ['POST', route('messaging.reply', $this->conversation)],
        'messaging.report' => ['POST', route('messaging.report', $this->conversation)],
        'messaging.block' => ['POST', route('messaging.block', $this->conversation)],
        'providers.update' => ['PUT', route('providers.update', $this->provider)],
        'providers.edit' => ['GET', route('providers.edit', $this->provider)],
        'shared.vehicles.show' => ['GET', route('shared.vehicles.show', $this->vehicle)],
        'shared.vehicles.issues.store' => ['POST', route('shared.vehicles.issues.store', $this->vehicle)],
        'shared.vehicles.km.store' => ['POST', route('shared.vehicles.km.store', $this->vehicle)],
        'shared.vehicles.leave' => ['DELETE', route('shared.vehicles.leave', $this->vehicle)],
        'shared.vehicles.maintenance.store' => ['POST', route('shared.vehicles.maintenance.store', $this->vehicle)],
        'shared.vehicles.invoice' => ['GET', route('shared.vehicles.invoice', [$this->vehicle, $this->entry])],
        'shared.vehicles.document' => ['GET', route('shared.vehicles.document', [$this->vehicle, $this->document])],
        'shared.vehicles.photo' => ['GET', route('shared.vehicles.photo', [$this->vehicle, $this->photo])],
        'shared.vehicles.job-photo' => ['GET', route('shared.vehicles.job-photo', [$this->vehicle, $this->maintenancePhoto])],
        'vehicles.show' => ['GET', route('vehicles.show', $this->vehicle)],
        'vehicles.update' => ['PUT', route('vehicles.update', $this->vehicle)],
        'vehicles.destroy' => ['DELETE', route('vehicles.destroy', $this->vehicle)],
        'vehicles.activate' => ['PUT', route('vehicles.activate', $this->vehicle)],
        'vehicles.deactivate' => ['PUT', route('vehicles.deactivate', $this->vehicle)],
        'vehicles.photos.index' => ['GET', route('vehicles.photos.index', $this->vehicle)],
        'vehicles.photos.store' => ['POST', route('vehicles.photos.store', $this->vehicle)],
        'vehicles.photos.update' => ['PUT', route('vehicles.photos.update', ['vehicle' => $this->vehicle, 'photo' => $this->photo])],
        'vehicles.photos.reorder' => ['POST', route('vehicles.photos.reorder', $this->vehicle)],
        'vehicles.photos.destroy' => ['DELETE', route('vehicles.photos.destroy', ['vehicle' => $this->vehicle, 'photo' => $this->photo])],
        'vehicles.photos.file' => ['GET', route('vehicles.photos.file', ['vehicle' => $this->vehicle, 'photo' => $this->privatePhoto])],
        'vehicles.photos.thumb' => ['GET', route('vehicles.photos.thumb', ['vehicle' => $this->vehicle, 'photo' => $this->privatePhoto])],
        'billing.invoices.download' => ['GET', route('billing.invoices.download', 999999), [403, 404]],
        'vehicles.photo.store' => ['POST', route('vehicles.photo.store', $this->vehicle)],
        'vehicles.photo.destroy' => ['DELETE', route('vehicles.photo.destroy', $this->vehicle)],
        'vehicles.edit' => ['GET', route('vehicles.edit', $this->vehicle)],
        'vehicles.parts.update' => ['PUT', route('vehicles.parts.update', $this->vehicle)],
        'vehicles.share.update' => ['PUT', route('vehicles.share.update', $this->vehicle)],
        'vehicles.share.regenerate' => ['POST', route('vehicles.share.regenerate', $this->vehicle)],
        'vehicles.share.qr' => ['GET', route('vehicles.share.qr', $this->vehicle)],
        'vehicles.transfer.store' => ['POST', route('vehicles.transfer.store', $this->vehicle)],
        'vehicles.transfer.destroy' => ['DELETE', route('vehicles.transfer.destroy', $this->vehicle)],
        'vehicles.report' => ['GET', route('vehicles.report', $this->vehicle)],
        'vehicles.members.store' => ['POST', route('vehicles.members.store', $this->vehicle)],
        'vehicles.members.update' => ['PUT', route('vehicles.members.update', ['vehicle' => $this->vehicle, 'member' => $this->member])],
        'vehicles.members.destroy' => ['DELETE', route('vehicles.members.destroy', ['vehicle' => $this->vehicle, 'member' => $this->member])],
        'vehicles.share-links.store' => ['POST', route('vehicles.share-links.store', $this->vehicle)],
        'vehicles.share-links.destroy' => ['DELETE', route('vehicles.share-links.destroy', ['vehicle' => $this->vehicle, 'link' => $this->shareLink])],
        'trips.meetups.update' => ['PUT', route('trips.meetups.update', $this->meetup)],
        'trips.meetups.cancel' => ['POST', route('trips.meetups.cancel', $this->meetup)],
        'trips.meetups.edit' => ['GET', route('trips.meetups.edit', $this->meetup)],
        'trips.meetups.photos.store' => ['POST', route('trips.meetups.photos.store', $this->meetup)],
        'trips.routes.update' => ['PUT', route('trips.routes.update', $this->tripRoute)],
        'trips.routes.destroy' => ['DELETE', route('trips.routes.destroy', $this->tripRoute)],
        'trips.routes.edit' => ['GET', route('trips.routes.edit', $this->tripRoute)],
        'trips.routes.photos.store' => ['POST', route('trips.routes.photos.store', $this->tripRoute)],
    ];

    $this->publicByDesign = [
        'public.vehicles.show',
        'public.vehicles.invoice',
        'public.vehicles.job-photo',
        'public.vehicles.car-photo',
        'public.vehicles.document',
        'vehicles.qr',
        'api.vehicles.show',
        'api.vehicles.service-pack',
        'marketplace.public',
        'community.show',
        'community.photos.show',
        'guides.show',
        'providers.show',
        'workshops.public.show',
        'workshops.google-reviews',
        'trips.routes.show',
        'trips.routes.gpx',
        'vehicle-import.portfolio.show',
        'models.show',
        'profile.show',
        'profile.follow',
        'profile.unfollow',
        'profile.block',
        'profile.unblock',
        'messaging.start',
        'club.show',
        'community.enter',
        'trips.meetups.show',
        'trips.meetups.ics',
        'marketplace.show-listing',
        'vehicle-import.requests.show',
        'club.like',
        'community.follow',
        'community.unfollow',
        'community.replies.store',
        'community.comments.store',
        'community.replies.helpful.store',
        'community.replies.helpful.destroy',
        'community.similar',
        'trips.routes.mark',
        'trips.meetups.attend',
        'trips.meetups.leave',
        'marketplace.favorite',
        'providers.reviews.store',
        'workshops.review',
        'transfers.show',
        'transfers.accept',
        'shared.invites.show',
        'shared.invites.accept',
        'password.reset',
        'verification.verify',
        'subscription.checkout',
        'camera.validate',
        'camera.revoke',
        'marketplace.payment',
        'marketplace.checkout',
        'storage.local',
        'storage.local.upload',
        // Enlaces firmados y con caducidad: sin firma válida no abren ni cambian nada.
        'workshops.quick.show',
        'workshops.quick.confirm',
        'email.unsubscribe',
        'email.unsubscribe.confirm',
    ];
});

test('usuario B no puede ver, tocar, borrar ni descargar recursos de A', function () {
    actingAs($this->intruder);
    $failures = [];

    foreach ($this->protectedRoutes as $name => $case) {
        [$method, $url] = $case;
        $expected = $case[2] ?? [403, 404];
        $status = $this->call($method, $url)->getStatusCode();

        if (! in_array($status, $expected, true)) {
            $failures[] = "{$method} {$name} ({$url}) devolvió {$status}";
        }
    }

    expect($failures)->toBe([]);
});

test('sin sesión las rutas protegidas llevan a iniciar sesión', function () {
    foreach ($this->protectedRoutes as $name => [$method, $url]) {
        $response = $this->call($method, $url);

        expect($response->getStatusCode(), "{$method} {$name} ({$url})")->toBe(302)
            ->and((string) $response->headers->get('Location'))->toContain('/login');
    }
});

test('la descarga de factura da 404 con los cobros entre usuarios apagados', function () {
    config(['billing.peer_payments_enabled' => false]);

    $this->get(route('billing.invoices.download', 999999))->assertNotFound();

    actingAs($this->owner)->get(route('billing.invoices.download', 999999))->assertNotFound();
});

test('lo público a propósito sigue accesible para otro usuario', function () {
    actingAs($this->intruder);

    $allowedForB = [
        'public.vehicles.show' => ['GET', route('public.vehicles.show', $this->vehicle->qr_token), [200]],
        'vehicles.qr' => ['GET', route('vehicles.qr', $this->vehicle->qr_token), [200]],
        'api.vehicles.qr' => ['GET', url('/api/vehicles/qr/'.$this->vehicle->qr_token), [200]],
        'api.vehicles.show' => ['GET', route('api.vehicles.show', $this->vehicle->qr_token), [200]],
        'public.vehicles.invoice' => ['GET', route('public.vehicles.invoice', ['token' => $this->vehicle->qr_token, 'entry' => $this->entry->id]), [200]],
        'public.vehicles.job-photo' => ['GET', route('public.vehicles.job-photo', ['token' => $this->vehicle->qr_token, 'photo' => $this->maintenancePhoto->id]), [200]],
        'marketplace.public' => ['GET', route('marketplace.public', 'informe-de-ana'), [302]],
        'community.show' => ['GET', route('community.show', $this->topic), [200]],
        'community.photos.show' => ['GET', route('community.photos.show', $this->forumPhoto), [200]],
        'guides.show' => ['GET', route('guides.show', $this->guide->slug), [200]],
        'providers.show' => ['GET', route('providers.show', $this->provider), [200]],
        'workshops.public.show' => ['GET', route('workshops.public.show', $this->workshop), [200]],
        'workshops.google-reviews' => ['GET', route('workshops.google-reviews', $this->workshop), [503]],
        'trips.routes.show' => ['GET', route('trips.routes.show', $this->tripRoute), [200]],
        'trips.routes.gpx' => ['GET', route('trips.routes.gpx', $this->tripRoute), [200]],
        'vehicle-import.portfolio.show' => ['GET', route('vehicle-import.portfolio.show', $this->owner), [200]],
        'models.show' => ['GET', route('models.show', ['brand' => 'seat', 'model' => 'leon']), [200]],
        'profile.show' => ['GET', route('profile.show', $this->owner), [200]],
        'profile.follow' => ['POST', route('profile.follow', $this->owner), [302]],
        'profile.unfollow' => ['DELETE', route('profile.unfollow', $this->owner), [302]],
        'profile.block' => ['POST', route('profile.block', $this->owner), [302]],
        'profile.unblock' => ['DELETE', route('profile.unblock', $this->owner), [302]],
        'messaging.start' => ['POST', route('messaging.start', $this->owner), [302]],
        'club.show' => ['GET', route('club.show', $this->clubCar), [200]],
        'trips.meetups.show' => ['GET', route('trips.meetups.show', $this->meetup), [200]],
        'trips.meetups.ics' => ['GET', route('trips.meetups.ics', $this->meetup), [200]],
        'marketplace.show-listing' => ['GET', route('marketplace.show-listing', $this->listing), [200]],
        'vehicle-import.requests.show' => ['GET', route('vehicle-import.requests.show', $this->importRequest), [200]],
        'transfers.show' => ['GET', route('transfers.show', $this->transfer->token), [200]],
        'shared.invites.show' => ['GET', route('shared.invites.show', $this->invite->token), [200]],
        'club.like' => ['POST', route('club.like', $this->clubCar), [302]],
        'community.follow' => ['POST', route('community.follow', ['topic' => $this->topic->id]), [302]],
        'community.unfollow' => ['DELETE', route('community.unfollow', ['topic' => $this->topic->id]), [302]],
        'community.replies.store' => ['POST', route('community.replies.store', ['topic' => $this->topic->id]), [302]],
        'community.comments.store' => ['POST', route('community.comments.store', ['type' => 'route', 'id' => $this->tripRoute->id]), [302]],
        'community.replies.helpful.store' => ['POST', route('community.replies.helpful.store', $this->reply), [302]],
        'community.replies.helpful.destroy' => ['DELETE', route('community.replies.helpful.destroy', $this->reply), [302]],
        'community.similar' => ['GET', route('community.similar', ['title' => 'Tema de Ana']), [200]],
        'community.enter' => ['GET', route('community.enter', $this->topic), [302]],
        'trips.routes.mark' => ['POST', route('trips.routes.mark', $this->tripRoute), [302]],
        'trips.meetups.attend' => ['POST', route('trips.meetups.attend', $this->meetup), [302]],
        'trips.meetups.leave' => ['DELETE', route('trips.meetups.leave', $this->meetup), [302]],
        'marketplace.favorite' => ['POST', route('marketplace.favorite', $this->listing), [302]],
        'providers.reviews.store' => ['POST', route('providers.reviews.store', $this->provider), [302]],
        'workshops.review' => ['POST', route('workshops.review', $this->workshop), [302]],
    ];

    $failures = [];

    foreach ($allowedForB as $name => [$method, $url, $expected]) {
        $status = $this->call($method, $url)->getStatusCode();

        if (! in_array($status, $expected, true)) {
            $failures[] = "{$method} {$name} ({$url}) devolvió {$status}";
        }
    }

    expect($failures)->toBe([]);
});

test('los enlaces públicos con token funcionan sin sesión y las rutas con token ajeno no filtran', function () {
    $this->get(route('public.vehicles.show', $this->vehicle->qr_token))->assertOk();
    $this->get(route('public.vehicles.invoice', ['token' => $this->vehicle->qr_token, 'entry' => $this->entry->id]))->assertOk();
    $this->get(route('public.vehicles.job-photo', ['token' => $this->vehicle->qr_token, 'photo' => $this->maintenancePhoto->id]))->assertOk();
    $this->get(route('marketplace.public', 'informe-de-ana'))->assertRedirect(route('public.vehicles.show', $this->vehicle->qr_token));
    $this->get(route('community.show', $this->topic))->assertOk();
    $this->get(route('community.photos.show', $this->forumPhoto))->assertOk();
    $this->get(route('guides.show', $this->guide->slug))->assertOk();
    $this->get(route('providers.show', $this->provider))->assertOk();
    $this->get(route('workshops.public.show', $this->workshop))->assertOk();
    $this->get(route('trips.routes.show', $this->tripRoute))->assertOk();
    $this->get(route('vehicle-import.portfolio.show', $this->owner))->assertOk();

    $this->get(route('transfers.show', 'token-que-no-existe'))->assertRedirect(route('login'));
    actingAs($this->intruder);
    $this->get(route('public.vehicles.show', 'token-que-no-existe'))->assertNotFound();
    $this->get(route('transfers.show', 'token-que-no-existe'))->assertNotFound();
});

test('el anuncio de otro no enseña fotos privadas del coche', function () {
    actingAs($this->intruder);

    $this->get(route('marketplace.show-listing', $this->listing))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('listing.photos', [$this->photo->url])
            ->where('listing.photo', $this->photo->thumbnail_url));

    $this->get(route('marketplace.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('listings.data.0.photo', $this->photo->thumbnail_url));
});

test('no se guarda en favoritos un anuncio que no es público', function () {
    $draft = MarketplaceListing::create([
        'user_id' => $this->owner->id,
        'vehicle_id' => $this->vehicle->id,
        'title' => 'Borrador de Ana',
        'description' => 'Privado',
        'price' => 1000,
        'currency' => 'EUR',
        'is_negotiable' => true,
        'location_city' => 'Huelva',
        'location_region' => 'Huelva',
        'status' => 'draft',
    ]);

    actingAs($this->intruder)
        ->post(route('marketplace.favorite', $draft))
        ->assertNotFound();

    expect($draft->favorites()->count())->toBe(0);
});

test('el catalogo de proveedores no enseña cuentas de cobro ni fichas sin verificar', function () {
    $this->get(route('providers.show', $this->provider))
        ->assertOk()
        ->assertDontSee('acct_secret_ana');

    $this->get(route('providers.show', $this->unverifiedProvider))->assertNotFound();

    actingAs($this->intruder);
    $this->get(route('providers.show', $this->unverifiedProvider))->assertNotFound();
    $this->post(route('providers.reviews.store', $this->unverifiedProvider), [])->assertNotFound();

    actingAs($this->owner);
    $this->get(route('providers.show', $this->unverifiedProvider))->assertOk();
});

test('una solicitud de importación cerrada no se enseña a otros', function () {
    $closed = VehicleImportRequest::create([
        'user_id' => $this->owner->id,
        'brand' => 'Audi',
        'model' => 'A4',
        'status' => 'closed',
    ]);

    actingAs($this->intruder);
    $this->get(route('vehicle-import.requests.show', $closed))->assertForbidden();
    $this->get(route('vehicle-import.requests.show', $this->importRequest))->assertOk();
});

test('un usuario normal no entra en el panel de administración ni toca las claves de cobro', function () {
    actingAs($this->owner);

    $this->get(route('admin.dashboard'))->assertForbidden();
    $this->get(route('admin.stripe-keys'))->assertForbidden();
    $this->put(route('admin.stripe-keys.update'), ['secret' => 'x'])->assertForbidden();
});

test('el token de cámara solo vale para quien lo creó', function () {
    actingAs($this->owner);
    $token = $this->post(route('camera.auth'))->assertOk()->json('token');

    $this->flushSession();
    actingAs($this->intruder);
    $this->get(route('camera.validate', $token))->assertStatus(401);
    $this->delete(route('camera.revoke', $token))->assertOk();
});

test('todas las rutas con parámetro están clasificadas en este test', function () {
    $excludedPrefixes = ['_debugbar/', '_ignition/', 'telescope', 'horizon', 'livewire', 'pulse', 'sanctum', '_boost/'];
    $unnamedAllowed = [
        '#^api/vehicles/(decode-vin|models|versions)/#',
        '#^api/vehicles/qr/#',
        '#^m(/|$)#',
    ];
    $classified = collect($this->protectedRoutes)->keys()->merge($this->publicByDesign)->all();
    $missing = [];

    foreach (Route::getRoutes() as $route) {
        $uri = $route->uri();

        if (! str_contains($uri, '{') || collect($excludedPrefixes)->contains(fn (string $prefix) => str_starts_with($uri, $prefix))) {
            continue;
        }

        $action = $route->getActionName();

        if (! str_starts_with($action, 'App\\') && $action !== 'Closure') {
            continue;
        }

        $name = $route->getName();

        if ($name !== null) {
            if (! in_array($name, $classified, true)) {
                $missing[] = $route->methods()[0].' '.$uri.' ('.$name.')';
            }
        } elseif (! collect($unnamedAllowed)->contains(fn (string $pattern) => preg_match($pattern, $uri) === 1)) {
            $missing[] = $route->methods()[0].' '.$uri.' (sin nombre)';
        }
    }

    expect($missing)->toBe([]);
});
