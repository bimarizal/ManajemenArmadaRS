<?php

use App\Enums\VehicleStatus;
use App\Livewire\Usages\UsageControl;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleUsage;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\VehicleSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(ReferenceSeeder::class);
    $this->seed(VehicleSeeder::class);
});

function driverUser(): User
{
    $user = User::factory()->role('driver')->create();
    Driver::query()->create([
        'user_id' => $user->id,
        'sim_number' => 'SIM-'.uniqid(),
        'sim_type' => 'B1',
        'sim_valid_until' => now()->addYear(),
        'phone' => '0812',
        'is_active' => true,
    ]);

    return $user->fresh();
}

test('driver dapat memulai pemakaian unit tersedia', function () {
    $driver = driverUser();
    $vehicle = Vehicle::query()->where('status', VehicleStatus::TERSEDIA->value)->first();

    Livewire::actingAs($driver)
        ->test(UsageControl::class)
        ->call('start', $vehicle->id)
        ->assertHasNoErrors();

    expect($vehicle->fresh()->status)->toBe(VehicleStatus::SEDANG_DIPAKAI);

    $this->assertDatabaseHas('vehicle_usages', [
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->driver->id,
        'status' => VehicleUsage::STATUS_AKTIF,
    ]);
});

test('unit yang sedang dipakai tidak bisa dipakai driver lain (cegah double-booking)', function () {
    $driverA = driverUser();
    $driverB = driverUser();
    $vehicle = Vehicle::query()->where('status', VehicleStatus::TERSEDIA->value)->first();

    // A memakai unit
    Livewire::actingAs($driverA)->test(UsageControl::class)->call('start', $vehicle->id);

    // B mencoba memakai unit yang sama
    Livewire::actingAs($driverB)
        ->test(UsageControl::class)
        ->call('start', $vehicle->id)
        ->assertHasErrors('start');

    expect(VehicleUsage::query()->where('vehicle_id', $vehicle->id)->where('status', VehicleUsage::STATUS_AKTIF)->count())->toBe(1);
});

test('driver dapat menyelesaikan pemakaian dan unit kembali tersedia', function () {
    $driver = driverUser();
    $vehicle = Vehicle::query()->where('status', VehicleStatus::TERSEDIA->value)->first();

    $component = Livewire::actingAs($driver)->test(UsageControl::class)->call('start', $vehicle->id);

    $usage = VehicleUsage::query()->where('vehicle_id', $vehicle->id)->active()->first();

    $component->call('openEnd', $usage->id)
        ->set('end_odometer', (string) ((int) $usage->start_odometer + 50))
        ->call('end')
        ->assertHasNoErrors();

    expect($vehicle->fresh()->status)->toBe(VehicleStatus::TERSEDIA)
        ->and($usage->fresh()->status)->toBe(VehicleUsage::STATUS_SELESAI)
        ->and((float) $usage->fresh()->distance)->toBe(50.0);
});

test('pj garasi tidak memiliki izin mencatat pemakaian sebagai driver', function () {
    $pj = User::factory()->role('pj_garasi')->create();

    // PJ boleh melihat (usages.view_all) tetapi tidak punya izin "usages.use" untuk mencatat sebagai driver
    expect($pj->can('usages.use'))->toBeFalse();
    expect($pj->can('usages.view_all'))->toBeTrue();
});
