<div>
    @section('title', $request->judul)
    @section('breadcrumb')
        <span class="text-slate-400">Pengendalian</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('pengendalian.revisi-standar.index') }}" class="text-slate-400 hover:text-slate-600">Revisi Standar</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ Str::limit($request->judul, 30) }}</span>
    @endsection

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    <div class="mb-4">
        <a href="{{ route('pengendalian.revisi-standar.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar
        </a>
    </div>

    @php $col = $request->statusColor(); @endphp
    {{-- Hero --}}
    <div class="rounded-xl mb-5 p-5 text-white" style="background:linear-gradient(135deg,#0E1F33 0%,#1a3670 60%,#2451a8 100%)">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white/15 text-blue-100 border border-white/20">{{ $request->statusLabel() }}</span>
                    @if($request->standarMutu)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-mono text-blue-100 border border-white/20">{{ $request->standarMutu->kode }}</span>
                    @endif
                </div>
                <h2 class="text-xl font-bold leading-tight text-white">{{ $request->judul }}</h2>
                @if($request->standarMutu)
                <p class="text-sm text-blue-200 mt-1">Standar: {{ $request->standarMutu->nama }}</p>
                @endif
                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-blue-200">
                    <span>Pemohon: {{ $request->pemohon?->nama_lengkap ?? '-' }}</span>
                    <span>{{ $request->created_at->translatedFormat('d F Y, H:i') }}</span>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                @can('pengendalian.manage')
                @if($request->status === 'diajukan')
                <button wire:click="openAction('submit_review')" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold text-white" style="background:#f07820">Submit ke Reviewer</button>
                @endif
                @if($request->status === 'review')
                <button wire:click="openAction('approve')" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold text-white" style="background:#16a34a">Setujui</button>
                <button wire:click="openAction('revisi_lagi')" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold text-white" style="background:#a16207">Minta Revisi</button>
                <button wire:click="openAction('reject')" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold text-white" style="background:#dc2626">Tolak</button>
                @endif
                @if($request->status === 'approved')
                <button wire:click="openAction('apply')" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold text-white" style="background:#7c3aed">Terapkan ke Standar</button>
                @endif
                @if(in_array($request->status, ['diajukan', 'revisi_lagi']))
                <a href="{{ route('pengendalian.revisi-standar.edit', $request) }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold border border-white/30 text-white hover:bg-white/10">Edit</a>
                @endif
                @endcan
            </div>
        </div>
    </div>

    {{-- Workflow timeline --}}
    @php
    $steps = [
        ['key' => 'diajukan', 'label' => 'Diajukan', 'meta' => $request->created_at?->translatedFormat('d M Y · H:i') . ' oleh ' . ($request->pemohon?->nama_lengkap ?? '-')],
        ['key' => 'review', 'label' => 'Sedang Direview', 'meta' => $request->reviewed_at ? $request->reviewed_at->translatedFormat('d M Y') . ' oleh ' . ($request->reviewer?->nama_lengkap ?? '-') : 'Menunggu reviewer'],
        ['key' => 'approved', 'label' => 'Disetujui', 'meta' => $request->approved_at ? $request->approved_at->translatedFormat('d M Y') . ' oleh ' . ($request->approver?->nama_lengkap ?? '-') : 'Menunggu approver'],
        ['key' => 'diterapkan', 'label' => 'Diterapkan', 'meta' => $request->diterapkan_at ? $request->diterapkan_at->translatedFormat('d M Y') : 'Belum diterapkan ke standar'],
    ];
    $statusOrder = ['diajukan' => 1, 'review' => 2, 'revisi_lagi' => 2, 'approved' => 3, 'rejected' => 0, 'diterapkan' => 4];
    $currentStep = $statusOrder[$request->status] ?? 0;
    @endphp
    <div class="bg-white rounded-xl border border-slate-200 p-5 mb-5">
        <div class="flex items-center gap-2 relative">
            @foreach($steps as $i => $step)
            @php
                $isReached = ($i + 1) <= $currentStep;
                $isCurrent = ($i + 1) === $currentStep;
            @endphp
            <div class="flex flex-col items-center flex-1">
                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm"
                    style="background:{{ $isReached ? '#16a34a' : '#f1f5f9' }};color:{{ $isReached ? '#fff' : '#94a3b8' }};border:2px solid {{ $isCurrent ? '#2451a8' : ($isReached ? '#16a34a' : '#e2e8f0') }}">
                    @if($isReached && !$isCurrent)
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    @else
                    {{ $i + 1 }}
                    @endif
                </div>
                <p class="text-xs font-semibold mt-2 text-center" style="color:{{ $isReached ? '#0E1F33' : '#94a3b8' }}">{{ $step['label'] }}</p>
                <p class="text-[10px] text-center mt-0.5" style="color:{{ $isReached ? '#64748b' : '#cbd5e1' }}">{{ $step['meta'] }}</p>
            </div>
            @if($i < count($steps) - 1)
            <div class="h-0.5 flex-1 -mt-12" style="background:{{ ($i + 1) < $currentStep ? '#16a34a' : '#e2e8f0' }}"></div>
            @endif
            @endforeach
        </div>
        @if($request->status === 'rejected')
        <div class="mt-5 p-3 rounded-lg bg-red-50 border border-red-200">
            <p class="text-xs font-bold text-red-700">DITOLAK</p>
            @if($request->catatan_reviewer) <p class="text-sm text-red-900 mt-1">{{ $request->catatan_reviewer }}</p> @endif
        </div>
        @elseif($request->status === 'revisi_lagi')
        <div class="mt-5 p-3 rounded-lg bg-yellow-50 border border-yellow-200">
            <p class="text-xs font-bold text-yellow-700">PERLU REVISI LAGI</p>
            @if($request->catatan_reviewer) <p class="text-sm text-yellow-900 mt-1">{{ $request->catatan_reviewer }}</p> @endif
        </div>
        @endif
    </div>

    {{-- Detail content --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc"><h3 class="text-sm font-bold" style="color:#2451a8">Alasan Revisi</h3></div>
                <div class="px-5 py-4">
                    <p class="text-sm text-slate-700 whitespace-pre-line">{{ $request->alasan_revisi }}</p>
                </div>
            </div>
            @if(!empty($request->sumber_referensi))
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden mt-5" style="border-left:4px solid #f07820">
                <div class="px-5 py-3 border-b border-slate-100" style="background:#fff4ec"><h3 class="text-sm font-bold" style="color:#f07820">Sumber Referensi</h3></div>
                <div class="px-5 py-4 space-y-2">
                    @foreach($request->sumber_referensi as $s)
                    <div class="flex items-start gap-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold uppercase bg-slate-100 text-slate-700">{{ $s['tipe'] ?? '?' }}</span>
                        <p class="text-sm text-slate-700 flex-1">{{ $s['deskripsi'] ?? '' }}</p>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #16a34a">
                <div class="px-5 py-3 border-b border-slate-100" style="background:#dcfce7">
                    <h3 class="text-sm font-bold" style="color:#16a34a">Diff: Usulan Perubahan</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ count($request->usulan_perubahan ?? []) }} field akan dirubah</p>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($request->usulan_perubahan ?? [] as $idx => $u)
                    <div class="px-5 py-4">
                        <div class="flex items-center gap-2 mb-3">
                            <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold text-white" style="background:#16a34a">{{ $idx + 1 }}</div>
                            <span class="font-mono text-sm font-bold text-slate-800">{{ $u['field'] ?? '' }}</span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="bg-red-50 border border-red-100 rounded-lg p-3">
                                <p class="text-[10px] font-bold tracking-widest uppercase text-red-700 mb-1">— Sebelum</p>
                                <p class="text-sm text-slate-700 whitespace-pre-line">{{ $u['nilai_lama'] ?? '(kosong)' }}</p>
                            </div>
                            <div class="bg-green-50 border border-green-100 rounded-lg p-3">
                                <p class="text-[10px] font-bold tracking-widest uppercase text-green-700 mb-1">+ Sesudah</p>
                                <p class="text-sm text-slate-700 whitespace-pre-line">{{ $u['nilai_baru'] ?? '' }}</p>
                            </div>
                        </div>
                        @if(!empty($u['alasan']))
                        <p class="text-xs italic text-slate-500 mt-2">Alasan: {{ $u['alasan'] }}</p>
                        @endif
                    </div>
                    @empty
                    <div class="p-8 text-center text-sm text-slate-400">Belum ada usulan perubahan.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Action modal --}}
    @php
    $actionMap = [
        'submit_review' => ['Submit ke Reviewer', '#f07820', 'Usulan akan dikirim untuk direview.'],
        'approve'       => ['Setujui Usulan', '#16a34a', 'Setelah disetujui, usulan dapat diterapkan ke standar.'],
        'reject'        => ['Tolak Usulan', '#dc2626', 'Usulan akan ditolak dengan catatan.'],
        'revisi_lagi'   => ['Minta Revisi Lagi', '#a16207', 'Kembalikan ke pemohon untuk diperbaiki.'],
        'apply'         => ['Terapkan ke Standar', '#7c3aed', 'Perubahan akan diterapkan ke standar mutu + snapshot versi lama disimpan.'],
    ];
    $am = $actionMap[$actionType] ?? null;
    @endphp
    <div x-data x-show="$wire.showActionModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showActionModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-md" @click.stop>
            @if($am)
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold" style="color:{{ $am[1] }}">{{ $am[0] }}</h3>
                <button @click="$wire.showActionModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="executeAction" class="px-6 py-5 space-y-4">
                <p class="text-sm text-slate-600">{{ $am[2] }}</p>
                @if(!in_array($actionType, ['submit_review']))
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Catatan</label>
                    <textarea wire:model="actionCatatan" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>
                @endif
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showActionModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:{{ $am[1] }}">Konfirmasi</button>
                </div>
            </form>
            @endif
        </div>
    </div>
</div>
