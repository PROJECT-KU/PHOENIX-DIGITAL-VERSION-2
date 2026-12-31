<?php

namespace App\Support;

/**
 * Pesan kontak yang menuntut dibaca admin.
 *
 * Dihitung dari yang BELUM DIBALAS — berubah 31 Desember 2026.
 *
 * Sampai hari itu yang dihitung "belum dibaca", dengan alasan yang sah pada
 * zamannya: balasannya dikirim lewat WhatsApp, di luar sistem, jadi Orcha
 * tidak pernah tahu sebuah pesan sudah dijawab atau belum, dan satu-satunya
 * penutup yang tercatat adalah "sudah dibaca". Keberatannya ditulis di sini
 * sejak awal: itu BUKAN ukuran yang ingin diketahui admin.
 *
 * Sekarang Orcha punya penanda "sudah dibalas" tersendiri, dan dua hal yang
 * dulu tertumpuk jadi satu bisa dipisah. Yang dipakai untuk penanda angka
 * adalah yang belum dibalas, karena itulah pekerjaan yang benar-benar tersisa:
 * pesan yang dibuka pagi-pagi untuk dilihat isinya sudah DIBACA tetapi belum
 * DIJAWAB, dan pada hitungan lama ia hilang dari penanda tanpa pernah dibalas
 * siapa pun.
 *
 * 'belum_dibaca' tetap dipulangkan: lonceng memakainya untuk membedakan "baru
 * masuk, belum dibuka siapa pun" dari "sudah dibuka, tinggal dijawab".
 *
 * Dipecah menurut umur, meniru penanda sewa:
 *
 *   baru — belum dibaca, masuk dalam sehari terakhir. Wajar masih menunggu.
 *   lama — belum dibaca lewat sehari. Ini yang menyakiti: orang yang bertanya
 *          sudah menunggu semalaman tanpa satu pun tanda pesannya sampai, dan
 *          yang datang berikutnya biasanya bukan pertanyaan lagi.
 */
class OrchaPesanPerhatian extends HitunganOrcha
{
    protected static function kunci(): string
    {
        return 'orcha.pesan.perhatian';
    }

    protected static function jalur(): string
    {
        return '/pesan/perhatian';
    }

    /** @return array<string, int> */
    protected static function bawaan(): array
    {
        return [
            'belum_dibaca' => 0,
            'baru' => 0,
            'lama' => 0,
            'belum_dibalas' => 0,
            'arsip' => 0,
        ];
    }

    /**
     * Seluruh yang masih menunggu dibalas.
     *
     * Dibaca dari satu kunci, bukan dijumlahkan dari pecahannya: keduanya
     * dihitung dari kueri yang sama di Orcha, tetapi menjumlahkannya di sini
     * berarti angka di bilah samping bisa meleset diam-diam bila suatu saat
     * pemecahannya berubah.
     */
    public static function jumlah(): int
    {
        return self::ambil()['belum_dibalas'];
    }
}
