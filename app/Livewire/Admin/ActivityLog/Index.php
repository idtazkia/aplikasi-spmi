<?php

namespace App\Livewire\Admin\ActivityLog;

use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $filterUser  = '';
    public string $filterEvent = '';   // created | updated | deleted | navigasi
    public string $filterDari  = '';
    public string $filterSampai = '';
    public string $search      = '';
    public ?int $expandId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->hasRole('admin'), 403);
    }

    public function updating($field): void
    {
        if (str_starts_with($field, 'filter') || $field === 'search') {
            $this->resetPage();
        }
    }

    public function toggleExpand(int $id): void
    {
        $this->expandId = $this->expandId === $id ? null : $id;
    }

    public function resetFilter(): void
    {
        $this->reset('filterUser', 'filterEvent', 'filterDari', 'filterSampai', 'search');
        $this->resetPage();
    }

    public function render(): \Illuminate\View\View
    {
        $logs = Activity::with('causer')
            ->when($this->filterUser !== '', fn ($q) => $q->where('causer_id', $this->filterUser))
            ->when($this->filterEvent === 'navigasi', fn ($q) => $q->where('log_name', 'navigasi'))
            ->when($this->filterEvent === 'auth', fn ($q) => $q->where('log_name', 'auth'))
            ->when($this->filterEvent === 'rbac', fn ($q) => $q->where('log_name', 'rbac'))
            ->when($this->filterEvent === 'konteks', fn ($q) => $q->where('log_name', 'konteks'))
            ->when($this->filterEvent === 'ekspor', fn ($q) => $q->where('log_name', 'ekspor'))
            ->when($this->filterEvent === 'approval', fn ($q) => $q->where('log_name', 'approval'))
            ->when(in_array($this->filterEvent, ['created', 'updated', 'deleted'], true),
                fn ($q) => $q->where('event', $this->filterEvent)->whereNotIn('log_name', ['navigasi', 'auth', 'rbac', 'konteks', 'ekspor', 'approval']))
            ->when($this->filterDari !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->filterDari))
            ->when($this->filterSampai !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->filterSampai))
            ->when($this->search !== '', fn ($q) => $q->where(function ($qq) {
                $qq->where('description', 'like', "%{$this->search}%")
                   ->orWhere('subject_type', 'like', "%{$this->search}%");
            }))
            ->latest('id')
            ->paginate(30);

        $users = User::orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'email']);

        return view('livewire.admin.activity-log.index', compact('logs', 'users'));
    }

    /** Label + warna aksi. [label, textColor, bgColor] */
    public function aksi(Activity $a): array
    {
        if ($a->log_name === 'navigasi') return ['Buka Menu', '#1d4ed8', '#edf2fb'];
        if ($a->log_name === 'auth') {
            return match ($a->event) {
                'login'       => ['Login', '#15803d', '#dcfce7'],
                'logout'      => ['Logout', '#5B6B7E', '#f1f5f9'],
                'login_gagal' => ['Login Gagal', '#dc2626', '#fee2e2'],
                default       => ['Auth', '#64748b', '#f1f5f9'],
            };
        }
        if ($a->log_name === 'rbac') {
            return match ($a->event) {
                'role_ditambahkan' => ['Role +', '#15803d', '#dcfce7'],
                'role_dicabut'     => ['Role −', '#c2410c', '#fff4ec'],
                'izin_ditambahkan' => ['Izin +', '#15803d', '#dcfce7'],
                'izin_dicabut'     => ['Izin −', '#dc2626', '#fee2e2'],
                default            => ['RBAC', '#64748b', '#f1f5f9'],
            };
        }
        if ($a->log_name === 'konteks') {
            return ['Ganti Konteks', '#7c3aed', '#ede9fe'];
        }
        if ($a->log_name === 'ekspor') {
            return ['Ekspor/Unduh', '#0f766e', '#ccfbf1'];
        }
        if ($a->log_name === 'approval') {
            return match ($a->event) {
                'approve'          => ['Setujui', '#15803d', '#dcfce7'],
                'reject'           => ['Tolak', '#dc2626', '#fee2e2'],
                'request_revision' => ['Minta Revisi', '#c2410c', '#fff4ec'],
                default            => ['Approval', '#64748b', '#f1f5f9'],
            };
        }
        return match ($a->event) {
            'created'  => ['Tambah', '#15803d', '#dcfce7'],
            'updated'  => ['Ubah', '#1d4ed8', '#edf2fb'],
            'deleted'  => ['Hapus', '#dc2626', '#fee2e2'],
            'restored' => ['Pulihkan', '#0f766e', '#ccfbf1'],
            default    => [ucfirst((string) $a->event ?: '-'), '#64748b', '#f1f5f9'],
        };
    }

    /** Nama objek yang terpengaruh. */
    public function objek(Activity $a): string
    {
        if ($a->log_name === 'navigasi') {
            return (string) ($a->properties['url'] ?? $a->description);
        }
        if ($a->log_name === 'auth') {
            $ip = $a->properties['ip'] ?? null;
            $email = $a->properties['email'] ?? null;   // untuk login gagal (belum ada causer)
            return trim(($email ? $email . ' ' : '') . ($ip ? "(IP {$ip})" : '')) ?: '—';
        }
        if ($a->log_name === 'rbac') {
            // subjek = pengguna/role yg diubah; description sudah memuat daftar role/izin
            $target = $a->properties['target'] ?? ($a->subject_type ? class_basename($a->subject_type) . ' #' . $a->subject_id : '');
            return trim(($target ? $target . ' — ' : '') . $a->description);
        }
        if ($a->log_name === 'konteks') {
            return (string) $a->description;
        }
        if ($a->log_name === 'ekspor') {
            return (string) ($a->properties['file'] ?? $a->properties['url'] ?? $a->description);
        }
        if ($a->log_name === 'approval') {
            $k = $a->properties['komentar'] ?? null;
            return (string) ($a->properties['judul'] ?? $a->description) . ($k ? ' — “' . \Illuminate\Support\Str::limit($k, 60) . '”' : '');
        }
        if (! $a->subject_type) return '—';
        return class_basename($a->subject_type) . ' #' . $a->subject_id;
    }
}
