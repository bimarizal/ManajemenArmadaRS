<?php

use App\Livewire\Services\ServiceRecordIndex;
use App\Livewire\Services\ServiceRequestIndex;
use App\Models\ServiceRecord;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Workshop;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\VehicleSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(ReferenceSeeder::class);
    $this->seed(VehicleSeeder::class);
});

function servicePayload(Vehicle $vehicle, array $overrides = []): array
{
    return array_merge([
        'vehicle_id' => (string) $vehicle->id,
        'service_type_id' => '',
        'workshop_id' => '',
        'title' => 'Servis berkala',
        'description' => 'Ganti oli dan filter, pemeriksaan menyeluruh.',
        'estimated_cost' => '500000',
        'requested_date' => now()->format('Y-m-d'),
        'priority' => ServiceRequest::PRIORITY_NORMAL,
    ], $overrides);
}

test('pj garasi dapat mengajukan servis', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $vehicle = Vehicle::query()->first();

    $component = Livewire::actingAs($pj)->test(ServiceRequestIndex::class);
    $component->call('create')->assertSet('showForm', true);

    foreach (servicePayload($vehicle) as $field => $value) {
        $component->set($field, $value);
    }

    $component->call('save')->assertHasNoErrors();

    $request = ServiceRequest::query()->latest('id')->first();

    expect($request)->not->toBeNull()
        ->and($request->status)->toBe(ServiceRequest::STATUS_DIAJUKAN)
        ->and($request->requested_by)->toBe($pj->id)
        ->and($request->request_number)->toStartWith('SRV-');
});

test('driver tidak dapat mengakses modul servis', function () {
    $driver = User::factory()->role('driver')->create();

    expect($driver->can('services.view'))->toBeFalse();

    Livewire::actingAs($driver)
        ->test(ServiceRequestIndex::class)
        ->assertForbidden();
});

test('kasubag dapat menyetujui pengajuan servis', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $pj = User::factory()->role('pj_garasi')->create();
    $vehicle = Vehicle::query()->first();

    $request = ServiceRequest::query()->create([
        'vehicle_id' => $vehicle->id,
        'requested_by' => $pj->id,
        'title' => 'Ganti kampas rem',
        'description' => 'Kampas rem sudah tipis.',
        'estimated_cost' => 600000,
        'requested_date' => now()->toDateString(),
        'priority' => ServiceRequest::PRIORITY_NORMAL,
        'status' => ServiceRequest::STATUS_DIAJUKAN,
    ]);

    Livewire::actingAs($kasubag)
        ->test(ServiceRequestIndex::class)
        ->call('openDecision', $request->id, 'disetujui')
        ->set('decisionNote', 'Setuju, segera dikerjakan.')
        ->call('submitDecision')
        ->assertHasNoErrors();

    $request->refresh();

    expect($request->status)->toBe(ServiceRequest::STATUS_DISETUJUI)
        ->and($request->decided_by)->toBe($kasubag->id)
        ->and($request->decision_note)->toBe('Setuju, segera dikerjakan.');
});

test('kasubag dapat menolak pengajuan servis', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $vehicle = Vehicle::query()->first();

    $request = ServiceRequest::query()->create([
        'vehicle_id' => $vehicle->id,
        'title' => 'Pengecatan body',
        'description' => 'Baret ringan di pintu.',
        'estimated_cost' => 3000000,
        'requested_date' => now()->toDateString(),
        'priority' => ServiceRequest::PRIORITY_NORMAL,
        'status' => ServiceRequest::STATUS_DIAJUKAN,
    ]);

    Livewire::actingAs($kasubag)
        ->test(ServiceRequestIndex::class)
        ->call('openDecision', $request->id, 'ditolak')
        ->set('decisionNote', 'Bukan prioritas.')
        ->call('submitDecision')
        ->assertHasNoErrors();

    expect($request->fresh()->status)->toBe(ServiceRequest::STATUS_DITOLAK);
});

test('pj garasi tidak memiliki izin menyetujui pengajuan servis', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $vehicle = Vehicle::query()->first();

    $request = ServiceRequest::query()->create([
        'vehicle_id' => $vehicle->id,
        'title' => 'Servis',
        'description' => 'Deskripsi.',
        'estimated_cost' => 100000,
        'requested_date' => now()->toDateString(),
        'priority' => ServiceRequest::PRIORITY_NORMAL,
        'status' => ServiceRequest::STATUS_DIAJUKAN,
    ]);

    expect($pj->can('services.approve'))->toBeFalse();
    expect($pj->can('approve', $request))->toBeFalse();
});

