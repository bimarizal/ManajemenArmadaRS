<?php

use App\Models\FuelLog;
use App\Models\ProblemReport;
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
        $driver = auth()->user()->driver;
        $driverId = $driver?->id ?? 0;

        $activeUsages = VehicleUsage::query()
            ->with('vehicle')
            ->where('driver_id', $driverId)
            ->active()
            ->get();

        $monthLogs = FuelLog::query()
            ->where('driver_id', $driverId)
            ->where('period', now()->format('Y-m'))
            ->get();

        return [
            'driver' => $driver,
            'defaultVehicle' => $driver?->defaultVehicle,
            'activeUsages' => $activeUsages,
            'monthLiters' => (float) $monthLogs->sum('liters'),
            'monthCost' => (int) $monthLogs->sum('total_cost'),
            'monthCount' => $monthLogs->count(),
            'pendingCount' => $monthLogs->where('verification_status', FuelLog::VERIFIKASI_PENDING)->count(),
            'openProblems' => ProblemReport::query()
                ->with('vehicle')
                ->where('driver_id', $driverId)
                ->open()
                ->latest()
                ->limit(3)
                ->get(),
            'recentLogs' => FuelLog::query()
                ->with('vehicle')
                ->where('driver_id', $driverId)
                ->latest('filled_at')
                ->limit(3)
                ->get(),
        ];
    }
}; ?>

<div class="space-y-4">
    {{-- Sapaan --}}
    <div class="rounded-xl bg-emerald-600 p-4 text-white shadow">
        <p class="text-sm text-emerald-100">Selamat datang,</p>
        <p class="text-xl font-bold">{{ auth()->user()->name }}</p>
        @if ($defaultVehicle)
            <p class="mt-1 text-sm text-emerald-100">Unit Anda: <span class="font-semibold">{{ $defaultVehicle->unit_code }}</span> · {{ $defaultVehicle->plate_number }}</p>
        @endif
    </div>

    {{-- Aksi cepat 44px --}}
    <div class="grid grid-cols-3 gap-2">
        <a href="{{ route('driver.fuel.create') }}" wire:navigate
           class="flex min-h-[88px] flex-col items-center justify-center gap-1 rounded-xl bg-white p-2 text-center shadow-sm border border-slate-200 hover:border-emerald-400">
            <span class="text-2xl" aria-hidden="true">⛽</span>
            <span class="text-xs font-semibold text-slate-700">Isi BBM</span>
        </a>
        <a href="{{ route('driver.usages.index') }}" wire:navigate
           class="flex min-h-[88px] flex-col items-center justify-center gap-1 rounded-xl bg-white p-2 text-center shadow-sm border border-slate-200 hover:border-emerald-400">
            <span class="text-2xl" aria-hidden="true">🔑</span>
            <span class="text-xs font-semibold text-slate-700">Pakai Unit</span>
        </a>
        <a href="{{ route('driver.problems.create') }}" wire:navigate
           class="flex min-h-[88px] flex-col items-center justify-center gap-1 rounded-xl bg-white p-2 text-center shadow-sm border border-slate-200 hover:border-rose-400">
            <span class="text-2xl" aria-hidden="true">🚨</span>
            <span class="text-xs font-semibold text-slate-700">Lapor Masalah</span>
        </a>
    </div>

    {{-- Unit sedang dipakai --}}
    @if ($activeUsages->isNotEmpty())
        <div class="rounded-xl border border-sky-200 bg-sky-50 p-4">
            <p class="text-sm font-semibold text-sky-900">Sedang dipakai</p>
            @foreach ($activeUsages as $usage)
                <div class="mt-1 flex items-center justify-between">
                    <span class="text-sm text-sky-800">{{ $usage->vehicle?->unit_code }} · {{ $usage->vehicle?->plate_number }}</span>
                    <a href="{{ route('driver.usages.index') }}" wire:navigate class="text-xs font-semibold text-sky-700 underline">Selesai</a>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Ringkasan bulan ini --}}
    <div class="grid grid-cols-3 gap-2">
        <div class="card p-3">
            <p class="text-[11px] text-slate-500">BBM bulan ini</p>
            <p class="text-lg font-bold text-slate-900">{{ \App\Support\FormatHelper::number($monthLiters, 1) }} L</p>
        </div>
        <div class="card p-3">
            <p class="text-[11px] text-slate-500">Biaya</p>
            <p class="text-sm font-bold text-slate-900">{{ \App\Support\FormatHelper::rupiah($monthCost) }}</p>
        </div>
        <div class="card p-3">
            <p class="text-[11px] text-slate-500">Menunggu verifikasi</p>
            <p class="text-lg font-bold text-amber-700">{{ $pendingCount }}</p>
        </div>
    </div>

    {{-- Masalah terbuka --}}
    @if ($openProblems->isNotEmpty())
        <div class="card">
            <div class="card-header"><h2 class="card-title">Masalah Belum Selesai</h2></div>
            <ul class="divide-y divide-slate-100">
                @foreach ($openProblems as $problem)
                    <li class="p-3 text-sm">
                        <p class="font-semibold text-slate-900">{{ $problem->title }}</p>
                        <p class="text-xs text-slate-500">{{ $problem->vehicle?->unit_code }} · {{ $problem->severityLabel() }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Riwayat BBM terakhir --}}
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Laporan BBM Terakhir</h2>
            <a href="{{ route('driver.fuel.index') }}" wire:navigate class="text-xs font-semibold text-emerald-700">Lihat semua</a>
        </div>
        @if ($recentLogs->isEmpty())
            <div class="p-4">
                <x-empty-state icon="⛽" title="Belum ada laporan BBM"
                    description="Ketuk Isi BBM untuk mencatat pengisian pertama." />
            </div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($recentLogs as $log)
                    <li class="flex items-center justify-between p-3 text-sm">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $log->vehicle?->unit_code }}</p>
                            <p class="text-xs text-slate-500">{{ \App\Support\FormatHelper::date($log->filled_at) }} · {{ \App\Support\FormatHelper::number($log->liters, 2) }} L</p>
                        </div>
                        <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $log->statusBadgeClass() }}">{{ $log->statusLabel() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
