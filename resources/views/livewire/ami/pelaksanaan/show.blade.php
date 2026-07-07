<div>
    @php
        $bisaJalankan = auth()->user()->canConductAmi($jadwal);
        $bisaFinalisasi = auth()->user()->canFinalizeAmi($jadwal);
    @endphp
    @section('title', 'Pelaksanaan Audit')
    @unless($bisaJalankan)
    <div class="mb-4 flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm" style="background:#fff7ed;border:1px solid #fed7aa;color:#9a3412">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
        Mode pengawasan (read-only). Anda belum ditugaskan sebagai auditor pada jadwal ini, jadi tidak bisa mengisi/menilai.
    </div>
    @endunless
    @section('breadcrumb')
        <span class="text-slate-400">AMI</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('ami.jadwal.index') }}" class="text-slate-400 hover:text-slate-600">Jadwal</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Pelaksanaan</span>
    @endsection

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    <div class="mb-4 flex items-center justify-between gap-3 flex-wrap">
        <a href="{{ route('ami.jadwal.index', ['periode' => $jadwal->ami_periode_id]) }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Jadwal
        </a>
        <div class="inline-flex items-center gap-1.5">
            <span class="text-xs font-medium text-slate-400">Cetak Formulir:</span>
            <a href="{{ route('ami.form.surat-tugas', $jadwal) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold" style="background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0" title="Surat Tugas / Pemberitahuan Pelaksanaan Audit">Surat Tugas</a>
            <a href="{{ route('ami.form.rencana', $jadwal) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5" title="FM-AMI/01 Rencana Audit">FM-01 Rencana</a>
            <a href="{{ route('ami.form.checklist', $jadwal) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5" title="FM-AMI/02 Checklist Audit">FM-02 Checklist</a>
            <a href="{{ route('ami.form.daftar-hadir', $jadwal) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5" title="FM-AMI/05 Daftar Hadir">FM-05 Daftar Hadir</a>
            <a href="{{ route('ami.form.ptk-jadwal', $jadwal) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold" style="background:#fef2f2;color:#b91c1c;border:1px solid #fecaca" title="FM-AMI/03 PTK semua temuan jadwal ini">FM-03 PTK (semua temuan)</a>
        </div>
    </div>

    {{-- Hero --}}
    <div class="rounded-xl mb-5 p-5 text-white" style="background:linear-gradient(135deg,#0E1F33 0%,#1a3670 60%,#2451a8 100%)">
        <div class="flex flex-wrap items-center gap-2 mb-2">
            @php
                $sc = match($jadwal->status) {
                    'terjadwal'   => ['bg' => 'rgba(219,234,254,0.25)', 'color' => '#93c5fd', 'label' => 'Terjadwal'],
                    'berlangsung' => ['bg' => 'rgba(254,237,213,0.25)', 'color' => '#fdba74', 'label' => 'Berlangsung'],
                    'selesai'     => ['bg' => 'rgba(220,252,231,0.2)', 'color' => '#86efac', 'label' => 'Selesai'],
                    default       => ['bg' => 'rgba(241,245,249,0.2)', 'color' => '#cbd5e1', 'label' => ucfirst($jadwal->status)],
                };
            @endphp
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border" style="background:{{ $sc['bg'] }};color:{{ $sc['color'] }};border-color:rgba(255,255,255,0.2)">{{ $sc['label'] }}</span>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs bg-white/10 text-blue-100 border border-white/20">
                {{ $jadwal->tanggal_pelaksanaan?->translatedFormat('d F Y') }}
                @if($jadwal->jam_mulai) · {{ substr($jadwal->jam_mulai, 0, 5) }}@if($jadwal->jam_selesai) – {{ substr($jadwal->jam_selesai, 0, 5) }}@endif @endif
            </span>
        </div>
        <h2 class="text-xl font-bold leading-tight text-white">{{ $jadwal->auditiUnit?->nama_unit }}</h2>
        <p class="text-sm text-blue-200 mt-1">{{ $jadwal->periode?->nama }}</p>
        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-blue-200">
            @php $pimpinanAuditi = $jadwal->auditiUnit?->pimpinan(); @endphp
            <span class="flex items-center gap-1" title="Pimpinan unit auditi">
                <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-2a4 4 0 014-4h4a4 4 0 014 4v2M7 7a4 4 0 108 0 4 4 0 00-8 0zm10 14v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                Pimpinan Auditi: {{ $pimpinanAuditi?->nama_lengkap ?? 'belum ditetapkan' }}
            </span>
            @if($jadwal->leadAuditor)
            <span class="flex items-center gap-1">
                <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                Lead: {{ $jadwal->leadAuditor->user?->nama_lengkap }}
            </span>
            @endif
            @if($jadwal->ruangan)
            <span class="flex items-center gap-1">
                <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                {{ $jadwal->ruangan }}
            </span>
            @endif
            <span class="flex items-center gap-1">
                <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                {{ $scopeStandars->count() }} standar scope
            </span>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 mb-5">
        @foreach([
            ['Total Checklist', $stats['total'],          '#2451a8'],
            ['Memenuhi',        $stats['memenuhi'],        '#16a34a'],
            ['Melampaui',       $stats['melampaui'],       '#0d9488'],
            ['Belum Memenuhi',  $stats['belum_memenuhi'],  '#f07820'],
            ['Menyimpang',      $stats['menyimpang'],      '#dc2626'],
            ['Belum Dinilai',   $stats['belum'],           '#94a3b8'],
        ] as $st)
        <div class="bg-white rounded-xl border border-slate-200 p-4 relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1 rounded-t-xl" style="background:{{ $st[2] }}"></div>
            <p class="text-xs font-medium text-slate-500 mb-1">{{ $st[0] }}</p>
            <p class="text-2xl font-bold" style="color:#0E1F33">{{ $st[1] }}</p>
        </div>
        @endforeach
    </div>

    {{-- Absensi & Dokumentasi (menyatu dengan pelaksanaan audit) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5">
        {{-- Absensi --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#f8fafc">
                <h3 class="text-sm font-bold text-slate-700">Absensi Pelaksanaan Audit <span class="text-slate-400 font-medium">({{ collect($pesertaList)->where('user_id','!=',null)->count() }})</span></h3>
                @if($bisaJalankan)
                <button wire:click="addPeserta" type="button" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold text-white" style="background:#2451a8">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah
                </button>
                @endif
            </div>
            <div class="p-4 space-y-2">
                @forelse($pesertaList as $idx => $p)
                <div class="flex items-center gap-2" wire:key="abs-{{ $idx }}">
                    @if($bisaJalankan)
                    <select wire:model="pesertaList.{{ $idx }}.user_id" class="flex-1 min-w-0 px-2.5 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                        <option value="">— Pilih nama —</option>
                        @foreach($daftarUser as $du)<option value="{{ $du->id }}">{{ $du->nama_lengkap }}</option>@endforeach
                    </select>
                    <input wire:model="pesertaList.{{ $idx }}.jabatan" type="text" placeholder="Jabatan" class="w-28 px-2.5 py-2 border border-slate-300 rounded-lg text-sm">
                    <select wire:model="pesertaList.{{ $idx }}.pihak" class="w-24 px-2 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                        <option value="auditor">Auditor</option>
                        <option value="auditi">Auditi</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                    <button wire:click="removePeserta({{ $idx }})" type="button" class="p-1.5 text-slate-400 hover:text-red-500 hover:bg-red-50 rounded">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                    @else
                    <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-50 border border-slate-200 text-xs">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[9px] font-bold text-white" style="background:{{ ($p['pihak'] ?? '') === 'auditor' ? '#2451a8' : '#f07820' }}">{{ strtoupper(substr($p['nama'] ?? '?',0,1)) }}</span>
                        <span class="font-medium text-slate-700">{{ $p['nama'] ?? '' }}</span>
                        <span class="text-slate-400">{{ $p['jabatan'] ?? '' }}</span>
                    </div>
                    @endif
                </div>
                @empty
                <p class="text-xs text-slate-400 py-4 text-center">Belum ada peserta.</p>
                @endforelse

                @if($bisaJalankan)
                <div class="pt-2 flex items-center justify-between">
                    <p class="text-[11px] text-slate-400">Nama dipilih dari pengguna terdaftar.</p>
                    <button wire:click="saveAbsensi" type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-white text-sm font-semibold" style="background:#16a34a">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Simpan Absensi
                    </button>
                </div>
                @endif
            </div>
        </div>

        {{-- Dokumentasi Foto --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#f8fafc">
                <h3 class="text-sm font-bold text-slate-700">Dokumentasi Foto <span class="text-slate-400 font-medium">({{ $dokumentasiFotos->count() }})</span></h3>
            </div>
            <div class="p-4">
                @if($bisaJalankan)
                <label class="flex flex-col items-center justify-center gap-1.5 mb-3 px-4 py-5 rounded-xl border-2 border-dashed border-slate-300 cursor-pointer hover:bg-slate-50 hover:border-blue-300 transition">
                    <svg class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span class="text-xs font-semibold text-slate-600">Pilih foto (bisa beberapa sekaligus)</span>
                    <span class="text-[11px] text-slate-400">Otomatis terunggah · maks 10MB/foto · bisa menambah berkali-kali</span>
                    <input type="file" wire:model="fotoUploads" multiple accept="image/*" class="hidden">
                </label>
                <div wire:loading wire:target="fotoUploads" class="flex items-center gap-2 text-xs text-blue-600 mb-2">
                    <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                    Mengunggah foto…
                </div>
                @error('fotoUploads.*')<p class="text-xs text-red-500 mb-2">{{ $message }}</p>@enderror
                @endif

                @if($dokumentasiFotos->count())
                <div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
                    @foreach($dokumentasiFotos as $foto)
                    <div class="rounded-lg overflow-hidden border border-slate-200 bg-white" wire:key="foto-{{ $foto->id }}">
                        <a href="{{ asset('storage/'.$foto->file_path) }}" target="_blank" rel="noopener" class="block aspect-square overflow-hidden">
                            <img src="{{ asset('storage/'.$foto->file_path) }}" alt="Dokumentasi" class="w-full h-full object-cover">
                        </a>
                        @if($bisaJalankan)
                        <button wire:click="deleteFoto({{ $foto->id }})" wire:confirm="Hapus foto dokumentasi ini?"
                                wire:loading.attr="disabled" wire:target="deleteFoto({{ $foto->id }})"
                                class="w-full flex items-center justify-center gap-1.5 px-2 py-1.5 text-xs font-semibold text-red-600 border-t border-slate-100 hover:bg-red-50 transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            Hapus
                        </button>
                        @endif
                    </div>
                    @endforeach
                </div>
                @else
                <p class="text-xs text-slate-400 py-4 text-center">Belum ada foto dokumentasi.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Opening/Closing dihilangkan: absensi & dokumentasi kini menyatu dengan pelaksanaan audit di atas. --}}
    @if(false)
    @php
        $jenisKey = 'opening';
        $logs = collect();
        $tabColor = '#2451a8';
    @endphp
    <div class="flex items-center justify-between mb-3">
        <p class="text-sm text-slate-500">
            @if($activeTab === 'opening') Pembukaan audit: konfirmasi scope, jadwal, dan tim auditor.
            @else Penutupan audit: penyampaian temuan, kesimpulan, dan RTL. @endif
        </p>
        @if($bisaJalankan)
        <a href="{{ route('ami.pelaksanaan.visit.create', ['jadwal' => $jadwal->id, 'jenis' => $jenisKey]) }}"
            class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#f07820">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Catatan
        </a>
        @endif
    </div>
    <div class="space-y-3">
        @forelse($logs as $v)
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid {{ $tabColor }}">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#f8fafc">
                <div>
                    <p class="font-semibold text-sm text-slate-800">{{ $v->jenisLabel() }}</p>
                    <p class="text-xs text-slate-500">{{ $v->tanggal_jam?->translatedFormat('d F Y · H:i') }}</p>
                </div>
                <div class="flex items-center gap-1">
                    @if($bisaJalankan)
                    <a href="{{ route('ami.pelaksanaan.visit.edit', ['jadwal' => $jadwal->id, 'visit' => $v->id]) }}" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Edit">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </a>
                    @endif
                    @if($bisaFinalisasi)
                    <button wire:click="deleteVisit({{ $v->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50" title="Hapus">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                    @endif
                </div>
            </div>
            <div class="px-5 py-4">
                @if(!empty($v->peserta))
                <div class="mb-3">
                    <h4 class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-2">Peserta ({{ count($v->peserta) }})</h4>
                    <div class="flex flex-wrap gap-2">
                        @foreach($v->peserta as $p)
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-50 border border-slate-200">
                            <div class="w-5 h-5 rounded-full flex items-center justify-center text-[9px] font-bold text-white" style="background:{{ $p['pihak'] === 'auditor' ? '#2451a8' : '#f07820' }}">
                                {{ strtoupper(substr($p['nama'] ?? '?', 0, 1)) }}
                            </div>
                            <div class="text-xs">
                                <p class="font-medium text-slate-700">{{ $p['nama'] ?? '' }}</p>
                                <p class="text-slate-400">{{ $p['jabatan'] ?? '' }}</p>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
                @if($v->notulen)
                <h4 class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-2">Notulen</h4>
                <div class="prose prose-sm max-w-none text-slate-700">{!! $v->notulen !!}</div>
                @endif
                @if($v->pencatat)
                <p class="text-xs text-slate-400 mt-3">Dicatat oleh: {{ $v->pencatat->nama_lengkap }}</p>
                @endif
            </div>
        </div>
        @empty
        <div class="bg-white rounded-xl border border-dashed border-slate-300 py-10 text-center">
            <p class="text-sm text-slate-400 mb-2">Belum ada catatan {{ $tabs[$activeTab] }}.</p>
            @if($bisaJalankan)
            <a href="{{ route('ami.pelaksanaan.visit.create', ['jadwal' => $jadwal->id, 'jenis' => $jenisKey]) }}" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Catatan
            </a>
            @endif
        </div>
        @endforelse
    </div>
    @endif

    {{-- Tab: Checklist --}}
    @if($activeTab === 'checklist')
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-5">
        {{-- Sidebar: standar scope --}}
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden sticky top-4">
                <div class="px-4 py-3 border-b border-slate-100" style="background:#f8fafc">
                    <h3 class="text-xs font-bold tracking-widest uppercase text-slate-500">Scope Standar</h3>
                </div>
                <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto">
                    @forelse($scopeStandars as $s)
                    @php
                        $count = $checklistsByStandarCount[$s->id] ?? null;
                        $total = $count?->total ?? 0;
                        $dinilai = $count?->dinilai ?? 0;
                        $pct = $total > 0 ? round($dinilai / $total * 100) : 0;
                        $isActive = $activeStandarId === $s->id;
                    @endphp
                    <button wire:click="setStandar({{ $s->id }})"
                        class="w-full text-left px-4 py-3 transition-colors {{ $isActive ? '' : 'hover:bg-slate-50' }}"
                        style="{{ $isActive ? 'background:#edf2fb;border-left:3px solid #2451a8' : '' }}">
                        <p class="text-xs font-mono text-slate-500">{{ $s->kode }}</p>
                        <p class="text-sm font-semibold leading-tight mt-0.5" style="color:{{ $isActive ? '#2451a8' : '#0E1F33' }}">{{ Str::limit($s->nama, 50) }}</p>
                        @if($total > 0)
                        <div class="mt-2 flex items-center gap-2">
                            <div class="flex-1 h-1.5 rounded-full bg-slate-100">
                                <div class="h-1.5 rounded-full" style="width:{{ $pct }}%;background:{{ $pct >= 80 ? '#16a34a' : ($pct >= 40 ? '#2451a8' : '#f07820') }}"></div>
                            </div>
                            <span class="text-[10px] text-slate-500 font-medium">{{ $dinilai }}/{{ $total }}</span>
                        </div>
                        @else
                        <p class="text-[10px] text-slate-400 mt-1">Belum ada checklist</p>
                        @endif
                    </button>
                    @empty
                    <div class="p-4 text-center text-xs text-slate-400">Belum ada standar di scope jadwal ini.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Main checklist --}}
        <div class="lg:col-span-3">
            @if($activeStandar)
            {{-- ── Panel review MONEV (evaluasi diri unit auditi) — bahan desk evaluation auditor ── --}}
            <div class="bg-white rounded-xl border overflow-hidden mb-4" style="border-color:#dbe7f5">
                <div class="px-5 py-3 flex items-center justify-between gap-3" style="background:#f0f6ff;border-bottom:1px solid #dbe7f5">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4" style="color:#1A4F8A" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <h3 class="text-sm font-bold" style="color:#1A4F8A">Hasil MONEV / Evaluasi Diri Unit</h3>
                        <span class="text-xs text-slate-500">— capaian yang dilaporkan auditi (bahan review auditor)</span>
                    </div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold" style="background:#dbe7f5;color:#1A4F8A">{{ $monevCapaian->count() }} indikator</span>
                </div>
                @if($monevCapaian->isEmpty())
                <div class="px-5 py-4 text-sm text-slate-500 italic">
                    Unit belum melaporkan MONEV (capaian) untuk standar ini. Auditor menelaah langsung melalui wawancara &amp; bukti lapangan.
                </div>
                @else
                <div class="divide-y divide-slate-100">
                    @foreach($monevCapaian as $m)
                    @php $mc = $m->statusColor(); @endphp
                    <div class="px-5 py-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-slate-800">{{ $m->indikator }}</p>
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-1 text-xs text-slate-500">
                                    @if($m->sasaranMutu)<span>Sasaran: {{ $m->sasaranMutu->judul ?? '-' }}</span>@endif
                                    @if($m->jenis_capaian === 'dokumen')
                                    <span>Jenis: <strong class="text-slate-700">Dokumen</strong></span>
                                    @elseif($m->jenis_capaian === 'huruf')
                                    <span>Target: <strong class="text-slate-700">{{ $m->targetTampil() }}</strong></span>
                                    <span>Capaian: <strong style="color:{{ $mc[0] }}">{{ $m->capaianTampil() }}</strong></span>
                                    @else
                                    <span>Target: <strong class="text-slate-700">{{ rtrim(rtrim(number_format($m->target, 2, ',', '.'), '0'), ',') }} {{ $m->satuan }}</strong></span>
                                    <span>Capaian: <strong style="color:{{ $mc[0] }}">{{ rtrim(rtrim(number_format($m->capaian, 2, ',', '.'), '0'), ',') }} {{ $m->satuan }}</strong></span>
                                    @if($m->persen_capaian !== null)<span>({{ rtrim(rtrim(number_format($m->persen_capaian, 1, ',', '.'), '0'), ',') }}%)</span>@endif
                                    @endif
                                    @if($m->tanggal_monev)<span>· {{ $m->tanggal_monev->format('d M Y') }}</span>@endif
                                    @if($m->periode)<span>· {{ $m->periode->nama }}</span>@endif
                                </div>
                                @if($m->analisis || $m->kendala || $m->rencana_perbaikan)
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-2 mt-2">
                                    @if($m->analisis)<div class="bg-slate-50 rounded p-2"><p class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Analisis</p><p class="text-xs text-slate-600 mt-0.5">{{ $m->analisis }}</p></div>@endif
                                    @if($m->kendala)<div class="bg-orange-50 rounded p-2 border border-orange-100"><p class="text-[9px] font-bold uppercase tracking-wider" style="color:#c2410c">Kendala</p><p class="text-xs mt-0.5" style="color:#9a3412">{{ $m->kendala }}</p></div>@endif
                                    @if($m->rencana_perbaikan)<div class="bg-blue-50 rounded p-2 border border-blue-100"><p class="text-[9px] font-bold uppercase tracking-wider" style="color:#1d4ed8">Rencana Perbaikan</p><p class="text-xs mt-0.5" style="color:#1e40af">{{ $m->rencana_perbaikan }}</p></div>@endif
                                </div>
                                @endif
                            </div>
                            <div class="flex flex-col items-end gap-1.5 flex-shrink-0">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold" style="background:{{ $mc[1] }};color:{{ $mc[2] }}">{{ $m->statusLabel() }}</span>
                                @if($m->buktiDokumen)
                                <a href="{{ $m->buktiDokumen->fileUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:underline" title="Bukti capaian dari MONEV">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                    Bukti Capaian
                                </a>
                                @else
                                <span class="text-[11px] text-slate-400 italic">tanpa bukti</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100" style="background:#f8fafc">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-mono text-slate-500">{{ $activeStandar->kode }}</p>
                            <h3 class="text-base font-bold text-slate-800">{{ $activeStandar->nama }}</h3>
                            @if($activeStandar->pernyataan_standar)
                            <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ Str::limit($activeStandar->pernyataan_standar, 200) }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            @if($bisaJalankan)
                            @if($activeStandar->indikators->count() > 0)
                            <button wire:click="generateChecklistFromIndikator" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                Generate dari Indikator
                            </button>
                            @endif
                            <button wire:click="muatTemplateLingkup" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#ecfdf5;color:#15803d;border:1px solid #bbf7d0" title="Muat 69 butir Lingkup Audit dari Panduan AMI Tazkia 2025">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                                Template Lingkup AMI
                            </button>
                            <button wire:click="openChecklistCreate" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-white text-xs font-semibold" style="background:#f07820">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                Tambah Pertanyaan
                            </button>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($activeChecklists as $c)
                    @php $col = $c->statusColor(); @endphp
                    <div class="px-5 py-4">
                        <div class="flex items-start justify-between gap-3 mb-2">
                            <div class="flex items-start gap-3 flex-1 min-w-0">
                                <span class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0" style="background:{{ $col[0] }}">{{ $loop->iteration }}</span>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-slate-800">{{ $c->pertanyaan }}</p>
                                    @if($c->kriteria_pemenuhan)
                                    <p class="text-xs text-slate-500 mt-1"><strong>Kriteria:</strong> {{ $c->kriteria_pemenuhan }}</p>
                                    @endif
                                    @if($c->standarIndikator)
                                    <p class="text-xs text-slate-400 mt-1 font-mono">{{ $c->standarIndikator->kode }} · {{ $c->standarIndikator->nama }}</p>
                                    @endif
                                    @php $mv = $c->standar_indikator_id ? ($monevByIndikator[$c->standar_indikator_id] ?? null) : null; @endphp
                                    @if($mv)
                                    @php $mvc = $mv->statusColor(); @endphp
                                    <span class="inline-flex items-center gap-1.5 mt-1.5 px-2 py-0.5 rounded-md text-[11px] font-medium" style="background:{{ $mvc[1] }};color:{{ $mvc[2] }}" title="Capaian MONEV (evaluasi diri auditi) untuk indikator ini">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                        @if($mv->jenis_capaian === 'dokumen')
                                        MONEV (dokumen): {{ $mv->statusLabel() }}
                                        @elseif($mv->jenis_capaian === 'huruf')
                                        MONEV (huruf): capaian {{ $mv->capaianTampil() }} / target {{ $mv->targetTampil() }} · {{ $mv->statusLabel() }}
                                        @else
                                        MONEV: capaian {{ rtrim(rtrim(number_format($mv->capaian, 2, ',', '.'), '0'), ',') }} / target {{ rtrim(rtrim(number_format($mv->target, 2, ',', '.'), '0'), ',') }} {{ $mv->satuan }} · {{ $mv->statusLabel() }}
                                        @endif
                                    </span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold" style="background:{{ $col[1] }};color:{{ $col[2] }}">{{ $c->statusLabel() }}</span>
                            </div>
                        </div>
                        @if($c->jawaban_auditi || $c->temuan_auditor)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-3 ml-10">
                            @if($c->jawaban_auditi)
                            <div class="bg-slate-50 rounded-lg p-3">
                                <p class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-1">Jawaban Auditi</p>
                                <p class="text-sm text-slate-700">{{ $c->jawaban_auditi }}</p>
                            </div>
                            @endif
                            @if($c->temuan_auditor)
                            <div class="bg-orange-50 rounded-lg p-3 border border-orange-100">
                                <p class="text-[10px] font-bold tracking-widest uppercase mb-1" style="color:#c2410c">Temuan Auditor</p>
                                <p class="text-sm" style="color:#9a3412">{{ $c->temuan_auditor }}</p>
                            </div>
                            @endif
                        </div>
                        @endif
                        <div class="flex items-center justify-between mt-3 ml-10">
                            <div class="flex items-center gap-3 text-xs text-slate-500">
                                @if($c->buktiDokumen)
                                <a href="{{ route('dokumen.download', $c->buktiDokumen) }}" class="inline-flex items-center gap-1 hover:underline" style="color:#2451a8">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    Bukti
                                </a>
                                @endif
                                @if($c->penilai)
                                <span>Dinilai oleh: <strong class="text-slate-700">{{ $c->penilai->nama_lengkap }}</strong> · {{ $c->dinilai_at?->diffForHumans() }}</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-1">
                                @php($tmn = $temuanByChecklist[$c->id] ?? null)
                                @if(in_array($c->status_pemenuhan, ['menyimpang', 'belum_memenuhi'], true))
                                    @if($tmn)
                                    <a href="{{ route('ami.temuan.edit', $tmn) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-semibold" style="background:#fef2f2;color:#dc2626;border:1px solid #fecaca" title="Temuan terkait checklist ini (buka di tab baru)">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        {{ $tmn->kode_temuan }}
                                    </a>
                                    @elseif($bisaJalankan)
                                    <button wire:click="jadikanTemuan({{ $c->id }})" class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-semibold text-white" style="background:#dc2626" title="Buat temuan dari ketidaksesuaian ini">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Jadikan Temuan
                                    </button>
                                    @endif
                                @endif
                                @if($bisaJalankan)
                                <button wire:click="openAssess({{ $c->id }})" class="inline-flex items-center gap-1 px-3 py-1 rounded text-xs font-semibold" style="background:{{ $c->status_pemenuhan === 'belum_dinilai' ? '#f07820' : '#eff4ff' }};color:{{ $c->status_pemenuhan === 'belum_dinilai' ? '#fff' : '#2451a8' }}">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                    {{ $c->status_pemenuhan === 'belum_dinilai' ? 'Nilai' : 'Edit Penilaian' }}
                                </button>
                                <button wire:click="openChecklistEdit({{ $c->id }})" class="p-1.5 rounded text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Edit Pertanyaan">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                @endif
                                @if($bisaJalankan)
                                <button wire:click="deleteChecklist({{ $c->id }})" wire:confirm="Hapus butir checklist ini? Penilaian yang terkait juga akan hilang." class="p-1.5 rounded text-slate-500 hover:text-red-600 hover:bg-red-50" title="Hapus butir checklist">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                                @endif
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="p-8 text-center">
                        <p class="text-sm text-slate-400 mb-3">Belum ada pertanyaan checklist untuk standar ini.</p>
                        @if($bisaJalankan && $activeStandar->indikators->count() > 0)
                        <button wire:click="generateChecklistFromIndikator" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background:#2451a8">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            Generate dari {{ $activeStandar->indikators->count() }} Indikator
                        </button>
                        @endif
                    </div>
                    @endforelse
                </div>
            </div>
            @else
            <div class="bg-white rounded-xl border border-dashed border-slate-300 py-14 text-center">
                <p class="text-sm font-medium text-slate-500">Pilih standar di sidebar kiri</p>
            </div>
            @endif
        </div>
    </div>
    @endif

    {{-- ── Checklist Modal ── --}}
    <div x-data x-show="$wire.showChecklistModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showChecklistModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-xl" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">{{ $editingChecklistId ? 'Edit' : 'Tambah' }} Pertanyaan Checklist</h3>
                <button @click="$wire.showChecklistModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveChecklist" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Pertanyaan <span class="text-red-500">*</span></label>
                    <textarea wire:model="checklistPertanyaan" rows="3" placeholder="cth. Apakah dosen tetap telah memenuhi rasio minimum 1:30?"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none @error('checklistPertanyaan') border-red-400 @enderror"></textarea>
                    @error('checklistPertanyaan') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Kriteria Pemenuhan</label>
                    <textarea wire:model="checklistKriteria" rows="2" placeholder="Batasan / target yang harus dipenuhi..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showChecklistModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="saveChecklist">
                        <span wire:loading.remove wire:target="saveChecklist">Simpan</span>
                        <span wire:loading wire:target="saveChecklist">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Assess Modal ── --}}
    <div x-data x-show="$wire.showAssessModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showAssessModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-[92vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10">
                <h3 class="font-semibold text-slate-800">Penilaian Checklist</h3>
                <button @click="$wire.showAssessModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveAssess" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Status Pemenuhan <span class="text-red-500">*</span></label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach([
                            'memenuhi' => ['#16a34a', 'Memenuhi'],
                            'melampaui' => ['#0d9488', 'Melampaui'],
                            'belum_memenuhi' => ['#f07820', 'Belum Memenuhi'],
                            'menyimpang' => ['#dc2626', 'Menyimpang'],
                        ] as $val => $opt)
                        <label class="cursor-pointer">
                            <input type="radio" wire:model.live="assessStatus" value="{{ $val }}" class="sr-only peer">
                            <div class="px-3 py-2 rounded-lg border-2 text-center text-xs font-semibold transition-all"
                                style="border-color:{{ $assessStatus === $val ? $opt[0] : '#e2e8f0' }};background:{{ $assessStatus === $val ? $opt[0] : '#fff' }};color:{{ $assessStatus === $val ? '#fff' : '#64748b' }}">
                                {{ $opt[1] }}
                            </div>
                        </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Jawaban Auditi</label>
                    <textarea wire:model="assessJawaban" rows="3" placeholder="Penjelasan dari auditi atas pertanyaan ini..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Temuan / Catatan Auditor</label>
                    <textarea wire:model="assessTemuan" rows="3" placeholder="Hasil verifikasi auditor, catatan, atau temuan..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Bukti Pendukung (opsional)</label>
                    <input wire:model="assessBukti" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg"
                        class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 @error('assessBukti') border-red-400 @enderror">
                    @error('assessBukti') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="assessBukti" class="mt-1 text-xs text-blue-600">Mengunggah...</div>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showAssessModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="saveAssess,assessBukti">
                        <span wire:loading.remove wire:target="saveAssess">Simpan Penilaian</span>
                        <span wire:loading wire:target="saveAssess">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@script
<script>
    // Buka detail temuan di tab baru agar halaman audit tetap terbuka.
    $wire.on('open-tab', (e) => {
        const url = Array.isArray(e) ? e[0]?.url : e?.url;
        if (url) window.open(url, '_blank');
    });
</script>
@endscript