test('servis tidak dapat dicatat sebelum pengajuan disetujui', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $vehicle = Vehicle::query()->first();

    $request = ServiceRequest::query()->create([
        'vehicle_id' => $vehicle->id,
        'title' => 'Servis mesin',
        'description' => 'Mesin overheat.',
        'estimated_cost' => 900000,
        'requested_date' => now()->toDateString(),
        'priority' => ServiceRequest::PRIORITY_MENDESAK,
        'status' => ServiceRequest::STATUS_DIAJUKAN, // belum disetujui
    ]);

    Livewire::actingAs($pj)
        ->test(ServiceRecordIndex::class)
        ->call('create', $request->id)
        ->assertSet('showForm', false);

    expect(ServiceRecord::query()->count())->toBe(0);
});

test('pj garasi dapat mencatat servis dari pengajuan yang disetujui dan menandai selesai', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $kasubag = User::factory()->role('kasubag')->create();
    $vehicle = Vehicle::query()->first();

    $request = ServiceRequest::query()->create([
        'vehicle_id' => $vehicle->id,
        'title' => 'Servis mesin',
        'description' => 'Mesin overheat.',
        'estimated_cost' => 900000,
        'requested_date' => now()->toDateString(),
        'priority' => ServiceRequest::PRIORITY_MENDESAK,
        'status' => ServiceRequest::STATUS_DISETUJUI,
        'decided_by' => $kasubag->id,
        'decided_at' => now(),
    ]);

    $component = Livewire::actingAs($pj)->test(ServiceRecordIndex::class);
    $component->call('create', $request->id)
        ->assertSet('showForm', true)
        ->assertSet('vehicle_id', (string) $vehicle->id);

    $component->set('service_date', now()->format('Y-m-d'))
        ->set('description', 'Perbaikan radiator dan thermostat.')
        ->set('cost', '875000')
        ->call('save')
        ->assertHasNoErrors();

    $record = ServiceRecord::query()->latest('id')->first();

    expect($record)->not->toBeNull()
        ->and($record->service_request_id)->toBe($request->id)
        ->and($record->cost)->toBe(875000)
        ->and($record->recorded_by)->toBe($pj->id)
        ->and($request->fresh()->status)->toBe(ServiceRequest::STATUS_SELESAI);
});

test('mencatat servis mengembalikan unit dalam servis menjadi tersedia', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $vehicle = Vehicle::query()->first();
    $vehicle->update(['status' => \App\Enums\VehicleStatus::DALAM_SERVIS]);

    $component = Livewire::actingAs($pj)->test(ServiceRecordIndex::class);
    $component->call('create');

    $component->set('vehicle_id', (string) $vehicle->id)
        ->set('service_date', now()->format('Y-m-d'))
        ->set('description', 'Servis berkala.')
        ->set('cost', '450000')
        ->call('save')
        ->assertHasNoErrors();

    expect($vehicle->fresh()->status)->toBe(\App\Enums\VehicleStatus::TERSEDIA);
});

test('validasi pengajuan servis menolak judul kosong', function () {
    $pj = User::factory()->role('pj_garasi')->create();
    $vehicle = Vehicle::query()->first();

    $component = Livewire::actingAs($pj)->test(ServiceRequestIndex::class);
    $component->call('create');

    foreach (servicePayload($vehicle, ['title' => '', 'description' => '']) as $field => $value) {
        $component->set($field, $value);
    }

    $component->call('save')
        ->assertHasErrors(['title', 'description']);

    expect(ServiceRequest::query()->count())->toBe(0);
});

test('kasubag tidak dapat menyetujui pengajuan yang sudah diputuskan', function () {
    $kasubag = User::factory()->role('kasubag')->create();
    $vehicle = Vehicle::query()->first();

    $request = ServiceRequest::query()->create([
        'vehicle_id' => $vehicle->id,
        'title' => 'Servis',
        'description' => 'Deskripsi.',
        'estimated_cost' => 100000,
        'requested_date' => now()->toDateString(),
        'priority' => ServiceRequest::PRIORITY_NORMAL,
        'status' => ServiceRequest::STATUS_DITOLAK,
    ]);

    expect($kasubag->can('approve', $request))->toBeFalse();
});
