<?php

namespace App\Services;

use App\Enums\ReportType;
use App\Enums\VehicleStatus;
use App\Models\FuelLog;
use App\Models\ProblemReport;
use App\Models\ServiceRecord;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Models\VehicleUsage;
use App\Support\FormatHelper;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sumber tunggal data laporan.
 *
 * Semua laporan dihasilkan sebagai Collection baris (array asosiatif
 * berurutan) sehingga tampilan layar, export Excel, dan export PDF
 * memakai data yang persis sama.
 */
class ReportService
{
    /**
     * Bangun laporan berupa baris-baris siap tampil.
     *
     * @param  array{start?:?string,end?:?string,vehicle_id?:?int}  $filters
     * @return Collection<int, array<int, string|int|float|null>>
     */
    public function rows(ReportType $type, array $filters = []): Collection
    {
        return match ($type) {
            ReportType::FUEL_SUMMARY => $this->fuelSummary($filters),
            ReportType::FUEL_DETAIL => $this->fuelDetail($filters),
            ReportType::VEHICLE_USAGE => $this->vehicleUsage($filters),
            ReportType::PROBLEM_REPORT => $this->problemReport($filters),
            ReportType::SERVICE_HISTORY => $this->serviceHistory($filters),
            ReportType::SERVICE_COST => $this->serviceCost($filters),
            ReportType::DOCUMENT_EXPIRY => $this->documentExpiry($filters),
            ReportType::FLEET_STATUS => $this->fleetStatus($filters),
        };
    }

    /**
     * Ringkasan angka untuk ditampilkan di atas tabel laporan.
     *
     * @param  array{start?:?string,end?:?string,vehicle_id?:?int}  $filters
     * @return array<string, string>
     */
    public function summary(ReportType $type, array $filters = []): array
    {
        return match ($type) {
            ReportType::FUEL_SUMMARY, ReportType::FUEL_DETAIL => $this->fuelSummaryStats($filters),
            ReportType::VEHICLE_USAGE => $this->usageSummaryStats($filters),
            ReportType::PROBLEM_REPORT => $this->problemSummaryStats($filters),
            ReportType::SERVICE_HISTORY, ReportType::SERVICE_COST => $this->serviceSummaryStats($filters),
            ReportType::DOCUMENT_EXPIRY => $this->documentSummaryStats(),
            ReportType::FLEET_STATUS => $this->fleetSummaryStats(),
        };
    }

    /**
     * Judul periode untuk kop laporan.
     *
     * @param  array{start?:?string,end?:?string}  $filters
     */
    public function periodLabel(ReportType $type, array $filters = []): string
    {
        if (! $type->usesDateRange()) {
            return 'Per '.FormatHelper::date(now());
        }

        $start = $filters['start'] ?? null;
        $end = $filters['end'] ?? null;

        if (! $start && ! $end) {
            return 'Seluruh Periode';
        }

        return FormatHelper::date($start).' s.d. '.FormatHelper::date($end);
    }

    /**
     * Terapkan filter tanggal + unit ke query.
     */
    private function applyFilters($query, array $filters, string $dateColumn = 'created_at')
    {
        return $query
            ->when($filters['start'] ?? null, fn ($q, $start) => $q->whereDate($dateColumn, '>=', $start))
            ->when($filters['end'] ?? null, fn ($q, $end) => $q->whereDate($dateColumn, '<=', $end))
            ->when($filters['vehicle_id'] ?? null, fn ($q, $vehicleId) => $q->where('vehicle_id', $vehicleId));
    }

    /* ---------------------------------------------------------------------
     | BBM
     * ------------------------------------------------------------------- */

    private function fuelSummary(array $filters): Collection
    {
        $logs = $this->applyFilters(FuelLog::query()->with('vehicle'), $filters, 'filled_at')->get();

        return $logs->groupBy('vehicle_id')
            ->map(function (Collection $group) {
                $vehicle = $group->first()->vehicle;
                $liters = (float) $group->sum('liters');
                $cost = (int) $group->sum('total_cost');
                $distance = (float) $group->sum('distance');

                return [
                    $vehicle?->unit_code ?? '-',
                    $vehicle?->plate_number ?? '-',
                    $group->count(),
                    FormatHelper::number($liters, 2),
                    FormatHelper::rupiah($cost),
                    FormatHelper::number($distance, 1),
                    $liters > 0 ? FormatHelper::number($distance / $liters, 2) : '-',
                ];
            })
            ->sortBy(0)
            ->values();
    }

