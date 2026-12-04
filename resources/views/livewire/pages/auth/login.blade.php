<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route(auth()->user()->dashboardRoute(), absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="text-center mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Masuk SIMARGA</h1>
        <p class="text-sm text-slate-500 mt-1">Sistem Manajemen Armada Garasi</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if ($form->errorMessage)
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm font-medium text-rose-800">
            {{ $form->errorMessage }}
        </div>
    @endif

    <form wire:submit="login" class="space-y-4">
        <div>
            <x-input-label for="username" value="Username atau Email" />
            <x-text-input wire:model="form.username" id="username" class="block mt-1 w-full text-base"
                          type="text" name="username" required autofocus autocomplete="username"
                          placeholder="contoh: driver" />
            <x-input-error :messages="$errors->get('form.username')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input wire:model="form.password" id="password" class="block mt-1 w-full text-base"
                          type="password" name="password" required autocomplete="current-password"
                          placeholder="••••••••" />
            <x-input-error :messages="$errors->get('form.password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between">
            <label for="remember" class="inline-flex items-center cursor-pointer">
                <input wire:model="form.remember" id="remember" type="checkbox"
                       class="rounded border-gray-300 text-emerald-600 shadow-sm focus:ring-emerald-500">
                <span class="ms-2 text-sm text-gray-600">Ingat saya</span>
            </label>

            @if (Route::has('password.request'))
                <a class="underline text-sm text-slate-600 hover:text-slate-900" href="{{ route('password.request') }}" wire:navigate>
                    Lupa password?
                </a>
            @endif
        </div>

        <x-primary-button class="w-full justify-center py-3 text-base" wire:loading.attr="disabled">
            <span wire:loading.remove>Masuk</span>
            <span wire:loading>Memproses…</span>
        </x-primary-button>
    </form>
</div>
