<?php

namespace App\Livewire\Usages;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Models\VehicleUsage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class UsageControl extends Component
{
    public ?int $endingId = null;

    public string $end_odometer = '';

    public string $end_notes = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', VehicleUsage::class);
    }

    /**
     * Mulai pemakaian unit. Cegah double-booking dengan transaksi + cek status.
     */
    public function start(int $vehicleId): void
    {
        Gate::authorize('create', VehicleUsage::class);

        $driver = auth()->user()->driver;

        if (! $driver) {
            session()->flash('error', 'Profil driver Anda belum lengkap. Hubungi PJ Garasi.');

            return;
        }

        DB::transaction(function () use ($vehicleId, $driver) {
            /** @var Vehicle $vehicle */
            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($vehicleId);

            if ($vehicle->status !== VehicleStatus::TERSEDIA) {
                session()->flash('error', 'Unit tidak tersedia (status: '.$vehicle->status->label().').');
                $this->addError('start', 'Unit tidak tersedia.');

                return;
            }

            $alreadyActive = VehicleUsage::query()
                ->where('vehicle_id', $vehicle->id)
                ->where('status', VehicleUsage::STATUS_AKTIF)
                ->exists();

            if ($alreadyActive) {
                session()->flash('error', 'Unit sedang dipakai. Muat ulang halaman.');
                $this->addError('start', 'Unit sedang dipakai.');

                return;
            }

            VehicleUsage::query()->create([
                'vehicle_id' => $vehicle->id,
                'driver_id' => $driver->id,
                'created_by' => auth()->id(),
                'purpose' => 'Pemakaian unit',
                'started_at' => now(),
                'start_odometer' => $vehicle->last_odometer,
                'status' => VehicleUsage::STATUS_AKTIF,
            ]);

            $vehicle->update(['status' => VehicleStatus::SEDANG_DIPAKAI]);
        });

        if (! $this->getErrorBag()->has('start')) {
            session()->flash('success', 'Pemakaian unit dimulai.');
        }
    }

    public function openEnd(int $usageId): void
    {
        $usage = VehicleUsage::query()->findOrFail($usageId);
        Gate::authorize('end', $usage);

        $this->endingId = $usage->id;
        $this->end_odometer = (string) ($usage->vehicle?->last_odometer ?? '');
        $this->end_notes = '';
    }

    public function closeEnd(): void
    {
        $this->endingId = null;
        $this->end_odometer = '';
        $this->end_notes = '';
        $this->resetErrorBag();
    }

    public function end(): void
    {
        $usage = VehicleUsage::query()->findOrFail($this->endingId);
        Gate::authorize('end', $usage);

        $this->validate([
            'end_odometer' => ['required', 'integer', 'min:0'],
        ], [
            'end_odometer.required' => 'Odometer akhir wajib diisi.',
        ]);

        $endOdometer = (int) $this->end_odometer;

        if ($usage->start_odometer !== null && $endOdometer < $usage->start_odometer) {
            $this->addError('end_odometer', 'Odometer akhir tidak boleh lebih kecil dari odometer awal ('.$usage->start_odometer.' km).');

            return;
        }

        DB::transaction(function () use ($usage, $endOdometer) {
            $usage->update([
                'ended_at' => now(),
                'end_odometer' => $endOdometer,
                'distance' => $usage->start_odometer !== null ? max(0, $endOdometer - $usage->start_odometer) : null,
                'status' => VehicleUsage::STATUS_SELESAI,
                'notes' => $this->end_notes ?: $usage->notes,
            ]);

            $vehicle = $usage->vehicle;

            if ($vehicle) {
                // Kembalikan ke tersedia kecuali sedang dalam servis / rusak
                $newStatus = in_array($vehicle->status, [VehicleStatus::SEDANG_DIPAKAI, VehicleStatus::TERSEDIA], true)
                    ? VehicleStatus::TERSEDIA
                    : $vehicle->status;

                $vehicle->update([
                    'status' => $newStatus,
                    'last_odometer' => max((int) $vehicle->last_odometer, $endOdometer),
                ]);
            }
        });

        $this->closeEnd();
        session()->flash('success', 'Pemakaian unit selesai.');
    }

    public function render()
    {
        $user = auth()->user();
        $driver = $user->driver;

        // Unit yang sedang dipakai driver ini
        $myActive = VehicleUsage::query()
            ->with('vehicle')
            ->where('driver_id', $driver?->id)
            ->active()
            ->get();

        // Unit tersedia untuk dimulai
        $available = Vehicle::query()
            ->with('vehicleType')
            ->where('status', VehicleStatus::TERSEDIA->value)
            ->orderBy('unit_code')
            ->get();

        $history = VehicleUsage::query()
            ->with('vehicle')
            ->where('driver_id', $driver?->id)
            ->latest('started_at')
            ->limit(10)
            ->get();

        return view('livewire.usages.usage-control', [
            'myActive' => $myActive,
            'available' => $available,
            'history' => $history,
        ])->title('Pemakaian Unit');
    }
}
