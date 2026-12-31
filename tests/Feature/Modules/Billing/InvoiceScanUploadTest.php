<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\actingAs;

test('la pantalla de leer factura abre aunque no haya clave de OCR', function () {
    config()->set('services.ocr.api_key', null);
    $user = User::factory()->create();

    actingAs($user)->get(route('billing.invoices.scan.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Billing/InvoiceScan'));
});

test('la lectura de factura rechaza imágenes no permitidas y ficheros de más de 10 MB', function () {
    config()->set('services.ocr.api_key', 'test-key');
    Http::fake();
    $user = User::factory()->create();

    actingAs($user)->post(route('billing.invoices.scan.store'), [
        'invoice' => UploadedFile::fake()->image('animada.gif'),
    ])->assertSessionHasErrors('invoice');

    actingAs($user)->post(route('billing.invoices.scan.store'), [
        'invoice' => UploadedFile::fake()->create('factura.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors('invoice');

    actingAs($user)->post(route('billing.invoices.scan.store'), [
        'invoice' => UploadedFile::fake()->image('grande.jpg')->size(10241),
    ])->assertSessionHasErrors('invoice');
});
