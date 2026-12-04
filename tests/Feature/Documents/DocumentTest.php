<?php

use App\Livewire\Documents\DocumentIndex;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Notifications\DocumentExpiring;
use App\Services\ReminderService;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\VehicleSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(ReferenceSeeder::class);
    $this->seed(VehicleSeeder::class);
});

function makeDocument(Vehicle $vehicle, int $daysUntilExpiry, array $overrides = []): VehicleDocument
{
    return VehicleDocument::query()->create(array_merge([
        'vehicle_id' => $vehicle->id,
        'document_type' => VehicleDocument::TYPE_PAJAK,
        'document_number' => 'PAJAK-'.uniqid(),
        'issued_date' => Carbon::today()->subYear()->toDateString(),
        'expired_date' => Carbon::today()->addDays($daysUntilExpiry)->toDateString(),
        'is_active' => true,
    ], $overrides));
}

test('pj garasi dapat menambahkan dokumen kendaraan', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $vehicle = Vehicle::query()->first();

    Livewire::actingAs($pj)
        ->test(DocumentIndex::class)
        ->call('create')
        ->set('vehicle_id', (string) $vehicle->id)
        ->set('document_type', VehicleDocument::TYPE_STNK)
        ->set('document_number', 'STNK-001')
        ->set('expired_date', Carbon::today()->addYear()->format('Y-m-d'))
        ->call('save')
        ->assertHasNoErrors();

    $document = VehicleDocument::query()->latest('id')->first();

    expect($document)->not->toBeNull()
        ->and($document->document_type)->toBe(VehicleDocument::TYPE_STNK)
        ->and($document->document_number)->toBe('STNK-001')
        ->and($document->vehicle_id)->toBe($vehicle->id);
});

test('validasi dokumen menolak jatuh tempo kosong', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $vehicle = Vehicle::query()->first();

    Livewire::actingAs($pj)
        ->test(DocumentIndex::class)
        ->call('create')
        ->set('vehicle_id', (string) $vehicle->id)
        ->set('expired_date', '')
        ->call('save')
        ->assertHasErrors('expired_date');

    expect(VehicleDocument::query()->count())->toBe(0);
});

test('driver tidak dapat mengakses modul dokumen', function () {
    $driver = User::factory()->role('driver')->create();

    expect($driver->can('documents.view'))->toBeFalse();

    Livewire::actingAs($driver)
        ->test(DocumentIndex::class)
        ->assertForbidden();
});

test('label sisa hari dokumen benar', function () {
    $vehicle = Vehicle::query()->first();

    $expired = makeDocument($vehicle, -5);
    $today = makeDocument($vehicle, 0);
    $future = makeDocument($vehicle, 45);

    expect($expired->daysUntilExpiry())->toBe(-5)
        ->and($expired->expiryLabel())->toBe('Lewat 5 hari')
        ->and($expired->isExpired())->toBeTrue()
        ->and($today->expiryLabel())->toBe('Jatuh tempo hari ini')
        ->and($future->expiryLabel())->toBe('45 hari lagi');
});

test('pengingat dokumen dikirim pada titik H-60/30/14/7/0', function () {
    Notification::fake();

    $vehicle = Vehicle::query()->first();
    $pj = User::factory()->role('pj_garasi')->create();
    $kasubag = User::factory()->role('kasubag')->create();

    makeDocument($vehicle, 14);
    makeDocument($vehicle, 7);
    makeDocument($vehicle, 45); // bukan titik pengingat

    $result = app(ReminderService::class)->runDocumentReminders();

    expect($result)->toBe(2);
    Notification::assertSentTo($pj, DocumentExpiring::class);
    Notification::assertSentTo($kasubag, DocumentExpiring::class);
});

test('pengingat dokumen tidak terkirim dua kali (tanpa duplikat)', function () {
    Notification::fake();

    $vehicle = Vehicle::query()->first();
    User::factory()->role('pj_garasi')->create();
    makeDocument($vehicle, 30);

    $service = app(ReminderService::class);

    $first = $service->runDocumentReminders();
    $second = $service->runDocumentReminders();
    $third = $service->runDocumentReminders();

    expect($first)->toBe(1)
        ->and($second)->toBe(0)
        ->and($third)->toBe(0);

    Notification::assertSentToTimes(User::query()->first(), DocumentExpiring::class, 1);
});

test('pengingat dokumen lewat jatuh tempo dikirim harian tanpa duplikat di hari yang sama', function () {
    Notification::fake();

    $vehicle = Vehicle::query()->first();
    User::factory()->role('pj_garasi')->create();
    makeDocument($vehicle, -3);

    $service = app(ReminderService::class);

    expect($service->runDocumentReminders())->toBe(1)
        ->and($service->runDocumentReminders())->toBe(0);

    // Hari berikutnya pengingat dikirim lagi
    Carbon::setTestNow(Carbon::today()->addDay());

    expect($service->runDocumentReminders())->toBe(1);

    Carbon::setTestNow();
});

test('dokumen tidak aktif tidak memicu pengingat', function () {
    Notification::fake();

    $vehicle = Vehicle::query()->first();
    User::factory()->role('pj_garasi')->create();
    makeDocument($vehicle, 7, ['is_active' => false]);

    expect(app(ReminderService::class)->runDocumentReminders())->toBe(0);
});

test('perintah simarga:send-reminders berjalan', function () {
    Notification::fake();

    $vehicle = Vehicle::query()->first();
    User::factory()->role('kasubag')->create();
    makeDocument($vehicle, 60);

    $this->artisan('simarga:send-reminders')
        ->expectsOutputToContain('Pengingat dokumen terkirim: 1')
        ->assertSuccessful();
});
