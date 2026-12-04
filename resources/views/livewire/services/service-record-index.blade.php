@php
    use App\Support\FormatHelper;
@endphp

<div class="space-y-4">
    {{-- Pengajuan disetujui menunggu pencatatan --}}
    @if ($approvedRequests->isNotEmpty())
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
            <p class="text-sm font-semibold text-emerald-900">Pengajuan disetujui — catat servisnya</p>
            <ul class="mt-2 space-y-2">
                @foreach ($approvedRequests as $request)
                    <li wire:key="approved-{{ $request->id }}" class="flex items-center justify-between gap-2 rounded-lg bg-white p-2">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $request->title }}</p>
                            <p class="text-xs text-slate-500">{{ $request->request_number }} · {{ $request->vehicle?->unit_code }}</p>
                        </div>
                        <x-primary-button wire:click="create({{ $request->id }})" class="shrink-0" type="button">Catat</x-primary-button>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card p-3 sm:p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="search" class="field-label">Cari riwayat servis</label>
                <input id="search" type="search" wire:model.live.debounce.400ms="search" placeholder="Unit / uraian / no. invoice…" class="field-input">
            </div>
            @can('create', \App\Models\ServiceRecord::class)
                <x-primary-button wire:click="create" class="w-full sm:w-auto"><span aria-hidden="true">＋</span> Catat Servis</x-primary-button>
            @endcan
        </div>
    </div>

    @if ($showForm)
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">{{ $editId ? 'Ubah Catatan Servis' : 'Catat Servis Baru' }}</h2>
                <button type="button" wire:click="cancelForm" class="text-sm text-slate-500 hover:text-slate-800">Tutup</button>
            </div>
            <form wire:submit="save" class="p-4 space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="vehicle_id" class="field-label">Unit <span class="text-rose-600">*</span></label>
                        <select id="vehicle_id" wire:model="vehicle_id" class="field-input">
                            <option value="">— Pilih unit —</option>
                            @foreach ($vehicles as $vehicle)
                                <option value="{{ $vehicle->id }}">{{ $vehicle->unit_code }} · {{ $vehicle->plate_number }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('vehicle_id')" class="mt-1" />
                    </div>
                    <div>
                        <label for="service_date" class="field-label">Tanggal Servis <span class="text-rose-600">*</span></label>
                        <input id="service_date" type="date" wire:model="service_date" class="field-input">
                        <x-input-error :messages="$errors->get('service_date')" class="mt-1" />
                    </div>
                    <div>
                        <label for="service_type_id" class="field-label">Jenis Servis</label>
                        <select id="service_type_id" wire:model="service_type_id" class="field-input">
                            <option value="">— Pilih —</option>
                            @foreach ($serviceTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="workshop_id" class="field-label">Bengkel</label>
                        <select id="workshop_id" wire:model="workshop_id" class="field-input">
                            <option value="">— Pilih —</option>
                            @foreach ($workshops as $workshop)
                                <option value="{{ $workshop->id }}">{{ $workshop->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="odometer" class="field-label">Odometer (km)</label>
                        <input id="odometer" type="number" inputmode="numeric" wire:model="odometer" class="field-input">
                    </div>
                    <div>
                        <label for="cost" class="field-label">Biaya (Rp) <span class="text-rose-600">*</span></label>
                        <input id="cost" type="number" inputmode="numeric" wire:model="cost" class="field-input">
                        <x-input-error :messages="$errors->get('cost')" class="mt-1" />
                    </div>
                    <div>
                        <label for="invoice_number" class="field-label">No. Invoice / Nota</label>
                        <input id="invoice_number" wire:model="invoice_number" class="field-input">
                    </div>
                    <div>
                        <label for="next_service_date" class="field-label">Jadwal Servis Berikutnya</label>
                        <input id="next_service_date" type="date" wire:model="next_service_date" class="field-input">
                        <x-input-error :messages="$errors->get('next_service_date')" class="mt-1" />
                    </div>
                    <div>
                        <label for="next_service_odometer" class="field-label">Odometer Servis Berikutnya (km)</label>
                        <input id="next_service_odometer" type="number" inputmode="numeric" wire:model="next_service_odometer" class="field-input">
                    </div>
                </div>
                <div>
                    <label for="description" class="field-label">Uraian Pekerjaan <span class="text-rose-600">*</span></label>
                    <textarea id="description" wire:model="description" rows="3" class="field-input"></textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-1" />
                </div>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-secondary-button wire:click="cancelForm" type="button">Batal</x-secondary-button>
                    <x-primary-button wire:loading.attr="disabled" wire:target="save">Simpan</x-primary-button>
                </div>
            </form>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Riwayat Servis</h2>
            <span class="text-xs text-slate-500">{{ $records->total() }} catatan</span>
        </div>
        @if ($records->isEmpty())
            <div class="p-4"><x-empty-state icon="🔧" title="Belum ada catatan servis" description="Catatan servis yang dilakukan akan tampil di sini." /></div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($records as $record)
                    <li wire:key="srec-{{ $record->id }}" class="p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900">{{ $record->vehicle?->unit_code }} · {{ $record->vehicle?->plate_number }}</p>
                                <p class="text-sm text-slate-700">{{ $record->description }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ FormatHelper::date($record->service_date) }}
                                    @if ($record->serviceType) · {{ $record->serviceType->name }} @endif
                                    @if ($record->workshop) · {{ $record->workshop->name }} @endif
                                </p>
                                @if ($record->next_service_date)
                                    <p class="text-xs text-slate-500">Servis berikutnya: {{ FormatHelper::date($record->next_service_date) }}</p>
                                @endif
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="font-semibold text-slate-900">{{ FormatHelper::rupiah($record->cost) }}</p>
                                @can('update', $record)
                                    <button wire:click="edit({{ $record->id }})" class="mt-1 text-xs font-semibold text-emerald-700 hover:underline">Ubah</button>
                                @endcan
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="border-t border-slate-200 p-3">{{ $records->links() }}</div>
        @endif
    </div>
</div>
