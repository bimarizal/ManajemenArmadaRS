<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component {
    public function render(): string
    {
        return <<<'HTML'
        <div class="text-center space-y-4">
            <h1 class="text-2xl font-bold text-slate-900">Selamat datang di SIMARGA</h1>
            <p class="text-sm text-slate-600">
                Sistem pencatatan BBM, pemakaian unit, servis, dan dokumen armada garasi rumah sakit.
            </p>
            <a href="{{ route('login') }}" wire:navigate
               class="inline-flex w-full items-center justify-center rounded-lg bg-emerald-600 px-4 py-3 text-base font-semibold text-white hover:bg-emerald-700">
                Masuk ke Aplikasi
            </a>
        </div>
        HTML;
    }
}; ?>
