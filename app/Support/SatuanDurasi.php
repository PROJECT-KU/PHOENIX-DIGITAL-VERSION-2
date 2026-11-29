<?php

namespace App\Support;

use App\Models\Product;

/**
 * Satuan yang dicetak di sebelah angka durasi sebuah baris paket/pesanan.
 *
 * Untuk produk JASA angka itu BUKAN lama waktu melainkan JUMLAH PENGECEKAN:
 * Order::kuotaDasarPerJenis() menghitungnya duration_value x quantity. Satuan
 * yang tersimpan untuk slot jasa di paket bundling dipaksa 'bulan' (lihat
 * ProductBundlingsForm::buildDurations()) justru karena tidak berpengaruh ke
 * kuota — tetapi kalau satuan itu ikut DICETAK, kartu paket berbunyi
 * "1 Bulan" dan menjanjikan layanan sebulan yang tidak pernah dijual.
 *
 * Form admin sudah menyebutnya "Jumlah pengecekan"; kelas ini membuat halaman
 * pelanggan memakai kata yang sama. Satu aturan di satu tempat: kartu paket,
 * halaman detail, ringkasan checkout, dan riwayat pesanan membaca dari sini,
 * jadi tidak mungkin yang satu bilang "1 Bulan" dan yang lain "1 pengecekan".
 */
class SatuanDurasi
{
    /** Kata yang dipakai untuk produk jasa, sama dengan label di form admin. */
    public const JASA = 'pengecekan';

    /**
     * Satuan jasa yang memang punya arti sendiri dan TIDAK boleh diseragamkan.
     *
     * 'halaman' adalah banyaknya halaman yang dikerjakan dan 'kredit' adalah
     * saldo — keduanya angka nyata milik pelanggan, bukan satuan waktu yang
     * kebetulan tersimpan.
     */
    private const DIPERTAHANKAN = ['halaman', 'kredit'];

    /**
     * @param  Product|null  $produk  Null bila produknya sudah dihapus dari katalog;
     *                                baris lama itu dicetak seadanya, tanpa menebak.
     */
    public static function label(?Product $produk, ?string $tersimpan): string
    {
        $tipe = mb_strtolower(trim((string) $tersimpan));

        if ($tipe === '') {
            $tipe = 'bulan';
        }

        if ($produk?->butuh_file && ! in_array($tipe, self::DIPERTAHANKAN, true)) {
            return self::JASA;
        }

        return ucfirst($tipe);
    }
}
