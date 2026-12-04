<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#047857">

        <title>{{ $title ?? 'Masuk' }} — SIMARGA</title>

        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <link rel="icon" href="{{ asset('icons/icon-192.png') }}" type="image/png">
        <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-8 pb-10 bg-gradient-to-b from-emerald-700 via-emerald-800 to-slate-900 sm:pt-0 px-4">
            <div class="text-center mb-4 text-white">
                <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-white/15 text-2xl font-bold backdrop-blur">S</div>
                <p class="text-xl font-bold tracking-wide">SIMARGA</p>
                <p class="text-xs text-emerald-100">{{ \App\Models\Setting::hospitalName() }}</p>
            </div>

            <div class="w-full sm:max-w-md rounded-2xl bg-white px-5 py-6 shadow-xl">
                {{ $slot }}
            </div>

            <p class="mt-6 text-center text-xs text-emerald-100">Sistem Manajemen Armada Garasi · v1.0</p>
        </div>

        @livewireScripts
    </body>
</html>
