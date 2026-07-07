<div class="w-full space-y-5">
    {{-- Header --}}
    <div class="flex items-end justify-between gap-6 flex-wrap">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Pusat Notifikasi
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Notifikasi <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Sistem</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Pengingat RTL, akreditasi, monev, audit &amp; approval yang membutuhkan perhatian.</p>
        </div>
        <div class="flex gap-2">
            @if($stats['unread'] > 0)
                <button type="button" wire:click="markAllAsRead"
                    class="px-4 py-2.5 rounded-lg text-sm font-semibold" style="background:#F2EFE7;color:#0E1F33;">
                    Tandai semua dibaca
                </button>
            @endif
            <button type="button" wire:click="generateNow"
                class="px-4 py-2.5 rounded-lg text-sm font-semibold text-white" style="background:#1A4F8A;">
                Generate Sekarang
            </button>
        </div>
    </div>

    {{-- Flash --}}
    @if(session('success'))
        <div class="rounded-lg px-4 py-3 text-sm" style="background:#dcfce7;color:#15803d;border-left:4px solid #16a34a;">
            {{ session('success') }}
        </div>
    @endif

    {{-- Stats --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl p-4 shadow-sm" style="border-left:4px solid #2451a8;">
            <div class="text-xs text-slate-500 uppercase tracking-wider">Total Notifikasi</div>
            <div class="text-2xl font-bold mt-1" style="color:#2451a8;">{{ $stats['total'] }}</div>
        </div>
        <div class="bg-white rounded-xl p-4 shadow-sm" style="border-left:4px solid #f07820;">
            <div class="text-xs text-slate-500 uppercase tracking-wider">Belum Dibaca</div>
            <div class="text-2xl font-bold mt-1" style="color:#f07820;">{{ $stats['unread'] }}</div>
        </div>
        <div class="bg-white rounded-xl p-4 shadow-sm" style="border-left:4px solid #dc2626;">
            <div class="text-xs text-slate-500 uppercase tracking-wider">Kritis</div>
            <div class="text-2xl font-bold mt-1" style="color:#dc2626;">{{ $stats['critical'] }}</div>
        </div>
        <div class="bg-white rounded-xl p-4 shadow-sm" style="border-left:4px solid #16a34a;">
            <div class="text-xs text-slate-500 uppercase tracking-wider">7 Hari Terakhir</div>
            <div class="text-2xl font-bold mt-1" style="color:#16a34a;">{{ $stats['this_week'] }}</div>
        </div>
    </div>

    {{-- Filter --}}
    <div class="bg-white rounded-xl p-4 shadow-sm">
        <div class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[200px]">
                <label class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Pencarian</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari judul atau pesan..."
                    class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2"
                    style="--tw-ring-color:#2451a8;">
            </div>
            <div class="min-w-[160px]">
                <label class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Tipe</label>
                <select wire:model.live="tipe"
                    class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2"
                    style="--tw-ring-color:#2451a8;">
                    <option value="">Semua tipe</option>
                    @foreach($tipes as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[140px]">
                <label class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Status</label>
                <select wire:model.live="status"
                    class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2"
                    style="--tw-ring-color:#2451a8;">
                    <option value="all">Semua</option>
                    <option value="unread">Belum dibaca</option>
                    <option value="read">Sudah dibaca</option>
                </select>
            </div>
            <button type="button" wire:click="clearFilters"
                class="px-3 py-2 text-sm text-slate-600 hover:text-slate-800 hover:bg-slate-100 rounded-lg">
                Reset
            </button>
        </div>
    </div>

    {{-- List --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        @forelse($notifikasis as $notif)
            @php $colors = $notif->levelColor(); @endphp
            <div class="flex gap-4 px-5 py-4 border-b border-slate-100 hover:bg-slate-50 transition {{ $notif->isRead() ? '' : 'bg-blue-50/20' }}"
                style="{{ $notif->isRead() ? '' : 'border-left:3px solid '.$colors[0].';' }}">
                <div class="flex-shrink-0 w-11 h-11 rounded-full flex items-center justify-center"
                    style="background:{{ $colors[1] }};">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="{{ $colors[2] }}" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $notif->tipeIcon() }}"/>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-sm font-bold text-slate-800">{{ $notif->judul }}</h3>
                                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full uppercase"
                                    style="background:{{ $colors[1] }};color:{{ $colors[2] }};">
                                    {{ $notif->level }}
                                </span>
                                @unless($notif->isRead())
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full"
                                        style="background:#f07820;color:white;">BARU</span>
                                @endunless
                            </div>
                            <p class="text-sm text-slate-600 mt-1">{{ $notif->pesan }}</p>
                            <div class="flex items-center gap-3 mt-2 text-xs text-slate-500">
                                <span>{{ $notif->created_at->translatedFormat('d M Y, H:i') }}</span>
                                <span>•</span>
                                <span>{{ $notif->created_at->diffForHumans() }}</span>
                                <span>•</span>
                                <span class="font-medium">{{ $tipes[$notif->tipe] ?? $notif->tipe }}</span>
                            </div>
                        </div>
                        <div class="flex flex-col items-end gap-1">
                            @if($notif->aksi_url)
                                <a href="{{ $notif->aksi_url }}" wire:click="markAsRead({{ $notif->id }})"
                                    class="text-xs font-semibold px-3 py-1.5 rounded-lg whitespace-nowrap"
                                    style="background:#2451a8;color:white;">
                                    {{ $notif->aksi_label ?? 'Buka' }} →
                                </a>
                            @endif
                            <div class="flex items-center gap-2 text-xs">
                                @unless($notif->isRead())
                                    <button type="button" wire:click="markAsRead({{ $notif->id }})"
                                        class="text-slate-500 hover:text-slate-800">
                                        Tandai dibaca
                                    </button>
                                @endunless
                                <button type="button" wire:click="delete({{ $notif->id }})"
                                    wire:confirm="Hapus notifikasi ini?"
                                    class="text-red-500 hover:text-red-700">
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="px-6 py-16 text-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-16 h-16 mx-auto text-slate-300 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0a3 3 0 11-6 0"/>
                </svg>
                <h3 class="text-base font-semibold text-slate-700">Tidak ada notifikasi</h3>
                <p class="text-sm text-slate-500 mt-1">Notifikasi akan muncul saat ada RTL overdue, akreditasi expired, dll.</p>
            </div>
        @endforelse

        @if($notifikasis->hasPages())
            <div class="px-5 py-3 border-t border-slate-200" style="background:#f8fafc;">
                {{ $notifikasis->links() }}
            </div>
        @endif
    </div>
</div>
