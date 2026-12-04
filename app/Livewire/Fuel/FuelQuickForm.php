<?php

namespace App\Livewire\Fuel;

use App\Models\Driver;
use App\Models\FuelLog;
use App\Models\FuelType;
use App\Models\GasStation;
use App\Models\Vehicle;
use App\Services\FuelAnomalyDetector;
use App\Services\ImageUploadService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class FuelQuickForm extends Component
{
    use WithFileUploads;

    /** Langkah 1: pilih unit; Langkah 2: isi BBM. */
    public int $step = 1;

    public string $vehicle_id = '';

    public string $filled_at = '';

    public string $liters = '';

    public string $odometer = '';

    public string $price_per_liter = '';

    public string $gas_station_id = '';

    public string $notes = '';

    public $photo = null;

    public ?int $lastFuelLogId = null;

    public function mount(): void
    {
        Gate::authorize('create', FuelLog::class);

        $this->filled_at = now()->format('Y-m-d\TH:i');

        $driver = auth()->user()->driver;
        $vehicles = $this->availableVehicles();

        // Jika driver punya unit default & hanya satu pilihan, langsung ke langkah 2 (hemat tap)
        if ($driver?->default_vehicle_id && $vehicles->count() >= 1) {
            $default = $vehicles->firstWhere('id', $driver->default_vehicle_id);
            if ($default) {
                $this->selectVehicle($default->id);
            }
        } elseif ($vehicles->count() === 1) {
            $this->selectVehicle($vehicles->first()->id);
        }
    }

    /**
     * Unit yang bisa dipilih driver: unit default + unit aktif yang sedang dipakai.
     */
    private function availableVehicles()
    {
        return auth()->user()->assignedVehicles();
    }

    public function selectVehicle(int $vehicleId): void
    {
        $vehicle = $this->availableVehicles()->firstWhere('id', $vehicleId);

        if (! $vehicle) {
            $this->addError('vehicle_id', 'Unit tidak tersedia untuk Anda.');

            return;
        }

        $this->vehicle_id = (string) $vehicle->id;

        // Prefill cerdas: BBM & harga dari data kendaraan.
        // Harga di-cast ke int agar tidak terbentuk "10000.00" yang
        // ditolak aturan validasi integer.
        $defaultPrice = $vehicle->fuelType?->default_price_per_liter;
        $this->price_per_liter = $defaultPrice !== null ? (string) (int) round((float) $defaultPrice) : '';
        $this->odometer = (string) $vehicle->last_odometer;

        $this->step = 2;
        $this->resetErrorBag();
    }

    public function back(): void
    {
        $this->step = 1;
        $this->resetErrorBag();
    }

    public function save(FuelAnomalyDetector $detector, ImageUploadService $images): void
    {
        Gate::authorize('create', FuelLog::class);

        $this->validate([
            'vehicle_id' => ['required', 'integer'],
            'filled_at' => ['required', 'date'],
            'liters' => ['required', 'numeric', 'min:0.1', 'max:500'],
            'odometer' => ['required', 'integer', 'min:0', 'max:9999999'],
            'price_per_liter' => ['required', 'integer', 'min:1', 'max:1000000'],
            'gas_station_id' => ['nullable', 'integer'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'liters.required' => 'Jumlah liter wajib diisi.',
            'liters.min' => 'Jumlah liter minimal 0,1.',
            'odometer.required' => 'Odometer wajib diisi.',
            'price_per_liter.required' => 'Harga per liter wajib diisi.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $vehicle = $this->availableVehicles()->firstWhere('id', (int) $this->vehicle_id);

        if (! $vehicle) {
            $this->addError('vehicle_id', 'Unit tidak tersedia untuk Anda.');

            return;
        }

        $liters = (float) $this->liters;
        $price = (int) $this->price_per_liter;
        $odometer = (int) $this->odometer;
        $filledAt = Carbon::parse($this->filled_at);

        $analysis = $detector->analyze($vehicle, $filledAt, $liters, $price, $odometer);

        $log = FuelLog::query()->create([
            'vehicle_id' => $vehicle->id,
            'driver_id' => auth()->user()->driver?->id,
            'fuel_type_id' => $vehicle->fuel_type_id,
            'gas_station_id' => $this->gas_station_id ?: null,
            'filled_at' => $filledAt->toDateString(),
            'liters' => $liters,
            'price_per_liter' => $price,
            'total_cost' => (int) round($liters * $price),
            'odometer' => $odometer,
            'distance' => $analysis['distance'],
            'consumption' => $analysis['consumption'],
            'anomaly_flags' => $analysis['flags'] ?: null,
            'verification_status' => FuelLog::VERIFIKASI_PENDING,
            'photo_path' => $this->photo ? $images->storeCompressedImage($this->photo, 'fuel') : null,
            'notes' => $this->notes ?: null,
        ]);

        // Sinkronkan odometer kendaraan bila lebih tinggi
        if ($odometer > (int) $vehicle->last_odometer) {
            $vehicle->update(['last_odometer' => $odometer]);
        }

        $this->lastFuelLogId = $log->id;

        session()->flash(
            'success',
            'Laporan BBM tersimpan ('.$log->liters.' L). '
            .($log->hasAnomaly() ? '⚠️ Ditandai untuk verifikasi PJ Garasi.' : 'Menunggu verifikasi PJ Garasi.')
        );

        $this->reset(['liters', 'notes', 'photo', 'gas_station_id']);
        $this->step = 1;
    }

    public function render()
    {
        $vehicles = $this->availableVehicles();
        $selected = $vehicles->firstWhere('id', (int) $this->vehicle_id);

        return view('livewire.fuel.fuel-quick-form', [
            'vehicles' => $vehicles,
            'selected' => $selected,
            'gasStations' => GasStation::query()->active()->orderBy('name')->get(),
            'fuelTypes' => FuelType::query()->active()->orderBy('name')->get(),
        ])->title('Isi Laporan BBM');
    }
}
