<?php

namespace App\Livewire\Fuel;

use App\Models\FuelLog;
use App\Models\FuelPeriodLock;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class FuelLogIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(as: 'status', history: true)]
    public string $statusFilter = '';

    #[Url(as: 'unit', history: true)]
    public string $vehicleFilter = '';

    #[Url(as: 'periode', history: true)]
    public string $periodFilter = '';

    public ?int $verifyingId = null;

    public string $verificationNote = '';

    public string $verificationAction = 'disetujui';

    // Modal koreksi BBM (Kasubag) — alasan wajib
    public ?int $correctingId = null;

    public string $correctionLiters = '';

    public string $correctionPricePerLiter = '';

    public string $correctionOdometer = '';

    public string $correctionReason = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', FuelLog::class);
        $this->periodFilter = now()->format('Y-m');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedVehicleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPeriodFilter(): void
    {
        $this->resetPage();
    }

    public function openVerify(int $id, string $action = 'disetujui'): void
    {
        $log = FuelLog::query()->findOrFail($id);
        Gate::authorize('verify', $log);

        $this->verifyingId = $log->id;
        $this->verificationAction = $action;
        $this->verificationNote = '';
    }

    public function closeVerify(): void
    {
        $this->verifyingId = null;
        $this->verificationNote = '';
        $this->resetErrorBag();
    }

    public function submitVerification(): void
    {
        $log = FuelLog::query()->findOrFail($this->verifyingId);
        Gate::authorize('verify', $log);

        if ($log->isPeriodLocked()) {
            $this->addError('verificationAction', 'Periode BBM ini sudah dikunci. Buka kunci terlebih dahulu.');

            return;
        }

        $this->validate([
            'verificationAction' => ['required', 'in:disetujui,ditolak'],
            'verificationNote' => ['nullable', 'string', 'max:500'],
        ], [
            'verificationAction.required' => 'Pilih keputusan verifikasi.',
        ]);

        $log->update([
            'verification_status' => $this->verificationAction,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'verification_note' => $this->verificationNote ?: null,
        ]);

        activity('fuel')->causedBy(auth()->user())->performedOn($log)
            ->withProperties(['aksi' => 'verifikasi', 'status' => $this->verificationAction])
            ->log('Verifikasi laporan BBM #'.$log->id);

        $this->closeVerify();
        session()->flash('success', 'Verifikasi laporan BBM tersimpan.');
    }

    public function openCorrect(int $id): void
    {
        $log = FuelLog::query()->findOrFail($id);
        Gate::authorize('correct', $log);

        $this->correctingId = $log->id;
        $this->correctionLiters = (string) $log->liters;
        $this->correctionPricePerLiter = (string) $log->price_per_liter;
        $this->correctionOdometer = (string) $log->odometer;
        $this->correctionReason = '';
        $this->resetErrorBag();
    }

    public function closeCorrect(): void
    {
        $this->correctingId = null;
        $this->correctionReason = '';
        $this->resetErrorBag();
    }

    public function submitCorrection(): void
    {
        $log = FuelLog::query()->findOrFail($this->correctingId);
        Gate::authorize('correct', $log);

        if ($log->isPeriodLocked()) {
            $this->addError('correctionReason', 'Periode BBM ini sudah dikunci. Buka kunci terlebih dahulu.');

            return;
        }

        $this->validate([
            'correctionLiters' => ['required', 'numeric', 'min:0.1', 'max:9999'],
            'correctionPricePerLiter' => ['required', 'integer', 'min:1', 'max:9999999'],
            'correctionOdometer' => ['required', 'integer', 'min:0'],
            'correctionReason' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'correctionLiters.required' => 'Jumlah liter wajib diisi.',
            'correctionPricePerLiter.required' => 'Harga per liter wajib diisi.',
            'correctionOdometer.required' => 'Odometer wajib diisi.',
            'correctionReason.required' => 'Alasan koreksi wajib diisi.',
            'correctionReason.min' => 'Alasan koreksi minimal 10 karakter agar dapat diaudit.',
        ]);

        $before = [
            'liters' => (float) $log->liters,
            'price_per_liter' => (int) $log->price_per_liter,
            'total_cost' => (int) $log->total_cost,
            'odometer' => (int) $log->odometer,
        ];

        $liters = round((float) $this->correctionLiters, 2);
        $price = (int) $this->correctionPricePerLiter;

        $log->update([
            'liters' => $liters,
            'price_per_liter' => $price,
            'total_cost' => (int) round($liters * $price),
            'odometer' => (int) $this->correctionOdometer,
            'correction_reason' => $this->correctionReason,
            'corrected_by' => auth()->id(),
            'corrected_at' => now(),
        ]);

        activity('fuel')->causedBy(auth()->user())->performedOn($log)
            ->withProperties([
                'aksi' => 'koreksi',
                'sebelum' => $before,
                'sesudah' => [
                    'liters' => $liters,
                    'price_per_liter' => $price,
                    'total_cost' => (int) round($liters * $price),
                    'odometer' => (int) $this->correctionOdometer,
                ],
                'alasan' => $this->correctionReason,
            ])
            ->log('Koreksi data BBM #'.$log->id.' oleh '.auth()->user()->name);

        $this->closeCorrect();
        session()->flash('success', 'Data BBM dikoreksi dan tercatat di audit log.');
    }

    public function lockPeriod(): void
    {
        Gate::authorize('fuel.lock');

        $period = $this->periodFilter ?: now()->format('Y-m');

        $pending = FuelLog::query()->inPeriod($period)->pending()->count();

        if ($pending > 0) {
            $this->addError('periodLock', "Masih ada {$pending} laporan BBM menunggu verifikasi pada periode ini. Verifikasi dulu sebelum mengunci.");

            return;
        }

        FuelPeriodLock::lockPeriod($period, auth()->user());

        activity('fuel')->causedBy(auth()->user())
            ->withProperties(['periode' => $period, 'aksi' => 'kunci'])
            ->log('Mengunci rekap BBM periode '.$period);

        $this->resetErrorBag('periodLock');
        session()->flash('success', 'Rekap BBM periode '.$period.' dikunci.');
    }

    public function unlockPeriod(): void
    {
        Gate::authorize('fuel.lock');

        $period = $this->periodFilter ?: now()->format('Y-m');

        FuelPeriodLock::unlockPeriod($period);

        activity('fuel')->causedBy(auth()->user())
            ->withProperties(['periode' => $period, 'aksi' => 'buka-kunci'])
            ->log('Membuka kunci rekap BBM periode '.$period);

        session()->flash('success', 'Kunci rekap BBM periode '.$period.' dibuka.');
    }

    public function render()
    {
        $user = auth()->user();

        $logs = FuelLog::query()
            ->with(['vehicle', 'driver.user', 'fuelType', 'gasStation', 'verifier'])
            ->when($this->search, function ($query) {
                $term = $this->search;
                $query->where(function ($q) use ($term) {
                    $q->whereHas('vehicle', fn ($v) => $v->where('plate_number', 'like', "%{$term}%")
                        ->orWhere('unit_code', 'like', "%{$term}%"))
                        ->orWhereHas('driver.user', fn ($u) => $u->where('name', 'like', "%{$term}%"));
                });
            })
            ->when($this->statusFilter, fn ($q) => $q->where('verification_status', $this->statusFilter))
            ->when($this->vehicleFilter, fn ($q) => $q->where('vehicle_id', $this->vehicleFilter))
            ->when($this->periodFilter, fn ($q) => $q->inPeriod($this->periodFilter))
            ->latest('filled_at')
            ->latest('id')
            ->paginate(15);

        $summary = (clone FuelLog::query())
            ->when($this->periodFilter, fn ($q) => $q->inPeriod($this->periodFilter))
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(liters),0) as liters, COALESCE(SUM(total_cost),0) as cost, SUM(verification_status = ?) as pending', [FuelLog::VERIFIKASI_PENDING])
            ->first();

        return view('livewire.fuel.fuel-log-index', [
            'logs' => $logs,
            'vehicles' => Vehicle::query()->orderBy('unit_code')->get(['id', 'unit_code', 'plate_number']),
            'summary' => $summary,
            'periodLocked' => $this->periodFilter ? FuelPeriodLock::isLocked($this->periodFilter) : false,
            'canLock' => $user->can('fuel.lock'),
        ])->title('Laporan BBM');
    }
}
