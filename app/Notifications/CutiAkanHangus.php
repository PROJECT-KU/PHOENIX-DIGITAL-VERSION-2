<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Sisa cuti tahunan akan hangus di 31 Desember.
 *
 * Jumlah harinya disebut di judulnya, bukan hanya di isinya: pemberitahuan
 * yang berbunyi "sisa cuti Anda akan hangus" tanpa angka tidak mendorong
 * siapa pun berbuat apa-apa.
 */
class CutiAkanHangus extends Notification
{
    use Queueable;

    public function __construct(public int $sisa, public int $tahun) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'Sisa cuti '.$this->sisa.' hari akan hangus',
            'body' => 'Jatah cuti tahunan '.$this->tahun.' yang tidak terpakai hangus pada '
                .'31 Desember '.$this->tahun.' dan tidak dibawa ke tahun berikutnya. '
                .'Ajukan sekarang bila masih mau dipakai.',
            'url' => route('admin.cuti.saya'),
            'icon' => 'bi-hourglass-bottom',
            'color' => 'warning',
        ];
    }
}
