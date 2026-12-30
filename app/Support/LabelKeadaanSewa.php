<?php

namespace App\Support;

/**
 * "DP Masuk" pada sewa yang tagihannya sudah tertutup dibacakan
 * "Sudah dibayar".
 *
 * Permintaan pemilik proyek 30 Des 2026, lanjutan dari pertanyaan *"sudah
 * bayar pakai titipan kenapa masih ada tagihan?"*. Keterangan di ubin Total
 * tagihan sudah menjawab berapa yang masuk; yang tersisa lencana keadaannya,
 * yang tetap berbunyi "DP Masuk" pada pesanan yang lunas — kata yang salah,
 * karena yang masuk bukan DP melainkan seluruhnya.
 *
 * YANG SENGAJA TIDAK DIKERJAKAN: menambah status `lunas` ke Orcha. Keputusan
 * lamanya tertulis di StatusPendaftaran::selaraskan() — *"Sewa kendaraan
 * tidak mengenal status 'lunas': sesudah dibayar, yang berikutnya terjadi
 * adalah unitnya diserahkan"* — dan enum itu dipakai saringan daftar,
 * penghitung sidebar, serta alur serah terima. Jadi yang diubah hanya KATANYA
 * di layar; keadaannya di basis data tetap `dp_masuk`, dan memilih "Sudah
 * dibayar" di kotak pilih mengirim `dp_masuk` seperti sebelumnya.
 *
 * Tiga pagar yang menentukan, masing-masing karena kalimat yang salah lebih
 * merugikan daripada kalimat yang kurang:
 *
 * 1. **Hanya `dp_masuk`.** Sewa yang sudah `berjalan` atau `selesai` lebih
 *    tepat disebut begitu daripada disebut menurut uangnya — di situ yang
 *    ditanya admin bukan lagi "sudah bayar belum".
 * 2. **Tagihannya harus BENAR-BENAR ada.** `lunas` bernilai benar juga saat
 *    totalnya nol, yaitu saat harganya belum ditentukan karena vendornya
 *    belum dipilih. "Sudah dibayar" di situ adalah pernyataan yang tidak
 *    pernah terjadi.
 * 3. **Pesanan batal tidak pernah ikut.** Statusnya bukan `dp_masuk`, jadi
 *    terjaga dengan sendirinya — ditulis di sini supaya tidak "dirapikan"
 *    jadi pemeriksaan atas `lunas` saja.
 */
final class LabelKeadaanSewa
{
    /** Satu-satunya keadaan yang dibacakan ulang. */
    public const KUNCI = 'dp_masuk';

    /** Kata yang dipakai menggantikannya. */
    public const LABEL = 'Sudah dibayar';

    /**
     * Pesanan ini berhak atas kata penggantinya?
     *
     * @param  array<string, mixed>  $sewa  satu baris atau satu pesanan utuh
     */
    public static function tertutup(array $sewa): bool
    {
        if (($sewa['status'] ?? null) !== self::KUNCI) {
            return false;
        }

        $tagihan = $sewa['tagihan'] ?? null;

        if (! is_array($tagihan) || (int) ($tagihan['total'] ?? 0) <= 0) {
            return false;
        }

        return (bool) ($tagihan['lunas'] ?? false);
    }

    /**
     * Keadaan pesanan ini, dibacakan — untuk tempat yang menulisnya apa adanya.
     *
     * @param  array<string, mixed>  $sewa
     */
    public static function label(array $sewa): string
    {
        if (self::tertutup($sewa)) {
            return self::LABEL;
        }

        return (string) ($sewa['status_label'] ?? $sewa['status'] ?? '—');
    }

    /**
     * Daftar pilihan kotak pilih, dengan satu butir yang dibacakan ulang.
     *
     * KUNCINYA TIDAK BERUBAH — yang terkirim saat dipilih tetap `dp_masuk`.
     * Daftarnya dirakit PER PESANAN, bukan sekali untuk seluruh tabel: di
     * daftar sewa tiap baris punya kotak pilihnya sendiri, dan satu daftar
     * bersama akan membacakan "Sudah dibayar" pada baris yang belum lunas.
     *
     * @param  array<string, string>  $pilihan
     * @param  array<string, mixed>  $sewa
     * @return array<string, string>
     */
    public static function pilihan(array $pilihan, array $sewa): array
    {
        if (! self::tertutup($sewa) || ! array_key_exists(self::KUNCI, $pilihan)) {
            return $pilihan;
        }

        $pilihan[self::KUNCI] = self::LABEL;

        return $pilihan;
    }
}
