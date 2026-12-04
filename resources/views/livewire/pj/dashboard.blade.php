<?php

use App\Enums\VehicleStatus;
use App\Models\FuelLog;
use App\Models\ProblemReport;
use App\Models\ServiceRequest;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Models\VehicleUsage;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public function mount(): void
    {
        Gate::authorize('dashboard.view');
    }

    public function with(): array
    {
        $vehicleCounts = Vehicle::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'vehicleCounts' => $vehicleCounts,
            'totalVehicles' => (int) $vehicleCounts->sum(),
            'activeUsages' => VehicleUsage::query()
                ->with(['vehicle', 'driver.user'])
                ->active()
                ->latest('started_at')
                ->limit(8)
                ->get(),
            'pendingFuel' => FuelLog::query()
                ->with(['vehicle', 'driver.user'])
                ->pending()
                ->latest('filled_at')
                ->limit(6)
                ->get(),
            'pendingFuelCount' => FuelLog::query()->pending()->count(),
            'openProblems' => ProblemReport::query()
                ->with(['vehicle', 'driver.user'])
                ->open()
                ->orderByRaw("FIELD(severity, 'berat', 'ringan')")
                ->latest('created_at')
                ->limit(6)
                ->get(),
            'groundedVehicles' => Vehicle::query()
                ->where('status', VehicleStatus::RUSAK->value)
                ->orderBy('unit_code')
                ->get(),
            'pendingServices' => ServiceRequest::query()
                ->with('vehicle')
                ->pending()
                ->latest('requested_date')
                ->limit(5)
                ->get(),
            'pendingServiceCount' => ServiceRequest::query()->pending()->count(),
            'approvedServices' => ServiceRequest::query()
                ->with('vehicle')
                ->where('status', ServiceRequest::STATUS_DISETUJUI)
                ->count(),
            'expiringDocs' => VehicleDocument::query()
                ->with('vehicle')
                ->where('is_active', true)
                ->whereDate('expired_date', '<=', now()->addDays(60))
                ->orderBy('expired_date')
                ->limit(5)
                ->get(),
            'expiringDocCount' => VehicleDocument::query()
                ->where('is_active', true)
                ->whereDate('expired_date', '<=', now()->addDays(60))
                ->count(),
        ];
    }
}; ?>

