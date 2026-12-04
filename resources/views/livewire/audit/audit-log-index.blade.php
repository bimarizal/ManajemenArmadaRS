@php
    use App\Support\FormatHelper;
@endphp

<div class="space-y-4">
    {{-- Filter --}}
    <div class="card p-3 sm:p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            <div>
                <label for="search" class="field-label">Cari</label>
                <input id="search" type="search" wire:model.live.debounce.400ms="search" placeholder="Aktivitas / nama pengguna…" class="field-input">
            </div>
            <div>
                <label for="logName" class="field-label">Modul</label>
                <select id="logName" wire:model.live="logName" class="field-input">
                    <option value="">Semua modul</option>
                    @foreach ($logNames as $name)
                        <option value="{{ $name }}">{{ ucfirst($name) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="start" class="field-label">Dari Tanggal</label>
                <input id="start" type="date" wire:model.live="start" class="field-input">
            </div>
            <div>
                <label for="end" class="field-label">Sampai Tanggal</label>
                <input id="end" type="date" wire:model.live="end" class="field-input">
            </div>
        </div>
        <div class="mt-3 flex justify-end">
            <x-secondary-button wire:click="resetFilters" type="button">Reset Filter</x-secondary-button>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Audit Log</h2>
            <span class="text-xs text-slate-500">{{ $activities->total() }} entri</span>
        </div>

        @if ($activities->isEmpty())
            <div class="p-4">
                <x-empty-state icon="📜" title="Belum ada aktivitas" description="Aktivitas pengguna akan tercatat otomatis di sini." />
            </div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($activities as $activity)
                    <li wire:key="act-{{ $activity->id }}" class="p-4">
                        <button type="button" wire:click="showDetail({{ $activity->id }})" class="w-full text-left">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-medium text-slate-900">{{ $activity->description }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ $activity->causer?->name ?? 'Sistem' }}
                                        @if ($activity->log_name) · <span class="font-semibold">{{ ucfirst($activity->log_name) }}</span> @endif
                                        · {{ FormatHelper::dateTime($activity->created_at) }}
                                    </p>
                                </div>
                                <span class="shrink-0 rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">
                                    {{ class_basename((string) $activity->subject_type) }}
                                </span>
                            </div>
                        </button>
                    </li>
                @endforeach
            </ul>
            <div class="border-t border-slate-200 p-3">{{ $activities->links() }}</div>
        @endif
    </div>

    {{-- Modal detail --}}
    @if ($detail)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-4 sm:items-center">
            <div class="max-h-[85vh] w-full max-w-lg overflow-y-auto rounded-xl bg-white p-5 shadow-xl">
                <h3 class="text-base font-semibold text-slate-900">Detail Aktivitas</h3>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Aktivitas</dt>
                        <dd class="text-right font-medium text-slate-900">{{ $detail->description }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Pengguna</dt>
                        <dd class="text-right text-slate-900">{{ $detail->causer?->name ?? 'Sistem' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Modul</dt>
                        <dd class="text-right text-slate-900">{{ ucfirst((string) $detail->log_name ?: '-') }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Waktu</dt>
                        <dd class="text-right text-slate-900">{{ FormatHelper::dateTime($detail->created_at) }}</dd>
                    </div>
                </dl>

                @if (! empty($detail->properties) && $detail->properties->isNotEmpty())
                    <div class="mt-3">
                        <p class="field-label">Properti</p>
                        <pre class="mt-1 max-h-64 overflow-auto rounded-lg bg-slate-900 p-3 text-xs text-emerald-200">{{ json_encode($detail->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                @endif

                <div class="mt-4 flex justify-end">
                    <x-secondary-button wire:click="closeDetail" type="button">Tutup</x-secondary-button>
                </div>
            </div>
        </div>
    @endif
</div>