    private function fuelDetail(array $filters): Collection
    {
        return $this->applyFilters(FuelLog::query()->with(['vehicle', 'driver.user']), $filters, 'filled_at')
            ->latest('filled_at')
            ->latest('id')
            ->get()
            ->map(fn (FuelLog $log) => [
                FormatHelper::date($log->filled_at),
                $log->vehicle?->unit_code ?? '-',
                $log->vehicle?->plate_number ?? '-',
                $log->driver?->user?->name ?? '-',
                FormatHelper::number($log->liters, 2),
                FormatHelper::rupiah($log->price_per_liter),
                FormatHelper::rupiah($log->total_cost),
                FormatHelper::number($log->odometer),
                FormatHelper::number($log->distance, 1),
                $log->statusLabel(),
                $log->hasAnomaly() ? implode(', ', $log->anomalyLabels()) : '-',
            ]);
    }

    private function fuelSummaryStats(array $filters): array
    {
        $logs = $this->applyFilters(FuelLog::query(), $filters, 'filled_at')->get();

        $liters = (float) $logs->sum('liters');
        $distance = (float) $logs->sum('distance');

        return [
            'Jumlah Pengisian' => FormatHelper::number($logs->count()),
            'Total Liter' => FormatHelper::number($liters, 2).' L',
            'Total Biaya' => FormatHelper::rupiah((int) $logs->sum('total_cost')),
            'Rata-rata Konsumsi' => $liters > 0 ? FormatHelper::number($distance / $liters, 2).' km/L' : '-',
        ];
    }

    /* ---------------------------------------------------------------------
     | Pemakaian
     * ------------------------------------------------------------------- */

    private function vehicleUsage(array $filters): Collection
    {
        return $this->applyFilters(VehicleUsage::query()->with(['vehicle', 'driver.user']), $filters, 'started_at')
            ->latest('started_at')
            ->get()
            ->map(fn (VehicleUsage $usage) => [
                FormatHelper::dateTime($usage->started_at),
                $usage->ended_at ? FormatHelper::dateTime($usage->ended_at) : '-',
                $usage->vehicle?->unit_code ?? '-',
                $usage->vehicle?->plate_number ?? '-',
                $usage->driver?->user?->name ?? '-',
                $usage->destination ?? '-',
                $usage->purpose ?? '-',
                FormatHelper::number($usage->distance, 1),
                $usage->status === VehicleUsage::STATUS_AKTIF ? 'Aktif' : 'Selesai',
            ]);
    }

    private function usageSummaryStats(array $filters): array
    {
        $usages = $this->applyFilters(VehicleUsage::query(), $filters, 'started_at')->get();

        return [
            'Total Pemakaian' => FormatHelper::number($usages->count()),
            'Masih Aktif' => FormatHelper::number($usages->where('status', VehicleUsage::STATUS_AKTIF)->count()),
            'Total Jarak' => FormatHelper::number((float) $usages->sum('distance'), 1).' km',
        ];
    }

    /* ---------------------------------------------------------------------
     | Laporan masalah
     * ------------------------------------------------------------------- */

    private function problemReport(array $filters): Collection
    {
        return $this->applyFilters(ProblemReport::query()->with(['vehicle', 'driver.user', 'reporter']), $filters, 'created_at')
            ->latest('created_at')
            ->get()
            ->map(fn (ProblemReport $problem) => [
                FormatHelper::date($problem->created_at),
                $problem->vehicle?->unit_code ?? '-',
                $problem->vehicle?->plate_number ?? '-',
                $problem->reporter?->name ?? $problem->driver?->user?->name ?? '-',
                $problem->title,
                $problem->severityLabel(),
                $problem->statusLabel(),
                $problem->vehicle_grounded ? 'Ya' : 'Tidak',
            ]);
    }

    private function problemSummaryStats(array $filters): array
    {
        $problems = $this->applyFilters(ProblemReport::query(), $filters, 'created_at')->get();

        return [
            'Total Laporan' => FormatHelper::number($problems->count()),
            'Kerusakan Berat' => FormatHelper::number($problems->where('severity', ProblemReport::SEVERITY_BERAT)->count()),
            'Belum Selesai' => FormatHelper::number(
                $problems->whereNotIn('status', [ProblemReport::STATUS_SELESAI])->count()
            ),
        ];
    }

    /* ---------------------------------------------------------------------
     | Servis
     * ------------------------------------------------------------------- */

    private function serviceHistory(array $filters): Collection
    {
        return $this->applyFilters(ServiceRecord::query()->with(['vehicle', 'serviceType', 'workshop']), $filters, 'service_date')
            ->latest('service_date')
            ->get()
            ->map(fn (ServiceRecord $record) => [
                FormatHelper::date($record->service_date),
                $record->vehicle?->unit_code ?? '-',
                $record->vehicle?->plate_number ?? '-',
                $record->serviceType?->name ?? '-',
                $record->workshop?->name ?? '-',
                $record->description,
                FormatHelper::number($record->odometer),
                FormatHelper::rupiah($record->cost),
                $record->invoice_number ?? '-',
            ]);
    }

