@php
    use App\Support\FormatHelper;
@endphp

<div class="space-y-4">
    <div class="card p-3 sm:p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="search" class="field-label">Cari pengguna</label>
                <input id="search" type="search" wire:model.live.debounce.400ms="search" placeholder="Nama, username, email…" class="field-input">
            </div>
            <x-primary-button wire:click="create" class="w-full sm:w-auto"><span aria-hidden="true">＋</span> Tambah Pengguna</x-primary-button>
        </div>
    </div>

    @if ($showForm)
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">{{ $userId ? 'Ubah Pengguna' : 'Tambah Pengguna Baru' }}</h2>
                <button type="button" wire:click="cancelForm" class="text-sm text-slate-500 hover:text-slate-800">Tutup</button>
            </div>

            <form wire:submit="save" class="p-4 space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="name" class="field-label">Nama Lengkap <span class="text-rose-600">*</span></label>
                        <input id="name" wire:model="name" class="field-input">
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>
                    <div>
                        <label for="username" class="field-label">Username <span class="text-rose-600">*</span></label>
                        <input id="username" wire:model="username" class="field-input">
                        <x-input-error :messages="$errors->get('username')" class="mt-1" />
                    </div>
                    <div>
                        <label for="email" class="field-label">Email <span class="text-rose-600">*</span></label>
                        <input id="email" type="email" wire:model="email" class="field-input">
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>
                    <div>
                        <label for="phone" class="field-label">No. HP</label>
                        <input id="phone" type="tel" wire:model="phone" class="field-input">
                        <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                    </div>
                    <div>
                        <label for="role" class="field-label">Role <span class="text-rose-600">*</span></label>
                        <select id="role" wire:model.live="role" class="field-input">
                            @foreach ($roles as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('role')" class="mt-1" />
                    </div>
                    <div>
                        <label for="password" class="field-label">Password {{ $userId ? '' : '*' }}</label>
                        <input id="password" type="text" wire:model="password" class="field-input" placeholder="{{ $userId ? 'Kosongkan bila tidak diubah' : 'Minimal 8 karakter' }}">
                        <x-input-error :messages="$errors->get('password')" class="mt-1" />
                    </div>
                </div>

                @if ($role === \App\Models\User::ROLE_DRIVER)
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                        <p class="mb-2 text-sm font-semibold text-slate-700">Data Driver (SIM)</p>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label for="sim_number" class="field-label">Nomor SIM</label>
                                <input id="sim_number" wire:model="sim_number" class="field-input">
                                <x-input-error :messages="$errors->get('sim_number')" class="mt-1" />
                            </div>
                            <div>
                                <label for="sim_type" class="field-label">Jenis SIM</label>
                                <select id="sim_type" wire:model="sim_type" class="field-input">
                                    @foreach (['A', 'A Umum', 'B1', 'B1 Umum', 'B2', 'B2 Umum', 'C'] as $type)
                                        <option value="{{ $type }}">{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="sim_valid_until" class="field-label">Masa Berlaku SIM</label>
                                <input id="sim_valid_until" type="date" wire:model="sim_valid_until" class="field-input">
                                <x-input-error :messages="$errors->get('sim_valid_until')" class="mt-1" />
                            </div>
                        </div>
                    </div>
                @endif

                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span class="text-sm font-medium text-slate-700">Akun aktif</span>
                </label>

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
            <h2 class="card-title">Daftar Pengguna</h2>
            <span class="text-xs text-slate-500">{{ $users->total() }} pengguna</span>
        </div>

        @if ($users->isEmpty())
            <div class="p-4"><x-empty-state icon="👥" title="Belum ada pengguna" /></div>
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Login Terakhir</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($users as $user)
                            <tr wire:key="user-{{ $user->id }}">
                                <td class="font-semibold text-slate-900">{{ $user->name }}</td>
                                <td>{{ $user->username }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $roles[$user->getRoleNames()->first()] ?? '—' }}</td>
                                <td class="text-xs text-slate-500">{{ $user->last_login_at ? FormatHelper::dateTime($user->last_login_at) : 'Belum pernah' }}</td>
                                <td>
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $user->is_active ? 'border-emerald-200 bg-emerald-100 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="flex justify-end gap-1">
                                        <button wire:click="edit({{ $user->id }})" class="rounded-lg px-2 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Ubah</button>
                                        <button wire:click="resetPassword({{ $user->id }})" wire:confirm="Reset password pengguna ini menjadi 'Password123'?" class="rounded-lg px-2 py-1.5 text-xs font-semibold text-sky-700 hover:bg-sky-50">Reset</button>
                                        <button wire:click="toggleActive({{ $user->id }})" class="rounded-lg px-2 py-1.5 text-xs font-semibold text-amber-700 hover:bg-amber-50">{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        <button wire:click="confirmDelete({{ $user->id }})" class="rounded-lg px-2 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <ul class="divide-y divide-slate-100 md:hidden">
                @foreach ($users as $user)
                    <li wire:key="user-m-{{ $user->id }}" class="p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold text-slate-900">{{ $user->name }}</p>
                                <p class="text-sm text-slate-600">{{ $user->username }} · {{ $roles[$user->getRoleNames()->first()] ?? '—' }}</p>
                            </div>
                            <span class="shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $user->is_active ? 'border-emerald-200 bg-emerald-100 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <x-secondary-button wire:click="edit({{ $user->id }})">Ubah</x-secondary-button>
                            <x-secondary-button wire:click="toggleActive({{ $user->id }})">{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-secondary-button>
                            <x-secondary-button wire:click="resetPassword({{ $user->id }})" wire:confirm="Reset password pengguna ini?">Reset Password</x-secondary-button>
                            <x-danger-button wire:click="confirmDelete({{ $user->id }})" type="button">Hapus</x-danger-button>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="border-t border-slate-200 p-3">{{ $users->links() }}</div>
        @endif
    </div>

    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-sm rounded-xl bg-white p-5 shadow-xl">
                <h3 class="text-base font-semibold text-slate-900">Hapus pengguna?</h3>
                <p class="mt-1 text-sm text-slate-600">Pengguna akan dihapus (soft delete) dan tidak dapat login lagi.</p>
                <div class="mt-4 flex justify-end gap-2">
                    <x-secondary-button wire:click="$set('confirmingDeleteId', null)" type="button">Batal</x-secondary-button>
                    <x-danger-button wire:click="delete" type="button">Ya, hapus</x-danger-button>
                </div>
            </div>
        </div>
    @endif
</div>
