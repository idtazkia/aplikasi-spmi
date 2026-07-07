<?php

namespace App\Livewire\Survei;

use App\Models\SurveiJawaban;
use App\Models\SurveiRespons;
use App\Models\SurveiTemplate;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.auth')]
class PublicForm extends Component
{
    public SurveiTemplate $template;
    public array $answers = [];
    public string $nama_responden = '';
    public string $email_responden = '';
    public string $identifier_responden = '';
    public bool $submitted = false;

    public function mount(string $slug): void
    {
        $this->template = SurveiTemplate::where('slug', $slug)
            ->where('status', 'aktif')
            ->with('pertanyaans')
            ->firstOrFail();

        // Init answers
        foreach ($this->template->pertanyaans as $p) {
            $this->answers[$p->id] = ['nilai_skala' => null, 'teks' => '', 'pilihan' => []];
        }
    }

    public function submit()
    {
        // Validate wajib
        foreach ($this->template->pertanyaans as $p) {
            if ($p->wajib) {
                $a = $this->answers[$p->id] ?? null;
                $hasAnswer = match($p->tipe) {
                    'essay'           => !empty(trim($a['teks'] ?? '')),
                    'multiple_choice' => !empty($a['pilihan'] ?? []),
                    default           => $a['nilai_skala'] !== null && $a['nilai_skala'] !== '',
                };
                if (! $hasAnswer) {
                    $this->addError("answers.{$p->id}", "Pertanyaan #{$p->urutan} wajib diisi.");
                    return;
                }
            }
        }

        $respons = SurveiRespons::create([
            'survei_template_id' => $this->template->id,
            'responden_id'       => auth()->id(),
            'token_anonim'       => $this->template->allow_anonymous && !auth()->check() ? Str::random(40) : null,
            'nama_responden'     => $this->nama_responden ?: null,
            'email_responden'    => $this->email_responden ?: null,
            'identifier_responden' => $this->identifier_responden ?: null,
            'ip_address'         => request()->ip(),
            'completed_at'       => now(),
        ]);

        foreach ($this->template->pertanyaans as $p) {
            $a = $this->answers[$p->id] ?? null;
            if (! $a) continue;
            SurveiJawaban::create([
                'survei_respons_id'    => $respons->id,
                'survei_pertanyaan_id' => $p->id,
                'nilai_skala'          => $a['nilai_skala'] !== null && $a['nilai_skala'] !== '' ? $a['nilai_skala'] : null,
                'teks_jawaban'         => !empty($a['teks']) ? $a['teks'] : null,
                'pilihan_jawaban'      => !empty($a['pilihan']) ? $a['pilihan'] : null,
            ]);
        }

        $this->submitted = true;
    }

    public function toggleMultiPilihan(int $pertanyaanId, $nilai): void
    {
        $current = $this->answers[$pertanyaanId]['pilihan'] ?? [];
        if (in_array($nilai, $current)) {
            $current = array_values(array_diff($current, [$nilai]));
        } else {
            $current[] = $nilai;
        }
        $this->answers[$pertanyaanId]['pilihan'] = $current;
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.survei.public-form');
    }
}
