<?php

namespace App\Support\Cuti;

use App\Models\Kegiatan;
use App\Support\HariLibur;
use Illuminate\Support\Carbon;

/**
 * Hari yang TIDAK dihitung sebagai hari kerja saat menghitung jatah cuti.
 *
 * Tiga sumber, dan ketiganya nyata:
 *
 * 1. Sabtu & Minggu.
 * 2. Hari libur nasional dari App\Support\HariLibur (hanya yang 'libur' =>
 *    true; hari peringatan seperti Hari Kartini TETAP hari kerja).
 * 3. Kegiatan berjenis 'libur' di Kalender Kegiatan lemon — libur yang
 *    ditetapkan perusahaan sendiri, termasuk tanggal SKB yang belum masuk
 *    daftar tetap.
 *
 * Sumber ketiga itu yang membuat kalender dan cuti berhenti bercerita beda.
 * Sebelumnya cuti 3 hari yang menabrak tanggal merah tetap memotong 3 hari
 * jatah, padahal kalender di layar sebelah sudah menandainya merah.
 *
 * Hasilnya DIINGAT per rentang selama satu permintaan. hitungHari() dipanggil
 * berkali-kali dalam satu halaman (sekali per pengajuan, kali jumlah tahun),
 * dan tanpa ingatan ini tiap panggilan menembakkan kueri kegiatan yang sama.
 */
class HariTidakKerja
{
    /** @var array<string, array<string, true>> */
    protected static array $ingatan = [];

    /**
     * Tanggal libur pada satu rentang, sebagai kunci 'yyyy-mm-dd'.
     *
     * @return array<string, true>
     */
    public static function pada(Carbon $awal, Carbon $akhir): array
    {
        $kunci = $awal->toDateString().'|'.$akhir->toDateString();

        if (isset(self::$ingatan[$kunci])) {
            return self::$ingatan[$kunci];
        }

        $out = [];

        // 1. Libur nasional. Hari peringatan dilewati: 'libur' => false.
        foreach (HariLibur::untukRentang($awal, $akhir) as $tanggal => $t) {
            if ($t['libur'] ?? false) {
                $out[$tanggal] = true;
            }
        }

        // 2. Libur yang ditetapkan perusahaan lewat Kalender Kegiatan.
        try {
            Kegiatan::where('jenis', 'libur')
                ->where('mulai', '<=', $akhir->copy()->endOfDay())
                ->where(fn ($q) => $q
                    ->whereNull('selesai')
                    ->orWhere('selesai', '>=', $awal->copy()->startOfDay()))
                ->get(['mulai', 'selesai'])
                ->each(function (Kegiatan $k) use (&$out, $awal, $akhir) {
                    $mulai = Carbon::parse($k->mulai)->startOfDay()->max($awal->copy()->startOfDay());
                    $selesai = Carbon::parse($k->selesai ?? $k->mulai)->startOfDay()->min($akhir->copy()->startOfDay());

                    for ($h = $mulai->copy(); $h->lte($selesai); $h->addDay()) {
                        $out[$h->toDateString()] = true;
                    }
                });
        } catch (\Throwable) {
            /*
             | Kalender tidak boleh menjatuhkan perhitungan cuti.
             |
             | Kalau tabelnya bermasalah, yang hilang hanya libur perusahaan —
             | akhir pekan dan libur nasional tetap terhitung. Lebih baik
             | memotong satu hari lebih banyak daripada seluruh layar cuti
             | berhenti bisa dibuka.
             */
        }

        return self::$ingatan[$kunci] = $out;
    }

    /** Buang ingatan — dipakai uji yang mengubah data kalender di tengah jalan. */
    public static function lupakan(): void
    {
        self::$ingatan = [];
    }
}
