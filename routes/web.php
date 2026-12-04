<?php

use App\Livewire\Audit\AuditLogIndex;
use App\Livewire\Documents\DocumentIndex;
use App\Livewire\Drivers\DriverIndex;
use App\Livewire\Fuel\FuelLogIndex;
use App\Livewire\Fuel\FuelQuickForm;
use App\Livewire\Fuel\MyFuelLogs;
use App\Livewire\Problems\ProblemForm;
use App\Livewire\Problems\ProblemIndex;
use App\Livewire\Reports\ReportIndex;
use App\Livewire\Services\ServiceRecordIndex;
use App\Livewire\Services\ServiceRequestIndex;
use App\Livewire\Settings\SettingForm;
use App\Livewire\Usages\UsageControl;
use App\Livewire\Users\UserIndex;
use App\Livewire\Vehicles\VehicleHistory;
use App\Livewire\Vehicles\VehicleIndex;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\VehicleDocumentController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::redirect('/', '/login');

Route::get('dashboard', function () {
    return redirect()->route(auth()->user()->dashboardRoute());
})->middleware(['auth'])->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::get('profile', fn () => view('profile'))->name('profile');
});

/*
|--------------------------------------------------------------------------
| Driver
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:driver'])->prefix('driver')->name('driver.')->group(function () {
    Volt::route('beranda', 'driver.dashboard')->name('dashboard');

    // BBM
    Route::get('bbm', MyFuelLogs::class)->name('fuel.index');
    Route::get('bbm/isi', FuelQuickForm::class)->name('fuel.create');

    // Pemakaian unit
    Route::get('pakai-unit', UsageControl::class)->name('usages.index');

    // Laporan masalah
    Route::get('masalah', ProblemIndex::class)->name('problems.index');
    Route::get('masalah/baru', ProblemForm::class)->name('problems.create');

    // Unit saya
    Volt::route('unit', 'driver.vehicle-index')->name('vehicle.index');
});

/*
|--------------------------------------------------------------------------
| PJ Garasi
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:pj_garasi'])->prefix('pj')->name('pj.')->group(function () {
    Volt::route('beranda', 'pj.dashboard')->name('dashboard');
    Route::get('masalah', ProblemIndex::class)->name('problems');
});

/*
|--------------------------------------------------------------------------
| Kasubag
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:kasubag'])->prefix('kasubag')->name('kasubag.')->group(function () {
    Volt::route('beranda', 'kasubag.dashboard')->name('dashboard');
    Route::get('masalah', ProblemIndex::class)->name('problems');
});

/*
|--------------------------------------------------------------------------
| Master data & BBM (Kasubag & PJ Garasi)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:kasubag|pj_garasi'])->group(function () {
    Route::get('kendaraan', VehicleIndex::class)->name('vehicles.index');
    Route::get('kendaraan/{vehicle}/riwayat', VehicleHistory::class)->name('vehicles.history');
    Route::get('driver', DriverIndex::class)->name('drivers.index');
    Route::get('bbm', FuelLogIndex::class)->name('fuel.logs');

    // Servis & perawatan
    Route::get('servis', ServiceRequestIndex::class)->name('services.index');
    Route::get('servis/riwayat', ServiceRecordIndex::class)->name('services.records');

    // Dokumen kendaraan
    Route::get('dokumen', DocumentIndex::class)->name('documents.index');
    Route::get('dokumen/{document}/unduh', [VehicleDocumentController::class, 'download'])
        ->name('documents.download');

    // Laporan
    Route::get('laporan', ReportIndex::class)->name('reports.index');
    Route::get('laporan/{type}/excel', [ReportExportController::class, 'excel'])->name('reports.excel');
    Route::get('laporan/{type}/pdf', [ReportExportController::class, 'pdf'])->name('reports.pdf');
});

Route::middleware(['auth', 'role:kasubag'])->group(function () {
    Route::get('pengguna', UserIndex::class)->name('users.index');
    Route::get('pengaturan', SettingForm::class)->name('settings.index');
    Route::get('audit-log', AuditLogIndex::class)->name('audit.index');
});

require __DIR__.'/auth.php';
