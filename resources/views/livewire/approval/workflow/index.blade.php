<div class="w-full space-y-5">
    <div class="flex items-end justify-between gap-6 flex-wrap">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Approval &amp; Workflow
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Template <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Workflow</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Definisi alur approval reusable untuk dokumen mutu, RTM, revisi standar, akreditasi.</p>
        </div>
        <a href="{{ route('approval.workflow.create') }}"
            class="px-4 py-2.5 rounded-lg text-sm font-semibold text-white" style="background:#1A4F8A;">
            + Workflow Baru
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-lg px-4 py-3 text-sm" style="background:#dcfce7;color:#15803d;border-left:4px solid #16a34a;">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-lg px-4 py-3 text-sm" style="background:#fee2e2;color:#991b1b;border-left:4px solid #dc2626;">{{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">
        @foreach([
            ['label' => 'Total Workflow',     'val' => $stats['total'],         'c' => '#1A4F8A'],
            ['label' => 'Aktif',              'val' => $stats['aktif'],         'c' => '#2B8759'],
            ['label' => 'Request Aktif',      'val' => $stats['requests_open'], 'c' => '#F47920'],
            ['label' => 'Selesai (Approved)', 'val' => $stats['requests_done'], 'c' => '#6B4EA8'],
        ] as $st)
        <div class="bg-white rounded-xl p-4 relative overflow-hidden" style="border:1px solid #E4E2DB;">
            <span class="absolute top-0 left-0 h-0.5 w-8" style="background:{{ $st['c'] }};"></span>
            <span class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">{{ $st['label'] }}</span>
            <div class="text-[26px] font-semibold leading-none mt-1.5 font-mono" style="color:#0E1F33;letter-spacing:-.02em;">{{ $st['val'] }}</div>
        </div>
        @endforeach
    </div>

    <div class="bg-white rounded-xl p-4 shadow-sm">
        <div class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[200px]">
                <label class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Pencarian</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau kode..."
                    class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2" style="--tw-ring-color:#2451a8;">
            </div>
            <div class="min-w-[140px]">
                <label class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Status</label>
                <select wire:model.live="statusFilter"
                    class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2" style="--tw-ring-color:#2451a8;">
                    <option value="">Semua</option>
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        @forelse($workflows as $wf)
            <div class="px-5 py-4 border-b border-slate-100 hover:bg-slate-50 transition"
                style="border-left:3px solid {{ $wf->aktif ? '#16a34a' : '#94a3b8' }};">
                <div class="flex items-start justify-between gap-4 flex-wrap">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-base font-bold text-slate-800">{{ $wf->nama }}</h3>
                            <span class="text-xs font-mono px-2 py-0.5 rounded" style="background:#f1f5f9;color:#475569;">{{ $wf->kode }}</span>
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full"
                                style="background:{{ $wf->aktif ? '#dcfce7' : '#f1f5f9' }};color:{{ $wf->aktif ? '#15803d' : '#64748b' }};">
                                {{ $wf->aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <div class="flex items-center gap-4 mt-2 text-xs text-slate-500">
                            <span><strong style="color:#2451a8;">{{ $wf->targetLabel() }}</strong></span>
                            <span>•</span>
                            <span>{{ $wf->steps_count }} step</span>
                            <span>•</span>
                            <span>{{ $wf->requests_count }} request</span>
                        </div>
                        @if($wf->deskripsi)
                            <p class="text-sm text-slate-600 mt-1.5">{{ $wf->deskripsi }}</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="toggleAktif({{ $wf->id }})"
                            class="text-xs font-medium px-3 py-1.5 rounded-lg hover:bg-slate-100">
                            {{ $wf->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                        <a href="{{ route('approval.workflow.edit', $wf) }}"
                            class="text-xs font-semibold px-3 py-1.5 rounded-lg" style="background:#edf2fb;color:#2451a8;">
                            Edit
                        </a>
                        <button type="button" wire:click="delete({{ $wf->id }})" wire:confirm="Hapus workflow ini?"
                            class="text-xs font-medium px-3 py-1.5 rounded-lg text-red-600 hover:bg-red-50">
                            Hapus
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="px-6 py-16 text-center">
                <h3 class="text-base font-semibold text-slate-700">Belum ada workflow</h3>
                <p class="text-sm text-slate-500 mt-1">Buat workflow approval pertama untuk menentukan alur persetujuan dokumen.</p>
            </div>
        @endforelse

        @if($workflows->hasPages())
            <div class="px-5 py-3 border-t border-slate-200" style="background:#f8fafc;">
                {{ $workflows->links() }}
            </div>
        @endif
    </div>
</div>
