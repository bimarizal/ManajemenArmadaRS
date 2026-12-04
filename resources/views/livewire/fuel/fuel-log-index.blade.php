@php
    use App\Support\FormatHelper;
@endphp

<div class="space-y-4">
    {{-- Ringkasan periode --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="card p-3">
            <p class="text-xs text-slate-500">Laporan</p>
            <p class="text-xl font-bold text-slate-900">{{ FormatHelper::number($summary->total ?? 0) }}</p>
        </div>
        <div class="card p-3">
            <p class="text-xs text-slate-500">Total Liter</p>
            <p class="text-xl font-bold text-slate-900">{{ FormatHelper::number($summary->liters ?? 0, 2) }} L</p>
        </div>
        <div class="card p-3">
            <p class="text-xs text-slate-500">Total Biaya</p>
            <p class="text-lg font-bold text-slate-900">{{ FormatHelper::rupiah($summary->cost ?? 0) }}</p>
        </div>
        <div class="card p-3">
            <p class="text-xs text-slate-500">Menunggu Verifikasi</p>
            <p class="text-xl font-bold text-amber-700">{{ FormatHelper::number($summary->pending ?? 0) }}</p>
        </div>
    </div>

    {{-- Status & aksi kunci periode --}}
    @if ($periodLocked)
        <div class="flex flex-col gap-2 rounded-xl border border-slate-300 bg-slate-100 p-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm font-semibold text-slate-800">🔒 Rekap periode {{ $periodFilter }} terkunci — verifikasi & koreksi dinonaktifkan.</p>
            @if ($canLock)
                <x-secondary-button wire:click="unlockPeriod" type="button" wire:confirm="Buka kunci rekap periode ini?" class="shrink-0">Buka Kunci</x-secondary-button>
            @endif
        </div>
    @elseif ($canLock)
        <div class="flex flex-col gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-emerald-900">Rekap periode <span class="font-semibold">{{ $periodFilter }}</span> masih terbuka.</p>
            <x-primary-button wire:click="lockPeriod" type="button" class="shrink-0" wire:confirm="Kunci rekap BBM periode ini? Verifikasi & koreksi tidak dapat dilakukan setelah dikunci.">🔒 Kunci Rekap</x-primary-button>
        </div>
    @endif
    @error('periodLock')
        <p class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm font-medium text-rose-800">{{ $message }}</p>
    @enderror

    {{-- Filter --}}
    <div class="card p-3 sm:p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="search" class="field-label">Cari</label>
                <input id="search" type="search" wire:model.live.debounce.400ms="search" placeholder="Unit / driver…" class="field-input">
            </div>
            <div>
                <label for="periodFilter" class="field-label">Periode</label>
                <input id="periodFilter" type="month" wire:model.live="periodFilter" class="field-input">
            </div>
            <div>
                <label for="vehicleFilter" class="field-label">Unit</label>
                <select id="vehicleFilter" wire:model.live="vehicleFilter" class="field-input">
                    <option value="">Semua unit</option>
                    @foreach ($vehicles as $vehicle)
                        <option value="{{ $vehicle->id }}">{{ $vehicle->unit_code }} · {{ $vehicle->plate_number }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="statusFilter" class="field-label">Status</label>
                <select id="statusFilter" wire:model.live="statusFilter" class="field-input">
                    <option value="">Semua status</option>
                    <option value="pending">Menunggu verifikasi</option>
                    <option value="disetujui">Disetujui</option>
                    <option value="ditolak">Ditolak</option>
                </select>
            </div>
        </div>
    </div>

    {{-- Daftar --}}
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Laporan BBM</h2>
            <span class="text-xs text-slate-500">{{ $logs->total() }} laporan</span>
        </div>

        @if ($logs->isEmpty())
            <div class="p-4">
                <x-empty-state icon="⛽" title="Belum ada laporan BBM"
                    description="Laporan BBM yang diisi driver akan muncul di sini untuk diverifikasi." />
            </div>
        @else
            {{-- Tabel desktop --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Unit</th>
                            <th>Driver</th>
                            <th class="text-right">Liter</th>
                            <th class="text-right">Harga/L</th>
                            <th class="text-right">Total</th>
                            <th class="text-right">Odometer</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($logs as $log)
                            <tr wire:key="fuel-{{ $log->id }}">
                                <td class="whitespace-nowrap">{{ FormatHelper::date($log->filled_at) }}</td>
                                <td class="font-semibold text-slate-900">{{ $log->vehicle?->unit_code }}</td>
                                <td>{{ $log->driver?->user?->name ?? '—' }}</td>
                                <td class="text-right tabular-nums">{{ FormatHelper::number($log->liters, 2) }}</td>
                                <td class="text-right tabular-nums">{{ FormatHelper::rupiah($log->price_per_liter) }}</td>
                                <td class="text-right tabular-nums font-semibold">{{ FormatHelper::rupiah($log->total_cost) }}</td>
                                <td class="text-right tabular-nums">{{ FormatHelper::number($log->odometer) }}</td>
                                <td>
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $log->statusBadgeClass() }}">
                                        {{ $log->statusLabel() }}
                                    </span>
                                    @if ($log->hasAnomaly())
                                        <span class="ml-1 inline-flex rounded-full border border-rose-200 bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700" title="{{ implode(', ', $log->anomalyLabels()) }}">⚠️</span>
                                    @endif
                                    @if ($log->corrected_at)
                                        <span class="ml-1 inline-flex rounded-full border border-amber-200 bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800" title="Dikoreksi: {{ $log->correction_reason }}">Dikoreksi</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex justify-end gap-1">
                                        @can('verify', $log)
                                            @if ($log->isPending())
                                                <button wire:click="openVerify({{ $log->id }}, 'disetujui')" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Verifikasi</button>
                                            @endif
                                        @endcan
                                        @can('correct', $log)
                                            <button wire:click="openCorrect({{ $log->id }})" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-amber-700 hover:bg-amber-50">Koreksi</button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Kartu mobile --}}
            <ul class="divide-y divide-slate-100 md:hidden">
                @foreach ($logs as $log)
                    <li wire:key="fuel-m-{{ $log->id }}" class="p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900">{{ $log->vehicle?->unit_code }} · {{ $log->vehicle?->plate_number }}</p>
                                <p class="text-sm text-slate-600">{{ $log->driver?->user?->name ?? '—' }} · {{ FormatHelper::date($log->filled_at) }}</p>
                                <p class="text-sm text-slate-700">{{ FormatHelper::number($log->liters, 2) }} L · {{ FormatHelper::rupiah($log->total_cost) }}</p>
                                @if ($log->hasAnomaly())
                                    <p class="mt-1 text-xs font-semibold text-rose-700">⚠️ {{ implode(', ', $log->anomalyLabels()) }}</p>
                                @endif
                            </div>
                            <span class="shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $log->statusBadgeClass() }}">{{ $log->statusLabel() }}</span>
                        </div>
                        @can('verify', $log)
                            @if ($log->isPending())
                                <div class="mt-3 flex gap-2">
                                    <x-secondary-button wire:click="openVerify({{ $log->id }}, 'ditolak')" class="flex-1">Tolak</x-secondary-button>
                                    <x-primary-button wire:click="openVerify({{ $log->id }}, 'disetujui')" class="flex-1" type="button">Setujui</x-primary-button>
                                </div>
                            @endif
                        @endcan
                        @can('correct', $log)
                            <div class="mt-2">
                                <button wire:click="openCorrect({{ $log->id }})" class="flex min-h-[44px] w-full items-center justify-center gap-1 rounded-lg border border-amber-300 text-sm font-semibold text-amber-700 hover:bg-amber-50">
                                    ✏️ Koreksi Data
                                </button>
                            </div>
                        @endcan
                    </li>
                @endforeach
            </ul>

            <div class="border-t border-slate-200 p-3">{{ $logs->links() }}</div>
        @endif
    </div>

    {{-- Modal verifikasi --}}
    @if ($verifyingId)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-4 sm:items-center">
            <div class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl">
                <h3 class="text-base font-semibold text-slate-900">
                    {{ $verificationAction === 'disetujui' ? 'Setujui laporan BBM' : 'Tolak laporan BBM' }}
                </h3>
                <div class="mt-3 space-y-3">
                    <div>
                        <label class="field-label">Keputusan</label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex min-h-[44px] cursor-pointer items-center justify-center gap-2 rounded-lg border p-2 text-sm font-medium {{ $verificationAction === 'disetujui' ? 'border-emerald-500 bg-emerald-50 text-emerald-800' : 'border-slate-300' }}">
                                <input type="radio" wire:model="verificationAction" value="disetujui" class="sr-only"> Setujui
                            </label>
                            <label class="flex min-h-[44px] cursor-pointer items-center justify-center gap-2 rounded-lg border p-2 text-sm font-medium {{ $verificationAction === 'ditolak' ? 'border-rose-500 bg-rose-50 text-rose-800' : 'border-slate-300' }}">
                                <input type="radio" wire:model="verificationAction" value="ditolak" class="sr-only"> Tolak
                            </label>
                        </div>
                    </div>
                    <div>
                        <label for="verificationNote" class="field-label">Catatan (opsional)</label>
                        <textarea id="verificationNote" wire:model="verificationNote" rows="2" class="field-input" placeholder="Alasan penolakan / catatan verifikasi"></textarea>
                        <x-input-error :messages="$errors->get('verificationNote')" class="mt-1" />
                    </div>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <x-secondary-button wire:click="closeVerify" type="button">Batal</x-secondary-button>
                    <x-primary-button wire:click="submitVerification" type="button" wire:loading.attr="disabled">Simpan</x-primary-button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal koreksi BBM (Kasubag) --}}
    @if ($correctingId)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-4 sm:items-center">
            <div class="w-full max-w-lg rounded-xl bg-white p-5 shadow-xl">
                <h3 class="text-base font-semibold text-slate-900">Koreksi Data BBM</h3>
                <p class="mt-1 text-xs text-slate-500">Perubahan akan dicatat di audit log beserta alasan koreksi.</p>
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label for="correctionLiters" class="field-label">Liter <span class="text-rose-600">*</span></label>
                        <input id="correctionLiters" type="number" step="0.01" inputmode="decimal" wire:model="correctionLiters" class="field-input">
                        <x-input-error :messages="$errors->get('correctionLiters')" class="mt-1" />
                    </div>
                    <div>
                        <label for="correctionPricePerLiter" class="field-label">Harga/Liter <span class="text-rose-600">*</span></label>
                        <input id="correctionPricePerLiter" type="number" inputmode="numeric" wire:model="correctionPricePerLiter" class="field-input">
                        <x-input-error :messages="$errors->get('correctionPricePerLiter')" class="mt-1" />
                    </div>
                    <div>
                        <label for="correctionOdometer" class="field-label">Odometer <span class="text-rose-600">*</span></label>
                        <input id="correctionOdometer" type="number" inputmode="numeric" wire:model="correctionOdometer" class="field-input">
                        <x-input-error :messages="$errors->get('correctionOdometer')" class="mt-1" />
                    </div>
                </div>
                <div class="mt-3">
                    <label for="correctionReason" class="field-label">Alasan Koreksi <span class="text-rose-600">*</span></label>
                    <textarea id="correctionReason" wire:model="correctionReason" rows="3" class="field-input"
                        placeholder="Contoh: salah input liter, seharusnya 25 L sesuai nota SPBU."></textarea>
                    <p class="field-help">Wajib diisi minimal 10 karakter.</p>
                    <x-input-error :messages="$errors->get('correctionReason')" class="mt-1" />
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <x-secondary-button wire:click="closeCorrect" type="button">Batal</x-secondary-button>
                    <x-primary-button wire:click="submitCorrection" type="button" wire:loading.attr="disabled">Simpan Koreksi</x-primary-button>
                </div>
            </div>
        </div>
    @endif
</div>
