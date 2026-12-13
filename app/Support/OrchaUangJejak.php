<?php

namespace App\Support;

/**
 * Angka uang di dalam catatan jejak audit, ditulis sebagai uang.
 *
 * "nominal: 1716000" menuntut pembacanya menghitung sendiri ada berapa nol —
 * dan satu nol terlewat pada catatan audit pembayaran bukan salah baca yang
 * kecil. Yang dibaca admin seharusnya "Rp 1.716.000".
 *
 * Satu kelas untuk DUA tempat, dan itu alasan kelas ini ada.
 *
 * Jejaknya digambar di dua layar: daftar Jejak Audit (yang memecah
 * keterangannya jadi rincian berlabel) dan kartu "Riwayat Pendaftaran Ini" di
 * layar detail (yang menampilkan ekor kalimatnya apa adanya). Aturan uangnya
 * sempat hanya ada di layar pertama, jadi kartu detail memajang 472500 selama
 * berbulan-bulan tanpa ada yang menyebutnya rusak — ia hanya menampilkan hal
 * yang salah, diam-diam. Itu kelalaian yang SAMA bentuknya dengan 'kanal' dan
 * 'bukti' di endpoint pendaftaran Orcha: dua tempat menyusun satu hal.
 */
class OrchaUangJejak
{
    /**
     * Nama medan yang isinya uang.
     *
     * Daftar putih, bukan daftar hitam: "jumlah_peserta: 4" tidak boleh
     * berubah jadi "Rp 4", dan medan baru harus dipikirkan dulu sebelum
     * dianggap uang.
     *
     * "modal" dan "saldo" menyusul belakangan, dan sengaja: keduanya uang di
     * domain ini (modal RAB, titipan saldo pelanggan), dan membiarkannya
     * mentah berarti keluhan yang sama kembali dari baris jejak yang lain.
     */
    public const KUNCI_UANG = '/nominal|harga|biaya|total|denda|bayar|modal|saldo/i';

    /** Apakah pasangan kunci–nilai ini memang menyebut uang? */
    public static function uang(string $kunci, string $nilai): bool
    {
        return ctype_digit($nilai) && preg_match(self::KUNCI_UANG, $kunci) === 1;
    }

    /** 1716000 → "Rp 1.716.000" */
    public static function keRupiah(string $nilai): string
    {
        return 'Rp '.number_format((int) $nilai, 0, ',', '.');
    }

    /**
     * Rapikan SELURUH angka uang di dalam satu kalimat keterangan.
     *
     * Bentuk kalimatnya dirakit Orcha (ApiController::jejak):
     * "<aksi> — jenis: pelunasan, nominal: 472500, metode: QRIS".
     *
     * Yang disentuh hanya angka bulat yang kuncinya menyebut uang. Nilai yang
     * sudah terlanjur berbentuk rupiah ("Rp 472.500") tidak cocok dengan pola
     * ini karena memuat huruf dan titik — jadi memformat dua kali tidak
     * merusaknya, dan Orcha boleh ikut merapikannya sendiri suatu hari tanpa
     * perlu mencabut yang di sini.
     */
    public static function rapikan(?string $kalimat): string
    {
        return (string) preg_replace_callback(
            '/([A-Za-z_]+)(\s*:\s*)(\d+)\b/',
            fn (array $c) => self::uang($c[1], $c[3])
                ? $c[1].$c[2].self::keRupiah($c[3])
                : $c[0],
            (string) $kalimat,
        );
    }
}
