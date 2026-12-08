<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }} — @yield('title', 'Dashboard')</title>
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    {{-- ApexCharts DIHAPUS: 621KB render-blocking di <head> tiap halaman, TAK dipakai (chart pakai Chart.js via @push per-halaman). --}}
    <style>
        /* Sidebar nav items */
        .nav-item {
            display: flex; align-items: center; gap: 10px;
            padding: 8px 10px; border-radius: 7px;
            font-size: 13.5px; font-weight: 500;
            color: rgba(255,255,255,0.75);
            transition: background 0.12s, color 0.12s;
            position: relative; cursor: pointer;
        }
        .nav-item:hover {
            background: rgba(255,255,255,0.10);
            color: #fff;
        }
        .nav-item svg { flex-shrink: 0; opacity: 0.7; }
        .nav-item:hover svg { opacity: 1; }
        .nav-item.active {
            background: #F47920;
            color: #fff;
            font-weight: 600;
        }
        .nav-item.active svg { opacity: 1; }
        .nav-item.active::before {
            content: "";
            position: absolute; left: -12px; top: 7px; bottom: 7px;
            width: 3px; background: #fff;
            border-radius: 0 2px 2px 0;
        }
        .nav-sub {
            display: block;
            padding: 6px 10px 6px 36px; border-radius: 6px;
            font-size: 13px; font-weight: 500;
            color: rgba(255,255,255,0.6);
            transition: background 0.12s, color 0.12s;
        }
        .nav-sub:hover { color: #fff; background: rgba(255,255,255,0.08); }
        .nav-sub.active { color: #fff; font-weight: 600; background: #F47920; }
        .nav-label {
            font-size: 10px; font-weight: 600; letter-spacing: 0.1em;
            text-transform: uppercase; color: rgba(255,255,255,0.35);
            padding: 14px 10px 6px;
        }
        /* Kontras input: teks ketikan gelap, placeholder abu jelas (berlaku semua menu di area konten) */
        main input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="file"]),
        main textarea, main select { color: #0f172a; }
        main input::placeholder, main textarea::placeholder { color: #94a3b8; opacity: 1; }
        /* Border abu Tailwind → cream brand (selaras palet dashboard) */
        main .border-slate-200 { border-color: #E4E2DB; }
        main .border-slate-100 { border-color: #EEECE4; }
        /* Fallback pra-Alpine: di mobile sidebar tersembunyi agar tak berkedip menutupi konten */
        @media (max-width: 1023px) {
            aside[data-sidebar]:not([data-ready]) { transform: translateX(-100%); }
        }
        [x-cloak] { display: none !important; }

        /* ── Safety-net responsif (Fase 2): berlaku global untuk area konten ── */
        @media (max-width: 640px) {
            /* Tabel padat → bisa digeser horizontal (scroll bersih); sel TAK wrap agar kolom teks
               tidak terjepit jadi tinggi/berantakan saat width:100% memaksa muat. */
            main table { display: block; width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; white-space: nowrap; }
            main table td, main table th { white-space: nowrap; }
            /* Grid berkolom banyak yang BELUM diberi breakpoint responsif → ciutkan agar tak meluber.
               (Grid yang sudah punya sm:/md:/lg:/xl:grid-cols dibiarkan sesuai desain penulisnya.) */
            main [class*="grid-cols-3"]:not([class*="sm:grid-cols"]):not([class*="md:grid-cols"]):not([class*="lg:grid-cols"]):not([class*="xl:grid-cols"]),
            main [class*="grid-cols-4"]:not([class*="sm:grid-cols"]):not([class*="md:grid-cols"]):not([class*="lg:grid-cols"]):not([class*="xl:grid-cols"]) {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
            main [class*="grid-cols-5"]:not([class*="sm:grid-cols"]):not([class*="md:grid-cols"]):not([class*="lg:grid-cols"]):not([class*="xl:grid-cols"]),
            main [class*="grid-cols-6"]:not([class*="sm:grid-cols"]):not([class*="md:grid-cols"]):not([class*="lg:grid-cols"]):not([class*="xl:grid-cols"]),
            main [class*="grid-cols-11"], main [class*="grid-cols-12"] {
                grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            }
            /* Cegah elemen lebar-tetap membuat halaman geser tak sengaja */
            main img, main svg, main video { max-width: 100%; }
            /* Field filter/pencarian lebar (min-w-40..64) → penuh & menumpuk di mobile.
               (min-w-0 = pola truncation, sengaja TIDAK disentuh.) */
            main .min-w-40, main .min-w-44, main .min-w-48, main .min-w-52,
            main .min-w-56, main .min-w-60, main .min-w-64 { min-width: 100% !important; }
            /* Baris kartu "konten | tombol aksi" (pakai items-start) → tumpuk di mobile agar
               tombol pindah ke bawah, tak berdesakan. Header/toolbar (items-center) TAK terpengaruh.
               align-items:stretch supaya anak mengisi lebar penuh (bukan menyempit ke konten). */
            main .flex.items-start.justify-between { flex-direction: column; align-items: stretch; }
            /* Tabel data opt-in `.spmi-cards` → tiap baris jadi KARTU (label:nilai) di mobile,
               ganti scroll horizontal yang menyembunyikan kolom penting. */
            main table.spmi-cards { display:block; width:100%; white-space:normal; overflow:visible; }
            main table.spmi-cards thead { display:none; }
            main table.spmi-cards tbody { display:block; }
            main table.spmi-cards tr { display:block; background:#fff; border:1px solid #E4E2DB; border-radius:12px; margin-bottom:10px; overflow:hidden; }
            main table.spmi-cards td { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:8px 14px !important; border:0 !important; border-bottom:1px solid #F1F0EA !important; text-align:right; white-space:normal; }
            main table.spmi-cards td:last-child { border-bottom:0 !important; }
            main table.spmi-cards td::before { content:attr(data-label); font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:#8592A8; text-align:left; flex:none; white-space:nowrap; }
            main table.spmi-cards td:first-child { display:block; text-align:left; background:#FAFBFE; border-bottom:1px solid #EEECE4 !important; padding:11px 14px !important; }
            main table.spmi-cards td:first-child::before { display:none; }
            main table.spmi-cards td[colspan] { display:block; text-align:center; }
            main table.spmi-cards td[colspan]::before { display:none; }
        }
    </style>
</head>
<body class="min-h-screen" style="background:#FAFAF7; font-family:'Lexend Deca',system-ui,sans-serif;"
      x-data="{
          desktop: window.matchMedia('(min-width:1024px)').matches,
          sidebarOpen: window.matchMedia('(min-width:1024px)').matches,
          init() {
              this.$el.querySelector('aside[data-sidebar]')?.setAttribute('data-ready','');
              window.matchMedia('(min-width:1024px)').addEventListener('change', e => {
                  this.desktop = e.matches;
                  this.sidebarOpen = e.matches;
              });
          }
      }">

    <!-- ====== BACKDROP (mobile saat drawer terbuka) ====== -->
    <div x-show="sidebarOpen && !desktop" x-transition.opacity @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-black/50 lg:hidden" style="display:none"></div>

    <!-- ====== SIDEBAR ====== -->
    <aside data-sidebar class="fixed top-0 left-0 z-50 h-screen w-64 flex flex-col transition-transform"
           style="background:#1A3978; border-right:1px solid #15306a;"
           :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">

        <!-- Brand -->
        <div class="flex items-center gap-3 px-4 py-3.5" style="border-bottom:1px solid rgba(255,255,255,0.08);">
            <div class="relative flex-shrink-0 w-9 h-9 rounded-lg overflow-hidden flex items-center justify-center"
                 style="background:#fff;border:1px solid rgba(255,255,255,0.15);">
                <img src="{{ asset('logo.png') }}" alt="T" class="w-7 h-7 object-contain">
            </div>
            <div>
                <p class="text-white text-sm font-bold leading-tight tracking-tight">SPMI Tazkia</p>
                <p class="text-xs" style="color:rgba(255,255,255,0.45);">Penjaminan Mutu Internal</p>
            </div>
            {{-- Tombol tutup drawer (mobile) --}}
            <button @click="sidebarOpen = false" class="ml-auto p-1.5 rounded-lg text-white/70 hover:bg-white/10 lg:hidden" aria-label="Tutup menu">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Navigation -->
        {{-- Di mobile: tutup drawer saat sebuah tautan menu ditekan (bukan tombol grup collapse) --}}
        <nav id="sidebar-nav" class="flex-1 overflow-y-auto px-3 py-3 space-y-0.5"
             @click="if (!desktop && $event.target.closest('a')) sidebarOpen = false">

            <!-- Dashboard -->
            <a href="{{ route('dashboard') }}"
               class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                Dashboard
            </a>

            {{-- Konteks aktif: di Mode Auditor, sembunyikan menu operasional (Disposisi + unit) — fokus ke AMI. --}}
            @php $ctxMode = auth()->user()->hasMultipleContexts() ? auth()->user()->activeMode() : null; @endphp

            {{-- Disposisi (semua pengguna, KECUALI mode auditor) --}}
            @if($ctxMode !== 'auditor')
            @php $disposisiAktif = auth()->user()->disposisiMasuk()->whereIn('status', ['ditugaskan','dikerjakan'])->count(); @endphp
            <a href="{{ route('disposisi.index') }}"
               class="nav-item {{ request()->routeIs('disposisi.*') ? 'active' : '' }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
                Disposisi
                @if($disposisiAktif > 0)
                <span class="ml-auto inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full text-[10px] font-bold text-white" style="background:#f07820">{{ $disposisiAktif }}</span>
                @endif
            </a>
            @endif

            @if($ctxMode !== 'auditor')
            @can('visi_misi.view')
            <!-- Visi Misi -->
            <a href="{{ route('visi-misi.index') }}"
               class="nav-item {{ request()->routeIs('visi-misi.*') ? 'active' : '' }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                Visi, Misi & Tujuan
            </a>

            @endcan

            {{-- Pusat Arsip — terbuka untuk SEMUA role; isi dokumen di-scope per unit --}}
            <a href="{{ route('dokumen.library') }}"
               class="nav-item {{ request()->routeIs('dokumen.*') ? 'active' : '' }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Pusat Arsip
            </a>

            {{-- Master Referensi — standalone, di bawah Pusat Arsip (lihat: rip.view) --}}
            @can('rip.view')
            <a href="{{ route('referensi.index') }}"
               class="nav-item {{ request()->routeIs('referensi.*') ? 'active' : '' }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                Master Referensi
            </a>
            @endcan

            @can('dokumen.view')
            <!-- Perangkat SPMI -->
            <div x-data="{ open: {{ (request()->routeIs('dokumen-mutu.*') || request()->routeIs('mutu.standar.*')) ? 'true' : 'false' }} }">
                <button @click="open = !open"
                        class="nav-item w-full justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
                        </svg>
                        <span>Perangkat SPMI</span>
                    </div>
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                         class="transition-transform" :class="open ? 'rotate-180' : ''" style="opacity:0.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" x-collapse class="mt-0.5 space-y-0.5">
                    <a href="{{ route('dokumen-mutu.kebijakan.index') }}"
                       class="nav-sub {{ request()->routeIs('dokumen-mutu.kebijakan.*') ? 'active' : '' }}">
                        Kebijakan SPMI
                    </a>
                    <a href="{{ route('dokumen-mutu.manual.index') }}"
                       class="nav-sub {{ request()->routeIs('dokumen-mutu.manual.*') ? 'active' : '' }}">
                        Manual SPMI
                    </a>
                    <a href="{{ route('dokumen-mutu.formulir.index') }}"
                       class="nav-sub {{ request()->routeIs('dokumen-mutu.formulir.*') ? 'active' : '' }}">
                        Formulir SPMI
                    </a>
                </div>
            </div>

            @endcan

            @canany(['rip.view','renstra.view','renop.view','standar_mutu.view'])
            <!-- Perencanaan -->
            <div x-data="{ open: {{ (request()->routeIs('perencanaan.*') || request()->routeIs('mutu.standar.*')) ? 'true' : 'false' }} }">
                <button @click="open = !open"
                        class="nav-item w-full justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                        <span>Perencanaan</span>
                    </div>
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                         class="transition-transform" :class="open ? 'rotate-180' : ''" style="opacity:0.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" x-collapse class="mt-0.5 space-y-0.5">
                    @foreach([
                        ['route' => 'perencanaan.rip.index',    'pattern' => 'perencanaan.rip.*',    'label' => 'RIP',     'perm' => 'rip.view'],
                        ['route' => 'perencanaan.renstra.index','pattern' => 'perencanaan.renstra.*','label' => 'Renstra', 'perm' => 'renstra.view'],
                        ['route' => 'mutu.standar.index',       'pattern' => 'mutu.standar.*',       'label' => 'Standar Mutu', 'perm' => 'standar_mutu.view'],
                        ['route' => 'perencanaan.renop.index',  'pattern' => 'perencanaan.renop.*',  'label' => 'Renop',   'perm' => 'renop.view'],
                        ['route' => 'perencanaan.roadmap',      'pattern' => 'perencanaan.roadmap',  'label' => 'Roadmap', 'perm' => 'renstra.view'],
                    ] as $item)
                    @can($item['perm'])
                    <a href="{{ route($item['route']) }}"
                       class="nav-sub {{ request()->routeIs($item['pattern']) ? 'active' : '' }}">
                        {{ $item['label'] }}
                    </a>
                    @endcan
                    @endforeach
                </div>
            </div>

            @endcan

            @can('sasaran_mutu.view')
            <!-- Sasaran Mutu -->
            <a href="{{ route('mutu.sasaran.index') }}"
               class="nav-item {{ request()->routeIs('mutu.sasaran.*') ? 'active' : '' }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                </svg>
                Sasaran Mutu
            </a>
            @endcan

            @canany(['monev.view','survei.view','tracer.view'])
            <!-- Monev -->
            <div x-data="{ open: {{ request()->routeIs('monev.*') || request()->routeIs('survei.*') || request()->routeIs('tracer.*') || request()->routeIs('dampak-tridarma.*') ? 'true' : 'false' }} }">
                <button @click="open = !open" class="nav-item w-full justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                        <span>Monev</span>
                    </div>
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="transition-transform" :class="open ? 'rotate-180' : ''" style="opacity:0.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" x-collapse class="mt-0.5 space-y-0.5">
                    @can('monev.view')
                    <a href="{{ route('monev.periode.index') }}" class="nav-sub {{ request()->routeIs('monev.periode.*') ? 'active' : '' }}">
                        Periode Monev
                    </a>
                    <a href="{{ route('monev.pelaksanaan.index') }}" class="nav-sub {{ request()->routeIs('monev.pelaksanaan.*') ? 'active' : '' }}">
                        Pelaksanaan
                    </a>
                    <a href="{{ route('monev.monitoring') }}" class="nav-sub {{ request()->routeIs('monev.monitoring') ? 'active' : '' }}">
                        Monitoring Pengisian
                    </a>
                    <a href="{{ route('dampak-tridarma.index') }}" class="nav-sub {{ request()->routeIs('dampak-tridarma.*') ? 'active' : '' }}">
                        Dampak Tridarma
                    </a>
                    @endcan
                    @can('survei.view')
                    <a href="{{ route('survei.index') }}" class="nav-sub {{ request()->routeIs('survei.*') ? 'active' : '' }}">
                        Survei Kepuasan
                    </a>
                    @endcan
                    @can('tracer.view')
                    <a href="{{ route('tracer.index') }}" class="nav-sub {{ request()->routeIs('tracer.*') ? 'active' : '' }}">
                        Tracer Study
                    </a>
                    @endcan
                </div>
            </div>

            @endcan
            @endif {{-- /menu operasional unit (blok atas) --}}

            @canany(['ami.view','ami.tindak_lanjut','ami.audit'])
            <!-- AMI -->
            <div x-data="{ open: {{ request()->routeIs('ami.*') ? 'true' : 'false' }} }">
                <button @click="open = !open"
                        class="nav-item w-full justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                        <span>AMI</span>
                    </div>
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                         class="transition-transform" :class="open ? 'rotate-180' : ''" style="opacity:0.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" x-collapse class="mt-0.5 space-y-0.5">
                    {{-- Submenu khusus auditor/pengelola — disembunyikan di Mode Pimpinan/Unit (auditee). --}}
                    @if($ctxMode !== 'unit')
                    @can('ami.view')
                    <a href="{{ route('ami.periode.index') }}"
                       class="nav-sub {{ request()->routeIs('ami.periode.*') ? 'active' : '' }}">
                        Periode AMI
                    </a>
                    @endcan
                    @canany(['ami.view','ami.audit'])
                    <a href="{{ route('ami.jadwal.index') }}"
                       class="nav-sub {{ request()->routeIs('ami.jadwal.*') || request()->routeIs('ami.pelaksanaan.*') ? 'active' : '' }}">
                        {{ auth()->user()->can('ami.view') ? 'Jadwal Audit' : 'Audit Saya' }}
                    </a>
                    @endcanany
                    @endif
                    <a href="{{ route('ami.temuan.index') }}"
                       class="nav-sub {{ request()->routeIs('ami.temuan.*') ? 'active' : '' }}">
                        @if($ctxMode === 'unit')
                        Tindak Lanjut (RTL)
                        @else
                        {{ auth()->user()->canManageAmi() ? 'Temuan & RTL' : (auth()->user()->can('ami.audit') ? 'Temuan Audit' : 'Tindak Lanjut (RTL)') }}
                        @endif
                    </a>
                    {{-- Ketua tim auditor: menulis Kesimpulan/Narasi Audit unit yang ia pimpin (LPM punya menu Laporan AMI penuh). --}}
                    @if($ctxMode !== 'unit' && ! auth()->user()->can('ami.view') && auth()->user()->isKetuaAuditor())
                    <a href="{{ route('ami.laporan.narasi') }}"
                       class="nav-sub {{ request()->routeIs('ami.laporan.narasi') ? 'active' : '' }}">
                        Kesimpulan Audit
                    </a>
                    @endif
                    @if($ctxMode !== 'unit')
                    @can('ami.view')
                    <a href="{{ route('ami.laporan.index') }}"
                       class="nav-sub {{ request()->routeIs('ami.laporan.*') ? 'active' : '' }}">
                        Laporan AMI
                    </a>
                    <a href="{{ route('ami.auditor.index') }}"
                       class="nav-sub {{ request()->routeIs('ami.auditor.*') ? 'active' : '' }}">
                        Master Auditor
                    </a>
                    @endcan
                    @endif
                </div>
            </div>

            @endcan

            @if($ctxMode !== 'auditor')
            {{-- Menu Pengendalian sendiri TERBUKA utk semua user login, krn submenu RTM di
                 dalamnya adaptif (lihat Rtm/Index.php) — peserta biasa tanpa pengendalian.view
                 tetap perlu masuk ke sini utk lihat RTM tempat dirinya jadi peserta. Submenu
                 lain (CI, Benchmarking, Revisi Standar) tetap digembok pengendalian.view. --}}
            <!-- Pengendalian -->
            <div x-data="{ open: {{ request()->routeIs('pengendalian.*') ? 'true' : 'false' }} }">
                <button @click="open = !open"
                        class="nav-item w-full justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <span>Pengendalian</span>
                    </div>
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                         class="transition-transform" :class="open ? 'rotate-180' : ''" style="opacity:0.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" x-collapse class="mt-0.5 space-y-0.5">
                    <a href="{{ route('pengendalian.rtm.index') }}"
                       class="nav-sub {{ request()->routeIs('pengendalian.rtm.*') ? 'active' : '' }}">
                        RTM
                    </a>
                    @can('pengendalian.view')
                    <a href="{{ route('pengendalian.ci.index') }}"
                       class="nav-sub {{ request()->routeIs('pengendalian.ci.*') ? 'active' : '' }}">
                        Continuous Improvement
                    </a>
                    <a href="{{ route('pengendalian.benchmarking.index') }}"
                       class="nav-sub {{ request()->routeIs('pengendalian.benchmarking.*') ? 'active' : '' }}">
                        Benchmarking
                    </a>
                    <a href="{{ route('pengendalian.revisi-standar.index') }}"
                       class="nav-sub {{ request()->routeIs('pengendalian.revisi-standar.*') ? 'active' : '' }}">
                        Revisi Standar
                    </a>
                    @endcan
                </div>
            </div>

            @can('akreditasi.view')
            <!-- Akreditasi -->
            <div x-data="{ open: {{ request()->routeIs('akreditasi.*') ? 'true' : 'false' }} }">
                <button @click="open = !open"
                        class="nav-item w-full justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Akreditasi</span>
                    </div>
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                         class="transition-transform" :class="open ? 'rotate-180' : ''" style="opacity:0.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" x-collapse class="mt-0.5 space-y-0.5">
                    <a href="{{ route('akreditasi.prediksi') }}"
                       class="nav-sub {{ request()->routeIs('akreditasi.prediksi') ? 'active' : '' }}">
                        Prediksi Peringkat
                    </a>
                    <a href="{{ route('akreditasi.capaian') }}"
                       class="nav-sub {{ request()->routeIs('akreditasi.capaian') ? 'active' : '' }}">
                        Capaian Indikator
                    </a>
                    <a href="{{ route('akreditasi.lkps-dashboard') }}"
                       class="nav-sub {{ request()->routeIs('akreditasi.lkps-dashboard') ? 'active' : '' }}">
                        Dashboard LKPS
                    </a>
                    <a href="{{ route('akreditasi.lkpt-dashboard-page') }}"
                       class="nav-sub {{ request()->routeIs('akreditasi.lkpt-dashboard-page') ? 'active' : '' }}">
                        Dashboard LKPT
                    </a>
                    <a href="{{ route('akreditasi.lkps-data') }}"
                       class="nav-sub {{ request()->routeIs('akreditasi.lkps-data') || request()->routeIs('akreditasi.lkps-detail') ? 'active' : '' }}">
                        Data Metrik LKPS
                    </a>
                    <a href="{{ route('akreditasi.lkps-rekap') }}"
                       class="nav-sub {{ request()->routeIs('akreditasi.lkps-rekap') ? 'active' : '' }}">
                        Rekap LKPS (TS)
                    </a>
                    <a href="{{ route('akreditasi.profil-dosen') }}"
                       class="nav-sub {{ request()->routeIs('akreditasi.profil-dosen') ? 'active' : '' }}">
                        Profil Dosen (SISTER)
                    </a>
                    <a href="{{ route('akreditasi.dashboard-tridharma') }}"
                       class="nav-sub {{ request()->routeIs('akreditasi.dashboard-tridharma') ? 'active' : '' }}">
                        Dashboard Tridharma
                    </a>
                    <a href="{{ route('akreditasi.master.index') }}"
                       class="nav-sub {{ request()->routeIs('akreditasi.master.*') ? 'active' : '' }}">
                        Master Akreditasi Prodi
                    </a>
                    @can('akreditasi.manage')
                    <a href="{{ route('akreditasi.matriks') }}"
                       class="nav-sub {{ request()->routeIs('akreditasi.matriks') ? 'active' : '' }}">
                        Matriks Penilaian LAM
                    </a>
                    @endcan
                    <a href="{{ route('akreditasi.institusi.index') }}"
                       class="nav-sub {{ request()->routeIs('akreditasi.institusi.index') ? 'active' : '' }}">
                        Akreditasi Institusi
                    </a>
                    <a href="{{ route('akreditasi.proses.index') }}"
                       class="nav-sub {{ request()->routeIs('akreditasi.proses.*') ? 'active' : '' }}">
                        Proses (LED + LKPS)
                    </a>
                </div>
            </div>

            <!-- Reports & Calendar -->
            @endcan

            <div class="nav-label">Laporan & Kalender</div>

            @can('laporan.view')
            <a href="{{ route('reports.center') }}"
               class="nav-item {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Report Center
            </a>
            @endcan

            @hasanyrole('admin|lpm')
            <a href="{{ route('histori.tahunan') }}"
               class="nav-item {{ request()->routeIs('histori.*') ? 'active' : '' }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Histori Tahunan
            </a>
            @endhasanyrole

            <a href="{{ route('calendar.index') }}"
               class="nav-item {{ request()->routeIs('calendar.*') ? 'active' : '' }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                Kalender SPMI
            </a>

            <!-- Approval -->
            <div class="nav-label">Approval & Workflow</div>

            <a href="{{ route('approval.request.index') }}"
               class="nav-item {{ request()->routeIs('approval.request.*') ? 'active' : '' }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.031 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
                Approval Center
            </a>

            @role('admin|lpm')
            <a href="{{ route('approval.workflow.index') }}"
               class="nav-item {{ request()->routeIs('approval.workflow.*') ? 'active' : '' }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                Workflow Template
            </a>
            @endrole

            <!-- Admin section -->
            @canany(['users.manage','master.manage','akreditasi.view'])
            <div class="nav-label">Administrasi</div>

            @can('akreditasi.view')
            <a href="{{ route('institusi.profil') }}"
               class="nav-item {{ request()->routeIs('institusi.profil') ? 'active' : '' }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0H5m14 0h2M5 21H3m9-13h.01M9 8h.01M15 8h.01M9 12h.01M15 12h.01M9 16h.01M15 16h.01"/>
                </svg>
                Profil Institusi
            </a>
            @endcan

            @can('users.manage')
            <a href="{{ route('admin.users.index') }}"
               class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                Manajemen Pengguna
            </a>
            @endcan

            @can('master.manage')
            <a href="{{ route('admin.master.index') }}"
               class="nav-item {{ request()->routeIs('admin.master.*') ? 'active' : '' }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                Master Data
            </a>
            @endcan
            @role('admin')
            <a href="{{ route('admin.log-aktivitas') }}"
               class="nav-item {{ request()->routeIs('admin.log-aktivitas') ? 'active' : '' }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
                Log Aktivitas
            </a>
            @endrole
            @endcanany
            @endif {{-- /menu operasional unit (blok bawah) --}}

        </nav>

        <!-- User footer -->
        <div class="px-3 py-3" style="border-top:1px solid rgba(255,255,255,0.08);">
            <div x-data="{ open: false }" class="relative">
                <button @click="open = !open"
                        class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-lg transition-colors hover:bg-white/10">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0"
                         style="background:#F47920;">
                        {{ strtoupper(substr(auth()->user()->nama_lengkap, 0, 2)) }}
                    </div>
                    <div class="flex-1 min-w-0 text-left">
                        <p class="text-sm font-semibold text-white leading-tight truncate">{{ auth()->user()->nama_lengkap }}</p>
                        <p class="text-xs truncate" style="color:rgba(255,255,255,0.45);">
                            @if(auth()->user()->hasMultipleContexts())@if(auth()->user()->activeMode() === 'auditor')🛡️ Mode Auditor@else{{ auth()->user()->activeUnit()?->nama_unit ?? auth()->user()->roleLabel() }}@endif @else{{ auth()->user()->roleLabel() }}@endif
                        </p>
                    </div>
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="color:rgba(255,255,255,0.4)">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 15l5 5 5-5M7 9l5-5 5 5"/>
                    </svg>
                </button>
                <div x-show="open" @click.outside="open = false" x-transition
                     class="absolute bottom-full left-0 right-0 mb-1 bg-white rounded-xl shadow-xl border py-1 z-50"
                     style="border-color:#E4E2DB;">
                    @php
                        $myContexts = auth()->user()->availableContexts();
                        $activeUnitId = auth()->user()->activeUnitId();
                        $activeMode = auth()->user()->activeMode();
                    @endphp
                    @if(count($myContexts) > 1)
                    <div class="px-4 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Ganti Konteks</div>
                    @foreach($myContexts as $c)
                    @php
                        $isAud = $c['type'] === 'auditor';
                        $aktif = $isAud ? ($activeMode === 'auditor') : ($activeMode === 'unit' && (int)$c['id'] === (int)$activeUnitId);
                        $url = $isAud ? route('context.auditor') : route('context.set', $c['id']);
                    @endphp
                    <a href="{{ $url }}" class="flex items-center gap-2 px-4 py-2 text-sm hover:bg-gray-50" style="color:{{ $aktif ? ($isAud ? '#c2410c' : '#2451a8') : '#0E1F33' }};">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            @if($aktif)<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>@else<circle cx="12" cy="12" r="9" stroke-width="1.5"/>@endif
                        </svg>
                        <span class="truncate {{ $aktif ? 'font-semibold' : '' }}">{{ $isAud ? 'Auditor' : $c['label'] }}</span>
                    </a>
                    @endforeach
                    <hr class="my-1" style="border-color:#EEECE4;">
                    @endif
                    <a href="{{ route('profile') }}" class="block px-4 py-2 text-sm hover:bg-gray-50" style="color:#0E1F33;">
                        Profil Saya
                    </a>
                    <hr class="my-1" style="border-color:#EEECE4;">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    <!-- ====== MAIN ====== -->
    <div class="transition-all duration-300" :class="(desktop && sidebarOpen) ? 'ml-64' : 'ml-0'">

        <!-- Topbar -->
        <header class="sticky top-0 z-30 bg-white" style="border-bottom:1px solid #E4E2DB;">
            <div class="flex items-center justify-between px-4 sm:px-6 py-3.5">

                <!-- Left: toggle + breadcrumb -->
                <div class="flex items-center gap-2 sm:gap-4 min-w-0 flex-1">
                    <button @click="sidebarOpen = !sidebarOpen"
                            class="p-1.5 rounded-lg transition-colors hover:bg-gray-100 flex-shrink-0"
                            style="color:#5B6B7E;" aria-label="Buka/tutup menu">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <nav class="flex items-center gap-1.5 text-sm min-w-0 overflow-hidden whitespace-nowrap" style="color:#5B6B7E;">
                        <a href="{{ route('dashboard') }}" class="hover:text-gray-900 transition-colors font-medium flex-shrink-0">SPMI</a>
                        @yield('breadcrumb')
                    </nav>
                </div>

                <!-- Right: tahun akademik + user -->
                <div class="flex items-center gap-3">
                    @php $ta = \App\Models\TahunAkademik::aktif(); @endphp
                    @if($ta)
                    <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold"
                          style="background:#FEF1E6; color:#DD650F;">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-400"></span>
                        {{ $ta->nama }}
                    </span>
                    @endif

                    <livewire:notifikasi.bell />

                    <a href="{{ route('profile') }}"
                       class="flex items-center gap-2 px-2 py-1.5 rounded-lg transition-colors hover:bg-gray-50">
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-white text-xs font-bold"
                             style="background:#1A4F8A;">
                            {{ strtoupper(substr(auth()->user()->nama_lengkap, 0, 2)) }}
                        </div>
                        <span class="hidden md:block text-sm font-medium" style="color:#0E1F33;">
                            {{ auth()->user()->nama_lengkap }}
                        </span>
                    </a>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="px-4 sm:px-6 lg:px-8 py-5 sm:py-7 pb-16">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
    @stack('scripts')

    {{-- Pertahankan posisi scroll sidebar antar-navigasi (reload penuh & wire:navigate) --}}
    <script>
        (function () {
            var KEY = '__sbScroll';
            var save = function () {
                var nav = document.getElementById('sidebar-nav');
                if (nav) sessionStorage.setItem(KEY, nav.scrollTop);
            };
            var restore = function () {
                var nav = document.getElementById('sidebar-nav');
                var v = sessionStorage.getItem(KEY);
                if (nav && v !== null) nav.scrollTop = parseInt(v, 10);
            };
            // Simpan posisi setiap kali sidebar di-scroll (capture: tangkap scroll elemen dalam).
            document.addEventListener('scroll', function (e) {
                if (e.target && e.target.id === 'sidebar-nav') save();
            }, true);
            // Simpan juga tepat sebelum berpindah/menutup halaman.
            window.addEventListener('beforeunload', save);
            document.addEventListener('livewire:navigating', save);
            // Pulihkan saat halaman dimuat (reload penuh) & setelah wire:navigate.
            document.addEventListener('livewire:navigated', restore);
            document.addEventListener('DOMContentLoaded', restore);
            if (document.readyState !== 'loading') restore();
        })();
    </script>
</body>
</html>
