<?php

use App\Livewire\Vehicles\VehicleHistory;
use App\Models\Driver;
use App\Models\FuelLog;
use App\Models\ProblemReport;
use App\Models\ServiceRecord;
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

function historyDriver(): Driver
{
    $user = User::factory()->role('driver')->create();

    return Driver::query()->create([
        'user_id' => $user->id,
        'sim_number' => 'SIM-'.uniqid(),
        'sim_type' => 'B1',
        'sim_valid_until' => now()->addYear(),
        'phone' => '0812',
        'is_active' => true,
    ]);
}

test('kasubag dapat membuka riwayat unit', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $vehicle = Vehicle::query()->first();

    Livewire::actingAs($kasubag)
        ->test(VehicleHistory::class, ['vehicle' => $vehicle])
        ->assertOk()
        ->assertSet('tab', 'ringkasan');
});

test('pj garasi dapat membuka riwayat unit', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $vehicle = Vehicle::query()->first();

    Livewire::actingAs($pj)
        ->test(VehicleHistory::class, ['vehicle' => $vehicle])
        ->assertOk();
});

test('driver tidak dapat membuka riwayat unit milik driver lain', function () {
    $driver = historyDriver();
    $otherDriver = historyDriver();
    $vehicle = Vehicle::query()->first();

    $otherDriver->update(['default_vehicle_id' => $vehicle->id]);

    Livewire::actingAs($driver->user)
        ->test(VehicleHistory::class, ['vehicle' => $vehicle])
        ->assertForbidden();
});

test('driver dapat membuka riwayat unit default-nya', function () {
    $driver = historyDriver();
    $vehicle = Vehicle::query()->first();

    $driver->update(['default_vehicle_id' => $vehicle->id]);

    Livewire::actingAs($driver->user)
        ->test(VehicleHistory::class, ['vehicle' => $vehicle])
        ->assertOk();
});

test('riwayat unit memuat data bbm dan servis kendaraan tersebut', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $vehicle = Vehicle::query()->first();
    $driver = historyDriver();

    FuelLog::query()->create([
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->id,
        'fuel_type_id' => $vehicle->fuel_type_id,
        'filled_at' => now()->toDateString(),
        'liters' => 30,
        'price_per_liter' => 10000,
        'total_cost' => 300000,
        'odometer' => 60000,
        'verification_status' => FuelLog::VERIFIKASI_DISETUJUI,
    ]);

    ServiceRecord::query()->create([
        'vehicle_id' => $vehicle->id,
        'service_type_id' => App\Models\ServiceType::query()->value('id'),
        'service_date' => now()->toDateString(),
        'description' => 'Servis rutin 60.000 km',
        'odometer' => 60000,
        'cost' => 750000,
    ]);

    $component = Livewire::actingAs($kasubag)->test(VehicleHistory::class, ['vehicle' => $vehicle]);

    expect($component->get('vehicle')->id)->toBe($vehicle->id);

    $component->call('selectTab', 'bbm')->assertSet('tab', 'bbm')->assertSee('30,00');
    $component->call('selectTab', 'servis')->assertSet('tab', 'servis')->assertSee('Servis rutin 60.000 km');
});

test('riwayat unit hanya menampilkan data kendaraan itu sendiri', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $vehicles = Vehicle::query()->take(2)->get();
    $driver = historyDriver();

    [$first, $second] = [$vehicles[0], $vehicles[1]];

    FuelLog::query()->create([
        'vehicle_id' => $first->id, 'driver_id' => $driver->id,
        'fuel_type_id' => $first->fuel_type_id, 'filled_at' => now()->toDateString(),
        'liters' => 11, 'price_per_liter' => 10000, 'total_cost' => 110000,
        'odometer' => 1000, 'verification_status' => FuelLog::VERIFIKASI_PENDING,
    ]);

    FuelLog::query()->create([
        'vehicle_id' => $second->id, 'driver_id' => $driver->id,
        'fuel_type_id' => $second->fuel_type_id, 'filled_at' => now()->toDateString(),
        'liters' => 77, 'price_per_liter' => 10000, 'total_cost' => 770000,
        'odometer' => 2000, 'verification_status' => FuelLog::VERIFIKASI_PENDING,
    ]);

    Livewire::actingAs($kasubag)
        ->test(VehicleHistory::class, ['vehicle' => $first])
        ->call('selectTab', 'bbm')
        ->assertSee('11,00')
        ->assertDontSee('77,00');
});

test('tab tidak dikenal diabaikan', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $vehicle = Vehicle::query()->first();

    Livewire::actingAs($kasubag)
        ->test(VehicleHistory::class, ['vehicle' => $vehicle])
        ->call('selectTab', 'tab-ngawur')
        ->assertSet('tab', 'ringkasan');
});

test('halaman riwayat unit dapat diakses lewat route', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $vehicle = Vehicle::query()->first();

    $this->actingAs($kasubag)
        ->get(route('vehicles.history', $vehicle))
        ->assertOk();
});
