<div>
    @section('title', 'Manajemen Pengguna')
    @section('breadcrumb')
        <span class="text-slate-400">Administrasi</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Manajemen Pengguna</span>
    @endsection

    {{-- Flash --}}
    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('error') }}
    </div>
    @endif

    {{-- Header --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Administrasi
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Manajemen <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Pengguna</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Kelola akun pengguna dan hak akses sistem</p>
        </div>
        <div class="flex items-center gap-2">
            <button wire:click="openImport"
                class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                Impor Massal
            </button>
            <button wire:click="openCreate"
                class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium"
                style="background-color:#f07820"
                onmouseover="this.style.backgroundColor='#d96010'"
                onmouseout="this.style.backgroundColor='#f07820'">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Pengguna
            </button>
        </div>
    </div>

    {{-- Filters --}}
    <div class="flex flex-col sm:flex-row gap-3 mb-4">
        <div class="relative flex-1 max-w-xs">
            <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama, email, NIP..."
                class="pl-9 pr-4 py-2 border border-slate-300 rounded-lg text-sm w-full focus:outline-none"
                onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                onblur="this.style.borderColor=''; this.style.boxShadow=''">
        </div>
        <select wire:model.live="filterRole"
            class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
            onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
            <option value="">Semua Role</option>
            @foreach($roles as $role)
            <option value="{{ $role->name }}">{{ \App\Models\User::roleName($role->name) }}</option>
            @endforeach
        </select>
    </div>

    {{-- Table --}}
    <div class="panel">
        <table class="spmi-table spmi-cards">
            <thead>
                <tr>
                    <th>Pengguna</th>
                    <th>NIP</th>
                    <th>Unit Kerja</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="">
                @forelse($users as $user)
                <tr class="hover:bg-slate-50 transition-colors {{ $user->id === auth()->id() ? 'ring-1 ring-inset ring-blue-100' : '' }}">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0"
                                 style="background-color:#2451a8">
                                {{ strtoupper(substr($user->nama_lengkap, 0, 1)) }}
                            </div>
                            <div>
                                <div class="font-medium text-slate-800">
                                    {{ $user->nama_lengkap }}
                                    @if($user->id === auth()->id())
                                    <span class="ml-1 text-xs px-1.5 py-0.5 rounded" style="background-color:#eff4ff;color:#2451a8;">Anda</span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-400">{{ $user->email }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 font-mono text-xs text-slate-500" data-label="NIP">{{ $user->nip ?? '—' }}</td>
                    <td class="px-4 py-3 text-slate-600 text-xs" data-label="Unit Kerja">
                        @php $extra = $user->units->reject(fn($u) => (int) $u->id === (int) $user->unit_kerja_id); @endphp
                        <div>{{ $user->unitKerja?->nama_unit ?? '—' }}</div>
                        @if($extra->isNotEmpty())
                        <div class="mt-1 flex flex-wrap gap-1">
                            @foreach($extra as $u)
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium" style="background:#eff4ff;color:#2451a8;" title="Unit tambahan">+ {{ $u->nama_unit }}</span>
                            @endforeach
                        </div>
                        @endif
                    </td>
                    <td class="px-4 py-3" data-label="Role">
                        @foreach($user->roles as $role)
                        @php
                            $roleStyles = [
                                'admin'          => 'background-color:#fef3c7;color:#92400e;',
                                'lpm'            => 'background-color:#dbeafe;color:#1d4ed8;',
                                'pimpinan_universitas' => 'background-color:#fef9c3;color:#a16207;',
                                'wakil_rektor'   => 'background-color:#ecfeff;color:#0e7490;',
                                'pimpinan_unit'  => 'background-color:#f0fdf4;color:#15803d;',
                                'dosen'          => 'background-color:#f5f3ff;color:#6d28d9;',
                                'staf'           => 'background-color:#fff7ed;color:#c2410c;',
                            ];
                        @endphp
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                              style="{{ $roleStyles[$role->name] ?? 'background-color:#f1f5f9;color:#64748b;' }}">
                            {{ \App\Models\User::roleName($role->name) }}
                        </span>
                        @endforeach
                    </td>
                    <td class="px-4 py-3" data-label="Status">
                        @if($user->id !== auth()->id())
                        <button wire:click="toggleActive({{ $user->id }})"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium transition-colors
                                {{ $user->is_active ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $user->is_active ? 'bg-green-500' : 'bg-slate-400' }}"></span>
                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>
                        @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>Aktif
                        </span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap" data-label="Aksi">
                        <button wire:click="openEdit({{ $user->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Edit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        @if($user->id !== auth()->id())
                        <button wire:click="confirmDelete({{ $user->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50 transition-colors" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-4 py-10 text-center text-slate-400">
                        <svg class="mx-auto mb-2 opacity-30" width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        Tidak ada pengguna ditemukan.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        @if($users->hasPages())
        <div class="px-4 py-3 border-t border-slate-200">
            {{ $users->links() }}
        </div>
        @endif
    </div>

    {{-- Create/Edit Modal --}}
    <div x-data x-show="$wire.showModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10 rounded-t-xl">
                <h3 class="font-semibold text-slate-800">{{ $editingId ? 'Edit Pengguna' : 'Tambah Pengguna' }}</h3>
                <button @click="$wire.showModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Lengkap <span class="text-red-500">*</span></label>
                    <input wire:model="nama_lengkap" type="text" placeholder="cth. Ahmad Fauzi, M.Kom"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('nama_lengkap') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    @error('nama_lengkap') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Email <span class="text-red-500">*</span></label>
                        <input wire:model="email" type="email" placeholder="nama@tazkia.ac.id"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('email') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        @error('email') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">NIP</label>
                        <input wire:model="nip" type="text" placeholder="198XXXXXX"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Kerja Utama <span class="text-red-500">*</span></label>
                        <select wire:model="unit_kerja_id"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('unit_kerja_id') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                            <option value="">-- Pilih --</option>
                            @foreach($unitKerjas as $uk)
                            <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                            @endforeach
                        </select>
                        @error('unit_kerja_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Role <span class="text-red-500">*</span></label>
                        <select wire:model="role"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('role') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                            <option value="">-- Pilih --</option>
                            @foreach($roles as $r)
                            <option value="{{ $r->name }}">{{ \App\Models\User::roleName($r->name) }}</option>
                            @endforeach
                        </select>
                        @error('role') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Unit tambahan (pejabat multi-unit) --}}
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Tambahan <span class="text-[10px] font-normal text-slate-400">(opsional — bila menjabat di lebih dari 1 unit)</span></label>
                    <div class="max-h-36 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-1 bg-slate-50 rounded-lg p-2" style="border:1px solid #e2e8f0;">
                        @foreach($unitKerjas as $uk)
                            @if((string) $uk->id !== (string) $unit_kerja_id)
                            <label class="flex items-center gap-2 px-2 py-1 rounded hover:bg-white cursor-pointer text-sm">
                                <input type="checkbox" wire:model="extra_unit_ids" value="{{ $uk->id }}" class="rounded" style="accent-color:#2451a8;">
                                <span class="text-slate-700 truncate">{{ $uk->nama_unit }}</span>
                            </label>
                            @endif
                        @endforeach
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400">Setelah login, pengguna multi-unit akan diminta memilih konteks unit yang aktif.</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">
                        Password {{ $editingId ? '(kosongkan jika tidak diubah)' : '' }}
                        @if(!$editingId) <span class="text-red-500">*</span> @endif
                    </label>
                    <input wire:model="password" type="password" placeholder="{{ $editingId ? '••••••••' : 'Minimal 8 karakter' }}"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('password') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    @error('password') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center gap-2">
                    <input wire:model="is_active" type="checkbox" id="u_is_active" class="w-4 h-4 rounded" style="accent-color:#2451a8">
                    <label for="u_is_active" class="text-sm text-slate-700">Akun aktif</label>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showModal = false"
                        class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-5 py-2 text-sm font-medium text-white rounded-lg transition-colors"
                        style="background-color:#2451a8"
                        onmouseover="this.style.backgroundColor='#1d4492'"
                        onmouseout="this.style.backgroundColor='#2451a8'"
                        wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">Simpan</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Import Modal --}}
    <div x-data x-show="$wire.showImportModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showImportModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-3xl max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 sticky top-0 bg-white">
                <h3 class="font-semibold text-slate-800">Impor Massal Pengguna</h3>
                <button @click="$wire.showImportModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="px-6 py-5 space-y-4">
                {{-- Langkah & template --}}
                <div class="rounded-lg p-3 text-sm" style="background:#f8fafc;border:1px solid #e2e8f0">
                    <p class="text-slate-600 mb-2">Unggah file <strong>CSV</strong> atau <strong>XLSX</strong> dengan kolom: <code class="text-xs">nama_lengkap; email; nip; unit; role; password</code>. <span class="text-xs text-slate-500">(CSV pakai pemisah titik-koma <strong>;</strong>)</span></p>
                    <ul class="text-xs text-slate-500 list-disc ml-4 space-y-0.5 mb-2">
                        <li><strong>unit</strong> = kode atau nama unit kerja · <strong>role</strong> = admin / lpm / pimpinan_universitas / wakil_rektor / pimpinan_fakultas / pimpinan_prodi / pimpinan_unit / dosen / staf / asesor_internal</li>
                        <li><strong>password</strong> opsional — bila kosong akan dibuat otomatis dan ditampilkan di ringkasan.</li>
                    </ul>
                    <button wire:click="downloadTemplate" class="inline-flex items-center gap-1.5 text-xs font-semibold" style="color:#2451a8">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Unduh Template CSV
                    </button>
                </div>

                @if(!$imported)
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">File CSV / XLSX</label>
                    <input wire:model="importFile" type="file" accept=".csv,.xlsx,.txt"
                        class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700">
                    <div wire:loading wire:target="importFile" class="mt-1 text-xs text-blue-600">Membaca file…</div>
                    @error('importFile')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>
                @endif

                {{-- Pratinjau --}}
                @if(!empty($importRows) && !$imported)
                @php $valid = collect($importRows)->where('valid', true)->count(); $invalid = count($importRows) - $valid; @endphp
                <div class="flex items-center gap-3 text-sm">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md font-semibold" style="background:#dcfce7;color:#15803d">{{ $valid }} siap impor</span>
                    @if($invalid)<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md font-semibold" style="background:#fee2e2;color:#991b1b">{{ $invalid }} bermasalah</span>@endif
                </div>
                <div class="border border-slate-200 rounded-lg overflow-hidden max-h-72 overflow-y-auto">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-50 sticky top-0"><tr>
                            <th class="text-left p-2">#</th><th class="text-left p-2">Nama</th><th class="text-left p-2">Email</th>
                            <th class="text-left p-2">Unit</th><th class="text-left p-2">Role</th><th class="text-left p-2">Status</th>
                        </tr></thead>
                        <tbody>
                        @foreach($importRows as $r)
                            <tr class="border-t border-slate-100 {{ $r['valid'] ? '' : 'bg-red-50' }}">
                                <td class="p-2 text-slate-400">{{ $r['baris'] }}</td>
                                <td class="p-2">{{ $r['nama_lengkap'] }}</td>
                                <td class="p-2">{{ $r['email'] }}</td>
                                <td class="p-2">{{ $r['unit_label'] }}</td>
                                <td class="p-2">{{ $r['role'] }}</td>
                                <td class="p-2">
                                    @if($r['valid'])<span class="text-green-600 font-semibold">✓ Siap</span>
                                    @else<span class="text-red-600">{{ implode(', ', $r['errors']) }}</span>@endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @endif

                {{-- Ringkasan hasil --}}
                @if($imported && !empty($importStats))
                <div class="rounded-lg p-3 text-sm" style="background:#f0fdf4;border:1px solid #bbf7d0">
                    <p class="font-semibold text-green-800">Impor selesai: {{ $importStats['berhasil'] }} dibuat, {{ $importStats['gagal'] }} dilewati.</p>
                </div>
                @if(!empty($importStats['dibuat']))
                <div class="border border-slate-200 rounded-lg overflow-hidden max-h-72 overflow-y-auto">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-50 sticky top-0"><tr><th class="text-left p-2">Nama</th><th class="text-left p-2">Email</th><th class="text-left p-2">Password</th></tr></thead>
                        <tbody>
                        @foreach($importStats['dibuat'] as $d)
                            <tr class="border-t border-slate-100"><td class="p-2">{{ $d['nama'] }}</td><td class="p-2">{{ $d['email'] }}</td><td class="p-2 font-mono">{{ $d['password'] }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="text-xs text-amber-600">⚠ Simpan/bagikan password yang dibuat otomatis ini sekarang — tidak akan ditampilkan lagi.</p>
                @endif
                @endif
            </div>
            <div class="flex justify-end gap-3 px-6 py-4 border-t border-slate-100 sticky bottom-0 bg-white">
                <button @click="$wire.showImportModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Tutup</button>
                @if(!$imported)
                <button wire:click="runImport" wire:loading.attr="disabled" wire:target="runImport,importFile"
                    @disabled(empty($importRows) || collect($importRows)->where('valid', true)->isEmpty())
                    class="px-5 py-2 text-sm font-semibold text-white rounded-lg disabled:opacity-50" style="background:#2451a8">
                    <span wire:loading.remove wire:target="runImport">Impor {{ collect($importRows)->where('valid', true)->count() }} Pengguna</span>
                    <span wire:loading wire:target="runImport">Menyimpan…</span>
                </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Delete Modal --}}
    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Pengguna?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus permanen.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
