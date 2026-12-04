@props(['title' => null, 'description' => null, 'icon' => '📄'])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-dashed border-slate-300 bg-white/60 p-8 text-center']) }}>
    <div class="text-3xl mb-2">{{ $icon }}</div>
    <p class="font-semibold text-slate-700">{{ $title ?? 'Belum ada data' }}</p>
    @if ($description)
        <p class="mt-1 text-sm text-slate-500">{{ $description }}</p>
    @endif
    {{ $slot }}
</div>
