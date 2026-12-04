<?php

use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\VehicleSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(ReferenceSeeder::class);
    $this->seed(VehicleSeeder::class);

    Storage::fake('local');
});

function documentWithFile(): VehicleDocument
{
    $vehicle = Vehicle::query()->first();

    Storage::disk('local')->put('vehicle-documents/stnk-uji.pdf', '%PDF-1.4 berkas uji');

    return VehicleDocument::query()->create([
        'vehicle_id' => $vehicle->id,
        'document_type' => VehicleDocument::TYPE_STNK,
        'document_number' => 'STNK-UJI-001',
        'issued_date' => now()->subYear()->toDateString(),
        'expired_date' => now()->addYear()->toDateString(),
        'file_path' => 'vehicle-documents/stnk-uji.pdf',
        'is_active' => true,
    ]);
}

test('pj garasi dapat mengunduh berkas dokumen', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $document = documentWithFile();

    $response = $this->actingAs($pj)->get(route('documents.download', $document));

    $response->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('attachment');
});

test('kasubag dapat mengunduh berkas dokumen', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $document = documentWithFile();

    $this->actingAs($kasubag)
        ->get(route('documents.download', $document))
        ->assertOk();
});

test('driver tidak dapat mengunduh berkas dokumen', function () {
    $driver = User::factory()->role('driver')->create();
    $document = documentWithFile();

    $this->actingAs($driver)
        ->get(route('documents.download', $document))
        ->assertForbidden();
});

test('tamu tidak dapat mengunduh berkas dokumen', function () {
    $document = documentWithFile();

    $this->get(route('documents.download', $document))
        ->assertRedirect(route('login'));
});

test('unduhan berkas yang hilang mengembalikan 404', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $document = documentWithFile();

    Storage::disk('local')->delete('vehicle-documents/stnk-uji.pdf');

    $this->actingAs($pj)
        ->get(route('documents.download', $document))
        ->assertNotFound();
});

test('fileUrl mengarah ke route ber-otorisasi, bukan URL disk privat', function () {
    $document = documentWithFile();

    expect($document->fileUrl())->toBe(route('documents.download', $document))
        ->and($document->fileUrl())->not->toContain('/storage/');
});

test('dokumen tanpa berkas tidak memiliki fileUrl', function () {
    $vehicle = Vehicle::query()->first();

    $document = VehicleDocument::query()->create([
        'vehicle_id' => $vehicle->id,
        'document_type' => VehicleDocument::TYPE_STNK,
        'issued_date' => now()->subYear()->toDateString(),
        'expired_date' => now()->addYear()->toDateString(),
        'is_active' => true,
    ]);

    expect($document->fileUrl())->toBeNull();
});
