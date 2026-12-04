<?php

use App\Models\Driver;
use App\Models\User;

test('kasubag dapat membuka halaman kendaraan, driver, dan pengguna', function () {
    $kasubag = User::factory()->role('kasubag')->create();

    $this->actingAs($kasubag)->get(route('vehicles.index'))->assertOk();
    $this->actingAs($kasubag)->get(route('drivers.index'))->assertOk();
    $this->actingAs($kasubag)->get(route('users.index'))->assertOk();
});

test('pj garasi dapat mengakses kendaraan dan driver tetapi bukan manajemen pengguna', function () {
    $pj = User::factory()->role('pj_garasi')->create();

    $this->actingAs($pj)->get(route('vehicles.index'))->assertOk();
    $this->actingAs($pj)->get(route('drivers.index'))->assertOk();
    $this->actingAs($pj)->get(route('users.index'))->assertForbidden();
});

test('driver tidak dapat mengakses master data kendaraan, driver, dan pengguna', function () {
    $driverUser = User::factory()->role('driver')->create();
    Driver::query()->create([
        'user_id' => $driverUser->id,
        'sim_number' => 'SIM-TEST',
        'sim_type' => 'B1',
        'sim_valid_until' => now()->addYear(),
        'phone' => '0812',
        'is_active' => true,
    ]);

    $this->actingAs($driverUser)->get(route('vehicles.index'))->assertForbidden();
    $this->actingAs($driverUser)->get(route('drivers.index'))->assertForbidden();
    $this->actingAs($driverUser)->get(route('users.index'))->assertForbidden();
    $this->actingAs($driverUser)->get(route('driver.dashboard'))->assertOk();
});

test('setiap role diarahkan ke dashboard miliknya', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $pj = User::factory()->role('pj_garasi')->create();
    $driver = User::factory()->role('driver')->create();

    $this->actingAs($kasubag)->get('/dashboard')->assertRedirect(route('kasubag.dashboard'));
    $this->actingAs($pj)->get('/dashboard')->assertRedirect(route('pj.dashboard'));
    $this->actingAs($driver)->get('/dashboard')->assertRedirect(route('driver.dashboard'));
});

test('tamu diarahkan ke login', function () {
    $this->get(route('vehicles.index'))->assertRedirect(route('login'));
});
