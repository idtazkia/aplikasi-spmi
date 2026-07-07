<?php

namespace App\Livewire\Admin\Users;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\User;
use App\Models\UnitKerja;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;
    use WithFileUploads;

    public string $search = '';
    public string $filterRole = '';

    // Modal state
    public bool $showModal = false;
    public bool $showDeleteModal = false;
    public ?int $editingId = null;
    public ?int $deletingId = null;
    public string $deletingName = '';

    // Form fields
    #[Validate('required|string|max:255', message: 'Nama lengkap wajib diisi.')]
    public string $nama_lengkap = '';

    #[Validate('required|email|max:255', message: 'Email tidak valid.')]
    public string $email = '';

    #[Validate('nullable|string|max:20')]
    public string $nip = '';

    #[Validate('required|exists:unit_kerjas,id', message: 'Unit kerja wajib dipilih.')]
    public ?int $unit_kerja_id = null;

    #[Validate('required|exists:roles,name', message: 'Role wajib dipilih.')]
    public string $role = '';

    public string $password = '';
    public bool $is_active = true;
    public array $extra_unit_ids = [];   // unit tambahan (selain unit utama) — untuk pejabat multi-unit

    // Impor massal
    public bool $showImportModal = false;
    public $importFile = null;
    public array $importRows = [];   // pratinjau hasil parse + validasi
    public array $importStats = [];  // ringkasan setelah impor
    public bool $imported = false;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    // ===== Impor massal pengguna =====

    public function openImport(): void
    {
        $this->reset(['importFile', 'importRows', 'importStats', 'imported']);
        $this->resetValidation();
        $this->showImportModal = true;
    }

    /** Unduh template CSV (kolom + 1 contoh baris). */
    public function downloadTemplate()
    {
        $header = ['nama_lengkap', 'email', 'nip', 'unit', 'role', 'password'];
        $contoh = ['Budi Santoso', 'budi@tazkia.ac.id', '198001012010011001', 'LPM', 'dosen', '(kosongkan = auto)'];
        return response()->streamDownload(function () use ($header, $contoh) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF"); // BOM agar Excel kenali UTF-8
            fputcsv($out, $header, ';', '"', '');     // separator titik-koma (;)
            fputcsv($out, $contoh, ';', '"', '');
            fclose($out);
        }, 'template-impor-pengguna.csv', ['Content-Type' => 'text/csv']);
    }

    public function updatedImportFile(): void
    {
        $this->parseImport();
    }

    /** Baca file (CSV/XLSX), validasi tiap baris → $importRows. */
    protected function parseImport(): void
    {
        $this->importRows = [];
        $this->imported = false;
        $this->validate(
            ['importFile' => 'required|file|max:10240|mimes:csv,txt,xlsx'],
            ['importFile.mimes' => 'Format harus CSV atau XLSX.', 'importFile.max' => 'Maksimal 10MB.']
        );

        $ext = strtolower($this->importFile->getClientOriginalExtension());
        $rows = $ext === 'xlsx' ? $this->readXlsx() : $this->readCsv();

        // Peta unit (kode & nama, lowercase) + role
        $units = UnitKerja::where('is_active', true)->get();
        $unitByKode = $units->filter(fn ($u) => $u->kode)->keyBy(fn ($u) => mb_strtolower(trim($u->kode)));
        $unitByNama = $units->keyBy(fn ($u) => mb_strtolower(trim($u->nama_unit)));
        $roleNames  = Role::pluck('name')->map(fn ($r) => mb_strtolower($r))->all();
        $emailAdaDb = User::pluck('email')->map(fn ($e) => mb_strtolower($e))->all();

        $emailDiFile = [];
        foreach ($rows as $i => $r) {
            $nama  = trim((string) ($r[0] ?? ''));
            $email = mb_strtolower(trim((string) ($r[1] ?? '')));
            $nip   = trim((string) ($r[2] ?? ''));
            $unitS = mb_strtolower(trim((string) ($r[3] ?? '')));
            $roleS = mb_strtolower(trim((string) ($r[4] ?? '')));
            $pass  = trim((string) ($r[5] ?? ''));

            if ($nama === '' && $email === '' && $unitS === '' && $roleS === '') continue; // baris kosong

            $errs = [];
            if ($nama === '') $errs[] = 'nama kosong';
            if ($email === '') $errs[] = 'email kosong';
            elseif (! filter_var($email, FILTER_VALIDATE_EMAIL)) $errs[] = 'email tidak valid';
            elseif (in_array($email, $emailAdaDb, true)) $errs[] = 'email sudah terdaftar';
            elseif (in_array($email, $emailDiFile, true)) $errs[] = 'email duplikat di file';

            // Cocokkan unit: kode / nama / nama dgn underscore-sebagai-spasi (toleran).
            $unitNorm = trim(preg_replace('/\s+/', ' ', str_replace('_', ' ', $unitS)));
            $unit = $unitByKode->get($unitS)
                ?? $unitByNama->get($unitS)
                ?? $unitByNama->get($unitNorm);
            if ($unitS === '') $errs[] = 'unit kosong';
            elseif (! $unit) $errs[] = "unit '{$r[3]}' tidak dikenal";

            if ($roleS === '') $errs[] = 'role kosong';
            elseif (! in_array($roleS, $roleNames, true)) $errs[] = "role '{$r[4]}' tidak dikenal";

            if ($pass !== '' && mb_strlen($pass) < 8) $errs[] = 'password < 8 karakter';

            if ($email !== '') $emailDiFile[] = $email;

            $this->importRows[] = [
                'baris'        => $i + 2, // +2: header + 1-index
                'nama_lengkap' => $nama,
                'email'        => $email,
                'nip'          => $nip,
                'unit_id'      => $unit?->id,
                'unit_label'   => $unit?->nama_unit ?? ($r[3] ?? ''),
                'role'         => $unit && empty($errs) ? $roleS : $roleS,
                'password'     => $pass,
                'valid'        => empty($errs),
                'errors'       => $errs,
            ];
        }
    }

    protected function readCsv(): array
    {
        $rows = [];
        $path = $this->importFile->getRealPath();

        // Deteksi separator dari baris header: ';' (default template), ',', atau TAB (TSV dari Excel/Sheets).
        $firstLine = '';
        if (($peek = fopen($path, 'r')) !== false) {
            $firstLine = (string) fgets($peek);
            fclose($peek);
        }
        $counts = [';' => substr_count($firstLine, ';'), ',' => substr_count($firstLine, ','), "\t" => substr_count($firstLine, "\t")];
        arsort($counts);
        $delim = $counts[array_key_first($counts)] > 0 ? array_key_first($counts) : ';';

        if (($h = fopen($path, 'r')) !== false) {
            $no = 0;
            while (($data = fgetcsv($h, 0, $delim, '"', '')) !== false) {
                $no++;
                if ($no === 1) continue; // header
                // bersihkan BOM di sel pertama
                if (isset($data[0])) $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', $data[0]);
                $rows[] = $data;
            }
            fclose($h);
        }
        return $rows;
    }

    protected function readXlsx(): array
    {
        $rows = [];
        $reader = new \OpenSpout\Reader\XLSX\Reader();
        $reader->open($this->importFile->getRealPath());
        foreach ($reader->getSheetIterator() as $sheet) {
            $no = 0;
            foreach ($sheet->getRowIterator() as $row) {
                $no++;
                if ($no === 1) continue;
                $rows[] = $row->toArray();
            }
            break;
        }
        $reader->close();
        return $rows;
    }

    /** Simpan baris-baris valid → buat user + role. */
    public function runImport(): void
    {
        abort_unless(auth()->user()->can('users.manage'), 403);
        if (empty($this->importRows)) { $this->parseImport(); }

        $berhasil = 0; $gagal = 0; $dibuat = [];
        foreach ($this->importRows as $r) {
            if (! $r['valid']) { $gagal++; continue; }
            // hindari balapan duplikat
            if (User::where('email', $r['email'])->exists()) { $gagal++; continue; }

            $plain = $r['password'] !== '' ? $r['password'] : Str::password(10, true, true, false);
            $user = User::create([
                'nama_lengkap'  => $r['nama_lengkap'],
                'email'         => $r['email'],
                'nip'           => $r['nip'] ?: null,
                'unit_kerja_id' => $r['unit_id'],
                'is_active'     => true,
                'password'      => Hash::make($plain),
            ]);
            $user->assignRole($r['role']);
            if ($r['unit_id']) $user->units()->sync([(int) $r['unit_id']]);
            $berhasil++;
            $dibuat[] = ['nama' => $r['nama_lengkap'], 'email' => $r['email'], 'password' => $r['password'] !== '' ? '(ditetapkan)' : $plain];
        }

        $this->importStats = ['berhasil' => $berhasil, 'gagal' => $gagal, 'dibuat' => $dibuat];
        $this->imported = true;
        $this->importRows = [];
        $this->importFile = null;
        session()->flash('success', "Impor selesai: {$berhasil} pengguna dibuat, {$gagal} dilewati.");
    }

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'nama_lengkap', 'email', 'nip', 'unit_kerja_id', 'role', 'password', 'extra_unit_ids']);
        $this->is_active = true;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();
        $user = User::findOrFail($id);
        $this->editingId   = $id;
        $this->nama_lengkap = $user->nama_lengkap;
        $this->email       = $user->email;
        $this->nip         = $user->nip ?? '';
        $this->unit_kerja_id = $user->unit_kerja_id;
        // Unit tambahan = semua unit user KECUALI unit utama.
        $this->extra_unit_ids = $user->units()->pluck('unit_kerjas.id')
            ->reject(fn ($id) => (int) $id === (int) $user->unit_kerja_id)
            ->map(fn ($id) => (string) $id)->values()->toArray();
        $this->role        = $user->getRoleNames()->first() ?? '';
        $this->is_active   = (bool) $user->is_active;
        $this->password    = '';
        $this->showModal   = true;
    }

    public function save(): void
    {
        $rules = [
            'nama_lengkap'  => 'required|string|max:255',
            'email'         => 'required|email|max:255|unique:users,email' . ($this->editingId ? ",{$this->editingId}" : ''),
            'nip'           => 'nullable|string|max:20',
            'unit_kerja_id' => 'required|exists:unit_kerjas,id',
            'role'          => 'required|exists:roles,name',
            'extra_unit_ids'   => 'array',
            'extra_unit_ids.*' => 'exists:unit_kerjas,id',
        ];

        if (!$this->editingId) {
            $rules['password'] = 'required|string|min:8';
        } elseif ($this->password) {
            $rules['password'] = 'string|min:8';
        }

        $this->validate($rules, [
            'email.unique'     => 'Email sudah digunakan.',
            'password.required' => 'Password wajib diisi untuk pengguna baru.',
            'password.min'     => 'Password minimal 8 karakter.',
        ]);

        $data = [
            'nama_lengkap'  => $this->nama_lengkap,
            'email'         => $this->email,
            'nip'           => $this->nip ?: null,
            'unit_kerja_id' => $this->unit_kerja_id,
            'is_active'     => $this->is_active,
        ];

        if ($this->password) {
            $data['password'] = Hash::make($this->password);
        }

        if ($this->editingId) {
            $user = User::findOrFail($this->editingId);
            $user->update($data);
            $user->syncRoles([$this->role]);
            session()->flash('success', "Pengguna \"{$this->nama_lengkap}\" berhasil diperbarui.");
        } else {
            $user = User::create($data);
            $user->assignRole($this->role);
            session()->flash('success', "Pengguna \"{$this->nama_lengkap}\" berhasil ditambahkan.");
        }

        // Sinkron unit (utama + tambahan) ke pivot user_units; unit utama selalu termasuk.
        $unitIds = collect([$this->unit_kerja_id])->merge($this->extra_unit_ids)
            ->filter()->map(fn ($v) => (int) $v)->unique()->values()->all();
        $user->units()->sync($unitIds);

        $this->showModal = false;
        $this->reset(['editingId', 'nama_lengkap', 'email', 'nip', 'unit_kerja_id', 'role', 'password', 'extra_unit_ids']);
    }

    public function confirmDelete(int $id): void
    {
        if ($id === auth()->id()) {
            session()->flash('error', 'Tidak bisa menghapus akun sendiri.');
            return;
        }
        $user = User::findOrFail($id);
        $this->deletingId   = $id;
        $this->deletingName = $user->nama_lengkap;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            User::findOrFail($this->deletingId)->delete();
            session()->flash('success', "Pengguna \"{$this->deletingName}\" berhasil dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function toggleActive(int $id): void
    {
        if ($id === auth()->id()) return;
        $user = User::findOrFail($id);
        $user->update(['is_active' => !$user->is_active]);
    }

    public function render(): \Illuminate\View\View
    {
        $users = User::with(['unitKerja', 'roles', 'units'])
            ->when($this->search, fn($q) => $q->where(function ($q) {
                $q->where('nama_lengkap', 'like', "%{$this->search}%")
                  ->orWhere('email', 'like', "%{$this->search}%")
                  ->orWhere('nip', 'like', "%{$this->search}%");
            }))
            ->when($this->filterRole, fn($q) => $q->role($this->filterRole))
            ->orderBy('nama_lengkap')
            ->paginate(15);

        $roles     = Role::orderBy('name')->get();
        $unitKerjas = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();

        return view('livewire.admin.users.index', compact('users', 'roles', 'unitKerjas'));
    }
}
