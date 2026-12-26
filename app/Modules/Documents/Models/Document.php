<?php

namespace App\Modules\Documents\Models;

use App\Models\User;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Document extends Model
{
    use HasFactory;

    protected $hidden = ['file_path'];

    protected static function booted(): void
    {
        static::deleted(function (Document $document) {
            MaintenanceEntry::where('document_id', $document->id)->update(['document_id' => null]);

            if ($document->file_path) {
                DB::afterCommit(fn () => Storage::disk('local')->delete($document->file_path));
            }
        });
    }

    protected $fillable = [
        'vehicle_id',
        'type',
        'title',
        'file_path',
        'file_size',
        'mime_type',
        'km_at_time',
        'document_date',
        'expiry_date',
        'amount',
        'parsed_data',
        'extracted_text',
        'is_verified',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'km_at_time' => 'integer',
        'document_date' => 'date',
        'expiry_date' => 'date',
        'amount' => 'decimal:2',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'parsed_data' => 'array',
    ];

    /**
     * Get the vehicle that owns this document.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the user that verified this document.
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Check if the document is expired.
     */
    public function isExpired(): bool
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }

    public function daysUntilExpiry(): int
    {
        return $this->expiry_date ? now()->diffInDays($this->expiry_date, false) : 0;
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    public function scopeExpiringSoon($query, $days = 30)
    {
        return $query->whereNotNull('expiry_date')
            ->where('expiry_date', '>=', now())
            ->where('expiry_date', '<=', now()->addDays($days));
    }

    public function scopeExpired($query)
    {
        return $query->whereNotNull('expiry_date')
            ->where('expiry_date', '<', now());
    }
}
