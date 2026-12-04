<?php

use App\Models\FuelLog;
use App\Models\ProblemReport;
use App\Models\VehicleUsage;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public function mount(): void
    {
        Gate::authorize('viewAny', \App\Models\Vehicle::class);
    }

    public function with(): array
    {
        $driver = auth()->user()->driver;
        $vehicles = auth()->user()->assignedVehicles();

        return [
            'vehicles' => $vehicles,
            'driver' => $driver,
            'activeUsageVehicleIds' => VehicleUsage::query()
                ->where('driver_id', $driver?->id)
                ->active()
                ->pluck('vehicle_id')
                ->all(),
            'lastFuelByVehicle' => FuelLog::query()
                ->where('driver_id', $driver?->id)
                ->whereIn('vehicle_id', $vehicles->pluck('id'))
                ->latest('filled_at')
                ->get()
                ->keyBy('vehicle_id'),
            'openProblemsByVehicle' => ProblemReport::query()
                ->where('driver_id', $driver?->id)
                ->whereIn('vehicle_id', $vehicles->pluck('id'))
                ->open()
                ->get()
                ->groupBy('vehicle_id'),
        ];
    }
}; ?>

<div class="space-y-4">
    @if ($vehicles->isEmpty())
        <x-empty-state icon="🚑" title="Belum ada unit"
            description="Unit default atau unit yang sedang Anda pakai akan tampil di sini. Hubungi PJ Garasi bila belum ada." />
    @else
        <div class="space-y-3">
            @foreach ($vehicles as $vehicle)
                @php
                    $isActive = in_array($vehicle->id, $activeUsageVehicleIds, true);
                    $lastFuel = $lastFuelByVehicle[$vehicle->id] ?? null;
                    $problems = $openProblemsByVehicle[$vehicle->id] ?? collect();
                @endphp
                <div wire:key="unit-{{ $vehicle->id }}" class="card overflow-hidden">
                    @if ($vehicle->photoUrl())
                        <img src="{{ $vehicle->photoUrl() }}" class="h-36 w-full object-cover" alt="Foto {{ $vehicle->unit_code }}">
                    @endif
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-lg font-bold text-slate-900">{{ $vehicle->unit_code }}</p>
                                <p class="text-sm text-slate-600">{{ $vehicle->plate_number }}</p>
                                <p class="text-xs text-slate-500">{{ $vehicle->brand }} {{ $vehicle->model }} · {{ $vehicle->vehicleType?->name }}</p>
                            </div>
                            <x-status-badge :status="$vehicle->status" />
                        </div>

                        <dl class="mt-3 grid grid-cols-2 gap-2 text-xs">
                            <div class="rounded-lg bg-slate-50 p-2">
                                <dt class="text-slate-500">Odometer</dt>
                                <dd class="font-semibold text-slate-900">{{ \App\Support\FormatHelper::number($vehicle->last_odometer) }} km</dd>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-2">
                                <dt class="text-slate-500">BBM</dt>
                                <dd class="font-semibold text-slate-900">{{ $vehicle->fuelType?->name }}</dd>
                            </div>
                            @if ($lastFuel)
                                <div class="rounded-lg bg-slate-50 p-2">
                                    <dt class="text-slate-500">Isi BBM terakhir</dt>
                                    <dd class="font-semibold text-slate-900">{{ \App\Support\FormatHelper::date($lastFuel->filled_at) }}</dd>
                                </div>
                                <div class="rounded-lg bg-slate-50 p-2">
                                    <dt class="text-slate-500">Volume terakhir</dt>
                                    <dd class="font-semibold text-slate-900">{{ \App\Support\FormatHelper::number($lastFuel->liters, 2) }} L</dd>
                                </div>
                            @endif
                        </dl>

                        @if ($problems->isNotEmpty())
                            <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-2 text-xs text-amber-800">
                                ⚠️ {{ $problems->count() }} masalah belum selesai: {{ $problems->pluck('title')->join(', ') }}
                            </div>
                        @endif

                        @if ($isActive)
                            <div class="mt-3 rounded-lg bg-sky-50 p-2 text-xs font-medium text-sky-800">🔑 Sedang Anda pakai</div>
                        @endif

                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <a href="{{ route('driver.fuel.create') }}" wire:navigate class="flex min-h-[44px] items-center justify-center gap-1 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                <span aria-hidden="true">⛽</span> Isi BBM
                            </a>
                            <a href="{{ route('driver.problems.create') }}" wire:navigate class="flex min-h-[44px] items-center justify-center gap-1 rounded-lg border border-rose-300 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                                <span aria-hidden="true">🚨</span> Lapor
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
