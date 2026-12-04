@php
    use App\Support\FormatHelper;
@endphp

<div class="space-y-4">
    {{-- Unit yang sedang dipakai --}}
    @if ($myActive->isNotEmpty())
        <div class="space-y-2">
            @foreach ($myActive as $usage)
                <div wire:key="active-{{ $usage->id }}" class="rounded-xl border border-sky-200 bg-sky-50 p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-white text-xl" aria-hidden="true">🚑</span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-slate-900">{{ $usage->vehicle?->unit_code }}</p>
                            <p class="text-sm text-slate-600">{{ $usage->vehicle?->plate_number }}</p>
                            <p class="text-xs text-slate-500">Mulai {{ $usage->started_at?->translatedFormat('d/m/Y H:i') }} · {{ $usage->durationLabel() }}</p>
                        </div>
                        <span class="shrink-0 rounded-full border border-sky-300 bg-white px-2 py-0.5 text-[11px] font-semibold text-sky-700">Dipakai</span>
                    </div>
                    <x-primary-button wire:click="openEnd({{ $usage->id }})" class="mt-3 w-full justify-center" type="button">
                        Selesai Pakai
                    </x-primary-button>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Unit tersedia --}}
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Unit Tersedia</h2>
            <span class="text-xs text-slate-500">{{ $available->count() }} unit</span>
        </div>

        @if ($available->isEmpty())
            <div class="p-4">
                <x-empty-state icon="🚑" title="Tidak ada unit tersedia"
                    description="Semua unit sedang dipakai, diservis, atau rusak." />
            </div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($available as $vehicle)
                    <li wire:key="avail-{{ $vehicle->id }}" class="flex items-center gap-3 p-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-lg" aria-hidden="true">🚑</span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-slate-900">{{ $vehicle->unit_code }}</p>
                            <p class="text-xs text-slate-500">{{ $vehicle->plate_number }} · {{ $vehicle->vehicleType?->name }}</p>
                        </div>
                        @if ($myActive->isEmpty())
                            @can('create', \App\Models\VehicleUsage::class)
                                <button wire:click="start({{ $vehicle->id }})" wire:confirm="Mulai pakai unit {{ $vehicle->unit_code }}?"
                                        class="min-h-[44px] rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white hover:bg-emerald-700">
                                    Pakai
                                </button>
                            @endcan
                        @else
                            <span class="text-xs text-slate-400">Selesaikan unit aktif dulu</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
        <x-input-error :messages="$errors->get('start')" class="px-4 pb-3" />
    </div>

    {{-- Riwayat --}}
    @if ($history->isNotEmpty())
        <div class="card">
            <div class="card-header"><h2 class="card-title">Riwayat Pemakaian</h2></div>
            <ul class="divide-y divide-slate-100">
                @foreach ($history as $usage)
                    <li wire:key="hist-{{ $usage->id }}" class="p-4 text-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold text-slate-900">{{ $usage->vehicle?->unit_code }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ $usage->started_at?->translatedFormat('d/m/Y H:i') }}
                                    @if ($usage->ended_at) — {{ $usage->ended_at->translatedFormat('d/m/Y H:i') }} @endif
                                </p>
                                @if ($usage->distance)
                                    <p class="text-xs text-slate-600">{{ FormatHelper::number($usage->distance, 2) }} km</p>
                                @endif
                            </div>
                            <span class="shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $usage->isActive() ? 'border-sky-200 bg-sky-100 text-sky-800' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                                {{ $usage->isActive() ? 'Aktif' : 'Selesai' }}
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Modal selesai pakai --}}
    @if ($endingId)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-4 sm:items-center">
            <div class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl">
                <h3 class="text-base font-semibold text-slate-900">Selesaikan Pemakaian</h3>
                <div class="mt-3 space-y-3">
                    <div>
                        <label for="end_odometer" class="field-label">Odometer Akhir (km) <span class="text-rose-600">*</span></label>
                        <input id="end_odometer" type="number" inputmode="numeric" wire:model="end_odometer" class="field-input text-lg font-semibold">
                        <x-input-error :messages="$errors->get('end_odometer')" class="mt-1" />
                    </div>
                    <div>
                        <label for="end_notes" class="field-label">Catatan</label>
                        <textarea id="end_notes" wire:model="end_notes" rows="2" class="field-input"></textarea>
                    </div>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <x-secondary-button wire:click="closeEnd" type="button">Batal</x-secondary-button>
                    <x-primary-button wire:click="end" type="button" wire:loading.attr="disabled">Selesai</x-primary-button>
                </div>
            </div>
        </div>
    @endif
</div>
