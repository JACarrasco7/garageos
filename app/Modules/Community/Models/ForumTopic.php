<?php

namespace App\Modules\Community\Models;

use App\Modules\Community\Models\Concerns\HasPhotos;
use App\Modules\Community\Models\Concerns\Moderated;
use App\Modules\Maintenance\Models\VehicleIssue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ForumTopic extends Model
{
    use HasPhotos;
    use Moderated;

    public const CATEGORIES = [
        'averias' => 'Averías y dudas',
        'mantenimiento' => 'Mantenimiento',
        'modificaciones' => 'Modificaciones',
        'compra' => 'Comprar y vender',
        'general' => 'Charla',
    ];

    /** Rutas que ya existen en el foro y no pueden ser la dirección de un tema. */
    private const RESERVED_SLUGS = ['new', 'reports', 'similar'];

    protected $fillable = ['user_id', 'vehicle_issue_id', 'category', 'brand', 'model', 'engine', 'km', 'title', 'slug', 'body', 'last_activity_at'];

    protected $casts = [
        'replies_count' => 'integer',
        'solution_reply_id' => 'integer',
        'vehicle_issue_id' => 'integer',
        'km' => 'integer',
        'last_activity_at' => 'datetime',
        'locked_at' => 'datetime',
        'hidden_at' => 'datetime',
    ];

    public function replies(): HasMany
    {
        return $this->hasMany(ForumReply::class, 'topic_id');
    }

    public function vehicleIssue(): BelongsTo
    {
        return $this->belongsTo(VehicleIssue::class, 'vehicle_issue_id');
    }

    public function solutionReply(): BelongsTo
    {
        return $this->belongsTo(ForumReply::class, 'solution_reply_id');
    }

    public function follows(): HasMany
    {
        return $this->hasMany(ForumTopicFollow::class, 'topic_id');
    }

    public function isSolved(): bool
    {
        return $this->solution_reply_id !== null;
    }

    /**
     * Lo que se enseña de un tema en los listados: nada que identifique al autor.
     */
    public function summaryData(): array
    {
        return [
            ...$this->only(['id', 'slug', 'title', 'category', 'brand', 'model', 'engine', 'km', 'replies_count']),
            'solved' => $this->isSolved(),
            'author' => $this->authorShortName(),
            'created_at' => $this->created_at->toIso8601String(),
            'last_activity_at' => $this->last_activity_at->toIso8601String(),
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** La dirección legible manda; los enlaces antiguos con número siguen llegando. */
    public function resolveRouteBinding($value, $field = null)
    {
        if ($field !== null) {
            return parent::resolveRouteBinding($value, $field);
        }

        return static::query()->where('slug', $value)->first()
            ?? (ctype_digit((string) $value) ? static::query()->find($value) : null);
    }

    public static function uniqueSlug(string $title, ?int $exceptId = null): string
    {
        $base = trim(Str::slug($title), '-');

        if ($base === '' || is_numeric($base)) {
            $base = $base === '' ? 'tema' : 'tema-'.$base;
        }

        $base = mb_substr($base, 0, 150);
        $slug = $base;
        $suffix = 1;

        while (in_array($slug, self::RESERVED_SLUGS, true)
            || self::where('slug', $slug)->whereKeyNot($exceptId ?? 0)->exists()) {
            $slug = $base.'-'.(++$suffix);
        }

        return $slug;
    }

    public function markSolvedBy(ForumReply $reply): void
    {
        if ($reply->topic_id !== $this->id || $reply->hidden_at !== null) {
            return;
        }

        $this->forceFill(['solution_reply_id' => $reply->id])->save();
    }

    public function clearSolution(): void
    {
        if ($this->solution_reply_id !== null) {
            $this->forceFill(['solution_reply_id' => null])->save();
        }
    }

    public function clearSolutionIf(ForumReply $reply): void
    {
        if ($this->solution_reply_id === $reply->id) {
            $this->clearSolution();
        }
    }

    /**
     * Las respuestas ocultas no cuentan.
     */
    public function refreshActivity(): void
    {
        $this->forceFill([
            'replies_count' => $this->replies()->visible()->count(),
            'last_activity_at' => $this->replies()->visible()->max('created_at') ?? $this->created_at,
        ])->save();
    }

    protected static function booted(): void
    {
        static::creating(function (self $topic) {
            if (blank($topic->slug)) {
                $topic->slug = self::uniqueSlug($topic->title);
            }
        });

        static::deleting(fn (self $topic) => $topic->replies()->get()->each->delete());
    }
}
