<?php

namespace App\Modules\Guides\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Guide extends Model
{
    protected $fillable = ['author_id', 'title', 'slug', 'summary', 'body', 'published_at'];

    protected $casts = ['published_at' => 'datetime'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function html(): string
    {
        return Str::markdown($this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public static function uniqueSlug(string $title, ?int $exceptId = null): string
    {
        $base = Str::slug($title) ?: 'guia';
        $slug = $base;

        for ($i = 2; self::where('slug', $slug)->whereKeyNot($exceptId ?? 0)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
