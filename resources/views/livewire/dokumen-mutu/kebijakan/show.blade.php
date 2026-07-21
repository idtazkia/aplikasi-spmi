<div>
    @section('title', $kebijakan->judul)
    @section('breadcrumb')
        <span class="text-slate-400">Dokumen Mutu</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('dokumen-mutu.kebijakan.index') }}" class="text-slate-400 hover:text-slate-600">Kebijakan SPMI</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ Str::limit($kebijakan->judul, 40) }}</span>
    @endsection

    {{-- Flash --}}
    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    {{-- Back --}}
    <div class="mb-4">
        <a href="{{ route('dokumen-mutu.kebijakan.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar
        </a>
    </div>

    @php
        $statusMap = [
            'draft'    => ['bg' => 'rgba(241,245,249,0.2)', 'color' => '#cbd5e1', 'border' => 'rgba(203,213,225,0.4)', 'label' => 'Draft'],
            'review'   => ['bg' => 'rgba(254,243,199,0.2)', 'color' => '#fbbf24', 'border' => 'rgba(251,191,36,0.4)', 'label' => 'Review'],
            'approved' => ['bg' => 'rgba(220,252,231,0.2)', 'color' => '#86efac', 'border' => 'rgba(134,239,172,0.4)', 'label' => 'Disetujui'],
            'archived' => ['bg' => 'rgba(241,245,249,0.2)', 'color' => '#94a3b8', 'border' => 'rgba(148,163,184,0.4)', 'label' => 'Diarsipkan'],
        ];
        $s = $statusMap[$kebijakan->status] ?? $statusMap['draft'];
    @endphp

    {{-- Hero banner --}}
    <div class="rounded-xl mb-5 p-5 text-white" style="background:linear-gradient(135deg,#0E1F33 0%,#1a3670 60%,#2451a8 100%)">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border" style="background:{{ $s['bg'] }};color:{{ $s['color'] }};border-color:{{ $s['border'] }}">
                        {{ $s['label'] }}
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-mono font-medium bg-white/10 text-blue-100 border border-white/20">
                        v{{ $kebijakan->versi }}
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-mono text-blue-100 border border-white/20">
                        {{ $kebijakan->no_dokumen }}
                    </span>
                </div>
                <h2 class="text-xl font-bold leading-tight text-white">{{ $kebijakan->judul }}</h2>
                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-blue-200">
                    @if($kebijakan->unitKerja)
                    <span class="flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                        {{ $kebijakan->unitKerja->nama_unit }}
                    </span>
                    @endif
                    <span class="flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        Terbit: {{ $kebijakan->tanggal_terbit?->translatedFormat('d F Y') }}
                    </span>
                    <span class="flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3"/><circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="2"/></svg>
                        Berlaku mulai: {{ $kebijakan->tanggal_berlaku?->translatedFormat('d F Y') }}
                    </span>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-shrink-0">
                @if($kebijakan->document)
                <a href="{{ route('dokumen-mutu.dokumen.download', $kebijakan->document) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium border border-white/30 hover:bg-white/10 transition-colors text-white">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    SK PDF
                </a>
                @endif
                @php $bisaKelola = auth()->user()->canManageDokumenUnit($kebijakan->unit_kerja_id); @endphp                @if($bisaKelola && $kebijakan->status === 'draft')
                <button wire:click="submitForReview"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium border border-white/30 hover:bg-white/10 transition-colors text-white">
                    Ajukan Review
                </button>
                @endif
                @if($kebijakan->status === 'review' && auth()->user()->canApproveDokumen())
                <button wire:click="approve"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold text-white" style="background:#16a34a">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Setujui
                </button>
                @endif
                @if($bisaKelola)
                <a href="{{ route('dokumen-mutu.kebijakan.edit', $kebijakan) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold text-white" style="background:#f07820">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    Edit Isi
                </a>
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Main isi --}}
        <div class="lg:col-span-2 space-y-5">
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                <div class="px-5 py-3 border-b border-slate-100" style="background:#f8faff">
                    <h3 class="text-sm font-bold" style="color:#2451a8">Isi Kebijakan</h3>
                </div>
                <div class="px-5 py-4 prose prose-sm max-w-none text-slate-700" style="line-height:1.75">
                    {!! $kebijakan->isi !!}
                </div>
            </div>
        </div>

        {{-- Sidebar info --}}
        <div class="space-y-5">
            {{-- Rujukan Hukum --}}
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
                <div class="px-5 py-3 border-b border-slate-100" style="background:#fff4ec">
                    <h3 class="text-sm font-bold" style="color:#f07820">Rujukan Hukum</h3>
                </div>
                <div class="px-5 py-4">
                    @forelse($kebijakan->rujukan_hukum ?? [] as $r)
                    <div class="mb-3 last:mb-0 flex items-start gap-2.5">
                        <div class="w-5 h-5 rounded-md flex items-center justify-center text-[10px] font-bold text-white flex-shrink-0" style="background:#f07820">{{ $loop->iteration }}</div>
                        <div class="text-sm text-slate-700">
                            <p class="font-medium">{{ $r['nama'] ?? '' }}</p>
                            <p class="text-xs text-slate-500">{{ $r['no'] ?? '' }} @if(!empty($r['tahun'])) · {{ $r['tahun'] }} @endif</p>
                        </div>
                    </div>
                    @empty
                    <p class="text-sm text-slate-400 italic">Belum ada rujukan hukum.</p>
                    @endforelse
                </div>
            </div>

            {{-- Istilah & Definisi --}}
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                <div class="px-5 py-3 border-b border-slate-100" style="background:#edf2fb">
                    <h3 class="text-sm font-bold" style="color:#2451a8">Istilah &amp; Definisi</h3>
                </div>
                <div class="px-5 py-4">
                    @forelse($kebijakan->istilah_definisi ?? [] as $i)
                    <div class="mb-3 last:mb-0">
                        <p class="text-sm font-semibold text-slate-800">{{ $i['istilah'] ?? '' }}</p>
                        <p class="text-xs text-slate-600 mt-0.5">{{ $i['definisi'] ?? '' }}</p>
                    </div>
                    @empty
                    <p class="text-sm text-slate-400 italic">Belum ada istilah.</p>
                    @endforelse
                </div>
            </div>

            {{-- Audit info --}}
            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <h3 class="text-xs font-bold tracking-wider uppercase text-slate-400 mb-3">Informasi Dokumen</h3>
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between"><span class="text-slate-500">Dibuat oleh</span><span class="text-slate-700 font-medium">{{ $kebijakan->creator?->nama_lengkap ?? '-' }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Tanggal dibuat</span><span class="text-slate-700">{{ $kebijakan->created_at?->translatedFormat('d M Y') }}</span></div>
                    @if($kebijakan->approver)
                    <div class="flex justify-between"><span class="text-slate-500">Disetujui oleh</span><span class="text-slate-700 font-medium">{{ $kebijakan->approver->nama_lengkap }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Tanggal disetujui</span><span class="text-slate-700">{{ $kebijakan->approved_at?->translatedFormat('d M Y') }}</span></div>
                    @endif
                    <div class="flex justify-between"><span class="text-slate-500">Update terakhir</span><span class="text-slate-700">{{ $kebijakan->updated_at?->translatedFormat('d M Y, H:i') }}</span></div>
                </div>
            </div>
        </div>
    </div>

</div>
