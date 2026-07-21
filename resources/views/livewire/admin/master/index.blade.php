<div>
    @section('title', 'Master Data')
    @section('breadcrumb')
        <span class="text-slate-400">Administrasi</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Master Data</span>
    @endsection

    <div class="mb-6">
        <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
            <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
            Administrasi
        </span>
        <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
            Master <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Data</span>
        </h1>
        <p class="text-sm mt-1" style="color:#5B6B7E;">Kelola unit kerja, program studi, dan tahun akademik</p>
    </div>

    <!-- Tabs -->
    <div class="border-b border-slate-200 mb-6">
        <nav class="flex gap-1 -mb-px overflow-x-auto">
            @foreach([
                ['key' => 'unit-kerja',     'label' => 'Unit Kerja',     'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
                ['key' => 'program-studi',  'label' => 'Program Studi',  'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z'],
                ['key' => 'tahun-akademik', 'label' => 'Tahun Akademik', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            ] as $item)
            <button
                wire:click="$set('tab', '{{ $item['key'] }}')"
                class="flex items-center gap-2 px-5 py-3 text-sm font-medium border-b-2 transition-colors focus:outline-none flex-none whitespace-nowrap"
                style="{{ $tab === $item['key'] ? 'border-color:#2451a8;color:#2451a8;' : 'border-color:transparent;color:#64748b;' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}"/>
                </svg>
                {{ $item['label'] }}
            </button>
            @endforeach
        </nav>
    </div>

    <!-- Tab Content -->
    @if($tab === 'unit-kerja')
        @livewire('admin.master.unit-kerja-manager', key('tab-unit-kerja'))
    @elseif($tab === 'program-studi')
        @livewire('admin.master.program-studi-manager', key('tab-program-studi'))
    @elseif($tab === 'tahun-akademik')
        @livewire('admin.master.tahun-akademik-manager', key('tab-tahun-akademik'))
    @endif
</div>
