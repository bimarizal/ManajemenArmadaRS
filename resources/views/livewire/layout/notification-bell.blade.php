<?php

use Livewire\Volt\Component;

new class extends Component
{
    public int $count = 0;

    public function mount(): void
    {
        $this->count = auth()->user()?->unreadNotifications()->count() ?? 0;
    }
}; ?>

<a href="#" class="relative inline-flex h-11 w-11 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100"
   title="Notifikasi" aria-label="Notifikasi">
    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0"/>
    </svg>
    @if ($count > 0)
        <span class="absolute right-1 top-1 inline-flex min-w-[18px] items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">{{ $count > 99 ? '99+' : $count }}</span>
    @endif
</a>
