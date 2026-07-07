<div class="w-full">
    @section('title', 'Dashboard')

    {{-- Header --}}
    <div class="mb-6">
        <div class="mb-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold" style="background:#EEF2F9;color:#1A4F8A;border:1px solid #D7E3FA;">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                {{ auth()->user()->roleLabel() }}
            </span>
        </div>
        <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
            <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
            Beranda
        </span>
        <h1 class="mt-1.5 text-3xl font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
            Selamat datang, <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">{{ \Illuminate\Support\Str::of(auth()->user()->nama_lengkap)->explode(' ')->first() }}</span>
        </h1>
        <p class="text-sm mt-1" style="color:#5B6B7E;">Ringkasan tugas penjaminan mutu yang menjadi tanggung jawab Anda.</p>
    </div>

    {{-- Kartu info --}}
    <div class="grid grid-cols-3 gap-3.5 mb-6 max-w-2xl">
        @foreach([
            ['label' => 'Tugas RTL Saya', 'val' => $stats['rtl_total'],   'c' => '#1A4F8A', 'sub' => 'sebagai PIC'],
            ['label' => 'Belum Selesai',  'val' => $stats['rtl_open'],    'c' => '#F47920', 'sub' => 'perlu ditindak'],
            ['label' => 'Overdue',         'val' => $stats['rtl_overdue'], 'c' => '#dc2626', 'sub' => 'lewat target'],
        ] as $st)
        <div class="bg-white rounded-xl p-4 relative overflow-hidden" style="border:1px solid #E4E2DB;">
            <span class="absolute top-0 left-0 h-0.5 w-8" style="background:{{ $st['c'] }};"></span>
            <span class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">{{ $st['label'] }}</span>
            <div class="text-[26px] font-semibold leading-none mt-1.5 font-mono" style="color:#0E1F33;letter-spacing:-.02em;">{{ $st['val'] }}</div>
            <div class="text-[11px] mt-1.5" style="color:#8594A6;">{{ $st['sub'] }}</div>
        </div>
        @endforeach
    </div>

    {{-- Tugas RTL saya --}}
    <div class="bg-white rounded-xl overflow-hidden max-w-3xl" style="border:1px solid #E4E2DB;">
        <div class="px-5 py-4 flex items-center justify-between" style="border-bottom:1px solid #EEECE4;">
            <h3 class="text-sm font-semibold text-slate-700">Tindak Lanjut (RTL) yang Jadi Tanggung Jawab Saya</h3>
            <a href="{{ route('ami.temuan.index') }}" class="text-xs font-semibold" style="color:#2451a8;">Lihat semua →</a>
        </div>
        <div class="divide-y" style="border-color:#EEECE4;">
            @forelse($rtlSaya->take(8) as $r)
            <div class="flex items-center justify-between gap-3 px-5 py-3">
                <div class="min-w-0">
                    <div class="text-sm text-slate-700 truncate">{{ \Illuminate\Support\Str::limit($r->rencana_tindak_lanjut, 60) }}</div>
                    <div class="text-xs text-slate-400 truncate">
                        {{ $r->temuan?->kode_temuan ?? '' }} · {{ $r->temuan?->jadwal?->auditiUnit?->nama_unit ?? '' }} ·
                        <span class="{{ $r->isOverdue() ? 'text-red-600 font-semibold' : '' }}">Target {{ $r->target_selesai?->translatedFormat('d M Y') ?? '-' }}@if($r->isOverdue()) (overdue)@endif</span>
                    </div>
                </div>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold flex-shrink-0" style="background:{{ $r->statusColor()[1] }};color:{{ $r->statusColor()[2] }};">{{ $r->statusLabel() }}</span>
            </div>
            @empty
            <div class="px-5 py-10 text-center">
                <p class="text-sm text-slate-400">Tidak ada tugas RTL untuk Anda saat ini. 🎉</p>
            </div>
            @endforelse
        </div>
    </div>
</div>
