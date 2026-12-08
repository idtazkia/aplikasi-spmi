<div class="w-full max-w-4xl">
    @section('title', 'Narasi Laporan AMI')

    {{-- Header --}}
    <div class="mb-5">
        <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
            <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span> Laporan AMI
        </span>
        <h1 class="mt-1.5 text-2xl font-bold" style="color:#0E1F33;">Narasi Laporan AMI (Jilid)</h1>
        <p class="text-sm mt-1" style="color:#5B6B7E;">Isi Temuan Positif & Kesimpulan Audit tiap auditi, serta Kesimpulan Umum periode. Menjadi isi Laporan AMI jilid saat dicetak.</p>
    </div>

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" x-transition
         class="fixed top-5 right-5 z-50 flex items-center gap-2.5 px-4 py-3 rounded-xl shadow-lg text-sm font-medium"
         style="background:#16a34a;color:#fff;">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    {{-- Periode --}}
    <div class="mb-5 flex items-center gap-3">
        <label class="text-sm font-medium text-slate-700">Periode AMI</label>
        <select wire:model.live="periodeId" class="px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
            @foreach($periodes as $p)<option value="{{ $p->id }}">{{ $p->nama }}</option>@endforeach
        </select>
        @if($periodeId && ($bisaKesimpulanUmum || auth()->user()->isKetuaAuditor()))
        <a href="{{ route('ami.laporan.jilid', $periodeId) }}" target="_blank" rel="noopener"
           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-white text-sm font-semibold" style="background:#f07820">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Cetak Laporan Jilid
        </a>
        <a href="{{ route('ami.laporan.jilid-docx', $periodeId) }}"
           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-white text-sm font-semibold" style="background:#2451a8" title="Unduh versi Word (.docx) yang bisa diedit">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Unduh Word (.docx)
        </a>
        @endif
        @if($bisaKesimpulanUmum || auth()->user()->isKetuaAuditor())
        <a href="{{ route('ami.laporan.index') }}" class="ml-auto text-sm text-slate-500 hover:text-slate-700">← Kembali ke Laporan</a>
        @endif
    </div>

    {{-- Kesimpulan Umum periode (level institusi — hanya LPM/pengelola) --}}
    @if($bisaKesimpulanUmum)
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden mb-6" style="border-left:4px solid #2451a8">
        <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#f8fafc">
            <h3 class="text-sm font-bold" style="color:#2451a8">Kesimpulan Umum (Pendahuluan 1.6)</h3>
        </div>
        <div class="px-5 py-4">
            <textarea wire:model="kesimpulan_umum" rows="8" placeholder="Ringkasan menyeluruh: kategori KTS (Observasi/Minor/Mayor), catatan per standar (Tata Kelola, Keuangan, SDM, Tata Pamong, Pendidikan), dsb."
                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
            <div class="mt-2 flex justify-end">
                <button wire:click="simpanKesimpulanUmum" wire:loading.attr="disabled" wire:target="simpanKesimpulanUmum"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-white text-sm font-semibold disabled:opacity-60" style="background:#2451a8">
                    <span wire:loading.remove wire:target="simpanKesimpulanUmum">Simpan Kesimpulan Umum</span>
                    <span wire:loading wire:target="simpanKesimpulanUmum">Menyimpan...</span>
                </button>
            </div>
        </div>
    </div>
    @else
    <div class="mb-6 px-4 py-3 rounded-lg text-sm" style="background:#EEF3FE;color:#1D4ED8;border:1px solid #C9D7F5">
        <b>Ketua Tim Auditor.</b> Isi <b>Temuan Positif</b> &amp; <b>Kesimpulan Audit</b> untuk unit yang Anda audit di bawah. Laporan jilid resmi dirakit &amp; diterbitkan LPM.
    </div>
    @endif

    {{-- Per-auditi --}}
    <h3 class="text-sm font-bold text-slate-700 mb-3">Narasi per Auditi ({{ $auditiList->count() }} unit)</h3>
    <div class="space-y-4">
        @forelse($auditiList as $unit)
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" wire:key="aud-{{ $unit->id }}">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between gap-2 flex-wrap" style="background:#fafaf7">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-sm font-bold text-slate-800">{{ $unit->nama_unit }}</span>
                    <span class="text-[11px] px-2 py-0.5 rounded-full" style="background:#eff4ff;color:#2451a8">{{ $temuanCount->get($unit->id, 0) }} temuan</span>
                </div>
                @php $si = $savedInfo->get($unit->id); @endphp
                @if($si)
                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1 rounded-full" style="background:#dcfce7;color:#166534" title="Disimpan {{ $si->updated_at?->translatedFormat('d M Y, H:i') }} oleh {{ $si->creator?->nama_lengkap ?? '—' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Tersimpan {{ $si->updated_at?->translatedFormat('d M Y, H:i') }} · {{ $si->creator?->nama_lengkap ?? '—' }}
                </span>
                @endif
            </div>
            <div class="px-5 py-4 space-y-3">
                @php $sr = $saran[$unit->id] ?? ['temuan_positif' => '', 'kesimpulan_audit' => '']; @endphp
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Temuan Positif</label>
                    <textarea wire:model="narasi.{{ $unit->id }}.temuan_positif" rows="3" placeholder="Hal-hal baik yang ditemukan (satu per baris)…"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                    @if(!empty($sr['temuan_positif']))
                    <div class="mt-1.5 rounded-lg p-2.5" style="background:#F4F8FF;border:1px solid #C9D7F5">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <span class="text-[11px] font-bold" style="color:#1D4ED8">💡 Saran dari hasil audit</span>
                            <button wire:click="pakaiSaran({{ $unit->id }}, 'temuan_positif')"
                                @if(!empty($narasi[$unit->id]['temuan_positif'] ?? '')) wire:confirm="Ganti isi Temuan Positif dengan saran ini?" @endif
                                class="text-[11px] font-bold px-2.5 py-1 rounded-md text-white" style="background:#1D4ED8">Gunakan saran</button>
                        </div>
                        <div class="text-[12px] leading-relaxed whitespace-pre-line" style="color:#44536E">{{ $sr['temuan_positif'] }}</div>
                    </div>
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Kesimpulan Audit</label>
                    <textarea wire:model="narasi.{{ $unit->id }}.kesimpulan_audit" rows="4" placeholder="Kesimpulan/rekomendasi untuk auditi ini…"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                    @if(!empty($sr['kesimpulan_audit']))
                    <div class="mt-1.5 rounded-lg p-2.5" style="background:#F4F8FF;border:1px solid #C9D7F5">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <span class="text-[11px] font-bold" style="color:#1D4ED8">💡 Saran dari hasil audit</span>
                            <button wire:click="pakaiSaran({{ $unit->id }}, 'kesimpulan_audit')"
                                @if(!empty($narasi[$unit->id]['kesimpulan_audit'] ?? '')) wire:confirm="Ganti isi Kesimpulan Audit dengan saran ini?" @endif
                                class="text-[11px] font-bold px-2.5 py-1 rounded-md text-white" style="background:#1D4ED8">Gunakan saran</button>
                        </div>
                        <div class="text-[12px] leading-relaxed whitespace-pre-line" style="color:#44536E">{{ $sr['kesimpulan_audit'] }}</div>
                    </div>
                    @endif
                </div>
                <div class="flex justify-end">
                    <button wire:click="simpanAuditi({{ $unit->id }})" wire:loading.attr="disabled" wire:target="simpanAuditi({{ $unit->id }})"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-white text-sm font-semibold disabled:opacity-60" style="background:#16a34a">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Simpan
                    </button>
                </div>
            </div>
        </div>
        @empty
        <p class="text-sm text-slate-400 py-6 text-center bg-white rounded-xl border border-slate-200">Belum ada jadwal/auditi pada periode ini.</p>
        @endforelse
    </div>
</div>
