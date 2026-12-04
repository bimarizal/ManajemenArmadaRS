<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\FuelLog;
use App\Models\GasStation;
use App\Models\ProblemCategory;
use App\Models\ProblemReport;
use App\Models\ServiceRecord;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Models\VehicleUsage;
use App\Models\Workshop;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data contoh BBM, pemakaian, masalah, servis, dan dokumen agar dashboard terisi.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $vehicles = Vehicle::query()->orderBy('id')->get();
        $drivers = Driver::query()->with('user')->orderBy('id')->get();

        if ($vehicles->isEmpty() || $drivers->isEmpty()) {
            return;
        }

        $stations = GasStation::query()->pluck('id')->all();
        $categories = ProblemCategory::query()->pluck('id')->all();

        $this->seedFuelLogs($vehicles, $drivers, $stations);
        $this->seedUsages($vehicles, $drivers);
        $this->seedProblems($vehicles, $drivers, $categories);
        $this->seedServices($vehicles);
        $this->seedDocuments($vehicles);
    }

    private function seedFuelLogs($vehicles, $drivers, array $stations): void
    {
        $driver = $drivers->first();

        // Buat 3 bulan riwayat BBM untuk beberapa unit
        $targets = $vehicles->take(5);

        foreach ($targets as $vehicle) {
            $odometer = (int) $vehicle->last_odometer - 3000;
            $price = (int) ($vehicle->fuelType?->default_price_per_liter ?? 10000);

            for ($i = 7; $i >= 0; $i--) {
                $date = Carbon::today()->subDays($i * 5);
                $liters = round(20 + ($i % 4) * 5 + fake()->randomFloat(1, 0, 5), 2);
                $distance = round($liters * (7 + fake()->randomFloat(1, -2, 3)), 1);
                $odometer += (int) $distance;

                FuelLog::query()->create([
                    'vehicle_id' => $vehicle->id,
                    'driver_id' => $driver?->id,
                    'fuel_type_id' => $vehicle->fuel_type_id,
                    'gas_station_id' => $stations ? $stations[array_rand($stations)] : null,
                    'filled_at' => $date->toDateString(),
                    'liters' => $liters,
                    'price_per_liter' => $price,
                    'total_cost' => (int) round($liters * $price),
                    'odometer' => $odometer,
                    'distance' => $distance,
                    'consumption' => round($distance / $liters, 2),
                    'verification_status' => $i === 0 ? FuelLog::VERIFIKASI_PENDING
                        : ($i === 1 ? FuelLog::VERIFIKASI_PENDING : FuelLog::VERIFIKASI_DISETUJUI),
                    'verified_at' => $i > 1 ? $date->copy()->addHours(6) : null,
                    'period' => $date->format('Y-m'),
                ]);
            }

            $vehicle->update(['last_odometer' => $odometer]);
        }
    }

    private function seedUsages($vehicles, $drivers): void
    {
        $driver = $drivers->first();
        $secondDriver = $drivers->get(1);

        // Satu unit sedang dipakai sekarang (unit kedua)
        $activeVehicle = $vehicles->get(1);
        if ($activeVehicle && $activeVehicle->status === \App\Enums\VehicleStatus::TERSEDIA) {
            VehicleUsage::query()->create([
                'vehicle_id' => $activeVehicle->id,
                'driver_id' => $driver?->id,
                'created_by' => $driver?->user_id,
                'purpose' => 'Antar pasien rujukan',
                'destination' => 'RSUP Dr. Kariadi',
                'started_at' => now()->subHours(2),
                'start_odometer' => $activeVehicle->last_odometer,
                'status' => VehicleUsage::STATUS_AKTIF,
            ]);

            $activeVehicle->update(['status' => \App\Enums\VehicleStatus::SEDANG_DIPAKAI]);
        }

        // Riwayat pemakaian selesai
        $historyVehicle = $vehicles->get(3);
        if ($historyVehicle) {
            VehicleUsage::query()->create([
                'vehicle_id' => $historyVehicle->id,
                'driver_id' => $secondDriver?->id ?? $driver?->id,
                'created_by' => $driver?->user_id,
                'purpose' => 'Kunjungan dinas',
                'destination' => 'Dinas Kesehatan',
                'started_at' => now()->subDays(3)->setTime(8, 0),
                'ended_at' => now()->subDays(3)->setTime(12, 30),
                'start_odometer' => $historyVehicle->last_odometer - 120,
                'end_odometer' => $historyVehicle->last_odometer,
                'distance' => 120,
                'status' => VehicleUsage::STATUS_SELESAI,
            ]);
        }
    }

    private function seedProblems($vehicles, $drivers, array $categories): void
    {
        $driver = $drivers->first();
        $kasubag = \App\Models\User::query()->where('username', 'kasubag')->first();

        $breakerVehicle = $vehicles->get(4);

        if ($breakerVehicle && $categories) {
            $problem = ProblemReport::query()->create([
                'vehicle_id' => $breakerVehicle->id,
                'driver_id' => $driver?->id,
                'reported_by' => $driver?->user_id,
                'problem_category_id' => $categories[0],
                'severity' => ProblemReport::SEVERITY_BERAT,
                'title' => 'Rem blong saat perjalanan',
                'description' => 'Pedal rem terasa dalam dan kendaraan sulit berhenti saat kecepatan tinggi. Unit sebaiknya tidak dipakai sampai diperiksa bengkel.',
                'status' => ProblemReport::STATUS_DIVERIFIKASI,
                'vehicle_grounded' => true,
                'verified_by' => $kasubag?->id,
                'verified_at' => now()->subDays(1),
            ]);

            $breakerVehicle->update(['status' => \App\Enums\VehicleStatus::RUSAK]);
        }

        $minorVehicle = $vehicles->get(5);

        if ($minorVehicle && count($categories) > 1) {
            ProblemReport::query()->create([
                'vehicle_id' => $minorVehicle->id,
                'driver_id' => $driver?->id,
                'reported_by' => $driver?->user_id,
                'problem_category_id' => $categories[1],
                'severity' => ProblemReport::SEVERITY_RINGAN,
                'title' => 'Lampu indikator AC berkedip',
                'description' => 'Lampu indikator AC berkedip sesekali, pendinginan masih berfungsi normal.',
                'status' => ProblemReport::STATUS_BARU,
            ]);
        }
    }

    private function seedServices($vehicles): void
    {
        $pj = \App\Models\User::query()->where('username', 'pjgarasi')->first();
        $kasubag = \App\Models\User::query()->where('username', 'kasubag')->first();

        $types = ServiceType::query()->pluck('id')->all();
        $workshops = Workshop::query()->pluck('id')->all();

        if (empty($types) || empty($workshops)) {
            return;
        }

        // 1. Pengajuan menunggu persetujuan
        ServiceRequest::query()->create([
            'vehicle_id' => $vehicles->get(0)?->id ?? $vehicles->first()->id,
            'service_type_id' => $types[0],
            'workshop_id' => $workshops[0],
            'requested_by' => $pj?->id,
            'title' => 'Servis berkala 40.000 km',
            'description' => 'Ganti oli mesin, filter oli, filter udara, dan pemeriksaan rem depan-belakang.',
            'estimated_cost' => 1850000,
            'requested_date' => Carbon::today()->addDays(3)->toDateString(),
            'priority' => ServiceRequest::PRIORITY_NORMAL,
            'status' => ServiceRequest::STATUS_DIAJUKAN,
        ]);

        // 2. Pengajuan mendesak menunggu persetujuan
        ServiceRequest::query()->create([
            'vehicle_id' => $vehicles->get(2)?->id ?? $vehicles->first()->id,
            'service_type_id' => $types[1] ?? $types[0],
            'workshop_id' => $workshops[0],
            'requested_by' => $pj?->id,
            'title' => 'Perbaikan sistem pendingin (overheat)',
            'description' => 'Suhu mesin naik saat perjalanan jauh. Perlu pemeriksaan radiator, thermostat, dan selang.',
            'estimated_cost' => 2400000,
            'requested_date' => Carbon::today()->toDateString(),
            'priority' => ServiceRequest::PRIORITY_MENDESAK,
            'status' => ServiceRequest::STATUS_DIAJUKAN,
        ]);

        // 3. Pengajuan disetujui, menunggu pencatatan servis
        $approved = ServiceRequest::query()->create([
            'vehicle_id' => $vehicles->get(6)?->id ?? $vehicles->first()->id,
            'service_type_id' => $types[0],
            'workshop_id' => $workshops[0],
            'requested_by' => $pj?->id,
            'title' => 'Ganti kampas rem depan',
            'description' => 'Kampas rem depan sudah tipis dan berbunyi saat pengereman.',
            'estimated_cost' => 750000,
            'requested_date' => Carbon::today()->subDay()->toDateString(),
            'priority' => ServiceRequest::PRIORITY_NORMAL,
            'status' => ServiceRequest::STATUS_DISETUJUI,
            'decided_by' => $kasubag?->id,
            'decided_at' => Carbon::today()->subDay(),
            'decision_note' => 'Disetujui, utamakan keselamatan unit.',
        ]);

        // 4. Riwayat servis selesai (beberapa bulan terakhir) untuk unit-unit awal
        $historyTargets = $vehicles->take(4);

        foreach ($historyTargets as $index => $vehicle) {
            $serviceDate = Carbon::today()->subDays(30 + $index * 40);

            ServiceRecord::query()->create([
                'vehicle_id' => $vehicle->id,
                'service_type_id' => $types[0],
                'workshop_id' => $workshops[0],
                'recorded_by' => $pj?->id,
                'service_date' => $serviceDate->toDateString(),
                'odometer' => max(0, (int) $vehicle->last_odometer - 1500),
                'description' => 'Servis berkala: ganti oli mesin, filter oli, pemeriksaan 20 titik.',
                'cost' => 1250000 + $index * 150000,
                'invoice_number' => 'INV-'.$serviceDate->format('Ym').'-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'next_service_date' => $serviceDate->copy()->addMonths(6)->toDateString(),
                'next_service_odometer' => max(0, (int) $vehicle->last_odometer) + 5000,
            ]);
        }

        // 5. Riwayat servis tertaut pengajuan yang disetujui (lalu ditandai selesai)
        ServiceRecord::query()->create([
            'service_request_id' => $approved->id,
            'vehicle_id' => $approved->vehicle_id,
            'service_type_id' => $approved->service_type_id,
            'workshop_id' => $approved->workshop_id,
            'recorded_by' => $pj?->id,
            'service_date' => Carbon::today()->toDateString(),
            'odometer' => (int) $approved->vehicle?->last_odometer,
            'description' => 'Penggantian kampas rem depan, sekaligus pengecekan cakram.',
            'cost' => 720000,
            'invoice_number' => 'INV-'.now()->format('Ym').'-BRK',
            'next_service_date' => Carbon::today()->addMonths(4)->toDateString(),
            'next_service_odometer' => (int) $approved->vehicle?->last_odometer + 8000,
        ]);

        $approved->update(['status' => ServiceRequest::STATUS_SELESAI]);

        // 6. Satu pengajuan ditolak untuk variasi tampilan
        ServiceRequest::query()->create([
            'vehicle_id' => $vehicles->get(7)?->id ?? $vehicles->first()->id,
            'service_type_id' => $types[0],
            'workshop_id' => $workshops[0],
            'requested_by' => $pj?->id,
            'title' => 'Pengecatan body',
            'description' => 'Permintaan pengecatan ulang body karena baret ringan di pintu samping.',
            'estimated_cost' => 3500000,
            'requested_date' => Carbon::today()->subDays(10)->toDateString(),
            'priority' => ServiceRequest::PRIORITY_NORMAL,
            'status' => ServiceRequest::STATUS_DITOLAK,
            'decided_by' => $kasubag?->id,
            'decided_at' => Carbon::today()->subDays(9),
            'decision_note' => 'Bukan prioritas tahun ini, ajukan kembali tahun anggaran berikutnya.',
        ]);
    }

    private function seedDocuments($vehicles): void
    {
        // Variasi jatuh tempo: sudah lewat, H-14, H-45, dan masih jauh.
        $plans = [
            ['offset' => -12, 'type' => VehicleDocument::TYPE_STNK],
            ['offset' => 9, 'type' => VehicleDocument::TYPE_PAJAK],
            ['offset' => 14, 'type' => VehicleDocument::TYPE_KIR],
            ['offset' => 27, 'type' => VehicleDocument::TYPE_PAJAK],
            ['offset' => 58, 'type' => VehicleDocument::TYPE_STNK],
            ['offset' => 95, 'type' => VehicleDocument::TYPE_KIR],
            ['offset' => 180, 'type' => VehicleDocument::TYPE_ASURANSI],
            ['offset' => 240, 'type' => VehicleDocument::TYPE_STNK],
        ];

        foreach ($vehicles->take(8) as $index => $vehicle) {
            $plan = $plans[$index % count($plans)];
            $expired = Carbon::today()->addDays($plan['offset']);

            VehicleDocument::query()->create([
                'vehicle_id' => $vehicle->id,
                'document_type' => $plan['type'],
                'document_number' => strtoupper($plan['type']).'-'.$vehicle->id.'-'.now()->format('y'),
                'issuer' => $plan['type'] === VehicleDocument::TYPE_KIR ? 'Dinas Perhubungan' : 'Samsat',
                'issued_date' => $expired->copy()->subYear()->toDateString(),
                'expired_date' => $expired->toDateString(),
                'cost' => match ($plan['type']) {
                    VehicleDocument::TYPE_PAJAK => 1450000,
                    VehicleDocument::TYPE_KIR => 350000,
                    VehicleDocument::TYPE_ASURANSI => 2400000,
                    default => 850000,
                },
                'notes' => $plan['offset'] < 0 ? 'Perlu segera diperpanjang.' : null,
                'is_active' => true,
            ]);
        }
    }
}
