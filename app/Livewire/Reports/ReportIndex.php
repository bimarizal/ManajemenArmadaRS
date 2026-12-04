<?php

namespace App\Livewire\Reports;

use App\Enums\ReportType;
use App\Services\ReportService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ReportIndex extends Component
{
    use WithPagination;

    #[Url(as: 'jenis', history: true)]
    public string $type = 'fuel_summary';

    #[Url(as: 'dari', history: true)]
    public string $start = '';

    #[Url(as: 'sampai', history: true)]
    public string $end = '';

    #[Url(as: 'unit', history: true)]
    public string $vehicle_id = '';

    public function mount(): void
    {
        Gate::authorize('reports.view');

        $defaults = app(ReportService::class)->defaultDateRange();

        if ($this->start === '') {
            $this->start = $defaults['start'];
        }

        if ($this->end === '') {
            $this->end = $defaults['end'];
        }
    }

    public function selectType(string $type): void
    {
        if (ReportType::tryFrom($type) === null) {
            return;
        }

        $this->type = $type;
        $this->resetPage();
    }

    public function updatedStart(): void
    {
        $this->resetPage();
    }

    public function updatedEnd(): void
    {
        $this->resetPage();
    }

    public function updatedVehicleId(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $defaults = app(ReportService::class)->defaultDateRange();
        $this->start = $defaults['start'];
        $this->end = $defaults['end'];
        $this->vehicle_id = '';
        $this->resetPage();
    }

    /**
     * Query string untuk tombol export (dipakai di Blade).
     *
     * @return array<string, string>
     */
    public function exportParams(): array
    {
        return array_filter([
            'start' => $this->start ?: null,
            'end' => $this->end ?: null,
            'vehicle_id' => $this->vehicle_id ?: null,
        ], fn ($value) => $value !== null && $value !== '');
    }

    public function render()
    {
        $reportType = ReportType::tryFrom($this->type) ?? ReportType::FUEL_SUMMARY;
        $service = app(ReportService::class);

        $filters = [
            'start' => $this->start ?: null,
            'end' => $this->end ?: null,
            'vehicle_id' => $this->vehicle_id ? (int) $this->vehicle_id : null,
        ];

        // Validasi ringan rentang tanggal
        if ($this->start && $this->end && $this->end < $this->start) {
            $this->addError('end', 'Tanggal akhir tidak boleh sebelum tanggal mulai.');
        }

        $rows = $reportType->usesDateRange() || $this->vehicle_id
            ? $service->rows($reportType, $filters)
            : $service->rows($reportType, ['vehicle_id' => $filters['vehicle_id']]);

        // Paginasi manual agar tabel tetap ringan di layar
        $perPage = 25;
        $total = $rows->count();
        $page = max(1, (int) $this->getPage());
        $pagedRows = $rows->forPage($page, $perPage);

        return view('livewire.reports.report-index', [
            'reportType' => $reportType,
            'reportTypes' => ReportType::options(),
            'headings' => $reportType->headings(),
            'rows' => $pagedRows,
            'total' => $total,
            'summary' => $service->summary($reportType, $filters),
            'periodLabel' => $service->periodLabel($reportType, $filters),
            'vehicles' => $service->vehicleOptions(),
            'perPage' => $perPage,
        ])->title('Laporan');
    }
}
