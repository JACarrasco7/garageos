<?php

namespace App\Modules\Community\Models\Concerns;

use App\Modules\Community\Models\ForumPhoto;
use App\Support\PhotoStore;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;

trait HasPhotos
{
    public const MAX_PHOTOS = 4;

    public const PHOTO_RULES = [
        'photos' => ['nullable', 'array', 'max:'.self::MAX_PHOTOS],
        'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
    ];

    public function photos(): MorphMany
    {
        return $this->morphMany(ForumPhoto::class, 'photoable')->orderBy('id');
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function addPhotos(array $files): void
    {
        foreach ($files as $file) {
            $this->photos()->create(['file_path' => PhotoStore::store($file, 'forum', 'public')]);
        }
    }

    /**
     * @return array<int, array{id: int, url: string}>
     */
    public function photoList(): array
    {
        return $this->photos->map(fn (ForumPhoto $photo) => ['id' => $photo->id, 'url' => $photo->url()])->all();
    }

    protected static function bootHasPhotos(): void
    {
        static::deleting(fn (self $content) => $content->photos()->get()->each->delete());
    }
}
