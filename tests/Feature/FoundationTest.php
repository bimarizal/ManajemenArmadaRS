<?php

use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;

test('memiliki 3 role utama', function () {
    expect(\Spatie\Permission\Models\Role::query()->pluck('name')->all())
        ->toContain('kasubag', 'pj_garasi', 'driver');
});

test('menyediakan akun demo dari seeder', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);

    $kasubag = User::query()->where('username', 'kasubag')->first();
    $pj = User::query()->where('username', 'pjgarasi')->first();
    $driver = User::query()->where('username', 'driver')->first();

    expect($kasubag?->hasRole('kasubag'))->toBeTrue()
        ->and($pj?->hasRole('pj_garasi'))->toBeTrue()
        ->and($driver?->hasRole('driver'))->toBeTrue()
        ->and($driver?->driver)->not->toBeNull()
        ->and(Vehicle::query()->count())->toBeGreaterThanOrEqual(8);
});

test('mengarahkan dashboard sesuai role', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $pj = User::factory()->role('pj_garasi')->create();
    $driver = User::factory()->role('driver')->create();

    expect($kasubag->dashboardRoute())->toBe('kasubag.dashboard')
        ->and($pj->dashboardRoute())->toBe('pj.dashboard')
        ->and($driver->dashboardRoute())->toBe('driver.dashboard');
});

test('mengisi unit default driver dari seeder', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);

    $driver = Driver::query()->whereNotNull('default_vehicle_id')->first();

    expect($driver)->not->toBeNull()
        ->and($driver->defaultVehicle)->toBeInstanceOf(Vehicle::class);
});
