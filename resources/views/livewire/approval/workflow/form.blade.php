<div class="py-6 px-8 space-y-6">
    <div class="rounded-2xl p-6 text-white shadow-lg" style="background:linear-gradient(135deg,#0E1F33 0%,#2451a8 100%);">
        <div class="flex items-center gap-2 text-xs uppercase tracking-wider opacity-80 mb-1">
            <a href="{{ route('approval.workflow.index') }}" class="hover:underline">Workflow Approval</a>
            <span>›</span>
            <span>{{ $workflowId ? 'Edit' : 'Baru' }}</span>
        </div>
        <h1 class="text-2xl font-bold">{{ $workflowId ? 'Edit Workflow' : 'Workflow Baru' }}</h1>
    </div>

    @if(session('error'))
        <div class="rounded-lg px-4 py-3 text-sm" style="background:#fee2e2;color:#991b1b;border-left:4px solid #dc2626;">{{ session('error') }}</div>
    @endif

    <form wire:submit="save" class="space-y-6">
        {{-- Info Workflow --}}
        <div class="bg-white rounded-xl p-6 shadow-sm">
            <h2 class="text-base font-bold text-slate-800 mb-4">Informasi Workflow</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Nama <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="nama" placeholder="e.g. Persetujuan Revisi Standar"
                        class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2" style="--tw-ring-color:#2451a8;">
                    @error('nama') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Kode <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="kode" placeholder="e.g. WF-REV-STD"
                        class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono focus:outline-none focus:ring-2" style="--tw-ring-color:#2451a8;">
                    @error('kode') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Target Dokumen <span class="text-red-500">*</span></label>
                    <select wire:model="target_type"
                        class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2" style="--tw-ring-color:#2451a8;">
                        <option value="">— Pilih target —</option>
                        @foreach($availableTargets as $cls => $label)
                            <option value="{{ $cls }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('target_type') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Deskripsi</label>
                    <textarea wire:model="deskripsi" rows="2"
                        class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2" style="--tw-ring-color:#2451a8;"></textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="aktif" class="rounded" style="accent-color:#2451a8;">
                        <span class="text-sm">Workflow aktif</span>
                    </label>
                </div>
            </div>
        </div>

        {{-- Steps --}}
        <div class="bg-white rounded-xl p-6 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-800">Step Approval</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Urutan tahapan persetujuan. Drag urutan atau gunakan tombol panah.</p>
                </div>
                <button type="button" wire:click="addStep"
                    class="text-xs font-semibold px-3 py-1.5 rounded-lg" style="background:#edf2fb;color:#2451a8;">
                    + Tambah Step
                </button>
            </div>

            <div class="space-y-3">
                @foreach($steps as $i => $step)
                    <div class="border border-slate-200 rounded-lg p-4" style="background:#fafafa;">
                        <div class="flex items-start gap-3">
                            <div class="flex flex-col items-center pt-1">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-sm font-bold"
                                    style="background:#2451a8;">{{ $i + 1 }}</div>
                                <div class="flex flex-col mt-2">
                                    <button type="button" wire:click="moveUp({{ $i }})" class="text-slate-400 hover:text-slate-700 text-xs">▲</button>
                                    <button type="button" wire:click="moveDown({{ $i }})" class="text-slate-400 hover:text-slate-700 text-xs">▼</button>
                                </div>
                            </div>
                            <div class="flex-1 grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div class="md:col-span-2">
                                    <label class="text-xs font-semibold text-slate-600">Nama Step <span class="text-red-500">*</span></label>
                                    <input type="text" wire:model="steps.{{ $i }}.nama_step" placeholder="e.g. Review Kepala LPM"
                                        class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                    @error("steps.$i.nama_step") <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div>
                                    <label class="text-xs font-semibold text-slate-600">Role Required</label>
                                    <select wire:model="steps.{{ $i }}.role_required"
                                        class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                        <option value="">— Pilih role —</option>
                                        @foreach($availableRoles as $r)
                                            <option value="{{ $r }}">{{ $r }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="text-xs font-semibold text-slate-600">Tipe</label>
                                    <select wire:model="steps.{{ $i }}.tipe"
                                        class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                        @foreach($availableTipe as $t)
                                            <option value="{{ $t }}">{{ ucfirst($t) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="text-xs font-semibold text-slate-600">SLA (hari)</label>
                                    <input type="number" wire:model="steps.{{ $i }}.sla_hari" min="1" max="90"
                                        class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                </div>
                                <div class="flex items-end">
                                    <label class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" wire:model="steps.{{ $i }}.skippable" class="rounded" style="accent-color:#2451a8;">
                                        <span class="text-sm">Boleh skip</span>
                                    </label>
                                </div>
                            </div>
                            <button type="button" wire:click="removeStep({{ $i }})"
                                class="text-red-500 hover:bg-red-50 rounded-lg p-2" title="Hapus">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M1 7h22M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3"/></svg>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
            @error('steps') <div class="text-xs text-red-600 mt-2">{{ $message }}</div> @enderror
        </div>

        {{-- Actions --}}
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('approval.workflow.index') }}" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-lg">Batal</a>
            <button type="submit" class="px-5 py-2 rounded-lg text-sm font-semibold text-white shadow" style="background:#2451a8;">
                Simpan Workflow
            </button>
        </div>
    </form>
</div>
