<div class="max-w-6xl mx-auto px-4 py-6" style="font-family:'Lexend Deca',sans-serif;">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-semibold" style="color:#0E1F33;">Dashboard Tridharma Dosen</h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">
                Rekap kinerja Tridharma dosen homebase dari <strong>SISTER</strong> Kemdiktisaintek.
            </p>
        </div>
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

    @if(! $configured)
        <div class="rounded-xl px-4 py-3 text-sm flex items-start gap-2"
             style="background:#FEF2F2;border:1px solid #FBD5D5;color:#b91c1c;">
            <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>Konektor SISTER belum dikonfigurasi. Isi kredensial <code>SISTER_*</code> di <code>.env</code> dan aktifkan <code>SISTER_ENABLED=true</code>.</span>
        </div>
    @elseif(! $prodi)
        <div class="rounded-2xl px-6 py-16 text-center" style="border:1px dashed #E4E2DB;background:#FBFAF7;">
            <p class="text-sm" style="color:#8594A6;">Pilih program studi untuk melihat rekap Tridharma dosennya.</p>
        </div>
    @elseif(empty($prodi->id_prodi_pddikti))
        <div class="rounded-xl px-4 py-3 text-sm flex items-start gap-2"
             style="background:#FFF7ED;border:1px solid #F9D9BC;color:#9A5314;">
            <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>Prodi <strong>{{ $prodi->nama }}</strong> belum memiliki ID PDDikti. Setel dulu di menu <strong>Data Metrik LKPS</strong>.</span>
        </div>
    @elseif(! $loaded)
        <div class="rounded-2xl px-6 py-14 text-center" style="border:1px dashed #E4E2DB;background:#FBFAF7;">
            <p class="text-sm mb-4" style="color:#5B6B7E;">
                Rekap menarik data seluruh dosen homebase <strong>{{ $prodi->nama }}</strong> dari SISTER — proses ini butuh beberapa saat.
            </p>
            <button type="button" wire:click="muatRekap"
                class="text-sm font-medium px-5 py-2.5 rounded-lg"
                style="background:#2451a8;color:#fff;border:1px solid #2451a8;">
                <span wire:loading.remove wire:target="muatRekap">Muat Rekap Tridharma</span>
                <span wire:loading wire:target="muatRekap">Mengambil dari SISTER…</span>
            </button>
        </div>
    @elseif(! $rekap || $rekap['total_dosen'] === 0)
        <div class="rounded-xl px-4 py-3 text-sm" style="background:#FFF7ED;border:1px solid #F9D9BC;color:#9A5314;">
            Tidak ada dosen homebase aktif untuk prodi ini.
        </div>
    @else
        @php
            $chartData = [
                'nama'      => collect($rekap['rows'])->pluck('nama')->map(fn ($n) => \Illuminate\Support\Str::limit($n, 18))->values(),
                'pub'       => collect($rekap['rows'])->pluck('pub')->values(),
                'pen'       => collect($rekap['rows'])->pluck('pen')->values(),
                'pkm'       => collect($rekap['rows'])->pluck('pkm')->values(),
                'jabLabels' => array_keys($rekap['jabatan']),
                'jabValues' => array_values($rekap['jabatan']),
                'pendLabels'=> ['S3', 'S2', 'Lainnya'],
                'pendValues'=> [$rekap['pendidikan']['S3'], $rekap['pendidikan']['S2'], $rekap['pendidikan']['Lainnya']],
            ];
        @endphp

        <div class="flex items-center justify-between mb-4">
            <p class="text-xs" style="color:#8594A6;">
                {{ $rekap['resolved'] }} dari {{ $rekap['total_dosen'] }} dosen ter-resolve di SISTER.
            </p>
            <button type="button" wire:click="refreshRekap" class="text-xs" style="color:#2451a8;">
                <span wire:loading.remove wire:target="refreshRekap">Segarkan dari SISTER</span>
                <span wire:loading wire:target="refreshRekap">Menyegarkan…</span>
            </button>
        </div>

        {{-- Kartu ringkas --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
            <div class="rounded-2xl p-4" style="background:#FBFAF7;border:1px solid #E4E2DB;">
                <div class="text-xs font-medium uppercase tracking-wide mb-1" style="color:#8594A6;">Dosen</div>
                <div class="text-2xl font-semibold" style="color:#0E1F33;">{{ $rekap['total_dosen'] }}</div>
            </div>
            <div class="rounded-2xl p-4" style="background:#FBFAF7;border:1px solid #E4E2DB;">
                <div class="text-xs font-medium uppercase tracking-wide mb-1" style="color:#8594A6;">Publikasi</div>
                <div class="text-2xl font-semibold" style="color:#2451a8;">{{ $rekap['publikasi'] }}</div>
            </div>
            <div class="rounded-2xl p-4" style="background:#FBFAF7;border:1px solid #E4E2DB;">
                <div class="text-xs font-medium uppercase tracking-wide mb-1" style="color:#8594A6;">Penelitian</div>
                <div class="text-2xl font-semibold" style="color:#2451a8;">{{ $rekap['penelitian'] }}</div>
            </div>
            <div class="rounded-2xl p-4" style="background:#FBFAF7;border:1px solid #E4E2DB;">
                <div class="text-xs font-medium uppercase tracking-wide mb-1" style="color:#8594A6;">Pengabdian</div>
                <div class="text-2xl font-semibold" style="color:#2451a8;">{{ $rekap['pengabdian'] }}</div>
            </div>
            <div class="rounded-2xl p-4" style="background:#FBFAF7;border:1px solid #E4E2DB;">
                <div class="text-xs font-medium uppercase tracking-wide mb-1" style="color:#8594A6;">Serdos</div>
                <div class="text-2xl font-semibold" style="color:#16a34a;">{{ $rekap['serdos_pct'] }}%</div>
                <div class="text-xs mt-0.5" style="color:#8594A6;">{{ $rekap['serdos'] }} · S3: {{ $rekap['s3'] }}</div>
            </div>
        </div>

        <div x-data="tridharmaCharts(@js($chartData))" wire:ignore>
            <div class="grid lg:grid-cols-2 gap-6 mb-6">
                {{-- Tridharma per dosen --}}
                <div class="rounded-2xl p-5" style="border:1px solid #E4E2DB;background:#fff;">
                    <div class="text-sm font-semibold mb-3" style="color:#0E1F33;">Tridharma per Dosen</div>
                    <div style="height:300px;"><canvas x-ref="cDosen"></canvas></div>
                </div>
                <div class="grid grid-rows-2 gap-6">
                    {{-- Jabatan --}}
                    <div class="rounded-2xl p-5" style="border:1px solid #E4E2DB;background:#fff;">
                        <div class="text-sm font-semibold mb-2" style="color:#0E1F33;">Jabatan Fungsional</div>
                        <div style="height:140px;"><canvas x-ref="cJabatan"></canvas></div>
                    </div>
                    {{-- Pendidikan --}}
                    <div class="rounded-2xl p-5" style="border:1px solid #E4E2DB;background:#fff;">
                        <div class="text-sm font-semibold mb-2" style="color:#0E1F33;">Pendidikan Tertinggi</div>
                        <div style="height:140px;"><canvas x-ref="cPendidikan"></canvas></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tabel rincian --}}
        <div class="rounded-2xl overflow-hidden" style="border:1px solid #E4E2DB;">
            <div class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wide" style="background:#FAFAF7;color:#8594A6;">Rincian per Dosen</div>
            <table class="w-full text-sm">
                <thead>
                    <tr style="background:#FAFAF7;color:#5B6B7E;border-top:1px solid #EFEDE7;">
                        <th class="text-left font-medium px-4 py-2">Nama</th>
                        <th class="text-left font-medium px-4 py-2">Jabatan</th>
                        <th class="text-center font-medium px-4 py-2">Pendidikan</th>
                        <th class="text-center font-medium px-4 py-2">Serdos</th>
                        <th class="text-right font-medium px-4 py-2">Publikasi</th>
                        <th class="text-right font-medium px-4 py-2">Penelitian</th>
                        <th class="text-right font-medium px-4 py-2">Pengabdian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rekap['rows'] as $r)
                        <tr style="border-top:1px solid #EFEDE7;">
                            <td class="px-4 py-2.5" style="color:#0E1F33;">
                                @if($r['resolved'])
                                    <button type="button" wire:click="bukaModal('{{ $r['nidn'] }}', 'profil')" class="hover:underline text-left" style="color:#0E1F33;">{{ $r['nama'] }}</button>
                                @else
                                    {{ $r['nama'] }}
                                    <span class="text-xs" style="color:#dc2626;"> (tak resolve)</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5" style="color:#5B6B7E;">{{ $r['jabatan'] }}</td>
                            <td class="px-4 py-2.5 text-center" style="color:#5B6B7E;">{{ $r['pendidikan'] }}</td>
                            <td class="px-4 py-2.5 text-center">
                                @if($r['serdos'])
                                    <span style="color:#16a34a;">✓</span>
                                @else
                                    <span style="color:#cbd5e1;">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-right" style="font-weight:500;">
                                @if($r['resolved'])
                                    <button type="button" wire:click="bukaModal('{{ $r['nidn'] }}', 'publikasi')" class="hover:underline" style="color:#2451a8;">{{ $r['pub'] }}</button>
                                @else <span style="color:#2451a8;">{{ $r['pub'] }}</span> @endif
                            </td>
                            <td class="px-4 py-2.5 text-right" style="font-weight:500;">
                                @if($r['resolved'])
                                    <button type="button" wire:click="bukaModal('{{ $r['nidn'] }}', 'penelitian')" class="hover:underline" style="color:#2451a8;">{{ $r['pen'] }}</button>
                                @else <span style="color:#2451a8;">{{ $r['pen'] }}</span> @endif
                            </td>
                            <td class="px-4 py-2.5 text-right" style="font-weight:500;">
                                @if($r['resolved'])
                                    <button type="button" wire:click="bukaModal('{{ $r['nidn'] }}', 'pengabdian')" class="hover:underline" style="color:#2451a8;">{{ $r['pkm'] }}</button>
                                @else <span style="color:#2451a8;">{{ $r['pkm'] }}</span> @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="border-top:2px solid #E4E2DB;background:#FBFAF7;font-weight:600;">
                        <td class="px-4 py-2.5" style="color:#0E1F33;" colspan="4">Total</td>
                        <td class="px-4 py-2.5 text-right" style="color:#0E1F33;">{{ $rekap['publikasi'] }}</td>
                        <td class="px-4 py-2.5 text-right" style="color:#0E1F33;">{{ $rekap['penelitian'] }}</td>
                        <td class="px-4 py-2.5 text-right" style="color:#0E1F33;">{{ $rekap['pengabdian'] }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif

    {{-- Modal Profil / Daftar Portofolio Dosen --}}
    <div x-data x-show="$wire.showDosenModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDosenModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-[85vh] overflow-y-auto" @click.stop>
            <button @click="$wire.showDosenModal = false" class="absolute top-4 right-4 p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>

            @if(!$modalProfil)
                <div class="p-8 text-center text-sm" style="color:#8594A6;">
                    <div wire:loading.remove wire:target="bukaModal,setModalTab">NIDN {{ $modalNidn }} tidak ditemukan di SISTER.</div>
                    <div wire:loading wire:target="bukaModal,setModalTab">Memuat…</div>
                </div>
            @else
                <div class="px-6 pt-6 pb-4 border-b border-slate-100">
                    <div class="flex items-start gap-4">
                        <div class="relative flex-shrink-0" style="width:56px;height:56px;">
                            <img src="{{ route('akreditasi.dosen-foto.show', $modalProfil['identitas']['id_sdm']) }}"
                                 alt="" loading="lazy"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                 class="w-14 h-14 rounded-full object-cover" style="border:1px solid #E4E2DB;">
                            <div class="w-14 h-14 rounded-full items-center justify-center text-base font-semibold absolute top-0 left-0"
                                 style="display:none;background:#EDF2FB;color:#2451a8;">
                                {{ mb_strtoupper(mb_substr($modalProfil['identitas']['nama'], 0, 1)) }}
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="font-semibold" style="color:#0E1F33;">{{ $modalProfil['identitas']['nama'] }}</h3>
                            <p class="text-xs mt-0.5" style="color:#8594A6;">NIDN {{ $modalProfil['identitas']['nidn'] }}</p>
                            <div class="flex flex-wrap gap-1.5 mt-1.5">
                                @if($modalProfil['jabatan_terkini'])
                                    <span class="text-xs font-medium px-2 py-0.5 rounded-full" style="background:#EDF2FB;color:#1d4ed8;">{{ ucwords(strtolower($modalProfil['jabatan_terkini'])) }}</span>
                                @endif
                                @if($modalProfil['serdos']['bersertifikat'])
                                    <span class="text-xs font-medium px-2 py-0.5 rounded-full" style="background:#DCFCE7;color:#15803d;">Sertifikasi Pendidik</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Tab --}}
                    <div class="flex gap-1 mt-4 -mb-4 pt-1">
                        @foreach([['profil','Profil'],['publikasi','Publikasi ('.$modalProfil['publikasi']['count'].')'],['penelitian','Penelitian ('.$modalProfil['penelitian']['count'].')'],['pengabdian','Pengabdian ('.$modalProfil['pengabdian']['count'].')']] as [$t,$label])
                            <button type="button" wire:click="setModalTab('{{ $t }}')"
                                class="text-xs font-medium px-3 py-2 rounded-t-lg"
                                style="{{ $modalTab === $t ? 'background:#EDF2FB;color:#2451a8;' : 'color:#8594A6;' }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="px-6 py-5">
                    @if($modalTab === 'profil')
                        <div class="rounded-xl overflow-hidden mb-4" style="border:1px solid #E4E2DB;">
                            <div class="px-4 py-2 text-xs font-semibold uppercase tracking-wide" style="background:#FAFAF7;color:#8594A6;">Riwayat Pendidikan</div>
                            <table class="w-full text-sm">
                                <tbody>
                                    @forelse($modalProfil['pendidikan'] as $p)
                                        <tr style="border-top:1px solid #EFEDE7;">
                                            <td class="px-4 py-2 whitespace-nowrap" style="color:#2451a8;font-weight:500;width:55px;">{{ $p['jenjang'] }}</td>
                                            <td class="px-4 py-2" style="color:#0E1F33;">{{ $p['bidang'] }} <span style="color:#8594A6;">— {{ $p['pt'] }}</span></td>
                                            <td class="px-4 py-2 text-right" style="color:#8594A6;">{{ $p['tahun'] }}</td>
                                        </tr>
                                    @empty
                                        <tr><td class="px-4 py-3 text-center text-sm" style="color:#8594A6;">Tidak tercatat.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="rounded-xl overflow-hidden" style="border:1px solid #E4E2DB;">
                            <div class="px-4 py-2 text-xs font-semibold uppercase tracking-wide" style="background:#FAFAF7;color:#8594A6;">Jabatan Fungsional</div>
                            <div class="px-4 py-2">
                                @forelse($modalProfil['jabatan_riwayat'] as $j)
                                    <div class="flex items-center justify-between text-sm py-0.5">
                                        <span style="color:#0E1F33;">{{ ucwords(strtolower($j['jabatan'])) }}</span>
                                        <span class="text-xs" style="color:#8594A6;">{{ $j['tmt'] }}</span>
                                    </div>
                                @empty
                                    <p class="text-sm py-1" style="color:#8594A6;">Tidak tercatat.</p>
                                @endforelse
                            </div>
                        </div>
                    @else
                        <div class="rounded-xl overflow-hidden" style="border:1px solid #E4E2DB;">
                            <table class="w-full text-sm">
                                <tbody>
                                    @forelse($modalProfil[$modalTab]['items'] as $it)
                                        <tr style="border-top:1px solid #EFEDE7;">
                                            <td class="px-4 py-2.5" style="color:#0E1F33;">{{ $it['judul'] }}</td>
                                            <td class="px-4 py-2.5 text-right whitespace-nowrap" style="color:#8594A6;width:70px;">{{ $it['tahun'] }}</td>
                                        </tr>
                                    @empty
                                        <tr><td class="px-4 py-4 text-center text-sm" style="color:#8594A6;">Tidak ada data.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                            @if($modalProfil[$modalTab]['count'] > count($modalProfil[$modalTab]['items']))
                                <div class="px-4 py-2 text-xs" style="background:#FAFAF7;color:#8594A6;">Menampilkan 15 terbaru dari {{ $modalProfil[$modalTab]['count'] }} total.</div>
                            @endif
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    function tridharmaCharts(data) {
        return {
            charts: [],
            init() {
                const start = () => { if (!window.Chart) return setTimeout(start, 60); this.draw(); };
                start();
            },
            donut(ref, labels, values, colors) {
                if (!this.$refs[ref]) return;
                this.charts.push(new Chart(this.$refs[ref], {
                    type: 'doughnut',
                    data: { labels, datasets: [{ data: values, backgroundColor: colors, borderWidth: 2, borderColor: '#fff' }] },
                    options: { responsive: true, maintainAspectRatio: false, cutout: '58%',
                        plugins: { legend: { position: 'right', labels: { boxWidth: 10, font: { size: 10 }, color: '#5B6B7E', padding: 8 } } } }
                }));
            },
            draw() {
                if (this.$refs.cDosen) {
                    this.charts.push(new Chart(this.$refs.cDosen, {
                        type: 'bar',
                        data: {
                            labels: data.nama,
                            datasets: [
                                { label: 'Publikasi',  data: data.pub, backgroundColor: '#2451a8', borderRadius: 4, maxBarThickness: 26 },
                                { label: 'Penelitian', data: data.pen, backgroundColor: '#f07820', borderRadius: 4, maxBarThickness: 26 },
                                { label: 'Pengabdian', data: data.pkm, backgroundColor: '#16a34a', borderRadius: 4, maxBarThickness: 26 },
                            ]
                        },
                        options: { responsive: true, maintainAspectRatio: false,
                            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 }, color: '#5B6B7E' } } },
                            scales: {
                                x: { stacked: true, ticks: { color: '#5B6B7E', font: { size: 10 } }, grid: { display: false } },
                                y: { stacked: true, beginAtZero: true, ticks: { precision: 0, color: '#8594A6', font: { size: 10 } }, grid: { color: '#EEECE4' } }
                            } }
                    }));
                }
                this.donut('cJabatan', data.jabLabels, data.jabValues, ['#2451a8', '#f07820', '#16a34a', '#7c3aed', '#0891b2', '#94a3b8']);
                this.donut('cPendidikan', data.pendLabels, data.pendValues, ['#16a34a', '#2451a8', '#94a3b8']);
            },
        };
    }
</script>
@endpush
