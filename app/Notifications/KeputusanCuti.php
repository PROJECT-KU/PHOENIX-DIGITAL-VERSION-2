<?php

namespace App\Notifications;

use App\Models\PengajuanCuti;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Pengajuan cuti/izin sudah diputuskan — dikirim ke pemohonnya.
 *
 * Inilah yang paling sering jadi percakapan WhatsApp: "cuti saya sudah
 * disetujui belum?". Tanpa kabar, satu-satunya cara tahu adalah membuka
 * halaman berulang kali — atau bertanya.
 *
 * Alasan penolakan IKUT dikirim. Pemberitahuan "ditolak" tanpa sebabnya hanya
 * memindahkan pertanyaannya, tidak menjawabnya.
 */
class KeputusanCuti extends Notification
{
    use Queueable;

    public function __construct(public PengajuanCuti $pengajuan) {}

    public static function kirim(PengajuanCuti $pengajuan): void
    {
        try {
            $pengajuan->user?->notify(new self($pengajuan));
        } catch (\Throwable $e) {
            // Keputusannya sudah tersimpan; kabar yang gagal tidak boleh
            // membatalkannya.
            Log::warning('Gagal kirim notifikasi keputusan cuti: '.$e->getMessage());
        }
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $disetujui = $this->pengajuan->status === 'disetujui';

        $isi = $this->pengajuan->jenis_label.' '.$this->pengajuan->rentang
            .($disetujui ? ' DISETUJUI.' : ' ditolak.');

        if ($this->pengajuan->catatan_admin) {
            $isi .= ' Catatan: '.$this->pengajuan->catatan_admin;
        }

        return [
            'title' => $disetujui ? 'Cuti disetujui' : 'Cuti ditolak',
            'body' => $isi,
            'url' => route('admin.cuti.saya'),
            'icon' => $disetujui ? 'bi-calendar-check' : 'bi-calendar-x',
            'color' => $disetujui ? 'success' : 'danger',
        ];
    }
}
