<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#047857">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="SIMARGA">

        <title>{{ $title ?? 'SIMARGA' }} — {{ \App\Models\Setting::hospitalName() }}</title>

        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <link rel="icon" href="{{ asset('icons/icon-192.png') }}" type="image/png">
        <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="font-sans antialiased bg-slate-100 text-slate-900" x-data="{ sidebarOpen: false }">
        <div class="min-h-screen lg:flex">
            <!-- Sidebar desktop -->
            <aside class="hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 bg-white border-r border-slate-200">
                <div class="flex h-16 items-center gap-2 px-4 border-b border-slate-200">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-600 text-white font-bold">S</span>
                    <div class="leading-tight">
                        <p class="font-bold text-slate-900">SIMARGA</p>
                        <p class="text-[11px] text-slate-500 truncate max-w-[10rem]">{{ \App\Models\Setting::hospitalName() }}</p>
                    </div>
                </div>

                <nav class="flex-1 overflow-y-auto p-3 space-y-1">
                    <x-navigation-menu />
                </nav>

                <div class="border-t border-slate-200 p-3">
                    <livewire:layout.user-menu />
                </div>
            </aside>

            <div class="flex-1 lg:pl-64 flex flex-col min-h-screen">
                <!-- Topbar mobile -->
                <header class="sticky top-0 z-30 flex h-14 items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 lg:hidden">
                    <button type="button" @click="sidebarOpen = true" class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Buka menu">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="flex-1 text-center leading-tight">
                        <p class="text-sm font-bold text-slate-900 truncate">{{ $title ?? 'SIMARGA' }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ \App\Models\Setting::hospitalName() }}</p>
                    </div>
                    <div class="flex items-center gap-1">
                        <livewire:layout.notification-bell />
                    </div>
                </header>

                <!-- Drawer mobile -->
                <div x-cloak x-show="sidebarOpen" class="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true">
                    <div x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/50" @click="sidebarOpen = false"></div>
                    <div x-show="sidebarOpen"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="-translate-x-full"
                         x-transition:enter-end="translate-x-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="translate-x-0"
                         x-transition:leave-end="-translate-x-full"
                         class="fixed inset-y-0 left-0 flex w-72 max-w-[85%] flex-col bg-white shadow-xl">
                        <div class="flex h-14 items-center justify-between border-b border-slate-200 px-4">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600 text-white font-bold text-sm">S</span>
                                <span class="font-bold">SIMARGA</span>
                            </div>
                            <button type="button" @click="sidebarOpen = false" class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Tutup menu">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <nav class="flex-1 overflow-y-auto p-3 space-y-1" @click="sidebarOpen = false">
                            <x-navigation-menu />
                        </nav>
                        <div class="border-t border-slate-200 p-3">
                            <livewire:layout.user-menu />
                        </div>
                    </div>
                </div>

                <!-- Topbar desktop -->
                <header class="hidden lg:flex h-16 items-center justify-between border-b border-slate-200 bg-white px-6">
                    <div>
                        <h1 class="text-lg font-bold text-slate-900">{{ $title ?? 'Dashboard' }}</h1>
                        @isset($subtitle)
                            <p class="text-sm text-slate-500">{{ $subtitle }}</p>
                        @endisset
                    </div>
                    <div class="flex items-center gap-3">
                        <livewire:layout.notification-bell />
                    </div>
                </header>

                <main class="flex-1 px-4 py-5 lg:px-6 lg:py-6 pb-24 lg:pb-8">
                    @if (session('success'))
                        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)"
                             class="mb-4 flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
                            <span class="text-lg leading-none">✅</span>
                            <p class="flex-1 font-medium">{{ session('success') }}</p>
                            <button type="button" @click="show = false" class="text-emerald-700" aria-label="Tutup">✕</button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div x-data="{ show: true }" x-show="show"
                             class="mb-4 flex items-start gap-3 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">
                            <span class="text-lg leading-none">⚠️</span>
                            <p class="flex-1 font-medium">{{ session('error') }}</p>
                            <button type="button" @click="show = false" class="text-rose-700" aria-label="Tutup">✕</button>
                        </div>
                    @endif

                    {{ $slot }}
                </main>

                <!-- Bottom nav mobile -->
                <x-bottom-nav />
            </div>
        </div>

        @livewireScripts
        <div wire:loading.flex class="fixed inset-x-0 top-0 z-50 h-0.5 bg-emerald-500 animate-pulse"></div>
    </body>
</html>