    private function serviceCost(array $filters): Collection
    {
        $records = $this->applyFilters(ServiceRecord::query()->with('vehicle'), $filters, 'service_date')->get();

        return $records->groupBy('vehicle_id')
            ->map(function (Collection $group) {
                $vehicle = $group->first()->vehicle;

                return [
                    $vehicle?->unit_code ?? '-',
                    $vehicle?->plate_number ?? '-',
                    $group->count(),
                    FormatHelper::rupiah((int) $group->sum('cost')),
                    FormatHelper::rupiah((int) round($group->avg('cost'))),
                ];
            })
            ->sortBy(0)
            ->values();
    }

    private function serviceSummaryStats(array $filters): array
    {
        $records = $this->applyFilters(ServiceRecord::query(), $filters, 'service_date')->get();

        return [
            'Jumlah Servis' => FormatHelper::number($records->count()),
            'Total Biaya' => FormatHelper::rupiah((int) $records->sum('cost')),
            'Rata-rata Biaya' => $records->count() > 0 ? FormatHelper::rupiah((int) round($records->avg('cost'))) : '-',
        ];
    }

    /* ---------------------------------------------------------------------
     | Dokumen
     * ------------------------------------------------------------------- */

    private function documentExpiry(array $filters): Collection
    {
        return VehicleDocument::query()
            ->with('vehicle')
            ->where('is_active', true)
            ->when($filters['vehicle_id'] ?? null, fn ($q, $vehicleId) => $q->where('vehicle_id', $vehicleId))
            ->orderBy('expired_date')
            ->get()
            ->map(fn (VehicleDocument $document) => [
                $document->vehicle?->unit_code ?? '-',
                $document->vehicle?->plate_number ?? '-',
                $document->typeLabel(),
                $document->document_number ?? '-',
                FormatHelper::date($document->expired_date),
                $document->daysUntilExpiry(),
                $document->isExpired() ? 'Lewat Tempo' : 'Berlaku',
            ]);
    }

    private function documentSummaryStats(): array
    {
        $documents = VehicleDocument::query()->where('is_active', true)->get();

        return [
            'Total Dokumen' => FormatHelper::number($documents->count()),
            'Lewat Tempo' => FormatHelper::number($documents->filter(fn ($d) => $d->isExpired())->count()),
            'Segera Habis (≤60 hari)' => FormatHelper::number(
                $documents->filter(fn ($d) => ! $d->isExpired() && $d->daysUntilExpiry() <= 60)->count()
            ),
        ];
    }

    /* ---------------------------------------------------------------------
     | Status armada
     * ------------------------------------------------------------------- */

    private function fleetStatus(array $filters): Collection
    {
        $activeUsages = VehicleUsage::query()
            ->with('driver.user')
            ->active()
            ->get()
            ->keyBy('vehicle_id');

        return Vehicle::query()
            ->with(['vehicleType', 'fuelType'])
            ->when($filters['vehicle_id'] ?? null, fn ($q, $vehicleId) => $q->where('id', $vehicleId))
            ->orderBy('unit_code')
            ->get()
            ->map(function (Vehicle $vehicle) use ($activeUsages) {
                $usage = $activeUsages->get($vehicle->id);

                return [
                    $vehicle->unit_code,
                    $vehicle->plate_number,
                    trim(($vehicle->brand ?? '').' '.($vehicle->model ?? '')),
                    $vehicle->vehicleType?->name ?? '-',
                    $vehicle->status instanceof VehicleStatus ? $vehicle->status->label() : (string) $vehicle->status,
                    FormatHelper::number($vehicle->last_odometer),
                    $vehicle->fuelType?->name ?? '-',
                    $usage?->driver?->user?->name ?? '-',
                ];
            });
    }

    private function fleetSummaryStats(): array
    {
        $counts = Vehicle::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'Total Unit' => FormatHelper::number((int) $counts->sum()),
            'Tersedia' => FormatHelper::number((int) ($counts[VehicleStatus::TERSEDIA->value] ?? 0)),
            'Dipakai' => FormatHelper::number((int) ($counts[VehicleStatus::SEDANG_DIPAKAI->value] ?? 0)),
            'Rusak/Servis' => FormatHelper::number(
                (int) ($counts[VehicleStatus::RUSAK->value] ?? 0) + (int) ($counts[VehicleStatus::DALAM_SERVIS->value] ?? 0)
            ),
        ];
    }

    /**
     * Rentang tanggal default untuk filter (bulan berjalan).
     *
     * @return array{start:string,end:string}
     */
    public function defaultDateRange(): array
    {
        return [
            'start' => Carbon::now()->startOfMonth()->toDateString(),
            'end' => Carbon::now()->toDateString(),
        ];
    }

    /**
     * Daftar unit untuk dropdown filter.
     *
     * @return Collection<int, Vehicle>
     */
    public function vehicleOptions(): Collection
    {
        return Vehicle::query()->orderBy('unit_code')->get(['id', 'unit_code', 'plate_number']);
    }
}
