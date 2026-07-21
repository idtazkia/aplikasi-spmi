<div>
    @section('title', $jadwal ? 'Edit Jadwal AMI' : 'Tambah Jadwal AMI')
    @section('breadcrumb')
        <span class="text-slate-400">AMI</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('ami.jadwal.index') }}" class="text-slate-400 hover:text-slate-600">Jadwal</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ $jadwal ? 'Edit' : 'Tambah' }}</span>
    @endsection

    {{-- Back --}}
    <div class="mb-4">
        <a href="{{ route('ami.jadwal.index', ['periode' => $ami_periode_id]) }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Jadwal
        </a>
    </div>

    {{-- Header --}}
    <div class="flex items-center justify-between gap-3 mb-6">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:#2451a8">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                </div>
                <span class="text-xs font-bold tracking-widest uppercase" style="color:#f07820">AMI</span>
            </div>
            <h1 class="text-xl font-bold text-slate-800">{{ $jadwal ? 'Edit Jadwal Audit' : 'Tambah Jadwal Audit' }}</h1>
            <p class="text-sm text-slate-500 mt-0.5">Isi detail jadwal pelaksanaan audit beserta scope standar dan tim auditor</p>
        </div>
    </div>

    <form wire:submit="save">
        {{-- Ringkasan error: tampilkan semua pesan (validasi & independensi/tim) agar tak gagal senyap --}}
        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-5 py-4">
                <div class="flex items-start gap-2.5">
                    <svg class="w-5 h-5 text-red-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    <div>
                        <p class="text-sm font-semibold text-red-700">Jadwal belum bisa disimpan</p>
                        <ul class="mt-1 space-y-0.5 text-sm text-red-600 list-disc list-inside">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- LEFT: Basic info + Auditor --}}
            <div class="lg:col-span-1 space-y-5">
                {{-- Basic info --}}
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
                        <h3 class="text-sm font-bold" style="color:#2451a8">Informasi Dasar</h3>
                    </div>
                    <div class="px-5 py-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Periode AMI <span class="text-red-500">*</span></label>
                            <select wire:model.live="ami_periode_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('ami_periode_id') border-red-400 @enderror">
                                <option value="">-- Pilih Periode --</option>
                                @foreach($periodes as $p)
                                <option value="{{ $p->id }}">{{ $p->nama }}</option>
                                @endforeach
                            </select>
                            @error('ami_periode_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahap Audit <span class="text-red-500">*</span></label>
                            <select wire:model="tahap" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="kecukupan">Audit Kecukupan (Desk Evaluation)</option>
                                <option value="kepatuhan">Audit Kepatuhan (Visitasi)</option>
                            </select>
                            <p class="mt-1 text-xs text-slate-400">Kecukupan = audit dokumen/daftar tilik · Kepatuhan = visitasi ke unit (Panduan AMI Tazkia 2025).</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Auditi <span class="text-red-500">*</span></label>
                            <select wire:model.live="auditi_unit_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('auditi_unit_id') border-red-400 @enderror">
                                <option value="">-- Pilih Unit --</option>
                                @foreach($unitKerjas as $uk)
                                <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                                @endforeach
                            </select>
                            @error('auditi_unit_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            <p class="mt-1 text-[11px] text-slate-400">Memilih auditi otomatis mengisi scope standar (standar yang unit ini menjadi PIC Pelaksanaan-nya). Anda tetap bisa menyesuaikan di bawah.</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Pelaksanaan <span class="text-red-500">*</span></label>
                            <input wire:model="tanggal_pelaksanaan" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Jam Mulai</label>
                                <input wire:model="jam_mulai" type="time" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Jam Selesai</label>
                                <input wire:model="jam_selesai" type="time" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Ruangan</label>
                            <input wire:model="ruangan" type="text" placeholder="cth. R. Rapat 2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Status</label>
                            <select wire:model="status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="terjadwal">Terjadwal</option>
                                <option value="berlangsung">Berlangsung</option>
                                <option value="selesai">Selesai</option>
                                <option value="ditunda">Ditunda</option>
                                <option value="dibatalkan">Dibatalkan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Catatan</label>
                            <textarea wire:model="catatan" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                        </div>
                    </div>
                </div>

                {{-- Tim Auditor --}}
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#fff4ec">
                        <h3 class="text-sm font-bold" style="color:#f07820">Tim Auditor</h3>
                        <p class="text-[11px] mt-0.5" style="color:#9a6a3c">Hanya anggota tim periode ini · auditor tak boleh mengaudit unitnya sendiri</p>
                    </div>
                    <div class="px-5 py-4 space-y-4">
                        @if($timBelumDibentuk ?? false)
                        <div class="p-2.5 rounded-lg text-xs" style="background:#fffbeb;border:1px solid #fde68a;color:#92400e">
                            Tim auditor periode ini belum dibentuk — daftar menampilkan seluruh auditor aktif. Tetapkan tim di <strong>Periode → Tim Auditor</strong> agar pilihan terbatas &amp; sesuai SK.
                        </div>
                        @endif
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Lead Auditor</label>
                            <select wire:model.live="lead_auditor_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('lead_auditor_id') border-red-400 @enderror @if($leadBentrok) border-amber-400 @endif">
                                <option value="">-- Pilih Lead --</option>
                                @foreach($auditors as $a)
                                <option value="{{ $a->id }}">{{ $a->user?->nama_lengkap }} ({{ $a->statusLabel() }})</option>
                                @endforeach
                            </select>
                            @error('lead_auditor_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            @if($leadBentrok)
                                <div class="mt-1.5 flex items-start gap-1.5 rounded-lg px-2.5 py-2 text-xs" style="background:#fffbeb;border:1px solid #fde68a;color:#92400e">
                                    <svg class="w-3.5 h-3.5 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                    <span>{{ $leadBentrok }}</span>
                                </div>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-2">Anggota Tim ({{ count($tim_auditor_ids) }} dipilih)</label>
                            @error('tim_auditor_ids') <p class="mb-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                            <div class="border border-slate-200 rounded-lg max-h-64 overflow-y-auto">
                                @forelse($auditors as $a)
                                @if($a->id != $lead_auditor_id)
                                <label class="flex items-center gap-2 p-2.5 cursor-pointer hover:bg-slate-50 border-b border-slate-100 last:border-b-0">
                                    <input type="checkbox" wire:click="toggleAuditor({{ $a->id }})"
                                        @checked(in_array($a->id, $tim_auditor_ids))
                                        class="w-4 h-4" style="accent-color:#2451a8">
                                    <span class="text-sm text-slate-700 flex-1">{{ $a->user?->nama_lengkap }}</span>
                                    <span class="text-xs text-slate-400">{{ $a->statusLabel() }}</span>
                                </label>
                                @endif
                                @empty
                                <p class="p-3 text-sm text-slate-400 italic">Belum ada auditor aktif. <a href="{{ route('ami.auditor.index') }}" class="font-semibold" style="color:#2451a8">Tambah dulu</a>.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- RIGHT: Scope Standar --}}
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #16a34a">
                    <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#dcfce7">
                        <div>
                            <h3 class="text-sm font-bold" style="color:#16a34a">Scope Audit</h3>
                            <p class="text-xs text-slate-500 mt-0.5">{{ count($scope_standar_ids) }} standar dipilih untuk diaudit</p>
                        </div>
                        <button type="button" wire:click="clearScope" class="text-xs font-semibold text-red-600 hover:text-red-700">Reset Pilihan</button>
                    </div>

                    {{-- Tab kategori --}}
                    @php
                    $kategoriList = [
                        'sn_dikti'    => ['label' => 'SN-Dikti', 'color' => '#2451a8'],
                        'tambahan_pt' => ['label' => 'Tambahan PT', 'color' => '#f07820'],
                        'unit_kerja'  => ['label' => 'Unit Kerja', 'color' => '#64748b'],
                    ];
                    @endphp
                    <div class="border-b border-slate-200 flex">
                        @foreach($kategoriList as $key => $kat)
                        @php $isActive = $activeKategori === $key; @endphp
                        <button type="button" wire:click="setKategori('{{ $key }}')"
                            class="flex-1 px-4 py-3 text-sm font-medium border-b-2 transition-colors"
                            style="{{ $isActive ? 'border-color:' . $kat['color'] . ';color:' . $kat['color'] . ';background:#fff' : 'border-color:transparent;color:#64748b' }}">
                            {{ $kat['label'] }}
                            <span class="ml-1 text-xs font-bold opacity-70">({{ $statsKategori[$key] }})</span>
                        </button>
                        @endforeach
                    </div>

                    {{-- List standar per kelompok --}}
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
                        <button type="button" wire:click="selectAllKategori" class="text-xs font-semibold" style="color:#2451a8">
                            ✓ Pilih semua di kategori {{ $kategoriList[$activeKategori]['label'] }}
                        </button>
                    </div>
                    <div class="max-h-[600px] overflow-y-auto divide-y divide-slate-100">
                        @forelse($standars as $kelompok => $items)
                        @php
                            $kelompokColors = [
                                'pendidikan'       => '#2451a8',
                                'penelitian'       => '#7c3aed',
                                'pkm'              => '#16a34a',
                                'tata_pamong'      => '#dc2626',
                                'sdm'              => '#f07820',
                                'keuangan_sarpras' => '#a16207',
                                'mahasiswa'        => '#0891b2',
                                'kerjasama'        => '#db2777',
                                'lainnya'          => '#64748b',
                            ];
                            $col = $kelompokColors[$kelompok] ?? '#64748b';
                        @endphp
                        <div class="px-5 py-3">
                            <div class="flex items-center gap-2 mb-3">
                                <div class="w-1 h-4 rounded-full" style="background:{{ $col }}"></div>
                                <h4 class="text-xs font-bold tracking-widest uppercase" style="color:{{ $col }}">{{ Str::title(str_replace('_', ' ', $kelompok)) }}</h4>
                                <span class="text-xs text-slate-400">({{ $items->count() }} standar)</span>
                            </div>
                            <div class="space-y-1">
                                @foreach($items as $s)
                                @php $checked = in_array($s->id, $scope_standar_ids); @endphp
                                <label class="flex items-start gap-2.5 p-2 rounded-lg cursor-pointer transition-colors"
                                    style="{{ $checked ? 'background:#dcfce7' : '' }}"
                                    onmouseover="if(!this.style.background.includes('220, 252, 231')) this.style.background='#f8fafc'"
                                    onmouseout="if(!this.style.background.includes('220, 252, 231')) this.style.background='transparent'">
                                    <input type="checkbox" wire:click="toggleScope({{ $s->id }})"
                                        @checked($checked)
                                        class="w-4 h-4 mt-0.5" style="accent-color:#16a34a">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-mono text-xs text-slate-500">{{ $s->kode }}</span>
                                            <span class="text-sm font-medium text-slate-800">{{ $s->nama }}</span>
                                        </div>
                                        @if($s->pernyataan_standar)
                                        <p class="text-xs text-slate-500 mt-0.5 line-clamp-2">{{ Str::limit($s->pernyataan_standar, 140) }}</p>
                                        @endif
                                    </div>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        @empty
                        <div class="px-5 py-12 text-center">
                            <p class="text-sm text-slate-400">Belum ada standar di kategori {{ $kategoriList[$activeKategori]['label'] }}.</p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Bottom action bar --}}
        <div class="mt-6 flex items-center justify-between bg-white border border-slate-200 rounded-xl p-4">
            <p class="text-sm text-slate-500">
                <strong>{{ count($scope_standar_ids) }}</strong> standar scope ·
                <strong>{{ count($tim_auditor_ids) + ($lead_auditor_id ? 1 : 0) }}</strong> auditor
            </p>
            <div class="flex items-center gap-3">
                <a href="{{ route('ami.jadwal.index', ['periode' => $ami_periode_id]) }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</a>
                <button type="submit" class="px-6 py-2 text-sm font-semibold text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">{{ $jadwal ? 'Simpan Perubahan' : 'Simpan Jadwal' }}</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </button>
            </div>
        </div>
    </form>
</div>
