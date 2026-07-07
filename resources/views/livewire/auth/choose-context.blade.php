<div class="w-full max-w-lg">
    @section('title', 'Pilih Konteks')
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 p-8">
        <div class="text-center mb-6">
            <div class="flex justify-center mb-3">
                <img src="{{ asset('logo.png') }}" alt="Logo Tazkia" class="h-12 w-auto">
            </div>
            <h1 class="text-xl font-bold text-slate-800">Masuk sebagai…</h1>
            <p class="text-slate-500 text-sm mt-1">Anda memiliki beberapa peran. Pilih konteks yang ingin Anda gunakan.</p>
        </div>

        <div class="space-y-2.5">
            @foreach($contexts as $c)
            @php
                $isAuditor = $c['type'] === 'auditor';
                $url = $isAuditor ? route('context.auditor') : route('context.set', $c['id']);
                $accent = $isAuditor ? '#f07820' : '#2451a8';
            @endphp
            <a href="{{ $url }}" wire:navigate.prefetch="false"
               class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl border transition hover:shadow-sm"
               style="border-color:#E4E2DB;"
               onmouseover="this.style.borderColor='{{ $accent }}'; this.style.background='#fbfaf7';"
               onmouseout="this.style.borderColor='#E4E2DB'; this.style.background='#fff';">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-lg flex items-center justify-center text-white flex-shrink-0" style="background:{{ $accent }};">
                        @if($isAuditor)
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        @else
                        <span class="text-sm font-bold">{{ strtoupper(substr($c['label'], 0, 1)) }}</span>
                        @endif
                    </span>
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-slate-800 truncate">{{ $c['label'] }}</div>
                        <div class="text-xs text-slate-400 truncate">{{ $c['sub'] }}</div>
                    </div>
                </div>
                <svg class="w-5 h-5 text-slate-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
            @endforeach
        </div>

        <p class="text-center text-xs text-slate-400 mt-6">Konteks bisa diganti kapan saja lewat menu profil di pojok atas.</p>
    </div>
</div>
