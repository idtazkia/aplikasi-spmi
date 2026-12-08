<?php

namespace App\Notifications;

use App\Models\Rtm;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class RtmUndanganNotification extends Notification
{
    public function __construct(protected Rtm $rtm)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $tanggal = $this->rtm->rentangTanggalLabel();
        $jamSeragam = $this->rtm->jamSeragamLabel();
        if ($jamSeragam) {
            $waktu = ' pukul ' . $jamSeragam;
        } elseif ($this->rtm->isMultiHari()) {
            $waktu = ' (jam beda tiap hari, lihat rincian di halaman RTM)';
        } else {
            $waktu = '';
        }

        $mail = (new MailMessage)
            ->subject('Undangan RTM: ' . $this->rtm->nama)
            ->greeting('Assalamu\'alaikum, ' . $notifiable->nama_lengkap)
            ->line('Anda diundang sebagai peserta Rapat Tinjauan Manajemen (RTM) berikut:')
            ->line("**{$this->rtm->nama}**")
            ->line("Tanggal: {$tanggal}{$waktu}");

        if ($this->rtm->tempat) {
            $mail->line("Tempat: {$this->rtm->tempat}");
        }

        $rtm = $this->rtm->loadMissing('notaDinas');
        $adaNota = $rtm->notaDinas->isNotEmpty();

        $mail
            ->line('Silakan buka halaman RTM untuk melihat agenda dan mengunggah bahan rapat Anda.')
            ->action('Buka RTM', route('pengendalian.rtm.show', $this->rtm) . '?tab=bahan')
            ->line('Agenda rapat serta deskripsi & input review turut dilampirkan dalam bentuk PDF'
                . ($adaNota ? ', beserta surat/nota dinas sebagai lampiran terpisah.' : '.'))
            ->salutation("Salam,\nTim SPMI Universitas Islam Tazkia");

        $pdf = Pdf::loadView('reports.rtm-forms.ringkasan-undangan', ['rtm' => $rtm])->setPaper('a4', 'portrait')->output();
        $mail->attachData($pdf, "Agenda-RTM-{$rtm->id}.pdf", ['mime' => 'application/pdf']);

        // Surat/nota dinas: lampirkan berkas aslinya sebagai attachment terpisah.
        foreach ($rtm->notaDinas as $doc) {
            if (! $doc->file_path || ! Storage::disk('public')->exists($doc->file_path)) continue;
            $mail->attachData(
                Storage::disk('public')->get($doc->file_path),
                $doc->namaFileTampil(),
                ['mime' => $doc->mime_type ?: 'application/octet-stream'],
            );
        }

        return $mail;
    }
}
