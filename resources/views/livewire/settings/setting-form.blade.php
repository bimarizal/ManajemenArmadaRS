<div class="space-y-4">
    <form wire:submit="save" class="space-y-4">
        {{-- Identitas --}}
        <div class="card">
            <div class="card-header"><h2 class="card-title">Identitas Instansi</h2></div>
            <div class="p-4">
                <label for="hospital_name" class="field-label">Nama Rumah Sakit <span class="text-rose-600">*</span></label>
                <input id="hospital_name" wire:model="hospital_name" class="field-input">
                <p class="field-help">Dipakai pada kop laporan PDF.</p>
                <x-input-error :messages="$errors->get('hospital_name')" class="mt-1" />
            </div>
        </div>

        {{-- Pengingat --}}
        <div class="card">
            <div class="card-header"><h2 class="card-title">Pengingat</h2></div>
            <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-3">
                <div>
                    <label for="reminder_document_days" class="field-label">Titik Pengingat Dokumen (H-)</label>
                    <input id="reminder_document_days" wire:model="reminder_document_days" class="field-input" placeholder="60,30,14,7,0">
                    <p class="field-help">Daftar hari dipisah koma.</p>
                    <x-input-error :messages="$errors->get('reminder_document_days')" class="mt-1" />
                </div>
                <div>
                    <label for="reminder_service_days" class="field-label">Pengingat Servis (hari)</label>
                    <input id="reminder_service_days" type="number" inputmode="numeric" wire:model="reminder_service_days" class="field-input">
                    <x-input-error :messages="$errors->get('reminder_service_days')" class="mt-1" />
                </div>
                <div>
                    <label for="reminder_service_km" class="field-label">Pengingat Servis (km)</label>
                    <input id="reminder_service_km" type="number" inputmode="numeric" wire:model="reminder_service_km" class="field-input">
                    <x-input-error :messages="$errors->get('reminder_service_km')" class="mt-1" />
                </div>
            </div>
        </div>

        {{-- Ambang anomali BBM --}}
        <div class="card">
            <div class="card-header"><h2 class="card-title">Ambang Deteksi Anomali BBM</h2></div>
            <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2">
                <div>
                    <label for="anomaly_price_min" class="field-label">Harga Minimum Wajar (Rp/L)</label>
                    <input id="anomaly_price_min" type="number" inputmode="numeric" wire:model="anomaly_price_min" class="field-input">
                    <x-input-error :messages="$errors->get('anomaly_price_min')" class="mt-1" />
                </div>
                <div>
                    <label for="anomaly_price_max" class="field-label">Harga Maksimum Wajar (Rp/L)</label>
                    <input id="anomaly_price_max" type="number" inputmode="numeric" wire:model="anomaly_price_max" class="field-input">
                    <x-input-error :messages="$errors->get('anomaly_price_max')" class="mt-1" />
                </div>
                <div>
                    <label for="anomaly_consumption_tolerance" class="field-label">Toleransi Konsumsi (%)</label>
                    <input id="anomaly_consumption_tolerance" type="number" inputmode="numeric" wire:model="anomaly_consumption_tolerance" class="field-input">
                    <p class="field-help">Selisih km/L terhadap rata-rata terakhir yang dianggap tidak wajar.</p>
                    <x-input-error :messages="$errors->get('anomaly_consumption_tolerance')" class="mt-1" />
                </div>
                <div>
                    <label for="anomaly_duplicate_minutes" class="field-label">Jendela Input Ganda (menit)</label>
                    <input id="anomaly_duplicate_minutes" type="number" inputmode="numeric" wire:model="anomaly_duplicate_minutes" class="field-input">
                    <x-input-error :messages="$errors->get('anomaly_duplicate_minutes')" class="mt-1" />
                </div>
            </div>
        </div>

        {{-- Kebijakan --}}
        <div class="card">
            <div class="card-header"><h2 class="card-title">Kebijakan</h2></div>
            <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2">
                <div>
                    <label for="fuel_edit_window_hours" class="field-label">Batas Waktu Edit BBM (jam)</label>
                    <input id="fuel_edit_window_hours" type="number" inputmode="numeric" wire:model="fuel_edit_window_hours" class="field-input">
                    <p class="field-help">Driver hanya dapat mengubah laporan dalam rentang ini.</p>
                    <x-input-error :messages="$errors->get('fuel_edit_window_hours')" class="mt-1" />
                </div>
                <div>
                    <label for="auto_approve_threshold" class="field-label">Ambang Auto-Approve (Rp)</label>
                    <input id="auto_approve_threshold" type="number" inputmode="numeric" wire:model="auto_approve_threshold" class="field-input">
                    <p class="field-help">0 = tidak ada auto-approve; semua pengajuan servis perlu persetujuan.</p>
                    <x-input-error :messages="$errors->get('auto_approve_threshold')" class="mt-1" />
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">Simpan Pengaturan</span>
                <span wire:loading wire:target="save">Menyimpan…</span>
            </x-primary-button>
        </div>
    </form>
</div>
