@php
    use App\Support\FormatHelper;
@endphp

<div class="space-y-4">
    <a href="{{ route('driver.fuel.create') }}" wire:navigate
       class="flex min-h-[52px] w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 text-base font-semibold text-white shadow-sm hover:bg-emerald-700">
        <span aria-hidden="true">＋</span> Isi Laporan BBM
    </a>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Riwayat BBM Saya</h2>
            <span class="text-xs text-slate-500">{{ $logs->total() }} laporan</span>
        </div>

        @if ($logs->isEmpty())
            <div class="p-4">
                <x-empty-state icon="⛽" title="Belum ada laporan"
                    description="Laporan BBM yang Anda isi akan tampil di sini." />
            </div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($logs as $log)
                    <li wire:key="myfuel-{{ $log->id }}" class="p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900">{{ $log->vehicle?->unit_code }} · {{ $log->vehicle?->plate_number }}</p>
                                <p class="text-sm text-slate-600">{{ FormatHelper::date($log->filled_at) }} · {{ $log->fuelType?->name }}</p>
                                <p class="text-sm text-slate-700">{{ FormatHelper::number($log->liters, 2) }} L · {{ FormatHelper::rupiah($log->total_cost) }}</p>
                                <p class="text-xs text-slate-500">Odometer {{ FormatHelper::number($log->odometer) }} km</p>
                                @if ($log->hasAnomaly())
                                    <p class="mt-1 text-xs font-semibold text-rose-700">⚠️ {{ implode(', ', $log->anomalyLabels()) }}</p>
                                @endif
                                @if ($log->verification_note)
                                    <p class="mt-1 text-xs text-slate-500">Catatan PJ: {{ $log->verification_note }}</p>
                                @endif
                            </div>
                            <span class="shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $log->statusBadgeClass() }}">{{ $log->statusLabel() }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="border-t border-slate-200 p-3">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
