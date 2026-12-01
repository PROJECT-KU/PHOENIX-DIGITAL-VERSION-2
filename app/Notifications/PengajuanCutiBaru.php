<?php

namespace App\Notifications;

use App\Models\PengajuanCuti;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as NotificationFacade;

/**
 * Ada pengajuan cuti/izin baru — dikirim ke yang berhak memutuskannya.
 *
 * Tanpa ini satu-satunya penanda adalah lencana kecil di bilah samping, yang
 * hanya terlihat kalau admin kebetulan sedang masuk DAN kebetulan melihat ke
 * sana. Pengajuan untuk besok bisa mengendap berhari-hari tanpa ada yang tahu,
 * dan yang menanggung akibatnya karyawan yang keburu memesan tiket.
 */
class PengajuanCutiBaru extends Notification
{
    use Queueable;

    public function __construct(public PengajuanCuti $pengajuan) {}

    /**
     * Kirim ke SEMUA pemegang 'approve_cuti' — lewat peran maupun izin pribadi.
     *
     * Dua jalurnya ikut diperiksa dengan sengaja: sejak izin bisa diberikan
     * per orang, mencari lewat peran saja akan melewatkan orang yang justru
     * ditunjuk khusus untuk pekerjaan ini.
     *
     * Dibungkus try/catch: notifikasi yang gagal TIDAK boleh menggagalkan
     * pengajuan cutinya. Karyawan sudah menekan Kirim; kehilangan pengajuannya
     * karena surel/push bermasalah jauh lebih buruk daripada tidak dapat kabar.
     */
    public static function kirim(PengajuanCuti $pengajuan): void
    {
        try {
            $penerima = User::query()
                ->where('id', '!=', $pengajuan->user_id)
                ->where(fn ($q) => $q
                    ->whereHas('role.permissions', fn ($r) => $r->where('name', 'approve_cuti'))
                    ->orWhereHas('izinTambahan', fn ($r) => $r->where('name', 'approve_cuti')))
                ->get();

            if ($penerima->isNotEmpty()) {
                NotificationFacade::send($penerima, new self($pengajuan));
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal kirim notifikasi pengajuan cuti: '.$e->getMessage());
        }
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $nama = $this->pengajuan->user?->name ?? 'Karyawan';

        return [
            'title' => 'Pengajuan cuti baru',
            'body' => $nama.' mengajukan '.$this->pengajuan->jenis_label
                .' '.$this->pengajuan->rentang.' ('.$this->pengajuan->jumlah_hari.' hari).',
            'url' => route('admin.asthana.cuti'),
            'icon' => 'bi-calendar-plus',
            'color' => 'warning',
        ];
    }
}
