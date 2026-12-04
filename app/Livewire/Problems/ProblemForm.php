<?php

namespace App\Livewire\Problems;

use App\Models\ProblemCategory;
use App\Models\ProblemReport;
use App\Services\ImageUploadService;
use App\Services\ProblemReportService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class ProblemForm extends Component
{
    use WithFileUploads;

    public string $vehicle_id = '';

    public string $problem_category_id = '';

    public string $severity = ProblemReport::SEVERITY_RINGAN;

    public string $title = '';

    public string $description = '';

    public $photo = null;

    public function mount(): void
    {
        Gate::authorize('create', ProblemReport::class);

        $vehicles = auth()->user()->assignedVehicles();
        if ($vehicles->count() === 1) {
            $this->vehicle_id = (string) $vehicles->first()->id;
        }
    }

    public function save(ProblemReportService $service, ImageUploadService $images): void
    {
        Gate::authorize('create', ProblemReport::class);

        $this->validate([
            'vehicle_id' => ['required', 'integer'],
            'problem_category_id' => ['nullable', 'integer'],
            'severity' => ['required', 'in:ringan,berat'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'vehicle_id.required' => 'Pilih unit yang bermasalah.',
            'title.required' => 'Judul masalah wajib diisi.',
            'description.required' => 'Deskripsi masalah wajib diisi.',
            'description.min' => 'Deskripsi minimal 10 karakter agar jelas.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $vehicle = auth()->user()->assignedVehicles()->firstWhere('id', (int) $this->vehicle_id);

        if (! $vehicle) {
            $this->addError('vehicle_id', 'Unit tidak tersedia untuk Anda.');

            return;
        }

        $report = ProblemReport::query()->create([
            'vehicle_id' => $vehicle->id,
            'driver_id' => auth()->user()->driver?->id,
            'reported_by' => auth()->id(),
            'problem_category_id' => $this->problem_category_id ?: null,
            'severity' => $this->severity,
            'title' => $this->title,
            'description' => $this->description,
            'status' => ProblemReport::STATUS_BARU,
            'photo_path' => $this->photo ? $images->storeCompressedImage($this->photo, 'problems') : null,
        ]);

        $service->handleNewReport($report);

        session()->flash(
            'success',
            $report->isHeavy()
                ? 'Laporan kerusakan berat terkirim. Unit ditandai RUSAK dan PJ Garasi + Kasubag telah diberi tahu.'
                : 'Laporan masalah terkirim ke PJ Garasi.'
        );

        $this->redirectRoute('driver.problems.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.problems.problem-form', [
            'vehicles' => auth()->user()->assignedVehicles(),
            'categories' => ProblemCategory::query()->active()->orderBy('name')->get(),
        ])->title('Lapor Masalah');
    }
}
