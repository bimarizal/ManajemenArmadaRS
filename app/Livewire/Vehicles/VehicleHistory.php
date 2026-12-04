<?php

namespace App\Livewire\Vehicles;

use App\Models\FuelLog;
use App\Models\ProblemReport;
use App\Models\ServiceRecord;
use App\Models\ServiceRequest;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Models\VehicleUsage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Halaman riwayat terpadu satu kendaraan.
 *
 * Menggabungkan BBM, pemakaian, masalah, servis, dan dokumen dalam
 * satu halaman agar PJ Garasi/Kasubag dapat menelusuri seluruh
 * perjalanan hidup unit tanpa berpindah modul.
 */
#[Layout('layouts.app')]
class VehicleHistory extends Component
{
    use WithPagination;

    public Vehicle $vehicle;

    #[Url(as: 'tab', history: true)]
    public string $tab = 'ringkasan';

    public function mount(Vehicle $vehicle): void
    {
        Gate::authorize('view', $vehicle);

        $this->vehicle = $vehicle;
    }

    public function selectTab(string $tab): void
    {
        $allowed = ['ringkasan', 'bbm', 'pemakaian', 'masalah', 'servis', 'dokumen'];

        if (! in_array($tab, $allowed, true)) {
            return;
        }

        $this->tab = $tab;
        $this->resetPage();
    }

    public function render()
    {
        $vehicleId = $this->vehicle->id;

        return view('livewire.vehicles.vehicle-history', [
            'stats' => $this->stats($vehicleId),
            'fuelLogs' => $this->fuelLogs($vehicleId),
            'usages' => $this->usages($vehicleId),
            'problems' => $this->problems($vehicleId),
            'serviceRecords' => $this->serviceRecords($vehicleId),
            'serviceRequests' => $this->serviceRequests($vehicleId),
            'documents' => $this->documents($vehicleId),
            'timeline' => $this->timeline($vehicleId),
        ])->title('Riwayat Unit '.$this->vehicle->unit_code);
    }

    /**
     * @return array<string, string|int>
     */
    private function stats(int $vehicleId): array
    {
        $fuel = FuelLog::query()->where('vehicle_id', $vehicleId)->get();
        $services = ServiceRecord::query()->where('vehicle_id', $vehicleId)->get();

        return [
            'total_fuel_count' => $fuel->count(),
            'total_liters' => (float) $fuel->sum('liters'),
            'total_fuel_cost' => (int) $fuel->sum('total_cost'),
            'total_service_count' => $services->count(),
            'total_service_cost' => (int) $services->sum('cost'),
            'open_problems' => ProblemReport::query()->where('vehicle_id', $vehicleId)->open()->count(),
            'total_usage' => VehicleUsage::query()->where('vehicle_id', $vehicleId)->count(),
            'active_usage' => VehicleUsage::query()->where('vehicle_id', $vehicleId)->active()->exists(),
        ];
    }

    private function fuelLogs(int $vehicleId): Collection
    {
        return FuelLog::query()
            ->with(['driver.user', 'fuelType', 'gasStation'])
            ->where('vehicle_id', $vehicleId)
            ->latest('filled_at')
            ->latest('id')
            ->limit(50)
            ->get();
    }

    private function usages(int $vehicleId): Collection
    {
        return VehicleUsage::query()
            ->with('driver.user')
            ->where('vehicle_id', $vehicleId)
            ->latest('started_at')
            ->limit(50)
            ->get();
    }

    private function problems(int $vehicleId): Collection
    {
        return ProblemReport::query()
            ->with(['driver.user', 'reporter', 'category'])
            ->where('vehicle_id', $vehicleId)
            ->latest('created_at')
            ->limit(50)
            ->get();
    }

    private function serviceRecords(int $vehicleId): Collection
    {
        return ServiceRecord::query()
            ->with(['serviceType', 'workshop'])
            ->where('vehicle_id', $vehicleId)
            ->latest('service_date')
            ->limit(50)
            ->get();
    }

    private function serviceRequests(int $vehicleId): Collection
    {
        return ServiceRequest::query()
            ->with(['serviceType', 'workshop', 'decider'])
            ->where('vehicle_id', $vehicleId)
            ->latest('requested_date')
            ->limit(20)
            ->get();
    }

    private function documents(int $vehicleId): Collection
    {
        return VehicleDocument::query()
            ->where('vehicle_id', $vehicleId)
            ->orderBy('expired_date')
            ->get();
    }

    /**
     * Linimasa gabungan semua kejadian penting unit, terbaru di atas.
     *
     * @return Collection<int, array{at:\Illuminate\Support\Carbon, icon:string, title:string, detail:string}>
     */
    private function timeline(int $vehicleId): Collection
    {
        $events = collect();

        foreach ($this->fuelLogs($vehicleId)->take(15) as $log) {
            $events->push([
                'at' => $log->filled_at->copy()->setTimeFromTimeString($log->created_at?->format('H:i:s') ?? '00:00:00'),
                'icon' => '⛽',
                'title' => 'Isi BBM '.number_format((float) $log->liters, 2, ',', '.').' L',
                'detail' => 'Odometer '.number_format((int) $log->odometer, 0, ',', '.').' km · '.$log->statusLabel(),
            ]);
        }

        foreach ($this->serviceRecords($vehicleId)->take(10) as $record) {
            $events->push([
                'at' => $record->service_date->copy()->startOfDay(),
                'icon' => '🔧',
                'title' => 'Servis: '.($record->serviceType?->name ?? 'Perbaikan'),
                'detail' => $record->description,
            ]);
        }

        foreach ($this->problems($vehicleId)->take(10) as $problem) {
            $events->push([
                'at' => $problem->created_at,
                'icon' => '🚨',
                'title' => 'Masalah: '.$problem->title,
                'detail' => $problem->severityLabel().' · '.$problem->statusLabel(),
            ]);
        }

        foreach ($this->usages($vehicleId)->take(10) as $usage) {
            $events->push([
                'at' => $usage->started_at,
                'icon' => '🔑',
                'title' => 'Pemakaian oleh '.($usage->driver?->user?->name ?? 'driver'),
                'detail' => ($usage->destination ?? 'Tanpa tujuan').' · '.$usage->durationLabel(),
            ]);
        }

        return $events->sortByDesc('at')->take(25)->values();
    }
}
