<div class="max-w-6xl mx-auto px-4 py-6" style="font-family:'Lexend Deca',sans-serif;">

    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-5">
        <div>
            <h1 class="text-2xl font-semibold" style="color:#0E1F33;">Dampak Tridarma</h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">
                Laporan dampak <strong>Pendidikan</strong>, <strong>Penelitian</strong>, dan <strong>PkM</strong> serta keterkaitannya dengan siklus SPMI — per unit &amp; tahun akademik (Permendiktisaintek 39/2025).
            </p>
        </div>
        <button wire:click="openCreate" class="flex-shrink-0 inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-semibold" style="background:#2451a8;">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Laporan
        </button>
    </div>

    @if(session('success'))
    <div class="mb-4 rounded-xl px-4 py-3 text-sm" style="background:#ECFDF3;border:1px solid #B7E4C7;color:#15803d;">{{ session('success') }}</div>
    @endif

    {{-- Filter --}}
    <div class="bg-white border rounded-xl p-4 mb-5" style="border-color:#E4E2DB;">
        <div class="flex flex-wrap gap-3 items-end">
            <div>
                <label class="block text-xs font-medium mb-1" style="color:#5B6B7E;">Tahun Akademik</label>
                <select wire:model.live="filterTahun" class="px-3 py-2 border border-slate-300 rounded-lg text-sm" style="min-width:180px;">
                    <option value="">Semua</option>
                    @foreach($tahunList as $t)<option value="{{ $t->id }}">{{ $t->nama }}@if($t->is_aktif) — Aktif @endif</option>@endforeach
                </select>
            </div>
            @if($unitList->count() > 1)
            <div>
                <label class="block text-xs font-medium mb-1" style="color:#5B6B7E;">Unit</label>
                <select wire:model.live="filterUnit" class="px-3 py-2 border border-slate-300 rounded-lg text-sm" style="min-width:200px;">
                    <option value="">Semua Unit</option>
                    @foreach($unitList as $u)<option value="{{ $u->id }}">{{ $u->nama_unit }}</option>@endforeach
                </select>
            </div>
            @endif
        </div>
    </div>

    {{-- Daftar --}}
    <div class="bg-white border rounded-xl overflow-hidden" style="border-color:#E4E2DB;">
        <table class="w-full text-sm">
            <thead>
                <tr style="background:#FAFAF7;color:#5B6B7E;">
                    <th class="text-left font-medium px-4 py-2.5">Unit</th>
                    <th class="text-left font-medium px-4 py-2.5">Tahun Akademik</th>
                    <th class="text-center font-medium px-4 py-2.5">Kelengkapan</th>
                    <th class="text-left font-medium px-4 py-2.5">Diperbarui</th>
                    <th class="px-4 py-2.5"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $d)
                    @php $k = $d->kelengkapan(); $col = $k >= 4 ? ['#dcfce7','#15803d'] : ($k > 0 ? ['#fff4ec','#c2410c'] : ['#fee2e2','#991b1b']); @endphp
                    <tr style="border-top:1px solid #EFEDE7;">
                        <td class="px-4 py-2.5" style="color:#0E1F33;">{{ $d->unitKerja?->nama_unit ?? '—' }}</td>
                        <td class="px-4 py-2.5" style="color:#5B6B7E;">{{ $d->tahunAkademik?->nama ?? '—' }}</td>
                        <td class="px-4 py-2.5 text-center">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold" style="background:{{ $col[0] }};color:{{ $col[1] }};">{{ $k }}/4 bidang</span>
                        </td>
                        <td class="px-4 py-2.5 text-xs" style="color:#8594A6;">{{ $d->updated_at?->translatedFormat('d M Y H:i') }}</td>
                        <td class="px-4 py-2.5 text-right whitespace-nowrap">
                            <button wire:click="openEdit({{ $d->id }})" class="p-1.5 rounded text-slate-400 hover:text-blue-600 hover:bg-blue-50" title="Ubah">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <button wire:click="confirmDelete({{ $d->id }})" class="p-1.5 rounded text-slate-400 hover:text-red-600 hover:bg-red-50" title="Hapus">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center" style="color:#8594A6;">Belum ada laporan Dampak Tridarma. Klik <strong>Tambah Laporan</strong> untuk mulai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $items->links() }}</div>

    {{-- Modal form --}}
    <div x-data x-show="$wire.showModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showModal = false"></div>
        <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-2xl flex flex-col" style="max-height:90vh;">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                <h3 class="font-semibold text-slate-800">{{ $editingId ? 'Ubah' : 'Tambah' }} Laporan Dampak Tridarma</h3>
                <button @click="$wire.showModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4 overflow-y-auto">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Akademik <span class="text-red-500">*</span></label>
                        <select wire:model.live="form_tahun" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('form_tahun') border-red-400 @enderror">
                            <option value="">— pilih —</option>
                            @foreach($tahunList as $t)<option value="{{ $t->id }}">{{ $t->nama }}</option>@endforeach
                        </select>
                        @error('form_tahun') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Akademik <span class="text-red-500">*</span></label>
                        <select wire:model.live="form_unit" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('form_unit') border-red-400 @enderror">
                            <option value="">— pilih —</option>
                            @foreach($unitList as $u)<option value="{{ $u->id }}">{{ $u->nama_unit }}</option>@endforeach
                        </select>
                        @error('form_unit') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Panel data pendukung otomatis (dari LKPS/Tracer) --}}
                @if($dataPendukung)
                    @if(($dataPendukung['akademik'] ?? false) === false)
                    <div class="rounded-xl px-3 py-2.5 text-xs" style="background:#FFF7ED;border:1px solid #F9D9BC;color:#9A5314;">
                        Unit ini bukan unit akademik — tidak ada data Tridarma otomatis.
                    </div>
                    @else
                    <div class="rounded-xl p-3" style="background:#F6F8FC;border:1px solid #E4E2DB;">
                        <div class="flex items-center gap-1.5 mb-2">
                            <svg class="w-3.5 h-3.5" style="color:#2451a8;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span class="text-xs font-semibold" style="color:#2451a8;">Data Pendukung Otomatis</span>
                            <span class="text-[11px]" style="color:#8594A6;">(dari SISTER/LKPS &amp; Tracer — sebagai acuan menulis dampak)</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-center">
                            <div class="rounded-lg py-1.5" style="background:#fff;border:1px solid #E4E2DB;">
                                <div class="text-base font-semibold" style="color:#2451a8;">{{ number_format($dataPendukung['alumni']) }}</div>
                                <div class="text-[10px]" style="color:#5B6B7E;">Alumni terdata</div>
                            </div>
                            <div class="rounded-lg py-1.5" style="background:#fff;border:1px solid #E4E2DB;">
                                <div class="text-base font-semibold" style="color:#16a34a;">{{ $dataPendukung['bekerja_pct'] !== null ? $dataPendukung['bekerja_pct'].'%' : '–' }}</div>
                                <div class="text-[10px]" style="color:#5B6B7E;">Bekerja/wirausaha</div>
                            </div>
                            <div class="rounded-lg py-1.5" style="background:#fff;border:1px solid #E4E2DB;">
                                <div class="text-base font-semibold" style="color:#2451a8;">{{ number_format($dataPendukung['publikasi']) }}</div>
                                <div class="text-[10px]" style="color:#5B6B7E;">Publikasi</div>
                            </div>
                            <div class="rounded-lg py-1.5" style="background:#fff;border:1px solid #E4E2DB;">
                                <div class="text-base font-semibold" style="color:#2451a8;">{{ number_format($dataPendukung['penelitian']) }}</div>
                                <div class="text-[10px]" style="color:#5B6B7E;">Penelitian</div>
                            </div>
                            <div class="rounded-lg py-1.5" style="background:#fff;border:1px solid #E4E2DB;">
                                <div class="text-base font-semibold" style="color:#2451a8;">{{ number_format($dataPendukung['pkm']) }}</div>
                                <div class="text-[10px]" style="color:#5B6B7E;">PkM</div>
                            </div>
                        </div>
                    </div>
                    @endif
                @endif

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Dampak Bidang <span style="color:#2451a8;">Pendidikan</span></label>
                    <textarea wire:model="dampak_pendidikan" rows="3" placeholder="Uraikan dampak nyata bidang pendidikan (lulusan, pembelajaran, dsb.) & buktinya…" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Dampak Bidang <span style="color:#0d9488;">Penelitian</span></label>
                    <textarea wire:model="dampak_penelitian" rows="3" placeholder="Uraikan dampak hasil penelitian (publikasi, HKI, adopsi, dsb.)…" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Dampak Bidang <span style="color:#f07820;">Pengabdian kepada Masyarakat (PkM)</span></label>
                    <textarea wire:model="dampak_pkm" rows="3" placeholder="Uraikan dampak PkM bagi masyarakat/mitra…" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Keterkaitan dengan Siklus SPMI (PPEPP)</label>
                    <textarea wire:model="keterkaitan_spmi" rows="3" placeholder="Jelaskan bagaimana dampak di atas terkait dengan penetapan/pelaksanaan/evaluasi/pengendalian/peningkatan standar…" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-semibold text-white rounded-lg" style="background:#2451a8" wire:loading.attr="disabled" wire:target="save">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete modal --}}
    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
            <h3 class="font-semibold text-slate-800 mb-2">Hapus Laporan</h3>
            <p class="text-sm text-slate-500 mb-6">Laporan Dampak Tridarma "<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus.</p>
            <div class="flex justify-end gap-3">
                <button @click="$wire.showDeleteModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="px-5 py-2 text-sm font-semibold text-white rounded-lg" style="background:#dc2626">Hapus</button>
            </div>
        </div>
    </div>
</div>
