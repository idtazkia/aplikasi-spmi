<div class="min-h-screen py-10 px-4" style="background:linear-gradient(135deg,#f8fafc 0%,#edf2fb 100%)">
    <div class="max-w-3xl mx-auto">
        @if($submitted)
        <div class="bg-white rounded-2xl shadow-lg p-10 text-center">
            <div class="w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-5" style="background:#dcfce7">
                <svg class="w-10 h-10" fill="none" stroke="#16a34a" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </div>
            <h1 class="text-2xl font-bold text-slate-800 mb-2">Terima kasih!</h1>
            <p class="text-slate-500">Jawaban Anda telah disimpan. Kontribusi Anda sangat berarti untuk peningkatan mutu kami.</p>
        </div>
        @else
        {{-- Header --}}
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden mb-5">
            <div class="px-8 py-6" style="background:linear-gradient(135deg,#0E1F33 0%,#2451a8 100%)">
                <p class="text-xs font-bold tracking-widest uppercase" style="color:#f07820">Survei Kepuasan · {{ $template->targetLabel() }}</p>
                <h1 class="text-2xl font-bold text-white mt-1">{{ $template->nama }}</h1>
                @if($template->tahunAkademik) <p class="text-blue-200 text-sm mt-1">{{ $template->tahunAkademik->nama }}</p> @endif
            </div>
            @if($template->pengantar)
            <div class="px-8 py-5 border-b border-slate-100">
                <p class="text-sm text-slate-700 whitespace-pre-line leading-relaxed">{{ $template->pengantar }}</p>
            </div>
            @endif
        </div>

        <form wire:submit="submit" class="space-y-5">
            {{-- Identitas (opsional) --}}
            @if(!auth()->check())
            <div class="bg-white rounded-2xl shadow-md p-6">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-4">Identitas Responden (Opsional)</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Nama</label>
                        <input wire:model="nama_responden" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Email</label>
                        <input wire:model="email_responden" type="email" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">NIM/NIDN/ID</label>
                        <input wire:model="identifier_responden" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                </div>
            </div>
            @endif

            {{-- Pertanyaan --}}
            @foreach($template->pertanyaans as $p)
            <div class="bg-white rounded-2xl shadow-md p-6" wire:key="q-{{ $p->id }}">
                <div class="flex items-start gap-3 mb-4">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold text-white flex-shrink-0" style="background:#2451a8">{{ $p->urutan + 1 }}</div>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-slate-800">{{ $p->pertanyaan }} @if($p->wajib) <span class="text-red-500">*</span> @endif</p>
                        @if($p->petunjuk) <p class="text-xs text-slate-500 mt-1">{{ $p->petunjuk }}</p> @endif
                    </div>
                </div>

                @if($p->tipe === 'likert')
                <div class="grid grid-cols-5 gap-2 ml-11">
                    @for($i = $p->skala_min; $i <= $p->skala_max; $i++)
                    @php $label = ['Sangat Tidak Setuju', 'Tidak Setuju', 'Netral', 'Setuju', 'Sangat Setuju'][$i - 1] ?? "Skala {$i}"; @endphp
                    <label class="cursor-pointer">
                        <input type="radio" wire:model="answers.{{ $p->id }}.nilai_skala" value="{{ $i }}" class="sr-only peer">
                        <div class="px-2 py-3 rounded-lg border-2 text-center transition-all peer-checked:border-blue-600 peer-checked:bg-blue-50 hover:border-slate-400" style="border-color:#e2e8f0">
                            <p class="text-2xl font-bold" style="color:#2451a8">{{ $i }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ $label }}</p>
                        </div>
                    </label>
                    @endfor
                </div>
                @elseif($p->tipe === 'rating')
                <div class="flex items-center gap-2 ml-11">
                    @for($i = $p->skala_min; $i <= $p->skala_max; $i++)
                    <label class="cursor-pointer">
                        <input type="radio" wire:model="answers.{{ $p->id }}.nilai_skala" value="{{ $i }}" class="sr-only peer">
                        <div class="w-12 h-12 rounded-lg border-2 flex items-center justify-center text-2xl transition-all peer-checked:border-orange-500 peer-checked:bg-orange-50" style="border-color:#e2e8f0">⭐</div>
                    </label>
                    @endfor
                    <span class="text-sm text-slate-500 ml-2">{{ $answers[$p->id]['nilai_skala'] ?? 0 }} / {{ $p->skala_max }}</span>
                </div>
                @elseif($p->tipe === 'nps')
                <div class="ml-11">
                    <div class="grid grid-cols-11 gap-1">
                        @for($i = 0; $i <= 10; $i++)
                        <label class="cursor-pointer">
                            <input type="radio" wire:model="answers.{{ $p->id }}.nilai_skala" value="{{ $i }}" class="sr-only peer">
                            @php $bg = $i <= 6 ? '#fee2e2' : ($i <= 8 ? '#fef9c3' : '#dcfce7'); @endphp
                            <div class="px-2 py-2 rounded text-center text-sm font-bold transition-all border-2 hover:opacity-80 peer-checked:ring-2 peer-checked:ring-blue-600" style="background:{{ $bg }};border-color:transparent">{{ $i }}</div>
                        </label>
                        @endfor
                    </div>
                    <div class="flex justify-between text-[10px] text-slate-500 mt-1"><span>Tidak akan merekomendasikan</span><span>Sangat merekomendasikan</span></div>
                </div>
                @elseif($p->tipe === 'pilihan_ganda')
                <div class="space-y-2 ml-11">
                    @foreach($p->opsi ?? [] as $o)
                    <label class="flex items-center gap-2 p-3 rounded-lg border-2 cursor-pointer hover:bg-slate-50" style="border-color:#e2e8f0">
                        <input type="radio" wire:model="answers.{{ $p->id }}.nilai_skala" value="{{ $o['nilai'] ?? '' }}" class="w-4 h-4" style="accent-color:#2451a8">
                        <span class="text-sm text-slate-700">{{ $o['label'] ?? '' }}</span>
                    </label>
                    @endforeach
                </div>
                @elseif($p->tipe === 'multiple_choice')
                <div class="space-y-2 ml-11">
                    @foreach($p->opsi ?? [] as $o)
                    <label class="flex items-center gap-2 p-3 rounded-lg border-2 cursor-pointer hover:bg-slate-50" style="border-color:#e2e8f0">
                        <input type="checkbox" @checked(in_array($o['nilai'] ?? null, $answers[$p->id]['pilihan'] ?? [])) wire:click="toggleMultiPilihan({{ $p->id }}, {{ $o['nilai'] ?? 0 }})" class="w-4 h-4" style="accent-color:#2451a8">
                        <span class="text-sm text-slate-700">{{ $o['label'] ?? '' }}</span>
                    </label>
                    @endforeach
                </div>
                @elseif($p->tipe === 'essay')
                <div class="ml-11">
                    <textarea wire:model="answers.{{ $p->id }}.teks" rows="4" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                </div>
                @endif
                @error("answers.{$p->id}") <p class="mt-2 text-xs text-red-500 ml-11">{{ $message }}</p> @enderror
            </div>
            @endforeach

            <div class="bg-white rounded-2xl shadow-md p-6">
                <button type="submit" class="w-full py-3 rounded-lg text-white font-semibold" style="background:linear-gradient(135deg,#1a3670,#2451a8)" wire:loading.attr="disabled" wire:target="submit">
                    <span wire:loading.remove wire:target="submit">Kirim Jawaban</span>
                    <span wire:loading wire:target="submit">Mengirim...</span>
                </button>
            </div>
        </form>
        @endif
    </div>
</div>
