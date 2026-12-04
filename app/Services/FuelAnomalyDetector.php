<?php

namespace App\Services;

use App\Models\FuelLog;
use App\Models\Setting;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;

/**
 * Mendeteksi anomali pada laporan BBM sebelum/saat disimpan.
 * Hasil berupa array flag (konstanta FuelLog::ANOMALY_*).
 */
class FuelAnomalyDetector
{
    /**
     * @return array{flags: array<int, string>, distance: ?float, consumption: ?float}
     */
    public function analyze(
        Vehicle $vehicle,
        Carbon $filledAt,
        float $liters,
        int $pricePerLiter,
        int $odometer,
        ?int $ignoreLogId = null
    ): array {
        $flags = [];

        // 1) Harga per liter di luar rentang wajar
        $minPrice = (int) Setting::get(Setting::ANOMALY_PRICE_MIN, 3000);
        $maxPrice = (int) Setting::get(Setting::ANOMALY_PRICE_MAX, 25000);

        if ($pricePerLiter < $minPrice || $pricePerLiter > $maxPrice) {
            $flags[] = FuelLog::ANOMALY_HARGA;
        }

        // 2) Odometer tidak boleh lebih kecil dari odometer terakhir kendaraan
        if ($odometer < (int) $vehicle->last_odometer) {
            $flags[] = FuelLog::ANOMALY_ODOMETER;
        }

        // 3) Hitung jarak & konsumsi dari laporan BBM sebelumnya
        $previous = FuelLog::query()
            ->where('vehicle_id', $vehicle->id)
            ->when($ignoreLogId, fn ($q) => $q->whereKeyNot($ignoreLogId))
            ->whereDate('filled_at', '<=', $filledAt->toDateString())
            ->orderByDesc('filled_at')
            ->orderByDesc('odometer')
            ->first();

        $distance = null;
        $consumption = null;

        if ($previous && $odometer > (int) $previous->odometer) {
            $distance = (float) ($odometer - (int) $previous->odometer);
            $consumption = $liters > 0 ? round($distance / $liters, 2) : null;

            // 4) Konsumsi menyimpang jauh dari rata-rata historis
            $tolerance = (float) Setting::get(Setting::ANOMALY_CONSUMPTION_TOLERANCE, 50);

            $historical = FuelLog::query()
                ->where('vehicle_id', $vehicle->id)
                ->when($ignoreLogId, fn ($q) => $q->whereKeyNot($ignoreLogId))
                ->whereNotNull('consumption')
                ->where('consumption', '>', 0)
                ->latest('filled_at')
                ->limit(10)
                ->pluck('consumption')
                ->map(fn ($value) => (float) $value)
                ->all();

            if ($historical && $consumption > 0) {
                $average = array_sum($historical) / count($historical);
                $deviation = abs($consumption - $average) / $average * 100;

                if ($deviation > $tolerance) {
                    $flags[] = FuelLog::ANOMALY_KONSUMSI;
                }
            }
        }

        // 5) Deteksi input ganda (unit sama dalam jendela waktu singkat)
        $duplicateMinutes = (int) Setting::get(Setting::ANOMALY_DUPLICATE_MINUTES, 10);

        $duplicate = FuelLog::query()
            ->where('vehicle_id', $vehicle->id)
            ->when($ignoreLogId, fn ($q) => $q->whereKeyNot($ignoreLogId))
            ->whereDate('filled_at', $filledAt->toDateString())
            ->where('created_at', '>=', now()->subMinutes($duplicateMinutes))
            ->exists();

        if ($duplicate) {
            $flags[] = FuelLog::ANOMALY_DUPLIKAT;
        }

        return [
            'flags' => array_values(array_unique($flags)),
            'distance' => $distance,
            'consumption' => $consumption,
        ];
    }
}
