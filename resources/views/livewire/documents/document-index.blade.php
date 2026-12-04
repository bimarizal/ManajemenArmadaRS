@php
    use App\Support\FormatHelper;
@endphp

<div class="space-y-4">
    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 gap-3">
        <div class="card p-3">
            <p class="text-[11px] text-slate-500">Lewat jatuh tempo</p>
            <p class="text-2xl font-bold text-rose-700">{{ $summary['expired'] }}</p>
        </div>
        <div class="card p-3">
            <p class="text-[11px] text-slate-500">Segera habis (≤60 hari)</p>
            <p class="text-2xl font-bold text-amber-700">{{ $summary['expiring'] }}</p>
        </div>
    </div>

    {{-- Filter --}}
    <div class="card p-3 sm:p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div>
                <label for="search" class="field-label">Cari</label>
                <input id="search" type="search" wire:model.live.debounce.400ms="search" placeholder="Unit / no. dokumen…" class="field-input">
            </div>
            <div>
                <label for="typeFilter" class="field-label">Jenis</label>
                <select id="typeFilter" wire:model.live="typeFilter" class="field-input">
                    <option value="">Semua</option>
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="statusFilter" class="field-label">Status</label>
                <select id="statusFilter" wire:model.live="statusFilter" class="field-input">
                    <option value="">Semua</option>
                    <option value="active">Aktif</option>
                    <option value="expiring">Segera Habis (≤60 hari)</option>
                    <option value="expired">Lewat Jatuh Tempo</option>
                </select>
            </div>
        </div>
        @can('create', \App\Models\VehicleDocument::class)
            <div class="mt-3">
                <x-primary-button wire:click="create" class="w-full sm:w-auto"><span aria-hidden="true">＋</span> Tambah Dokumen</x-primary-button>
            </div>
        @endcan
    </div>

    @if ($showForm)
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">{{ $editId ? 'Ubah Dokumen' : 'Tambah Dokumen' }}</h2>
                <button type="button" wire:click="cancelForm" class="text-sm text-slate-500 hover:text-slate-800">Tutup</button>
            </div>
            <form wire:submit="save" class="p-4 space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="vehicle_id" class="field-label">Kendaraan <span class="text-rose-600">*</span></label>
                        <select id="vehicle_id" wire:model="vehicle_id" class="field-input">
                            <option value="">— Pilih —</option>
                            @foreach ($vehicles as $vehicle)
                                <option value="{{ $vehicle->id }}">{{ $vehicle->unit_code }} · {{ $vehicle->plate_number }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('vehicle_id')" class="mt-1" />
                    </div>
                    <div>
                        <label for="document_type" class="field-label">Jenis Dokumen <span class="text-rose-600">*</span></label>
                        <select id="document_type" wire:model="document_type" class="field-input">
                            @foreach ($types as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="document_number" class="field-label">Nomor Dokumen</label>
                        <input id="document_number" wire:model="document_number" class="field-input">
                    </div>
                    <div>
                        <label for="issuer" class="field-label">Penerbit</label>
                        <input id="issuer" wire:model="issuer" class="field-input" placeholder="Samsat / Jasa Raharja">
                    </div>
                    <div>
                        <label for="issued_date" class="field-label">Tanggal Terbit</label>
                        <input id="issued_date" type="date" wire:model="issued_date" class="field-input">
                    </div>
                    <div>
                        <label for="expired_date" class="field-label">Jatuh Tempo <span class="text-rose-600">*</span></label>
                        <input id="expired_date" type="date" wire:model="expired_date" class="field-input">
                        <x-input-error :messages="$errors->get('expired_date')" class="mt-1" />
                    </div>
                    <div>
                        <label for="cost" class="field-label">Biaya (Rp)</label>
                        <input id="cost" type="number" inputmode="numeric" wire:model="cost" class="field-input">
                    </div>
                    <div>
                        <label for="file" class="field-label">Berkas (PDF/Foto)</label>
                        <input id="file" type="file" wire:model="file" accept=".pdf,image/*" class="field-input py-2">
                        <p class="field-help">Maks 5 MB. Disimpan privat.</p>
                        <x-input-error :messages="$errors->get('file')" class="mt-1" />
                    </div>
                </div>
                <div>
                    <label for="notes" class="field-label">Catatan</label>
                    <textarea id="notes" wire:model="notes" rows="2" class="field-input"></textarea>
                </div>
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span class="text-sm font-medium text-slate-700">Dokumen aktif (ikut pengingat)</span>
                </label>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-secondary-button wire:click="cancelForm" type="button">Batal</x-secondary-button>
                    <x-primary-button wire:loading.attr="disabled" wire:target="save,file">Simpan</x-primary-button>
                </div>
            </form>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Dokumen Kendaraan</h2>
            <span class="text-xs text-slate-500">{{ $documents->total() }} dokumen</span>
        </div>
        @if ($documents->isEmpty())
            <div class="p-4"><x-empty-state icon="📄" title="Belum ada dokumen" description="Tambahkan STNK, pajak, dan KIR agar pengingat berjalan." /></div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($documents as $document)
                    <li wire:key="doc-{{ $document->id }}" class="p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900">{{ $document->typeLabel() }} · {{ $document->vehicle?->unit_code }}</p>
                                <p class="text-xs text-slate-500">{{ $document->vehicle?->plate_number }}{{ $document->document_number ? ' · '.$document->document_number : '' }}</p>
                                <p class="text-xs text-slate-600">Jatuh tempo {{ FormatHelper::date($document->expired_date) }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $document->expiryBadgeClass() }}">{{ $document->expiryLabel() }}</span>
                            </div>
                        </div>
                        <div class="mt-2 flex justify-end gap-2">
                            @if ($document->file_path)
                                <a href="{{ $document->fileUrl() }}" target="_blank" rel="noopener"
                                   class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">📎 Berkas</a>
                            @endif
                            @can('update', $document)
                                <button wire:click="edit({{ $document->id }})" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Ubah</button>
                            @endcan
                            @can('delete', $document)
                                <button wire:click="delete({{ $document->id }})" wire:confirm="Hapus dokumen ini?" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                            @endcan
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="border-t border-slate-200 p-3">{{ $documents->links() }}</div>
        @endif
    </div>
</div>
