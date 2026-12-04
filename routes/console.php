<?php

use App\Services\ReminderService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment('SIMARGA - Sistem Manajemen Armada Garasi');
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Perintah pengingat dokumen & jadwal servis
|--------------------------------------------------------------------------
| Idempoten: pengingat yang sudah pernah dikirim hari ini tidak dikirim ulang.
*/
Artisan::command('simarga:send-reminders', function (ReminderService $service) {
    $result = $service->runAll();

    $this->info('Pengingat dokumen terkirim: '.$result['documents']);
    $this->info('Pengingat servis terkirim: '.$result['services']);
})->purpose('Kirim pengingat dokumen kendaraan & jadwal servis');

Schedule::command('simarga:send-reminders')
    ->dailyAt('07:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->onOneServer();
