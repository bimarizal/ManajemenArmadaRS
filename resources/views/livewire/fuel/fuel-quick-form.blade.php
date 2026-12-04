<div class="space-y-4">
    {{-- Header ringkas --}}
    <div class="rounded-xl bg-emerald-600 p-4 text-white shadow">
        <p class="text-xs text-emerald-100">Laporan BBM cepat</p>
        <p class="text-lg font-bold">{{ $step === 1 ? 'Pilih Unit' : 'Isi Data BBM' }}</p>
        <p class="mt-0.5 text-xs text-emerald-100">
            {{ $step === 1 ? 'Ketuk unit yang Anda pakai' : 'Hanya 3 kolom wajib — sisanya otomatis' }}
        </p>
    </div>

    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    {{-- LANGKAH 1: Pilih unit --}}
    @if ($step === 1)
        @if ($vehicles->isEmpty())
            <x-empty-state icon="🚑" title="Belum ada unit untuk Anda"
                description="Hubungi PJ Garasi untuk menetapkan unit default atau memulai pemakaian unit." />
        @else
            <div class="space-y-2">
                @foreach ($vehicles as $vehicle)
                    <button type="button" wire:click="selectVehicle({{ $vehicle->id }})" wire:key="veh-{{ $vehicle->id }}"
                            class="flex w-full min-h-[64px] items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 text-left shadow-sm hover:border-emerald-400 hover:bg-emerald-50/50 active:bg-emerald-50">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-xl" aria-hidden="true">🚑</span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold text-slate-900">{{ $vehicle->unit_code }}</span>
                            <span class="block text-sm text-slate-600">{{ $vehicle->plate_number }} · {{ $vehicle->fuelType?->name }}</span>
                        </span>
                        <span class="text-slate-400" aria-hidden="true">›</span>
                    </button>
                @endforeach
            </div>
        @endif
        <x-input-error :messages="$errors->get('vehicle_id')" class="mt-2" />
    @endif

    {{-- LANGKAH 2: Isi BBM --}}
    @if ($step === 2 && $selected)
        <form wire:submit="save" class="space-y-4">
            {{-- Unit terpilih --}}
            <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-lg" aria-hidden="true">🚑</span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-slate-900">{{ $selected->unit_code }}</p>
                    <p class="text-xs text-slate-600">{{ $selected->plate_number }} · {{ $selected->fuelType?->name }}</p>
                </div>
                <button type="button" wire:click="back" class="min-h-[44px] rounded-lg px-3 text-xs font-semibold text-emerald-700 hover:bg-white">Ganti</button>
            </div>

            {{-- Input wajib 1: Jumlah liter --}}
            <div>
                <label for="liters" class="field-label">Jumlah Liter <span class="text-rose-600">*</span></label>
                <div class="relative">
                    <input id="liters" type="number" step="0.01" inputmode="decimal" wire:model="liters"
                           class="field-input pr-12 text-lg font-semibold" placeholder="0" autofocus autocomplete="off">
                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-slate-500">L</span>
                </div>
                <x-input-error :messages="$errors->get('liters')" class="mt-1" />
            </div>

            {{-- Input wajib 2: Odometer --}}
            <div>
                <label for="odometer" class="field-label">Odometer (km) <span class="text-rose-600">*</span></label>
                <input id="odometer" type="number" inputmode="numeric" wire:model="odometer"
                       class="field-input text-lg font-semibold" placeholder="0" autocomplete="off">
                <x-input-error :messages="$errors->get('odometer')" class="mt-1" />
            </div>

            {{-- Input wajib 3: Harga per liter (prefilled) --}}
            <div>
                <label for="price_per_liter" class="field-label">Harga / Liter <span class="text-rose-600">*</span></label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-500">Rp</span>
                    <input id="price_per_liter" type="number" inputmode="numeric" wire:model.live.debounce.400ms="price_per_liter"
                           class="field-input pl-10 text-lg font-semibold" placeholder="0" autocomplete="off">
                </div>
                <x-input-error :messages="$errors->get('price_per_liter')" class="mt-1" />
            </div>

            {{-- Total otomatis --}}
            @if ($liters && $price_per_liter)
                <div class="flex items-center justify-between rounded-lg bg-slate-100 px-4 py-3">
                    <span class="text-sm font-medium text-slate-600">Total</span>
                    <span class="text-lg font-bold text-slate-900">
                        {{ \App\Support\FormatHelper::rupiah((float) $liters * (int) $price_per_liter) }}
                    </span>
                </div>
            @endif

            {{-- Opsional (collapsible) --}}
            <div x-data="{ open: false }" class="rounded-lg border border-slate-200">
                <button type="button" @click="open = !open" class="flex min-h-[44px] w-full items-center justify-between px-4 text-sm font-medium text-slate-600">
                    <span>Detail tambahan (opsional)</span>
                    <span x-text="open ? '−' : '+'"></span>
                </button>
                <div x-show="open" x-cloak class="space-y-3 border-t border-slate-200 p-4">
                    <div>
                        <label for="gas_station_id" class="field-label">SPBU</label>
                        <select id="gas_station_id" wire:model="gas_station_id" class="field-input">
                            <option value="">— Pilih SPBU —</option>
                            @foreach ($gasStations as $station)
                                <option value="{{ $station->id }}">{{ $station->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="filled_at" class="field-label">Waktu Isi</label>
                        <input id="filled_at" type="datetime-local" wire:model="filled_at" class="field-input">
                        <x-input-error :messages="$errors->get('filled_at')" class="mt-1" />
                    </div>
                    <div>
                        <label for="photo" class="field-label">Foto Nota (opsional)</label>
                        <input id="photo" type="file" wire:model="photo" accept="image/*" capture="environment" class="field-input py-2">
                        <x-input-error :messages="$errors->get('photo')" class="mt-1" />
                        <div wire:loading wire:target="photo" class="text-xs text-slate-500">Mengunggah…</div>
                    </div>
                    <div>
                        <label for="notes" class="field-label">Catatan</label>
                        <textarea id="notes" wire:model="notes" rows="2" class="field-input"></textarea>
                    </div>
                </div>
            </div>

            <x-primary-button wire:loading.attr="disabled" wire:target="save,photo" class="w-full justify-center py-3 text-base">
                <span wire:loading.remove wire:target="save">Simpan Laporan</span>
                <span wire:loading wire:target="save">Menyimpan…</span>
            </x-primary-button>
        </form>
    @endif
</div>
