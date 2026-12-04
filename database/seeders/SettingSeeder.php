<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [Setting::HOSPITAL_NAME, 'RSUD Dr. Soekarno', 'umum', 'Nama rumah sakit'],
            [Setting::HOSPITAL_LOGO, null, 'umum', 'Logo rumah sakit'],
            [Setting::REMINDER_DOCUMENT_DAYS, '60,30,14,7,0', 'pengingat', 'Hari pengingat dokumen (H-)'],
            [Setting::REMINDER_SERVICE_KM, '500', 'pengingat', 'Ambang pengingat servis (km)'],
            [Setting::REMINDER_SERVICE_DAYS, '14', 'pengingat', 'Ambang pengingat servis (hari)'],
            [Setting::AUTO_APPROVE_THRESHOLD, '0', 'approval', 'Ambang auto-approve pengajuan servis'],
            [Setting::ANOMALY_PRICE_MIN, '3000', 'anomali', 'Harga BBM/liter minimum wajar'],
            [Setting::ANOMALY_PRICE_MAX, '25000', 'anomali', 'Harga BBM/liter maksimum wajar'],
            [Setting::ANOMALY_CONSUMPTION_TOLERANCE, '50', 'anomali', 'Toleransi selisih konsumsi km/L (%)'],
            [Setting::ANOMALY_DUPLICATE_MINUTES, '10', 'anomali', 'Jendela deteksi input ganda (menit)'],
            [Setting::FUEL_EDIT_WINDOW_HOURS, '24', 'bbm', 'Batas waktu edit laporan BBM (jam)'],
        ];

        foreach ($settings as [$key, $value, $group, $label]) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => $group, 'label' => $label]
            );
        }
    }
}
