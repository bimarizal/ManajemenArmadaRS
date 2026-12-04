<?php

namespace App\Services;

use App\Enums\VehicleStatus;
use App\Models\ProblemReport;
use App\Models\User;
use App\Notifications\HeavyProblemReported;
use App\Notifications\ProblemReported;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class ProblemReportService
{
    /**
     * Terapkan konsekuensi laporan masalah baru:
     * - Kerusakan berat: set unit menjadi "rusak" (grounded).
     * - Kirim notifikasi ke PJ Garasi (dan Kasubag untuk kerusakan berat).
     */
    public function handleNewReport(ProblemReport $report): void
    {
        $vehicle = $report->vehicle;

        if ($report->isHeavy()) {
            $report->updateQuietly(['vehicle_grounded' => true]);

            if ($vehicle && $vehicle->status !== VehicleStatus::RUSAK) {
                $vehicle->update(['status' => VehicleStatus::RUSAK]);
            }

            $recipients = $this->recipients(includeKasubag: true);
            Notification::send($recipients, new HeavyProblemReported($report));

            return;
        }

        // Ringan: beri tahu PJ Garasi saja
        Notification::send($this->recipients(includeKasubag: false), new ProblemReported($report));
    }

    /**
     * @return Collection<int, User>
     */
    private function recipients(bool $includeKasubag): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->where(function ($query) use ($includeKasubag) {
                $query->whereHas('roles', fn ($q) => $q->where('name', User::ROLE_PJ_GARASI));

                if ($includeKasubag) {
                    $query->orWhereHas('roles', fn ($q) => $q->where('name', User::ROLE_KASUBAG));
                }
            })
            ->get();
    }
}
