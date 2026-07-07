<div class="relative" x-data="{ open: @entangle('open') }" @click.outside="open = false">
    {{-- Bell trigger --}}
    <button type="button" wire:click="toggle"
        class="relative flex items-center justify-center w-10 h-10 rounded-full hover:bg-slate-100 transition">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0a3 3 0 11-6 0"/>
        </svg>
        @if($unreadCount > 0)
            <span class="absolute -top-0.5 -right-0.5 flex items-center justify-center text-[10px] font-bold text-white rounded-full"
                style="background:#f07820;min-width:18px;height:18px;padding:0 5px;">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    {{-- Dropdown --}}
    <div x-show="open" x-cloak x-transition
        class="absolute right-0 mt-2 z-50 bg-white rounded-xl shadow-2xl border border-slate-200 overflow-hidden"
        style="width:380px;max-height:520px;">
        {{-- Header --}}
        <div class="flex items-center justify-between px-4 py-3 border-b border-slate-200" style="background:#f8fafc;">
            <div>
                <div class="font-bold text-slate-800">Notifikasi</div>
                <div class="text-xs text-slate-500">{{ $unreadCount }} belum dibaca</div>
            </div>
            @if($unreadCount > 0)
                <button type="button" wire:click="markAllAsRead"
                    class="text-xs font-medium px-2 py-1 rounded hover:bg-slate-200" style="color:#2451a8;">
                    Tandai semua dibaca
                </button>
            @endif
        </div>

        {{-- List --}}
        <div class="overflow-y-auto" style="max-height:400px;">
            @forelse($recent as $notif)
                @php $colors = $notif->levelColor(); @endphp
                <div class="flex gap-3 px-4 py-3 border-b border-slate-100 hover:bg-slate-50 transition {{ $notif->isRead() ? '' : 'bg-blue-50/30' }}">
                    <div class="flex-shrink-0 w-9 h-9 rounded-full flex items-center justify-center"
                        style="background:{{ $colors[1] }};">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="{{ $colors[2] }}" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $notif->tipeIcon() }}"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <div class="text-sm font-semibold text-slate-800 leading-tight">{{ $notif->judul }}</div>
                            @unless($notif->isRead())
                                <span class="flex-shrink-0 w-2 h-2 rounded-full mt-1.5" style="background:{{ $colors[0] }};"></span>
                            @endunless
                        </div>
                        <div class="text-xs text-slate-600 mt-0.5 line-clamp-2">{{ $notif->pesan }}</div>
                        <div class="flex items-center gap-2 mt-2">
                            <span class="text-[10px] text-slate-400">{{ $notif->created_at->diffForHumans() }}</span>
                            @if($notif->aksi_url)
                                <a href="{{ $notif->aksi_url }}" wire:click="markAsRead({{ $notif->id }})"
                                    class="text-[11px] font-medium px-2 py-0.5 rounded" style="background:#edf2fb;color:#2451a8;">
                                    {{ $notif->aksi_label ?? 'Buka' }} →
                                </a>
                            @endif
                            @unless($notif->isRead())
                                <button type="button" wire:click="markAsRead({{ $notif->id }})"
                                    class="text-[11px] text-slate-500 hover:text-slate-800">
                                    Tandai dibaca
                                </button>
                            @endunless
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-6 py-12 text-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0a3 3 0 11-6 0"/>
                    </svg>
                    <div class="text-sm text-slate-500">Tidak ada notifikasi</div>
                </div>
            @endforelse
        </div>

        {{-- Footer --}}
        <div class="px-4 py-2.5 border-t border-slate-200 text-center" style="background:#f8fafc;">
            <a href="{{ route('notifikasi.index') }}" class="text-sm font-medium" style="color:#2451a8;">
                Lihat semua notifikasi →
            </a>
        </div>
    </div>
</div>
