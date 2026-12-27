<?php

namespace App\Support;

/**
 * Ukuran berkas dalam kata yang dibaca orang.
 *
 * Kembarannya ada di JavaScript (`ukuranTerbaca` di partials/alat-unggah),
 * dan keduanya WAJIB memulangkan bentuk yang sama: angka yang berubah dari
 * "2,4 MB" menjadi "2.41 MB" tepat saat unggahan selesai terbaca sebagai
 * berkasnya yang berubah, bukan sebagai pembulatan yang berbeda.
 */
class UkuranBerkas
{
    public static function terbaca(int $byte): string
    {
        if ($byte < 1024) {
            return $byte.' B';
        }

        if ($byte < 1048576) {
            return round($byte / 1024).' KB';
        }

        $mb = $byte / 1048576;

        return str_replace('.', ',', $mb < 10 ? number_format($mb, 1, '.', '') : number_format($mb, 0, '.', '')).' MB';
    }
}
