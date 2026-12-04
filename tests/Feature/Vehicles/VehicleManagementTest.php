<?php

use App\Enums\VehicleStatus;
use App\Livewire\Vehicles\VehicleIndex;
use App\Models\FuelType;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Database\Seeders\ReferenceSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(ReferenceSeeder::class);
});

test('pj garasi dapat menambah kendaraan baru', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $type = VehicleType::query()->firstOrFail();
    $fuel = FuelType::query()->firstOrFail();

    Livewire::actingAs($pj)
        ->test(VehicleIndex::class)
        ->call('create')
        ->set('unit_code', 'TES-99')
        ->set('plate_number', 'B 9999 TST')
        ->set('vehicle_type_id', (string) $type->id)
        ->set('fuel_type_id', (string) $fuel->id)
        ->set('brand', 'Toyota')
        ->set('model', 'Hiace')
        ->set('year', '2023')
        ->set('initial_odometer', '1000')
        ->set('last_odometer', '2500')
        ->set('status', VehicleStatus::TERSEDIA->value)
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('vehicles', [
        'unit_code' => 'TES-99',
        'plate_number' => 'B 9999 TST',
        'last_odometer' => 2500,
    ]);
});

test('validasi kendaraan menolak nomor polisi ganda', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $this->seed(\Database\Seeders\VehicleSeeder::class);
    $existing = Vehicle::query()->firstOrFail();

    Livewire::actingAs($pj)
        ->test(VehicleIndex::class)
        ->call('create')
        ->set('unit_code', 'DUP-01')
        ->set('plate_number', $existing->plate_number)
        ->set('vehicle_type_id', (string) $existing->vehicle_type_id)
        ->set('fuel_type_id', (string) $existing->fuel_type_id)
        ->set('brand', 'Toyota')
        ->set('model', 'Hiace')
        ->set('year', '2023')
        ->set('initial_odometer', '0')
        ->set('last_odometer', '0')
        ->call('save')
        ->assertHasErrors('plate_number');
});

test('driver tidak dapat menyimpan kendaraan', function () {
    $driverUser = User::factory()->role('driver')->create();

    Livewire::actingAs($driverUser)
        ->test(VehicleIndex::class)
        ->call('create')
        ->assertForbidden();
});
