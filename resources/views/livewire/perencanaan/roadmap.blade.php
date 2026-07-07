<div>
    @section('title', 'Roadmap')
    @section('breadcrumb')
        <span class="text-slate-400">Perencanaan</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Roadmap</span>
    @endsection

    {{-- Page Header --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Perencanaan Strategis
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Roadmap <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Inisiatif</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Pantau progress semua inisiatif strategis berdasarkan statusnya</p>
        </div>
        <div class="flex gap-2 flex-wrap flex-shrink-0">
            <select wire:model.live="filterRenstra" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none text-slate-600"
                onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                <option value="">Semua Renstra</option>
                @foreach($renstras as $rs)
                <option value="{{ $rs->id }}">{{ $rs->nama }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none text-slate-600"
                onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                <option value="">Semua Status</option>
                @foreach($statusLabels as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if($inisiatifs->isEmpty())
    <div class="bg-white rounded-xl border border-slate-200 py-16 text-center text-slate-400">
        <svg class="mx-auto mb-2 opacity-30" width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        <p class="text-sm">Belum ada inisiatif roadmap yang ditemukan.</p>
        <p class="text-xs mt-1">Tambahkan inisiatif melalui halaman Detail Renstra.</p>
    </div>
    @else
    <div class="space-y-6">
        @foreach($statusOrder as $statusKey)
        @if(isset($inisiatifs[$statusKey]) && $inisiatifs[$statusKey]->isNotEmpty())
        @php
        $group = $inisiatifs[$statusKey];
        $style = $statusStyles[$statusKey] ?? 'background-color:#f1f5f9;color:#64748b;border-color:#e2e8f0;';
        $label = $statusLabels[$statusKey] ?? $statusKey;
        // extract bg and text color from style string
        @endphp
        <div>
            <div class="flex items-center gap-3 mb-3">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold border" style="{{ $style }}">
                    {{ $label }}
                </span>
                <span class="text-sm text-slate-400">{{ $group->count() }} inisiatif</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                @foreach($group as $rm)
                @php
                $progress = $rm->getProgressPersen();
                $renstraName = $rm->sasaranStrategis?->renstra?->nama ?? '-';
                $ssName = $rm->sasaranStrategis?->judul ?? '-';
                @endphp
                <div class="bg-white rounded-xl border border-slate-200 p-4 hover:shadow-sm transition-shadow">
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <p class="font-semibold text-slate-800 text-sm leading-snug">{{ $rm->nama }}</p>
                        @if($rm->status === 'berjalan')
                        <span class="flex-shrink-0 text-xs font-bold px-1.5 py-0.5 rounded" style="background-color:#dbeafe;color:#1d4ed8;">{{ $progress }}%</span>
                        @endif
                    </div>

                    <p class="text-xs text-slate-400 mb-1" title="{{ $renstraName }}">
                        {{ Str::limit($renstraName, 35) }}
                    </p>
                    <p class="text-xs text-slate-500 mb-3" title="{{ $ssName }}">
                        {{ Str::limit($ssName, 50) }}
                    </p>

                    @if($rm->status === 'berjalan')
                    <div class="mb-3">
                        <div class="w-full bg-slate-100 rounded-full h-1.5">
                            <div class="h-1.5 rounded-full transition-all" style="width:{{ $progress }}%;background-color:#2451a8"></div>
                        </div>
                    </div>
                    @endif

                    @if($rm->deskripsi)
                    <p class="text-xs text-slate-500 mb-3">{{ Str::limit($rm->deskripsi, 80) }}</p>
                    @endif

                    <div class="flex items-center gap-1.5 text-xs text-slate-400 border-t border-slate-100 pt-2.5">
                        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>{{ $rm->tanggal_mulai?->format('d M Y') }} – {{ $rm->tanggal_selesai?->format('d M Y') }}</span>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif
        @endforeach
    </div>
    @endif
</div>
