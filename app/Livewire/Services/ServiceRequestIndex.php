<?php

namespace App\Livewire\Services;

use App\Models\ServiceRequest;
use App\Models\ServiceType;
use App\Models\Vehicle;
use App\Models\Workshop;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ServiceRequestIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(as: 'status', history: true)]
    public string $statusFilter = '';

    public bool $showForm = false;

    public ?int $editId = null;

    public string $vehicle_id = '';

    public string $service_type_id = '';

    public string $workshop_id = '';

    public string $title = '';

    public string $description = '';

    public string $estimated_cost = '0';

    public string $requested_date = '';

    public string $priority = ServiceRequest::PRIORITY_NORMAL;

    // Modal keputusan Kasubag
    public ?int $decidingId = null;

    public string $decision = 'disetujui';

    public string $decisionNote = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', ServiceRequest::class);
        $this->requested_date = now()->format('Y-m-d');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        Gate::authorize('create', ServiceRequest::class);
        $this->resetForm();
        $this->requested_date = now()->format('Y-m-d');
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $request = ServiceRequest::query()->findOrFail($id);
        Gate::authorize('update', $request);

        $this->editId = $request->id;
        $this->vehicle_id = (string) $request->vehicle_id;
        $this->service_type_id = (string) ($request->service_type_id ?? '');
        $this->workshop_id = (string) ($request->workshop_id ?? '');
        $this->title = $request->title;
        $this->description = $request->description;
        $this->estimated_cost = (string) $request->estimated_cost;
        $this->requested_date = $request->requested_date?->format('Y-m-d') ?? now()->format('Y-m-d');
        $this->priority = $request->priority;
        $this->showForm = true;
    }

    public function save(): void
    {
        $request = $this->editId ? ServiceRequest::query()->findOrFail($this->editId) : new ServiceRequest;
        Gate::authorize($this->editId ? 'update' : 'create', $request);

        $validated = $this->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'service_type_id' => ['nullable', 'integer', 'exists:service_types,id'],
            'workshop_id' => ['nullable', 'integer', 'exists:workshops,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'estimated_cost' => ['required', 'integer', 'min:0', 'max:999999999'],
            'requested_date' => ['required', 'date'],
            'priority' => ['required', 'in:normal,mendesak'],
        ], [
            'vehicle_id.required' => 'Pilih unit yang akan diservis.',
            'title.required' => 'Judul pengajuan wajib diisi.',
            'description.required' => 'Deskripsi wajib diisi.',
            'description.min' => 'Deskripsi minimal 10 karakter.',
            'estimated_cost.required' => 'Estimasi biaya wajib diisi.',
        ]);

        $payload = [
            'vehicle_id' => (int) $validated['vehicle_id'],
            'service_type_id' => $validated['service_type_id'] ?: null,
            'workshop_id' => $validated['workshop_id'] ?: null,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'estimated_cost' => (int) $validated['estimated_cost'],
            'requested_date' => $validated['requested_date'],
            'priority' => $validated['priority'],
        ];

        if ($this->editId) {
            $request->update($payload + ['status' => ServiceRequest::STATUS_DIAJUKAN]);
            session()->flash('success', 'Pengajuan servis diperbarui dan dikirim ulang untuk persetujuan.');
        } else {
            ServiceRequest::query()->create($payload + [
                'requested_by' => auth()->id(),
                'status' => ServiceRequest::STATUS_DIAJUKAN,
            ]);
            session()->flash('success', 'Pengajuan servis terkirim. Menunggu persetujuan Kasubag.');
        }

        $this->showForm = false;
        $this->resetForm();
    }

    public function openDecision(int $id, string $decision = 'disetujui'): void
    {
        $request = ServiceRequest::query()->findOrFail($id);
        Gate::authorize('approve', $request);

        $this->decidingId = $request->id;
        $this->decision = $decision;
        $this->decisionNote = '';
    }

    public function closeDecision(): void
    {
        $this->decidingId = null;
        $this->decisionNote = '';
        $this->resetErrorBag();
    }

    public function submitDecision(): void
    {
        $request = ServiceRequest::query()->findOrFail($this->decidingId);
        Gate::authorize('approve', $request);

        $this->validate([
            'decision' => ['required', 'in:disetujui,ditolak,revisi'],
            'decisionNote' => ['nullable', 'string', 'max:500'],
        ]);

        $statusMap = [
            'disetujui' => ServiceRequest::STATUS_DISETUJUI,
            'ditolak' => ServiceRequest::STATUS_DITOLAK,
            'revisi' => ServiceRequest::STATUS_REVISI,
        ];

        $request->update([
            'status' => $statusMap[$this->decision],
            'decided_by' => auth()->id(),
            'decided_at' => now(),
            'decision_note' => $this->decisionNote ?: null,
        ]);

        activity('service')->causedBy(auth()->user())->performedOn($request)
            ->withProperties(['aksi' => 'keputusan', 'status' => $request->status])
            ->log('Keputusan pengajuan servis '.$request->request_number);

        $this->closeDecision();
        session()->flash('success', 'Keputusan pengajuan servis tersimpan.');
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(['editId', 'vehicle_id', 'service_type_id', 'workshop_id', 'title', 'description', 'requested_date']);
        $this->estimated_cost = '0';
        $this->priority = ServiceRequest::PRIORITY_NORMAL;
        $this->resetValidation();
    }

    public function render()
    {
        $requests = ServiceRequest::query()
            ->with(['vehicle', 'serviceType', 'workshop', 'requester', 'decider'])
            ->when($this->search, function ($query) {
                $term = $this->search;
                $query->where(function ($q) use ($term) {
                    $q->where('request_number', 'like', "%{$term}%")
                        ->orWhere('title', 'like', "%{$term}%")
                        ->orWhereHas('vehicle', fn ($v) => $v->where('unit_code', 'like', "%{$term}%")
                            ->orWhere('plate_number', 'like', "%{$term}%"));
                });
            })
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->latest('requested_date')
            ->latest('id')
            ->paginate(10);

        return view('livewire.services.service-request-index', [
            'requests' => $requests,
            'vehicles' => Vehicle::query()->operational()->orderBy('unit_code')->get(['id', 'unit_code', 'plate_number']),
            'serviceTypes' => ServiceType::query()->active()->orderBy('name')->get(),
            'workshops' => Workshop::query()->active()->orderBy('name')->get(),
        ])->title('Pengajuan Servis');
    }
}
