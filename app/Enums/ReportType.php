<?php

namespace App\Enums;

/**
 * Delapan jenis laporan SIMARGA.
 *
 * Setiap laporan punya label, deskripsi, dan izin minimum yang dibutuhkan.
 */
enum ReportType: string
{
    case FUEL_SUMMARY = 'fuel_summary';
    case FUEL_DETAIL = 'fuel_detail';
    case VEHICLE_USAGE = 'vehicle_usage';
    case PROBLEM_REPORT = 'problem_report';
    case SERVICE_HISTORY = 'service_history';
    case SERVICE_COST = 'service_cost';
    case DOCUMENT_EXPIRY = 'document_expiry';
    case FLEET_STATUS = 'fleet_status';

    public function label(): string
    {
        return match ($this) {
            self::FUEL_SUMMARY => 'Rekap BBM per Unit',
            self::FUEL_DETAIL => 'Detail Pengisian BBM',
            self::VEHICLE_USAGE => 'Pemakaian Kendaraan',
            self::PROBLEM_REPORT => 'Laporan Masalah Kendaraan',
            self::SERVICE_HISTORY => 'Riwayat Servis',
            self::SERVICE_COST => 'Rekap Biaya Servis',
            self::DOCUMENT_EXPIRY => 'Status Dokumen Kendaraan',
            self::FLEET_STATUS => 'Status Armada',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::FUEL_SUMMARY => 'Total liter, biaya, dan jarak tempuh per unit pada periode terpilih.',
            self::FUEL_DETAIL => 'Rincian setiap pengisian BBM beserta status verifikasi dan anomali.',
            self::VEHICLE_USAGE => 'Riwayat pemakaian unit oleh driver beserta tujuan dan jarak.',
            self::PROBLEM_REPORT => 'Laporan kerusakan yang dilaporkan driver, termasuk bobot dan status.',
            self::SERVICE_HISTORY => 'Riwayat servis yang telah dilakukan beserta bengkel dan biaya.',
            self::SERVICE_COST => 'Total biaya servis per unit dan per jenis servis.',
            self::DOCUMENT_EXPIRY => 'Masa berlaku STNK, pajak, KIR, dan asuransi seluruh unit.',
            self::FLEET_STATUS => 'Kondisi terkini seluruh unit: status, odometer, dan pengguna.',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::FUEL_SUMMARY, self::FUEL_DETAIL => '⛽',
            self::VEHICLE_USAGE => '🔑',
            self::PROBLEM_REPORT => '🚨',
            self::SERVICE_HISTORY, self::SERVICE_COST => '🔧',
            self::DOCUMENT_EXPIRY => '📄',
            self::FLEET_STATUS => '🚑',
        };
    }

    /**
     * Apakah laporan memakai filter rentang tanggal.
     */
    public function usesDateRange(): bool
    {
        return ! in_array($this, [self::FLEET_STATUS, self::DOCUMENT_EXPIRY], true);
    }

    /**
     * Izin minimum untuk melihat laporan ini.
     *
     * Laporan operasional boleh dilihat PJ Garasi; laporan keuangan/full hanya Kasubag.
     */
    public function permission(): string
    {
        return 'reports.view';
    }

    /**
     * @return array<int, self>
     */
    public static function options(): array
    {
        return self::cases();
    }

    /**
     * @return array<string, string>
     */
    public static function optionsMap(): array
    {
        $map = [];

        foreach (self::cases() as $case) {
            $map[$case->value] = $case->label();
        }

        return $map;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return match ($this) {
            self::FUEL_SUMMARY => ['Unit', 'Plat', 'Jumlah Isi', 'Total Liter', 'Total Biaya', 'Total Jarak (km)', 'Rata-rata (km/L)'],
            self::FUEL_DETAIL => ['Tanggal', 'Unit', 'Plat', 'Driver', 'Liter', 'Harga/Liter', 'Total Biaya', 'Odometer', 'Jarak (km)', 'Status', 'Anomali'],
            self::VEHICLE_USAGE => ['Mulai', 'Selesai', 'Unit', 'Plat', 'Driver', 'Tujuan', 'Keperluan', 'Jarak (km)', 'Status'],
            self::PROBLEM_REPORT => ['Tanggal', 'Unit', 'Plat', 'Pelapor', 'Masalah', 'Bobot', 'Status', 'Unit Dikunci'],
            self::SERVICE_HISTORY => ['Tanggal', 'Unit', 'Plat', 'Jenis Servis', 'Bengkel', 'Uraian', 'Odometer', 'Biaya', 'No. Invoice'],
            self::SERVICE_COST => ['Unit', 'Plat', 'Jumlah Servis', 'Total Biaya', 'Rata-rata Biaya'],
            self::DOCUMENT_EXPIRY => ['Unit', 'Plat', 'Jenis Dokumen', 'Nomor', 'Jatuh Tempo', 'Sisa Hari', 'Status'],
            self::FLEET_STATUS => ['Unit', 'Plat', 'Merek/Model', 'Jenis', 'Status', 'Odometer (km)', 'Bahan Bakar', 'Pengguna Saat Ini'],
        };
    }
}
