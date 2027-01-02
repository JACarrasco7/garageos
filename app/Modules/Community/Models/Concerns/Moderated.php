<?php

namespace App\Modules\Community\Models\Concerns;

use App\Models\User;
use App\Modules\Community\Models\ContentReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Lo que publica un usuario: tiene autor, se puede denunciar y un moderador lo puede ocultar.
 */
trait Moderated
{
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(ContentReport::class, 'reportable');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereNull('hidden_at');
    }

    /** Lo de perfiles ocultos o bloqueados no sale para los demás; su dueño sí lo ve. */
    public function scopeWithVisibleAuthor(Builder $query, User $viewer): Builder
    {
        $blocked = $viewer->blockedIds();

        return $query->whereDoesntHave('author', fn (Builder $author) => $author
            ->where(function (Builder $where) use ($viewer, $blocked) {
                $where->where(fn (Builder $hidden) => $hidden
                    ->where('profile_hidden', true)
                    ->where('id', '!=', $viewer->id));

                if ($blocked !== []) {
                    $where->orWhereIn('id', $blocked);
                }
            }));
    }

    public function authorName(): string
    {
        return $this->author?->name ?? 'Cuenta borrada';
    }

    /** En público nunca se enseña el nombre completo. */
    public function authorShortName(): string
    {
        return $this->author?->shortName() ?? 'Cuenta borrada';
    }

    protected static function bootModerated(): void
    {
        static::deleting(function (self $content): void {
            $content->reports()->delete();
        });
    }
}
