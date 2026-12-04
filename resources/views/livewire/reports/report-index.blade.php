@php
    $exportParams = $this->exportParams();
    $query = http_build_query($exportParams);
    $excelUrl = route('reports.excel', ['type' => $reportType->value]).($query ? '?'.$query : '');
    $pdfUrl = route('reports.pdf', ['type' => $reportType->value]).($query ? '?'.$query : '');
    $canExport = auth()->user()->can('reports.export');
@endphp

<div class="space-y-4">
    {{-- Pilihan jenis laporan --}}
    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
        @foreach ($reportTypes as $option)
            <button type="button" wire:click="selectType('{{ $option->value }}')"
                class="flex min-h-[64px] flex-col items-start justify-center gap-0.5 rounded-xl border p-2.5 text-left transition
                    {{ $reportType === $option ? 'border-emerald-500 bg-emerald-50 ring-1 ring-emerald-400' : 'border-slate-200 bg-white hover:border-emerald-300' }}">
                <span class="text-lg" aria-hidden="true">{{ $option->icon() }}</span>
                <span class="text-[11px] font-semibold leading-tight {{ $reportType === $option ? 'text-emerald-800' : 'text-slate-700' }}">{{ $option->label() }}</span>
            </button>
        @endforeach
    </div>

    {{-- Filter --}}
    <div class="card p-3 sm:p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            @if ($reportType->usesDateRange())
                <div>
                    <label for="start" class="field-label">Dari Tanggal</label>
                    <input id="start" type="date" wire:model.live="start" class="field-input">
                </div>
                <div>
                    <label for="end" class="field-label">Sampai Tanggal</label>
                    <input id="end" type="date" wire:model.live="end" class="field-input">
                    @error('end') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            @endif
            <div class="{{ $reportType->usesDateRange() ? '' : 'sm:col-span-2' }}">
                <label for="vehicle_id" class="field-label">Unit</label>
                <select id="vehicle_id" wire:model.live="vehicle_id" class="field-input">
                    <option value="">Semua unit</option>
                    @foreach ($vehicles as $vehicle)
                        <option value="{{ $vehicle->id }}">{{ $vehicle->unit_code }} · {{ $vehicle->plate_number }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <x-secondary-button wire:click="resetFilters" class="w-full" type="button">Reset Filter</x-secondary-button>
            </div>
        </div>
    </div>

    {{-- Judul + export --}}
    <div class="card">
        <div class="card-header flex-col items-start gap-2 sm:flex-row sm:items-center">
            <div>
                <h2 class="card-title">{{ $reportType->label() }}</h2>
                <p class="text-xs text-slate-500">{{ $periodLabel }} · {{ $total }} baris</p>
            </div>
            @if ($canExport)
                <div class="flex w-full gap-2 sm:w-auto">
                    <a href="{{ $excelUrl }}" wire:loading.class="opacity-50 pointer-events-none"
                       class="inline-flex min-h-[44px] flex-1 items-center justify-center gap-1.5 rounded-lg border border-emerald-600 bg-white px-3 text-sm font-semibold text-emerald-700 hover:bg-emerald-50 sm:flex-none">
                        <span aria-hidden="true">📊</span> Excel
                    </a>
                    <a href="{{ $pdfUrl }}" wire:loading.class="opacity-50 pointer-events-none"
                       class="inline-flex min-h-[44px] flex-1 items-center justify-center gap-1.5 rounded-lg border border-rose-600 bg-white px-3 text-sm font-semibold text-rose-700 hover:bg-rose-50 sm:flex-none">
                        <span aria-hidden="true">📄</span> PDF
                    </a>
                </div>
            @endif
        </div>

        {{-- Ringkasan --}}
        @if (! empty($summary))
            <div class="grid grid-cols-2 gap-2 border-b border-slate-100 p-3 sm:grid-cols-4">
                @foreach ($summary as $label => $value)
                    <div class="rounded-lg bg-slate-50 p-2">
                        <p class="text-[11px] text-slate-500">{{ $label }}</p>
                        <p class="text-sm font-bold text-slate-900">{{ $value }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Tabel --}}
        @if ($rows->isEmpty())
            <div class="p-4">
                <x-empty-state icon="{{ $reportType->icon() }}" title="Belum ada data"
                    description="Tidak ada data pada periode/filter yang dipilih. Coba ubah rentang tanggal." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="whitespace-nowrap px-2 py-2 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-500">No</th>
                            @foreach ($headings as $heading)
                                <th class="whitespace-nowrap px-2 py-2 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($rows as $index => $row)
                            <tr wire:key="row-{{ $page ?? 1 }}-{{ $index }}" class="hover:bg-slate-50">
                                <td class="whitespace-nowrap px-2 py-2 text-slate-500">{{ ($this->getPage() - 1) * $perPage + $index + 1 }}</td>
                                @foreach ($row as $cell)
                                    <td class="px-2 py-2 text-slate-800">{{ $cell }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($total > $perPage)
                <div class="flex items-center justify-between border-t border-slate-200 p-3 text-sm">
                    <span class="text-xs text-slate-500">Halaman {{ $this->getPage() }} dari {{ (int) ceil($total / $perPage) }}</span>
                    <div class="flex gap-2">
                        <button type="button" wire:click="previousPage" @disabled($this->getPage() <= 1)
                            class="min-h-[40px] rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 disabled:opacity-40">Sebelumnya</button>
                        <button type="button" wire:click="nextPage" @disabled($this->getPage() >= (int) ceil($total / $perPage))
                            class="min-h-[40px] rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 disabled:opacity-40">Berikutnya</button>
                    </div>
                </div>
            @endif
        @endif
    </div>
</div>
