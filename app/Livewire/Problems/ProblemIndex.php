<?php

namespace App\Livewire\Problems;

use App\Models\ProblemReport;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ProblemIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(as: 'status', history: true)]
    public string $statusFilter = '';

    #[Url(as: 'tingkat', history: true)]
    public string $severityFilter = '';

    /** Hanya tampilkan milik driver yang login. */
    public bool $onlyMine = false;

    public ?int $detailId = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', ProblemReport::class);

        if (auth()->user()->isDriver()) {
            $this->onlyMine = true;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSeverityFilter(): void
    {
        $this->resetPage();
    }

    public function showDetail(int $id): void
    {
        $report = ProblemReport::query()->findOrFail($id);
        Gate::authorize('view', $report);
        $this->detailId = $report->id;
    }

    public function closeDetail(): void
    {
        $this->detailId = null;
    }

    public function verify(int $id): void
    {
        $report = ProblemReport::query()->findOrFail($id);
        Gate::authorize('verify', $report);

        $report->update([
            'status' => ProblemReport::STATUS_DIVERIFIKASI,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        activity('problem')->causedBy(auth()->user())->performedOn($report)
            ->log('Verifikasi laporan masalah #'.$report->id);

        session()->flash('success', 'Laporan masalah diverifikasi.');
    }

    public function resolve(int $id): void
    {
        $report = ProblemReport::query()->findOrFail($id);
        Gate::authorize('resolve', $report);

        $report->update([
            'status' => ProblemReport::STATUS_SELESAI,
            'resolved_at' => now(),
        ]);

        // Lepas grounding bila tidak ada laporan berat lain yang masih terbuka
        $vehicle = $report->vehicle;
        if ($vehicle && $vehicle->status === \App\Enums\VehicleStatus::RUSAK) {
            $otherHeavy = ProblemReport::query()
                ->where('vehicle_id', $vehicle->id)
                ->where('id', '!=', $report->id)
                ->where('severity', ProblemReport::SEVERITY_BERAT)
                ->open()
                ->exists();

            if (! $otherHeavy) {
                $vehicle->update(['status' => \App\Enums\VehicleStatus::TERSEDIA]);
            }
        }

        session()->flash('success', 'Laporan masalah diselesaikan.');
    }

    public function render()
    {
        $user = auth()->user();

        $reports = ProblemReport::query()
            ->with(['vehicle', 'driver.user', 'category', 'verifier'])
            ->when($this->onlyMine, fn ($q) => $q->where('driver_id', $user->driver?->id ?? 0))
            ->when($this->search, function ($query) {
                $term = $this->search;
                $query->where(function ($q) use ($term) {
                    $q->where('title', 'like', "%{$term}%")
                        ->orWhereHas('vehicle', fn ($v) => $v->where('unit_code', 'like', "%{$term}%")
                            ->orWhere('plate_number', 'like', "%{$term}%"));
                });
            })
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->severityFilter, fn ($q) => $q->where('severity', $this->severityFilter))
            ->latest('id')
            ->paginate(10);

        $detail = $this->detailId ? ProblemReport::query()->with(['vehicle', 'driver.user', 'category', 'verifier'])->find($this->detailId) : null;

        return view('livewire.problems.problem-index', [
            'reports' => $reports,
            'detail' => $detail,
            'isDriverView' => $user->isDriver(),
        ])->title($user->isDriver() ? 'Laporan Masalah Saya' : 'Laporan Masalah');
    }
}
