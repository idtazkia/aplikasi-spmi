<div class="w-full">
    @php $isOpening = $mode === 'opening'; $judul = $isOpening ? 'Pembukaan' : 'Penutupan'; @endphp
    @section('title', $judul . ' Periode AMI')

    @if(session('success'))
    <div x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,4000)" class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    <div class="mb-4">
        <a href="{{ route('ami.periode.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Periode AMI
        </a>
    </div>

    {{-- Hero --}}
    <div class="rounded-xl mb-5 p-5 text-white" style="background:linear-gradient(135deg,#0E1F33 0%,#1a3670 60%,#2451a8 100%)">
        <div class="flex items-center gap-2 mb-1">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold" style="background:{{ $isOpening ? 'rgba(220,252,231,.2)' : 'rgba(254,226,226,.2)' }};color:{{ $isOpening ? '#86efac' : '#fca5a5' }};">Berita Acara {{ $judul }}</span>
            @if(($isOpening && $periode->isDibuka()) || (!$isOpening && $periode->isDitutup()))
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold" style="background:rgba(255,255,255,.15);">Tersimpan</span>
            @endif
        </div>
        <h2 class="text-xl font-bold leading-tight">{{ $judul }} — {{ $periode->nama }}</h2>
        <p class="text-sm text-blue-200 mt-1">{{ $periode->tahunAkademik?->nama }} · {{ $periode->tanggal_mulai?->translatedFormat('d M Y') }} – {{ $periode->tanggal_selesai?->translatedFormat('d M Y') }}</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Form utama --}}
        <div class="lg:col-span-2 space-y-5">
            <form wire:submit="simpan" class="bg-white rounded-xl p-5 space-y-4" style="border:1px solid #E4E2DB;">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal {{ $judul }} <span class="text-red-500">*</span></label>
                        <input wire:model="tanggal" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        @error('tanggal')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                @if($isOpening)
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Agenda Pembukaan</label>
                    <textarea wire:model="agenda" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none" placeholder="mis. Penyampaian tujuan, ruang lingkup, jadwal, & tim auditor siklus AMI."></textarea>
                </div>
                @else
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Kesimpulan Penutupan</label>
                    <textarea wire:model="kesimpulan" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none" placeholder="mis. Seluruh audit selesai, temuan disepakati, RTL ditindaklanjuti."></textarea>
                </div>
                @endif

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Notulen</label>
                    <textarea wire:model="notulen" rows="5" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none" placeholder="Catatan jalannya rapat {{ strtolower($judul) }}…"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="submit" class="px-5 py-2 rounded-lg text-white text-sm font-semibold" style="background:{{ $isOpening ? '#16a34a' : '#dc2626' }};">
                        <span wire:loading.remove wire:target="simpan">{{ $isOpening ? 'Simpan & Buka Periode' : 'Simpan & Tutup Periode' }}</span>
                        <span wire:loading wire:target="simpan">Menyimpan…</span>
                    </button>
                </div>
            </form>

            {{-- Rekap (penutupan) --}}
            @if($rekap)
            <div class="bg-white rounded-xl p-5" style="border:1px solid #E4E2DB;">
                <h3 class="text-sm font-bold text-slate-700 mb-3">Rekapitulasi Siklus AMI</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-3">
                    @foreach([
                        ['Jadwal Audit', $rekap['jadwal'], '#1A4F8A'],
                        ['Jadwal Selesai', $rekap['jadwal_selesai'], '#16a34a'],
                        ['Total Temuan', $rekap['temuan_total'], '#f07820'],
                        ['Temuan Terbuka', $rekap['temuan_open'], '#dc2626'],
                    ] as $st)
                    <div class="rounded-lg p-3" style="border:1px solid #EEECE4;">
                        <div class="text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">{{ $st[0] }}</div>
                        <div class="text-2xl font-semibold font-mono" style="color:{{ $st[2] }};">{{ $st[1] }}</div>
                    </div>
                    @endforeach
                </div>
                <div class="flex flex-wrap gap-2 text-xs">
                    @foreach(['kts_major'=>'KTS Major','kts_minor'=>'KTS Minor','observasi'=>'Observasi','aoc'=>'AoC','ofi'=>'OfI'] as $k=>$lbl)
                    <span class="px-2.5 py-1 rounded-full font-semibold" style="background:#F1EFE9;color:#5B6B7E;">{{ $lbl }}: {{ $rekap['per_kategori'][$k] }}</span>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        {{-- Sidebar: peserta + dokumentasi --}}
        <div class="space-y-5">
            {{-- Daftar hadir --}}
            <div class="bg-white rounded-xl overflow-hidden" style="border:1px solid #E4E2DB;">
                <div class="px-4 py-3 flex items-center justify-between" style="border-bottom:1px solid #EEECE4;background:#f8fafc;">
                    <h3 class="text-sm font-bold text-slate-700">Daftar Hadir ({{ collect($peserta)->where('user_id','!=',null)->count() }})</h3>
                    <button wire:click="addPeserta" type="button" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold text-white" style="background:#2451a8;">+ Tambah</button>
                </div>
                <div class="p-3 space-y-2">
                    @forelse($peserta as $idx => $p)
                    <div class="space-y-1.5 rounded-lg p-2" style="border:1px solid #EEECE4;" wire:key="ps-{{ $idx }}">
                        <div class="flex items-center gap-1.5">
                            <select wire:model="peserta.{{ $idx }}.user_id" class="flex-1 min-w-0 px-2 py-1.5 border border-slate-300 rounded-md text-xs bg-white">
                                <option value="">— Pilih nama —</option>
                                @foreach($daftarUser as $du)<option value="{{ $du->id }}">{{ $du->nama_lengkap }}</option>@endforeach
                            </select>
                            <button wire:click="removePeserta({{ $idx }})" type="button" class="p-1 text-slate-400 hover:text-red-500 flex-shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <input wire:model="peserta.{{ $idx }}.jabatan" type="text" placeholder="Jabatan" class="flex-1 min-w-0 px-2 py-1.5 border border-slate-300 rounded-md text-xs">
                            <select wire:model="peserta.{{ $idx }}.pihak" class="w-24 px-1.5 py-1.5 border border-slate-300 rounded-md text-xs bg-white">
                                <option value="auditor">Auditor</option>
                                <option value="auditi">Auditi</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </div>
                    </div>
                    @empty
                    <p class="text-xs text-slate-400 py-3 text-center">Belum ada peserta.</p>
                    @endforelse
                </div>
            </div>

            {{-- Dokumentasi --}}
            <div class="bg-white rounded-xl overflow-hidden" style="border:1px solid #E4E2DB;">
                <div class="px-4 py-3" style="border-bottom:1px solid #EEECE4;background:#f8fafc;">
                    <h3 class="text-sm font-bold text-slate-700">Dokumentasi Foto ({{ $fotos->count() }})</h3>
                </div>
                <div class="p-3">
                    <label class="flex flex-col items-center justify-center gap-1 mb-3 px-3 py-4 rounded-xl border-2 border-dashed border-slate-300 cursor-pointer hover:bg-slate-50">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <span class="text-xs font-semibold text-slate-600">Pilih foto (bisa beberapa)</span>
                        <input type="file" wire:model="fotoUploads" multiple accept="image/*" class="hidden">
                    </label>
                    <div wire:loading wire:target="fotoUploads" class="text-xs text-blue-600 mb-2">Mengunggah…</div>
                    @if($fotos->count())
                    <div class="grid grid-cols-3 gap-2">
                        @foreach($fotos as $foto)
                        <div class="rounded-lg overflow-hidden border border-slate-200" wire:key="fp-{{ $foto->id }}">
                            <a href="{{ asset('storage/'.$foto->file_path) }}" target="_blank" rel="noopener" class="block aspect-square"><img src="{{ asset('storage/'.$foto->file_path) }}" class="w-full h-full object-cover"></a>
                            <button wire:click="deleteFoto({{ $foto->id }})" wire:confirm="Hapus foto ini?" class="w-full flex items-center justify-center gap-1 py-1 text-[11px] font-semibold text-red-600 border-t border-slate-100 hover:bg-red-50">Hapus</button>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>

            {{-- Cetak berita acara --}}
            @if(($isOpening && $periode->isDibuka()) || (!$isOpening && $periode->isDitutup()))
            <a href="{{ route('ami.periode.berita-acara', ['periode' => $periode->id, 'mode' => $mode]) }}" target="_blank" rel="noopener"
               class="flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg text-sm font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #d7e3fa;">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                Cetak Berita Acara {{ $judul }}
            </a>
            @endif
        </div>
    </div>
</div>
