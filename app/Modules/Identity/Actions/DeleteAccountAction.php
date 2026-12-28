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
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\VehicleImport\Models\ImportDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeleteAccountAction
{
    public function execute(User $user): void
    {
        $vehicleIds = Vehicle::whereHas('garage', fn ($q) => $q->where('user_id', $user->id))
            ->pluck('id');

        $documentPaths = Document::whereIn('vehicle_id', $vehicleIds)->pluck('file_path')->filter()->all();
        $importPaths = ImportDocument::whereHas('vehicleImport', fn ($q) => $q->where('user_id', $user->id))->pluck('file_path')->all();
        $jobPhotoPaths = MaintenancePhoto::whereHas('entry', fn ($q) => $q->whereIn('vehicle_id', $vehicleIds))->pluck('file_path')->all();
        $issuePhotoPaths = VehicleIssue::whereIn('vehicle_id', $vehicleIds)->pluck('photo_path')->filter()->all();
        $photoPaths = VehiclePhoto::whereIn('vehicle_id', $vehicleIds)->pluck('file_path')->filter()->all();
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
            Vehicle::whereIn('id', $vehicleIds)->delete();
            $user->garages()->delete();
            $user->notifications()->delete();
            $user->subscriptions()->delete();
            UserFollow::where('follower_id', $user->id)
                ->orWhere('followed_id', $user->id)
                ->delete();
            $user->forceDelete();
        });

        $forumPhotos->each->delete();
        Storage::disk('local')->delete([...$documentPaths, ...$importPaths, ...$jobPhotoPaths, ...$issuePhotoPaths]);
        Storage::disk('local')->delete($exportFiles);
        Storage::disk('public')->delete($photoPaths);
        Storage::disk('public')->delete($this->thumbnailPaths($photoPaths));
    }

    private function exportFilesFor(int $userId): array
    {
        $pattern = sprintf('/^user-data-%d-\d{4}-\d{2}-\d{2}\.zip$/', $userId);

        return collect(Storage::disk('local')->files(ExportUserDataAction::DIRECTORY))
            ->filter(fn (string $path) => preg_match($pattern, basename($path)) === 1)
            ->values()
            ->all();
    }

    private function thumbnailPaths(array $photoPaths): array
    {
        return collect($photoPaths)
            ->map(function (string $path) {
                $info = pathinfo($path);

                return "{$info['dirname']}/{$info['filename']}-thumb.{$info['extension']}";
            })
            ->all();
    }
}
