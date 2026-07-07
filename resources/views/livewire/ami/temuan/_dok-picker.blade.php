{{--
    Picker "Pilih dari Dokumen" generik (dipakai untuk dokumen pendukung RTL & bukti realisasi).
    Parameter @include:
      $title       judul modal
      $showProp    nama properti bool state buka/tutup (mis. 'showRtlDocPicker')
      $searchProp  nama properti string pencarian
      $closeMethod nama metode tutup
      $toggleMethod nama metode toggle pilih (menerima id)
      $library     Collection dokumen hasil pencarian
      $selectedIds array id yang terpilih
--}}
<div x-data x-show="$wire.{{ $showProp }}" x-transition.opacity class="fixed inset-0 z-[60] flex items-center justify-center p-4" style="display:none">
    <div class="absolute inset-0 bg-black/50" @click="$wire.{{ $closeMethod }}()"></div>
    <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-2xl flex flex-col" style="max-height:85vh">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h3 class="text-base font-bold text-slate-800">{{ $title }}</h3>
            <button type="button" @click="$wire.{{ $closeMethod }}()" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="px-6 py-3 border-b border-slate-100">
            <input wire:model.live.debounce.300ms="{{ $searchProp }}" type="text" placeholder="Cari nama / no. dokumen…"
                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
            <p class="mt-1 text-[11px] text-slate-400">Dokumen dari pustaka (datacenter, lintas unit). Yang dipilih akan ditautkan ke RTL ini.</p>
        </div>
        <div class="flex-1 overflow-y-auto px-3 py-2">
            @forelse($library as $doc)
                @php $dipilih = in_array($doc->id, $selectedIds); @endphp
                <button type="button" wire:click="{{ $toggleMethod }}({{ $doc->id }})"
                    class="w-full text-left flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-slate-50"
                    style="{{ $dipilih ? 'background:#EDF2FB;' : '' }}">
                    <span class="w-4 h-4 rounded border flex items-center justify-center flex-shrink-0"
                          style="{{ $dipilih ? 'background:#2451a8;border-color:#2451a8;color:#fff;' : 'border-color:#cbd5e1;' }}">
                        @if($dipilih)<svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>@endif
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm text-slate-800 truncate">{{ $doc->nama }}</span>
                        <span class="block text-xs text-slate-400 truncate">{{ $doc->no_dokumen ?: strtoupper($doc->tipe) }} · {{ $doc->namaFileTampil() }}</span>
                    </span>
                </button>
            @empty
                <p class="text-center text-sm text-slate-400 py-8">Tidak ada dokumen ditemukan.</p>
            @endforelse
        </div>
        <div class="flex items-center justify-between px-6 py-3 border-t border-slate-100">
            <span class="text-xs text-slate-500">{{ count($selectedIds) }} dokumen dipilih</span>
            <button type="button" @click="$wire.{{ $closeMethod }}()" class="px-4 py-2 rounded-lg text-white text-sm font-semibold" style="background:#2451a8;">Selesai</button>
        </div>
    </div>
</div>
