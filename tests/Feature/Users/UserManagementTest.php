<?php

use App\Livewire\Drivers\DriverIndex;
use App\Livewire\Users\UserIndex;
use App\Models\User;
use Database\Seeders\ReferenceSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(ReferenceSeeder::class);
});

test('pj garasi dapat menambah driver baru', function () {
    $pj = User::factory()->role('pj_garasi')->create();

    Livewire::actingAs($pj)
        ->test(DriverIndex::class)
        ->call('create')
        ->set('name', 'Budi Santoso')
        ->set('username', 'budisantoso')
        ->set('email', 'budi@simarga.test')
        ->set('password', 'rahasia123')
        ->set('phone', '081299998888')
        ->set('sim_number', 'SIM-999888')
        ->set('sim_type', 'B1')
        ->set('sim_valid_until', now()->addYears(2)->format('Y-m-d'))
        ->call('save')
        ->assertHasNoErrors();

    $user = User::query()->where('username', 'budisantoso')->first();

    expect($user)->not->toBeNull()
        ->and($user->hasRole('driver'))->toBeTrue()
        ->and($user->driver)->not->toBeNull()
        ->and($user->driver->sim_number)->toBe('SIM-999888');
});

test('kasubag dapat menambah pengguna dengan role pj garasi', function () {
    $kasubag = User::factory()->role('kasubag')->create();

    Livewire::actingAs($kasubag)
        ->test(UserIndex::class)
        ->call('create')
        ->set('name', 'Dewi Lestari')
        ->set('username', 'dewilestari')
        ->set('email', 'dewi@simarga.test')
        ->set('password', 'rahasia123')
        ->set('role', User::ROLE_PJ_GARASI)
        ->call('save')
        ->assertHasNoErrors();

    $user = User::query()->where('username', 'dewilestari')->first();

    expect($user)->not->toBeNull()
        ->and($user->hasRole('pj_garasi'))->toBeTrue();
});

test('pj garasi tidak dapat mengakses manajemen pengguna', function () {
    $pj = User::factory()->role('pj_garasi')->create();

    Livewire::actingAs($pj)
        ->test(UserIndex::class)
        ->assertForbidden();
});

test('driver tidak dapat mengakses data driver', function () {
    $driverUser = User::factory()->role('driver')->create();

    Livewire::actingAs($driverUser)
        ->test(DriverIndex::class)
        ->assertForbidden();
});
