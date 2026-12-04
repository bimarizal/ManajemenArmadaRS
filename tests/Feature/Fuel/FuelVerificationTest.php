<?php

use App\Livewire\Fuel\FuelLogIndex;
use App\Models\Driver;
use App\Models\FuelLog;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\VehicleSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(ReferenceSeeder::class);
    $this->seed(VehicleSeeder::class);
});

function makePendingLog(): FuelLog
{
    $driverUser = User::factory()->role('driver')->create();
    $driver = Driver::query()->create([
        'user_id' => $driverUser->id,
        'sim_number' => 'SIM-'.uniqid(),
        'sim_type' => 'B1',
        'sim_valid_until' => now()->addYear(),
        'phone' => '0812',
        'is_active' => true,
    ]);
    $vehicle = Vehicle::query()->first();

    return FuelLog::query()->create([
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->id,
        'fuel_type_id' => $vehicle->fuel_type_id,
        'filled_at' => now()->toDateString(),
        'liters' => 20,
        'price_per_liter' => 10000,
        'total_cost' => 200000,
        'odometer' => 50000,
        'verification_status' => FuelLog::VERIFIKASI_PENDING,
    ]);
}

test('pj garasi dapat menyetujui laporan BBM', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $log = makePendingLog();

    Livewire::actingAs($pj)
        ->test(FuelLogIndex::class)
        ->call('openVerify', $log->id, 'disetujui')
        ->set('verificationNote', 'Sesuai nota')
        ->call('submitVerification')
        ->assertHasNoErrors();

    $log->refresh();

    expect($log->verification_status)->toBe(FuelLog::VERIFIKASI_DISETUJUI)
        ->and($log->verified_by)->toBe($pj->id)
        ->and($log->verification_note)->toBe('Sesuai nota');
});

test('pj garasi dapat menolak laporan BBM', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $log = makePendingLog();

    Livewire::actingAs($pj)
        ->test(FuelLogIndex::class)
        ->call('openVerify', $log->id, 'ditolak')
        ->set('verificationNote', 'Foto nota tidak jelas')
        ->call('submitVerification')
        ->assertHasNoErrors();

    expect($log->fresh()->verification_status)->toBe(FuelLog::VERIFIKASI_DITOLAK);
});

test('driver tidak dapat memverifikasi laporan BBM', function () {
    $log = makePendingLog();
    $driverUser = $log->driver->user;

    Livewire::actingAs($driverUser)
        ->test(FuelLogIndex::class)
        ->call('openVerify', $log->id)
        ->assertForbidden();
});

test('kasubag dapat melihat daftar BBM semua driver', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    makePendingLog();

    Livewire::actingAs($kasubag)
        ->test(FuelLogIndex::class)
        ->assertOk();
});
