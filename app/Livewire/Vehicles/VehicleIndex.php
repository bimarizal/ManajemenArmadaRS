<?php

namespace App\Livewire\Vehicles;

use App\Enums\VehicleStatus;
use App\Http\Requests\VehicleRequest;
use App\Models\FuelType;
use App\Models\Vehicle;
use App\Models\VehicleType;
use App\Services\ImageUploadService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class VehicleIndex extends Component
{
    use WithFileUploads, WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(as: 'status', history: true)]
    public string $statusFilter = '';

    #[Url(as: 'jenis', history: true)]
    public string $typeFilter = '';

    public bool $showForm = false;

    public ?int $vehicleId = null;

    public string $unit_code = '';

    public string $plate_number = '';

    public string $vehicle_type_id = '';

    public string $fuel_type_id = '';

    public string $brand = '';

    public string $model = '';

    public string $year = '';

    public string $color = '';

    public string $chassis_number = '';

    public string $engine_number = '';

    public string $tank_capacity = '';

    public string $initial_odometer = '0';

    public string $last_odometer = '0';

    public string $status = 'tersedia';

    public string $notes = '';

    public $photo = null;

    public ?string $existingPhoto = null;

    public ?int $confirmingDeleteId = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', Vehicle::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        Gate::authorize('create', Vehicle::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $vehicle = Vehicle::query()->findOrFail($id);
        Gate::authorize('update', $vehicle);

        $this->vehicleId = $vehicle->id;
        $this->unit_code = $vehicle->unit_code;
        $this->plate_number = $vehicle->plate_number;
        $this->vehicle_type_id = (string) $vehicle->vehicle_type_id;
        $this->fuel_type_id = (string) $vehicle->fuel_type_id;
        $this->brand = $vehicle->brand;
        $this->model = $vehicle->model;
        $this->year = (string) $vehicle->year;
        $this->color = (string) $vehicle->color;
        $this->chassis_number = (string) $vehicle->chassis_number;
        $this->engine_number = (string) $vehicle->engine_number;
        $this->tank_capacity = (string) $vehicle->tank_capacity;
        $this->initial_odometer = (string) $vehicle->initial_odometer;
        $this->last_odometer = (string) $vehicle->last_odometer;
        $this->status = $vehicle->status->value;
        $this->notes = (string) $vehicle->notes;
        $this->existingPhoto = $vehicle->photo_path;
        $this->photo = null;
        $this->showForm = true;
    }

    public function save(ImageUploadService $imageService): void
    {
        $vehicle = $this->vehicleId ? Vehicle::query()->findOrFail($this->vehicleId) : new Vehicle;
        Gate::authorize($this->vehicleId ? 'update' : 'create', $vehicle);

        $request = VehicleRequest::createFrom(request());
        $request->setContainer(app());
        $request->ignoreId = $vehicle->exists ? $vehicle->id : null;

        $this->validate($request->rules(), $request->messages(), $request->attributes());

        $payload = [
            'unit_code' => $this->unit_code,
            'plate_number' => $this->plate_number,
            'vehicle_type_id' => (int) $this->vehicle_type_id,
            'fuel_type_id' => (int) $this->fuel_type_id,
            'brand' => $this->brand,
            'model' => $this->model,
            'year' => (int) $this->year,
            'color' => $this->color ?: null,
            'chassis_number' => $this->chassis_number ?: null,
            'engine_number' => $this->engine_number ?: null,
            'tank_capacity' => $this->tank_capacity !== '' ? $this->tank_capacity : null,
            'initial_odometer' => (int) $this->initial_odometer,
            'last_odometer' => (int) $this->last_odometer,
            'status' => $this->status,
            'notes' => $this->notes ?: null,
        ];

        if ($this->photo) {
            $payload['photo_path'] = $imageService->storeCompressedImage($this->photo, 'vehicles');
            if ($this->existingPhoto) {
                $imageService->deleteIfExists($this->existingPhoto);
            }
        }

        if ($this->vehicleId) {
            $vehicle->update($payload);
            activity('vehicle')->causedBy(auth()->user())->performedOn($vehicle)
                ->withProperties(['aksi' => 'ubah data kendaraan'])->log('Mengubah kendaraan ' . $vehicle->plate_number);
            session()->flash('success', 'Data kendaraan berhasil diperbarui.');
        } else {
            $vehicle = Vehicle::query()->create($payload);
            activity('vehicle')->causedBy(auth()->user())->performedOn($vehicle)
                ->withProperties(['aksi' => 'tambah kendaraan'])->log('Menambah kendaraan ' . $vehicle->plate_number);
            session()->flash('success', 'Kendaraan baru berhasil ditambahkan.');
        }

        $this->showForm = false;
        $this->resetForm();
    }

    public function confirmDelete(int $id): void
    {
        $this->confirmingDeleteId = $id;
    }

    public function delete(ImageUploadService $imageService): void
    {
        $vehicle = Vehicle::query()->findOrFail($this->confirmingDeleteId);
        Gate::authorize('delete', $vehicle);

        if ($vehicle->fuelLogs()->exists() || $vehicle->usages()->exists()) {
            session()->flash('error', 'Kendaraan tidak bisa dihapus karena sudah memiliki riwayat BBM/pemakaian. Ubah status menjadi nonaktif.');
            $this->confirmingDeleteId = null;

            return;
        }

        $vehicle->delete();
        $this->confirmingDeleteId = null;
        session()->flash('success', 'Kendaraan berhasil dihapus.');
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset([
            'vehicleId', 'unit_code', 'plate_number', 'vehicle_type_id', 'fuel_type_id', 'brand', 'model',
            'year', 'color', 'chassis_number', 'engine_number', 'tank_capacity', 'initial_odometer',
            'last_odometer', 'notes', 'photo', 'existingPhoto',
        ]);
        $this->status = VehicleStatus::TERSEDIA->value;
        $this->initial_odometer = '0';
        $this->last_odometer = '0';
        $this->resetValidation();
    }

    public function render()
    {
        $vehicles = Vehicle::query()
            ->with(['vehicleType', 'fuelType'])
            ->when($this->search, fn ($q) => $q->search($this->search))
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->typeFilter, fn ($q) => $q->where('vehicle_type_id', $this->typeFilter))
            ->orderBy('unit_code')
            ->paginate(10);

        return view('livewire.vehicles.vehicle-index', [
            'vehicles' => $vehicles,
            'vehicleTypes' => VehicleType::query()->active()->orderBy('name')->get(),
            'fuelTypes' => FuelType::query()->active()->orderBy('name')->get(),
            'statuses' => VehicleStatus::options(),
        ])->title('Data Kendaraan');
    }
}
