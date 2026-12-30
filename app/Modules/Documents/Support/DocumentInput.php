<?php

namespace App\Modules\Documents\Support;

final class DocumentInput
{
    /**
     * @param  array<int, array{text: ?string, imageBytes: ?string, imageMime: ?string}>  $extra
     */
    private function __construct(
        public readonly ?string $text,
        public readonly ?string $imageBytes,
        public readonly ?string $imageMime,
        public readonly array $extra = [],
    ) {}

    public static function text(string $text): self
    {
        return new self($text, null, null);
    }

    public static function image(string $bytes, string $mime): self
    {
        return new self(null, $bytes, $mime);
    }

    /**
     * Varias caras del mismo documento (por ejemplo, anverso y reverso de la ficha técnica).
     */
    public static function bundle(self ...$parts): self
    {
        $first = array_shift($parts);

        if ($first === null) {
            return new self(null, null, null);
        }

        $extra = [];

        foreach ($parts as $part) {
            foreach ($part->inputs() as $input) {
                $extra[] = $input;
            }
        }

        return new self($first->text, $first->imageBytes, $first->imageMime, $extra);
    }

    /**
     * @return array<int, array{text: ?string, imageBytes: ?string, imageMime: ?string}>
     */
    public function inputs(): array
    {
        return [
            ['text' => $this->text, 'imageBytes' => $this->imageBytes, 'imageMime' => $this->imageMime],
            ...$this->extra,
        ];
    }

    public function isImage(): bool
    {
        if ($this->imageBytes !== null) {
            return true;
        }

        foreach ($this->extra as $part) {
            if (($part['imageBytes'] ?? null) === null) {
                return false;
            }
        }

        return $this->extra !== [];
    }

    public function hasAnyImage(): bool
    {
        return $this->isImage() || $this->text === null;
    }
}
