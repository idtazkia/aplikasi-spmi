<div>
    {{-- Flash messages --}}
    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg text-sm"
         style="background:#f0fdf4;border:1px solid #bbf7d0;color:#15803d">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg text-sm"
         style="background:#fef2f2;border:1px solid #fecaca;color:#dc2626">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('error') }}
    </div>
    @endif

    {{-- Page Header --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Perencanaan Strategis
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Rencana Induk <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Pengembangan</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Kelola rencana induk pengembangan institusi jangka panjang</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('perencanaan.rip.export-pdf') }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold whitespace-nowrap" style="background:#fef2f2;color:#b91c1c;border:1px solid #fecaca" title="Export PDF RIP">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                PDF
            </a>
            <a href="{{ route('perencanaan.rip.export-excel') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold whitespace-nowrap" style="background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0" title="Export Excel RIP">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Excel
            </a>
            @can('rip.manage')
            <button wire:click="openCreate"
                class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-semibold whitespace-nowrap"
                style="background-color:#f07820"
                onmouseover="this.style.backgroundColor='#d96010'"
                onmouseout="this.style.backgroundColor='#f07820'">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah RIP
            </button>
            @endcan
        </div>
    </div>

    {{-- Banner RIP Aktif --}}
    @if ($ripAktif && $faseAktif)
    <div class="mb-6 rounded-xl overflow-hidden" style="border:1px solid #c7d7f0">
      <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4" style="background:linear-gradient(135deg,#1A3978 0%,#2451a8 100%)">
        <div class="flex items-center gap-4">
          <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0" style="background:rgba(255,255,255,0.15)">
            <svg class="w-5 h-5" fill="none" stroke="#fff" viewBox="0 0 24 24" stroke-width="1.8"><path d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
          </div>
          <div>
            <div class="text-[10px] font-bold tracking-widest uppercase mb-0.5" style="color:rgba(255,255,255,0.5)">RIP Aktif</div>
            <div class="text-base font-bold" style="color:#fff">{{ $ripAktif->nama }}</div>
            <div class="text-xs mt-0.5" style="color:rgba(255,255,255,0.6)">{{ $ripAktif->tahun_awal }}–{{ $ripAktif->tahun_akhir }}</div>
          </div>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
          <button wire:click="toggleHeroDetail"
             class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold text-white whitespace-nowrap"
             style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25)">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            {{ $heroExpanded ? 'Sembunyikan Detail' : 'Lihat Detail' }}
          </button>
          <a href="{{ route('perencanaan.rip.show', $ripAktif) }}"
             class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold whitespace-nowrap" style="background:#fff;color:#2451a8">
            Buka Halaman →
          </a>
        </div>
      </div>
      <div class="flex gap-1.5 p-3" style="background:rgba(0,0,0,0.25)">
        @foreach ($ripAktif->fases as $f)
          @php $aktif = $f->isAktif(); $status = $f->statusLabel(); @endphp
          <div class="flex-1 px-3 py-2.5 rounded-lg relative"
               style="background:{{ $aktif ? 'rgba(255,255,255,0.2)' : 'rgba(255,255,255,0.07)' }};border:{{ $aktif ? '1px solid rgba(255,255,255,0.35)' : '1px solid transparent' }}">
            @if ($aktif)
              <div class="absolute top-2 right-2 w-2 h-2 rounded-full" style="background:#4ade80;box-shadow:0 0 0 3px rgba(74,222,128,0.3)"></div>
            @endif
            <div class="text-[9px] font-bold tracking-wider uppercase mb-1" style="color:{{ $aktif ? 'rgba(255,255,255,0.7)' : 'rgba(255,255,255,0.3)' }}">{{ $f->nama }}</div>
            <div class="text-xs font-bold" style="color:{{ $aktif ? '#fff' : 'rgba(255,255,255,0.4)' }}">{{ $f->tahun_awal }}–{{ $f->tahun_akhir }}</div>
            <div class="text-[9px] font-semibold mt-1.5" style="color:{{ $aktif ? '#4ade80' : 'rgba(255,255,255,0.3)' }}">{{ $status }}</div>
          </div>
        @endforeach
      </div>
      @if ($heroExpanded)
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 px-6 py-5" style="background:rgba(0,0,0,0.15);border-top:1px solid rgba(255,255,255,0.1)">
        <div>
          <div class="text-[10px] font-bold tracking-widest uppercase mb-1.5" style="color:rgba(255,255,255,0.5)">Visi Misi</div>
          <div class="text-sm font-semibold" style="color:#fff">{{ $ripAktif->visiMisiPeriode?->nama ?? '— belum dikaitkan —' }}</div>
        </div>
        <div>
          <div class="text-[10px] font-bold tracking-widest uppercase mb-1.5" style="color:rgba(255,255,255,0.5)">Deskripsi</div>
          <div class="text-sm leading-relaxed" style="color:rgba(255,255,255,0.85)">{{ $ripAktif->deskripsi ?: '— belum diisi —' }}</div>
        </div>
      </div>
      @endif
    </div>
    @endif

    {{-- RIP Card Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($rips as $rip)
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden hover:shadow-md transition-shadow">
            <div class="px-5 py-4" style="background:linear-gradient(135deg,#f8faff,#edf2fb);border-bottom:1px solid #e2e8f0">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="font-bold text-sm leading-snug" style="color:#0E1F33">{{ $rip->nama }}</h3>
                            @if($rip->is_aktif)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold" style="background:#dcfce7;color:#15803d">AKTIF</span>
                            @endif
                        </div>
                        @if($rip->deskripsi)
                        <p class="text-xs mt-0.5 line-clamp-1" style="color:#5B6B7E">{{ $rip->deskripsi }}</p>
                        @endif
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold flex-shrink-0" style="background:#dbeafe;color:#1d4ed8">
                        {{ $rip->tahun_awal }}–{{ $rip->tahun_akhir }}
                    </span>
                </div>
            </div>
            <div class="px-5 py-3 flex items-center gap-4" style="border-bottom:1px solid #f1f5f9">
                <div class="flex-1">
                    <p class="text-xs font-semibold" style="color:#8594A6">Unit Kerja</p>
                    <p class="text-sm font-semibold mt-0.5" style="color:#0E1F33">{{ $rip->unitKerja?->nama_unit ?? '—' }}</p>
                </div>
                @if ($rip->visiMisiPeriode)
                <div class="flex-1 border-l border-slate-100 pl-4">
                    <p class="text-xs font-semibold" style="color:#8594A6">Visi Misi</p>
                    <p class="text-sm font-semibold mt-0.5" style="color:#0E1F33">{{ $rip->visiMisiPeriode->nama }}</p>
                </div>
                @endif
                <div class="border-l border-slate-100 pl-4 text-center">
                    <p class="text-xs font-semibold" style="color:#8594A6">Renstra</p>
                    <p class="text-xl font-bold mt-0.5" style="color:#2451a8">{{ $rip->renstras_count }}</p>
                </div>
            </div>
            <div class="px-5 py-3 flex items-center justify-between">
                <a href="{{ route('perencanaan.rip.show', $rip) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold"
                    style="color:#2451a8;background:#eaf0f7"
                    onmouseover="this.style.background='#dce8ff'"
                    onmouseout="this.style.background='#eaf0f7'">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    Lihat Detail
                </a>
                @can('rip.manage')
                <div class="flex items-center gap-1">
                    @unless($rip->is_aktif)
                    <button wire:click="setActive({{ $rip->id }})"
                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap" style="color:#2451a8;background:#eaf0f7"
                        onmouseover="this.style.background='#dce8ff'" onmouseout="this.style.background='#eaf0f7'">
                        Jadikan Aktif
                    </button>
                    @endunless
                    <button wire:click="openEdit({{ $rip->id }})"
                        class="p-1.5 rounded-lg transition-colors text-slate-400 hover:text-blue-600 hover:bg-blue-50" title="Edit">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </button>
                    <button wire:click="confirmDelete({{ $rip->id }})"
                        class="p-1.5 rounded-lg transition-colors text-slate-400 hover:text-red-600 hover:bg-red-50" title="Hapus">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
                @endcan
            </div>
        </div>
        @empty
        <div class="col-span-2 flex flex-col items-center justify-center py-20 rounded-xl border border-dashed border-slate-300" style="background:#f8faff">
            <svg class="w-14 h-14 mb-4" style="color:#c7d7f5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <p class="text-base font-semibold mb-1" style="color:#0E1F33">Belum ada data RIP</p>
            <p class="text-sm" style="color:#5B6B7E">Klik "Tambah RIP" untuk membuat rencana induk pertama.</p>
        </div>
        @endforelse
    </div>

    {{-- Create/Edit Modal --}}
    <div x-data x-show="$wire.showModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-xl max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10">
                <h3 class="font-semibold text-slate-800">{{ $editingId ? 'Edit RIP' : 'Tambah RIP' }}</h3>
                <button @click="$wire.showModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama RIP <span class="text-red-500">*</span></label>
                    <input wire:model="nama" type="text" placeholder="cth. RIP Universitas Islam Tazkia 2025-2045"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('nama') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    @error('nama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Awal <span class="text-red-500">*</span></label>
                        <input wire:model="tahun_awal" type="number" min="2000" max="2100" placeholder="2025"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('tahun_awal') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        @error('tahun_awal') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Akhir <span class="text-red-500">*</span></label>
                        <input wire:model="tahun_akhir" type="number" min="2000" max="2100" placeholder="2045"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('tahun_akhir') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        @error('tahun_akhir') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Kerja <span class="text-red-500">*</span></label>
                    <select wire:model="unit_kerja_id"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('unit_kerja_id') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        <option value="">-- Pilih Unit Kerja --</option>
                        @foreach($unitKerjas as $uk)
                        <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                        @endforeach
                    </select>
                    @error('unit_kerja_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Periode Visi Misi</label>
                    <select wire:model="visi_misi_periode_id"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        <option value="">-- Tidak dikaitkan --</option>
                        @foreach($periodes as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }} ({{ $p->tahun_awal }}–{{ $p->tahun_akhir }}){{ $p->is_active ? ' ★' : '' }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-400">Kaitkan RIP ini dengan periode Visi Misi yang menjadi dasar penyusunannya.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
                    <textarea wire:model="deskripsi" rows="3" placeholder="Deskripsi singkat tentang RIP..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none resize-y"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Target Strategis</label>
                    <textarea wire:model="target_strategis" rows="4" placeholder="Tuliskan target-target strategis..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none resize-y"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''"></textarea>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showModal = false"
                        class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-5 py-2 text-sm font-semibold text-white rounded-lg"
                        style="background-color:#2451a8"
                        onmouseover="this.style.backgroundColor='#1d4492'"
                        onmouseout="this.style.backgroundColor='#2451a8'"
                        wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">Simpan</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete Confirmation Modal --}}
    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus RIP?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">
                "<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus permanen.
            </p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false"
                    class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete"
                    class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
