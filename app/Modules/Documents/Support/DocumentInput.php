<?php

namespace App\Modules\Documents\Support;

final class DocumentInput
{
    private function __construct(
        public readonly ?string $text,
        public readonly ?string $imageBytes,
        public readonly ?string $imageMime,
    ) {}

    public static function text(string $text): self
    {
        return new self($text, null, null);
    }

    public static function image(string $bytes, string $mime): self
    {
        return new self(null, $bytes, $mime);
    }

    public function isImage(): bool
    {
        return $this->imageBytes !== null;
    }
}
