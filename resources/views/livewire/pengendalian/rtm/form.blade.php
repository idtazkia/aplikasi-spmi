<div>
    @section('title', $rtm ? 'Edit RTM' : 'Jadwalkan RTM')
    @section('breadcrumb')
        <span class="text-slate-400">Pengendalian</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('pengendalian.rtm.index') }}" class="text-slate-400 hover:text-slate-600">RTM</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ $rtm ? 'Edit' : 'Tambah' }}</span>
    @endsection

    <div class="mb-4">
        <a href="{{ route('pengendalian.rtm.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar RTM
        </a>
    </div>

    <div class="mb-6">
        <div class="flex items-center gap-2 mb-1">
            <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:#2451a8">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <span class="text-xs font-bold tracking-widest uppercase" style="color:#f07820">Pengendalian PPEPP</span>
        </div>
        <h1 class="text-xl font-bold text-slate-800">{{ $rtm ? 'Edit RTM' : 'Jadwalkan RTM Baru' }}</h1>
        <p class="text-sm text-slate-500 mt-0.5">Isi informasi dasar dan agenda rapat. Peserta + keputusan ditambah setelah RTM dibuat.</p>
    </div>

    <form wire:submit="save">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- LEFT: Info dasar --}}
            <div class="lg:col-span-1 space-y-5">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
                        <h3 class="text-sm font-bold" style="color:#2451a8">Informasi Dasar</h3>
                    </div>
                    <div class="px-5 py-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama RTM <span class="text-red-500">*</span></label>
                            <input wire:model="nama" type="text" placeholder="cth. RTM Semester Genap 2025/2026"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('nama') border-red-400 @enderror">
                            @error('nama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Akademik <span class="text-red-500">*</span></label>
                            <select wire:model="tahun_akademik_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('tahun_akademik_id') border-red-400 @enderror">
                                <option value="">-- Pilih --</option>
                                @foreach($tahunAkademiks as $ta)
                                <option value="{{ $ta->id }}">{{ $ta->nama }}</option>
                                @endforeach
                            </select>
                            @error('tahun_akademik_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Jenjang RTM</label>
                            @if($isInstitutional)
                            <select wire:model="unit_kerja_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="">Universitas</option>
                                @foreach($unitKerjas as $u)
                                <option value="{{ $u->id }}">{{ $u->nama_unit }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-slate-400">RTM Universitas meninjau capaian institusi; RTM unit meninjau capaian Fakultas/Prodi masing-masing.</p>
                            @else
                            <div class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-slate-50 text-slate-500">
                                {{ auth()->user()->unitKerja?->nama_unit ?? '-' }}
                            </div>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal <span class="text-red-500">*</span></label>
                            <input wire:model="tanggal" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Jam Mulai</label>
                                <input wire:model="jam_mulai" type="time" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Jam Selesai</label>
                                <input wire:model="jam_selesai" type="time" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tempat</label>
                            <input wire:model="tempat" type="text" placeholder="cth. R. Rapat Rektorat"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Pemimpin Rapat</label>
                            <select wire:model="pemimpin_rapat_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="">-- Pilih --</option>
                                @foreach($users as $u)
                                <option value="{{ $u->id }}">{{ $u->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Status</label>
                            <select wire:model="status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="rencana">Rencana</option>
                                <option value="terlaksana">Terlaksana</option>
                                <option value="tindak_lanjut">Tindak Lanjut</option>
                                <option value="selesai">Selesai</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi / Tujuan</label>
                            <textarea wire:model="deskripsi" rows="3" placeholder="Tujuan utama RTM ini..."
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- RIGHT: Agenda --}}
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
                    <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#fff4ec">
                        <div>
                            <h3 class="text-sm font-bold" style="color:#f07820">Agenda Rapat</h3>
                            <p class="text-xs text-slate-500 mt-0.5">{{ count($agenda) }} agenda · Total estimasi {{ collect($agenda)->sum('durasi_menit') }} menit</p>
                        </div>
                        <button type="button" wire:click="addAgenda" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#f07820">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah Agenda
                        </button>
                    </div>
                    <div class="px-5 py-4">
                        @if(empty($agenda))
                        <div class="py-8 text-center text-sm text-slate-400">
                            Belum ada agenda. Klik <strong>Tambah Agenda</strong> untuk mulai.
                        </div>
                        @endif
                        <div class="space-y-3">
                            @foreach($agenda as $idx => $a)
                            <div class="border border-slate-200 rounded-lg p-3" wire:key="agenda-{{ $idx }}" style="border-left:3px solid #f07820">
                                <div class="flex items-start gap-3">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0" style="background:#f07820">{{ $idx + 1 }}</div>
                                    <div class="flex-1 grid grid-cols-1 md:grid-cols-12 gap-2">
                                        <div class="md:col-span-7">
                                            <label class="block text-[10px] font-bold tracking-wider uppercase text-slate-400 mb-1">Topik</label>
                                            <input wire:model="agenda.{{ $idx }}.topik" type="text" placeholder="cth. Tinjauan hasil AMI 2025/2026"
                                                class="w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm">
                                        </div>
                                        <div class="md:col-span-3">
                                            <label class="block text-[10px] font-bold tracking-wider uppercase text-slate-400 mb-1">Presenter</label>
                                            <input wire:model="agenda.{{ $idx }}.presenter" type="text" placeholder="Nama"
                                                class="w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm">
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-[10px] font-bold tracking-wider uppercase text-slate-400 mb-1">Menit</label>
                                            <input wire:model="agenda.{{ $idx }}.durasi_menit" type="number" min="5" max="240"
                                                class="w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm">
                                        </div>
                                    </div>
                                    <button type="button" wire:click="removeAgenda({{ $idx }})" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bottom action bar --}}
        <div class="mt-6 flex items-center justify-end gap-3 bg-white border border-slate-200 rounded-xl p-4">
            <a href="{{ route('pengendalian.rtm.index') }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</a>
            <button type="submit" class="px-6 py-2 text-sm font-semibold text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">{{ $rtm ? 'Simpan Perubahan' : 'Simpan RTM' }}</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
