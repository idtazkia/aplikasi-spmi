<?php

namespace App\Livewire\Survei;

use App\Models\SurveiPertanyaan;
use App\Models\SurveiTemplate;
use App\Models\TahunAkademik;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Builder extends Component
{
    public ?SurveiTemplate $template = null;

    // Meta
    public string $nama = '';
    public string $target_responden = 'mahasiswa';
    public ?int $tahun_akademik_id = null;
    public string $deskripsi = '';
    public string $pengantar = '';
    public string $status = 'draft';
    public ?string $tanggal_buka = null;
    public ?string $tanggal_tutup = null;
    public bool $allow_anonymous = true;

    public function mount(?SurveiTemplate $template = null): void
    {
        abort_unless(auth()->user()->can('survei.manage'), 403);
        if ($template) {
            $this->template = $template;
            $this->nama              = $this->template->nama;
            $this->target_responden  = $this->template->target_responden;
            $this->tahun_akademik_id = $this->template->tahun_akademik_id;
            $this->deskripsi         = $this->template->deskripsi ?? '';
            $this->pengantar         = $this->template->pengantar ?? '';
            $this->status            = $this->template->status;
            $this->tanggal_buka      = $this->template->tanggal_buka?->format('Y-m-d');
            $this->tanggal_tutup     = $this->template->tanggal_tutup?->format('Y-m-d');
            $this->allow_anonymous   = $this->template->allow_anonymous;
        } else {
            $this->tahun_akademik_id = TahunAkademik::aktif()?->id;
        }
    }

    public function saveMeta()
    {
        abort_unless(auth()->user()->can('survei.manage'), 403);
        $this->validate([
            'nama'              => 'required|string|max:255',
            'target_responden'  => 'required|in:mahasiswa,dosen,tendik,alumni,pengguna_lulusan,mitra',
            'tahun_akademik_id' => 'required|exists:tahun_akademiks,id',
            'deskripsi'         => 'nullable|string|max:5000',
            'pengantar'         => 'nullable|string|max:5000',
            'status'            => 'required|in:draft,aktif,tutup',
            'tanggal_buka'      => 'nullable|date',
            'tanggal_tutup'     => 'nullable|date|after_or_equal:tanggal_buka',
        ]);

        $data = [
            'nama'              => $this->nama,
            'target_responden'  => $this->target_responden,
            'tahun_akademik_id' => $this->tahun_akademik_id,
            'deskripsi'         => $this->deskripsi ?: null,
            'pengantar'         => $this->pengantar ?: null,
            'status'            => $this->status,
            'tanggal_buka'      => $this->tanggal_buka ?: null,
            'tanggal_tutup'     => $this->tanggal_tutup ?: null,
            'allow_anonymous'   => $this->allow_anonymous,
        ];

        if ($this->template) {
            $this->template->update($data);
        } else {
            $data['created_by'] = auth()->id();
            $this->template = SurveiTemplate::create($data);
        }

        session()->flash('success', 'Survei disimpan.');
        return redirect()->route('survei.builder.edit', $this->template);
    }

    // ─── Pertanyaan builder ───

    public function addPertanyaan(string $tipe): void
    {
        if (! $this->template) {
            session()->flash('error', 'Simpan info survei dulu sebelum tambah pertanyaan.');
            return;
        }

        $urutan = SurveiPertanyaan::where('survei_template_id', $this->template->id)->max('urutan') ?? -1;
        SurveiPertanyaan::create([
            'survei_template_id' => $this->template->id,
            'urutan'             => $urutan + 1,
            'tipe'               => $tipe,
            'pertanyaan'         => 'Pertanyaan baru...',
            'skala_min'          => $tipe === 'nps' ? 0 : 1,
            'skala_max'          => $tipe === 'nps' ? 10 : 5,
            'opsi'               => in_array($tipe, ['pilihan_ganda', 'multiple_choice']) ? [
                ['nilai' => 1, 'label' => 'Opsi 1'],
                ['nilai' => 2, 'label' => 'Opsi 2'],
            ] : null,
        ]);
    }

    public function updatePertanyaan(int $id, string $field, string $value): void
    {
        SurveiPertanyaan::find($id)?->update([$field => $value]);
    }

    public function togglePertanyaanWajib(int $id): void
    {
        $p = SurveiPertanyaan::find($id);
        if ($p) $p->update(['wajib' => !$p->wajib]);
    }

    public function addOpsi(int $id): void
    {
        $p = SurveiPertanyaan::find($id);
        if (! $p) return;
        $opsi = $p->opsi ?? [];
        $opsi[] = ['nilai' => count($opsi) + 1, 'label' => 'Opsi ' . (count($opsi) + 1)];
        $p->update(['opsi' => $opsi]);
    }

    public function removeOpsi(int $id, int $idx): void
    {
        $p = SurveiPertanyaan::find($id);
        if (! $p) return;
        $opsi = $p->opsi ?? [];
        unset($opsi[$idx]);
        $p->update(['opsi' => array_values($opsi)]);
    }

    public function updateOpsiLabel(int $id, int $idx, string $label): void
    {
        $p = SurveiPertanyaan::find($id);
        if (! $p) return;
        $opsi = $p->opsi ?? [];
        if (isset($opsi[$idx])) {
            $opsi[$idx]['label'] = $label;
            $p->update(['opsi' => $opsi]);
        }
    }

    public function deletePertanyaan(int $id): void
    {
        SurveiPertanyaan::find($id)?->delete();
    }

    public function moveUp(int $id): void
    {
        $p = SurveiPertanyaan::find($id);
        if (! $p || $p->urutan === 0) return;
        $prev = SurveiPertanyaan::where('survei_template_id', $p->survei_template_id)
            ->where('urutan', $p->urutan - 1)->first();
        if ($prev) {
            $prev->update(['urutan' => $p->urutan]);
            $p->update(['urutan' => $p->urutan - 1]);
        }
    }

    public function moveDown(int $id): void
    {
        $p = SurveiPertanyaan::find($id);
        if (! $p) return;
        $next = SurveiPertanyaan::where('survei_template_id', $p->survei_template_id)
            ->where('urutan', $p->urutan + 1)->first();
        if ($next) {
            $next->update(['urutan' => $p->urutan]);
            $p->update(['urutan' => $p->urutan + 1]);
        }
    }

    public function render(): \Illuminate\View\View
    {
        $tahunAkademiks = TahunAkademik::orderByDesc('tahun_mulai')->orderBy('semester')->get();
        $pertanyaans = $this->template
            ? SurveiPertanyaan::where('survei_template_id', $this->template->id)->orderBy('urutan')->get()
            : collect();

        return view('livewire.survei.builder', compact('tahunAkademiks', 'pertanyaans'));
    }
}
