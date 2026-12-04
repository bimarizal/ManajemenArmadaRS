<?php

use App\Livewire\Fuel\FuelLogIndex;
use App\Models\Driver;
use App\Models\FuelLog;
use App\Models\FuelPeriodLock;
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

function periodLockableLog(string $status = FuelLog::VERIFIKASI_PENDING): FuelLog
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
        'period' => now()->format('Y-m'),
        'verification_status' => $status,
    ]);
}

test('kasubag dapat mengunci periode bbm yang sudah tervalidasi', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    periodLockableLog(FuelLog::VERIFIKASI_DISETUJUI);

    Livewire::actingAs($kasubag)
        ->test(FuelLogIndex::class)
        ->set('periodFilter', now()->format('Y-m'))
        ->call('lockPeriod')
        ->assertHasNoErrors();

    expect(FuelPeriodLock::isLocked(now()->format('Y-m')))->toBeTrue();
});

test('kunci periode ditolak bila masih ada laporan menunggu verifikasi', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    periodLockableLog(FuelLog::VERIFIKASI_PENDING);

    Livewire::actingAs($kasubag)
        ->test(FuelLogIndex::class)
        ->set('periodFilter', now()->format('Y-m'))
        ->call('lockPeriod')
        ->assertHasErrors('periodLock');

    expect(FuelPeriodLock::isLocked(now()->format('Y-m')))->toBeFalse();
});

test('verifikasi ditolak pada periode terkunci', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $log = periodLockableLog(FuelLog::VERIFIKASI_PENDING);
    FuelPeriodLock::lockPeriod($log->period, $kasubag);

    Livewire::actingAs($kasubag)
        ->test(FuelLogIndex::class)
        ->call('openVerify', $log->id, 'disetujui')
        ->call('submitVerification')
        ->assertHasErrors('verificationAction');

    expect($log->fresh()->verification_status)->toBe(FuelLog::VERIFIKASI_PENDING);
});

test('koreksi ditolak pada periode terkunci', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $log = periodLockableLog(FuelLog::VERIFIKASI_DISETUJUI);
    FuelPeriodLock::lockPeriod($log->period, $kasubag);

    Livewire::actingAs($kasubag)
        ->test(FuelLogIndex::class)
        ->call('openCorrect', $log->id)
        ->set('correctionLiters', '99')
        ->set('correctionReason', 'Mencoba koreksi setelah periode dikunci.')
        ->call('submitCorrection')
        ->assertHasErrors('correctionReason');

    expect((float) $log->fresh()->liters)->toBe(20.0);
});

test('kasubag dapat membuka kunci periode', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    periodLockableLog(FuelLog::VERIFIKASI_DISETUJUI);

    Livewire::actingAs($kasubag)
        ->test(FuelLogIndex::class)
        ->set('periodFilter', now()->format('Y-m'))
        ->call('lockPeriod')
        ->call('unlockPeriod')
        ->assertHasNoErrors();

    expect(FuelPeriodLock::isLocked(now()->format('Y-m')))->toBeFalse();
});

test('kunci dan buka kunci tercatat di audit log', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    periodLockableLog(FuelLog::VERIFIKASI_DISETUJUI);
    $period = now()->format('Y-m');

    Livewire::actingAs($kasubag)
        ->test(FuelLogIndex::class)
        ->set('periodFilter', $period)
        ->call('lockPeriod')
        ->call('unlockPeriod');

    $actions = Activity::query()
        ->where('log_name', 'fuel')
        ->get()
        ->pluck('properties')
        ->map(fn ($props) => $props['aksi'] ?? null)
        ->filter()
        ->values()
        ->all();

    expect($actions)->toContain('kunci')->toContain('buka-kunci');
});

test('pj garasi tidak dapat mengunci periode', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    periodLockableLog(FuelLog::VERIFIKASI_DISETUJUI);

    expect($pj->can('fuel.lock'))->toBeFalse();

    Livewire::actingAs($pj)
        ->test(FuelLogIndex::class)
        ->set('periodFilter', now()->format('Y-m'))
        ->call('lockPeriod')
        ->assertForbidden();
});

test('periode berbeda tidak saling mempengaruhi', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $current = now()->format('Y-m');
    $previous = now()->subMonth()->format('Y-m');

    FuelPeriodLock::lockPeriod($previous, $kasubag);

    expect(FuelPeriodLock::isLocked($previous))->toBeTrue()
        ->and(FuelPeriodLock::isLocked($current))->toBeFalse();
});
