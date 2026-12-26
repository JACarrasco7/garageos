<?php

namespace App\Modules\Maintenance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MaintenancePhoto extends Model
{
    public const MAX_PER_ENTRY = 6;

    protected $fillable = ['maintenance_entry_id', 'file_path'];

    protected static function booted(): void
    {
        static::deleted(fn (MaintenancePhoto $photo) => DB::afterCommit(fn () => Storage::disk('local')->delete($photo->file_path)));
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(MaintenanceEntry::class, 'maintenance_entry_id');
    }

    public function response(): Response
    {
        abort_unless(Storage::disk('local')->exists($this->file_path), 404);

        return Storage::disk('local')->response($this->file_path, headers: [
            'Cache-Control' => 'private, max-age=86400',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
