<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div x-data="{ open: false }" class="relative">
    <button type="button" @click="open = !open" class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-left hover:bg-slate-100">
        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-emerald-100 text-sm font-bold text-emerald-700">
            {{ mb_substr(auth()->user()->name, 0, 1) }}
        </span>
        <span class="min-w-0 flex-1 leading-tight">
            <span class="block truncate text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</span>
            <span class="block truncate text-[11px] text-slate-500">{{ auth()->user()->roleLabel() }}</span>
        </span>
        <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 9l6 6 6-6"/></svg>
    </button>

    <div x-show="open" x-cloak @click.outside="open = false" x-transition
         class="absolute bottom-full left-0 mb-1 w-full min-w-[12rem] rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
        <a href="{{ route('profile') }}" wire:navigate class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Profil Saya</a>
        <button type="button" wire:click="logout" class="block w-full px-4 py-2 text-left text-sm text-rose-700 hover:bg-rose-50">Keluar</button>
    </div>
</div>
