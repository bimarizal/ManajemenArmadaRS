<?php

use App\Enums\ReportType;
use App\Livewire\Reports\ReportIndex;
use App\Models\User;
use App\Services\ReportService;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\UserSeeder;
use Database\Seeders\VehicleSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
    $this->seed(ReferenceSeeder::class);
    $this->seed(UserSeeder::class);
    $this->seed(VehicleSeeder::class);
    $this->seed(DemoDataSeeder::class);
});

test('delapan jenis laporan tersedia', function () {
    expect(ReportType::cases())->toHaveCount(8);
    expect(ReportType::optionsMap())->toHaveCount(8);
});

test('setiap jenis laporan menghasilkan kolom sesuai heading', function () {
    $service = app(ReportService::class);
    $filters = ['start' => now()->subMonths(6)->toDateString(), 'end' => now()->toDateString()];

    foreach (ReportType::cases() as $type) {
        $rows = $service->rows($type, $filters);
        $headings = $type->headings();

        // Minimal satu baris harus ada karena seeder demo mengisi data
        expect($rows)->not->toBeEmpty("Laporan {$type->value} kosong");

        foreach ($rows as $row) {
            expect(count($row))->toBe(count($headings), "Kolom {$type->value} tidak sesuai heading");
        }
    }
});

test('setiap jenis laporan punya ringkasan', function () {
    $service = app(ReportService::class);

    foreach (ReportType::cases() as $type) {
        expect($service->summary($type))->not->toBeEmpty("Ringkasan {$type->value} kosong");
    }
});

test('kasubag dapat membuka halaman laporan', function () {
    $kasubag = User::query()->where('username', 'kasubag')->first();

    Livewire::actingAs($kasubag)
        ->test(ReportIndex::class)
        ->assertOk()
        ->assertSet('type', ReportType::FUEL_SUMMARY->value);
});

test('pj garasi dapat membuka halaman laporan', function () {
    $pj = User::query()->where('username', 'pjgarasi')->first();

    Livewire::actingAs($pj)
        ->test(ReportIndex::class)
        ->assertOk();
});

test('driver tidak dapat membuka halaman laporan', function () {
    $driver = User::query()->where('username', 'driver')->first();

    expect($driver->can('reports.view'))->toBeFalse();

    Livewire::actingAs($driver)
        ->test(ReportIndex::class)
        ->assertForbidden();
});

test('kasubag dapat berganti jenis laporan', function () {
    $kasubag = User::query()->where('username', 'kasubag')->first();

    Livewire::actingAs($kasubag)
        ->test(ReportIndex::class)
        ->call('selectType', ReportType::SERVICE_COST->value)
        ->assertSet('type', ReportType::SERVICE_COST->value);

    Livewire::actingAs($kasubag)
        ->test(ReportIndex::class)
        ->call('selectType', 'jenis_tidak_ada')
        ->assertSet('type', ReportType::FUEL_SUMMARY->value);
});

test('filter unit membatasi hasil laporan', function () {
    $service = app(ReportService::class);
    $vehicle = App\Models\Vehicle::query()->first();

    $all = $service->rows(ReportType::FUEL_DETAIL, []);
    $filtered = $service->rows(ReportType::FUEL_DETAIL, ['vehicle_id' => $vehicle->id]);

    expect($filtered->count())->toBeLessThan($all->count());
    expect($filtered->every(fn ($row) => $row[1] === $vehicle->unit_code))->toBeTrue();
});

test('kasubag dapat mengunduh laporan Excel', function () {
    $kasubag = User::query()->where('username', 'kasubag')->first();

    $response = $this->actingAs($kasubag)->get(route('reports.excel', [
        'type' => ReportType::FUEL_DETAIL->value,
        'start' => now()->subMonths(6)->toDateString(),
        'end' => now()->toDateString(),
    ]));

    $response->assertOk();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('kasubag dapat mengunduh laporan PDF', function () {
    $kasubag = User::query()->where('username', 'kasubag')->first();

    $response = $this->actingAs($kasubag)->get(route('reports.pdf', [
        'type' => ReportType::FLEET_STATUS->value,
    ]));

    $response->assertOk();
    $response->assertDownload();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});

test('pj garasi dapat mengunduh laporan operasional', function () {
    $pj = User::query()->where('username', 'pjgarasi')->first();

    $this->actingAs($pj)
        ->get(route('reports.excel', ['type' => ReportType::VEHICLE_USAGE->value]))
        ->assertOk();
});

test('driver tidak dapat mengunduh laporan', function () {
    $driver = User::query()->where('username', 'driver')->first();

    $this->actingAs($driver)
        ->get(route('reports.excel', ['type' => ReportType::FUEL_DETAIL->value]))
        ->assertForbidden();
});

test('filter tanggal tidak valid ditolak pada export', function () {
    $kasubag = User::query()->where('username', 'kasubag')->first();

    $this->actingAs($kasubag)
        ->get(route('reports.excel', [
            'type' => ReportType::FUEL_DETAIL->value,
            'start' => now()->toDateString(),
            'end' => now()->subDays(5)->toDateString(),
        ]))
        ->assertSessionHasErrors('end');
});

test('tanggal akhir sebelum mulai menampilkan error di halaman', function () {
    $kasubag = User::query()->where('username', 'kasubag')->first();

    Livewire::actingAs($kasubag)
        ->test(ReportIndex::class)
        ->set('start', now()->toDateString())
        ->set('end', now()->subDays(5)->toDateString())
        ->assertHasErrors('end');
});
