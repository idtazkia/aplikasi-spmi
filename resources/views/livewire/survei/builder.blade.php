<div>
    @section('title', $template ? 'Edit Survei' : 'Buat Survei')
    @section('breadcrumb')
        <a href="{{ route('survei.index') }}" class="text-slate-400 hover:text-slate-600">Survei</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ $template ? 'Edit' : 'Buat' }}</span>
    @endsection

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">{{ session('error') }}</div>
    @endif

    <div class="mb-4">
        <a href="{{ route('survei.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar Survei
        </a>
    </div>

    <div class="mb-6">
        <h1 class="text-xl font-bold text-slate-800">{{ $template ? 'Edit Survei' : 'Buat Survei Baru' }}</h1>
        <p class="text-sm text-slate-500 mt-0.5">{{ $template ? 'Modifikasi info atau bangun pertanyaan' : 'Simpan informasi dasar dulu, lalu bangun pertanyaan.' }}</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- LEFT: Meta --}}
        <div class="lg:col-span-1">
            <form wire:submit="saveMeta">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc"><h3 class="text-sm font-bold" style="color:#2451a8">Informasi Survei</h3></div>
                    <div class="px-5 py-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Survei <span class="text-red-500">*</span></label>
                            <input wire:model="nama" type="text" placeholder="cth. Survei Kepuasan Mahasiswa TA 2025/2026"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('nama') border-red-400 @enderror">
                            @error('nama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Target Responden <span class="text-red-500">*</span></label>
                            <select wire:model="target_responden" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="mahasiswa">Mahasiswa</option>
                                <option value="dosen">Dosen</option>
                                <option value="tendik">Tendik</option>
                                <option value="alumni">Alumni</option>
                                <option value="pengguna_lulusan">Pengguna Lulusan</option>
                                <option value="mitra">Mitra Kerjasama</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Akademik <span class="text-red-500">*</span></label>
                            <select wire:model="tahun_akademik_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="">-- Pilih --</option>
                                @foreach($tahunAkademiks as $ta) <option value="{{ $ta->id }}">{{ $ta->nama }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Pengantar</label>
                            <textarea wire:model="pengantar" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y" placeholder="Sambutan + tujuan survei..."></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Buka</label>
                                <input wire:model="tanggal_buka" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Tutup</label>
                                <input wire:model="tanggal_tutup" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Status</label>
                            <select wire:model="status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="draft">Draft</option>
                                <option value="aktif">Aktif (Pengisian)</option>
                                <option value="tutup">Tutup</option>
                            </select>
                        </div>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input wire:model="allow_anonymous" type="checkbox" class="w-4 h-4" style="accent-color:#2451a8">
                            <span class="text-sm text-slate-700">Izinkan responden anonim (tanpa login)</span>
                        </label>
                        @if($template && $template->status === 'aktif')
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">URL Publik</p>
                            <code class="text-xs text-slate-700 break-all">{{ url('/s/' . $template->slug) }}</code>
                        </div>
                        @endif
                        <button type="submit" class="w-full px-5 py-2 text-sm font-semibold text-white rounded-lg" style="background-color:#2451a8">{{ $template ? 'Simpan Perubahan' : 'Simpan & Lanjut ke Pertanyaan' }}</button>
                    </div>
                </div>
            </form>
        </div>

        {{-- RIGHT: Builder --}}
        <div class="lg:col-span-2">
            @if(!$template)
            <div class="bg-white rounded-xl border border-dashed border-slate-300 py-14 text-center">
                <svg class="mx-auto mb-3 opacity-25 w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/></svg>
                <p class="text-sm font-medium text-slate-500 mb-1">Simpan info survei terlebih dahulu</p>
                <p class="text-xs text-slate-400">Setelah disimpan, builder pertanyaan akan muncul di sini</p>
            </div>
            @else
            {{-- Toolbar tipe pertanyaan --}}
            <div class="bg-white rounded-xl border border-slate-200 p-4 mb-4">
                <p class="text-xs font-bold tracking-widest uppercase text-slate-400 mb-3">Tambah Pertanyaan</p>
                <div class="flex flex-wrap gap-2">
                    @foreach([
                        'likert' => ['Skala Likert (1-5)', '#2451a8'],
                        'rating' => ['Rating', '#f07820'],
                        'nps' => ['NPS (0-10)', '#16a34a'],
                        'pilihan_ganda' => ['Pilihan Ganda', '#7c3aed'],
                        'multiple_choice' => ['Multi Pilihan', '#0891b2'],
                        'essay' => ['Essay', '#64748b'],
                    ] as $tipe => $opt)
                    <button wire:click="addPertanyaan('{{ $tipe }}')" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:{{ $opt[1] }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        {{ $opt[0] }}
                    </button>
                    @endforeach
                </div>
            </div>

            {{-- List pertanyaan --}}
            <div class="space-y-3">
                @forelse($pertanyaans as $i => $p)
                @php
                    $tipeColor = match($p->tipe) {
                        'likert' => '#2451a8', 'rating' => '#f07820', 'nps' => '#16a34a',
                        'pilihan_ganda' => '#7c3aed', 'multiple_choice' => '#0891b2', 'essay' => '#64748b',
                        default => '#64748b',
                    };
                @endphp
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid {{ $tipeColor }}" wire:key="p-{{ $p->id }}">
                    <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#f8fafc">
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold text-white" style="background:{{ $tipeColor }}">{{ $i + 1 }}</div>
                            <span class="text-xs font-bold uppercase tracking-wider" style="color:{{ $tipeColor }}">{{ $p->tipeLabel() }}</span>
                            <label class="flex items-center gap-1 text-xs text-slate-500 cursor-pointer">
                                <input type="checkbox" @checked($p->wajib) wire:click="togglePertanyaanWajib({{ $p->id }})" class="w-3.5 h-3.5">
                                Wajib
                            </label>
                        </div>
                        <div class="flex items-center gap-1">
                            @if($i > 0) <button wire:click="moveUp({{ $p->id }})" class="p-1 text-slate-400 hover:text-blue-600">▲</button> @endif
                            @if($i < count($pertanyaans) - 1) <button wire:click="moveDown({{ $p->id }})" class="p-1 text-slate-400 hover:text-blue-600">▼</button> @endif
                            <button wire:click="deletePertanyaan({{ $p->id }})" class="p-1.5 rounded text-slate-500 hover:text-red-600 hover:bg-red-50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="px-5 py-4 space-y-3">
                        <textarea wire:change="updatePertanyaan({{ $p->id }}, 'pertanyaan', $event.target.value)" rows="2" placeholder="Tulis pertanyaan..."
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y font-medium">{{ $p->pertanyaan }}</textarea>
                        <div class="grid grid-cols-2 gap-3">
                            <input wire:change="updatePertanyaan({{ $p->id }}, 'petunjuk', $event.target.value)" type="text" placeholder="Petunjuk pengisian (opsional)"
                                class="px-3 py-1.5 border border-slate-300 rounded text-xs" value="{{ $p->petunjuk }}">
                            <input wire:change="updatePertanyaan({{ $p->id }}, 'kategori_dimensi', $event.target.value)" type="text" placeholder="Dimensi/kategori (utk IKM)"
                                class="px-3 py-1.5 border border-slate-300 rounded text-xs" value="{{ $p->kategori_dimensi }}">
                        </div>

                        @if(in_array($p->tipe, ['likert', 'rating']))
                        <div class="text-xs text-slate-500">Skala {{ $p->skala_min }} – {{ $p->skala_max }} ({{ $p->tipe === 'likert' ? '1=Sangat Tidak Setuju, 5=Sangat Setuju' : 'rating bintang' }})</div>
                        @elseif($p->tipe === 'nps')
                        <div class="text-xs text-slate-500">Net Promoter Score 0-10 (0=tidak akan rekomendasikan, 10=sangat rekomendasikan)</div>
                        @elseif(in_array($p->tipe, ['pilihan_ganda', 'multiple_choice']))
                        <div class="space-y-1">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Opsi Jawaban</span>
                                <button wire:click="addOpsi({{ $p->id }})" class="text-xs font-semibold" style="color:#2451a8">+ Tambah Opsi</button>
                            </div>
                            @foreach($p->opsi ?? [] as $idx => $o)
                            <div class="flex gap-2" wire:key="opsi-{{ $p->id }}-{{ $idx }}">
                                <input type="text" wire:change="updateOpsiLabel({{ $p->id }}, {{ $idx }}, $event.target.value)" value="{{ $o['label'] ?? '' }}"
                                    class="flex-1 px-3 py-1 border border-slate-300 rounded text-sm">
                                <button wire:click="removeOpsi({{ $p->id }}, {{ $idx }})" class="px-2 text-red-500 hover:bg-red-50 rounded">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                            @endforeach
                        </div>
                        @elseif($p->tipe === 'essay')
                        <div class="text-xs text-slate-500">Responden akan mengisi jawaban panjang</div>
                        @endif
                    </div>
                </div>
                @empty
                <div class="bg-white rounded-xl border border-dashed border-slate-300 py-10 text-center">
                    <p class="text-sm text-slate-400">Belum ada pertanyaan. Pilih tipe di atas untuk mulai.</p>
                </div>
                @endforelse
            </div>
            @endif
        </div>
    </div>
</div>
