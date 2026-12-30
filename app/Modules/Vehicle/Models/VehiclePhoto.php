<?php

namespace App\Modules\Vehicle\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class VehiclePhoto extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'principal' => 'El coche',
        'frontal' => 'Frontal',
        'lateral' => 'Lateral',
        'trasero' => 'Trasera',
        'interior' => 'Interior',
        'motor' => 'Motor',
        'averia' => 'Avería',
        'daño' => 'Daño',
        'documento' => 'Documento',
        'antes_reparacion' => 'Antes de reparar',
        'despues_reparacion' => 'Después de reparar',
    ];

    /** Nunca salen en el enlace para compradores. */
    public const PRIVATE_CATEGORIES = ['averia', 'daño', 'documento', 'antes_reparacion', 'despues_reparacion'];

    protected $fillable = [
        'vehicle_id',
        'file_path',
        'category',
        'caption',
        'sort_order',
        'file_type',
        'file_size',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'file_size' => 'integer',
    ];

    protected $appends = ['url', 'thumbnail_url'];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function getUrlAttribute(): string
    {
        return $this->publicUrl($this->file_path);
    }

    public function getThumbnailUrlAttribute(): string
    {
        return $this->publicUrl($this->thumbnailPath());
    }

    public function thumbnailPath(): string
    {
        if ($this->isExternal()) {
            return $this->file_path;
        }

        $info = pathinfo($this->file_path);

        return "{$info['dirname']}/{$info['filename']}-thumb.".($info['extension'] ?? '');
    }

    private function publicUrl(string $path): string
    {
        return $this->isExternal() ? $path : asset('storage/'.$path);
    }

    private function isExternal(): bool
    {
        return str_starts_with($this->file_path, 'http');
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('created_at');
    }

    public function scopeByVehicle($query, $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    public function isPrivate(): bool
    {
        return in_array($this->category, self::PRIVATE_CATEGORIES, true);
    }

    public function response(): Response
    {
        if ($this->isExternal()) {
            return redirect()->away($this->file_path);
        }

        abort_unless(Storage::disk('public')->exists($this->file_path), 404);

        return Storage::disk('public')->response($this->file_path, basename($this->file_path), [
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
