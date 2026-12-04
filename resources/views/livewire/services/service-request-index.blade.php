@php
    use App\Support\FormatHelper;
@endphp

<div class="space-y-4">
    <div class="card p-3 sm:p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="search" class="field-label">Cari pengajuan</label>
                <input id="search" type="search" wire:model.live.debounce.400ms="search" placeholder="No. pengajuan / unit / judul…" class="field-input">
            </div>
            <div class="sm:w-48">
                <label for="statusFilter" class="field-label">Status</label>
                <select id="statusFilter" wire:model.live="statusFilter" class="field-input">
                    <option value="">Semua</option>
                    <option value="diajukan">Menunggu Persetujuan</option>
                    <option value="disetujui">Disetujui</option>
                    <option value="revisi">Perlu Revisi</option>
                    <option value="ditolak">Ditolak</option>
                    <option value="selesai">Selesai</option>
                </select>
            </div>
            @can('create', \App\Models\ServiceRequest::class)
                <x-primary-button wire:click="create" class="w-full sm:w-auto"><span aria-hidden="true">＋</span> Ajukan Servis</x-primary-button>
            @endcan
        </div>
    </div>

    {{-- Form pengajuan --}}
    @if ($showForm)
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">{{ $editId ? 'Ubah Pengajuan Servis' : 'Pengajuan Servis Baru' }}</h2>
                <button type="button" wire:click="cancelForm" class="text-sm text-slate-500 hover:text-slate-800">Tutup</button>
            </div>
            <form wire:submit="save" class="p-4 space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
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
                        <label for="service_type_id" class="field-label">Jenis Servis</label>
                        <select id="service_type_id" wire:model="service_type_id" class="field-input">
                            <option value="">— Pilih jenis —</option>
                            @foreach ($serviceTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="workshop_id" class="field-label">Bengkel</label>
                        <select id="workshop_id" wire:model="workshop_id" class="field-input">
                            <option value="">— Pilih bengkel —</option>
                            @foreach ($workshops as $workshop)
                                <option value="{{ $workshop->id }}">{{ $workshop->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="requested_date" class="field-label">Tanggal Rencana <span class="text-rose-600">*</span></label>
                        <input id="requested_date" type="date" wire:model="requested_date" class="field-input">
                        <x-input-error :messages="$errors->get('requested_date')" class="mt-1" />
                    </div>
                    <div>
                        <label for="estimated_cost" class="field-label">Estimasi Biaya (Rp) <span class="text-rose-600">*</span></label>
                        <input id="estimated_cost" type="number" inputmode="numeric" wire:model="estimated_cost" class="field-input">
                        <x-input-error :messages="$errors->get('estimated_cost')" class="mt-1" />
                    </div>
                    <div>
                        <label for="priority" class="field-label">Prioritas <span class="text-rose-600">*</span></label>
                        <select id="priority" wire:model="priority" class="field-input">
                            <option value="normal">Normal</option>
                            <option value="mendesak">Mendesak</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="title" class="field-label">Judul Pengajuan <span class="text-rose-600">*</span></label>
                    <input id="title" wire:model="title" class="field-input" placeholder="mis. Ganti kampas rem depan">
                    <x-input-error :messages="$errors->get('title')" class="mt-1" />
                </div>
                <div>
                    <label for="description" class="field-label">Deskripsi Kerusakan / Pekerjaan <span class="text-rose-600">*</span></label>
                    <textarea id="description" wire:model="description" rows="3" class="field-input"></textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-1" />
                </div>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-secondary-button wire:click="cancelForm" type="button">Batal</x-secondary-button>
                    <x-primary-button wire:loading.attr="disabled" wire:target="save">Simpan</x-primary-button>
                </div>
            </form>
        </div>
    @endif

    {{-- Daftar --}}
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Pengajuan Servis</h2>
            <span class="text-xs text-slate-500">{{ $requests->total() }} pengajuan</span>
        </div>

        @if ($requests->isEmpty())
            <div class="p-4">
                <x-empty-state icon="🔧" title="Belum ada pengajuan servis"
                    description="Pengajuan servis dari PJ Garasi akan tampil di sini untuk diproses." />
            </div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($requests as $request)
                    <li wire:key="sreq-{{ $request->id }}" class="p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900">{{ $request->title }}</p>
                                <p class="text-xs text-slate-500">{{ $request->request_number }} · {{ $request->vehicle?->unit_code }} · {{ $request->vehicle?->plate_number }}</p>
                                <p class="text-sm text-slate-700">Est. {{ FormatHelper::rupiah($request->estimated_cost) }} · {{ FormatHelper::date($request->requested_date) }}</p>
                                @if ($request->decision_note)
                                    <p class="mt-1 text-xs text-slate-500">Catatan: {{ $request->decision_note }}</p>
                                @endif
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $request->statusBadgeClass() }}">{{ $request->statusLabel() }}</span>
                                @if ($request->priority === \App\Models\ServiceRequest::PRIORITY_MENDESAK)
                                    <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $request->priorityBadgeClass() }}">Mendesak</span>
                                @endif
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2">
                            @can('approve', $request)
                                <x-secondary-button wire:click="openDecision({{ $request->id }}, 'revisi')" class="flex-1">Revisi</x-secondary-button>
                                <x-danger-button wire:click="openDecision({{ $request->id }}, 'ditolak')" class="flex-1" type="button">Tolak</x-danger-button>
                                <x-primary-button wire:click="openDecision({{ $request->id }}, 'disetujui')" class="flex-1" type="button">Setujui</x-primary-button>
                            @endcan
                            @can('update', $request)
                                <x-secondary-button wire:click="edit({{ $request->id }})" class="flex-1">Ubah</x-secondary-button>
                            @endcan
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="border-t border-slate-200 p-3">{{ $requests->links() }}</div>
        @endif
    </div>

    {{-- Modal keputusan --}}
    @if ($decidingId)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-4 sm:items-center">
            <div class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl">
                <h3 class="text-base font-semibold text-slate-900">
                    {{ $decision === 'disetujui' ? 'Setujui Pengajuan' : ($decision === 'ditolak' ? 'Tolak Pengajuan' : 'Minta Revisi') }}
                </h3>
                <div class="mt-3 space-y-3">
                    <div>
                        <label class="field-label">Keputusan</label>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach (['disetujui' => 'Setujui', 'revisi' => 'Revisi', 'ditolak' => 'Tolak'] as $value => $label)
                                <label class="flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg border p-2 text-sm font-medium {{ $decision === $value ? 'border-emerald-500 bg-emerald-50 text-emerald-800' : 'border-slate-300 text-slate-600' }}">
                                    <input type="radio" wire:model="decision" value="{{ $value }}" class="sr-only"> {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label for="decisionNote" class="field-label">Catatan {{ $decision !== 'disetujui' ? '(disarankan)' : '(opsional)' }}</label>
                        <textarea id="decisionNote" wire:model="decisionNote" rows="2" class="field-input"></textarea>
                        <x-input-error :messages="$errors->get('decisionNote')" class="mt-1" />
                    </div>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <x-secondary-button wire:click="closeDecision" type="button">Batal</x-secondary-button>
                    <x-primary-button wire:click="submitDecision" type="button" wire:loading.attr="disabled">Simpan</x-primary-button>
                </div>
            </div>
        </div>
    @endif
</div>
