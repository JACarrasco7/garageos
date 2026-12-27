<?php

namespace App\Modules\Community\Models;

use App\Modules\Community\Models\Concerns\Moderated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ForumPhoto extends Model
{
    use Moderated;

    protected $fillable = ['file_path', 'user_id'];

    protected $casts = ['hidden_at' => 'datetime'];

    public function photoable(): MorphTo
    {
        return $this->morphTo();
    }

    /** Se sirve por una ruta propia para no enseñar las fotos de lo oculto. */
    public function url(): string
    {
        return route('community.photos.show', $this);
    }

    public function response(): Response
    {
        abort_unless(Storage::disk('local')->exists($this->file_path), 404);

        return Storage::disk('local')->response($this->file_path, headers: [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $photo) => Storage::disk('local')->delete($photo->file_path));
    }
}
