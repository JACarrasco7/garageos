<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\Comment;
use App\Modules\Community\Models\ForumPhoto;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Models\UserFollow;
use App\Modules\Documents\Models\Document;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Support\OsmWorkshopData;
use App\Modules\Marketplace\Models\SaleReport;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\VehicleImport\Models\ImportDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeleteAccountAction
{
    public function __construct(private readonly OsmWorkshopData $osmData) {}

    public function execute(User $user): void
    {
        $vehicleIds = Vehicle::whereHas('garage', fn ($q) => $q->where('user_id', $user->id))
            ->pluck('id');

        $documentPaths = Document::whereIn('vehicle_id', $vehicleIds)->pluck('file_path')->filter()->all();
        $saleReportPaths = SaleReport::whereIn('vehicle_id', $vehicleIds)->pluck('pdf_path')->filter()->all();
        $importPaths = ImportDocument::whereHas('vehicleImport', fn ($q) => $q->where('user_id', $user->id))->pluck('file_path')->all();
        $jobPhotoPaths = MaintenancePhoto::whereHas('entry', fn ($q) => $q->whereIn('vehicle_id', $vehicleIds))->pluck('file_path')->all();
        $issuePhotoPaths = VehicleIssue::whereIn('vehicle_id', $vehicleIds)->pluck('photo_path')->filter()->all();
        $vehiclePhotos = VehiclePhoto::whereIn('vehicle_id', $vehicleIds)->get(['file_path', 'category']);
        $privatePhotoPaths = [];
        $publicPhotoPaths = [];

        foreach ($vehiclePhotos as $photo) {
            if (! $photo->file_path || str_starts_with($photo->file_path, 'http')) {
                continue;
            }

            $paths = [$photo->file_path, $photo->thumbnailPath()];

            if ($photo->isPrivate()) {
                $privatePhotoPaths = [...$privatePhotoPaths, ...$paths];
            } else {
                $publicPhotoPaths = [...$publicPhotoPaths, ...$paths];
            }
        }
        // El texto de las conversaciones se queda, sin nombre; las fotos que subió, no.
        $forumPhotos = ForumPhoto::where('user_id', $user->id)
            ->orWhereHasMorph('photoable', [ForumTopic::class, ForumReply::class, TripRoute::class, Meetup::class], fn ($q) => $q->where('user_id', $user->id))
            ->get();
        $exportFiles = $this->exportFilesFor($user->id);

        DB::transaction(function () use ($user, $vehicleIds) {
            Comment::purgeFor(ClubCar::class, ClubCar::whereIn('vehicle_id', $vehicleIds)->pluck('id'));
            Comment::purgeFor(TripRoute::class, TripRoute::where('user_id', $user->id)->pluck('id'));
            Comment::purgeFor(Meetup::class, Meetup::where('user_id', $user->id)->pluck('id'));
            Comment::where('user_id', $user->id)->get()->each->delete();

            Document::whereIn('vehicle_id', $vehicleIds)->delete();
            MaintenanceEntry::whereIn('vehicle_id', $vehicleIds)->delete();
            VehicleIssue::whereIn('vehicle_id', $vehicleIds)->delete();
            VehiclePhoto::whereIn('vehicle_id', $vehicleIds)->delete();
            SaleReport::whereIn('vehicle_id', $vehicleIds)->delete();
            Vehicle::whereIn('id', $vehicleIds)->delete();
            $user->garages()->delete();
            $user->pushSubscriptions()->delete();
            $user->notifications()->delete();
            $user->subscriptions()->delete();
            UserFollow::where('follower_id', $user->id)
                ->orWhere('followed_id', $user->id)
                ->delete();

            DB::table('user_blocks')
                ->where('blocker_id', $user->id)
                ->orWhere('blocked_id', $user->id)
                ->delete();

            foreach ([
                'ai_chat_messages', 'activity_logs', 'contacts', 'favorites', 'marketplace_favorites',
                'search_alerts', 'meetup_attendees', 'meetup_waitlist', 'trip_route_marks',
                'provider_reviews', 'workshop_claims', 'workshop_quotes',
                'workshop_reviews', 'import_calculations', 'forum_reply_helpful_votes', 'forum_topic_follows',
                'idempotency_records',
            ] as $table) {
                DB::table($table)->where('user_id', $user->id)->delete();
            }

            DB::table('vehicle_members')->where('user_id', $user->id)->orWhere('invited_by', $user->id)->delete();
            DB::table('vehicle_transfers')->where('from_user_id', $user->id)->orWhere('to_user_id', $user->id)->delete();
            DB::table('providers')->where('user_id', $user->id)->update(['user_id' => null]);
            $this->releaseWorkshops($user);

            // Lo que apuntó en coches de otros se queda, sin su nombre.
            foreach (['maintenance_entries', 'km_history', 'vehicle_issues'] as $table) {
                DB::table($table)->where('created_by', $user->id)->update(['created_by' => null]);
            }

            $user->forceDelete();
        });

        $forumPhotos->each->delete();
        Storage::disk('local')->delete([...$documentPaths, ...$importPaths, ...$jobPhotoPaths, ...$issuePhotoPaths, ...$privatePhotoPaths, ...$saleReportPaths]);
        Storage::disk('local')->delete($exportFiles);
        Storage::disk('public')->delete($publicPhotoPaths);
    }

    private function releaseWorkshops(User $user): void
    {
        foreach (Workshop::where('user_id', $user->id)->get() as $workshop) {
            if ($workshop->source === Workshop::SOURCE_OSM) {
                $public = $workshop->source_id !== null
                    ? $this->osmData->attributesForSource((string) $workshop->source_id)
                    : null;

                $workshop->forceFill([
                    ...($public ?? []),
                    'user_id' => null,
                    'is_verified' => true,
                    'description' => null,
                    'logo' => null,
                    'services' => null,
                    'brands' => null,
                ])->save();

                continue;
            }

            $workshop->forceFill([
                'user_id' => null,
                'is_verified' => false,
                'phone' => null,
                'email' => null,
                'website' => null,
                'description' => null,
            ])->save();
        }
    }

    private function exportFilesFor(int $userId): array
    {
        $pattern = sprintf('/^user-data-%d-\d{4}-\d{2}-\d{2}\.zip$/', $userId);

        return collect(Storage::disk('local')->files(ExportUserDataAction::DIRECTORY))
            ->filter(fn (string $path) => preg_match($pattern, basename($path)) === 1)
            ->values()
            ->all();
    }
}
