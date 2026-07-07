<div class="w-full space-y-5">
    <div class="flex items-end justify-between gap-6 flex-wrap">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Kalender SPMI
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Kalender Kegiatan &amp; <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Tenggat</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">AMI, Monev, RTL, RTM, Akreditasi — semua jadwal &amp; deadline dalam satu tampilan.</p>
        </div>
        <button type="button" wire:click="toggleAll"
            class="px-4 py-2.5 rounded-lg text-sm font-semibold text-white" style="background:#1A4F8A;">
            {{ count($activeSources) === count($sources) ? 'Sembunyikan Semua' : 'Tampilkan Semua' }}
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        {{-- Sidebar legend & upcoming --}}
        <div class="space-y-4">
            <div class="bg-white rounded-xl p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-800 mb-3">Filter Sumber Event</h2>
                <div class="space-y-2">
                    @foreach($sources as $key => $info)
                        <label class="flex items-center gap-2 cursor-pointer hover:bg-slate-50 p-1.5 rounded transition">
                            <input type="checkbox" wire:click="toggleSource('{{ $key }}')"
                                @checked(in_array($key, $activeSources))
                                class="rounded" style="accent-color:{{ $info['color'] }};">
                            <span class="w-3 h-3 rounded-full flex-shrink-0" style="background:{{ $info['color'] }};"></span>
                            <span class="text-xs font-medium text-slate-700">{{ $info['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="bg-white rounded-xl p-5 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-bold text-slate-800">30 Hari ke Depan</h2>
                    <span class="text-xs px-2 py-0.5 rounded-full" style="background:#edf2fb;color:#2451a8;">{{ $totalUpcoming }}</span>
                </div>
                <div class="space-y-2">
                    @forelse($upcoming as $ev)
                        <a href="{{ $ev['extendedProps']['url'] ?? '#' }}"
                            class="block p-2 rounded-lg hover:bg-slate-50 transition"
                            style="border-left:3px solid {{ $ev['backgroundColor'] }};">
                            <div class="text-xs font-semibold text-slate-700 leading-tight">{{ $ev['title'] }}</div>
                            <div class="text-[10px] text-slate-500 mt-0.5">
                                {{ \Carbon\Carbon::parse($ev['start'])->translatedFormat('d M Y') }}
                                <span class="opacity-60">• {{ $ev['extendedProps']['sourceLabel'] ?? '' }}</span>
                            </div>
                        </a>
                    @empty
                        <div class="text-xs text-slate-400 italic text-center py-4">Tidak ada event 30 hari ke depan.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Calendar --}}
        <div class="lg:col-span-3 bg-white rounded-xl p-5 shadow-sm">
            <div id="spmi-calendar"
                wire:ignore
                x-data="spmiCalendar(@js($activeSources))"
                x-init="init()"
                x-on:calendar-sources-changed.window="updateSources($event.detail.sources)">
            </div>
        </div>
    </div>

    {{-- Event detail popover --}}
    <div x-data="{ open: false, ev: null }"
         x-on:show-event-detail.window="ev = $event.detail; open = true"
         x-show="open" x-cloak
         @click.self="open = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         style="background:rgba(0,0,0,0.5);">
        <div class="bg-white rounded-xl shadow-2xl max-w-md w-full" @click.stop>
            <template x-if="ev">
                <div>
                    <div class="px-5 py-3 rounded-t-xl" :style="`background:${ev.backgroundColor};color:white;`">
                        <div class="text-xs uppercase tracking-wider opacity-80" x-text="ev.extendedProps?.sourceLabel"></div>
                        <h3 class="text-base font-bold mt-0.5" x-text="ev.title"></h3>
                    </div>
                    <div class="px-5 py-4 space-y-2.5 text-sm">
                        <div class="flex items-center gap-2 text-slate-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span x-text="new Date(ev.start).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })"></span>
                        </div>
                        <div x-show="ev.extendedProps?.detail" class="text-slate-700 whitespace-pre-line leading-relaxed" x-text="ev.extendedProps?.detail"></div>
                    </div>
                    <div class="px-5 py-3 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="open = false" class="px-4 py-1.5 text-sm text-slate-600 hover:bg-slate-100 rounded-lg">Tutup</button>
                        <a x-show="ev.extendedProps?.url" :href="ev.extendedProps?.url"
                           class="px-4 py-1.5 rounded-lg text-sm font-semibold text-white shadow"
                           style="background:#2451a8;">
                            Buka Detail →
                        </a>
                    </div>
                </div>
            </template>
        </div>
    </div>

    @push('scripts')
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/main.min.css" rel="stylesheet">
    <style>
        /* ===== Tema modern FullCalendar — palet brand Tazkia ===== */
        #spmi-calendar {
            --fc-border-color: #EEECE4;
            --fc-today-bg-color: #f4f8ff;
            --fc-neutral-bg-color: #FCFBF7;
            --fc-page-bg-color: #fff;
            --fc-event-border-color: transparent;
            font-family: 'Lexend Deca', system-ui, sans-serif;
        }
        /* Judul bulan */
        #spmi-calendar .fc-toolbar-title { font-size: 1.25rem; font-weight: 600; color: #0E1F33; letter-spacing: -.01em; }
        #spmi-calendar .fc-toolbar.fc-header-toolbar { margin-bottom: 1rem; gap: .25rem; flex-wrap: wrap; }
        /* Tombol navigasi & view — gaya pill brand */
        #spmi-calendar .fc-button {
            background: #fff; border: 1px solid #E4E2DB; color: #5B6B7E;
            font-weight: 600; font-size: .8rem; text-transform: none;
            padding: .4rem .8rem; border-radius: .55rem; box-shadow: none; transition: all .15s;
        }
        #spmi-calendar .fc-button:hover { background: #f8faff; color: #2451a8; border-color: #c7d7f5; }
        #spmi-calendar .fc-button:focus { box-shadow: 0 0 0 3px rgba(36,81,168,.15); }
        #spmi-calendar .fc-button-primary:not(:disabled).fc-button-active,
        #spmi-calendar .fc-button-primary:not(:disabled):active {
            background: #2451a8; border-color: #2451a8; color: #fff;
        }
        #spmi-calendar .fc-today-button:disabled { background: #f1f5f9; color: #94a3b8; border-color: #E4E2DB; opacity: 1; }
        #spmi-calendar .fc-button-group { gap: .25rem; }
        #spmi-calendar .fc-button-group > .fc-button { border-radius: .55rem !important; }
        /* Header hari (Sen, Sel, …) */
        #spmi-calendar .fc-col-header-cell { background: #FAFAF7; padding: .5rem 0; }
        #spmi-calendar .fc-col-header-cell-cushion {
            font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em;
            color: #8594A6; padding: .35rem;
        }
        /* Sel tanggal */
        #spmi-calendar .fc-daygrid-day-number { font-size: .8rem; font-weight: 500; color: #475569; padding: .4rem .5rem; }
        #spmi-calendar .fc-daygrid-day.fc-day-other .fc-daygrid-day-number { color: #cbd5e1; }
        #spmi-calendar .fc-daygrid-day:hover { background: #fbfaf7; }
        /* Hari ini — angka jadi badge biru */
        #spmi-calendar .fc-day-today .fc-daygrid-day-number {
            background: #2451a8; color: #fff; border-radius: 999px;
            min-width: 1.5rem; text-align: center; margin: .25rem; padding: .15rem .3rem;
        }
        #spmi-calendar .fc-day-today { background: var(--fc-today-bg-color) !important; }
        /* Akhir pekan diberi tint lembut */
        #spmi-calendar .fc-day-sat, #spmi-calendar .fc-day-sun { background: #fcfcfa; }
        /* Event — pill membulat */
        #spmi-calendar .fc-daygrid-event {
            border-radius: .45rem; padding: .12rem .45rem; margin: .1rem .25rem;
            font-size: .72rem; font-weight: 600; border: none;
        }
        #spmi-calendar .fc-daygrid-event:hover { filter: brightness(.94); }
        #spmi-calendar .fc-daygrid-event .fc-event-time { font-weight: 700; opacity: .85; }
        #spmi-calendar .fc-event-title { font-weight: 600; }
        #spmi-calendar .fc-daygrid-more-link { font-size: .7rem; font-weight: 600; color: #2451a8; }
        /* List view (Daftar) */
        #spmi-calendar .fc-list-day-cushion { background: #FAFAF7; }
        #spmi-calendar .fc-list-event:hover td { background: #f8faff; }
        #spmi-calendar .fc-list-event-dot { border-width: 5px; }
        #spmi-calendar table, #spmi-calendar .fc-scrollgrid { border-radius: .6rem; overflow: hidden; }
        @media (max-width: 640px) {
            #spmi-calendar .fc-toolbar.fc-header-toolbar { flex-direction: column; align-items: stretch; }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/locales/id.global.min.js"></script>
    <script>
    function spmiCalendar(initialSources) {
        return {
            calendar: null,
            sources: initialSources,
            init() {
                this.calendar = new FullCalendar.Calendar(document.getElementById('spmi-calendar'), {
                    initialView: 'dayGridMonth',
                    locale: 'id',
                    height: 720,
                    fixedWeekCount: false,
                    dayMaxEventRows: 3,
                    firstDay: 1,
                    headerToolbar: {
                        left: 'prev,next today',
                        center: 'title',
                        right: 'dayGridMonth,timeGridWeek,listMonth',
                    },
                    buttonText: { today: 'Hari ini', month: 'Bulan', week: 'Minggu', list: 'Daftar' },
                    dayHeaderFormat: { weekday: 'short' },
                    events: (info, success, fail) => {
                        const params = new URLSearchParams({
                            start: info.startStr,
                            end: info.endStr,
                            sources: this.sources.join(','),
                        });
                        fetch('/api/calendar/events?' + params.toString())
                            .then(r => r.json()).then(success).catch(fail);
                    },
                    eventClick: (info) => {
                        info.jsEvent.preventDefault();
                        window.dispatchEvent(new CustomEvent('show-event-detail', { detail: {
                            title: info.event.title,
                            start: info.event.startStr,
                            backgroundColor: info.event.backgroundColor,
                            extendedProps: info.event.extendedProps,
                        }}));
                    },
                    eventDisplay: 'block',
                    dayMaxEvents: 3,
                });
                this.calendar.render();
            },
            updateSources(sources) {
                this.sources = sources;
                this.calendar.refetchEvents();
            },
        }
    }
    </script>
    @endpush
</div>
