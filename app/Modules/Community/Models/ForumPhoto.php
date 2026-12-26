<?php

namespace App\Modules\Community\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

class ForumPhoto extends Model
{
    protected $fillable = ['file_path'];

    public function photoable(): MorphTo
    {
        return $this->morphTo();
    }

    public function url(): string
    {
        return asset('storage/'.$this->file_path);
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $photo) => Storage::disk('public')->delete($photo->file_path));
    }
}
