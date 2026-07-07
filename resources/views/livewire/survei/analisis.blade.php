<div>
    @section('title', 'Analisis: ' . $template->nama)
    @section('breadcrumb')
        <a href="{{ route('survei.index') }}" class="text-slate-400 hover:text-slate-600">Survei</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Analisis</span>
    @endsection

    <div class="mb-4">
        <a href="{{ route('survei.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar Survei
        </a>
    </div>

    <div class="rounded-xl mb-5 p-5 text-white" style="background:linear-gradient(135deg,#0E1F33 0%,#1a3670 60%,#2451a8 100%)">
        <p class="text-xs font-bold tracking-widest uppercase" style="color:#f07820">Analisis Survei</p>
        <h1 class="text-xl font-bold text-white mt-1">{{ $template->nama }}</h1>
        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-blue-200">
            <span>Target: {{ $template->targetLabel() }}</span>
            <span>{{ $totalRespons }} responden</span>
            @if($template->tahunAkademik) <span>{{ $template->tahunAkademik->nama }}</span> @endif
        </div>
    </div>

    {{-- IKM Keseluruhan --}}
    @if($ikmKeseluruhan !== null)
    @php
        $ikmPersen = $ikmKeseluruhan ? round(($ikmKeseluruhan / 5) * 100, 2) : 0;
        $ikmLabel = match(true) {
            $ikmKeseluruhan >= 4.2 => ['Sangat Baik', '#16a34a'],
            $ikmKeseluruhan >= 3.4 => ['Baik', '#2451a8'],
            $ikmKeseluruhan >= 2.6 => ['Cukup', '#f07820'],
            default                => ['Kurang', '#dc2626'],
        };
    @endphp
    <div class="bg-white rounded-xl border border-slate-200 p-6 mb-5">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 items-center">
            <div class="text-center md:text-left">
                <p class="text-xs font-bold tracking-widest uppercase text-slate-400">Index Kepuasan Mahasiswa (IKM)</p>
                <p class="text-5xl font-bold mt-2" style="color:{{ $ikmLabel[1] }}">{{ $ikmKeseluruhan }}</p>
                <p class="text-sm text-slate-500 mt-1">dari skala 5.00</p>
            </div>
            <div class="text-center">
                <p class="text-xs font-bold tracking-widest uppercase text-slate-400 mb-2">Kategori</p>
                <span class="inline-block px-6 py-2 rounded-full text-white text-lg font-bold" style="background:{{ $ikmLabel[1] }}">{{ $ikmLabel[0] }}</span>
                <p class="text-sm text-slate-500 mt-3">{{ $ikmPersen }}% kepuasan keseluruhan</p>
            </div>
            <div>
                <p class="text-xs font-bold tracking-widest uppercase text-slate-400 mb-2 text-center md:text-left">Distribusi Capaian</p>
                <div class="w-full h-4 rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-4 rounded-full" style="width:{{ $ikmPersen }}%;background:{{ $ikmLabel[1] }}"></div>
                </div>
                <div class="flex justify-between text-[10px] text-slate-400 mt-1"><span>0</span><span>20%</span><span>40%</span><span>60%</span><span>80%</span><span>100%</span></div>
            </div>
        </div>
    </div>
    @endif

    {{-- IKM per Dimensi --}}
    @if(!empty($ikmDimensi))
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden mb-5" style="border-left:4px solid #f07820">
        <div class="px-5 py-3 border-b border-slate-100" style="background:#fff4ec">
            <h3 class="text-sm font-bold" style="color:#f07820">IKM per Dimensi</h3>
        </div>
        <div class="px-5 py-4 space-y-3">
            @foreach($ikmDimensi as $dim => $score)
            @php
                $pct = round(($score / 5) * 100, 1);
                $col = match(true) {
                    $score >= 4.2 => '#16a34a',
                    $score >= 3.4 => '#2451a8',
                    $score >= 2.6 => '#f07820',
                    default        => '#dc2626',
                };
            @endphp
            <div>
                <div class="flex items-center justify-between mb-1">
                    <p class="text-sm font-medium text-slate-700">{{ $dim }}</p>
                    <span class="text-sm font-bold" style="color:{{ $col }}">{{ $score }} <span class="text-xs text-slate-400">({{ $pct }}%)</span></span>
                </div>
                <div class="w-full h-2 rounded-full bg-slate-100">
                    <div class="h-2 rounded-full transition-all" style="width:{{ $pct }}%;background:{{ $col }}"></div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Detail per pertanyaan --}}
    <div class="space-y-4">
        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">Hasil per Pertanyaan</h2>
        @foreach($perPertanyaan as $data)
        @php $p = $data['pertanyaan']; @endphp
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
            <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
                <div class="flex items-center gap-2 mb-1">
                    <span class="text-xs font-bold uppercase tracking-wider" style="color:#2451a8">#{{ $p->urutan + 1 }} · {{ $p->tipeLabel() }}</span>
                    @if($p->kategori_dimensi) <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-600">{{ $p->kategori_dimensi }}</span> @endif
                </div>
                <p class="text-sm font-medium text-slate-800">{{ $p->pertanyaan }}</p>
                <p class="text-xs text-slate-500 mt-1">{{ $data['total'] }} jawaban @if($data['avg'] !== null) · Rata-rata: <strong style="color:#2451a8">{{ $data['avg'] }}</strong>@endif</p>
            </div>
            <div class="px-5 py-4">
                @if(in_array($p->tipe, ['likert', 'rating', 'nps', 'pilihan_ganda']))
                <div class="space-y-2">
                    @php $maxCount = $data['distribusi']->max() ?: 1; @endphp
                    @for($v = $p->skala_min; $v <= $p->skala_max; $v++)
                    @php
                        $count = $data['distribusi'][$v] ?? 0;
                        $pct = $data['total'] > 0 ? round($count / $data['total'] * 100, 1) : 0;
                        $barPct = $count > 0 ? round($count / $maxCount * 100, 1) : 0;
                        $label = $v;
                        if ($p->tipe === 'likert') {
                            $label = ['Sangat Tidak Setuju', 'Tidak Setuju', 'Netral', 'Setuju', 'Sangat Setuju'][$v - 1] ?? "Skala {$v}";
                        }
                    @endphp
                    <div class="flex items-center gap-3">
                        <div class="w-32 text-xs text-slate-600">{{ $label }}</div>
                        <div class="flex-1 h-6 bg-slate-100 rounded-lg overflow-hidden">
                            <div class="h-6 rounded-lg" style="width:{{ $barPct }}%;background:#2451a8"></div>
                        </div>
                        <div class="w-24 text-right text-xs text-slate-600">{{ $count }} ({{ $pct }}%)</div>
                    </div>
                    @endfor
                </div>
                @elseif($p->tipe === 'essay' && $data['essay'])
                <div class="space-y-2 max-h-96 overflow-y-auto">
                    @foreach($data['essay'] as $essay)
                    <div class="p-3 rounded bg-slate-50 border border-slate-200">
                        <p class="text-sm text-slate-700 italic">"{{ $essay }}"</p>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
        @endforeach
    </div>
</div>
