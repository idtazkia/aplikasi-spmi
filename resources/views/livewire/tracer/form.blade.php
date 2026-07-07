<div>
    @section('title', $alumni ? 'Edit Alumni' : 'Tambah Alumni')
    @section('breadcrumb')
        <a href="{{ route('tracer.index') }}" class="text-slate-400 hover:text-slate-600">Tracer Study</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ $alumni ? 'Edit' : 'Tambah' }}</span>
    @endsection

    <div class="mb-4">
        <a href="{{ route('tracer.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar Alumni
        </a>
    </div>

    <div class="mb-6">
        <h1 class="text-xl font-bold text-slate-800">{{ $alumni ? 'Edit Data Alumni' : 'Tambah Data Alumni' }}</h1>
        <p class="text-sm text-slate-500 mt-0.5">Data pelacakan alumni untuk mengukur kebermanfaatan pendidikan.</p>
    </div>

    <form wire:submit="save">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            {{-- Identitas --}}
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc"><h3 class="text-sm font-bold" style="color:#2451a8">Identitas Alumni</h3></div>
                <div class="px-5 py-4 space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">NIM</label>
                            <input wire:model="nim" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Lengkap <span class="text-red-500">*</span></label>
                            <input wire:model="nama_lengkap" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('nama_lengkap') border-red-400 @enderror">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Email</label>
                            <input wire:model="email" type="email" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">No HP</label>
                            <input wire:model="no_hp" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Program Studi <span class="text-red-500">*</span></label>
                        <select wire:model="program_studi_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            <option value="">-- Pilih Prodi --</option>
                            @foreach($prodis as $p) <option value="{{ $p->id }}">{{ $p->nama }}</option> @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Lulus <span class="text-red-500">*</span></label>
                            <input wire:model="tahun_lulus" type="number" min="1990" max="2099" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Lulus</label>
                            <input wire:model="tanggal_lulus" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">IPK</label>
                            <input wire:model="ipk" type="number" step="0.01" min="0" max="4" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Pekerjaan --}}
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #16a34a">
                <div class="px-5 py-3 border-b border-slate-100" style="background:#dcfce7"><h3 class="text-sm font-bold" style="color:#16a34a">Status Pekerjaan</h3></div>
                <div class="px-5 py-4 space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Status</label>
                            <select wire:model="status_pekerjaan" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="bekerja">Bekerja</option>
                                <option value="wirausaha">Wirausaha</option>
                                <option value="melanjutkan_studi">Melanjutkan Studi</option>
                                <option value="belum_bekerja">Belum Bekerja</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Masa Tunggu (bulan)</label>
                            <input wire:model="masa_tunggu_bulan" type="number" min="0" max="120" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Perusahaan / Institusi</label>
                        <input wire:model="nama_perusahaan" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Posisi/Jabatan</label>
                            <input wire:model="posisi_jabatan" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Jenis Perusahaan</label>
                            <select wire:model="jenis_perusahaan" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="swasta">Swasta</option>
                                <option value="bumn">BUMN</option>
                                <option value="pemerintahan">Pemerintahan</option>
                                <option value="pendidikan">Lembaga Pendidikan</option>
                                <option value="wirausaha">Wirausaha</option>
                                <option value="lembaga_internasional">Lembaga Internasional</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Kesesuaian Bidang</label>
                            <select wire:model="kesesuaian_bidang" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="sangat_sesuai">Sangat Sesuai</option>
                                <option value="sesuai">Sesuai</option>
                                <option value="kurang_sesuai">Kurang Sesuai</option>
                                <option value="tidak_sesuai">Tidak Sesuai</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Range Gaji</label>
                            <select wire:model="gaji_range" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="<3jt">&lt; Rp 3 juta</option>
                                <option value="3-5jt">Rp 3-5 juta</option>
                                <option value="5-7jt">Rp 5-7 juta</option>
                                <option value="7-10jt">Rp 7-10 juta</option>
                                <option value="10-15jt">Rp 10-15 juta</option>
                                <option value="15-25jt">Rp 15-25 juta</option>
                                <option value=">25jt">&gt; Rp 25 juta</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Kota</label>
                            <input wire:model="kota_kerja" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Provinsi</label>
                            <input wire:model="provinsi_kerja" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Negara</label>
                            <input wire:model="negara_kerja" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Catatan</label>
                        <textarea wire:model="catatan_alumni" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kepuasan Pengguna (opsional) --}}
        @if(!$alumni)
        <div class="mt-5">
            <label class="flex items-center gap-2 cursor-pointer">
                <input wire:model.live="tambah_kepuasan" type="checkbox" class="w-4 h-4" style="accent-color:#7c3aed">
                <span class="text-sm font-medium text-slate-700">Sekaligus tambahkan kuesioner kepuasan dari pengguna lulusan (atasan/HR perusahaan)</span>
            </label>
        </div>
        @endif

        @if($tambah_kepuasan)
        <div class="mt-3 bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #7c3aed">
            <div class="px-5 py-3 border-b border-slate-100" style="background:#ede9fe">
                <h3 class="text-sm font-bold" style="color:#7c3aed">Kuesioner Kepuasan Pengguna Lulusan</h3>
                <p class="text-xs text-slate-500 mt-0.5">Penilaian dari atasan/HR perusahaan tempat alumni bekerja (7 dimensi SN-Dikti, skala 1-5)</p>
            </div>
            <div class="px-5 py-4 space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Perusahaan Penilai</label>
                        <input wire:model="kp_nama_perusahaan" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Email Penilai</label>
                        <input wire:model="kp_email" type="email" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Atasan/Penilai</label>
                        <input wire:model="kp_nama_atasan" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Jabatan</label>
                        <input wire:model="kp_jabatan" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                </div>
                <div>
                    <p class="text-xs font-bold tracking-widest uppercase text-slate-500 mb-2">Penilaian 7 Dimensi (skala 1-5)</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach([
                            'kp_etika'        => 'Etika',
                            'kp_keahlian'     => 'Keahlian di Bidang Ilmu',
                            'kp_bahasa'       => 'Bahasa Asing',
                            'kp_teknologi'    => 'Penggunaan Teknologi',
                            'kp_komunikasi'   => 'Komunikasi',
                            'kp_kerjasama'    => 'Kerjasama Tim',
                            'kp_pengembangan' => 'Pengembangan Diri',
                        ] as $field => $label)
                        <div class="flex items-center gap-3">
                            <span class="text-sm text-slate-700 w-44">{{ $label }}</span>
                            <input wire:model="{{ $field }}" type="number" step="0.5" min="1" max="5" placeholder="1-5"
                                class="flex-1 px-3 py-1.5 border border-slate-300 rounded text-sm">
                        </div>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Catatan Penilai</label>
                    <textarea wire:model="kp_catatan" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Saran Pengembangan Lulusan</label>
                    <textarea wire:model="kp_saran" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                </div>
            </div>
        </div>
        @endif

        <div class="mt-6 flex items-center justify-end gap-3 bg-white border border-slate-200 rounded-xl p-4">
            <a href="{{ route('tracer.index') }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</a>
            <button type="submit" class="px-6 py-2 text-sm font-semibold text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">{{ $alumni ? 'Simpan Perubahan' : 'Simpan Data' }}</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
