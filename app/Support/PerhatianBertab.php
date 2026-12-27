<?php

namespace App\Support;

/**
 * Dasar bagi satu menu bertab yang mewakili beberapa daftar sekaligus.
 *
 * Tiga menu Orcha berbentuk begini — Pesanan Masuk, Pembatalan & Titipan,
 * Calon Pelanggan — dan ketiganya butuh aritmatika yang sama persis:
 * satu angka per tab untuk kartu tabnya, satu total untuk penanda menunya,
 * dan satu kalimat rincian untuk judul tempelnya.
 *
 * Dikumpulkan di sini karena salinannya yang ketiga sudah mulai menyimpang:
 * total yang dihitung ulang di pemanggilnya pasti berbeda dari jumlah
 * kartunya suatu hari — yang satu disunting saat statusnya bertambah, yang
 * satu tertinggal — lalu menu berkata "5" sementara tabnya berkata "3" dan
 * tidak ada yang tahu mana yang benar.
 *
 * Turunannya TIDAK menembak Orcha sendiri: penghitung yang dibacanya sudah
 * menyimpan jawabannya sebentar dan gagalnya sudah diam (lihat
 * HitunganOrcha), jadi memanggil satu turunan dua kali di satu halaman —
 * sekali di bilah samping, sekali di bilah tab — tidak menambah satu pun
 * permintaan jaringan.
 */
abstract class PerhatianBertab
{
    /**
     * Satu baris per tab: jumlah yang menuntut dikerjakan + kalimat rinciannya.
     *
     * Kuncinya nama rute, supaya pemanggilnya tidak perlu menebak urutan.
     *
     * `jumlah` boleh NULL, dan itu bukan sama dengan nol: artinya daftar itu
     * memang tidak punya hitungan "menunggu dikerjakan" sama sekali. Titipan
     * Saldo begitu — uangnya menunggu DIPAKAI, bukan menunggu dikerjakan —
     * dan angka 0 yang menetap di kartunya akan terbaca sebagai "tidak ada
     * titipan", kesimpulan yang salah dan menyangkut uang pelanggan.
     *
     * @return array<string, array{jumlah: int|null, judul: string}>
     */
    abstract public static function perTab(): array;

    /** Seluruh pekerjaan yang menunggu di semua tab — angka untuk SATU menu. */
    public static function jumlah(): int
    {
        return (int) array_sum(array_column(static::perTab(), 'jumlah'));
    }

    /**
     * Kalimat untuk judul tempel menunya.
     *
     * Menyebut tiap tab terpisah, bukan cuma totalnya: satu menu mewakili
     * beberapa pekerjaan yang berbeda, dan angka gabungan tanpa rinciannya
     * tidak memberi tahu tab mana yang harus dibuka.
     */
    public static function judul(): string
    {
        $bagian = [];

        foreach (static::perTab() as $tab) {
            if ((int) $tab['jumlah'] > 0 && $tab['judul'] !== '') {
                $bagian[] = $tab['judul'];
            }
        }

        return implode(' · ', $bagian);
    }

    /**
     * Rangkai "3 pendaftaran baru · 1 lewat tenggat pelunasan".
     *
     * Yang nol dibuang: angka nol di dalam kalimat panjang justru membuat
     * yang bukan nol lebih sulit ditemukan.
     *
     * @param  array<int, array{0: int, 1: string}>  $bagian
     */
    protected static function rangkai(array $bagian): string
    {
        $terisi = [];

        foreach ($bagian as [$angka, $teks]) {
            if ($angka > 0) {
                $terisi[] = $angka.' '.$teks;
            }
        }

        return implode(' · ', $terisi);
    }
}
