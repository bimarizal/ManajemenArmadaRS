<?php

namespace App\Livewire\Drivers;

use App\Http\Requests\DriverRequest;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class DriverIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    public bool $showForm = false;

    public ?int $driverId = null;

    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $password = '';

    public string $sim_number = '';

    public string $sim_type = 'B1';

    public string $sim_valid_until = '';

    public string $phone = '';

    public string $default_vehicle_id = '';

    public bool $is_active = true;

    public string $notes = '';

    public ?int $confirmingDeleteId = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', Driver::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        Gate::authorize('create', Driver::class);
        $this->resetForm();
        $this->sim_valid_until = now()->addYears(2)->format('Y-m-d');
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $driver = Driver::query()->with('user')->findOrFail($id);
        Gate::authorize('update', $driver);

        $this->driverId = $driver->id;
        $this->name = $driver->user?->name ?? '';
        $this->username = $driver->user?->username ?? '';
        $this->email = $driver->user?->email ?? '';
        $this->password = '';
        $this->sim_number = $driver->sim_number;
        $this->sim_type = $driver->sim_type;
        $this->sim_valid_until = $driver->sim_valid_until?->format('Y-m-d') ?? '';
        $this->phone = $driver->phone;
        $this->default_vehicle_id = (string) ($driver->default_vehicle_id ?? '');
        $this->is_active = (bool) $driver->is_active;
        $this->notes = (string) $driver->notes;
        $this->showForm = true;
    }

    public function save(): void
    {
        $driver = $this->driverId ? Driver::query()->findOrFail($this->driverId) : new Driver;
        Gate::authorize($this->driverId ? 'update' : 'create', $driver);

        $request = DriverRequest::createFrom(request());
        $request->setContainer(app());
        $request->existingUserId = $driver->exists ? $driver->user_id : null;

        $validated = $this->validate($request->rules(), $request->messages(), $request->attributes());

        DB::transaction(function () use ($validated, $driver) {
            if ($driver->exists) {
                $user = $driver->user;
                $user->fill([
                    'name' => $validated['name'],
                    'username' => $validated['username'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'is_active' => $this->is_active,
                ]);
                if (! empty($validated['password'])) {
                    $user->password = $validated['password'];
                }
                $user->save();
            } else {
                $user = User::query()->create([
                    'name' => $validated['name'],
                    'username' => $validated['username'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'password' => $validated['password'],
                    'is_active' => $this->is_active,
                    'email_verified_at' => now(),
                ]);
                $user->assignRole(User::ROLE_DRIVER);
            }

            $driver->fill([
                'user_id' => $user->id,
                'default_vehicle_id' => $this->default_vehicle_id ?: null,
                'sim_number' => $validated['sim_number'],
                'sim_type' => $validated['sim_type'],
                'sim_valid_until' => $validated['sim_valid_until'],
                'phone' => $validated['phone'],
                'is_active' => $this->is_active,
                'notes' => $this->notes ?: null,
            ])->save();
        });

        session()->flash('success', $this->driverId ? 'Data driver berhasil diperbarui.' : 'Driver baru berhasil ditambahkan.');

        $this->showForm = false;
        $this->resetForm();
    }

    public function confirmDelete(int $id): void
    {
        $this->confirmingDeleteId = $id;
    }

    public function delete(): void
    {
        $driver = Driver::query()->findOrFail($this->confirmingDeleteId);
        Gate::authorize('delete', $driver);

        if ($driver->fuelLogs()->exists() || $driver->usages()->exists()) {
            session()->flash('error', 'Driver tidak bisa dihapus karena memiliki riwayat BBM/pemakaian. Nonaktifkan akunnya saja.');
            $this->confirmingDeleteId = null;

            return;
        }

        DB::transaction(function () use ($driver) {
            $driver->user?->update(['is_active' => false]);
            $driver->delete();
        });

        $this->confirmingDeleteId = null;
        session()->flash('success', 'Data driver berhasil dihapus.');
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(['driverId', 'name', 'username', 'email', 'password', 'sim_number', 'sim_valid_until', 'phone', 'default_vehicle_id', 'notes']);
        $this->sim_type = 'B1';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        $drivers = Driver::query()
            ->with(['user', 'defaultVehicle'])
            ->when($this->search, function ($query) {
                $term = $this->search;
                $query->where(function ($q) use ($term) {
                    $q->where('sim_number', 'like', "%{$term}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")
                            ->orWhere('username', 'like', "%{$term}%")
                            ->orWhere('email', 'like', "%{$term}%"));
                });
            })
            ->orderBy('id')
            ->paginate(10);

        return view('livewire.drivers.driver-index', [
            'drivers' => $drivers,
            'vehicles' => Vehicle::query()->operational()->orderBy('unit_code')->get(['id', 'unit_code', 'plate_number']),
        ])->title('Data Driver');
    }
}
