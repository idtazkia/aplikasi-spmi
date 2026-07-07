<div class="w-full space-y-5">
    <div class="mb-1">
        <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
            <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
            Report Center
        </span>
        <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
            Generator <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Laporan</span>
        </h1>
        <p class="text-sm mt-1" style="color:#5B6B7E;">Unduh laporan resmi Monev, AMI, IKM, Tracer, LED &amp; LKPS dalam format PDF atau Excel.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- MONEV --}}
        <div class="bg-white rounded-xl p-5 shadow-sm" style="border-left:4px solid #2451a8;">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-slate-800">📊 Laporan Monev</h2>
                <span class="text-xs px-2 py-0.5 rounded-full" style="background:#edf2fb;color:#2451a8;">{{ $monevPeriodes->count() }} periode</span>
            </div>
            <p class="text-xs text-slate-500 mb-3">Capaian sasaran mutu per periode dengan rekap status tercapai/parsial/tidak.</p>
            <div class="space-y-1.5">
                @forelse($monevPeriodes as $p)
                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg" style="background:#f8fafc;">
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-semibold text-slate-800 truncate">{{ $p->nama }}</div>
                            <div class="text-xs text-slate-500">{{ $p->pelaksanaans_count }} sasaran • {{ $p->status }}</div>
                        </div>
                        <div class="flex items-center gap-1">
                            <a href="{{ route('reports.monev.pdf', $p) }}" target="_blank"
                                class="text-xs font-semibold px-2.5 py-1 rounded" style="background:#dc2626;color:white;">PDF</a>
                            <a href="{{ route('reports.monev.excel', $p) }}"
                                class="text-xs font-semibold px-2.5 py-1 rounded" style="background:#16a34a;color:white;">XLSX</a>
                        </div>
                    </div>
                @empty
                    <div class="text-xs text-slate-400 italic py-2">Belum ada periode monev.</div>
                @endforelse
            </div>
        </div>

        {{-- AMI --}}
        <div class="bg-white rounded-xl p-5 shadow-sm" style="border-left:4px solid #f07820;">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-slate-800">🔍 Laporan AMI</h2>
                <span class="text-xs px-2 py-0.5 rounded-full" style="background:#fff4ec;color:#c2410c;">{{ $amiPeriodes->count() }} periode</span>
            </div>
            <p class="text-xs text-slate-500 mb-3">Temuan audit per periode dengan kategori Major/Minor/Observasi & status RTL.</p>
            <div class="space-y-1.5">
                @forelse($amiPeriodes as $p)
                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg" style="background:#f8fafc;">
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-semibold text-slate-800 truncate">{{ $p->nama }}</div>
                            <div class="text-xs text-slate-500">{{ $p->kode }} • {{ $p->status ?? '-' }}</div>
                        </div>
                        <div class="flex items-center gap-1">
                            <a href="{{ route('reports.ami.pdf', $p) }}" target="_blank"
                                class="text-xs font-semibold px-2.5 py-1 rounded" style="background:#dc2626;color:white;">PDF</a>
                            <a href="{{ route('reports.ami.excel', $p) }}"
                                class="text-xs font-semibold px-2.5 py-1 rounded" style="background:#16a34a;color:white;">XLSX</a>
                        </div>
                    </div>
                @empty
                    <div class="text-xs text-slate-400 italic py-2">Belum ada periode AMI.</div>
                @endforelse
            </div>
        </div>

        {{-- IKM --}}
        <div class="bg-white rounded-xl p-5 shadow-sm" style="border-left:4px solid #7c3aed;">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-slate-800">💬 Laporan IKM</h2>
                <span class="text-xs px-2 py-0.5 rounded-full" style="background:#ede9fe;color:#7c3aed;">{{ $surveiTemplates->count() }} template</span>
            </div>
            <p class="text-xs text-slate-500 mb-3">Indeks Kepuasan per pertanyaan (konversi PermenPAN 14/2017: Mean × 25).</p>
            <div class="space-y-1.5">
                @forelse($surveiTemplates as $t)
                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg" style="background:#f8fafc;">
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-semibold text-slate-800 truncate">{{ $t->nama }}</div>
                            <div class="text-xs text-slate-500">{{ $t->kode }} • {{ $t->pertanyaans_count }} pertanyaan</div>
                        </div>
                        <div class="flex items-center gap-1">
                            <a href="{{ route('reports.ikm.pdf', $t) }}" target="_blank"
                                class="text-xs font-semibold px-2.5 py-1 rounded" style="background:#dc2626;color:white;">PDF</a>
                            <a href="{{ route('reports.ikm.excel', $t) }}"
                                class="text-xs font-semibold px-2.5 py-1 rounded" style="background:#16a34a;color:white;">XLSX</a>
                        </div>
                    </div>
                @empty
                    <div class="text-xs text-slate-400 italic py-2">Belum ada template survei.</div>
                @endforelse
            </div>
        </div>

        {{-- TRACER --}}
        <div class="bg-white rounded-xl p-5 shadow-sm" style="border-left:4px solid #0ea5e9;">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-slate-800">🎓 Tracer Study</h2>
                <span class="text-xs px-2 py-0.5 rounded-full" style="background:#e0f2fe;color:#0369a1;">per tahun</span>
            </div>
            <p class="text-xs text-slate-500 mb-3">Status pekerjaan alumni, masa tunggu, gaji pertama per tahun kelulusan.</p>
            <div class="space-y-1.5">
                @forelse($tahunTracerOptions as $t)
                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg" style="background:#f8fafc;">
                        <div class="flex-1">
                            <div class="text-sm font-semibold text-slate-800">Lulus {{ $t->tahun_lulus }}</div>
                            <div class="text-xs text-slate-500">{{ $t->total }} alumni</div>
                        </div>
                        <div class="flex items-center gap-1">
                            <a href="{{ route('reports.tracer.pdf', ['tahun' => $t->tahun_lulus]) }}" target="_blank"
                                class="text-xs font-semibold px-2.5 py-1 rounded" style="background:#dc2626;color:white;">PDF</a>
                            <a href="{{ route('reports.tracer.excel', ['tahun' => $t->tahun_lulus]) }}"
                                class="text-xs font-semibold px-2.5 py-1 rounded" style="background:#16a34a;color:white;">XLSX</a>
                        </div>
                    </div>
                @empty
                    <div class="text-xs text-slate-400 italic py-2">Belum ada data alumni.</div>
                @endforelse
            </div>
        </div>

        {{-- LED & LKPS --}}
        <div class="bg-white rounded-xl p-5 shadow-sm lg:col-span-2" style="border-left:4px solid #16a34a;">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-slate-800">📑 Laporan Akreditasi (LED & LKPS)</h2>
                <span class="text-xs px-2 py-0.5 rounded-full" style="background:#dcfce7;color:#15803d;">{{ $akreditasiProses->count() }} proses</span>
            </div>
            <p class="text-xs text-slate-500 mb-3">LED narasi (PDF dengan rich text) dan LKPS tabel-tabel kinerja (Excel multi-tabel).</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                @forelse($akreditasiProses as $proses)
                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg" style="background:#f8fafc;">
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-semibold text-slate-800 truncate">{{ $proses->programStudi?->nama ?? '-' }}</div>
                            <div class="text-xs text-slate-500 truncate">{{ $proses->nama }} • {{ $proses->tahapLabel() }}</div>
                        </div>
                        <div class="flex items-center gap-1">
                            <a href="{{ route('reports.led.pdf', $proses) }}" target="_blank"
                                class="text-xs font-semibold px-2.5 py-1 rounded" style="background:#dc2626;color:white;">LED.pdf</a>
                            <a href="{{ route('reports.lkps.excel', $proses) }}"
                                class="text-xs font-semibold px-2.5 py-1 rounded" style="background:#16a34a;color:white;">LKPS.xlsx</a>
                        </div>
                    </div>
                @empty
                    <div class="text-xs text-slate-400 italic py-2 md:col-span-2">Belum ada proses akreditasi.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
