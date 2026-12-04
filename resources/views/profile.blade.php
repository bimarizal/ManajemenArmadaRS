<x-app-layout title="Profil Saya">
    <div class="space-y-6">
        <div class="max-w-2xl">
            <div class="bg-white p-4 shadow sm:rounded-lg sm:p-6">
                <livewire:profile.update-profile-information-form />
            </div>
        </div>

        <div class="max-w-2xl">
            <div class="bg-white p-4 shadow sm:rounded-lg sm:p-6">
                <livewire:profile.update-password-form />
            </div>
        </div>
    </div>
</x-app-layout>
