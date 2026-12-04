@php
    use App\Support\FormatHelper;
    $tabs = [
        'ringkasan' => 'Ringkasan',
        'bbm' => 'BBM',
        'pemakaian' => 'Pemakaian',
        'masalah' => 'Masalah',
        'servis' => 'Servis',
        'dokumen' => 'Dokumen',
    ];
@endphp

<div class="space-y-4">
    {{-- Header unit --}}
    <div class="card overflow-hidden">
        <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h1 class="text-xl font-bold text-slate-900">{{ $vehicle->unit_code }}</h1>
                    <x-status-badge :status="$vehicle->status" />
                </div>
                <p class="text-sm text-slate-600">{{ $vehicle->plate_number }} · {{ $vehicle->brand }} {{ $vehicle->model }}</p>
                <p class="text-xs text-slate-500">{{ $vehicle->vehicleType?->name }} · {{ $vehicle->fuelType?->name }} · Odometer {{ FormatHelper::number($vehicle->last_odometer) }} km</p>
            </div>
            <div class="flex shrink-0 gap-2">
                <a href="{{ route('vehicles.index') }}" wire:navigate class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">← Kembali</a>
                @can('update', $vehicle)
                    <a href="{{ route('vehicles.index') }}" wire:navigate class="inline-flex min-h-[44px] items-center rounded-lg border border-emerald-300 px-3 text-sm font-semibold text-emerald-700 hover:bg-emerald-50">Ubah Unit</a>
                @endcan
            </div>
        </div>

        {{-- Statistik cepat --}}
        <div class="grid grid-cols-2 gap-px border-t border-slate-200 bg-slate-200 sm:grid-cols-4">
            <div class="bg-white p-3">
                <p class="text-[11px] text-slate-500">Pengisian BBM</p>
                <p class="text-lg font-bold text-slate-900">{{ $stats['total_fuel_count'] }}×</p>
                <p class="text-[11px] text-slate-500">{{ FormatHelper::number($stats['total_liters'], 1) }} L · {{ FormatHelper::rupiah($stats['total_fuel_cost']) }}</p>
            </div>
            <div class="bg-white p-3">
                <p class="text-[11px] text-slate-500">Servis</p>
                <p class="text-lg font-bold text-slate-900">{{ $stats['total_service_count'] }}×</p>
                <p class="text-[11px] text-slate-500">{{ FormatHelper::rupiah($stats['total_service_cost']) }}</p>
            </div>
            <div class="bg-white p-3">
                <p class="text-[11px] text-slate-500">Masalah Terbuka</p>
                <p class="text-lg font-bold {{ $stats['open_problems'] > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $stats['open_problems'] }}</p>
            </div>
            <div class="bg-white p-3">
                <p class="text-[11px] text-slate-500">Total Pemakaian</p>
                <p class="text-lg font-bold text-slate-900">{{ $stats['total_usage'] }}×</p>
                @if ($stats['active_usage'])
                    <p class="text-[11px] font-semibold text-sky-700">Sedang dipakai</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Tab --}}
    <div class="flex gap-1 overflow-x-auto pb-1">
        @foreach ($tabs as $key => $label)
            <button type="button" wire:click="selectTab('{{ $key }}')"
                class="min-h-[44px] shrink-0 rounded-lg px-3 text-sm font-semibold transition
                    {{ $tab === $key ? 'bg-emerald-600 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- Ringkasan: linimasa --}}
    @if ($tab === 'ringkasan')
        <div class="card">
            <div class="card-header"><h2 class="card-title">Linimasa Unit</h2></div>
            @if ($timeline->isEmpty())
                <div class="p-4"><x-empty-state icon="🚑" title="Belum ada riwayat" description="Aktivitas unit akan muncul di sini setelah ada pemakaian, BBM, atau servis." /></div>
            @else
                <ol class="relative space-y-0 p-4">
                    @foreach ($timeline as $event)
                        <li class="relative flex gap-3 pb-4 last:pb-0">
                            <div class="flex flex-col items-center">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-base" aria-hidden="true">{{ $event['icon'] }}</span>
                                @if (! $loop->last)
                                    <span class="mt-1 w-px flex-1 bg-slate-200"></span>
                                @endif
                            </div>
                            <div class="min-w-0 pt-1">
                                <p class="text-sm font-semibold text-slate-900">{{ $event['title'] }}</p>
                                <p class="text-xs text-slate-500">{{ FormatHelper::dateTime($event['at']) }}</p>
                                <p class="mt-0.5 text-xs text-slate-600">{{ $event['detail'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    @endif

    {{-- Tab BBM --}}
    @if ($tab === 'bbm')
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Riwayat BBM</h2>
                <span class="text-xs text-slate-500">{{ $fuelLogs->count() }} catatan</span>
            </div>
            @if ($fuelLogs->isEmpty())
                <div class="p-4"><x-empty-state icon="⛽" title="Belum ada BBM" description="Pengisian BBM unit ini akan tercatat di sini." /></div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-3 py-2 text-left text-[11px] font-semibold uppercase text-slate-500">Tanggal</th>
                                <th class="px-3 py-2 text-left text-[11px] font-semibold uppercase text-slate-500">Driver</th>
                                <th class="px-3 py-2 text-right text-[11px] font-semibold uppercase text-slate-500">Liter</th>
                                <th class="px-3 py-2 text-right text-[11px] font-semibold uppercase text-slate-500">Biaya</th>
                                <th class="px-3 py-2 text-right text-[11px] font-semibold uppercase text-slate-500">Odometer</th>
                                <th class="px-3 py-2 text-left text-[11px] font-semibold uppercase text-slate-500">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($fuelLogs as $log)
                                <tr wire:key="vh-fuel-{{ $log->id }}">
                                    <td class="whitespace-nowrap px-3 py-2">{{ FormatHelper::date($log->filled_at) }}</td>
                                    <td class="px-3 py-2">{{ $log->driver?->user?->name ?? '-' }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ FormatHelper::number($log->liters, 2) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ FormatHelper::rupiah($log->total_cost) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ FormatHelper::number($log->odometer) }}</td>
                                    <td class="px-3 py-2">
                                        <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $log->statusBadgeClass() }}">{{ $log->statusLabel() }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- Tab Pemakaian --}}
    @if ($tab === 'pemakaian')
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Riwayat Pemakaian</h2>
                <span class="text-xs text-slate-500">{{ $usages->count() }} catatan</span>
            </div>
            @if ($usages->isEmpty())
                <div class="p-4"><x-empty-state icon="🔑" title="Belum ada pemakaian" description="Pemakaian unit akan tercatat di sini." /></div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($usages as $usage)
                        <li wire:key="vh-usage-{{ $usage->id }}" class="p-3 text-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900">{{ $usage->driver?->user?->name ?? '-' }}</p>
                                    <p class="text-xs text-slate-500">{{ $usage->destination ?? '-' }} · {{ $usage->purpose ?? '-' }}</p>
                                    <p class="text-xs text-slate-500">Mulai {{ FormatHelper::dateTime($usage->started_at) }}@if ($usage->ended_at) · Selesai {{ FormatHelper::dateTime($usage->ended_at) }}@endif</p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $usage->status === \App\Models\VehicleUsage::STATUS_AKTIF ? 'border-sky-200 bg-sky-100 text-sky-800' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                                        {{ $usage->status === \App\Models\VehicleUsage::STATUS_AKTIF ? 'Aktif' : 'Selesai' }}
                                    </span>
                                    <p class="mt-1 text-xs text-slate-500">{{ FormatHelper::number($usage->distance, 1) }} km</p>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    {{-- Tab Masalah --}}
    @if ($tab === 'masalah')
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Riwayat Masalah</h2>
                <span class="text-xs text-slate-500">{{ $problems->count() }} laporan</span>
            </div>
            @if ($problems->isEmpty())
                <div class="p-4"><x-empty-state icon="✅" title="Tidak pernah ada masalah" description="Laporan kerusakan unit akan tercatat di sini." /></div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($problems as $problem)
                        <li wire:key="vh-prob-{{ $problem->id }}" class="p-3 text-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900">{{ $problem->title }}</p>
                                    <p class="text-xs text-slate-500">{{ $problem->reporter?->name ?? $problem->driver?->user?->name ?? '-' }} · {{ FormatHelper::dateTime($problem->created_at) }}</p>
                                    <p class="mt-1 text-xs text-slate-600">{{ $problem->description }}</p>
                                </div>
                                <div class="flex shrink-0 flex-col items-end gap-1">
                                    <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $problem->severityBadgeClass() }}">{{ $problem->severityLabel() }}</span>
                                    <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $problem->statusBadgeClass() }}">{{ $problem->statusLabel() }}</span>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    {{-- Tab Servis --}}
    @if ($tab === 'servis')
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Riwayat Servis</h2>
                <span class="text-xs text-slate-500">{{ $serviceRecords->count() }} catatan</span>
            </div>
            @if ($serviceRecords->isEmpty())
                <div class="p-4"><x-empty-state icon="🔧" title="Belum ada servis" description="Servis yang dilakukan akan tercatat di sini." /></div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($serviceRecords as $record)
                        <li wire:key="vh-svc-{{ $record->id }}" class="p-3 text-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900">{{ $record->serviceType?->name ?? 'Servis' }}</p>
                                    <p class="text-xs text-slate-500">{{ FormatHelper::date($record->service_date) }} · {{ $record->workshop?->name ?? '-' }}</p>
                                    <p class="mt-1 text-xs text-slate-600">{{ $record->description }}</p>
                                    @if ($record->next_service_date)
                                        <p class="mt-1 text-xs text-slate-500">Servis berikutnya: {{ FormatHelper::date($record->next_service_date) }}</p>
                                    @endif
                                </div>
                                <p class="shrink-0 font-semibold text-slate-900">{{ FormatHelper::rupiah($record->cost) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($serviceRequests->isNotEmpty())
                <div class="border-t border-slate-200 p-3">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Pengajuan Servis</p>
                    <ul class="space-y-2">
                        @foreach ($serviceRequests as $request)
                            <li wire:key="vh-sreq-{{ $request->id }}" class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 p-2 text-sm">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-slate-900">{{ $request->title }}</p>
                                    <p class="text-xs text-slate-500">{{ $request->request_number }} · {{ FormatHelper::rupiah($request->estimated_cost) }}</p>
                                </div>
                                <span class="shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $request->statusBadgeClass() }}">{{ $request->statusLabel() }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    {{-- Tab Dokumen --}}
    @if ($tab === 'dokumen')
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Dokumen Kendaraan</h2>
                <span class="text-xs text-slate-500">{{ $documents->count() }} dokumen</span>
            </div>
            @if ($documents->isEmpty())
                <div class="p-4"><x-empty-state icon="📄" title="Belum ada dokumen" description="STNK, pajak, dan KIR unit akan tampil di sini." /></div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($documents as $document)
                        <li wire:key="vh-doc-{{ $document->id }}" class="flex items-center justify-between gap-3 p-3 text-sm">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900">{{ $document->typeLabel() }}</p>
                                <p class="text-xs text-slate-500">{{ $document->document_number ?? '-' }} · jatuh tempo {{ FormatHelper::date($document->expired_date) }}</p>
                            </div>
                            <span class="shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $document->expiryBadgeClass() }}">{{ $document->expiryLabel() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
</div>
