{{-- Single Livewire root --}}
<div>
<style>
  .vm-item {
    display: flex; align-items: flex-start; gap: 10px;
    padding: 10px 16px;
    border-left: 3px solid transparent;
    cursor: pointer;
    transition: background .12s;
    position: relative;
    user-select: none;
  }
  .vm-item:hover { background: #f0f4ff; }
  .vm-item.active {
    background: #edf2fb;
    border-left-color: #f07820;
  }
  .vm-item .vm-name { font-size: 13px; font-weight: 500; color: #0E1F33; line-height: 1.3; }
  .vm-item.active .vm-name { font-weight: 600; color: #2451a8; }
  .vm-item .vm-sub { font-size: 11px; color: #8594A6; margin-top: 1px; }

  .vm-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; margin-top: 4px; }
  .vm-dot.filled { background: #16a34a; }
  .vm-dot.empty  { background: #cbd5e1; }

  .doc-section {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
    margin-bottom: 16px;
  }
  .doc-section-head {
    display: flex; align-items: center; gap: 10px;
    padding: 13px 20px 12px;
    border-bottom: 1px solid #f1f5f9;
  }
  .doc-section-badge {
    width: 26px; height: 26px; border-radius: 7px;
    display: grid; place-items: center;
    font-size: 11px; font-weight: 800; flex-shrink: 0;
    letter-spacing: .01em;
  }
  .doc-section-title { font-size: 13px; font-weight: 700; letter-spacing: -0.01em; color: #0E1F33; }
  .doc-section-body { padding: 16px 20px 18px; }
  .doc-section-content { font-size: 13.5px; line-height: 1.75; color: #1e293b; }
  .doc-section-content p { margin-bottom: 0.4em; }
  .doc-section-content p:last-child { margin-bottom: 0; }
  .doc-section-content ul, .doc-section-content ol { padding-left: 1.4em; margin-bottom: 0.4em; }
  .doc-section-content li { list-style: inherit; margin-bottom: 0.15em; }
  .doc-section-content strong { font-weight: 600; }
  .doc-section-content em { font-style: italic; }
  .doc-section-content u { text-decoration: underline; }
  .doc-section-empty { font-size: 13px; color: #94a3b8; font-style: italic; }

  .vm-modal-overlay {
    position: fixed; inset: 0; z-index: 50;
    display: flex; align-items: center; justify-content: center; padding: 16px;
    background: rgba(14,31,51,.5);
  }
  .vm-modal {
    background: #fff; border-radius: 16px;
    box-shadow: 0 20px 60px rgba(14,31,51,.2);
    width: 100%;
  }
  .vm-modal-head {
    display: flex; align-items: center; justify-content: space-between;
    padding: 18px 24px 16px; border-bottom: 1px solid #e2e8f0;
  }
  .vm-modal-head h3 { font-size: 15px; font-weight: 700; color: #0E1F33; margin: 0; }
  .vm-modal-head .sub { font-size: 12px; color: #64748b; margin-top: 2px; }
  .vm-modal-body { padding: 22px 24px; display: flex; flex-direction: column; gap: 18px; }
  .vm-modal-foot {
    display: flex; justify-content: flex-end; gap: 8px;
    padding: 14px 24px 18px; border-top: 1px solid #e2e8f0;
  }

  .vm-label { font-size: 11px; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; color: #64748b; display: block; margin-bottom: 6px; }
  .vm-label.blue { color: #2451a8; }
  .vm-label.orange { color: #f07820; }

  .btn-primary { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 8px; font-weight: 600; font-size: 13px; border: none; cursor: pointer; font-family: inherit; background: #2451a8; color: #fff; transition: background .12s; }
  .btn-primary:hover { background: #1a3670; }
  .btn-ghost  { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 8px; font-weight: 500; font-size: 13px; cursor: pointer; font-family: inherit; background: #fff; color: #475569; border: 1px solid #e2e8f0; transition: border-color .12s, background .12s; }
  .btn-ghost:hover { border-color: #94a3b8; background: #f8fafc; }
  .btn-danger { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 8px; font-weight: 600; font-size: 13px; border: none; cursor: pointer; font-family: inherit; background: #dc2626; color: #fff; transition: background .12s; }
  .btn-danger:hover { background: #b91c1c; }

  .toast { display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-radius: 12px; font-size: 13px; font-weight: 500; background: #fff; border: 1px solid #e2e8f0; box-shadow: 0 4px 16px rgba(14,31,51,.10); }

  /* ── Quill editor ── */
  .quill-wrapper .ql-toolbar.ql-snow {
    border: 1px solid #e2e8f0; border-radius: 8px 8px 0 0;
    background: #f8fafc; padding: 6px 10px; font-family: 'Lexend Deca', sans-serif;
  }
  .quill-wrapper .ql-container.ql-snow {
    border: 1px solid #e2e8f0; border-top: none;
    border-radius: 0 0 8px 8px;
    font-family: 'Lexend Deca', sans-serif; font-size: 13.5px; color: #0E1F33;
  }
  .quill-wrapper .ql-editor { padding: 10px 12px; line-height: 1.7; }
  .quill-wrapper .ql-editor p { margin-bottom: 0.35em; }
  .quill-wrapper .ql-editor ul,
  .quill-wrapper .ql-editor ol { padding-left: 1.5em; margin-bottom: 0.35em; }
  .quill-wrapper .ql-editor li { list-style: inherit; }
  .quill-wrapper .ql-editor.ql-blank::before { color: #94a3b8; font-style: normal; left: 12px; }
  .quill-wrapper .ql-snow .ql-stroke { stroke: #64748b; }
  .quill-wrapper .ql-snow .ql-fill { fill: #64748b; }
  .quill-wrapper .ql-snow.ql-toolbar button:hover .ql-stroke { stroke: #2451a8; }
  .quill-wrapper .ql-snow.ql-toolbar button.ql-active .ql-stroke { stroke: #2451a8; }
  .quill-wrapper .ql-snow.ql-toolbar button:hover .ql-fill { fill: #2451a8; }
  .quill-wrapper .ql-snow.ql-toolbar button.ql-active .ql-fill { fill: #2451a8; }
  .quill-wrapper .ql-snow.ql-toolbar .ql-formats { margin-right: 8px; }

  /* ── Mobile: 3 kolom (Periode | Unit | Dokumen) → tumpuk vertikal ── */
  @media (max-width: 768px) {
    .vm-panel { height: auto !important; overflow: visible !important; margin-top: 0 !important; margin-bottom: 0 !important; }
    .vm-toolbar { flex-wrap: wrap !important; gap: 8px; padding: 14px 16px !important; }
    .vm-cols { flex-direction: column !important; overflow: visible !important; }
    .vm-col-nav { width: 100% !important; max-height: 240px; border-right: none !important; border-bottom: 1px solid #e2e8f0; }
    .vm-col-main { width: 100% !important; min-height: 60vh; }
  }
</style>

{{-- Full-screen panel --}}
<div class="-mt-7 -mb-16 vm-panel" style="display:flex; flex-direction:column; height:calc(100vh - 70px); overflow:hidden; border-left:1px solid #e2e8f0; border-right:1px solid #e2e8f0">

  {{-- ── Toolbar (navy gradient) ── --}}
  <div class="vm-toolbar" style="background:linear-gradient(135deg,#0E1F33 0%,#1a3670 60%,#2451a8 100%); padding:16px 24px; display:flex; align-items:center; justify-content:space-between; flex-shrink:0">
    <div style="display:flex;align-items:center;gap:12px">
      <div style="width:38px;height:38px;border-radius:10px;background:rgba(255,255,255,0.12);display:grid;place-items:center;flex-shrink:0;border:1px solid rgba(255,255,255,0.2)">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.7">
          <path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>
        </svg>
      </div>
      <div>
        <div style="font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:#F47920;margin-bottom:3px">Penetapan · Dokumen Mutu</div>
        <h1 style="font-size:19px;font-weight:700;color:#fff;margin:0;letter-spacing:-0.02em;line-height:1.15">Visi, Misi, Tujuan &amp; <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#fbb965;">Nilai</span></h1>
      </div>
    </div>
    <p style="font-size:12px;color:rgba(255,255,255,0.5);margin:0">Kelola dokumen VMTS per unit kerja dan periode</p>
  </div>

  {{-- ── Three columns ── --}}
  <div class="vm-cols" style="display:flex; flex:1; overflow:hidden">

  {{-- ── COL 1: Periode ── --}}
  <div class="vm-col-nav" style="width:220px; flex-shrink:0; background:#fff; border-right:1px solid #e2e8f0; display:flex; flex-direction:column; overflow:hidden">

    <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 16px 10px;border-bottom:1px solid #f1f5f9;flex-shrink:0;background:#f8fafc">
      <span style="font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#94a3b8">Periode</span>
      @if(auth()->user()->canManageVisiMisiPeriode())
      <button wire:click="openCreatePeriode"
              style="display:inline-flex;align-items:center;gap:4px;padding:4px 9px;border-radius:6px;font-size:11.5px;font-weight:600;color:#2451a8;background:#eff4ff;border:1px solid #c7d7f5;cursor:pointer;font-family:inherit;transition:background .12s"
              onmouseover="this.style.background='#dce8ff'" onmouseout="this.style.background='#eff4ff'">
        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Tambah
      </button>
      @endif
    </div>

    <div style="flex:1; overflow-y:auto; padding:6px 0">
      @forelse ($periodes as $p)
        <div wire:click="selectPeriode({{ $p->id }})"
             class="vm-item {{ $selectedPeriodeId === $p->id ? 'active' : '' }}">
          <div class="flex-1 min-w-0">
            <div style="display:flex;align-items:center;gap:6px;margin-bottom:2px">
              @if ($p->is_active)
                <span style="display:inline-flex;align-items:center;gap:3px;padding:1px 6px;border-radius:10px;background:#dcfce7;color:#16a34a;font-size:9.5px;font-weight:700;flex-shrink:0">● Aktif</span>
              @endif
            </div>
            <div class="vm-name">{{ $p->nama }}</div>
            <div class="vm-sub">{{ $p->tahun_awal }}–{{ $p->tahun_akhir }}
              @if ($p->dokumens_count > 0)
                · {{ $p->dokumens_count }} unit
              @endif
            </div>
            @if ($selectedPeriodeId === $p->id && auth()->user()->canManageVisiMisiPeriode())
              <div style="display:flex;gap:10px;margin-top:6px">
                <button wire:click.stop="openEditPeriode({{ $p->id }})"
                        style="font-size:11.5px;color:#2451a8;font-weight:600;background:none;border:none;cursor:pointer;padding:0;font-family:inherit">Edit</button>
                <button wire:click.stop="confirmDeletePeriode({{ $p->id }})"
                        style="font-size:11.5px;color:#dc2626;font-weight:600;background:none;border:none;cursor:pointer;padding:0;font-family:inherit">Hapus</button>
              </div>
            @endif
          </div>
        </div>
      @empty
        <div style="padding:40px 16px;text-align:center;font-size:13px;color:#94a3b8">
          <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="margin:0 auto 8px;opacity:.4"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          Belum ada periode
        </div>
      @endforelse
    </div>
  </div>{{-- /COL1 --}}

  {{-- ── COL 2: Unit Kerja ── --}}
  <div class="vm-col-nav" style="width:220px; flex-shrink:0; background:#fff; border-right:1px solid #e2e8f0; display:flex; flex-direction:column; overflow:hidden">

    <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 16px 10px;border-bottom:1px solid #f1f5f9;flex-shrink:0;background:#f8fafc">
      <span style="font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#94a3b8">Unit Kerja</span>
      <div style="display:flex;align-items:center;gap:5px;font-size:10.5px;color:#94a3b8">
        <span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:#16a34a"></span> Terisi
        <span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:#cbd5e1;margin-left:4px"></span> Kosong
      </div>
    </div>

    <div style="flex:1; overflow-y:auto; padding:6px 0">
      @forelse ($unitTree as $root)

        {{-- Root node --}}
        <div wire:click="selectUnit({{ $root->id }})"
             class="vm-item {{ $selectedUnitKerjaId === $root->id ? 'active' : '' }}">
          <span class="vm-dot {{ $unitWithDokumen->contains($root->id) ? 'filled' : 'empty' }}"></span>
          <div class="flex-1 min-w-0">
            <div class="vm-name truncate">{{ $root->nama_unit }}</div>
            <div class="vm-sub capitalize">{{ str_replace('_', ' ', $root->tipe_unit) }}</div>
          </div>
        </div>

        @foreach ($root->children as $child)
          <div wire:click="selectUnit({{ $child->id }})"
               class="vm-item {{ $selectedUnitKerjaId === $child->id ? 'active' : '' }}"
               style="padding-left: 28px">
            <span class="vm-dot {{ $unitWithDokumen->contains($child->id) ? 'filled' : 'empty' }}"></span>
            <div class="flex-1 min-w-0">
              <div class="vm-name truncate" style="font-size:12.5px">{{ $child->nama_unit }}</div>
              <div class="vm-sub capitalize">{{ str_replace('_', ' ', $child->tipe_unit) }}</div>
            </div>
          </div>

          @foreach ($child->children as $grandchild)
            <div wire:click="selectUnit({{ $grandchild->id }})"
                 class="vm-item {{ $selectedUnitKerjaId === $grandchild->id ? 'active' : '' }}"
                 style="padding-left: 42px; padding-top: 7px; padding-bottom: 7px">
              <span class="vm-dot {{ $unitWithDokumen->contains($grandchild->id) ? 'filled' : 'empty' }}"></span>
              <div class="vm-name truncate" style="font-size:12px">{{ $grandchild->nama_unit }}</div>
            </div>
          @endforeach
        @endforeach

      @empty
        <div style="padding:40px 16px;text-align:center;font-size:13px;color:#94a3b8">
          Belum ada unit kerja
        </div>
      @endforelse
    </div>
  </div>{{-- /COL2 --}}

  {{-- ── COL 3: Document ── --}}
  <div class="vm-col-main" style="flex:1; background:#f8fafc; min-width:0; overflow-y:auto; display:flex; flex-direction:column">

    @if (!$selectedPeriodeId)
      <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;flex:1;padding:80px 32px;text-align:center">
        <div style="width:56px;height:56px;border-radius:16px;background:#edf2fb;display:grid;place-items:center;margin-bottom:16px;border:1px solid #c7d7f5">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#2451a8" stroke-width="1.5"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
        </div>
        <p style="font-size:15px;font-weight:700;color:#0E1F33;margin:0 0 6px">Pilih periode terlebih dahulu</p>
        <p style="font-size:13px;color:#64748b;margin:0">Atau buat periode baru untuk mulai mengisi visi misi.</p>
      </div>

    @elseif (!$selectedUnitKerjaId)
      <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;flex:1;padding:80px 32px;text-align:center">
        <div style="width:56px;height:56px;border-radius:16px;background:#edf2fb;display:grid;place-items:center;margin-bottom:16px;border:1px solid #c7d7f5">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#2451a8" stroke-width="1.5"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        </div>
        <p style="font-size:15px;font-weight:700;color:#0E1F33;margin:0 0 6px">Pilih unit kerja</p>
        <p style="font-size:13px;color:#64748b;margin:0">Pilih unit kerja dari daftar di sebelah kiri.</p>
      </div>

    @else
      {{-- Doc header --}}
      <div style="background:#fff;border-bottom:1px solid #e2e8f0;padding:18px 24px 16px;display:flex;align-items:flex-start;justify-content:space-between;gap:12px 20px;flex-shrink:0;flex-wrap:wrap">
        <div>
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
            <h2 style="font-size:17px;font-weight:700;letter-spacing:-0.01em;color:#0E1F33;margin:0">{{ $selectedUnit?->nama_unit }}</h2>
            <span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:20px;background:#edf2fb;color:#2451a8;font-size:11px;font-weight:600;border:1px solid #c7d7f5;text-transform:capitalize">
              {{ str_replace('_', ' ', $selectedUnit?->tipe_unit) }}
            </span>
          </div>
          <p style="font-size:12.5px;color:#64748b;margin:0;display:flex;align-items:center;gap:6px">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="opacity:.5"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            Periode <strong style="color:#0E1F33">{{ $selectedPeriode?->nama }}</strong>
            ({{ $selectedPeriode?->tahun_awal }}–{{ $selectedPeriode?->tahun_akhir }})
            @if ($selectedPeriode?->is_active)
              <span style="display:inline-flex;align-items:center;gap:3px;padding:1px 7px;border-radius:10px;background:#dcfce7;color:#16a34a;font-size:10px;font-weight:700;border:1px solid #bbf7d0">● Aktif</span>
            @endif
          </p>
        </div>
        <div style="display:flex;gap:8px;flex-shrink:0">
          @if (auth()->user()->canManageVisiMisiUnit($selectedUnitKerjaId))
          @if ($dokumen)
            <button wire:click="confirmDeleteDokumen"
                    style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:8px;font-size:12.5px;font-weight:600;color:#dc2626;background:#fff;border:1px solid #fecaca;cursor:pointer;font-family:inherit;transition:background .12s"
                    onmouseover="this.style.background='#fef2f2'" onmouseout="this.style.background='#fff'">
              <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
              Hapus
            </button>
          @endif
          <button wire:click="openDokumen" class="btn-primary">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            {{ $dokumen ? 'Edit Dokumen' : 'Buat Dokumen' }}
          </button>
          @endif
        </div>
      </div>

      @if ($dokumen)
        <div style="padding:24px 24px 48px">
          @foreach ([
            ['key'=>'visi',   'label'=>'Visi',   'badgeBg'=>'#edf2fb', 'badgeColor'=>'#2451a8', 'borderColor'=>'#2451a8'],
            ['key'=>'misi',   'label'=>'Misi',   'badgeBg'=>'#edf2fb', 'badgeColor'=>'#2451a8', 'borderColor'=>'#2451a8'],
            ['key'=>'tujuan', 'label'=>'Tujuan', 'badgeBg'=>'#fff4ec', 'badgeColor'=>'#f07820', 'borderColor'=>'#f07820'],
            ['key'=>'nilai',  'label'=>'Nilai',  'badgeBg'=>'#fff4ec', 'badgeColor'=>'#f07820', 'borderColor'=>'#f07820'],
          ] as $s)
            <div class="doc-section" style="border-left:4px solid {{ $s['borderColor'] }}">
              <div class="doc-section-head">
                <div class="doc-section-badge" style="background:{{ $s['badgeBg'] }};color:{{ $s['badgeColor'] }}">
                  {{ strtoupper(substr($s['label'],0,1)) }}
                </div>
                <span class="doc-section-title" style="color:{{ $s['badgeColor'] }}">{{ $s['label'] }}</span>
              </div>
              <div class="doc-section-body">
                @if ($dokumen->{$s['key']})
                  <div class="doc-section-content">{!! $dokumen->{$s['key']} !!}</div>
                @else
                  <span class="doc-section-empty">Belum diisi</span>
                @endif
              </div>
            </div>
          @endforeach

          <p style="font-size:11.5px;color:#94a3b8;margin-top:4px;display:flex;align-items:center;gap:5px">
            <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" style="opacity:.6"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Terakhir diperbarui: {{ $dokumen->updated_at?->translatedFormat('d F Y, H:i') }}
            @if ($dokumen->creator)
              · oleh {{ $dokumen->creator->nama_lengkap ?? $dokumen->creator->name }}
            @endif
          </p>
        </div>

      @else
        <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;flex:1;padding:80px 32px;text-align:center">
          <div style="width:60px;height:60px;border-radius:16px;background:#edf2fb;display:grid;place-items:center;margin-bottom:18px;border:1px solid #c7d7f5">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#2451a8" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
          </div>
          <p style="font-size:15px;font-weight:700;color:#0E1F33;margin:0 0 6px">Belum ada dokumen visi misi</p>
          <p style="font-size:13px;color:#64748b;margin:0 0 22px">untuk <strong>{{ $selectedUnit?->nama_unit }}</strong> pada periode ini</p>
          @if (auth()->user()->canManageVisiMisiUnit($selectedUnitKerjaId))
          <button wire:click="openDokumen" class="btn-primary">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Buat Dokumen
          </button>
          @endif
        </div>
      @endif
    @endif

  </div>{{-- /COL3 --}}

  </div>{{-- /three-col --}}
</div>{{-- /full-screen panel --}}


{{-- ═══════════════ MODALS ═══════════════ --}}

@if ($showPeriodeModal)
<div class="vm-modal-overlay">
  <div class="vm-modal" style="max-width:440px">
    <div class="vm-modal-head">
      <div>
        <h3>{{ $editingPeriodeId ? 'Edit Periode' : 'Tambah Periode' }}</h3>
      </div>
      <button wire:click="$set('showPeriodeModal',false)" style="background:none;border:none;cursor:pointer;color:#64748b;padding:4px;border-radius:6px;transition:background .12s" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='none'">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="vm-modal-body">
      <div>
        <label class="vm-label">Nama Periode</label>
        <input wire:model="periodeNama" type="text" class="spmi-input" placeholder="cth: Renstra 2020–2025">
        @error('periodeNama') <p style="font-size:12px;color:#dc2626;margin-top:4px">{{ $message }}</p> @enderror
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div>
          <label class="vm-label">Tahun Awal</label>
          <input wire:model="periodeTahunAwal" type="number" class="spmi-input" placeholder="2020">
          @error('periodeTahunAwal') <p style="font-size:12px;color:#dc2626;margin-top:4px">{{ $message }}</p> @enderror
        </div>
        <div>
          <label class="vm-label">Tahun Akhir</label>
          <input wire:model="periodeTahunAkhir" type="number" class="spmi-input" placeholder="2025">
          @error('periodeTahunAkhir') <p style="font-size:12px;color:#dc2626;margin-top:4px">{{ $message }}</p> @enderror
        </div>
      </div>
      <div>
        <label class="vm-label">Deskripsi <span style="color:#94a3b8;text-transform:none;letter-spacing:0;font-weight:400">(opsional)</span></label>
        <textarea wire:model="periodeDeskripsi" class="spmi-input" rows="2" placeholder="Keterangan tambahan..."></textarea>
      </div>
      <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;padding:12px 14px;border-radius:8px;background:#f8fafc;border:1px solid #e2e8f0">
        <input wire:model="periodeIsActive" type="checkbox" style="width:16px;height:16px;margin-top:2px;flex-shrink:0;accent-color:#2451a8">
        <div>
          <div style="font-size:13.5px;font-weight:600;color:#0E1F33">Jadikan periode aktif</div>
          <div style="font-size:12px;color:#64748b;margin-top:1px">Periode lain akan dinonaktifkan otomatis</div>
        </div>
      </label>
    </div>
    <div class="vm-modal-foot">
      <button wire:click="$set('showPeriodeModal',false)" class="btn-ghost">Batal</button>
      <button wire:click="savePeriode" class="btn-primary">Simpan</button>
    </div>
  </div>
</div>
@endif

@if ($showPeriodeDeleteModal)
<div class="vm-modal-overlay">
  <div class="vm-modal" style="max-width:380px">
    <div class="vm-modal-body" style="padding: 24px">
      <div style="display:flex;align-items:center;gap:14px">
        <div style="width:44px;height:44px;border-radius:12px;background:#fee2e2;display:grid;place-items:center;flex-shrink:0">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
        </div>
        <div>
          <div style="font-size:14px;font-weight:700;color:#0E1F33;margin-bottom:4px">Hapus Periode</div>
          <div style="font-size:13px;color:#64748b;line-height:1.5">Yakin ingin menghapus <strong style="color:#0E1F33">{{ $deletingPeriodeNama }}</strong>? Tindakan ini tidak dapat dibatalkan.</div>
        </div>
      </div>
    </div>
    <div class="vm-modal-foot">
      <button wire:click="$set('showPeriodeDeleteModal',false)" class="btn-ghost">Batal</button>
      <button wire:click="deletePeriode" class="btn-danger">Hapus</button>
    </div>
  </div>
</div>
@endif

@if ($showDokumenModal)
<div class="vm-modal-overlay">
  <div class="vm-modal" style="max-width:640px; max-height:90vh; display:flex; flex-direction:column">
    <div class="vm-modal-head" style="flex-shrink:0">
      <div>
        <h3>{{ $editingDokumenId ? 'Edit' : 'Buat' }} Dokumen Visi Misi</h3>
        <div class="sub">{{ $selectedUnit?->nama_unit }}</div>
      </div>
      <button wire:click="$set('showDokumenModal',false)" style="background:none;border:none;cursor:pointer;color:#64748b;padding:4px;border-radius:6px;transition:background .12s" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='none'">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="vm-modal-body" style="flex:1;overflow-y:auto">
      <div>
        <label class="vm-label blue">Visi</label>
        <div x-data="quillField('formVisi', 'Tuliskan visi unit kerja...', '90px')" class="quill-wrapper" wire:ignore>
          <div x-ref="editor"></div>
        </div>
        @error('formVisi') <p style="font-size:12px;color:#dc2626;margin-top:4px">{{ $message }}</p> @enderror
      </div>
      <div>
        <label class="vm-label blue">Misi</label>
        <div x-data="quillField('formMisi', 'Tuliskan misi unit kerja...', '130px')" class="quill-wrapper" wire:ignore>
          <div x-ref="editor"></div>
        </div>
        @error('formMisi') <p style="font-size:12px;color:#dc2626;margin-top:4px">{{ $message }}</p> @enderror
      </div>
      <div>
        <label class="vm-label orange">Tujuan</label>
        <div x-data="quillField('formTujuan', 'Tuliskan tujuan unit kerja...', '130px')" class="quill-wrapper" wire:ignore>
          <div x-ref="editor"></div>
        </div>
        @error('formTujuan') <p style="font-size:12px;color:#dc2626;margin-top:4px">{{ $message }}</p> @enderror
      </div>
      <div>
        <label class="vm-label orange">Nilai</label>
        <div x-data="quillField('formNilai', 'Tuliskan nilai-nilai (values) unit kerja...', '110px')" class="quill-wrapper" wire:ignore>
          <div x-ref="editor"></div>
        </div>
        @error('formNilai') <p style="font-size:12px;color:#dc2626;margin-top:4px">{{ $message }}</p> @enderror
      </div>
    </div>
    <div class="vm-modal-foot" style="flex-shrink:0">
      <button wire:click="$set('showDokumenModal',false)" class="btn-ghost">Batal</button>
      <button @click="$wire.saveDokumen(
          window._quillInstances?.formVisi?.root.innerHTML ?? '',
          window._quillInstances?.formMisi?.root.innerHTML ?? '',
          window._quillInstances?.formTujuan?.root.innerHTML ?? '',
          window._quillInstances?.formNilai?.root.innerHTML ?? ''
        )" class="btn-primary">Simpan Dokumen</button>
    </div>
  </div>
</div>
@endif

@if ($showDeleteModal)
<div class="vm-modal-overlay">
  <div class="vm-modal" style="max-width:380px">
    <div class="vm-modal-body" style="padding: 24px">
      <div style="display:flex;align-items:center;gap:14px">
        <div style="width:44px;height:44px;border-radius:12px;background:#fee2e2;display:grid;place-items:center;flex-shrink:0">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
        </div>
        <div>
          <div style="font-size:14px;font-weight:700;color:#0E1F33;margin-bottom:4px">Hapus Dokumen Visi Misi</div>
          <div style="font-size:13px;color:#64748b;line-height:1.5">Yakin ingin menghapus dokumen <strong style="color:#0E1F33">{{ $selectedUnit?->nama_unit }}</strong>? Tindakan ini tidak dapat dibatalkan.</div>
        </div>
      </div>
    </div>
    <div class="vm-modal-foot">
      <button wire:click="$set('showDeleteModal',false)" class="btn-ghost">Batal</button>
      <button wire:click="deleteDokumen" class="btn-danger">Hapus</button>
    </div>
  </div>
</div>
@endif

{{-- Flash toast --}}
@if (session('success') || session('error'))
<div style="position:fixed;bottom:20px;right:20px;z-index:60;max-width:340px"
     x-data="{show:true}" x-show="show"
     x-init="setTimeout(()=>show=false,4000)"
     x-transition:leave="transition ease-in duration-300"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0">
  @if(session('success'))
    <div class="toast" style="color:#16a34a;border-color:#bbf7d0">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
      {{ session('success') }}
    </div>
  @endif
  @if(session('error'))
    <div class="toast" style="color:#dc2626;border-color:#fecaca">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
      {{ session('error') }}
    </div>
  @endif
</div>
@endif

</div>{{-- /Livewire root --}}