<div class="space-y-4">
    {{-- Ringkasan status armada --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @php
            $cards = [
                ['label' => 'Total Unit', 'value' => $totalVehicles, 'color' => 'text-slate-900'],
                ['label' => 'Tersedia', 'value' => (int) ($vehicleCounts[VehicleStatus::TERSEDIA->value] ?? 0), 'color' => 'text-emerald-700'],
                ['label' => 'Dipakai', 'value' => (int) ($vehicleCounts[VehicleStatus::SEDANG_DIPAKAI->value] ?? 0), 'color' => 'text-sky-700'],
                ['label' => 'Rusak / Servis', 'value' => (int) (($vehicleCounts[VehicleStatus::RUSAK->value] ?? 0) + ($vehicleCounts[VehicleStatus::DALAM_SERVIS->value] ?? 0)), 'color' => 'text-rose-700'],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="card p-3">
                <p class="text-[11px] text-slate-500">{{ $card['label'] }}</p>
                <p class="text-2xl font-bold {{ $card['color'] }}">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Aksi cepat --}}
    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
        <a href="{{ route('fuel.logs') }}" wire:navigate class="card flex min-h-[56px] items-center gap-2 p-3 hover:border-emerald-400">
            <span class="text-xl" aria-hidden="true">⛽</span>
            <span class="text-sm font-semibold text-slate-700">Verifikasi BBM
                @if ($pendingFuelCount > 0)<span class="ml-1 rounded-full bg-amber-500 px-1.5 text-[10px] text-white">{{ $pendingFuelCount }}</span>@endif
            </span>
        </a>
        <a href="{{ route('pj.problems') }}" wire:navigate class="card flex min-h-[56px] items-center gap-2 p-3 hover:border-emerald-400">
            <span class="text-xl" aria-hidden="true">🚨</span>
            <span class="text-sm font-semibold text-slate-700">Laporan Masalah</span>
        </a>
        <a href="{{ route('vehicles.index') }}" wire:navigate class="card flex min-h-[56px] items-center gap-2 p-3 hover:border-emerald-400">
            <span class="text-xl" aria-hidden="true">🚑</span>
            <span class="text-sm font-semibold text-slate-700">Data Unit</span>
        </a>
        <a href="{{ route('drivers.index') }}" wire:navigate class="card flex min-h-[56px] items-center gap-2 p-3 hover:border-emerald-400">
            <span class="text-xl" aria-hidden="true">🧑‍✈️</span>
            <span class="text-sm font-semibold text-slate-700">Data Driver</span>
        </a>
        <a href="{{ route('services.index') }}" wire:navigate class="card flex min-h-[56px] items-center gap-2 p-3 hover:border-emerald-400">
            <span class="text-xl" aria-hidden="true">🔧</span>
            <span class="text-sm font-semibold text-slate-700">Pengajuan Servis
                @if ($pendingServiceCount > 0)<span class="ml-1 rounded-full bg-amber-500 px-1.5 text-[10px] text-white">{{ $pendingServiceCount }}</span>@endif
            </span>
        </a>
        <a href="{{ route('services.records') }}" wire:navigate class="card flex min-h-[56px] items-center gap-2 p-3 hover:border-emerald-400">
            <span class="text-xl" aria-hidden="true">📋</span>
            <span class="text-sm font-semibold text-slate-700">Riwayat Servis
                @if ($approvedServices > 0)<span class="ml-1 rounded-full bg-emerald-600 px-1.5 text-[10px] text-white">{{ $approvedServices }}</span>@endif
            </span>
        </a>
        <a href="{{ route('documents.index') }}" wire:navigate class="card flex min-h-[56px] items-center gap-2 p-3 hover:border-emerald-400">
            <span class="text-xl" aria-hidden="true">📄</span>
            <span class="text-sm font-semibold text-slate-700">Dokumen
                @if ($expiringDocCount > 0)<span class="ml-1 rounded-full bg-rose-500 px-1.5 text-[10px] text-white">{{ $expiringDocCount }}</span>@endif
            </span>
        </a>
    </div>

    {{-- Unit rusak --}}
    @if ($groundedVehicles->isNotEmpty())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4">
            <p class="text-sm font-semibold text-rose-900">Unit ditandai rusak ({{ $groundedVehicles->count() }})</p>
            <p class="mt-1 text-sm text-rose-800">{{ $groundedVehicles->pluck('unit_code')->join(', ') }}</p>
        </div>
    @endif

    {{-- Sedang dipakai --}}
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Unit Sedang Dipakai</h2>
            <span class="text-xs text-slate-500">{{ $activeUsages->count() }} aktif</span>
        </div>
        @if ($activeUsages->isEmpty())
            <div class="p-4"><x-empty-state icon="🚑" title="Tidak ada unit dipakai" description="Semua unit sedang di garasi." /></div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($activeUsages as $usage)
                    <li class="flex items-center justify-between p-3 text-sm">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $usage->vehicle?->unit_code }} · {{ $usage->vehicle?->plate_number }}</p>
                            <p class="text-xs text-slate-500">{{ $usage->driver?->user?->name ?? '—' }} · mulai {{ $usage->started_at?->translatedFormat('d/m H:i') }}</p>
                        </div>
                        <span class="rounded-full border border-sky-200 bg-sky-100 px-2 py-0.5 text-[11px] font-semibold text-sky-800">{{ $usage->durationLabel() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Antrean verifikasi BBM --}}
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Antrean Verifikasi BBM</h2>
            <a href="{{ route('fuel.logs') }}" wire:navigate class="text-xs font-semibold text-emerald-700">Kelola</a>
        </div>
        @if ($pendingFuel->isEmpty())
            <div class="p-4"><x-empty-state icon="✅" title="Tidak ada antrean" description="Semua laporan BBM sudah diverifikasi." /></div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($pendingFuel as $log)
                    <li class="flex items-center justify-between p-3 text-sm">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $log->vehicle?->unit_code }}</p>
                            <p class="text-xs text-slate-500">{{ $log->driver?->user?->name }} · {{ \App\Support\FormatHelper::number($log->liters, 2) }} L</p>
                        </div>
                        @if ($log->hasAnomaly())
                            <span class="rounded-full border border-rose-200 bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700">⚠️ Anomali</span>
                        @else
                            <span class="rounded-full border border-amber-200 bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700">Menunggu</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Laporan masalah terbuka --}}
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Laporan Masalah Terbuka</h2>
            <a href="{{ route('pj.problems') }}" wire:navigate class="text-xs font-semibold text-emerald-700">Kelola</a>
        </div>
        @if ($openProblems->isEmpty())
            <div class="p-4"><x-empty-state icon="✅" title="Tidak ada masalah terbuka" description="Tidak ada laporan yang perlu ditangani." /></div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($openProblems as $problem)
                    <li class="flex items-center justify-between p-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-900 truncate">{{ $problem->title }}</p>
                            <p class="text-xs text-slate-500">{{ $problem->vehicle?->unit_code }} · {{ $problem->statusLabel() }}</p>
                        </div>
                        <span class="shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $problem->severityBadgeClass() }}">{{ $problem->severityLabel() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Pengajuan servis menunggu persetujuan --}}
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Pengajuan Servis Menunggu Persetujuan</h2>
            <a href="{{ route('services.index') }}" wire:navigate class="text-xs font-semibold text-emerald-700">Kelola</a>
        </div>
        @if ($pendingServices->isEmpty())
            <div class="p-4"><x-empty-state icon="🔧" title="Tidak ada pengajuan menunggu" description="Semua pengajuan servis sudah diputuskan." /></div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($pendingServices as $service)
                    <li class="flex items-center justify-between p-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-900 truncate">{{ $service->title }}</p>
                            <p class="text-xs text-slate-500">{{ $service->vehicle?->unit_code }} · Est. {{ \App\Support\FormatHelper::rupiah($service->estimated_cost) }}</p>
                        </div>
                        <span class="shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $service->priorityBadgeClass() }}">{{ $service->priorityLabel() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Dokumen segera habis --}}
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Dokumen Segera Habis / Lewat Tempo</h2>
            <a href="{{ route('documents.index') }}" wire:navigate class="text-xs font-semibold text-emerald-700">Kelola</a>
        </div>
        @if ($expiringDocs->isEmpty())
            <div class="p-4"><x-empty-state icon="📄" title="Semua dokumen aman" description="Tidak ada dokumen yang jatuh tempo dalam 60 hari." /></div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($expiringDocs as $document)
                    <li class="flex items-center justify-between p-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-900">{{ $document->typeLabel() }} · {{ $document->vehicle?->unit_code }}</p>
                            <p class="text-xs text-slate-500">Jatuh tempo {{ \App\Support\FormatHelper::date($document->expired_date) }}</p>
                        </div>
                        <span class="shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $document->expiryBadgeClass() }}">{{ $document->expiryLabel() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
