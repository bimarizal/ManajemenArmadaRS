<?php

use App\Livewire\Audit\AuditLogIndex;
use App\Livewire\Settings\SettingForm;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
});

test('kasubag dapat membuka halaman pengaturan', function () {
    $kasubag = User::factory()->role('kasubag')->create();

    Livewire::actingAs($kasubag)
        ->test(SettingForm::class)
        ->assertOk();
});

test('kasubag dapat menyimpan pengaturan', function () {
    $kasubag = User::factory()->role('kasubag')->create();

    Livewire::actingAs($kasubag)
        ->test(SettingForm::class)
        ->set('hospital_name', 'RSUD Kota Contoh')
        ->set('fuel_edit_window_hours', '12')
        ->set('anomaly_price_min', '6000')
        ->set('anomaly_price_max', '20000')
        ->call('save')
        ->assertHasNoErrors();

    expect(Setting::get(Setting::HOSPITAL_NAME))->toBe('RSUD Kota Contoh')
        ->and((string) Setting::get(Setting::FUEL_EDIT_WINDOW_HOURS))->toBe('12')
        ->and((string) Setting::get(Setting::ANOMALY_PRICE_MIN))->toBe('6000');
});

test('pengaturan menolak harga maksimum lebih kecil dari minimum', function () {
    $kasubag = User::factory()->role('kasubag')->create();

    Livewire::actingAs($kasubag)
        ->test(SettingForm::class)
        ->set('anomaly_price_min', '20000')
        ->set('anomaly_price_max', '5000')
        ->call('save')
        ->assertHasErrors('anomaly_price_max');
});

test('pengaturan menolak nama rumah sakit kosong', function () {
    $kasubag = User::factory()->role('kasubag')->create();

    Livewire::actingAs($kasubag)
        ->test(SettingForm::class)
        ->set('hospital_name', '')
        ->call('save')
        ->assertHasErrors('hospital_name');
});

test('pj garasi tidak dapat mengakses pengaturan', function () {
    $pj = User::factory()->role('pj_garasi')->create();

    expect($pj->can('settings.manage'))->toBeFalse();

    Livewire::actingAs($pj)
        ->test(SettingForm::class)
        ->assertForbidden();
});

test('driver tidak dapat mengakses pengaturan', function () {
    $driver = User::factory()->role('driver')->create();

    Livewire::actingAs($driver)
        ->test(SettingForm::class)
        ->assertForbidden();
});

test('kasubag dapat melihat audit log', function () {
    $kasubag = User::factory()->role('kasubag')->create();

    activity('test')->causedBy($kasubag)->log('Aktivitas uji coba');

    Livewire::actingAs($kasubag)
        ->test(AuditLogIndex::class)
        ->assertOk()
        ->assertSee('Aktivitas uji coba');
});

test('pj garasi tidak dapat melihat audit log', function () {
    $pj = User::factory()->role('pj_garasi')->create();

    expect($pj->can('audit.view'))->toBeFalse();

    Livewire::actingAs($pj)
        ->test(AuditLogIndex::class)
        ->assertForbidden();
});

test('driver tidak dapat melihat audit log', function () {
    $driver = User::factory()->role('driver')->create();

    Livewire::actingAs($driver)
        ->test(AuditLogIndex::class)
        ->assertForbidden();
});
