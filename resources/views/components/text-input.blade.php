@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-slate-300 bg-white text-slate-900 focus:border-emerald-500 focus:ring-emerald-500 rounded-lg shadow-sm min-h-[44px] placeholder:text-slate-400']) }}>
