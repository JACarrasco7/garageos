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

    public static function photoRulesFor(int $max): array
    {
        return [
            'photos' => ['required', 'array', 'min:1', 'max:'.$max],
            'photos.*' => self::PHOTO_ITEM_RULES,
        ];
    }

    public function photos(): MorphMany
    {
        return $this->morphMany(ForumPhoto::class, 'photoable')->orderBy('id');
    }

    public function remainingPhotos(int $limit, ?int $userId = null): int
    {
        $photos = $this->photos();

        if ($userId !== null) {
            $photos->where('user_id', $userId);
        }

        return max(0, $limit - $photos->count());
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

    public function coverPhotoUrl(): ?string
    {
        $photo = $this->relationLoaded('photos')
            ? $this->photos->first(fn (ForumPhoto $photo) => $photo->hidden_at === null)
            : $this->photos()->whereNull('hidden_at')->first();

        return $photo?->url();
    }

    protected static function bootHasPhotos(): void
    {
        static::deleting(function (self $content): void {
            $content->photos()->get()->each->delete();
        });
    }
}
