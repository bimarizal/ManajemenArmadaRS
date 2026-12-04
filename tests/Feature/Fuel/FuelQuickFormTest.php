<?php

use App\Livewire\Fuel\FuelQuickForm;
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

function makeDriver(?int $defaultVehicleId = null): User
{
    $user = User::factory()->role('driver')->create();

    Driver::query()->create([
        'user_id' => $user->id,
        'default_vehicle_id' => $defaultVehicleId,
        'sim_number' => 'SIM-'.uniqid(),
        'sim_type' => 'B1',
        'sim_valid_until' => now()->addYear(),
        'phone' => '0812',
        'is_active' => true,
    ]);

    return $user->fresh();
}

test('driver dengan unit default langsung masuk langkah 2 (hemat tap)', function () {
    $vehicle = Vehicle::query()->first();
    $driver = makeDriver($vehicle->id);

    Livewire::actingAs($driver)
        ->test(FuelQuickForm::class)
        ->assertSet('step', 2)
        ->assertSet('vehicle_id', (string) $vehicle->id);
});

test('driver tanpa unit default dengan satu unit aktif langsung ke langkah 2', function () {
    $vehicle = Vehicle::query()->first();
    $driver = makeDriver(null);

    // beri satu unit aktif agar bisa dipilih
    \App\Models\VehicleUsage::query()->create([
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->driver->id,
        'purpose' => 'Tugas',
        'started_at' => now(),
        'status' => \App\Models\VehicleUsage::STATUS_AKTIF,
    ]);

    // Hanya ada satu unit tersedia untuk driver -> otomatis ke langkah 2 (hemat tap)
    Livewire::actingAs($driver)
        ->test(FuelQuickForm::class)
        ->assertSet('step', 2)
        ->assertSet('vehicle_id', (string) $vehicle->id);
});

test('driver dengan beberapa unit memilih di langkah 1', function () {
    $vehicles = Vehicle::query()->orderBy('id')->take(2)->get();
    $driver = makeDriver($vehicles[0]->id);

    // unit kedua sedang dipakai driver -> dua pilihan
    \App\Models\VehicleUsage::query()->create([
        'vehicle_id' => $vehicles[1]->id,
        'driver_id' => $driver->driver->id,
        'purpose' => 'Tugas',
        'started_at' => now(),
        'status' => \App\Models\VehicleUsage::STATUS_AKTIF,
    ]);

    Livewire::actingAs($driver)
        ->test(FuelQuickForm::class)
        ->assertSet('step', 2) // default tetap terisi
        ->call('back')
        ->assertSet('step', 1)
        ->call('selectVehicle', $vehicles[1]->id)
        ->assertSet('step', 2)
        ->assertSet('vehicle_id', (string) $vehicles[1]->id);
});

test('driver dapat menyimpan laporan BBM dengan 3 input wajib', function () {
    $vehicle = Vehicle::query()->first();
    $driver = makeDriver($vehicle->id);

    Livewire::actingAs($driver)
        ->test(FuelQuickForm::class)
        ->set('liters', '30')
        ->set('odometer', (string) ((int) $vehicle->last_odometer + 250))
        ->set('price_per_liter', '10000')
        ->call('save')
        ->assertHasNoErrors();

    $log = FuelLog::query()->latest('id')->first();

    expect($log)->not->toBeNull()
        ->and((float) $log->liters)->toBe(30.0)
        ->and($log->total_cost)->toBe(300000)
        ->and($log->verification_status)->toBe(FuelLog::VERIFIKASI_PENDING)
        ->and($log->driver_id)->toBe($driver->driver->id);
});

test('driver dapat menyimpan BBM hanya dengan mengisi liter (prefill harga & odometer otomatis)', function () {
    $vehicle = Vehicle::query()->first();
    $driver = makeDriver($vehicle->id);

    // Simulasi driver tercepat: buka form, ketik liter, simpan.
    // Harga & odometer harus sudah terisi otomatis dan lolos validasi.
    $component = Livewire::actingAs($driver)
        ->test(FuelQuickForm::class)
        ->assertSet('step', 2);

    // Harga prefill harus bilangan bulat bersih (bukan "10000.00")
    expect($component->get('price_per_liter'))->toMatch('/^\d+$/')
        ->and($component->get('price_per_liter'))->not->toContain('.')
        ->and($component->get('odometer'))->not->toBe('');

    $component->set('liters', '25.5')->call('save')->assertHasNoErrors();

    $log = FuelLog::query()->latest('id')->first();

    expect($log)->not->toBeNull()
        ->and((float) $log->liters)->toBe(25.5)
        ->and($log->price_per_liter)->toBeGreaterThan(0)
        ->and($log->odometer)->toBeGreaterThan(0);
});

test('menyimpan BBM memperbarui odometer kendaraan', function () {
    $vehicle = Vehicle::query()->first();
    $driver = makeDriver($vehicle->id);
    $newOdometer = (int) $vehicle->last_odometer + 500;

    Livewire::actingAs($driver)
        ->test(FuelQuickForm::class)
        ->set('liters', '20')
        ->set('odometer', (string) $newOdometer)
        ->set('price_per_liter', '10000')
        ->call('save')
        ->assertHasNoErrors();

    expect((int) $vehicle->fresh()->last_odometer)->toBe($newOdometer);
});

test('validasi menolak liter kosong', function () {
    $vehicle = Vehicle::query()->first();
    $driver = makeDriver($vehicle->id);

    Livewire::actingAs($driver)
        ->test(FuelQuickForm::class)
        ->set('liters', '')
        ->set('odometer', '5000')
        ->set('price_per_liter', '10000')
        ->call('save')
        ->assertHasErrors('liters');
});

test('harga tidak wajar memicu flag anomali', function () {
    $vehicle = Vehicle::query()->first();
    $driver = makeDriver($vehicle->id);

    Livewire::actingAs($driver)
        ->test(FuelQuickForm::class)
        ->set('liters', '10')
        ->set('odometer', (string) ((int) $vehicle->last_odometer + 100))
        ->set('price_per_liter', '999999')
        ->call('save')
        ->assertHasNoErrors();

    $log = FuelLog::query()->latest('id')->first();

    expect($log->hasAnomaly())->toBeTrue()
        ->and($log->anomaly_flags)->toContain(FuelLog::ANOMALY_HARGA);
});

test('pj garasi tidak dapat mengakses form BBM driver', function () {
    $pj = User::factory()->role('pj_garasi')->create();

    Livewire::actingAs($pj)
        ->test(FuelQuickForm::class)
        ->assertForbidden();
});

test('driver tidak dapat mengisi BBM untuk unit yang bukan miliknya', function () {
    $vehicles = Vehicle::query()->orderBy('id')->get();
    $driver = makeDriver($vehicles[0]->id);
    $otherVehicle = $vehicles[1];

    Livewire::actingAs($driver)
        ->test(FuelQuickForm::class)
        ->set('vehicle_id', (string) $otherVehicle->id)
        ->set('liters', '10')
        ->set('odometer', '5000')
        ->set('price_per_liter', '10000')
        ->call('save')
        ->assertHasErrors('vehicle_id');

    expect(FuelLog::query()->count())->toBe(0);
});
