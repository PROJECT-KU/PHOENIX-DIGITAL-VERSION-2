<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\CutiAkanHangus;
use App\Support\Cuti\SaldoCuti;
use Illuminate\Console\Command;

/**
 * Ingatkan karyawan yang sisa cutinya akan hangus akhir tahun.
 *
 * Spanduk di layar tidak cukup: yang perlu diingatkan justru orang yang tidak
 * pernah membuka halaman cuti. Mereka baru sadar di awal Januari, saat
 * jatahnya sudah hilang dan tidak ada lagi yang bisa dilakukan.
 *
 * Dijalankan beberapa kali, makin dekat makin sering — sekali di awal
 * November supaya masih sempat diatur, dan sekali lagi pertengahan Desember
 * sebagai peringatan terakhir. Keduanya lewat penjadwal; lihat
 * routes/console.php.
 *
 * AMAN diulang: hanya mengirim notifikasi, tidak mengubah data apa pun. Kalau
 * cron menembak dua kali, yang terjadi cuma dua pemberitahuan.
 */
class IngatkanCutiHangus extends Command
{
    protected $signature = 'cuti:ingatkan-hangus {--minimal=1 : Sisa minimal hari agar diingatkan}';

    protected $description = 'Kirim pengingat ke karyawan yang sisa cuti tahunannya akan hangus';

    public function handle(): int
    {
        $minimal = max(1, (int) $this->option('minimal'));
        $tahun = (int) now()->year;
        $terkirim = 0;

        User::whereHas('detail')->with('detail')->get()->each(function (User $u) use ($minimal, $tahun, &$terkirim) {
            if (! SaldoCuti::sudahBerhak($u)) {
                return;
            }

            $sisa = SaldoCuti::sisa($u, $tahun);

            if ($sisa < $minimal) {
                return;
            }

            try {
                $u->notify(new CutiAkanHangus($sisa, $tahun));
                $terkirim++;
            } catch (\Throwable $e) {
                // Satu orang yang gagal tidak boleh menghentikan sisanya.
                $this->warn('Gagal mengingatkan '.$u->name.': '.$e->getMessage());
            }
        });

        $this->info($terkirim.' karyawan diingatkan soal sisa cuti '.$tahun.'.');

        return self::SUCCESS;
    }
}
