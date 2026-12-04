@php
    use App\Support\FormatHelper;
@endphp

<div class="space-y-4">
    @if ($isDriverView)
        <a href="{{ route('driver.problems.create') }}" wire:navigate
           class="flex min-h-[52px] w-full items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 text-base font-semibold text-white shadow-sm hover:bg-rose-700">
            <span aria-hidden="true">＋</span> Lapor Masalah Baru
        </a>
    @endif

    @unless ($isDriverView)
        <div class="card p-3 sm:p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div>
                    <label for="search" class="field-label">Cari</label>
                    <input id="search" type="search" wire:model.live.debounce.400ms="search" placeholder="Unit / judul…" class="field-input">
                </div>
                <div>
                    <label for="severityFilter" class="field-label">Tingkat</label>
                    <select id="severityFilter" wire:model.live="severityFilter" class="field-input">
                        <option value="">Semua</option>
                        <option value="ringan">Ringan</option>
                        <option value="berat">Berat</option>
                    </select>
                </div>
                <div>
                    <label for="statusFilter" class="field-label">Status</label>
                    <select id="statusFilter" wire:model.live="statusFilter" class="field-input">
                        <option value="">Semua</option>
                        <option value="baru">Baru</option>
                        <option value="diverifikasi">Diverifikasi</option>
                        <option value="selesai">Selesai</option>
                    </select>
                </div>
            </div>
        </div>
    @endunless

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Laporan Masalah</h2>
            <span class="text-xs text-slate-500">{{ $reports->total() }} laporan</span>
        </div>

        @if ($reports->isEmpty())
            <div class="p-4">
                <x-empty-state icon="🚨" title="Belum ada laporan masalah"
                    description="Laporan kerusakan dari driver akan tampil di sini." />
            </div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($reports as $report)
                    <li wire:key="prob-{{ $report->id }}" class="p-4">
                        <button wire:click="showDetail({{ $report->id }})" class="w-full text-left">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900">{{ $report->title }}</p>
                                    <p class="text-sm text-slate-600">{{ $report->vehicle?->unit_code }} · {{ $report->vehicle?->plate_number }}</p>
                                    <p class="text-xs text-slate-500">{{ $report->reporter?->name ?? $report->driver?->user?->name ?? '—' }} · {{ FormatHelper::dateTime($report->created_at) }}</p>
                                </div>
                                <div class="flex shrink-0 flex-col items-end gap-1">
                                    <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $report->severityBadgeClass() }}">{{ $report->severityLabel() }}</span>
                                    <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $report->statusBadgeClass() }}">{{ $report->statusLabel() }}</span>
                                </div>
                            </div>
                        </button>
                        @unless ($isDriverView)
                            <div class="mt-3 flex gap-2">
                                @can('verify', $report)
                                    @if ($report->status === \App\Models\ProblemReport::STATUS_BARU)
                                        <x-secondary-button wire:click="verify({{ $report->id }})" class="flex-1"
                                            wire:loading.attr="disabled" wire:target="verify">
                                            <span wire:loading.remove wire:target="verify">Verifikasi</span>
                                            <span wire:loading wire:target="verify">Memproses…</span>
                                        </x-secondary-button>
                                    @endif
                                @endcan
                                @can('resolve', $report)
                                    @if ($report->status !== \App\Models\ProblemReport::STATUS_SELESAI)
                                        <x-primary-button wire:click="resolve({{ $report->id }})" class="flex-1" type="button"
                                            wire:loading.attr="disabled" wire:target="resolve">
                                            <span wire:loading.remove wire:target="resolve">Selesaikan</span>
                                            <span wire:loading wire:target="resolve">Memproses…</span>
                                        </x-primary-button>
                                    @endif
                                @endcan
                            </div>
                        @endunless
                    </li>
                @endforeach
            </ul>
            <div class="border-t border-slate-200 p-3">{{ $reports->links() }}</div>
        @endif
    </div>

    {{-- Detail --}}
    @if ($detail)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-4 sm:items-center" wire:click.self="closeDetail">
            <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl bg-white p-5 shadow-xl">
                <div class="flex items-start justify-between gap-3">
                    <h3 class="text-base font-semibold text-slate-900">{{ $detail->title }}</h3>
                    <button wire:click="closeDetail" class="flex h-11 w-11 items-center justify-center rounded-lg text-xl text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup">&times;</button>
                </div>
                <div class="mt-2 flex flex-wrap gap-1">
                    <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $detail->severityBadgeClass() }}">{{ $detail->severityLabel() }}</span>
                    <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $detail->statusBadgeClass() }}">{{ $detail->statusLabel() }}</span>
                </div>
                <dl class="mt-3 space-y-2 text-sm">
                    <div><dt class="text-slate-500">Unit</dt><dd class="font-medium text-slate-900">{{ $detail->vehicle?->unit_code }} · {{ $detail->vehicle?->plate_number }}</dd></div>
                    <div><dt class="text-slate-500">Kategori</dt><dd class="font-medium text-slate-900">{{ $detail->category?->name ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Pelapor</dt><dd class="font-medium text-slate-900">{{ $detail->reporter?->name ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Waktu</dt><dd class="font-medium text-slate-900">{{ FormatHelper::dateTime($detail->created_at) }}</dd></div>
                    <div><dt class="text-slate-500">Deskripsi</dt><dd class="text-slate-800">{{ $detail->description }}</dd></div>
                    @if ($detail->photoUrl())
                        <div><dt class="text-slate-500">Foto</dt><dd><img src="{{ $detail->photoUrl() }}" class="mt-1 max-h-48 rounded-lg border object-cover" alt="Foto masalah"></dd></div>
                    @endif
                </dl>
                <div class="mt-4">
                    <x-secondary-button wire:click="closeDetail" class="w-full justify-center">Tutup</x-secondary-button>
                </div>
            </div>
        </div>
    @endif
</div>
