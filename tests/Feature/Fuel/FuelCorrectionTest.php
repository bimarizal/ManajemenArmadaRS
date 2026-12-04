<?php

use App\Livewire\Fuel\FuelLogIndex;
use App\Models\Driver;
use App\Models\FuelLog;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\VehicleSeeder;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(ReferenceSeeder::class);
    $this->seed(VehicleSeeder::class);
});

function correctionLog(): FuelLog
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
        'verification_status' => FuelLog::VERIFIKASI_DISETUJUI,
    ]);
}

test('kasubag dapat mengoreksi BBM dengan alasan wajib', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $log = correctionLog();

    Livewire::actingAs($kasubag)
        ->test(FuelLogIndex::class)
        ->call('openCorrect', $log->id)
        ->set('correctionLiters', '25')
        ->set('correctionPricePerLiter', '12000')
        ->set('correctionOdometer', '50100')
        ->set('correctionReason', 'Salah input liter, seharusnya 25 L sesuai nota SPBU.')
        ->call('submitCorrection')
        ->assertHasNoErrors();

    $log->refresh();

    expect((float) $log->liters)->toBe(25.0)
        ->and($log->total_cost)->toBe(300000)
        ->and($log->odometer)->toBe(50100)
        ->and($log->correction_reason)->toBe('Salah input liter, seharusnya 25 L sesuai nota SPBU.')
        ->and($log->corrected_by)->toBe($kasubag->id)
        ->and($log->corrected_at)->not->toBeNull();
});

test('koreksi tanpa alasan ditolak', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $log = correctionLog();
    $originalLiters = (float) $log->liters;

    Livewire::actingAs($kasubag)
        ->test(FuelLogIndex::class)
        ->call('openCorrect', $log->id)
        ->set('correctionLiters', '30')
        ->set('correctionReason', '')
        ->call('submitCorrection')
        ->assertHasErrors('correctionReason');

    expect((float) $log->fresh()->liters)->toBe($originalLiters);
});

test('alasan koreksi terlalu pendek ditolak', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $log = correctionLog();

    Livewire::actingAs($kasubag)
        ->test(FuelLogIndex::class)
        ->call('openCorrect', $log->id)
        ->set('correctionReason', 'salah')
        ->call('submitCorrection')
        ->assertHasErrors('correctionReason');
});

test('koreksi tercatat di audit log beserta alasan', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $log = correctionLog();

    Livewire::actingAs($kasubag)
        ->test(FuelLogIndex::class)
        ->call('openCorrect', $log->id)
        ->set('correctionLiters', '22')
        ->set('correctionPricePerLiter', '10500')
        ->set('correctionOdometer', '50050')
        ->set('correctionReason', 'Pembulatan liter dari nota asli.')
        ->call('submitCorrection')
        ->assertHasNoErrors();

    $activity = Activity::query()->where('log_name', 'fuel')->latest('id')->first();

    expect($activity)->not->toBeNull()
        ->and($activity->causer_id)->toBe($kasubag->id)
        ->and($activity->properties['alasan'])->toBe('Pembulatan liter dari nota asli.')
        ->and((float) $activity->properties['sebelum']['liters'])->toBe(20.0)
        ->and((float) $activity->properties['sesudah']['liters'])->toBe(22.0);
});

test('pj garasi tidak dapat mengoreksi BBM', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $log = correctionLog();

    expect($pj->can('fuel.correct'))->toBeFalse();
    expect($pj->can('correct', $log))->toBeFalse();

    Livewire::actingAs($pj)
        ->test(FuelLogIndex::class)
        ->call('openCorrect', $log->id)
        ->assertForbidden();
});

test('driver tidak dapat mengoreksi BBM', function () {
    $log = correctionLog();
    $driverUser = $log->driver->user;

    expect($driverUser->can('correct', $log))->toBeFalse();
});
