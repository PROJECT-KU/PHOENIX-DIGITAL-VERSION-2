<?php

namespace App\Support\Cuti;

use App\Models\PengajuanCuti;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Semua aturan "boleh tidaknya pengajuan ini masuk" — SATU tempat.
 *
 * Dipakai dua layar: borang karyawan, dan pencatatan oleh admin. Dulu
 * aturannya hanya hidup di borang karyawan; begitu admin diberi jalan
 * mencatatkan cuti orang lain, jalan kedua itu melewati seluruh pemeriksaannya
 * — saldo bisa minus, tanggalnya bisa menumpuk dengan cuti yang sudah ada, dan
 * tidak ada galat apa pun yang menandainya. Yang menemukan: karyawan yang
 * saldonya tiba-tiba kurang.
 *
 * Memulangkan bentuk yang sama untuk kedua layar:
 *
 *   ['ok' => bool, 'medan' => string|null, 'pesan' => string|null, 'hari' => int]
 *
 * 'medan' dipakai layar untuk menempelkan galatnya ke isian yang tepat.
 */
class PeriksaPengajuan
{
    /**
     * @param  PengajuanCuti|null  $kecuali  pengajuan yang sedang DIUBAH, supaya
     *                                       ia tidak dianggap bentrok dengan dirinya sendiri
     */
    public static function jalankan(
        User $pemohon,
        string $jenis,
        Carbon $mulai,
        Carbon $selesai,
        ?PengajuanCuti $kecuali = null,
    ): array {
        $aturan = JenisCuti::aturan($jenis);

        if (! $aturan) {
            return self::gagal('jenis', 'Jenis cuti tidak dikenal.');
        }

        if ($selesai->lt($mulai)) {
            return self::gagal('tanggal_selesai', 'Tanggal selesai mendahului tanggal mulai.');
        }

        [$boleh, $alasan] = SaldoCuti::periksaJenis($pemohon, $jenis);

        if (! $boleh) {
            return self::gagal('jenis', $alasan);
        }

        $hari = SaldoCuti::hitungHari($jenis, $mulai, $selesai);

        if ($hari < 1) {
            return self::gagal('tanggal_mulai',
                'Rentang yang dipilih tidak memuat satu hari pun yang bisa dihitung.');
        }

        if ($aturan['maks'] !== null && $hari > $aturan['maks']) {
            return self::gagal('tanggal_selesai',
                'Jatah '.$aturan['label'].' maksimal '.$aturan['maks'].' hari, yang diajukan '.$hari.' hari.');
        }

        /*
         | Tumpang tindih ditolak.
         |
         | Dua pengajuan untuk hari yang sama memotong saldo dua kali untuk
         | satu hari yang sama, dan admin melihat dua baris tanpa tahu yang
         | mana yang dimaksud.
         */
        $bentrok = PengajuanCuti::where('user_id', $pemohon->id)
            ->whereIn('status', ['diajukan', 'disetujui'])
            ->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali->getKey()))
            ->berlakuPada($mulai, $selesai)
            ->first();

        if ($bentrok) {
            return self::gagal('tanggal_mulai',
                'Tanggal ini bertabrakan dengan pengajuan '.$bentrok->jenis_label.' ('.$bentrok->rentang.').');
        }

        /*
         | Saldo diperiksa PER TAHUN: cuti yang melintasi pergantian tahun
         | memotong jatah dua tahun yang berbeda, dan masing-masing punya
         | sisanya sendiri.
         */
        if (JenisCuti::memotongSaldo($jenis)) {
            foreach (range((int) $mulai->year, (int) $selesai->year) as $tahun) {
                $pakai = SaldoCuti::hitungHari($jenis, $mulai, $selesai, $tahun);

                if ($pakai === 0) {
                    continue;
                }

                $sisa = SaldoCuti::sisa($pemohon, $tahun)
                    + self::hariMilikPengajuan($kecuali, $tahun);

                if ($pakai > $sisa) {
                    return self::gagal('tanggal_selesai',
                        'Sisa cuti tahun '.$tahun.' tinggal '.$sisa
                        .' hari, sedangkan pengajuan ini memakai '.$pakai.' hari.');
                }
            }
        }

        return ['ok' => true, 'medan' => null, 'pesan' => null, 'hari' => $hari];
    }

    /**
     * Hari yang sedang DITAHAN oleh pengajuan yang hendak diubah.
     *
     * Saat mengubah pengajuan, harinya sendiri masih terhitung di sisa saldo.
     * Tanpa dikembalikan dulu, mengubah cuti 5 hari jadi 5 hari di tanggal
     * lain akan ditolak karena dianggap memakai 10 hari.
     */
    protected static function hariMilikPengajuan(?PengajuanCuti $p, int $tahun): int
    {
        if (! $p || ! JenisCuti::memotongSaldo($p->jenis) || ! in_array($p->status, ['diajukan', 'disetujui'], true)) {
            return 0;
        }

        return SaldoCuti::hitungHari(
            $p->jenis,
            Carbon::parse($p->tanggal_mulai),
            Carbon::parse($p->tanggal_selesai),
            $tahun,
        );
    }

    protected static function gagal(string $medan, ?string $pesan): array
    {
        return ['ok' => false, 'medan' => $medan, 'pesan' => $pesan, 'hari' => 0];
    }
}
