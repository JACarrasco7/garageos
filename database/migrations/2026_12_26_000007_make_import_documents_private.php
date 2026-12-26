<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * Los papeles de las importaciones estaban en la carpeta pública: cualquiera con la dirección los abría.
     */
    public function up(): void
    {
        DB::table('import_documents')->orderBy('id')->each(function (object $document) {
            $public = Storage::disk('public');

            if (! $public->exists($document->file_path)) {
                return;
            }

            if (Storage::disk('local')->writeStream($document->file_path, $public->readStream($document->file_path))) {
                $public->delete($document->file_path);
            }
        });
    }

    public function down(): void {}
};
