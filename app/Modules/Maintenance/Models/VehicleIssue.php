<?php

namespace App\Modules\Maintenance\Models;

use App\Models\User;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class VehicleIssue extends Model
{
    protected $fillable = [
        'vehicle_id',
        'created_by',
        'maintenance_entry_id',
        'title',
        'description',
        'reported_date',
        'km',
        'photo_path',
        'closed_at',
    ];

    protected $hidden = ['created_by'];

    protected $casts = [
        'reported_date' => 'date',
        'km' => 'integer',
        'closed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::deleted(fn (VehicleIssue $issue) => DB::afterCommit(function () use ($issue) {
            if ($issue->photo_path) {
                Storage::disk('local')->delete($issue->photo_path);
            }
        }));
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function maintenanceEntry(): BelongsTo
    {
        return $this->belongsTo(MaintenanceEntry::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeOpen($query)
    {
        return $query->whereNull('closed_at');
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    public function close(?MaintenanceEntry $entry = null): void
    {
        $this->update([
            'closed_at' => $this->closed_at ?? now(),
            'maintenance_entry_id' => $entry?->id,
        ]);
    }

    public function reopen(): void
    {
        $this->update([
            'closed_at' => null,
            'maintenance_entry_id' => null,
        ]);
    }

    public function photoResponse(): Response
    {
        abort_unless($this->photo_path && Storage::disk('local')->exists($this->photo_path), 404);

        return Storage::disk('local')->response($this->photo_path, headers: [
            'Cache-Control' => 'private, max-age=86400',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
