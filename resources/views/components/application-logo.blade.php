<div>
    @if (\App\Models\Setting::hospitalName())
        <p class="text-xs text-slate-500">{{ \App\Models\Setting::hospitalName() }}</p>
    @endif
</div>
