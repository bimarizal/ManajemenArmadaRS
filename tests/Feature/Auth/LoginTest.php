<?php

use App\Models\User;
use Livewire\Volt\Volt;

test('bisa login dengan username', function () {
    $user = User::factory()->role('kasubag')->create(['username' => 'kasubagku', 'password' => 'rahasia123']);

    Volt::test('pages.auth.login')
        ->set('form.username', 'kasubagku')
        ->set('form.password', 'rahasia123')
        ->call('login')
        ->assertHasNoErrors();

    $this->assertAuthenticatedAs($user->fresh());
});

test('bisa login dengan email', function () {
    $user = User::factory()->role('driver')->create(['email' => 'driver@contoh.test', 'password' => 'rahasia123']);

    Volt::test('pages.auth.login')
        ->set('form.username', 'driver@contoh.test')
        ->set('form.password', 'rahasia123')
        ->call('login')
        ->assertHasNoErrors();

    $this->assertAuthenticatedAs($user->fresh());
});

test('menolak password salah', function () {
    User::factory()->create(['username' => 'salahpass', 'password' => 'rahasia123']);

    Volt::test('pages.auth.login')
        ->set('form.username', 'salahpass')
        ->set('form.password', 'salahbanget')
        ->call('login')
        ->assertHasErrors('form.username');

    $this->assertGuest();
});

test('menolak user nonaktif dengan pesan khusus', function () {
    User::factory()->inactive()->create(['username' => 'nonaktif', 'password' => 'rahasia123']);

    Volt::test('pages.auth.login')
        ->set('form.username', 'nonaktif')
        ->set('form.password', 'rahasia123')
        ->call('login')
        ->assertSet('form.errorMessage', 'Akun Anda dinonaktifkan. Hubungi Kasubag Rumah Tangga.');

    $this->assertGuest();
});

test('membatasi percobaan login berulang', function () {
    User::factory()->create(['username' => 'throttle', 'password' => 'rahasia123']);

    for ($i = 0; $i < 5; $i++) {
        Volt::test('pages.auth.login')
            ->set('form.username', 'throttle')
            ->set('form.password', 'salah')
            ->call('login');
    }

    Volt::test('pages.auth.login')
        ->set('form.username', 'throttle')
        ->set('form.password', 'salah')
        ->call('login')
        ->assertHasErrors('form.username');

    $this->assertGuest();
});
