<div>
    @php
        $jenisLabel = match($visitJenis) {
            'opening'     => 'Opening Meeting',
            'audit_visit' => 'Audit Visit',
            'closing'     => 'Closing Meeting',
            default       => '-',
        };
    @endphp

    @section('title', ($editingVisitId ? 'Edit' : 'Tambah') . ' Catatan ' . $jenisLabel)
    @section('breadcrumb')
        <span class="text-slate-400">AMI</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('ami.jadwal.index') }}" class="text-slate-400 hover:text-slate-600">Jadwal</a>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('ami.pelaksanaan.show', $jadwal) }}" class="text-slate-400 hover:text-slate-600">Pelaksanaan</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ $editingVisitId ? 'Edit' : 'Tambah' }} Catatan</span>
    @endsection

    {{-- Back --}}
    <div class="mb-4">
        @php
            $backTab = in_array($visitJenis, ['opening', 'closing'], true) ? $visitJenis : 'opening';
        @endphp
        <a href="{{ route('ami.pelaksanaan.show', ['jadwal' => $jadwal->id, 'tab' => $backTab]) }}"
           class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Pelaksanaan
        </a>
    </div>

    {{-- Header --}}
    <div class="flex items-center justify-between gap-3 mb-6">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:#2451a8">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <span class="text-xs font-bold tracking-widest uppercase" style="color:#f07820">Catatan Visit</span>
            </div>
            <h1 class="text-xl font-bold text-slate-800">
                {{ $editingVisitId ? 'Edit' : 'Tambah' }} Catatan &mdash; {{ $jenisLabel }}
            </h1>
            <p class="text-sm text-slate-500 mt-0.5">{{ $jadwal->auditiUnit?->nama_unit }} &middot; {{ $jadwal->periode?->nama }}</p>
        </div>
    </div>

    @if(session('error'))
    <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
        {{ session('error') }}
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- MAIN: Form fields --}}
        <div class="lg:col-span-2 space-y-5">
            {{-- Informasi Dasar --}}
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
                    <h3 class="text-sm font-bold" style="color:#2451a8">Informasi Dasar</h3>
                </div>
                <div class="px-5 py-4 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Jenis <span class="text-red-500">*</span></label>
                            <select wire:model="visitJenis" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('visitJenis') border-red-400 @enderror">
                                <option value="opening">Opening Meeting</option>
                                <option value="audit_visit">Audit Visit</option>
                                <option value="closing">Closing Meeting</option>
                            </select>
                            @error('visitJenis') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal &amp; Jam <span class="text-red-500">*</span></label>
                            <input wire:model="visitTanggal" type="datetime-local" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('visitTanggal') border-red-400 @enderror">
                            @error('visitTanggal') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Notulen --}}
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
                <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#f8fafc">
                    <h3 class="text-sm font-bold" style="color:#f07820">Notulen</h3>
                    <span class="text-xs text-slate-400">Catat poin-poin penting rapat</span>
                </div>
                <div class="px-5 py-4">
                    <div x-data="quillField('visitNotulen', 'Notulen rapat...', '300px')" class="quill-wrapper" wire:ignore>
                        <div x-ref="editor"></div>
                    </div>
                    @error('visitNotulen') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- SIDE: Peserta --}}
        <div class="lg:col-span-1 space-y-5">
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #16a34a">
                <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#f8fafc">
                    <h3 class="text-sm font-bold" style="color:#16a34a">Peserta ({{ count($visitPeserta) }})</h3>
                    <button wire:click="addPeserta" type="button" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold text-white" style="background:#2451a8">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Tambah
                    </button>
                </div>
                <div class="px-5 py-4 space-y-3">
                    @forelse($visitPeserta as $idx => $p)
                    <div class="rounded-lg border border-slate-200 p-3 space-y-2" wire:key="peserta-{{ $idx }}">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-500">Peserta #{{ $idx + 1 }}</span>
                            <button wire:click="removePeserta({{ $idx }})" type="button" class="p-1 text-slate-400 hover:text-red-500 hover:bg-red-50 rounded">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                        <select wire:model="visitPeserta.{{ $idx }}.user_id"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                            <option value="">— Pilih nama pengguna —</option>
                            @foreach($daftarUser as $du)
                                <option value="{{ $du->id }}">{{ $du->nama_lengkap }}</option>
                            @endforeach
                        </select>
                        <input wire:model="visitPeserta.{{ $idx }}.jabatan" type="text" placeholder="Jabatan"
                               class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        <select wire:model="visitPeserta.{{ $idx }}.pihak" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            <option value="auditor">Auditor</option>
                            <option value="auditi">Auditi</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                    @empty
                    <div class="py-6 text-center">
                        <p class="text-xs text-slate-400 mb-2">Belum ada peserta.</p>
                        <button wire:click="addPeserta" type="button" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#2451a8">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah Peserta
                        </button>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Action bar --}}
    <div class="mt-5 bg-white rounded-xl border border-slate-200 px-5 py-4 flex flex-wrap items-center justify-end gap-3 sticky bottom-2 shadow-sm">
        <a href="{{ route('ami.pelaksanaan.show', ['jadwal' => $jadwal->id, 'tab' => $backTab]) }}"
           class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</a>
        <button x-data
                @click="$wire.save(window._quillInstances?.visitNotulen?.root.innerHTML ?? '')"
                class="inline-flex items-center gap-2 px-5 py-2 text-sm font-medium text-white rounded-lg"
                style="background-color:#2451a8"
                wire:loading.attr="disabled" wire:target="save">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" wire:loading.remove wire:target="save"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <span wire:loading.remove wire:target="save">{{ $editingVisitId ? 'Perbarui' : 'Simpan' }}</span>
            <span wire:loading wire:target="save">Menyimpan...</span>
        </button>
    </div>
</div>
