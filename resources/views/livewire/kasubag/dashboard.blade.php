<?php

use App\Enums\VehicleStatus;
use App\Models\FuelLog;
use App\Models\ProblemReport;
use App\Models\ServiceRequest;
use App\Models\User;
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
        $period = now()->format('Y-m');

        $vehicleCounts = Vehicle::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $monthFuel = FuelLog::query()->inPeriod($period);

        return [
            'vehicleCounts' => $vehicleCounts,
            'totalVehicles' => (int) $vehicleCounts->sum(),
            'monthLiters' => (float) (clone $monthFuel)->sum('liters'),
            'monthCost' => (int) (clone $monthFuel)->sum('total_cost'),
            'pendingFuelCount' => FuelLog::query()->pending()->count(),
            'openProblems' => ProblemReport::query()->open()->count(),
            'heavyProblems' => ProblemReport::query()->open()->where('severity', ProblemReport::SEVERITY_BERAT)->count(),
            'activeUsages' => VehicleUsage::query()->active()->count(),
            'groundedVehicles' => Vehicle::query()->where('status', VehicleStatus::RUSAK->value)->count(),
            'userCount' => User::query()->count(),
            'recentProblems' => ProblemReport::query()
                ->with('vehicle')
                ->open()
                ->latest()
                ->limit(5)
                ->get(),
            'pendingServices' => ServiceRequest::query()
                ->with('vehicle')
                ->pending()
                ->latest('requested_date')
                ->limit(5)
                ->get(),
            'pendingServiceCount' => ServiceRequest::query()->pending()->count(),
            'expiringDocCount' => VehicleDocument::query()
                ->where('is_active', true)
                ->whereDate('expired_date', '<=', now()->addDays(60))
                ->count(),
            'expiredDocCount' => VehicleDocument::query()
                ->where('is_active', true)
                ->whereDate('expired_date', '<', today())
                ->count(),
        ];
    }
}; ?>

<div class="space-y-4">
    {{-- Ringkasan armada --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="card p-3">
            <p class="text-[11px] text-slate-500">Total Unit</p>
            <p class="text-2xl font-bold text-slate-900">{{ $totalVehicles }}</p>
        </div>
        <div class="card p-3">
            <p class="text-[11px] text-slate-500">Sedang Dipakai</p>
            <p class="text-2xl font-bold text-sky-700">{{ $activeUsages }}</p>
        </div>
        <div class="card p-3">
            <p class="text-[11px] text-slate-500">Unit Rusak</p>
            <p class="text-2xl font-bold text-rose-700">{{ $groundedVehicles }}</p>
        </div>
        <div class="card p-3">
            <p class="text-[11px] text-slate-500">Pengguna</p>
            <p class="text-2xl font-bold text-slate-900">{{ $userCount }}</p>
        </div>
    </div>

    {{-- Ringkasan biaya BBM bulan ini --}}
    <div class="card p-4">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs text-slate-500">Biaya BBM bulan ini ({{ now()->translatedFormat('F Y') }})</p>
                <p class="text-2xl font-bold text-slate-900">{{ \App\Support\FormatHelper::rupiah($monthCost) }}</p>
                <p class="text-xs text-slate-500">{{ \App\Support\FormatHelper::number($monthLiters, 1) }} liter</p>
            </div>
            <a href="{{ route('fuel.logs') }}" wire:navigate class="text-xs font-semibold text-emerald-700 underline">Detail</a>
        </div>
    </div>

    {{-- Antrean perhatian --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <a href="{{ route('fuel.logs') }}" wire:navigate class="card flex items-center justify-between p-4 hover:border-amber-400">
            <div>
                <p class="text-xs text-slate-500">BBM menunggu verifikasi</p>
                <p class="text-xl font-bold text-amber-700">{{ $pendingFuelCount }}</p>
            </div>
            <span class="text-xl" aria-hidden="true">⛽</span>
        </a>
        <a href="{{ route(auth()->user()->isKasubag() ? 'kasubag.problems' : 'pj.problems') }}" wire:navigate class="card flex items-center justify-between p-4 hover:border-rose-400">
            <div>
                <p class="text-xs text-slate-500">Masalah terbuka</p>
                <p class="text-xl font-bold text-rose-700">{{ $openProblems }}</p>
                <p class="text-[11px] text-slate-500">{{ $heavyProblems }} berat</p>
            </div>
            <span class="text-xl" aria-hidden="true">🚨</span>
        </a>
        <a href="{{ route('users.index') }}" wire:navigate class="card flex items-center justify-between p-4 hover:border-emerald-400">
            <div>
                <p class="text-xs text-slate-500">Kelola pengguna</p>
                <p class="text-xl font-bold text-slate-900">{{ $userCount }}</p>
            </div>
            <span class="text-xl" aria-hidden="true">👥</span>
        </a>
        <a href="{{ route('services.index') }}" wire:navigate class="card flex items-center justify-between p-4 hover:border-amber-400">
            <div>
                <p class="text-xs text-slate-500">Persetujuan servis</p>
                <p class="text-xl font-bold text-amber-700">{{ $pendingServiceCount }}</p>
            </div>
            <span class="text-xl" aria-hidden="true">🔧</span>
        </a>
        <a href="{{ route('documents.index') }}" wire:navigate class="card flex items-center justify-between p-4 hover:border-rose-400">
            <div>
                <p class="text-xs text-slate-500">Dokumen perlu perhatian</p>
                <p class="text-xl font-bold text-rose-700">{{ $expiringDocCount }}</p>
                <p class="text-[11px] text-slate-500">{{ $expiredDocCount }} sudah lewat tempo</p>
            </div>
            <span class="text-xl" aria-hidden="true">📄</span>
        </a>
    </div>

    {{-- Antrean persetujuan servis --}}
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Menunggu Persetujuan Servis</h2>
            <a href="{{ route('services.index') }}" wire:navigate class="text-xs font-semibold text-emerald-700">Proses</a>
        </div>
        @if ($pendingServices->isEmpty())
            <div class="p-4"><x-empty-state icon="🔧" title="Tidak ada pengajuan menunggu" description="Semua pengajuan servis sudah diputuskan." /></div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($pendingServices as $service)
                    <li class="flex items-center justify-between p-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-900 truncate">{{ $service->title }}</p>
                            <p class="text-xs text-slate-500">{{ $service->request_number }} · {{ $service->vehicle?->unit_code }} · Est. {{ \App\Support\FormatHelper::rupiah($service->estimated_cost) }}</p>
                        </div>
                        <span class="shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $service->priorityBadgeClass() }}">{{ $service->priorityLabel() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Masalah terbuka terbaru --}}
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Masalah Terbuka Terbaru</h2>
            <a href="{{ route(auth()->user()->isKasubag() ? 'kasubag.problems' : 'pj.problems') }}" wire:navigate class="text-xs font-semibold text-emerald-700">Lihat</a>
        </div>
        @if ($recentProblems->isEmpty())
            <div class="p-4"><x-empty-state icon="✅" title="Tidak ada masalah terbuka" /></div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($recentProblems as $problem)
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
</div>
