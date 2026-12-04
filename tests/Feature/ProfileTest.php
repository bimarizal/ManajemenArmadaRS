<?php

use App\Models\User;
use Livewire\Volt\Volt;

test('halaman profil dapat ditampilkan', function () {
    $user = User::factory()->role('kasubag')->create();

    $this->actingAs($user)->get('/profile')
        ->assertOk()
        ->assertSeeVolt('profile.update-profile-information-form')
        ->assertSeeVolt('profile.update-password-form');
});

test('informasi profil dapat diperbarui', function () {
    $user = User::factory()->role('kasubag')->create();

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('name', 'Nama Baru')
        ->set('email', 'baru@contoh.test')
        ->call('updateProfileInformation')
        ->assertHasNoErrors()
        ->assertNoRedirect();

    $user->refresh();

    expect($user->name)->toBe('Nama Baru')
        ->and($user->email)->toBe('baru@contoh.test');
});

test('password dapat diubah', function () {
    $user = User::factory()->role('kasubag')->create();

    $this->actingAs($user);

    Volt::test('profile.update-password-form')
        ->set('current_password', 'password')
        ->set('password', 'passwordbaru123')
        ->set('password_confirmation', 'passwordbaru123')
        ->call('updatePassword')
        ->assertHasNoErrors();

    expect(\Illuminate\Support\Facades\Hash::check('passwordbaru123', $user->refresh()->password))->toBeTrue();
});
