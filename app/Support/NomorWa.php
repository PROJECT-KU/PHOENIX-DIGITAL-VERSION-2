<?php

namespace App\Support;

/**
 * Perapi nomor WhatsApp Indonesia, untuk borang yang menulis ke Orcha.
 *
 * SALINAN SENGAJA dari App\Support\NomorTelepon milik Orcha, dan Orcha-lah
 * yang berwenang: controller-nya merapikan ulang setiap nomor yang masuk,
 * jadi yang tersimpan tetap satu bentuk walaupun berkas ini kelak tertinggal.
 *
 * Yang dikerjakan di sini cuma memajukan waktunya. Tanpa salinan ini admin
 * baru tahu nomornya salah SESUDAH menekan Simpan — padahal penyewanya masih
 * di telepon dan tinggal ditanya ulang. Memanggil Orcha untuk memeriksa satu
 * nomor berarti satu putaran jaringan di tiap ketukan tombol.
 *
 * Bentuk bakunya: 0812-3456-7890.
 */
class NomorWa
{
    /** Angkanya saja, dengan awalan diseragamkan jadi 0. */
    public static function angka(?string $nomor): string
    {
        $angka = preg_replace('/\D/', '', (string) $nomor);

        if ($angka === '') {
            return '';
        }

        // +62 / 62 → 0, dan 8xx yang lupa nolnya ikut dilengkapi.
        if (str_starts_with($angka, '62')) {
            $angka = '0'.substr($angka, 2);
        } elseif (str_starts_with($angka, '8')) {
            $angka = '0'.$angka;
        }

        return $angka;
    }

    /**
     * Bentuk baku bertanda hubung: 0812-3456-7890.
     *
     * Dipenggal 4-4-sisanya karena itu cara orang Indonesia membaca nomor
     * ponsel. Nomor yang belum lengkap tetap dirapikan sebisanya supaya
     * penggalannya tidak melompat-lompat saat diketik.
     */
    public static function rapi(?string $nomor): string
    {
        $angka = self::angka($nomor);

        if ($angka === '') {
            return '';
        }

        $bagian = array_filter([
            substr($angka, 0, 4),
            substr($angka, 4, 4),
            substr($angka, 8),
        ], fn ($potong) => $potong !== '' && $potong !== false);

        return implode('-', $bagian);
    }

    /** Sah bila 9–14 digit dan berawalan 0 sesudah diseragamkan. */
    public static function sah(?string $nomor): bool
    {
        return preg_match('/^0\d{8,13}$/', self::angka($nomor)) === 1;
    }
}
