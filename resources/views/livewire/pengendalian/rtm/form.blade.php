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
                            <input wire:model.live="tanggal" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('tanggal') border-red-400 @enderror">
                            <p class="mt-1 text-xs text-slate-400">Hari pertama RTM ini.</p>
                            @error('tanggal') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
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
                        <p class="text-xs text-slate-400 -mt-2">Jam utk tanggal {{ $tanggal ? \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('d M Y') : 'di atas' }} ini saja.</p>

                        <div class="border border-slate-200 rounded-lg p-3 bg-slate-50">
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-[10px] font-bold tracking-wider uppercase text-slate-400">Hari Tambahan, di Luar Tanggal di Atas (Opsional)</label>
                                <button type="button" wire:click="openHariDrawer" class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[11px] font-semibold text-white" style="background:#2451a8">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                    Tambah Hari
                                </button>
                            </div>
                            @if(empty($jadwal_harian))
                            <p class="text-xs text-slate-400">Belum ada hari tambahan — RTM ini dianggap 1 hari ({{ $tanggal ? \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('d M Y') : '-' }}). Tambahkan hari lain di sini kalau rangkaian acara berlangsung di tanggal lain — tak perlu tanggal berurutan, boleh ada jeda hari yg tak ada rapatnya.</p>
                            @else
                            <div class="space-y-1.5">
                                @foreach($jadwal_harian as $hIdx => $h)
                                <div class="flex items-center justify-between gap-2 bg-white border border-slate-200 rounded-md px-2.5 py-1.5" wire:key="hari-{{ $h['tanggal'] }}">
                                    <button type="button" wire:click="openHariDrawer({{ $hIdx }})" class="flex-1 min-w-0 text-left">
                                        <span class="text-xs font-medium text-slate-700">{{ \Illuminate\Support\Carbon::parse($h['tanggal'])->translatedFormat('D, d M Y') }}</span>
                                        <span class="text-xs text-slate-400 ml-1">{{ $h['jam_mulai'] ? substr($h['jam_mulai'],0,5) . ($h['jam_selesai'] ? '–'.substr($h['jam_selesai'],0,5) : '') : 'jam belum diisi' }}</span>
                                    </button>
                                    <button type="button" wire:click="removeHari({{ $hIdx }})" class="p-1 rounded text-slate-400 hover:text-red-600 hover:bg-red-50 flex-shrink-0" title="Hapus hari ini">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                                @endforeach
                                <p class="text-[11px] text-slate-400 pt-1">{{ 1 + count($jadwal_harian) }} hari kegiatan total.</p>
                            </div>
                            @endif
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
                        <button type="button" wire:click="openAgendaDrawer" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#f07820">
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
                        <div class="space-y-2">
                            @foreach($agenda as $idx => $a)
                            <div class="flex items-center gap-3 border border-slate-200 rounded-lg px-3 py-2.5 hover:border-slate-300 transition-colors" wire:key="agenda-{{ $idx }}" style="border-left:3px solid #f07820">
                                <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0" style="background:#f07820">{{ $idx + 1 }}</div>
                                <button type="button" wire:click="openAgendaDrawer({{ $idx }})" class="flex-1 min-w-0 text-left">
                                    <p class="text-sm font-semibold text-slate-800 truncate">{{ $a['topik'] ?: 'Topik belum diisi' }}</p>
                                    <div class="flex flex-wrap items-center gap-x-2 text-xs text-slate-500 mt-0.5">
                                        @if(!empty($a['presenter']))<span>{{ $a['presenter'] }}</span>@endif
                                        @if(!empty($a['tanggal']) && count($jadwal_harian) > 0)<span>· {{ \Illuminate\Support\Carbon::parse($a['tanggal'])->translatedFormat('d M') }}</span>@endif
                                        @if(!empty($a['durasi_menit']))<span>· {{ $a['durasi_menit'] }} menit</span>@endif
                                    </div>
                                </button>
                                <button type="button" wire:click="openAgendaDrawer({{ $idx }})" class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 flex-shrink-0" title="Edit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <button type="button" wire:click="removeAgenda({{ $idx }})" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 flex-shrink-0" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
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

    @if($rtm)
    {{-- Surat/Nota Dinas — di luar <form> save() krn punya aksi Livewire sendiri (unggah/hapus langsung). --}}
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden mt-5" style="border-left:4px solid #16a34a">
        <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2" style="background:#f0fdf4">
            <h3 class="text-sm font-bold" style="color:#15803d">Surat / Nota Dinas</h3>
            <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-white cursor-pointer" style="background:#16a34a">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Unggah Surat/Nota Dinas
                <input type="file" wire:model="nota_files" multiple class="hidden" accept=".pdf,.doc,.docx">
            </label>
        </div>
        <div class="px-5 py-4">
            <div wire:loading wire:target="nota_files" class="mb-3 text-xs text-slate-400">Mengunggah…</div>
            @error('nota_files') <p class="mb-3 text-xs text-red-500">{{ $message }}</p> @enderror
            @error('nota_files.*') <p class="mb-3 text-xs text-red-500">{{ $message }}</p> @enderror
            @if($nota_files)
            <div class="mb-3 flex items-center gap-2">
                <p class="text-xs text-slate-500">{{ count($nota_files) }} berkas siap disimpan.</p>
                <button type="button" wire:click="saveNotaDinas" wire:loading.attr="disabled" wire:target="saveNotaDinas" class="px-3 py-1 rounded-lg text-xs font-semibold text-white" style="background:#16a34a">
                    <span wire:loading.remove wire:target="saveNotaDinas">Simpan</span>
                    <span wire:loading wire:target="saveNotaDinas">Menyimpan…</span>
                </button>
            </div>
            @endif
            <div class="divide-y divide-slate-100">
                @forelse($rtm->notaDinas as $doc)
                <div class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
                    <a href="{{ $doc->fileUrl() }}" target="_blank" rel="noopener" class="flex items-center gap-2 min-w-0 flex-1 text-sm text-blue-700 hover:underline">
                        <svg class="w-4 h-4 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span class="truncate">{{ $doc->namaFileTampil() }}</span>
                    </a>
                    <span class="text-xs text-slate-400 flex-shrink-0">{{ $doc->fileSizeFormatted() }}</span>
                    <button type="button" wire:click="deleteNotaDinas({{ $doc->id }})" wire:confirm="Hapus berkas ini?" class="p-1 rounded text-slate-400 hover:text-red-600 hover:bg-red-50 flex-shrink-0" title="Hapus">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
                @empty
                <p class="text-sm text-slate-400 italic py-1">Belum ada surat/nota dinas yang diunggah.</p>
                @endforelse
            </div>
        </div>
    </div>
    @endif

    {{-- Drawer isi/edit satu butir agenda --}}
    <div x-data x-show="$wire.showAgendaDrawer" x-transition.opacity class="fixed inset-0 z-50" style="display:none">
        <div class="absolute inset-0 bg-black/40" @click="$wire.showAgendaDrawer = false"></div>
        <div x-show="$wire.showAgendaDrawer" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
             class="absolute right-0 top-0 h-full w-full max-w-md bg-white shadow-xl flex flex-col" @click.stop>
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">{{ $editingAgendaIdx !== null ? 'Edit Agenda #' . ($editingAgendaIdx + 1) : 'Tambah Agenda' }}</h3>
                <button type="button" @click="$wire.showAgendaDrawer = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="flex-1 overflow-y-auto px-5 py-4 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Topik <span class="text-red-500">*</span></label>
                    <textarea wire:model="agendaTopik" rows="3" placeholder="cth. Tinjauan hasil AMI 2025/2026"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none @error('agendaTopik') border-red-400 @enderror"></textarea>
                    @error('agendaTopik') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Presenter</label>
                    <select wire:model.live="agendaPresenterUserId" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm mb-2">
                        <option value="">-- Pilih dari akun SPMI (opsional) --</option>
                        @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->nama_lengkap }}</option>
                        @endforeach
                    </select>
                    <input wire:model="agendaPresenter" type="text" placeholder="Nama presenter (isi manual bila pihak luar)"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    <p class="mt-1 text-xs text-slate-400">Pilih dari daftar bila presenter punya akun SPMI, atau ketik langsung bila pihak luar/tamu.</p>
                    @error('agendaPresenter') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                @if(count($jadwal_harian) > 0)
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal (hari ke berapa)</label>
                    <select wire:model="agendaTanggal" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        @foreach($this->semuaTanggalRtm() as $tgl)
                        <option value="{{ $tgl }}">{{ \Illuminate\Support\Carbon::parse($tgl)->translatedFormat('D, d M Y') }}</option>
                        @endforeach
                    </select>
                    @error('agendaTanggal') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                @endif
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Durasi (menit)</label>
                    <input wire:model="agendaDurasi" type="number" min="5" max="480"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    @error('agendaDurasi') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="px-5 py-4 border-t border-slate-200 flex justify-end gap-3">
                <button type="button" @click="$wire.showAgendaDrawer = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button type="button" wire:click="saveAgendaDrawer" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#f07820">Simpan</button>
            </div>
        </div>
    </div>

    {{-- Drawer tambah/edit satu hari tambahan --}}
    <div x-data x-show="$wire.showHariDrawer" x-transition.opacity class="fixed inset-0 z-50" style="display:none">
        <div class="absolute inset-0 bg-black/40" @click="$wire.showHariDrawer = false"></div>
        <div x-show="$wire.showHariDrawer" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
             class="absolute right-0 top-0 h-full w-full max-w-sm bg-white shadow-xl flex flex-col" @click.stop>
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">{{ $editingHariIdx !== null ? 'Edit Hari' : 'Tambah Hari' }}</h3>
                <button type="button" @click="$wire.showHariDrawer = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="flex-1 overflow-y-auto px-5 py-4 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal <span class="text-red-500">*</span></label>
                    <input wire:model="hariTanggal" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('hariTanggal') border-red-400 @enderror">
                    @error('hariTanggal') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Jam Mulai</label>
                        <input wire:model="hariJamMulai" type="time" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Jam Selesai</label>
                        <input wire:model="hariJamSelesai" type="time" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                </div>
                <p class="text-xs text-slate-400">Tanggal ini tak harus lanjut dari hari sebelumnya — cocok utk rangkaian acara yg ada jeda hari tanpa rapat.</p>
            </div>
            <div class="px-5 py-4 border-t border-slate-200 flex justify-end gap-3">
                <button type="button" @click="$wire.showHariDrawer = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button type="button" wire:click="saveHariDrawer" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8">Simpan</button>
            </div>
        </div>
    </div>
</div>
