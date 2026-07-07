<div class="w-full space-y-5">
    <div class="mb-1">
        <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
            <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
            Approval Center
        </span>
        <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
            Permohonan <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Persetujuan</span>
        </h1>
        <p class="text-sm mt-1" style="color:#5B6B7E;">Inbox approval Anda, permohonan yang Anda ajukan, dan riwayat seluruh approval.</p>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">
        @foreach([
            ['label' => 'Dalam Review', 'val' => $stats['in_review'], 'c' => '#F47920'],
            ['label' => 'Disetujui',    'val' => $stats['approved'],  'c' => '#2B8759'],
            ['label' => 'Ditolak',      'val' => $stats['rejected'],  'c' => '#dc2626'],
            ['label' => 'Draft',        'val' => $stats['draft'],     'c' => '#94a3b8'],
        ] as $st)
        <div class="bg-white rounded-xl p-4 relative overflow-hidden" style="border:1px solid #E4E2DB;">
            <span class="absolute top-0 left-0 h-0.5 w-8" style="background:{{ $st['c'] }};"></span>
            <span class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">{{ $st['label'] }}</span>
            <div class="text-[26px] font-semibold leading-none mt-1.5 font-mono" style="color:#0E1F33;letter-spacing:-.02em;">{{ $st['val'] }}</div>
        </div>
        @endforeach
    </div>

    {{-- Tabs --}}
    <div class="flex items-center gap-2 border-b border-slate-200">
        @foreach([
            'inbox' => 'Inbox Saya',
            'mine'  => 'Permohonan Saya',
            'all'   => 'Semua',
        ] as $key => $label)
            <button type="button" wire:click="setTab('{{ $key }}')"
                class="flex items-center gap-2 px-4 py-2.5 text-sm font-medium border-b-2 transition
                    {{ $tab === $key ? 'border-orange-500 text-orange-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
                {{ $label }}
                <span class="text-xs px-2 py-0.5 rounded-full {{ $tab === $key ? 'bg-orange-100 text-orange-700' : 'bg-slate-100 text-slate-600' }}">
                    {{ $tabCounts[$key] }}
                </span>
            </button>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-xl p-4 shadow-sm">
        <div class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[200px]">
                <label class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Pencarian</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari judul..."
                    class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2" style="--tw-ring-color:#2451a8;">
            </div>
            <div class="min-w-[160px]">
                <label class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Status</label>
                <select wire:model.live="status"
                    class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2" style="--tw-ring-color:#2451a8;">
                    <option value="">Semua status</option>
                    <option value="draft">Draft</option>
                    <option value="in_review">Dalam Review</option>
                    <option value="approved">Disetujui</option>
                    <option value="rejected">Ditolak</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        @forelse($requests as $req)
            @php $sc = $req->statusColor(); $prog = $req->progress(); @endphp
            <a href="{{ route('approval.request.show', $req) }}"
                class="block px-5 py-4 border-b border-slate-100 hover:bg-slate-50 transition"
                style="border-left:3px solid {{ $sc[0] }};">
                <div class="flex items-start justify-between gap-4 flex-wrap">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-base font-bold text-slate-800">{{ $req->judul }}</h3>
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full"
                                style="background:{{ $sc[1] }};color:{{ $sc[2] }};">{{ $req->statusLabel() }}</span>
                        </div>
                        <div class="flex items-center gap-3 mt-1.5 text-xs text-slate-500">
                            <span><strong style="color:#2451a8;">{{ $req->workflow?->nama ?? '-' }}</strong></span>
                            <span>•</span>
                            <span>Diajukan {{ $req->submitter?->nama_lengkap ?? '-' }}</span>
                            <span>•</span>
                            <span>{{ $req->created_at->translatedFormat('d M Y') }}</span>
                        </div>
                        <div class="mt-2.5 flex items-center gap-3">
                            <div class="flex-1 max-w-xs h-1.5 rounded-full bg-slate-200 overflow-hidden">
                                <div class="h-full" style="background:#2451a8;width:{{ $prog['percent'] }}%;"></div>
                            </div>
                            <span class="text-xs text-slate-500">{{ $prog['completed'] }}/{{ $prog['total'] }} step</span>
                        </div>
                    </div>
                    @if($req->status === 'in_review')
                        <div class="text-xs px-3 py-1.5 rounded-lg" style="background:#fff4ec;color:#c2410c;">
                            Step {{ $req->current_step_urutan }}: {{ $req->currentStep()?->nama_step ?? '-' }}
                        </div>
                    @endif
                </div>
            </a>
        @empty
            <div class="px-6 py-16 text-center">
                <h3 class="text-base font-semibold text-slate-700">Tidak ada permohonan</h3>
                <p class="text-sm text-slate-500 mt-1">
                    @if($tab === 'inbox') Tidak ada permohonan yang menunggu persetujuan Anda.
                    @elseif($tab === 'mine') Anda belum mengajukan permohonan apapun.
                    @else Belum ada permohonan approval.
                    @endif
                </p>
            </div>
        @endforelse

        @if($requests->hasPages())
            <div class="px-5 py-3 border-t border-slate-200" style="background:#f8fafc;">
                {{ $requests->links() }}
            </div>
        @endif
    </div>
</div>
