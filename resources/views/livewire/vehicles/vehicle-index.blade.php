@php
    use Illuminate\Support\Facades\Storage;
@endphp

<div class="space-y-4">
    <!-- Filter & aksi -->
    <div class="card p-3 sm:p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="search" class="field-label">Cari kendaraan</label>
                <input id="search" type="search" wire:model.live.debounce.400ms="search" placeholder="Kode unit, nomor polisi, merek…"
                       class="field-input">
            </div>
            <div class="grid grid-cols-2 gap-2 sm:flex sm:items-end">
                <div>
                    <label for="statusFilter" class="field-label">Status</label>
                    <select id="statusFilter" wire:model.live="statusFilter" class="field-input">
                        <option value="">Semua</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="typeFilter" class="field-label">Jenis</label>
                    <select id="typeFilter" wire:model.live="typeFilter" class="field-input">
                        <option value="">Semua</option>
                        @foreach ($vehicleTypes as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @can('create', \App\Models\Vehicle::class)
                <x-primary-button wire:click="create" class="w-full sm:w-auto">
                    <span aria-hidden="true">＋</span> Tambah Kendaraan
                </x-primary-button>
            @endcan
        </div>
    </div>

    <!-- Form -->
    @if ($showForm)
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">{{ $vehicleId ? 'Ubah Data Kendaraan' : 'Tambah Kendaraan Baru' }}</h2>
                <button type="button" wire:click="cancelForm" class="text-sm text-slate-500 hover:text-slate-800">Tutup</button>
            </div>

            <form wire:submit="save" class="p-4 space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="unit_code" class="field-label">Kode Unit <span class="text-rose-600">*</span></label>
                        <input id="unit_code" wire:model="unit_code" class="field-input" placeholder="AMB-01">
                        <x-input-error :messages="$errors->get('unit_code')" class="mt-1" />
                    </div>
                    <div>
                        <label for="plate_number" class="field-label">Nomor Polisi <span class="text-rose-600">*</span></label>
                        <input id="plate_number" wire:model="plate_number" class="field-input uppercase" placeholder="B 9012 RS">
                        <x-input-error :messages="$errors->get('plate_number')" class="mt-1" />
                    </div>
                    <div>
                        <label for="vehicle_type_id" class="field-label">Jenis Kendaraan <span class="text-rose-600">*</span></label>
                        <select id="vehicle_type_id" wire:model="vehicle_type_id" class="field-input">
                            <option value="">— Pilih —</option>
                            @foreach ($vehicleTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('vehicle_type_id')" class="mt-1" />
                    </div>
                    <div>
                        <label for="brand" class="field-label">Merek <span class="text-rose-600">*</span></label>
                        <input id="brand" wire:model="brand" class="field-input" placeholder="Toyota">
                        <x-input-error :messages="$errors->get('brand')" class="mt-1" />
                    </div>
                    <div>
                        <label for="model" class="field-label">Model <span class="text-rose-600">*</span></label>
                        <input id="model" wire:model="model" class="field-input" placeholder="Hiace Ambulance">
                        <x-input-error :messages="$errors->get('model')" class="mt-1" />
                    </div>
                    <div>
                        <label for="year" class="field-label">Tahun <span class="text-rose-600">*</span></label>
                        <input id="year" type="number" inputmode="numeric" wire:model="year" class="field-input" placeholder="2022">
                        <x-input-error :messages="$errors->get('year')" class="mt-1" />
                    </div>
                    <div>
                        <label for="color" class="field-label">Warna</label>
                        <input id="color" wire:model="color" class="field-input" placeholder="Putih">
                        <x-input-error :messages="$errors->get('color')" class="mt-1" />
                    </div>
                    <div>
                        <label for="fuel_type_id" class="field-label">Jenis BBM <span class="text-rose-600">*</span></label>
                        <select id="fuel_type_id" wire:model="fuel_type_id" class="field-input">
                            <option value="">— Pilih —</option>
                            @foreach ($fuelTypes as $fuel)
                                <option value="{{ $fuel->id }}">{{ $fuel->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('fuel_type_id')" class="mt-1" />
                    </div>
                    <div>
                        <label for="tank_capacity" class="field-label">Kapasitas Tangki (liter)</label>
                        <input id="tank_capacity" type="number" step="0.1" inputmode="decimal" wire:model="tank_capacity" class="field-input" placeholder="65">
                        <x-input-error :messages="$errors->get('tank_capacity')" class="mt-1" />
                    </div>
                    <div>
                        <label for="chassis_number" class="field-label">No. Rangka</label>
                        <input id="chassis_number" wire:model="chassis_number" class="field-input">
                        <x-input-error :messages="$errors->get('chassis_number')" class="mt-1" />
                    </div>
                    <div>
                        <label for="engine_number" class="field-label">No. Mesin</label>
                        <input id="engine_number" wire:model="engine_number" class="field-input">
                        <x-input-error :messages="$errors->get('engine_number')" class="mt-1" />
                    </div>
                    <div>
                        <label for="initial_odometer" class="field-label">Odometer Awal (km) <span class="text-rose-600">*</span></label>
                        <input id="initial_odometer" type="number" inputmode="numeric" wire:model="initial_odometer" class="field-input">
                        <x-input-error :messages="$errors->get('initial_odometer')" class="mt-1" />
                    </div>
                    <div>
                        <label for="last_odometer" class="field-label">Odometer Terakhir (km) <span class="text-rose-600">*</span></label>
                        <input id="last_odometer" type="number" inputmode="numeric" wire:model="last_odometer" class="field-input">
                        <x-input-error :messages="$errors->get('last_odometer')" class="mt-1" />
                    </div>
                    <div>
                        <label for="status" class="field-label">Status <span class="text-rose-600">*</span></label>
                        <select id="status" wire:model="status" class="field-input">
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('status')" class="mt-1" />
                    </div>
                    <div class="sm:col-span-2 lg:col-span-1">
                        <label for="photo" class="field-label">Foto Kendaraan</label>
                        <input id="photo" type="file" wire:model="photo" accept="image/*" class="field-input py-2">
                        <p class="field-help">Maks 5 MB, otomatis dikompres.</p>
                        <x-input-error :messages="$errors->get('photo')" class="mt-1" />
                        <div wire:loading wire:target="photo" class="text-xs text-slate-500 mt-1">Mengunggah…</div>
                        @if ($photo)
                            <img src="{{ $photo->temporaryUrl() }}" class="mt-2 h-24 rounded-lg border object-cover" alt="Pratinjau foto">
                        @elseif ($existingPhoto)
                            <img src="{{ Storage::disk('public')->url($existingPhoto) }}" class="mt-2 h-24 rounded-lg border object-cover" alt="Foto kendaraan">
                        @endif
                    </div>
                </div>

                <div>
                    <label for="notes" class="field-label">Catatan</label>
                    <textarea id="notes" wire:model="notes" rows="2" class="field-input"></textarea>
                    <x-input-error :messages="$errors->get('notes')" class="mt-1" />
                </div>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-secondary-button wire:click="cancelForm" type="button">Batal</x-secondary-button>
                    <x-primary-button wire:loading.attr="disabled" wire:target="save,photo">
                        <span wire:loading.remove wire:target="save">Simpan</span>
                        <span wire:loading wire:target="save">Menyimpan…</span>
                    </x-primary-button>
                </div>
            </form>
        </div>
    @endif

    <!-- Daftar -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Kendaraan</h2>
            <span class="text-xs text-slate-500">{{ $vehicles->total() }} unit</span>
        </div>

        @if ($vehicles->isEmpty())
            <div class="p-4">
                <x-empty-state icon="🚑" title="Belum ada kendaraan"
                    description="Tambahkan kendaraan pertama untuk mulai mencatat BBM dan servis." />
            </div>
        @else
            <!-- Tabel desktop -->
            <div class="hidden overflow-x-auto md:block">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Kode Unit</th>
                            <th>Nomor Polisi</th>
                            <th>Jenis</th>
                            <th>Merek / Model</th>
                            <th class="text-right">Odometer</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($vehicles as $vehicle)
                            <tr wire:key="vehicle-{{ $vehicle->id }}">
                                <td>
                                    <a href="{{ route('vehicles.history', $vehicle) }}" wire:navigate
                                       class="font-semibold text-emerald-700 underline decoration-emerald-300 underline-offset-2 hover:text-emerald-900"
                                       title="Lihat riwayat lengkap unit">{{ $vehicle->unit_code }}</a>
                                </td>
                                <td>{{ $vehicle->plate_number }}</td>
                                <td>{{ $vehicle->vehicleType?->name }}</td>
                                <td>{{ $vehicle->brand }} {{ $vehicle->model }} ({{ $vehicle->year }})</td>
                                <td class="text-right tabular-nums">{{ \App\Support\FormatHelper::number($vehicle->last_odometer) }} km</td>
                                <td><x-status-badge :status="$vehicle->status" /></td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        @can('update', $vehicle)
                                            <button wire:click="edit({{ $vehicle->id }})" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Ubah</button>
                                        @endcan
                                        @can('delete', $vehicle)
                                            <button wire:click="confirmDelete({{ $vehicle->id }})" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Kartu mobile -->
            <ul class="divide-y divide-slate-100 md:hidden">
                @foreach ($vehicles as $vehicle)
                    <li wire:key="vehicle-m-{{ $vehicle->id }}" class="p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('vehicles.history', $vehicle) }}" wire:navigate
                                   class="font-semibold text-emerald-700 underline decoration-emerald-300 underline-offset-2">{{ $vehicle->unit_code }}</a>
                                <span class="font-semibold text-slate-900">· {{ $vehicle->plate_number }}</span>
                                <p class="text-sm text-slate-600">{{ $vehicle->vehicleType?->name }} — {{ $vehicle->brand }} {{ $vehicle->model }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">Odometer {{ \App\Support\FormatHelper::number($vehicle->last_odometer) }} km</p>
                            </div>
                            <x-status-badge :status="$vehicle->status" />
                        </div>
                        <div class="mt-3 flex gap-2">
                            <a href="{{ route('vehicles.history', $vehicle) }}" wire:navigate
                               class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-lg border border-emerald-300 bg-white px-3 text-sm font-semibold text-emerald-700 hover:bg-emerald-50">Riwayat</a>
                            @can('update', $vehicle)
                                <x-secondary-button wire:click="edit({{ $vehicle->id }})" class="flex-1">Ubah</x-secondary-button>
                            @endcan
                            @can('delete', $vehicle)
                                <x-danger-button wire:click="confirmDelete({{ $vehicle->id }})" class="flex-1" type="button">Hapus</x-danger-button>
                            @endcan
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="border-t border-slate-200 p-3">
                {{ $vehicles->links() }}
            </div>
        @endif
    </div>

    <!-- Konfirmasi hapus -->
    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-sm rounded-xl bg-white p-5 shadow-xl">
                <h3 class="text-base font-semibold text-slate-900">Hapus kendaraan?</h3>
                <p class="mt-1 text-sm text-slate-600">Data kendaraan tanpa riwayat transaksi akan dihapus (soft delete).</p>
                <div class="mt-4 flex justify-end gap-2">
                    <x-secondary-button wire:click="$set('confirmingDeleteId', null)" type="button">Batal</x-secondary-button>
                    <x-danger-button wire:click="delete" type="button">Ya, hapus</x-danger-button>
                </div>
            </div>
        </div>
    @endif
</div>
