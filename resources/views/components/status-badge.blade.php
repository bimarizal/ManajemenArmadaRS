@props(['status' => null])

@php
$colors = [
    'tersedia' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
    'sedang_dipakai' => 'bg-sky-100 text-sky-800 border-sky-200',
    'dalam_servis' => 'bg-amber-100 text-amber-800 border-amber-200',
    'rusak' => 'bg-rose-100 text-rose-800 border-rose-200',
    'nonaktif' => 'bg-slate-100 text-slate-600 border-slate-200',
];
$labels = [
    'tersedia' => 'Tersedia',
    'sedang_dipakai' => 'Dipakai',
    'dalam_servis' => 'Servis',
    'rusak' => 'Rusak',
    'nonaktif' => 'Nonaktif',
];
$value = $status instanceof \App\Enums\VehicleStatus ? $status->value : (string) $status;
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold ' . ($colors[$value] ?? $colors['nonaktif'])]) }}>
    {{ $labels[$value] ?? $value }}
</span>
