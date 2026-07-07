<div class="py-6 px-8 space-y-6">
    @php
        $sc = $request->statusColor();
        $prog = $request->progress();
        $canAct = $request->canActBy(auth()->user());
        $isSubmitter = $request->submitted_by === auth()->id();
    @endphp

    {{-- Hero --}}
    <div class="rounded-2xl p-6 text-white shadow-lg" style="background:linear-gradient(135deg,#0E1F33 0%,#2451a8 100%);">
        <div class="flex items-start justify-between gap-4 flex-wrap">
            <div class="flex-1">
                <div class="flex items-center gap-2 text-xs uppercase tracking-wider opacity-80 mb-1">
                    <a href="{{ route('approval.request.index') }}" class="hover:underline">Approval Center</a>
                    <span>›</span>
                    <span>Detail Permohonan</span>
                </div>
                <h1 class="text-2xl font-bold">{{ $request->judul }}</h1>
                <div class="flex items-center gap-3 mt-2 text-sm opacity-90">
                    <span>{{ $request->workflow?->nama }}</span>
                    <span>•</span>
                    <span>{{ $request->workflow?->targetLabel() }}</span>
                    <span>•</span>
                    <span>Diajukan oleh {{ $request->submitter?->nama_lengkap }}</span>
                </div>
            </div>
            <span class="text-xs font-bold px-3 py-1.5 rounded-full"
                style="background:{{ $sc[1] }};color:{{ $sc[2] }};">{{ $request->statusLabel() }}</span>
        </div>

        {{-- Progress --}}
        <div class="mt-5">
            <div class="flex items-center justify-between text-xs mb-1.5 opacity-90">
                <span>Progress</span>
                <span>{{ $prog['completed'] }}/{{ $prog['total'] }} step ({{ $prog['percent'] }}%)</span>
            </div>
            <div class="h-2 rounded-full bg-white/20 overflow-hidden">
                <div class="h-full" style="background:#f07820;width:{{ $prog['percent'] }}%;"></div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-lg px-4 py-3 text-sm" style="background:#dcfce7;color:#15803d;border-left:4px solid #16a34a;">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-lg px-4 py-3 text-sm" style="background:#fee2e2;color:#991b1b;border-left:4px solid #dc2626;">{{ session('error') }}</div>
    @endif

    {{-- Action Bar --}}
    <div class="bg-white rounded-xl p-4 shadow-sm">
        <div class="flex flex-wrap items-center gap-2">
            @if($request->status === 'draft' && $isSubmitter)
                <button type="button" wire:click="submitDraft"
                    class="px-4 py-2 rounded-lg text-sm font-semibold text-white shadow"
                    style="background:#2451a8;">
                    Kirim untuk Review →
                </button>
            @endif

            @if($canAct)
                <button type="button" wire:click="openAction('approve')"
                    class="px-4 py-2 rounded-lg text-sm font-semibold text-white shadow"
                    style="background:#16a34a;">
                    ✓ Setujui
                </button>
                <button type="button" wire:click="openAction('request_revision')"
                    class="px-4 py-2 rounded-lg text-sm font-semibold text-white shadow"
                    style="background:#f07820;">
                    ✎ Minta Revisi
                </button>
                <button type="button" wire:click="openAction('reject')"
                    class="px-4 py-2 rounded-lg text-sm font-semibold text-white shadow"
                    style="background:#dc2626;">
                    ✗ Tolak
                </button>
            @endif

            @if(in_array($request->status, ['draft', 'in_review']) && ($isSubmitter || auth()->user()->hasAnyRole(['admin','lpm'])))
                <button type="button" wire:click="cancelRequest" wire:confirm="Batalkan permohonan ini?"
                    class="px-4 py-2 rounded-lg text-sm font-medium text-slate-600 hover:bg-slate-100">
                    Batalkan
                </button>
            @endif

            @if(!$canAct && !$isSubmitter && $request->status === 'in_review')
                <span class="text-xs text-slate-500 italic">Anda tidak berwenang melakukan aksi pada step ini.</span>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left: Steps + Timeline --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-xl p-6 shadow-sm">
                <h2 class="text-base font-bold text-slate-800 mb-4">Tahapan Workflow</h2>
                <div class="space-y-3">
                    @foreach($request->workflow->steps as $step)
                        @php
                            $tc = $step->tipeColor();
                            $isPast = $step->urutan < $request->current_step_urutan || $request->status === 'approved';
                            $isCurrent = $step->urutan === $request->current_step_urutan && $request->status === 'in_review';
                            $isFuture = $step->urutan > $request->current_step_urutan && $request->status === 'in_review';
                            $stepActions = $request->actions->where('approval_workflow_step_id', $step->id);
                        @endphp
                        <div class="border rounded-lg p-4"
                            style="border-color:{{ $isCurrent ? '#f07820' : '#e2e8f0' }};background:{{ $isCurrent ? '#fff4ec' : '#fff' }};">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold flex-shrink-0"
                                    style="background:{{ $isPast ? '#16a34a' : ($isCurrent ? '#f07820' : '#e2e8f0') }};color:{{ $isPast || $isCurrent ? 'white' : '#64748b' }};">
                                    @if($isPast) ✓ @else {{ $step->urutan }} @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h3 class="text-sm font-bold text-slate-800">{{ $step->nama_step }}</h3>
                                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full uppercase"
                                            style="background:{{ $tc[1] }};color:{{ $tc[2] }};">{{ $step->tipeLabel() }}</span>
                                        @if($isCurrent)
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full" style="background:#f07820;color:white;">SAAT INI</span>
                                        @endif
                                        @if($step->skippable)
                                            <span class="text-[10px] text-slate-500 italic">opsional</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-slate-500 mt-1">
                                        @if($step->approver_user_id)
                                            Approver: <strong>{{ $step->specificApprover?->nama_lengkap }}</strong>
                                        @elseif($step->role_required)
                                            Role: <strong>{{ $step->role_required }}</strong>
                                        @else
                                            <em>Tidak ada approver ditentukan</em>
                                        @endif
                                        @if($step->sla_hari)
                                            <span class="ml-2">• SLA {{ $step->sla_hari }} hari</span>
                                        @endif
                                    </div>

                                    {{-- Past actions on this step --}}
                                    @if($stepActions->count() > 0)
                                        <div class="mt-3 space-y-2">
                                            @foreach($stepActions as $act)
                                                @php $ac = $act->keputusanColor(); @endphp
                                                <div class="flex items-start gap-2 text-xs p-2 rounded" style="background:#f8fafc;">
                                                    <span class="font-semibold px-2 py-0.5 rounded" style="background:{{ $ac[1] }};color:{{ $ac[2] }};">
                                                        {{ $act->keputusanLabel() }}
                                                    </span>
                                                    <div class="flex-1">
                                                        <div class="font-medium text-slate-700">{{ $act->actor?->nama_lengkap }}</div>
                                                        @if($act->komentar)
                                                            <div class="text-slate-600 mt-0.5">{{ $act->komentar }}</div>
                                                        @endif
                                                        <div class="text-slate-400 mt-0.5">{{ $act->acted_at?->translatedFormat('d M Y, H:i') }}</div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            @if($request->actions->count() > 0)
                <div class="bg-white rounded-xl p-6 shadow-sm">
                    <h2 class="text-base font-bold text-slate-800 mb-4">Timeline Aksi</h2>
                    <div class="space-y-3">
                        @foreach($request->actions as $act)
                            @php $ac = $act->keputusanColor(); @endphp
                            <div class="flex items-start gap-3 pb-3 border-b border-slate-100 last:border-0">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0"
                                    style="background:{{ $ac[0] }};">
                                    {{ $act->urutan }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-semibold text-sm text-slate-800">{{ $act->actor?->nama_lengkap }}</span>
                                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full"
                                            style="background:{{ $ac[1] }};color:{{ $ac[2] }};">{{ $act->keputusanLabel() }}</span>
                                        <span class="text-xs text-slate-500">pada step {{ $act->step?->nama_step }}</span>
                                    </div>
                                    @if($act->komentar)
                                        <p class="text-sm text-slate-600 mt-1">{{ $act->komentar }}</p>
                                    @endif
                                    <div class="text-xs text-slate-400 mt-1">{{ $act->acted_at?->translatedFormat('d M Y, H:i') }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Right: Info Sidebar --}}
        <div class="space-y-6">
            <div class="bg-white rounded-xl p-6 shadow-sm">
                <h2 class="text-base font-bold text-slate-800 mb-3">Detail</h2>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500 uppercase tracking-wider">Workflow</dt>
                        <dd class="font-medium text-slate-800 mt-0.5">{{ $request->workflow?->nama }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 uppercase tracking-wider">Target Dokumen</dt>
                        <dd class="font-medium text-slate-800 mt-0.5">{{ $request->workflow?->targetLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 uppercase tracking-wider">Pengaju</dt>
                        <dd class="font-medium text-slate-800 mt-0.5">{{ $request->submitter?->nama_lengkap }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 uppercase tracking-wider">Dibuat</dt>
                        <dd class="font-medium text-slate-800 mt-0.5">{{ $request->created_at->translatedFormat('d M Y, H:i') }}</dd>
                    </div>
                    @if($request->submitted_at)
                        <div>
                            <dt class="text-xs text-slate-500 uppercase tracking-wider">Disubmit</dt>
                            <dd class="font-medium text-slate-800 mt-0.5">{{ $request->submitted_at->translatedFormat('d M Y, H:i') }}</dd>
                        </div>
                    @endif
                    @if($request->completed_at)
                        <div>
                            <dt class="text-xs text-slate-500 uppercase tracking-wider">Selesai</dt>
                            <dd class="font-medium text-slate-800 mt-0.5">{{ $request->completed_at->translatedFormat('d M Y, H:i') }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            @if($request->deskripsi)
                <div class="bg-white rounded-xl p-6 shadow-sm">
                    <h2 class="text-base font-bold text-slate-800 mb-3">Deskripsi</h2>
                    <p class="text-sm text-slate-700 whitespace-pre-line">{{ $request->deskripsi }}</p>
                </div>
            @endif
        </div>
    </div>

    {{-- Action Modal --}}
    @if($showActionModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(0,0,0,0.5);">
            <div class="bg-white rounded-xl shadow-2xl max-w-md w-full">
                <div class="px-6 py-4 border-b border-slate-200">
                    <h3 class="text-lg font-bold text-slate-800">
                        @if($actionType === 'approve') Setujui Permohonan
                        @elseif($actionType === 'reject') Tolak Permohonan
                        @else Minta Revisi
                        @endif
                    </h3>
                </div>
                <div class="px-6 py-4">
                    <label class="text-xs font-semibold text-slate-600 uppercase tracking-wider">
                        Komentar
                        @if($actionType !== 'approve') <span class="text-red-500">*</span> @endif
                    </label>
                    <textarea wire:model="komentar" rows="4"
                        placeholder="{{ $actionType === 'approve' ? 'Opsional...' : 'Berikan alasan...' }}"
                        class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2" style="--tw-ring-color:#2451a8;"></textarea>
                    @error('komentar') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                </div>
                <div class="px-6 py-4 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" wire:click="$set('showActionModal', false)"
                        class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                    <button type="button" wire:click="executeAction"
                        class="px-4 py-2 rounded-lg text-sm font-semibold text-white shadow"
                        style="background:{{ $actionType === 'approve' ? '#16a34a' : ($actionType === 'reject' ? '#dc2626' : '#f07820') }};">
                        Konfirmasi
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
