<?php

namespace App\Modules\Documents\Support;

final class DocumentReadingResult
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public readonly array $data,
        public readonly string $provider,
        public readonly int $promptTokens,
        public readonly int $completionTokens,
        public readonly int $totalTokens,
        public readonly int $durationMs,
        public readonly string $model = '',
    ) {}
}
