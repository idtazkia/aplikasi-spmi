<div>
    @section('title', $manual->judul)
    @section('breadcrumb')
        <span class="text-slate-400">Dokumen Mutu</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('dokumen-mutu.manual.index') }}" class="text-slate-400 hover:text-slate-600">Manual SPMI</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ Str::limit($manual->judul, 40) }}</span>
    @endsection

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    {{-- Back --}}
    <div class="mb-4">
        <a href="{{ route('dokumen-mutu.manual.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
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
        $s = $statusMap[$manual->status] ?? $statusMap['draft'];
        $progress = $manual->progressTahapan();
    @endphp

    {{-- Hero banner --}}
    <div class="rounded-xl mb-5 p-5 text-white" style="background:linear-gradient(135deg,#0E1F33 0%,#1a3670 60%,#2451a8 100%)">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border" style="background:{{ $s['bg'] }};color:{{ $s['color'] }};border-color:{{ $s['border'] }}">{{ $s['label'] }}</span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-mono font-medium bg-white/10 text-blue-100 border border-white/20">v{{ $manual->versi }}</span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-mono text-blue-100 border border-white/20">{{ $manual->no_dokumen }}</span>
                </div>
                <h2 class="text-xl font-bold leading-tight text-white">{{ $manual->judul }}</h2>
                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-blue-200">
                    @if($manual->unitKerja)
                    <span class="flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                        {{ $manual->unitKerja->nama_unit }}
                    </span>
                    @endif
                    <span class="flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        Berlaku: {{ $manual->tanggal_berlaku?->translatedFormat('d F Y') }}
                    </span>
                </div>
                {{-- Progress PPEPP --}}
                <div class="mt-3">
                    <div class="flex items-center justify-between text-xs text-blue-200 mb-1">
                        <span>Progress PPEPP</span>
                        <span class="font-semibold">{{ $progress['filled'] }}/{{ $progress['total'] }} tahapan ({{ $progress['percent'] }}%)</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-white/10">
                        <div class="h-2 rounded-full transition-all" style="width:{{ $progress['percent'] }}%;background:#f07820"></div>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-shrink-0">
                @if($manual->document)
                <a href="{{ route('dokumen-mutu.dokumen.download', $manual->document) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium border border-white/30 hover:bg-white/10 transition-colors text-white">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    SK PDF
                </a>
                @endif
                @php $bisaKelola = auth()->user()->canManageDokumenUnit($manual->unit_kerja_id); @endphp                @if($bisaKelola && $manual->status === 'draft')
                <button wire:click="submitForReview" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium border border-white/30 hover:bg-white/10 text-white">Ajukan Review</button>
                @endif
                @if($manual->status === 'review' && auth()->user()->canApproveDokumen())
                <button wire:click="approve" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold text-white" style="background:#16a34a">Setujui</button>
                @endif
                @if($bisaKelola)
                <a href="{{ route('dokumen-mutu.manual.edit-meta', $manual) }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold text-white" style="background:#f07820">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5"/></svg>
                    Edit Info
                </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Tabs PPEPP --}}
    @php
    $tabs = [
        'penetapan' => ['label' => 'Penetapan', 'icon' => '📝', 'color' => '#2451a8'],
        'pelaksanaan' => ['label' => 'Pelaksanaan', 'icon' => '⚙️', 'color' => '#f07820'],
        'evaluasi' => ['label' => 'Evaluasi', 'icon' => '🔍', 'color' => '#dc2626'],
        'pengendalian' => ['label' => 'Pengendalian', 'icon' => '🎯', 'color' => '#a16207'],
        'peningkatan' => ['label' => 'Peningkatan', 'icon' => '📈', 'color' => '#16a34a'],
        'info' => ['label' => 'Info', 'icon' => 'ℹ️', 'color' => '#64748b'],
    ];
    @endphp
    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="border-b border-slate-200 flex overflow-x-auto" style="background:#f8fafc">
            @foreach($tabs as $key => $t)
            @php
                $isActive = $activeTab === $key;
                $hasContent = $key !== 'info' && !empty(trim(strip_tags($manual->{'tahapan_' . $key} ?? '')));
            @endphp
            <button wire:click="setTab('{{ $key }}')"
                class="flex items-center gap-2 px-4 py-3 text-sm font-medium whitespace-nowrap border-b-2 transition-colors"
                style="{{ $isActive ? 'border-color:' . $t['color'] . ';color:' . $t['color'] . ';background:#fff' : 'border-color:transparent;color:#64748b' }}">
                <span>{{ $t['icon'] }}</span>
                <span>{{ $t['label'] }}</span>
                @if($key !== 'info')
                <span class="inline-block w-1.5 h-1.5 rounded-full" style="background:{{ $hasContent ? '#16a34a' : '#cbd5e1' }}"></span>
                @endif
            </button>
            @endforeach
        </div>

        <div class="px-6 py-5">
            @if($activeTab === 'info')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <h3 class="text-xs font-bold tracking-widest uppercase text-slate-400 mb-2">Ruang Lingkup</h3>
                        <p class="text-sm text-slate-700 whitespace-pre-line">{{ $manual->ruang_lingkup }}</p>
                    </div>
                    @if($manual->tujuan)
                    <div>
                        <h3 class="text-xs font-bold tracking-widest uppercase text-slate-400 mb-2">Tujuan</h3>
                        <p class="text-sm text-slate-700 whitespace-pre-line">{{ $manual->tujuan }}</p>
                    </div>
                    @endif
                    <div class="md:col-span-2">
                        <h3 class="text-xs font-bold tracking-widest uppercase text-slate-400 mb-2">Pihak Terlibat</h3>
                        @if(!empty($manual->pihak_terlibat))
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                            @foreach($manual->pihak_terlibat as $p)
                            <div class="flex items-start gap-2 p-3 rounded-lg border border-slate-200">
                                <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0" style="background:#edf2fb">
                                    <svg class="w-4 h-4" fill="none" stroke="#2451a8" viewBox="0 0 24 24" stroke-width="2"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                </div>
                                <div class="text-sm">
                                    <p class="font-semibold text-slate-800">{{ $p['role'] ?? '' }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $p['tanggung_jawab'] ?? '' }}</p>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @else
                        <p class="text-sm text-slate-400 italic">Belum ada pihak terlibat. Klik "Edit Info" untuk menambah.</p>
                        @endif
                    </div>
                </div>
            @else
                @php $content = $manual->{'tahapan_' . $activeTab} ?? ''; @endphp
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-lg font-bold" style="color:{{ $tabs[$activeTab]['color'] }}">{{ $tabs[$activeTab]['label'] }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            @switch($activeTab)
                            @case('penetapan') Tahapan menetapkan standar mutu (siapa, apa, kapan, bagaimana). @break
                            @case('pelaksanaan') Tahapan implementasi standar di lapangan. @break
                            @case('evaluasi') Tahapan evaluasi pencapaian melalui monev/audit. @break
                            @case('pengendalian') Tahapan pengendalian deviasi & tindak lanjut. @break
                            @case('peningkatan') Tahapan peningkatan standar berkelanjutan. @break
                            @endswitch
                        </p>
                    </div>
                    @if($bisaKelola)
                    <a href="{{ route('dokumen-mutu.manual.edit-tahapan', ['manual' => $manual, 'tahapan' => $activeTab]) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:{{ $tabs[$activeTab]['color'] }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        Edit Tahapan {{ $tabs[$activeTab]['label'] }}
                    </a>
                    @endif
                </div>
                @if(!empty(trim(strip_tags($content))))
                <div class="prose prose-sm max-w-none text-slate-700" style="line-height:1.75">
                    {!! $content !!}
                </div>
                @else
                <div class="text-center py-12 text-slate-400 border border-dashed border-slate-200 rounded-lg">
                    <p class="text-sm">Tahapan {{ $tabs[$activeTab]['label'] }} belum diisi.</p>
                    <p class="text-xs mt-1">Klik tombol "Edit Tahapan" untuk menambahkan konten.</p>
                </div>
                @endif
            @endif
        </div>
    </div>

</div>
