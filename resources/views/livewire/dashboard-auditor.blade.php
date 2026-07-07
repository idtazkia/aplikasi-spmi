<div class="w-full">
    @section('title', 'Dashboard Auditor')

    {{-- Header --}}
    <div class="mb-6">
        <div class="mb-2 flex items-center gap-2 flex-wrap">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold" style="background:#EEF2F9;color:#1A4F8A;border:1px solid #D7E3FA;">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                {{ auth()->user()->roleLabel() }}
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold" style="background:#fff4ec;color:#c2410c;border:1px solid #fed7aa;">Mode Auditor</span>
        </div>
        <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
            <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
            Audit Mutu Internal
        </span>
        <h1 class="mt-1.5 text-3xl font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
            Dashboard <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Auditor</span>
        </h1>
        <p class="text-sm mt-1" style="color:#5B6B7E;">
            Tugas audit Anda{{ $periodeAktif ? ' · Periode '.$periodeAktif->nama : ' · belum ada periode aktif' }}.
        </p>
    </div>

    {{-- Kartu info --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-6">
        @foreach([
            ['label' => 'Jadwal Audit Saya', 'val' => $stats['jadwal'],          'c' => '#1A4F8A', 'sub' => 'ditugaskan'],
            ['label' => 'Checklist Belum',   'val' => $stats['checklist_belum'], 'c' => '#F47920', 'sub' => 'perlu dinilai'],
            ['label' => 'Temuan Saya',        'val' => $stats['temuan'],          'c' => '#2B8759', 'sub' => 'dibuat'],
            ['label' => 'Temuan Overdue',     'val' => $stats['temuan_overdue'],  'c' => '#dc2626', 'sub' => 'lewat deadline'],
        ] as $st)
        <div class="bg-white rounded-xl p-4 relative overflow-hidden" style="border:1px solid #E4E2DB;">
            <span class="absolute top-0 left-0 h-0.5 w-8" style="background:{{ $st['c'] }};"></span>
            <span class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">{{ $st['label'] }}</span>
            <div class="text-[26px] font-semibold leading-none mt-1.5 font-mono" style="color:#0E1F33;letter-spacing:-.02em;">{{ $st['val'] }}</div>
            <div class="text-[11px] mt-1.5" style="color:#8594A6;">{{ $st['sub'] }}</div>
        </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Jadwal audit saya --}}
        <div class="bg-white rounded-xl overflow-hidden" style="border:1px solid #E4E2DB;">
            <div class="px-5 py-4 flex items-center justify-between" style="border-bottom:1px solid #EEECE4;">
                <h3 class="text-sm font-semibold text-slate-700">Jadwal Audit Ditugaskan</h3>
                <a href="{{ route('ami.jadwal.index') }}" class="text-xs font-semibold" style="color:#2451a8;">Semua jadwal →</a>
            </div>
            <div class="divide-y" style="--tw-divide-opacity:1; border-color:#EEECE4;">
                @forelse($jadwals->take(6) as $j)
                <a href="{{ route('ami.pelaksanaan.show', $j) }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50">
                    <div class="min-w-0">
                        <div class="text-sm font-medium text-slate-800 truncate">{{ $j->auditiUnit?->nama_unit ?? '—' }}</div>
                        <div class="text-xs text-slate-400">{{ $j->tanggal_pelaksanaan?->translatedFormat('d M Y') ?? '-' }} · {{ ucfirst($j->tahap ?? '') }}</div>
                    </div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold flex-shrink-0" style="background:#edf2fb;color:#2451a8;">{{ $j->statusLabel() }}</span>
                </a>
                @empty
                <p class="px-5 py-8 text-center text-sm text-slate-400">Belum ada jadwal audit ditugaskan kepada Anda.</p>
                @endforelse
            </div>
        </div>

        {{-- Temuan saya --}}
        <div class="bg-white rounded-xl overflow-hidden" style="border:1px solid #E4E2DB;">
            <div class="px-5 py-4 flex items-center justify-between" style="border-bottom:1px solid #EEECE4;">
                <h3 class="text-sm font-semibold text-slate-700">Temuan yang Saya Buat</h3>
                <a href="{{ route('ami.temuan.index') }}" class="text-xs font-semibold" style="color:#2451a8;">Semua temuan →</a>
            </div>
            <div class="divide-y" style="border-color:#EEECE4;">
                @forelse($temuanSaya->take(6) as $t)
                <a href="{{ route('ami.temuan.show', $t) }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50">
                    <div class="min-w-0">
                        <div class="text-sm font-medium text-slate-800 truncate">
                            <span class="font-mono text-xs text-slate-500">{{ $t->kode_temuan }}</span> · {{ $t->jadwal?->auditiUnit?->nama_unit ?? '—' }}
                        </div>
                        <div class="text-xs text-slate-400 truncate">{{ \Illuminate\Support\Str::limit($t->deskripsi_temuan, 50) }}</div>
                    </div>
                    @if($t->isOverdueClosing())
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold flex-shrink-0" style="background:#fee2e2;color:#b91c1c;">Overdue</span>
                    @else
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold flex-shrink-0" style="background:#f1f5f9;color:#64748b;">{{ ucfirst(str_replace('_',' ',$t->status_tindak_lanjut)) }}</span>
                    @endif
                </a>
                @empty
                <p class="px-5 py-8 text-center text-sm text-slate-400">Anda belum membuat temuan.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
