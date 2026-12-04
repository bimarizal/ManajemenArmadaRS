<?php

namespace App\Livewire\Services;

use App\Models\ServiceRecord;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use App\Models\Vehicle;
use App\Models\Workshop;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ServiceRecordIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    public bool $showForm = false;

    public ?int $editId = null;

    public string $service_request_id = '';

    public string $vehicle_id = '';

    public string $service_type_id = '';

    public string $workshop_id = '';

    public string $service_date = '';

    public string $odometer = '';

    public string $description = '';

    public string $cost = '0';

    public string $invoice_number = '';

    public string $next_service_date = '';

    public string $next_service_odometer = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', ServiceRecord::class);
        $this->service_date = now()->format('Y-m-d');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(?int $requestId = null): void
    {
        Gate::authorize('create', ServiceRecord::class);
        $this->resetForm();
        $this->service_date = now()->format('Y-m-d');

        if ($requestId) {
            $request = ServiceRequest::query()->findOrFail($requestId);

            // Wajib sudah disetujui — tidak boleh mencatat servis tanpa approval
            if (! $request->isApproved()) {
                session()->flash('error', 'Servis hanya dapat dicatat setelah pengajuan disetujui Kasubag.');

                return;
            }

            $this->service_request_id = (string) $request->id;
            $this->vehicle_id = (string) $request->vehicle_id;
            $this->service_type_id = (string) ($request->service_type_id ?? '');
            $this->workshop_id = (string) ($request->workshop_id ?? '');
            $this->description = $request->description;
            $this->cost = (string) $request->estimated_cost;
        }

        $this->showForm = true;
    }

    public function save(): void
    {
        $record = $this->editId ? ServiceRecord::query()->findOrFail($this->editId) : new ServiceRecord;
        Gate::authorize($this->editId ? 'update' : 'create', $record);

        $validated = $this->validate([
            'service_request_id' => ['nullable', 'integer', 'exists:service_requests,id'],
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'service_type_id' => ['nullable', 'integer', 'exists:service_types,id'],
            'workshop_id' => ['nullable', 'integer', 'exists:workshops,id'],
            'service_date' => ['required', 'date'],
            'odometer' => ['nullable', 'integer', 'min:0'],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'cost' => ['required', 'integer', 'min:0'],
            'invoice_number' => ['nullable', 'string', 'max:50'],
            'next_service_date' => ['nullable', 'date', 'after_or_equal:service_date'],
            'next_service_odometer' => ['nullable', 'integer', 'min:0'],
        ], [
            'vehicle_id.required' => 'Pilih unit yang diservis.',
            'service_date.required' => 'Tanggal servis wajib diisi.',
            'description.required' => 'Uraian pekerjaan wajib diisi.',
            'cost.required' => 'Biaya servis wajib diisi.',
            'next_service_date.after_or_equal' => 'Jadwal servis berikutnya tidak boleh sebelum tanggal servis.',
        ]);

        // Bila tertaut pengajuan, pastikan sudah disetujui
        if (! empty($validated['service_request_id'])) {
            $request = ServiceRequest::query()->findOrFail($validated['service_request_id']);
            if (! $request->isApproved()) {
                $this->addError('service_request_id', 'Pengajuan belum disetujui Kasubag.');

                return;
            }
        }

        DB::transaction(function () use ($validated, $record) {
            $payload = [
                'service_request_id' => $validated['service_request_id'] ?: null,
                'vehicle_id' => (int) $validated['vehicle_id'],
                'service_type_id' => $validated['service_type_id'] ?: null,
                'workshop_id' => $validated['workshop_id'] ?: null,
                'service_date' => $validated['service_date'],
                'odometer' => $validated['odometer'] !== '' && $validated['odometer'] !== null ? (int) $validated['odometer'] : null,
                'description' => $validated['description'],
                'cost' => (int) $validated['cost'],
                'invoice_number' => $validated['invoice_number'] ?: null,
                'next_service_date' => $validated['next_service_date'] ?: null,
                'next_service_odometer' => $validated['next_service_odometer'] ?: null,
                'recorded_by' => $record->recorded_by ?? auth()->id(),
            ];

            $record->fill($payload)->save();

            // Tandai pengajuan selesai & unit kembali tersedia bila sebelumnya dalam servis
            if ($record->service_request_id) {
                ServiceRequest::query()->whereKey($record->service_request_id)
                    ->update(['status' => ServiceRequest::STATUS_SELESAI]);
            }

            $vehicle = Vehicle::query()->find($record->vehicle_id);
            if ($vehicle) {
                $updates = [];
                if ($record->odometer && $record->odometer > (int) $vehicle->last_odometer) {
                    $updates['last_odometer'] = (int) $record->odometer;
                }
                if ($vehicle->status === \App\Enums\VehicleStatus::DALAM_SERVIS) {
                    $updates['status'] = \App\Enums\VehicleStatus::TERSEDIA;
                }
                if ($updates) {
                    $vehicle->update($updates);
                }
            }
        });

        session()->flash('success', $this->editId ? 'Catatan servis diperbarui.' : 'Catatan servis tersimpan.');
        $this->showForm = false;
        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $record = ServiceRecord::query()->findOrFail($id);
        Gate::authorize('update', $record);

        $this->editId = $record->id;
        $this->service_request_id = (string) ($record->service_request_id ?? '');
        $this->vehicle_id = (string) $record->vehicle_id;
        $this->service_type_id = (string) ($record->service_type_id ?? '');
        $this->workshop_id = (string) ($record->workshop_id ?? '');
        $this->service_date = $record->service_date?->format('Y-m-d') ?? '';
        $this->odometer = (string) ($record->odometer ?? '');
        $this->description = $record->description;
        $this->cost = (string) $record->cost;
        $this->invoice_number = (string) $record->invoice_number;
        $this->next_service_date = $record->next_service_date?->format('Y-m-d') ?? '';
        $this->next_service_odometer = (string) ($record->next_service_odometer ?? '');
        $this->showForm = true;
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(['editId', 'service_request_id', 'vehicle_id', 'service_type_id', 'workshop_id', 'service_date', 'odometer', 'description', 'invoice_number', 'next_service_date', 'next_service_odometer']);
        $this->cost = '0';
        $this->resetValidation();
    }

    public function render()
    {
        $records = ServiceRecord::query()
            ->with(['vehicle', 'serviceType', 'workshop', 'request'])
            ->when($this->search, function ($query) {
                $term = $this->search;
                $query->where(function ($q) use ($term) {
                    $q->where('description', 'like', "%{$term}%")
                        ->orWhere('invoice_number', 'like', "%{$term}%")
                        ->orWhereHas('vehicle', fn ($v) => $v->where('unit_code', 'like', "%{$term}%")
                            ->orWhere('plate_number', 'like', "%{$term}%"));
                });
            })
            ->latest('service_date')
            ->latest('id')
            ->paginate(10);

        // Pengajuan disetujui yang belum dicatat sebagai servis
        $approvedRequests = ServiceRequest::query()
            ->with('vehicle')
            ->where('status', ServiceRequest::STATUS_DISETUJUI)
            ->latest('decided_at')
            ->get();

        return view('livewire.services.service-record-index', [
            'records' => $records,
            'approvedRequests' => $approvedRequests,
            'vehicles' => Vehicle::query()->orderBy('unit_code')->get(['id', 'unit_code', 'plate_number']),
            'serviceTypes' => ServiceType::query()->active()->orderBy('name')->get(),
            'workshops' => Workshop::query()->active()->orderBy('name')->get(),
        ])->title('Riwayat Servis');
    }
}
