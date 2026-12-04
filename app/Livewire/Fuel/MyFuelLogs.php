<?php

namespace App\Livewire\Fuel;

use App\Models\FuelLog;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class MyFuelLogs extends Component
{
    use WithPagination;

    public function mount(): void
    {
        Gate::authorize('viewAny', FuelLog::class);
    }

    public function render()
    {
        $driverId = auth()->user()->driver?->id ?? 0;

        $logs = FuelLog::query()
            ->with(['vehicle', 'fuelType', 'verifier'])
            ->where('driver_id', $driverId)
            ->latest('filled_at')
            ->latest('id')
            ->paginate(10);

        return view('livewire.fuel.my-fuel-logs', [
            'logs' => $logs,
        ])->title('Riwayat BBM Saya');
    }
}
