@php
    $user = auth()->user();
    $isKasubag = $user?->isKasubag();
    $isPj = $user?->isPjGarasi();
    $isDriver = $user?->isDriver();
    $problemsRoute = $isKasubag ? 'kasubag.problems' : 'pj.problems';
@endphp

@if ($isDriver)
    <x-sidebar-link :href="route('driver.dashboard')" :active="request()->routeIs('driver.dashboard')" wire:navigate>
        <span aria-hidden="true">🏠</span> Beranda
    </x-sidebar-link>
    <x-sidebar-link :href="route('driver.fuel.create')" :active="request()->routeIs('driver.fuel.create')" wire:navigate>
        <span aria-hidden="true">⛽</span> Isi BBM
    </x-sidebar-link>
    <x-sidebar-link :href="route('driver.fuel.index')" :active="request()->routeIs('driver.fuel.index')" wire:navigate>
        <span aria-hidden="true">📋</span> Riwayat BBM
    </x-sidebar-link>
    <x-sidebar-link :href="route('driver.usages.index')" :active="request()->routeIs('driver.usages.*')" wire:navigate>
        <span aria-hidden="true">🔑</span> Pakai Unit
    </x-sidebar-link>
    <x-sidebar-link :href="route('driver.problems.index')" :active="request()->routeIs('driver.problems.*')" wire:navigate>
        <span aria-hidden="true">🚨</span> Lapor Masalah
    </x-sidebar-link>
@endif

@if ($isPj || $isKasubag)
    <p class="px-3 pt-2 pb-1 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Operasional</p>
    <x-sidebar-link :href="route('fuel.logs')" :active="request()->routeIs('fuel.logs')" wire:navigate>
        <span aria-hidden="true">⛽</span> Laporan BBM
    </x-sidebar-link>
    <x-sidebar-link :href="route($problemsRoute)" :active="request()->routeIs('*.problems')" wire:navigate>
        <span aria-hidden="true">🚨</span> Laporan Masalah
    </x-sidebar-link>
    <x-sidebar-link :href="route('services.index')" :active="request()->routeIs('services.index')" wire:navigate>
        <span aria-hidden="true">🔧</span> Pengajuan Servis
    </x-sidebar-link>
    <x-sidebar-link :href="route('services.records')" :active="request()->routeIs('services.records')" wire:navigate>
        <span aria-hidden="true">📋</span> Riwayat Servis
    </x-sidebar-link>
    <x-sidebar-link :href="route('documents.index')" :active="request()->routeIs('documents.*')" wire:navigate>
        <span aria-hidden="true">📄</span> Dokumen
    </x-sidebar-link>
    <x-sidebar-link :href="route('reports.index')" :active="request()->routeIs('reports.*')" wire:navigate>
        <span aria-hidden="true">📊</span> Laporan
    </x-sidebar-link>

    <p class="px-3 pt-2 pb-1 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Master Data</p>
    <x-sidebar-link :href="route('vehicles.index')" :active="request()->routeIs('vehicles.*')" wire:navigate>
        <span aria-hidden="true">🚑</span> Kendaraan
    </x-sidebar-link>
    <x-sidebar-link :href="route('drivers.index')" :active="request()->routeIs('drivers.*')" wire:navigate>
        <span aria-hidden="true">🧑‍✈️</span> Driver
    </x-sidebar-link>
@endif

@if ($isKasubag)
    <p class="px-3 pt-2 pb-1 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Sistem</p>
    <x-sidebar-link :href="route('users.index')" :active="request()->routeIs('users.*')" wire:navigate>
        <span aria-hidden="true">👥</span> Pengguna
    </x-sidebar-link>
    <x-sidebar-link :href="route('settings.index')" :active="request()->routeIs('settings.*')" wire:navigate>
        <span aria-hidden="true">⚙️</span> Pengaturan
    </x-sidebar-link>
    <x-sidebar-link :href="route('audit.index')" :active="request()->routeIs('audit.*')" wire:navigate>
        <span aria-hidden="true">📜</span> Audit Log
    </x-sidebar-link>
@endif
