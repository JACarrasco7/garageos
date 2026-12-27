<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * Las fotos del foro pueden ocultarse: se guardan fuera de la carpeta pública y se sirven con permiso.
     */
    public function up(): void
    {
        DB::table('forum_photos')->orderBy('id')->each(function (object $photo) {
            $public = Storage::disk('public');

            if (! $public->exists($photo->file_path)) {
                return;
            }

            if (Storage::disk('local')->writeStream($photo->file_path, $public->readStream($photo->file_path))) {
                $public->delete($photo->file_path);
            }
        });
    }

    public function down(): void
    {
        DB::table('forum_photos')->orderBy('id')->each(function (object $photo) {
            $local = Storage::disk('local');

            if (! $local->exists($photo->file_path)) {
                return;
            }

            if (Storage::disk('public')->writeStream($photo->file_path, $local->readStream($photo->file_path))) {
                $local->delete($photo->file_path);
            }
        });
    }
};
