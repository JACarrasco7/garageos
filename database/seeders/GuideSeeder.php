<?php

namespace Database\Seeders;

use App\Modules\Guides\Models\Guide;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Primeras guías. Entran como borrador: las publica quien administre después de revisarlas.
 */
class GuideSeeder extends Seeder
{
    public function run(): void
    {
        foreach (File::files(database_path('seeders/guides')) as $file) {
            [, $header, $body] = explode("---\n", str_replace("\r\n", "\n", $file->getContents()), 3);

            preg_match('/^title: "?(.+?)"?$/m', $header, $title);
            preg_match('/^summary: "?(.+?)"?$/m', $header, $summary);

            Guide::firstOrCreate(
                ['slug' => $file->getFilenameWithoutExtension()],
                ['title' => $title[1], 'summary' => $summary[1], 'body' => trim($body)],
            );
        }
    }
}
