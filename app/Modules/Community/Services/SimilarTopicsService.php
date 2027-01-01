<?php

namespace App\Modules\Community\Services;

use App\Modules\Community\Models\ForumTopic;
use App\Support\SearchText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SimilarTopicsService
{
    private const MAX_WORDS = 8;

    private const MAX_RESULTS = 5;

    private const STOPWORDS = [
        'para', 'como', 'pero', 'esta', 'este', 'esto', 'tiene', 'desde', 'cuando', 'donde',
        'porque', 'sobre', 'entre', 'hasta', 'todos', 'todo', 'otra', 'otro', 'muy', 'mas',
        'los', 'las', 'del', 'que', 'con', 'por', 'una', 'uno', 'unos', 'unas', 'sus', 'sin',
        'hay', 'son', 'fue', 'era', 'ser', 'estar', 'al', 'el', 'la', 'de', 'en', 'y', 'o',
        'a', 'e', 'u', 'mi', 'mis', 'me', 'se', 'lo', 'le', 'ya', 'si',
    ];

    /**
     * Temas visibles parecidos por las palabras del título; primero los de la misma marca y modelo.
     *
     * @return Collection<int, ForumTopic>
     */
    public function find(string $title, ?string $brand, ?string $model, ?int $excludeId = null): Collection
    {
        $words = $this->words($title);

        if ($words === []) {
            return collect();
        }

        $brand = $this->normalize($brand);
        $model = $this->normalize($model);

        return ForumTopic::visible()
            ->with('author:id,name')
            ->where(fn (Builder $query) => $query->where(function (Builder $matches) use ($words) {
                foreach ($words as $word) {
                    $like = SearchText::likePattern($word);
                    $matches->orWhereRaw(SearchText::like('title'), [$like])
                        ->orWhereRaw(SearchText::like('body'), [$like]);
                }
            }))
            ->when($excludeId !== null, fn (Builder $query) => $query->whereKeyNot($excludeId))
            ->when($brand !== null || $model !== null, fn (Builder $query) => $this->prioritizeSameCar($query, $brand, $model))
            ->orderByDesc('last_activity_at')
            ->orderByDesc('id')
            ->limit(self::MAX_RESULTS)
            ->get();
    }

    /** @return list<string> */
    private function words(string $title): array
    {
        $parts = preg_split('/[^\p{L}\p{N}]+/u', SearchText::normalize($title)) ?: [];
        $words = array_filter(
            $parts,
            fn (string $word) => mb_strlen($word) >= 3 && ! ctype_digit($word) && ! in_array($word, self::STOPWORDS, true),
        );

        return array_slice(array_values(array_unique($words)), 0, self::MAX_WORDS);
    }

    private function normalize(?string $value): ?string
    {
        $value = SearchText::normalize(trim((string) $value));

        return $value === '' ? null : $value;
    }

    private function prioritizeSameCar(Builder $query, ?string $brand, ?string $model): void
    {
        $cases = [];
        $bindings = [];
        $brandColumn = SearchText::column("COALESCE(brand, '')");
        $modelColumn = SearchText::column("COALESCE(model, '')");

        if ($brand !== null && $model !== null) {
            $cases[] = "WHEN {$brandColumn} = ? AND {$modelColumn} = ? THEN 0";
            array_push($bindings, $brand, $model);
        }

        if ($brand !== null) {
            $cases[] = "WHEN {$brandColumn} = ? THEN 1";
            $bindings[] = $brand;
        }

        if ($model !== null) {
            $cases[] = "WHEN {$modelColumn} = ? THEN 2";
            $bindings[] = $model;
        }

        $query->orderByRaw('CASE '.implode(' ', $cases).' ELSE 3 END', $bindings);
    }
}
