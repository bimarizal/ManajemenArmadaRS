<div class="space-y-4">
    <form wire:submit="save" class="space-y-4">
        <div>
            <label for="vehicle_id" class="field-label">Unit <span class="text-rose-600">*</span></label>
            <select id="vehicle_id" wire:model="vehicle_id" class="field-input">
                <option value="">— Pilih unit —</option>
                @foreach ($vehicles as $vehicle)
                    <option value="{{ $vehicle->id }}">{{ $vehicle->unit_code }} · {{ $vehicle->plate_number }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('vehicle_id')" class="mt-1" />
        </div>

        <div>
            <label class="field-label">Tingkat Kerusakan <span class="text-rose-600">*</span></label>
            <div class="grid grid-cols-2 gap-2">
                <label class="flex min-h-[56px] cursor-pointer flex-col items-center justify-center gap-0.5 rounded-lg border p-2 text-sm font-semibold {{ $severity === 'ringan' ? 'border-amber-500 bg-amber-50 text-amber-800' : 'border-slate-300 text-slate-600' }}">
                    <input type="radio" wire:model.live="severity" value="ringan" class="sr-only">
                    <span aria-hidden="true">🔧</span> Ringan
                </label>
                <label class="flex min-h-[56px] cursor-pointer flex-col items-center justify-center gap-0.5 rounded-lg border p-2 text-sm font-semibold {{ $severity === 'berat' ? 'border-rose-500 bg-rose-50 text-rose-800' : 'border-slate-300 text-slate-600' }}">
                    <input type="radio" wire:model.live="severity" value="berat" class="sr-only">
                    <span aria-hidden="true">🚨</span> Berat
                </label>
            </div>
            @if ($severity === 'berat')
                <p class="mt-2 rounded-lg bg-rose-50 p-2 text-xs font-medium text-rose-700">
                    ⚠️ Unit akan otomatis ditandai RUSAK dan tidak bisa dipakai. PJ Garasi & Kasubag akan langsung diberi tahu.
                </p>
            @endif
        </div>

        <div>
            <label for="problem_category_id" class="field-label">Kategori</label>
            <select id="problem_category_id" wire:model="problem_category_id" class="field-input">
                <option value="">— Pilih kategori —</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="title" class="field-label">Judul Masalah <span class="text-rose-600">*</span></label>
            <input id="title" wire:model="title" class="field-input" placeholder="mis. Rem blong saat perjalanan">
            <x-input-error :messages="$errors->get('title')" class="mt-1" />
        </div>

        <div>
            <label for="description" class="field-label">Deskripsi <span class="text-rose-600">*</span></label>
            <textarea id="description" wire:model="description" rows="4" class="field-input" placeholder="Jelaskan gejala, kapan terjadi, dan kondisi terkini"></textarea>
            <x-input-error :messages="$errors->get('description')" class="mt-1" />
        </div>

        <div>
            <label for="photo" class="field-label">Foto (opsional)</label>
            <input id="photo" type="file" wire:model="photo" accept="image/*" capture="environment" class="field-input py-2">
            <x-input-error :messages="$errors->get('photo')" class="mt-1" />
            <div wire:loading wire:target="photo" class="text-xs text-slate-500">Mengunggah…</div>
        </div>

        <x-danger-button wire:loading.attr="disabled" wire:target="save,photo" class="w-full justify-center py-3 text-base">
            <span wire:loading.remove wire:target="save">Kirim Laporan</span>
            <span wire:loading wire:target="save">Mengirim…</span>
        </x-danger-button>
    </form>
</div>
