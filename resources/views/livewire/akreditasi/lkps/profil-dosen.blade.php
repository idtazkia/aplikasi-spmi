<div class="max-w-6xl mx-auto px-4 py-6" style="font-family:'Lexend Deca',sans-serif;">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-semibold" style="color:#0E1F33;">Profil Dosen</h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">
                Data Tridharma dosen homebase langsung dari <strong>SISTER</strong> Kemdiktisaintek.
            </p>
        </div>
        <div class="flex items-end gap-3">
            <div>
                <label class="text-xs font-medium block mb-1" style="color:#5B6B7E;">Program Studi</label>
                <select wire:model.live="prodiId"
                    class="rounded-lg text-sm px-3 py-2 focus:outline-none focus:ring-2"
                    style="border:1px solid #E4E2DB;background:#FBFAF7;color:#0E1F33;min-width:280px;">
                    <option value="">— pilih program studi —</option>
                    @foreach($prodis as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }} ({{ strtoupper($p->jenjang) }})</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    @if(! $configured)
        <div class="rounded-xl px-4 py-3 text-sm flex items-start gap-2"
             style="background:#FEF2F2;border:1px solid #FBD5D5;color:#b91c1c;">
            <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>Konektor SISTER belum dikonfigurasi. Isi kredensial <code>SISTER_*</code> di <code>.env</code> dan aktifkan <code>SISTER_ENABLED=true</code>.</span>
        </div>
    @else

        @if(!$prodi)
            <div class="rounded-2xl px-6 py-16 text-center" style="border:1px dashed #E4E2DB;background:#FBFAF7;">
                <p class="text-sm" style="color:#8594A6;">Pilih program studi untuk melihat daftar dosen homebase.</p>
            </div>
        @elseif(empty($prodi->id_prodi_pddikti))
            <div class="rounded-xl px-4 py-3 text-sm flex items-start gap-2"
                 style="background:#FFF7ED;border:1px solid #F9D9BC;color:#9A5314;">
                <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Prodi <strong>{{ $prodi->nama }}</strong> belum memiliki ID PDDikti. Setel dulu di menu <strong>Data Metrik LKPS</strong> agar daftar dosen dapat ditarik.</span>
            </div>
        @else

        <div wire:loading.flex wire:target="prodiId,selectedNidn,refresh"
             class="items-center gap-2 text-sm mb-4" style="color:#2451a8;">
            <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path fill="currentColor" d="M12 2a10 10 0 0110 10h-3a7 7 0 00-7-7V2z"/></svg>
            Mengambil data dari SISTER…
        </div>

        <div class="grid lg:grid-cols-[320px_1fr] gap-6" wire:loading.remove wire:target="prodiId">
            {{-- Daftar dosen --}}
            <div class="rounded-2xl overflow-hidden self-start" style="border:1px solid #E4E2DB;">
                <div class="flex items-center justify-between px-4 py-3" style="background:#FAFAF7;">
                    <span class="text-xs font-semibold uppercase tracking-wide" style="color:#8594A6;">
                        Dosen Homebase ({{ $dosenList->count() }})
                    </span>
                    <button type="button" wire:click="refresh" title="Tarik ulang dari SISTER"
                        class="text-xs" style="color:#2451a8;">Segarkan</button>
                </div>
                <div style="max-height:60vh;overflow-y:auto;">
                    @forelse($dosenList as $d)
                        <button type="button" wire:click="pilihDosen('{{ $d['nidn'] }}')"
                            class="w-full text-left px-4 py-3 flex flex-col gap-0.5"
                            style="border-top:1px solid #EFEDE7;background:{{ $selectedNidn === $d['nidn'] ? '#EDF2FB' : '#fff' }};">
                            <span class="text-sm font-medium truncate" style="color:{{ $selectedNidn === $d['nidn'] ? '#2451a8' : '#0E1F33' }};">{{ $d['nama'] }}</span>
                            <span class="text-xs" style="color:#8594A6;">NIDN {{ $d['nidn'] }}</span>
                        </button>
                    @empty
                        <p class="px-4 py-6 text-sm text-center" style="color:#8594A6;">Tidak ada dosen homebase aktif.</p>
                    @endforelse
                </div>
            </div>

            {{-- Detail profil --}}
            <div wire:loading.remove wire:target="selectedNidn,refresh">
                @if($selectedNidn === '')
                    <div class="rounded-2xl px-6 py-16 text-center h-full flex items-center justify-center" style="border:1px dashed #E4E2DB;background:#FBFAF7;">
                        <p class="text-sm" style="color:#8594A6;">Pilih dosen di kiri untuk melihat profil Tridharma-nya.</p>
                    </div>
                @elseif(!$profil)
                    <div class="rounded-xl px-4 py-3 text-sm flex items-start gap-2"
                         style="background:#FFF7ED;border:1px solid #F9D9BC;color:#9A5314;">
                        <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>NIDN <strong>{{ $selectedNidn }}</strong> tidak ditemukan di SISTER. Pastikan NIDN dosen valid &amp; terdaftar.</span>
                    </div>
                @else
                    {{-- Identitas --}}
                    <div class="rounded-2xl p-5 mb-4" style="border:1px solid #E4E2DB;background:#fff;">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-xl font-semibold" style="color:#0E1F33;">{{ $profil['identitas']['nama'] }}</h2>
                                <div class="text-sm mt-1 flex flex-wrap gap-x-4 gap-y-0.5" style="color:#5B6B7E;">
                                    <span>NIDN {{ $profil['identitas']['nidn'] }}</span>
                                    @if($profil['identitas']['nip'] !== '-')<span>NIP {{ $profil['identitas']['nip'] }}</span>@endif
                                    @if($profil['identitas']['jk'] !== '-')<span>{{ $profil['identitas']['jk'] }}</span>@endif
                                </div>
                            </div>
                            <div class="flex flex-col items-end gap-1.5 flex-shrink-0">
                                @if($profil['jabatan_terkini'])
                                    <span class="text-xs font-medium px-2.5 py-1 rounded-full" style="background:#EDF2FB;color:#1d4ed8;">{{ ucwords(strtolower($profil['jabatan_terkini'])) }}</span>
                                @endif
                                @if($profil['serdos']['bersertifikat'])
                                    <span class="text-xs font-medium px-2.5 py-1 rounded-full" style="background:#DCFCE7;color:#15803d;">Sertifikasi Pendidik</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Ringkasan Tridharma --}}
                    <div class="grid grid-cols-3 gap-4 mb-4">
                        @foreach([['Publikasi','publikasi'],['Penelitian','penelitian'],['Pengabdian','pengabdian']] as [$label,$key])
                            <div class="rounded-2xl p-4 text-center" style="border:1px solid #E4E2DB;background:#FBFAF7;">
                                <div class="text-2xl font-semibold" style="color:#2451a8;">{{ $profil[$key]['count'] }}</div>
                                <div class="text-xs mt-1" style="color:#5B6B7E;">{{ $label }}</div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Pendidikan --}}
                    <div class="rounded-2xl overflow-hidden mb-4" style="border:1px solid #E4E2DB;">
                        <div class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wide" style="background:#FAFAF7;color:#8594A6;">Riwayat Pendidikan</div>
                        <table class="w-full text-sm">
                            <tbody>
                                @forelse($profil['pendidikan'] as $p)
                                    <tr style="border-top:1px solid #EFEDE7;">
                                        <td class="px-4 py-2.5 whitespace-nowrap" style="color:#2451a8;font-weight:500;width:60px;">{{ $p['jenjang'] }}</td>
                                        <td class="px-4 py-2.5" style="color:#0E1F33;">
                                            {{ $p['bidang'] }}
                                            <span style="color:#8594A6;">— {{ $p['pt'] }}</span>
                                            @if($p['gelar'] !== '-') <span style="color:#5B6B7E;">({{ $p['gelar'] }})</span>@endif
                                        </td>
                                        <td class="px-4 py-2.5 text-right whitespace-nowrap" style="color:#8594A6;">{{ $p['tahun'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td class="px-4 py-4 text-center" style="color:#8594A6;">Data pendidikan tidak tersedia di SISTER.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Sertifikasi + Jabatan --}}
                    <div class="grid md:grid-cols-2 gap-4 mb-4">
                        <div class="rounded-2xl p-4" style="border:1px solid #E4E2DB;background:#fff;">
                            <div class="text-xs font-semibold uppercase tracking-wide mb-2" style="color:#8594A6;">Sertifikasi Pendidik</div>
                            @if($profil['serdos']['bersertifikat'])
                                <p class="text-sm" style="color:#0E1F33;">Bersertifikat @if($profil['serdos']['tahun'] !== '-')({{ $profil['serdos']['tahun'] }})@endif</p>
                                @if($profil['serdos']['bidang'] !== '-')<p class="text-xs mt-1" style="color:#5B6B7E;">Bidang: {{ $profil['serdos']['bidang'] }}</p>@endif
                            @else
                                <p class="text-sm" style="color:#8594A6;">Belum bersertifikat / tidak tercatat.</p>
                            @endif
                        </div>
                        <div class="rounded-2xl p-4" style="border:1px solid #E4E2DB;background:#fff;">
                            <div class="text-xs font-semibold uppercase tracking-wide mb-2" style="color:#8594A6;">Jabatan Fungsional</div>
                            @forelse($profil['jabatan_riwayat'] as $j)
                                <div class="flex items-center justify-between text-sm py-0.5">
                                    <span style="color:#0E1F33;">{{ ucwords(strtolower($j['jabatan'])) }}</span>
                                    <span class="text-xs" style="color:#8594A6;">{{ $j['tmt'] }}</span>
                                </div>
                            @empty
                                <p class="text-sm" style="color:#8594A6;">Tidak tercatat di SISTER.</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- Portofolio detail --}}
                    @foreach([['Publikasi','publikasi'],['Penelitian','penelitian'],['Pengabdian kepada Masyarakat','pengabdian']] as [$label,$key])
                        @if(!empty($profil[$key]['items']))
                        <div class="rounded-2xl overflow-hidden mb-4" style="border:1px solid #E4E2DB;">
                            <div class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wide flex justify-between" style="background:#FAFAF7;color:#8594A6;">
                                <span>{{ $label }}</span>
                                <span>{{ $profil[$key]['count'] }} total{{ $profil[$key]['count'] > count($profil[$key]['items']) ? ' · 15 terbaru' : '' }}</span>
                            </div>
                            <table class="w-full text-sm">
                                <tbody>
                                    @foreach($profil[$key]['items'] as $it)
                                        <tr style="border-top:1px solid #EFEDE7;">
                                            <td class="px-4 py-2.5" style="color:#0E1F33;">{{ $it['judul'] }}</td>
                                            <td class="px-4 py-2.5 text-right whitespace-nowrap" style="color:#8594A6;width:70px;">{{ $it['tahun'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @endif
                    @endforeach
                @endif
            </div>
        </div>

        @endif
    @endif

</div>
