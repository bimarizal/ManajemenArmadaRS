<?php

use App\Models\ServiceRecord;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\ServiceDue;
use App\Services\ReminderService;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\VehicleSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(ReferenceSeeder::class);
    $this->seed(VehicleSeeder::class);
});

function makeServiceRecord(Vehicle $vehicle, ?int $nextServiceInDays): ServiceRecord
{
    return ServiceRecord::query()->create([
        'vehicle_id' => $vehicle->id,
        'recorded_by' => User::factory()->role('pj_garasi')->create()->id,
        'service_date' => Carbon::today()->subMonths(5)->toDateString(),
        'odometer' => 10000,
        'description' => 'Servis berkala.',
        'cost' => 500000,
        'next_service_date' => $nextServiceInDays === null
            ? null
            : Carbon::today()->addDays($nextServiceInDays)->toDateString(),
    ]);
}

test('pengingat servis dikirim pada H-30/14/7/0', function () {
    Notification::fake();

    $vehicle = Vehicle::query()->first();
    $pj = User::factory()->role('pj_garasi')->create();
    $kasubag = User::factory()->role('kasubag')->create();

    makeServiceRecord($vehicle, 14);
    makeServiceRecord($vehicle, 7);
    makeServiceRecord($vehicle, 60); // di luar jendela

    $result = app(ReminderService::class)->runServiceReminders();

    expect($result)->toBe(2);
    Notification::assertSentTo($pj, ServiceDue::class);
    Notification::assertSentTo($kasubag, ServiceDue::class);
});

test('pengingat servis tidak dikirim dua kali', function () {
    Notification::fake();

    $vehicle = Vehicle::query()->first();
    User::factory()->role('pj_garasi')->create();
    makeServiceRecord($vehicle, 30);

    $service = app(ReminderService::class);

    expect($service->runServiceReminders())->toBe(1)
        ->and($service->runServiceReminders())->toBe(0)
        ->and($service->runServiceReminders())->toBe(0);
});

test('servis tanpa jadwal berikutnya tidak memicu pengingat', function () {
    Notification::fake();

    $vehicle = Vehicle::query()->first();
    User::factory()->role('pj_garasi')->create();
    makeServiceRecord($vehicle, null);

    expect(app(ReminderService::class)->runServiceReminders())->toBe(0);
});

test('pengingat servis terlambat dikirim harian tanpa duplikat', function () {
    Notification::fake();

    $vehicle = Vehicle::query()->first();
    User::factory()->role('pj_garasi')->create();
    makeServiceRecord($vehicle, -2);

    $service = app(ReminderService::class);

    expect($service->runServiceReminders())->toBe(1)
        ->and($service->runServiceReminders())->toBe(0);

    Carbon::setTestNow(Carbon::today()->addDay());

    expect($service->runServiceReminders())->toBe(1);

    Carbon::setTestNow();
});
