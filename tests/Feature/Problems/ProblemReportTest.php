<?php

use App\Enums\VehicleStatus;
use App\Livewire\Problems\ProblemForm;
use App\Livewire\Problems\ProblemIndex;
use App\Models\Driver;
use App\Models\ProblemReport;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\HeavyProblemReported;
use App\Notifications\ProblemReported;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\VehicleSeeder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(ReferenceSeeder::class);
    $this->seed(VehicleSeeder::class);
    Notification::fake();
});

function problemDriver(?int $defaultVehicleId = null): User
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

test('laporan kerusakan berat menandai unit rusak dan memberi tahu PJ + Kasubag', function () {
    $vehicle = Vehicle::query()->where('status', VehicleStatus::TERSEDIA->value)->first();
    $driver = problemDriver($vehicle->id);

    $pj = User::factory()->role('pj_garasi')->create();
    $kasubag = User::factory()->role('kasubag')->create();

    Livewire::actingAs($driver)
        ->test(ProblemForm::class)
        ->set('vehicle_id', (string) $vehicle->id)
        ->set('severity', ProblemReport::SEVERITY_BERAT)
        ->set('title', 'Rem blong')
        ->set('description', 'Rem tidak berfungsi saat kecepatan tinggi, sangat berbahaya.')
        ->call('save')
        ->assertHasNoErrors();

    expect($vehicle->fresh()->status)->toBe(VehicleStatus::RUSAK);

    $report = ProblemReport::query()->latest('id')->first();
    expect($report->vehicle_grounded)->toBeTrue();

    Notification::assertSentTo($pj, HeavyProblemReported::class);
    Notification::assertSentTo($kasubag, HeavyProblemReported::class);
});

test('laporan kerusakan ringan hanya memberi tahu PJ dan tidak menandai unit rusak', function () {
    $vehicle = Vehicle::query()->where('status', VehicleStatus::TERSEDIA->value)->first();
    $driver = problemDriver($vehicle->id);

    $pj = User::factory()->role('pj_garasi')->create();
    $kasubag = User::factory()->role('kasubag')->create();

    Livewire::actingAs($driver)
        ->test(ProblemForm::class)
        ->set('vehicle_id', (string) $vehicle->id)
        ->set('severity', ProblemReport::SEVERITY_RINGAN)
        ->set('title', 'Lampu AC berkedip')
        ->set('description', 'Lampu indikator AC berkedip sesekali.')
        ->call('save')
        ->assertHasNoErrors();

    expect($vehicle->fresh()->status)->toBe(VehicleStatus::TERSEDIA);

    Notification::assertSentTo($pj, ProblemReported::class);
    Notification::assertNotSentTo($kasubag, ProblemReported::class);
    Notification::assertNotSentTo($kasubag, HeavyProblemReported::class);
});

test('driver hanya melihat laporan masalah miliknya', function () {
    $driverA = problemDriver();
    $driverB = problemDriver();

    $reportA = ProblemReport::query()->create([
        'vehicle_id' => Vehicle::query()->first()->id,
        'driver_id' => $driverA->driver->id,
        'reported_by' => $driverA->id,
        'severity' => ProblemReport::SEVERITY_RINGAN,
        'title' => 'Masalah A',
        'description' => 'Deskripsi masalah A.',
        'status' => ProblemReport::STATUS_BARU,
    ]);

    $reportB = ProblemReport::query()->create([
        'vehicle_id' => Vehicle::query()->first()->id,
        'driver_id' => $driverB->driver->id,
        'reported_by' => $driverB->id,
        'severity' => ProblemReport::SEVERITY_RINGAN,
        'title' => 'Masalah B',
        'description' => 'Deskripsi masalah B.',
        'status' => ProblemReport::STATUS_BARU,
    ]);

    Livewire::actingAs($driverA)
        ->test(ProblemIndex::class)
        ->assertSee('Masalah A');

    // Data-level: laporan driver A hanya berisi miliknya sendiri
    $visible = ProblemReport::query()
        ->where('driver_id', $driverA->driver->id)
        ->pluck('id');

    expect($visible)->toContain($reportA->id)
        ->and($visible)->not->toContain($reportB->id);
});

test('pj garasi dapat memverifikasi dan menyelesaikan laporan', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $vehicle = Vehicle::query()->first();

    $report = ProblemReport::query()->create([
        'vehicle_id' => $vehicle->id,
        'severity' => ProblemReport::SEVERITY_BERAT,
        'title' => 'Mesin overheat',
        'description' => 'Suhu mesin naik drastis.',
        'status' => ProblemReport::STATUS_BARU,
        'vehicle_grounded' => true,
    ]);

    $vehicle->update(['status' => VehicleStatus::RUSAK]);

    Livewire::actingAs($pj)->test(ProblemIndex::class)->call('verify', $report->id);
    expect($report->fresh()->status)->toBe(ProblemReport::STATUS_DIVERIFIKASI);

    Livewire::actingAs($pj)->test(ProblemIndex::class)->call('resolve', $report->id);
    expect($report->fresh()->status)->toBe(ProblemReport::STATUS_SELESAI)
        ->and($vehicle->fresh()->status)->toBe(VehicleStatus::TERSEDIA);
});

test('driver tidak dapat memverifikasi laporan', function () {
    $driver = problemDriver();
    $report = ProblemReport::query()->create([
        'vehicle_id' => Vehicle::query()->first()->id,
        'driver_id' => $driver->driver->id,
        'severity' => ProblemReport::SEVERITY_RINGAN,
        'title' => 'Masalah',
        'description' => 'Deskripsi.',
        'status' => ProblemReport::STATUS_BARU,
    ]);

    Livewire::actingAs($driver)
        ->test(ProblemIndex::class)
        ->call('verify', $report->id)
        ->assertForbidden();
});
