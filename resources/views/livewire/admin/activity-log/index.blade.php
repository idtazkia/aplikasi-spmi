<div class="max-w-6xl mx-auto px-4 py-6" style="font-family:'Lexend Deca',sans-serif;">

    <div class="mb-6">
        <h1 class="text-2xl font-semibold" style="color:#0E1F33;">Log Aktivitas Pengguna</h1>
        <p class="text-sm mt-1" style="color:#5B6B7E;">Riwayat aktivitas: perubahan data (sebelum → sesudah) &amp; kunjungan menu tiap pengguna.</p>
    </div>

    {{-- Filter --}}
    <div class="bg-white border rounded-xl p-4 mb-5" style="border-color:#E4E2DB;">
        <div class="flex flex-wrap gap-3 items-end">
            <div>
                <label class="block text-xs font-medium mb-1" style="color:#5B6B7E;">Pengguna</label>
                <select wire:model.live="filterUser" class="px-3 py-2 border border-slate-300 rounded-lg text-sm" style="min-width:180px;">
                    <option value="">Semua pengguna</option>
                    @foreach($users as $u)<option value="{{ $u->id }}">{{ $u->nama_lengkap ?: $u->email }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1" style="color:#5B6B7E;">Jenis Aktivitas</label>
                <select wire:model.live="filterEvent" class="px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    <option value="">Semua</option>
                    <option value="created">Tambah</option>
                    <option value="updated">Ubah</option>
                    <option value="deleted">Hapus</option>
                    <option value="navigasi">Buka Menu</option>
                    <option value="auth">Login/Logout</option>
                    <option value="rbac">Role &amp; Izin</option>
                    <option value="konteks">Ganti Konteks</option>
                    <option value="ekspor">Ekspor/Unduh</option>
                    <option value="approval">Approval/Persetujuan</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1" style="color:#5B6B7E;">Dari</label>
                <input wire:model.live="filterDari" type="date" class="px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1" style="color:#5B6B7E;">Sampai</label>
                <input wire:model.live="filterSampai" type="date" class="px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
            <div class="flex-1 min-w-40">
                <label class="block text-xs font-medium mb-1" style="color:#5B6B7E;">Cari objek/keterangan</label>
                <input wire:model.live.debounce.400ms="search" type="text" placeholder="cth. Monev, Temuan…" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
            <button wire:click="resetFilter" class="px-3 py-2 text-sm rounded-lg" style="background:#f1f5f9;color:#5B6B7E;">Reset</button>
        </div>
    </div>

    {{-- Tabel --}}
    <div class="bg-white border rounded-xl overflow-hidden" style="border-color:#E4E2DB;">
        <table class="w-full text-sm">
            <thead>
                <tr style="background:#FAFAF7;color:#5B6B7E;">
                    <th class="text-left font-medium px-4 py-2.5">Waktu</th>
                    <th class="text-left font-medium px-4 py-2.5">Pengguna</th>
                    <th class="text-left font-medium px-4 py-2.5">Aksi</th>
                    <th class="text-left font-medium px-4 py-2.5">Objek / Keterangan</th>
                    <th class="px-4 py-2.5 w-10"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $a)
                    @php [$lbl, $tc, $bc] = $this->aksi($a); $bisaExpand = $a->log_name !== 'navigasi' && !empty($a->properties['attributes'] ?? $a->properties['old'] ?? null); @endphp
                    <tr style="border-top:1px solid #EFEDE7;">
                        <td class="px-4 py-2.5 whitespace-nowrap" style="color:#5B6B7E;">{{ $a->created_at->translatedFormat('d M Y H:i') }}</td>
                        <td class="px-4 py-2.5" style="color:#0E1F33;">{{ $a->causer?->nama_lengkap ?? $a->causer?->email ?? 'Sistem' }}</td>
                        <td class="px-4 py-2.5"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold" style="background:{{ $bc }};color:{{ $tc }};">{{ $lbl }}</span></td>
                        <td class="px-4 py-2.5" style="color:#0E1F33;">
                            {{ $this->objek($a) }}
                            @if($a->description && $a->log_name !== 'navigasi')<span class="block text-xs" style="color:#8594A6;">{{ $a->description }}</span>@endif
                        </td>
                        <td class="px-4 py-2.5 text-right">
                            @if($bisaExpand)
                            <button wire:click="toggleExpand({{ $a->id }})" class="text-xs" style="color:#2451a8;">{{ $expandId === $a->id ? 'Tutup' : 'Detail' }}</button>
                            @endif
                        </td>
                    </tr>
                    @if($expandId === $a->id && $bisaExpand)
                    <tr style="background:#FBFAF7;">
                        <td colspan="5" class="px-4 py-3">
                            @php $old = $a->properties['old'] ?? []; $new = $a->properties['attributes'] ?? []; $keys = array_keys($new ?: $old); @endphp
                            <table class="w-full text-xs" style="border:1px solid #E4E2DB;">
                                <thead><tr style="background:#FAFAF7;color:#8594A6;">
                                    <th class="text-left font-medium px-2 py-1.5">Kolom</th>
                                    <th class="text-left font-medium px-2 py-1.5">Sebelum</th>
                                    <th class="text-left font-medium px-2 py-1.5">Sesudah</th>
                                </tr></thead>
                                <tbody>
                                    @foreach($keys as $k)
                                    <tr style="border-top:1px solid #EFEDE7;">
                                        <td class="px-2 py-1.5 font-medium" style="color:#5B6B7E;">{{ $k }}</td>
                                        <td class="px-2 py-1.5" style="color:#b91c1c;">{{ \Illuminate\Support\Str::limit(is_scalar($old[$k] ?? null) ? (string)($old[$k] ?? '—') : json_encode($old[$k] ?? null), 200) ?: '—' }}</td>
                                        <td class="px-2 py-1.5" style="color:#15803d;">{{ \Illuminate\Support\Str::limit(is_scalar($new[$k] ?? null) ? (string)($new[$k] ?? '—') : json_encode($new[$k] ?? null), 200) ?: '—' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </td>
                    </tr>
                    @endif
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center" style="color:#8594A6;">Belum ada aktivitas sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
</div>
