<?php

namespace App\Livewire\Documents;

use App\Models\Vehicle;
use App\Models\VehicleDocument;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class DocumentIndex extends Component
{
    use WithFileUploads, WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(as: 'status', history: true)]
    public string $statusFilter = '';

    #[Url(as: 'jenis', history: true)]
    public string $typeFilter = '';

    public bool $showForm = false;

    public ?int $editId = null;

    public string $vehicle_id = '';

    public string $document_type = VehicleDocument::TYPE_STNK;

    public string $document_number = '';

    public string $issuer = '';

    public string $issued_date = '';

    public string $expired_date = '';

    public string $cost = '';

    public string $notes = '';

    public bool $is_active = true;

    public $file = null;

    public ?string $existingFile = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', VehicleDocument::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        Gate::authorize('create', VehicleDocument::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $document = VehicleDocument::query()->findOrFail($id);
        Gate::authorize('update', $document);

        $this->editId = $document->id;
        $this->vehicle_id = (string) $document->vehicle_id;
        $this->document_type = $document->document_type;
        $this->document_number = (string) $document->document_number;
        $this->issuer = (string) $document->issuer;
        $this->issued_date = $document->issued_date?->format('Y-m-d') ?? '';
        $this->expired_date = $document->expired_date?->format('Y-m-d') ?? '';
        $this->cost = (string) ($document->cost ?? '');
        $this->notes = (string) $document->notes;
        $this->is_active = (bool) $document->is_active;
        $this->existingFile = $document->file_path;
        $this->file = null;
        $this->showForm = true;
    }

    public function save(): void
    {
        $document = $this->editId ? VehicleDocument::query()->findOrFail($this->editId) : new VehicleDocument;
        Gate::authorize($this->editId ? 'update' : 'create', $document);

        $validated = $this->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'document_type' => ['required', 'in:stnk,pajak,kir,asuransi,lainnya'],
            'document_number' => ['nullable', 'string', 'max:80'],
            'issuer' => ['nullable', 'string', 'max:150'],
            'issued_date' => ['nullable', 'date'],
            'expired_date' => ['required', 'date'],
            'cost' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'vehicle_id.required' => 'Pilih kendaraan.',
            'expired_date.required' => 'Tanggal jatuh tempo wajib diisi.',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
            'file.mimes' => 'Berkas harus PDF atau gambar.',
        ]);

        $payload = [
            'vehicle_id' => (int) $validated['vehicle_id'],
            'document_type' => $validated['document_type'],
            'document_number' => $validated['document_number'] ?: null,
            'issuer' => $validated['issuer'] ?: null,
            'issued_date' => $validated['issued_date'] ?: null,
            'expired_date' => $validated['expired_date'],
            'cost' => $validated['cost'] !== null && $validated['cost'] !== '' ? (int) $validated['cost'] : null,
            'notes' => $validated['notes'] ?: null,
            'is_active' => $this->is_active,
        ];

        if ($this->file) {
            // Simpan di disk privat (dokumen sensitif)
            $payload['file_path'] = $this->file->store('vehicle-documents', 'local');
            if ($this->existingFile) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($this->existingFile);
            }
        }

        if ($this->editId) {
            $document->update($payload);
            session()->flash('success', 'Dokumen kendaraan diperbarui.');
        } else {
            VehicleDocument::query()->create($payload);
            session()->flash('success', 'Dokumen kendaraan ditambahkan.');
        }

        $this->showForm = false;
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $document = VehicleDocument::query()->findOrFail($id);
        Gate::authorize('delete', $document);

        if ($document->file_path) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($document->file_path);
        }

        $document->delete();
        session()->flash('success', 'Dokumen dihapus.');
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(['editId', 'vehicle_id', 'document_number', 'issuer', 'issued_date', 'expired_date', 'cost', 'notes', 'file', 'existingFile']);
        $this->document_type = VehicleDocument::TYPE_STNK;
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        $documents = VehicleDocument::query()
            ->with('vehicle')
            ->when($this->search, function ($query) {
                $term = $this->search;
                $query->where(function ($q) use ($term) {
                    $q->where('document_number', 'like', "%{$term}%")
                        ->orWhereHas('vehicle', fn ($v) => $v->where('unit_code', 'like', "%{$term}%")
                            ->orWhere('plate_number', 'like', "%{$term}%"));
                });
            })
            ->when($this->typeFilter, fn ($q) => $q->where('document_type', $this->typeFilter))
            ->when($this->statusFilter === 'expired', fn ($q) => $q->expired())
            ->when($this->statusFilter === 'expiring', fn ($q) => $q->expiringWithin(60))
            ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true)->whereDate('expired_date', '>', now()->addDays(60)))
            ->orderBy('expired_date')
            ->paginate(15);

        $summary = [
            'expired' => VehicleDocument::query()->where('is_active', true)->whereDate('expired_date', '<', today())->count(),
            'expiring' => VehicleDocument::query()->where('is_active', true)->whereDate('expired_date', '>=', today())->whereDate('expired_date', '<=', today()->addDays(60))->count(),
        ];

        return view('livewire.documents.document-index', [
            'documents' => $documents,
            'vehicles' => Vehicle::query()->orderBy('unit_code')->get(['id', 'unit_code', 'plate_number']),
            'types' => VehicleDocument::typeOptions(),
            'summary' => $summary,
        ])->title('Dokumen Kendaraan');
    }
}
