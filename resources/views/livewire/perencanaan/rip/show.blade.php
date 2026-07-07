<div>
    @php $bisaKelolaRenstra = auth()->user()->isInstitutionalManager(); @endphp    {{-- Flash messages --}}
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

    {{-- Hero Header Banner --}}
    <div class="mb-6 rounded-2xl overflow-hidden" style="border:1px solid #1a3670;box-shadow:0 4px 20px rgba(26,54,112,0.18)">
        <div style="background:linear-gradient(135deg,#0E1F33 0%,#1A3978 50%,#2451a8 100%);padding:24px 28px">
            {{-- Breadcrumb --}}
            <div style="display:flex;align-items:center;gap:6px;margin-bottom:14px">
                <a href="{{ route('perencanaan.rip.index') }}"
                   style="font-size:12px;color:rgba(255,255,255,0.5);text-decoration:none;transition:color .15s"
                   onmouseover="this.style.color='rgba(255,255,255,0.85)'"
                   onmouseout="this.style.color='rgba(255,255,255,0.5)'">
                    RIP
                </a>
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.35)" stroke-width="2.5"><path d="M9 5l7 7-7 7"/></svg>
                <span style="font-size:12px;color:rgba(255,255,255,0.7)">Detail</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px">
                        <div style="width:42px;height:42px;border-radius:12px;background:rgba(255,255,255,0.15);display:grid;place-items:center;flex-shrink:0;border:1px solid rgba(255,255,255,0.2)">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.7">
                                <path d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                        </div>
                        <div>
                            <div style="font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,0.45);margin-bottom:2px">Rencana Induk Pengembangan</div>
                            <h1 style="font-size:18px;font-weight:800;color:#fff;letter-spacing:-0.02em;line-height:1.2">{{ $rip->nama }}</h1>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;flex-wrap:wrap;gap:10px;margin-top:6px;padding-left:52px">
                        <span style="display:inline-flex;align-items:center;gap:5px;font-size:12.5px;color:rgba(255,255,255,0.65)">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            {{ $rip->tahun_awal }}–{{ $rip->tahun_akhir }}
                        </span>
                        @if ($rip->unitKerja)
                        <span style="display:inline-flex;align-items:center;gap:5px;font-size:12.5px;color:rgba(255,255,255,0.65)">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                            {{ $rip->unitKerja->nama_unit }}
                        </span>
                        @endif
                        @if ($rip->is_aktif)
                          <span style="display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;background:rgba(74,222,128,0.2);border:1px solid rgba(74,222,128,0.4)">
                            <span style="width:6px;height:6px;border-radius:50%;background:#4ade80"></span>
                            <span style="font-size:10.5px;font-weight:700;color:#86efac;letter-spacing:.06em">AKTIF</span>
                          </span>
                        @endif
                    </div>
                </div>

                <div style="display:flex;align-items:center;gap:8px;flex-shrink:0">
                    @if ($fases->count())
                    <span style="font-size:12px;color:rgba(255,255,255,0.5)">{{ $fases->count() }} fase</span>
                    @endif
                    <span style="width:1px;height:16px;background:rgba(255,255,255,0.2)"></span>
                    <span style="font-size:12px;color:rgba(255,255,255,0.5)">{{ $renstras->count() }} renstra</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Roadmap Fase ── --}}
    @if ($fases->count())
    <div class="mb-6">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:14px">
            <div style="width:4px;height:18px;border-radius:2px;background:#2451a8"></div>
            <h2 style="font-size:13px;font-weight:700;color:#5B6B7E;text-transform:uppercase;letter-spacing:.08em">Roadmap Pengembangan</h2>
        </div>

        {{-- Timeline strip --}}
        <div class="relative mb-5">
            {{-- connector line --}}
            <div style="position:absolute;top:22px;left:22px;right:22px;height:2px;background:#E4E2DB;z-index:0"></div>
            {{-- active fill line: approximate, use a gradient overlay trick --}}

            <div class="flex gap-0 overflow-x-auto pb-1" style="position:relative;z-index:1">
            @foreach ($fases as $fase)
              @php $aktif = $fase->isAktif(); $selesai = !$aktif && now()->year > $fase->tahun_akhir; @endphp
              <div style="flex:1;min-width:140px;display:flex;flex-direction:column;align-items:center">
                {{-- connecting segment fill (before circle, if done or active) --}}
                <div style="position:relative;width:100%;height:44px;display:flex;align-items:center;justify-content:center">
                    {{-- half-line left --}}
                    @if (!$loop->first)
                    <div style="position:absolute;left:0;right:50%;top:50%;height:2px;transform:translateY(-50%);
                                background:{{ ($aktif || $selesai) ? '#1A3978' : '#E4E2DB' }}"></div>
                    @endif
                    {{-- half-line right --}}
                    @if (!$loop->last)
                    <div style="position:absolute;left:50%;right:0;top:50%;height:2px;transform:translateY(-50%);
                                background:{{ $selesai ? '#1A3978' : '#E4E2DB' }}"></div>
                    @endif
                    {{-- circle --}}
                    <div style="width:44px;height:44px;border-radius:50%;display:grid;place-items:center;flex-shrink:0;position:relative;z-index:2;
                                background:{{ $aktif ? '#1A3978' : ($selesai ? '#2B8759' : '#F2EFE7') }};
                                border:2px solid {{ $aktif ? '#1A3978' : ($selesai ? '#2B8759' : '#E4E2DB') }};
                                box-shadow:{{ $aktif ? '0 0 0 5px rgba(26,57,120,0.15)' : ($selesai ? '0 0 0 4px rgba(43,135,89,0.12)' : 'none') }}">
                        @if ($selesai)
                          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5"><path d="M5 13l4 4L19 7"/></svg>
                        @else
                          <span style="font-size:11px;font-weight:700;color:{{ $aktif ? '#fff' : '#8594A6' }}">{{ $fase->nomor_fase }}</span>
                        @endif
                    </div>
                </div>
                {{-- labels --}}
                <div style="text-align:center;margin-top:6px">
                  <div style="font-size:11px;font-weight:700;color:{{ $aktif ? '#1A3978' : ($selesai ? '#2B8759' : '#8594A6') }};letter-spacing:.03em">{{ $fase->nama }}</div>
                  <div style="font-size:11px;color:{{ $aktif ? '#0E1F33' : '#8594A6' }};margin-top:1px">{{ $fase->tahun_awal }}–{{ $fase->tahun_akhir }}</div>
                  @if ($aktif)
                    <span style="display:inline-block;margin-top:4px;padding:2px 8px;border-radius:20px;background:#1A3978;color:#fff;font-size:9.5px;font-weight:700">Berjalan</span>
                  @elseif ($selesai)
                    <span style="display:inline-block;margin-top:4px;padding:2px 8px;border-radius:20px;background:#E6F3EC;color:#2B8759;font-size:9.5px;font-weight:700">Selesai</span>
                  @else
                    <span style="display:inline-block;margin-top:4px;padding:2px 8px;border-radius:20px;background:#F2EFE7;color:#8594A6;font-size:9.5px;font-weight:700">Mendatang</span>
                  @endif
                </div>
              </div>
            @endforeach
            </div>
        </div>

        {{-- Fase detail cards --}}
        <div class="grid grid-cols-1 gap-3">
        @foreach ($fases as $fase)
          @php $aktif = $fase->isAktif(); @endphp
          <div style="background:#fff;border-radius:14px;overflow:hidden;
                      border:{{ $aktif ? '1.5px solid #1A3978' : '1px solid #E4E2DB' }};
                      box-shadow:{{ $aktif ? '0 4px 16px rgba(26,57,120,0.12)' : 'none' }}">

            {{-- card header --}}
            <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 20px;
                        background:{{ $aktif ? 'linear-gradient(135deg,#1A3978 0%,#2451a8 100%)' : '#FAFAF7' }};
                        border-bottom:1px solid {{ $aktif ? 'rgba(255,255,255,0.12)' : '#EEECE4' }}">
              <div style="display:flex;align-items:center;gap:12px">
                <div style="width:34px;height:34px;border-radius:9px;display:grid;place-items:center;flex-shrink:0;
                            background:{{ $aktif ? 'rgba(255,255,255,0.18)' : '#EAF0F7' }};
                            border:{{ $aktif ? '1px solid rgba(255,255,255,0.2)' : '1px solid #d0e0f0' }}">
                  <span style="font-size:12px;font-weight:800;color:{{ $aktif ? '#fff' : '#1A4F8A' }}">{{ $fase->nomor_fase }}</span>
                </div>
                <div>
                  <div style="font-size:14px;font-weight:700;color:{{ $aktif ? '#fff' : '#0E1F33' }};line-height:1.3">
                    {{ $fase->nama }}
                    <span style="font-weight:500;font-size:12.5px;opacity:.7"> · {{ $fase->tahun_awal }}–{{ $fase->tahun_akhir }}</span>
                    @if ($aktif)
                      <span style="margin-left:10px;padding:2px 9px;border-radius:20px;background:rgba(255,255,255,0.2);font-size:10px;font-weight:700;color:#fff;vertical-align:middle;border:1px solid rgba(255,255,255,0.3)">Fase Aktif</span>
                    @endif
                  </div>
                  <div style="font-size:12px;color:{{ $aktif ? 'rgba(255,255,255,0.6)' : '#5B6B7E' }};margin-top:2px;font-style:italic">
                    {{ $fase->tema }}
                  </div>
                </div>
              </div>
            </div>

            {{-- card body: 2-col --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:0">

              {{-- Arah Strategis --}}
              <div style="padding:16px 20px;border-right:1px solid #EEECE4">
                <div style="font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#8594A6;margin-bottom:12px;display:flex;align-items:center;gap:6px">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#1A3978" stroke-width="2.5"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                    Arah Strategis
                </div>
                <ol style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:8px">
                  @foreach ($fase->arah_strategis ?? [] as $i => $arah)
                  <li style="display:flex;align-items:flex-start;gap:9px">
                    <span style="flex-shrink:0;width:20px;height:20px;border-radius:6px;background:#EAF0F7;color:#1A3978;font-size:10px;font-weight:800;display:grid;place-items:center;margin-top:1px;border:1px solid #d0e0f0">{{ $i + 1 }}</span>
                    <span style="font-size:12.5px;color:#334155;line-height:1.55">{{ $arah }}</span>
                  </li>
                  @endforeach
                  @if (empty($fase->arah_strategis))
                  <li style="font-size:12px;color:#C4C4C4;font-style:italic">Belum ada arah strategis</li>
                  @endif
                </ol>
              </div>

              {{-- Indikator --}}
              <div style="padding:16px 20px">
                <div style="font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#8594A6;margin-bottom:12px;display:flex;align-items:center;gap:6px">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#1A3978" stroke-width="2.5"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                    Target {{ $fase->tahun_akhir }}
                </div>
                <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:8px">
                  @foreach ($fase->indikator ?? [] as $ind)
                  <li style="display:flex;align-items:flex-start;gap:9px">
                    <span style="flex-shrink:0;width:20px;height:20px;border-radius:6px;background:#EAF0F7;display:grid;place-items:center;margin-top:1px;border:1px solid #d0e0f0">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#1A3978" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </span>
                    <span style="font-size:12.5px;color:#334155;line-height:1.55">{{ $ind }}</span>
                  </li>
                  @endforeach
                  @if (empty($fase->indikator))
                  <li style="font-size:12px;color:#C4C4C4;font-style:italic">Belum ada indikator</li>
                  @endif
                </ul>
              </div>

            </div>
          </div>
        @endforeach
        </div>
    </div>
    @endif

    {{-- ── Renstra ── --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 mt-8">
        <div style="display:flex;align-items:center;gap:8px">
            <div style="width:4px;height:22px;border-radius:2px;background:#f07820"></div>
            <div>
                <h2 style="font-size:15px;font-weight:800;color:#0E1F33">Rencana Strategis (Renstra)</h2>
                <p style="font-size:12px;color:#8594A6;margin-top:1px">Turunan dari RIP ini</p>
            </div>
        </div>
        @if($bisaKelolaRenstra)
        <button wire:click="openCreate"
            class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-white text-sm font-semibold transition-all flex-shrink-0"
            style="background:linear-gradient(135deg,#f07820 0%,#d96010 100%);box-shadow:0 3px 10px rgba(240,120,32,0.35)"
            onmouseover="this.style.transform='translateY(-1px)';this.style.boxShadow='0 5px 14px rgba(240,120,32,0.45)'"
            onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 3px 10px rgba(240,120,32,0.35)'">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
            Tambah Renstra
        </button>
        @endif
    </div>

    {{-- Renstra card list --}}
    <div class="panel" style="padding:16px 20px">
        @forelse($renstras as $renstra)
        @php
            $statusBorderColor = match($renstra->status) {
                'aktif'   => '#2451a8',
                'selesai' => '#2B8759',
                default   => '#C4C4C4',
            };
            $statusBg    = match($renstra->status) {
                'aktif'   => '#EAF0F7',
                'selesai' => '#E6F3EC',
                default   => '#F5F5F5',
            };
            $statusColor = match($renstra->status) {
                'aktif'   => '#1A3978',
                'selesai' => '#2B8759',
                default   => '#6B7280',
            };
            $statusLabel = match($renstra->status) {
                'aktif'   => 'Aktif',
                'selesai' => 'Selesai',
                default   => 'Draft',
            };
        @endphp
        <div style="display:flex;align-items:stretch;border:1px solid #E4E2DB;border-radius:12px;overflow:hidden;margin-bottom:10px;background:#fff;transition:box-shadow .2s"
             onmouseover="this.style.boxShadow='0 4px 14px rgba(36,81,168,0.08)'"
             onmouseout="this.style.boxShadow='none'">

            {{-- Status left border accent --}}
            <div style="width:5px;flex-shrink:0;background:{{ $statusBorderColor }}"></div>

            {{-- Content --}}
            <div style="flex:1;min-width:0;padding:12px 16px;display:flex;flex-wrap:wrap;align-items:center;gap:12px">
                {{-- Status badge --}}
                <span style="flex-shrink:0;display:inline-flex;align-items:center;padding:4px 10px;border-radius:20px;background:{{ $statusBg }};color:{{ $statusColor }};font-size:11px;font-weight:700;border:1px solid {{ $statusBorderColor }}20">
                    {{ $statusLabel }}
                </span>

                {{-- Name + period --}}
                <div style="flex:1;min-width:0">
                    <p style="font-size:13.5px;font-weight:700;color:#0E1F33;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;margin-bottom:2px">{{ $renstra->nama }}</p>
                    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
                        <span style="font-size:11.5px;color:#5B6B7E;display:inline-flex;align-items:center;gap:4px">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            {{ $renstra->tahun_awal }}–{{ $renstra->tahun_akhir }}
                        </span>
                        <span style="font-size:11.5px;color:#5B6B7E;display:inline-flex;align-items:center;gap:4px">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                            {{ $renstra->unitKerja?->nama_unit ?? '—' }}
                        </span>
                    </div>
                </div>

                {{-- Action buttons --}}
                <div style="display:flex;align-items:center;gap:6px;flex-shrink:0">
                    <a href="{{ route('perencanaan.renstra.show', $renstra) }}"
                        style="display:inline-flex;align-items:center;gap:5px;padding:6px 13px;border-radius:8px;background:#eff4ff;color:#2451a8;font-size:12px;font-weight:600;text-decoration:none;border:1px solid #cad8f5;transition:background .15s"
                        onmouseover="this.style.background='#dce8ff'"
                        onmouseout="this.style.background='#eff4ff'">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        Detail
                    </a>
                    @if($bisaKelolaRenstra)
                    <button wire:click="openEdit({{ $renstra->id }})"
                        title="Edit"
                        style="display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;background:#f5f7fa;border:1px solid #E4E2DB;color:#5B6B7E;transition:background .15s,color .15s;cursor:pointer"
                        onmouseover="this.style.background='#EAF0F7';this.style.color='#2451a8';this.style.borderColor='#cad8f5'"
                        onmouseout="this.style.background='#f5f7fa';this.style.color='#5B6B7E';this.style.borderColor='#E4E2DB'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </button>
                    <button wire:click="confirmDelete({{ $renstra->id }})"
                        title="Hapus"
                        style="display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;background:#f5f7fa;border:1px solid #E4E2DB;color:#5B6B7E;transition:background .15s,color .15s;cursor:pointer"
                        onmouseover="this.style.background='#FEF2F2';this.style.color='#dc2626';this.style.borderColor='#fecaca'"
                        onmouseout="this.style.background='#f5f7fa';this.style.color='#5B6B7E';this.style.borderColor='#E4E2DB'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div style="padding:48px 24px;text-align:center">
            <div style="width:64px;height:64px;border-radius:18px;background:#eaf0f7;display:grid;place-items:center;margin:0 auto 16px">
                <svg width="30" height="30" fill="none" stroke="#8594A6" viewBox="0 0 24 24" stroke-width="1.4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <p style="font-size:14px;font-weight:700;color:#0E1F33;margin-bottom:5px">Belum ada Renstra</p>
            <p style="font-size:12.5px;color:#8594A6;margin-bottom:16px">Tambahkan Renstra pertama untuk RIP ini.</p>
            @if($bisaKelolaRenstra)
            <button wire:click="openCreate"
                style="display:inline-flex;align-items:center;gap:6px;padding:8px 18px;border-radius:9px;background:#2451a8;color:#fff;font-size:12.5px;font-weight:600;border:none;cursor:pointer;transition:background .15s"
                onmouseover="this.style.background='#1a3670'"
                onmouseout="this.style.background='#2451a8'">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                Tambah Renstra
            </button>
            @endif
        </div>
        @endforelse
    </div>

    {{-- Create/Edit Renstra Modal --}}
    <div x-data x-show="$wire.showModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10">
                <h3 class="font-semibold text-slate-800">{{ $editingId ? 'Edit Renstra' : 'Tambah Renstra' }}</h3>
                <button @click="$wire.showModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Renstra <span class="text-red-500">*</span></label>
                    <input wire:model="nama" type="text" placeholder="cth. Renstra Universitas 2025-2029"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('nama') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    @error('nama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Awal <span class="text-red-500">*</span></label>
                        <input wire:model="tahun_awal" type="number" min="2000" max="2100" placeholder="2025"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('tahun_awal') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        @error('tahun_awal') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Akhir <span class="text-red-500">*</span></label>
                        <input wire:model="tahun_akhir" type="number" min="2000" max="2100" placeholder="2029"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('tahun_akhir') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        @error('tahun_akhir') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Kerja <span class="text-red-500">*</span></label>
                    <select wire:model="unit_kerja_id"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('unit_kerja_id') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        <option value="">-- Pilih Unit Kerja --</option>
                        @foreach($unitKerjas as $uk)
                        <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                        @endforeach
                    </select>
                    @error('unit_kerja_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Status</label>
                    <select wire:model="status"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        <option value="draft">Draft</option>
                        <option value="aktif">Aktif</option>
                        <option value="selesai">Selesai</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
                    <textarea wire:model="deskripsi" rows="3" placeholder="Deskripsi singkat..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none resize-y"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''"></textarea>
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

    {{-- Delete Confirmation Modal --}}
    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Renstra?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">
                "<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus permanen.
            </p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false"
                    class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors">
                    Batal
                </button>
                <button wire:click="delete"
                    class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors">
                    Hapus
                </button>
            </div>
        </div>
    </div>
</div>
