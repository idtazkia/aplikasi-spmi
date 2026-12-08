<div>
    @section('title', 'Renstra')
    @section('breadcrumb')
        <span class="text-slate-400">Perencanaan</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Renstra</span>
    @endsection

    {{-- Flash messages --}}
    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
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
                Rencana <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Strategis</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Kelola rencana strategis institusi beserta sasaran dan IKU</p>
        </div>
        @php
            $exportQuery = array_filter([
                'level'   => $filterLevel,
                'status'  => $filterStatus,
                'rip'     => $filterRip,
                'periode' => $filterPeriode,
            ]);
        @endphp
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('perencanaan.renstra.export-pdf', $exportQuery) }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold whitespace-nowrap" style="background:#fef2f2;color:#b91c1c;border:1px solid #fecaca" title="Export PDF sesuai filter saat ini">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                PDF
            </a>
            <a href="{{ route('perencanaan.renstra.export-excel', $exportQuery) }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold whitespace-nowrap" style="background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0" title="Export Excel sesuai filter saat ini">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Excel
            </a>
            @can('renstra.manage')
            <button wire:click="openCreate"
                class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium whitespace-nowrap"
                style="background-color:#f07820"
                onmouseover="this.style.backgroundColor='#d96010'"
                onmouseout="this.style.backgroundColor='#f07820'">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Renstra
            </button>
            @endcan
        </div>
    </div>

    {{-- Active Renstra hero --}}
    @if($renstraAktif)
    @php $heroIku = $renstraAktif->sasaranStrategis->sum(fn($s) => $s->ikus->count()); @endphp
    <div class="rounded-2xl mb-4 p-5 text-white" style="background:linear-gradient(115deg,#152C57 18%,#1E4699 78%,#2563C4);border:2px solid #F5821F">
        <div class="flex gap-5 items-center flex-wrap">
            <div class="flex-1 min-w-[280px] flex flex-col gap-2">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="inline-flex items-center gap-1.5 text-[11.5px] font-extrabold px-2.5 py-1 rounded-full" style="background:#F5821F">
                        <span class="w-1.5 h-1.5 rounded-full bg-white inline-block"></span> Renstra Aktif
                    </span>
                    <span class="text-[12px] font-semibold" style="color:rgba(255,255,255,0.8)">{{ $renstraAktif->tahun_awal }}–{{ $renstraAktif->tahun_akhir }}</span>
                </div>
                <div class="text-[21px] font-extrabold leading-tight">{{ $renstraAktif->nama }}</div>
                @if($renstraAktif->rip)
                <div class="inline-flex items-center gap-2 text-[12.5px]" style="color:rgba(255,255,255,0.82)">
                    <span style="opacity:.7">↑ Turunan dari:</span>
                    <a href="{{ route('perencanaan.rip.show', $renstraAktif->rip) }}" class="text-white font-bold" style="text-decoration:underline;text-decoration-color:rgba(255,255,255,0.4)">{{ $renstraAktif->rip->nama }}</a>
                </div>
                @endif
            </div>
            <div class="flex gap-5 items-center flex-none flex-wrap">
                <div class="flex flex-col items-center"><span class="text-[26px] font-extrabold leading-none">{{ $renstraAktif->sasaran_strategis_count }}</span><span class="text-[11px]" style="color:rgba(255,255,255,0.7)">Sasaran Strategis</span></div>
                <div style="width:1px;height:34px;background:rgba(255,255,255,0.2)"></div>
                <div class="flex flex-col items-center"><span class="text-[26px] font-extrabold leading-none">{{ $heroIku }}</span><span class="text-[11px]" style="color:rgba(255,255,255,0.7)">IKU</span></div>
                <div style="width:1px;height:34px;background:rgba(255,255,255,0.2)"></div>
                <div class="flex flex-col items-center"><span class="text-[26px] font-extrabold leading-none">{{ $renstraAktif->renops_count }}</span><span class="text-[11px]" style="color:rgba(255,255,255,0.7)">Renop Terkait</span></div>
                <a href="{{ route('perencanaan.renstra.show', $renstraAktif) }}" class="text-[13px] font-extrabold px-[18px] py-[11px] rounded-[11px]" style="background:#fff;color:#1E4699">Lihat Detail →</a>
            </div>
        </div>
    </div>
    @endif

    {{-- Toolbar: cari + RIP + chip jenjang --}}
    <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:12px 14px" class="mb-3.5 flex gap-2.5 flex-wrap items-center">
        <div style="position:relative;flex:1;min-width:220px">
            <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#8592A8;font-size:13px">🔎</span>
            <input wire:model.live.debounce.300ms="search" placeholder="Cari nama renstra atau unit…" style="width:100%;border:1px solid #D8DDE8;border-radius:10px;padding:9px 12px 9px 34px;font-size:13px;background:#FAFBFD">
        </div>
        <select wire:model.live="filterRip" style="border:1px solid #D8DDE8;border-radius:10px;padding:9px 12px;font-size:12.5px;font-weight:700;color:#2A4064;background:#fff">
            <option value="">Semua RIP</option>
            @foreach($rips as $rip)
            <option value="{{ $rip->id }}">{{ $rip->nama }}</option>
            @endforeach
        </select>
        <select wire:model.live="filterPeriode" style="border:1px solid #D8DDE8;border-radius:10px;padding:9px 12px;font-size:12.5px;font-weight:700;color:#2A4064;background:#fff">
            <option value="">Semua Periode</option>
            @foreach($periodeOptions as $p)
            <option value="{{ $p }}">{{ str_replace('-', '–', $p) }}</option>
            @endforeach
        </select>
        <select wire:model.live="filterStatus" style="border:1px solid #D8DDE8;border-radius:10px;padding:9px 12px;font-size:12.5px;font-weight:700;color:#2A4064;background:#fff">
            <option value="">Semua Status</option>
            <option value="aktif">Aktif</option>
            <option value="draft">Draft</option>
            <option value="selesai">Selesai</option>
        </select>
        <div class="flex gap-1.5 flex-wrap">
            @foreach(['' => 'Semua jenjang', 'univ' => 'Universitas', 'fak' => 'Fakultas'] as $lk => $ll)
            @php $la = $filterLevel === $lk; $lc = $lk === '' ? $levelCounts['all'] : $levelCounts[$lk]; @endphp
            <button wire:click="$set('filterLevel', @js($lk))"
                style="border:1px solid {{ $la ? '#1F3A73' : '#D8DDE8' }};background:{{ $la ? '#1F3A73' : '#fff' }};color:{{ $la ? '#fff' : '#44536E' }};font-size:12px;font-weight:700;padding:8px 13px;border-radius:999px;cursor:pointer">{{ $ll }} · {{ $lc }}</button>
            @endforeach
        </div>
    </div>

    <div class="mb-3.5" style="font-size:12.5px;color:#5B6B84">Menampilkan <b>{{ $univRenstras->count() + $fakRenstras->count() }}</b> renstra · dikelompokkan menurut jenjang institusi</div>

    {{-- Grup per jenjang --}}
    @php
        $groups = [];
        if($univRenstras->isNotEmpty()) $groups[] = ['title'=>'Tingkat Universitas','icon'=>'🏛','badgeBg'=>'#EEF3FE','badgeFg'=>'#1D4ED8','accent'=>'#1E4699','indent'=>false,'rows'=>$univRenstras];
        if($fakRenstras->isNotEmpty())  $groups[] = ['title'=>'Tingkat Fakultas — turunan dari Renstra Universitas','icon'=>'🎓','badgeBg'=>'#EFEAFB','badgeFg'=>'#5A3DBF','accent'=>'#5A3DBF','indent'=>true,'rows'=>$fakRenstras];
    @endphp
    <div class="flex flex-col gap-4">
        @forelse($groups as $g)
        <div class="flex flex-col gap-2">
            <div class="flex items-center gap-2.5 px-0.5">
                <span style="width:24px;height:24px;border-radius:7px;background:{{ $g['badgeBg'] }};color:{{ $g['badgeFg'] }};display:flex;align-items:center;justify-content:center;font-size:11px;flex:none">{{ $g['icon'] }}</span>
                <span class="text-[13px] font-extrabold flex-1" style="color:#1F2C44">{{ $g['title'] }}</span>
                <span class="text-[11.5px] font-extrabold" style="color:#5B6B84;background:#ECEFF4;padding:3px 10px;border-radius:999px">{{ $g['rows']->count() }} dokumen</span>
            </div>
            <div class="flex flex-col gap-2.5" style="{{ $g['indent'] ? 'padding-left:22px' : '' }}">
                @foreach($g['rows'] as $r)
                @php
                    $st = match($r->status) {
                        'aktif'   => ['#137A3A','#E1F5E8','Aktif'],
                        'selesai' => ['#475569','#F1F5F9','Selesai'],
                        default   => ['#C2410C','#FFF4EC','Draft'],
                    };
                    $rIku = $r->sasaranStrategis->sum(fn($s)=>$s->ikus->count());
                    $canManage = auth()->user()->canManageRenstraUnit($r->unit_kerja_id);
                @endphp
                <div x-data="{ open: false }" style="background:#fff;border:1px solid #E3E7F0;border-left:4px solid {{ $g['accent'] }};border-radius:12px;overflow:hidden"
                     onmouseover="this.style.boxShadow='0 4px 14px rgba(23,40,74,0.06)'" onmouseout="this.style.boxShadow='none'">
                    <div class="flex gap-3.5 items-center flex-wrap" style="padding:14px 16px">
                        <div class="flex-1 flex flex-col gap-1" style="min-width:240px">
                            <div class="flex items-center gap-2 flex-wrap">
                                @if($r->status === 'aktif')<span class="text-[10px] font-extrabold" style="color:#C65A0C;background:#FDEBDA;padding:2px 8px;border-radius:999px">★ AKTIF</span>@endif
                                <a href="{{ route('perencanaan.renstra.show', $r) }}" class="text-[15px] font-extrabold leading-tight" style="color:#1E4699">{{ $r->nama }}</a>
                            </div>
                            <span class="text-[12px]" style="color:#5B6B84">{{ $r->unitKerja?->nama_unit }}</span>
                            @php $indukNama = $r->parentRenstra?->nama ?? $r->rip?->nama; @endphp
                            @if($indukNama)
                            <div class="inline-flex items-center gap-1.5 text-[11px]" style="color:#8592A8">
                                <span style="opacity:.75">↑ dari:</span>
                                @if($r->parentRenstra)<a href="{{ route('perencanaan.renstra.show', $r->parentRenstra) }}" class="font-bold text-[11px]">{{ $indukNama }}</a>
                                @elseif($r->rip)<a href="{{ route('perencanaan.rip.show', $r->rip) }}" class="font-bold text-[11px]">{{ $indukNama }}</a>@endif
                            </div>
                            @endif
                        </div>
                        <span class="text-[11.5px] font-extrabold flex-none" style="color:#44536E;background:#F1F3F8;padding:5px 12px;border-radius:8px">{{ $r->tahun_awal }}–{{ $r->tahun_akhir }}</span>
                        <div class="flex gap-1.5 flex-none flex-wrap">
                            <span class="inline-flex items-center gap-1 text-[11.5px] font-bold" style="color:#1D4ED8;background:#EEF3FE;padding:5px 11px;border-radius:999px">🎯 {{ $r->sasaran_strategis_count }} Sasaran</span>
                            <span class="inline-flex items-center gap-1 text-[11.5px] font-bold" style="color:#5B6B84;background:#F1F3F8;padding:5px 11px;border-radius:999px">📄 {{ $r->renops_count }} Renop</span>
                        </div>
                        <span class="text-[11px] font-extrabold flex-none" style="color:{{ $st[0] }};background:{{ $st[1] }};padding:5px 12px;border-radius:999px">{{ $st[2] }}</span>
                        <div class="flex gap-1.5 flex-none">
                            <a href="{{ route('perencanaan.renstra.show', $r) }}" title="Lihat detail" style="width:32px;height:32px;border:1px solid #E3E7F0;background:#fff;border-radius:8px;color:#44536E;display:flex;align-items:center;justify-content:center" onmouseover="this.style.background='#EEF3FE';this.style.borderColor='#C9D7F5'" onmouseout="this.style.background='#fff';this.style.borderColor='#E3E7F0'">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </a>
                            @if($canManage)
                            <button wire:click="openEdit({{ $r->id }})" title="Edit" style="width:32px;height:32px;border:1px solid #E3E7F0;background:#fff;border-radius:8px;color:#44536E;display:flex;align-items:center;justify-content:center;cursor:pointer" onmouseover="this.style.background='#EEF3FE';this.style.borderColor='#C9D7F5'" onmouseout="this.style.background='#fff';this.style.borderColor='#E3E7F0'">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <button wire:click="confirmDelete({{ $r->id }})" title="Hapus" style="width:32px;height:32px;border:1px solid #E3E7F0;background:#fff;border-radius:8px;color:#B3261E;display:flex;align-items:center;justify-content:center;cursor:pointer" onmouseover="this.style.background='#FBE3E1';this.style.borderColor='#F3C1BD'" onmouseout="this.style.background='#fff';this.style.borderColor='#E3E7F0'">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                            @endif
                        </div>
                        <button type="button" @click="open = !open" style="border:none;background:transparent;color:#8592A8;font-size:13px;cursor:pointer;flex:none;padding:6px" x-text="open ? '▴' : '▾'"></button>
                    </div>

                    <div x-show="open" x-collapse style="display:none;border-top:1px solid #EEF1F7;background:#FAFBFE;padding:14px 18px" class="flex flex-col gap-2.5">
                        <span class="text-[11px] font-extrabold" style="letter-spacing:0.06em;color:#8592A8">SASARAN STRATEGIS &amp; IKU</span>
                        <div class="flex flex-col gap-1.5">
                            @forelse($r->sasaranStrategis->sortBy('urutan')->take(8) as $s)
                            <div class="flex gap-2.5 items-start" style="background:#fff;border:1px solid #E3E7F0;border-radius:10px;padding:10px 13px">
                                <span style="width:24px;height:24px;border-radius:7px;background:#EEF3FE;color:#1D4ED8;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;flex:none;margin-top:1px">{{ $s->urutan }}</span>
                                <div class="flex-1 min-w-0 flex flex-col gap-0.5">
                                    @php $picStr = $s->picUnits->isNotEmpty() ? ' · '.$s->picUnits->pluck('nama_unit')->take(2)->implode(', ') : ''; @endphp
                                    <span class="text-[13px] font-bold leading-snug" style="color:#1F2C44">{{ $s->judul }}</span>
                                    <span class="text-[11.5px]" style="color:#8592A8">{{ $s->ikus->count() }} IKU{{ $picStr }}</span>
                                </div>
                            </div>
                            @empty
                            <p class="text-[12px] italic" style="color:#8592A8">Belum ada sasaran strategis.</p>
                            @endforelse
                            @if($r->sasaranStrategis->count() > 8)
                            <span class="text-[11.5px]" style="color:#8592A8">…dan {{ $r->sasaranStrategis->count() - 8 }} sasaran lainnya</span>
                            @endif
                        </div>
                        <a href="{{ route('perencanaan.renstra.show', $r) }}" class="text-[12.5px] font-extrabold self-start" style="color:#1D4ED8">Buka detail lengkap Renstra →</a>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @empty
        <div style="border:1.5px dashed #C4CBDA;border-radius:13px;padding:32px;text-align:center;color:#5B6B84;font-size:13.5px">
            @if($search !== '' || $filterStatus !== '' || $filterRip !== '' || $filterLevel !== '' || $filterPeriode !== '')
            Tidak ada renstra yang cocok. <button wire:click="$set('search','');$set('filterStatus','');$set('filterRip','');$set('filterLevel','');$set('filterPeriode','')" style="font-weight:700;color:#1D4ED8;background:none;border:none;cursor:pointer">Tampilkan semua</button>
            @else Belum ada data renstra. @endif
        </div>
        @endforelse
    </div>

    {{-- Create/Edit Modal --}}
    <div x-data x-show="$wire.showModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">
                    {{ $editingId ? 'Edit Renstra' : 'Tambah Renstra' }}
                </h3>
                <button @click="$wire.showModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                {{-- Jenis Renstra: Universitas (induk RIP) atau Fakultas (induk Renstra Universitas) --}}
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Jenis Renstra</label>
                    <div class="inline-flex rounded-lg border border-slate-200 p-0.5 bg-slate-50">
                        <button type="button" wire:click="$set('jenis','universitas')"
                            class="px-3 py-1.5 rounded-md text-sm font-medium {{ $jenis === 'universitas' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-500' }}">Renstra Universitas</button>
                        <button type="button" wire:click="$set('jenis','fakultas')"
                            class="px-3 py-1.5 rounded-md text-sm font-medium {{ $jenis === 'fakultas' ? 'bg-white text-amber-700 shadow-sm' : 'text-slate-500' }}">Renstra Fakultas</button>
                    </div>
                </div>

                @if($jenis === 'universitas')
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">RIP <span class="text-red-500">*</span></label>
                    <select wire:model="rip_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('rip_id') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        <option value="">-- Pilih RIP --</option>
                        @foreach($rips as $rip)
                        <option value="{{ $rip->id }}">{{ $rip->nama }} ({{ $rip->tahun_awal }}-{{ $rip->tahun_akhir }})</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[11px] text-slate-400">Renstra Universitas menginduk ke RIP (Rencana Induk Pengembangan).</p>
                    @error('rip_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                @else
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Renstra Universitas <span class="text-red-500">*</span></label>
                    @if($parentRenstraOptions->isEmpty())
                    <p class="text-[11px] text-amber-600">Belum ada Renstra Universitas. Buat Renstra Universitas dulu sebelum membuat Renstra Fakultas.</p>
                    @else
                    <select wire:model="parent_renstra_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('parent_renstra_id') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#B45309'; this.style.boxShadow='0 0 0 3px rgba(180,83,9,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        <option value="">-- Pilih Renstra Universitas --</option>
                        @foreach($parentRenstraOptions as $pr)
                        <option value="{{ $pr->id }}">{{ $pr->nama }}</option>
                        @endforeach
                    </select>
                    @endif
                    <p class="mt-1 text-[11px] text-slate-400">Renstra Fakultas menginduk ke Renstra Universitas (bukan langsung ke RIP).</p>
                    @error('parent_renstra_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                @endif

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Kerja <span class="text-red-500">*</span></label>
                    <select wire:model="unit_kerja_id" @disabled(!auth()->user()->isInstitutionalManager()) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none disabled:bg-slate-100 disabled:text-slate-500 @error('unit_kerja_id') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        <option value="">-- Pilih Unit Kerja --</option>
                        @foreach($unitKerjas as $uk)
                        <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                        @endforeach
                    </select>
                    @unless(auth()->user()->isInstitutionalManager())<p class="mt-1 text-[11px] text-slate-400">Otomatis atas nama unit kerja Anda.</p>@endunless
                    @error('unit_kerja_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Renstra <span class="text-red-500">*</span></label>
                    <input wire:model="nama" type="text" placeholder="cth. Renstra 2025-2030"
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
                        <input wire:model="tahun_akhir" type="number" min="2000" max="2100" placeholder="2030"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('tahun_akhir') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        @error('tahun_akhir') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Status <span class="text-red-500">*</span></label>
                    <select wire:model="status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        <option value="draft">Draft</option>
                        <option value="aktif">Aktif</option>
                        <option value="selesai">Selesai</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
                    <textarea wire:model="deskripsi" rows="3" placeholder="Deskripsi singkat renstra..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none resize-none"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''"></textarea>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showModal = false"
                        class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-5 py-2 text-sm font-medium text-white rounded-lg transition-colors"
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

    {{-- Delete Modal --}}
    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Renstra?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus permanen.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
