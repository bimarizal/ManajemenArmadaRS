@php
    $user = auth()->user();
    $isKasubag = $user?->isKasubag();
    $isPj = $user?->isPjGarasi();
    $isDriver = $user?->isDriver();
@endphp

<nav class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white lg:hidden" style="padding-bottom: env(safe-area-inset-bottom)">
    @if ($isDriver)
        <div class="grid grid-cols-5">
            <a href="{{ route('driver.dashboard') }}" wire:navigate
               class="flex min-h-[56px] flex-col items-center justify-center gap-0.5 text-[10px] font-medium {{ request()->routeIs('driver.dashboard') ? 'text-emerald-700' : 'text-slate-500' }}">
                <span class="text-xl" aria-hidden="true">🏠</span> Beranda
            </a>
            <a href="{{ route('driver.fuel.create') }}" wire:navigate
               class="flex min-h-[56px] flex-col items-center justify-center gap-0.5 text-[10px] font-medium {{ request()->routeIs('driver.fuel.create') ? 'text-emerald-700' : 'text-slate-500' }}">
                <span class="text-xl" aria-hidden="true">⛽</span> Isi BBM
            </a>
            <a href="{{ route('driver.usages.index') }}" wire:navigate
               class="flex min-h-[56px] flex-col items-center justify-center gap-0.5 text-[10px] font-medium {{ request()->routeIs('driver.usages.*') ? 'text-emerald-700' : 'text-slate-500' }}">
                <span class="text-xl" aria-hidden="true">🔑</span> Pakai
            </a>
            <a href="{{ route('driver.problems.create') }}" wire:navigate
               class="flex min-h-[56px] flex-col items-center justify-center gap-0.5 text-[10px] font-medium {{ request()->routeIs('driver.problems.*') ? 'text-emerald-700' : 'text-slate-500' }}">
                <span class="text-xl" aria-hidden="true">🚨</span> Lapor
            </a>
            <a href="{{ route('profile') }}" wire:navigate
               class="flex min-h-[56px] flex-col items-center justify-center gap-0.5 text-[10px] font-medium {{ request()->routeIs('profile') ? 'text-emerald-700' : 'text-slate-500' }}">
                <span class="text-xl" aria-hidden="true">👤</span> Profil
            </a>
        </div>
    @else
        <div class="grid grid-cols-5">
            <a href="{{ route($isKasubag ? 'kasubag.dashboard' : 'pj.dashboard') }}" wire:navigate
               class="flex min-h-[56px] flex-col items-center justify-center gap-0.5 text-[10px] font-medium {{ request()->routeIs('*.dashboard') ? 'text-emerald-700' : 'text-slate-500' }}">
                <span class="text-xl" aria-hidden="true">🏠</span> Beranda
            </a>
            <a href="{{ route('fuel.logs') }}" wire:navigate
               class="flex min-h-[56px] flex-col items-center justify-center gap-0.5 text-[10px] font-medium {{ request()->routeIs('fuel.logs') ? 'text-emerald-700' : 'text-slate-500' }}">
                <span class="text-xl" aria-hidden="true">⛽</span> BBM
            </a>
            <a href="{{ route('services.index') }}" wire:navigate
               class="flex min-h-[56px] flex-col items-center justify-center gap-0.5 text-[10px] font-medium {{ request()->routeIs('services.*') ? 'text-emerald-700' : 'text-slate-500' }}">
                <span class="text-xl" aria-hidden="true">🔧</span> Servis
            </a>
            <a href="{{ route($isKasubag ? 'kasubag.problems' : 'pj.problems') }}" wire:navigate
               class="flex min-h-[56px] flex-col items-center justify-center gap-0.5 text-[10px] font-medium {{ request()->routeIs('*.problems') ? 'text-emerald-700' : 'text-slate-500' }}">
                <span class="text-xl" aria-hidden="true">🚨</span> Masalah
            </a>
            <a href="{{ route('reports.index') }}" wire:navigate
               class="flex min-h-[56px] flex-col items-center justify-center gap-0.5 text-[10px] font-medium {{ request()->routeIs('reports.*') ? 'text-emerald-700' : 'text-slate-500' }}">
                <span class="text-xl" aria-hidden="true">📊</span> Laporan
            </a>
        </div>
    @endif
</nav>
