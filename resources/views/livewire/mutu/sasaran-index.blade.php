<div class="w-full">
    @section('title', 'Sasaran Mutu')

    {{-- Header --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Pelaksanaan · Sasaran Mutu
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Sasaran <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Mutu</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Target mutu terukur turunan Renop, tertaut ke Standar Mutu & indikator akreditasi</p>
        </div>
    </div>

    {{-- Empty state --}}
    <div class="bg-white rounded-xl p-12 text-center" style="border:1px solid #E4E2DB;">
        <div class="w-12 h-12 mx-auto rounded-xl grid place-items-center mb-4" style="background:#EAF0F7;color:#1A4F8A;">
            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
        </div>
        <h3 class="text-base font-semibold" style="color:#0E1F33;">Sasaran Mutu dikelola via Renop</h3>
        <p class="text-sm mt-1 max-w-md mx-auto" style="color:#5B6B7E;">
            Sasaran mutu ditetapkan di setiap Rencana Operasional (Renop) dan otomatis tertaut ke Standar Mutu serta indikator akreditasi.
        </p>
        <a href="{{ route('perencanaan.renop.index') }}"
           class="inline-flex items-center gap-1.5 mt-4 px-4 py-2 rounded-lg text-sm font-semibold text-white" style="background:#1A4F8A;">
            Buka Renop
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </a>
    </div>
</div>
