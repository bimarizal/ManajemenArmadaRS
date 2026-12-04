@php
    use App\Support\FormatHelper;
@endphp

<div class="space-y-4">
    <div class="card p-3 sm:p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="search" class="field-label">Cari driver</label>
                <input id="search" type="search" wire:model.live.debounce.400ms="search" placeholder="Nama, username, email, nomor SIM…" class="field-input">
            </div>
            @can('create', \App\Models\Driver::class)
                <x-primary-button wire:click="create" class="w-full sm:w-auto"><span aria-hidden="true">＋</span> Tambah Driver</x-primary-button>
            @endcan
        </div>
    </div>

    @if ($showForm)
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">{{ $driverId ? 'Ubah Data Driver' : 'Tambah Driver Baru' }}</h2>
                <button type="button" wire:click="cancelForm" class="text-sm text-slate-500 hover:text-slate-800">Tutup</button>
            </div>

            <form wire:submit="save" class="p-4 space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="name" class="field-label">Nama Lengkap <span class="text-rose-600">*</span></label>
                        <input id="name" wire:model="name" class="field-input" placeholder="Joko Susilo">
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>
                    <div>
                        <label for="username" class="field-label">Username <span class="text-rose-600">*</span></label>
                        <input id="username" wire:model="username" class="field-input" placeholder="joko">
                        <x-input-error :messages="$errors->get('username')" class="mt-1" />
                    </div>
                    <div>
                        <label for="email" class="field-label">Email <span class="text-rose-600">*</span></label>
                        <input id="email" type="email" wire:model="email" class="field-input" placeholder="joko@rs.test">
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>
                    <div>
                        <label for="password" class="field-label">Password {{ $driverId ? '' : '*' }}</label>
                        <input id="password" type="text" wire:model="password" class="field-input" placeholder="{{ $driverId ? 'Kosongkan bila tidak diubah' : 'Minimal 8 karakter' }}">
                        <x-input-error :messages="$errors->get('password')" class="mt-1" />
                    </div>
                    <div>
                        <label for="phone" class="field-label">No. HP <span class="text-rose-600">*</span></label>
                        <input id="phone" type="tel" inputmode="tel" wire:model="phone" class="field-input" placeholder="0812…">
                        <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                    </div>
                    <div>
                        <label for="sim_number" class="field-label">Nomor SIM <span class="text-rose-600">*</span></label>
                        <input id="sim_number" wire:model="sim_number" class="field-input">
                        <x-input-error :messages="$errors->get('sim_number')" class="mt-1" />
                    </div>
                    <div>
                        <label for="sim_type" class="field-label">Jenis SIM <span class="text-rose-600">*</span></label>
                        <select id="sim_type" wire:model="sim_type" class="field-input">
                            @foreach (['A', 'A Umum', 'B1', 'B1 Umum', 'B2', 'B2 Umum', 'C'] as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('sim_type')" class="mt-1" />
                    </div>
                    <div>
                        <label for="sim_valid_until" class="field-label">Masa Berlaku SIM <span class="text-rose-600">*</span></label>
                        <input id="sim_valid_until" type="date" wire:model="sim_valid_until" class="field-input">
                        <x-input-error :messages="$errors->get('sim_valid_until')" class="mt-1" />
                    </div>
                    <div>
                        <label for="default_vehicle_id" class="field-label">Unit Default</label>
                        <select id="default_vehicle_id" wire:model="default_vehicle_id" class="field-input">
                            <option value="">— Tidak ada —</option>
                            @foreach ($vehicles as $vehicle)
                                <option value="{{ $vehicle->id }}">{{ $vehicle->unit_code }} · {{ $vehicle->plate_number }}</option>
                            @endforeach
                        </select>
                        <p class="field-help">Otomatis mengisi kendaraan pada form BBM.</p>
                        <x-input-error :messages="$errors->get('default_vehicle_id')" class="mt-1" />
                    </div>
                </div>

                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span class="text-sm font-medium text-slate-700">Driver aktif (bisa login)</span>
                </label>

                <div>
                    <label for="notes" class="field-label">Catatan</label>
                    <textarea id="notes" wire:model="notes" rows="2" class="field-input"></textarea>
                </div>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-secondary-button wire:click="cancelForm" type="button">Batal</x-secondary-button>
                    <x-primary-button wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="save">Simpan</span>
                        <span wire:loading wire:target="save">Menyimpan…</span>
                    </x-primary-button>
                </div>
            </form>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Driver</h2>
            <span class="text-xs text-slate-500">{{ $drivers->total() }} driver</span>
        </div>

        @if ($drivers->isEmpty())
            <div class="p-4">
                <x-empty-state icon="🧑‍✈️" title="Belum ada driver" description="Tambahkan akun driver agar dapat mengisi laporan BBM." />
            </div>
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>SIM</th>
                            <th>Berlaku SIM</th>
                            <th>Unit Default</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($drivers as $driver)
                            @php
                                $simExpired = $driver->sim_valid_until && $driver->sim_valid_until->isPast();
                                $simSoon = $driver->sim_valid_until && ! $simExpired && $driver->sim_valid_until->diffInDays(now()) <= 60;
                            @endphp
                            <tr wire:key="driver-{{ $driver->id }}">
                                <td class="font-semibold text-slate-900">{{ $driver->user?->name }}</td>
                                <td>{{ $driver->user?->username }}</td>
                                <td>{{ $driver->sim_type }} · {{ $driver->sim_number }}</td>
                                <td>
                                    <span class="{{ $simExpired ? 'font-semibold text-rose-700' : ($simSoon ? 'font-semibold text-amber-700' : '') }}">
                                        {{ FormatHelper::date($driver->sim_valid_until) }}
                                    </span>
                                </td>
                                <td>{{ $driver->defaultVehicle?->unit_code ?? '—' }}</td>
                                <td>
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $driver->is_active ? 'border-emerald-200 bg-emerald-100 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                                        {{ $driver->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        @can('update', $driver)
                                            <button wire:click="edit({{ $driver->id }})" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Ubah</button>
                                        @endcan
                                        @can('delete', $driver)
                                            <button wire:click="confirmDelete({{ $driver->id }})" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <ul class="divide-y divide-slate-100 md:hidden">
                @foreach ($drivers as $driver)
                    <li wire:key="driver-m-{{ $driver->id }}" class="p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold text-slate-900">{{ $driver->user?->name }}</p>
                                <p class="text-sm text-slate-600">{{ $driver->user?->username }} · {{ $driver->phone }}</p>
                                <p class="text-xs text-slate-500">SIM {{ $driver->sim_type }} — berlaku {{ FormatHelper::date($driver->sim_valid_until) }}</p>
                                <p class="text-xs text-slate-500">Unit default: {{ $driver->defaultVehicle?->unit_code ?? '—' }}</p>
                            </div>
                            <span class="shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $driver->is_active ? 'border-emerald-200 bg-emerald-100 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                                {{ $driver->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <div class="mt-3 flex gap-2">
                            @can('update', $driver)
                                <x-secondary-button wire:click="edit({{ $driver->id }})" class="flex-1">Ubah</x-secondary-button>
                            @endcan
                            @can('delete', $driver)
                                <x-danger-button wire:click="confirmDelete({{ $driver->id }})" class="flex-1" type="button">Hapus</x-danger-button>
                            @endcan
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="border-t border-slate-200 p-3">{{ $drivers->links() }}</div>
        @endif
    </div>

    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-sm rounded-xl bg-white p-5 shadow-xl">
                <h3 class="text-base font-semibold text-slate-900">Hapus driver?</h3>
                <p class="mt-1 text-sm text-slate-600">Akun driver juga akan dinonaktifkan.</p>
                <div class="mt-4 flex justify-end gap-2">
                    <x-secondary-button wire:click="$set('confirmingDeleteId', null)" type="button">Batal</x-secondary-button>
                    <x-danger-button wire:click="delete" type="button">Ya, hapus</x-danger-button>
                </div>
            </div>
        </div>
    @endif
</div>
