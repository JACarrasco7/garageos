<?php

namespace App\Modules\Community\Models\Concerns;

use App\Modules\Community\Models\ForumPhoto;
use App\Support\PhotoStore;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;

trait HasPhotos
{
    public const MAX_PHOTOS = 4;

    public const PHOTO_ITEM_RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:20480'];

    public const PHOTO_RULES = [
        'photos' => ['nullable', 'array', 'max:'.self::MAX_PHOTOS],
        'photos.*' => self::PHOTO_ITEM_RULES,
    ];

    public function photos(): MorphMany
    {
        return $this->morphMany(ForumPhoto::class, 'photoable')->orderBy('id');
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function addPhotos(array $files, ?int $userId = null): void
    {
        foreach ($files as $file) {
            $this->photos()->create([
                'file_path' => PhotoStore::store($file, 'forum', 'local'),
                'user_id' => $userId,
            ]);
        }
    }

    /**
     * @return array<int, array{id: int, url: string, mine?: bool, hidden?: bool}>
     */
    public function photoList(?int $viewerId = null, bool $includeHidden = false): array
    {
        $photos = $includeHidden ? $this->photos : $this->photos->whereNull('hidden_at');

        return $photos->map(fn (ForumPhoto $photo) => [
            'id' => $photo->id,
            'url' => $photo->url(),
            ...($viewerId !== null ? ['mine' => $photo->user_id === $viewerId] : []),
            ...($includeHidden ? ['hidden' => $photo->hidden_at !== null] : []),
        ])->values()->all();
    }

    protected static function bootHasPhotos(): void
    {
        static::deleting(fn (self $content) => $content->photos()->get()->each->delete());
    }
}
