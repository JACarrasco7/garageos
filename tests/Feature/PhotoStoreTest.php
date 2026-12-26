<?php

use App\Support\PhotoStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Como lo entrega Windows cuando no puede resolver la carpeta temporal. */
function subidaSinRutaReal(string $contents, string $name, string $mime): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'subida');
    file_put_contents($path, $contents);

    return new class($path, $name, $mime, null, true) extends UploadedFile
    {
        public function getRealPath(): string|false
        {
            return false;
        }
    };
}

test('se guarda la foto y el PDF aunque PHP no sepa la ruta real del temporal', function () {
    Storage::fake('local');
    $photo = UploadedFile::fake()->image('factura.jpg', 300, 200)->getContent();

    $saved = PhotoStore::storeDocument(subidaSinRutaReal($photo, 'factura.jpg', 'image/jpeg'), 'documents/1');
    $pdf = PhotoStore::storeDocument(subidaSinRutaReal("%PDF-1.4\n%%EOF", 'poliza.pdf', 'application/pdf'), 'documents/1');

    Storage::disk('local')->assertExists([$saved, $pdf]);
    expect($pdf)->toEndWith('.pdf');
});
