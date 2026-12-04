<?php

use App\Models\User;
use Livewire\Volt\Volt;

test('halaman login dapat ditampilkan', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSeeVolt('pages.auth.login');
});

test('user dapat login melalui form livewire', function () {
    $user = User::factory()->role('kasubag')->create();

    Volt::test('pages.auth.login')
        ->set('form.username', $user->username)
        ->set('form.password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('kasubag.dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('user tidak bisa login dengan password salah', function () {
    $user = User::factory()->create();

    Volt::test('pages.auth.login')
        ->set('form.username', $user->username)
        ->set('form.password', 'salah-password')
        ->call('login')
        ->assertHasErrors('form.username')
        ->assertNoRedirect();

    $this->assertGuest();
});

test('user dapat logout', function () {
    $user = User::factory()->role('kasubag')->create();

    $this->actingAs($user);

    Volt::test('layout.user-menu')
        ->call('logout')
        ->assertHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
});
