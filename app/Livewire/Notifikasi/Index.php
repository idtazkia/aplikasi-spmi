<?php

namespace App\Livewire\Notifikasi;

use App\Models\AppNotification;
use App\Services\NotificationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'tipe')]
    public string $tipe = '';

    #[Url(as: 'status')]
    public string $status = 'all'; // all, unread, read

    public function updating(): void
    {
        $this->resetPage();
    }

    public function markAsRead(int $id): void
    {
        AppNotification::where('user_id', auth()->id())->find($id)?->markAsRead();
    }

    public function markAllAsRead(): void
    {
        AppNotification::where('user_id', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
        session()->flash('success', 'Semua notifikasi ditandai dibaca.');
    }

    public function delete(int $id): void
    {
        AppNotification::where('user_id', auth()->id())->find($id)?->delete();
    }

    public function generateNow(): void
    {
        $service = app(NotificationService::class);
        $result = $service->generateAll();
        $total = array_sum($result);
        session()->flash('success', "Berhasil generate {$total} notifikasi.");
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'tipe', 'status']);
        $this->resetPage();
    }

    public function render(): \Illuminate\View\View
    {
        $query = AppNotification::where('user_id', auth()->id());

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('judul', 'like', "%{$this->search}%")
                  ->orWhere('pesan', 'like', "%{$this->search}%");
            });
        }

        if ($this->tipe !== '') {
            $query->where('tipe', $this->tipe);
        }

        if ($this->status === 'unread') {
            $query->whereNull('read_at');
        } elseif ($this->status === 'read') {
            $query->whereNotNull('read_at');
        }

        $notifikasis = $query->orderByDesc('created_at')->paginate(20);

        $stats = [
            'total'     => AppNotification::where('user_id', auth()->id())->count(),
            'unread'    => AppNotification::where('user_id', auth()->id())->whereNull('read_at')->count(),
            'critical'  => AppNotification::where('user_id', auth()->id())->where('level', 'critical')->whereNull('read_at')->count(),
            'this_week' => AppNotification::where('user_id', auth()->id())->where('created_at', '>=', now()->subDays(7))->count(),
        ];

        $tipes = [
            'rtl_overdue'        => 'RTL Overdue',
            'akreditasi_expired' => 'Akreditasi Expired',
            'monev_due'          => 'Monev Due',
            'audit_upcoming'     => 'Audit Upcoming',
            'approval_pending'   => 'Approval Pending',
            'info'               => 'Info',
        ];

        return view('livewire.notifikasi.index', compact('notifikasis', 'stats', 'tipes'));
    }
}
