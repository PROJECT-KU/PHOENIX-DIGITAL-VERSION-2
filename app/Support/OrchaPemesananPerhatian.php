<?php

namespace App\Support;

/**
 * Tiga daftar pesanan Orcha dalam satu hitungan.
 *
 * Pendaftaran Trip, Sewa Kendaraan, dan Bukti Pembayaran kini satu fitur
 * bertab. Angkanya dipakai di DUA tempat — penanda di bilah samping dan
 * penanda di tiap tab — dan dua salinan aritmatika yang sama pasti berbeda
 * suatu hari: yang satu disunting saat statusnya bertambah, yang satu
 * tertinggal, lalu menu berkata "5" sementara tabnya berkata "3" dan tidak
 * ada yang tahu mana yang benar.
 *
 * Tidak menembak Orcha sendiri: ketiga penghitung di bawahnya sudah
 * menyimpan jawabannya sebentar dan gagalnya sudah diam (lihat
 * HitunganOrcha), jadi memanggil kelas ini dua kali di satu halaman tidak
 * menambah satu pun permintaan jaringan.
 */
class OrchaPemesananPerhatian
{
    /**
     * Satu baris per tab: jumlah yang menuntut dikerjakan + kalimat rinciannya.
     *
     * Kuncinya nama rute, supaya pemanggilnya tidak perlu menebak urutan.
     *
     * @return array<string, array{jumlah: int, judul: string}>
     */
    public static function perTab(): array
    {
        $trip = OrchaPendaftaranPerhatian::ambil();
        $sewa = OrchaSewaPerhatian::ambil();
        $bukti = OrchaMenungguDicek::jumlah();

        return [
            'admin.orcha.pendaftaran' => [
                'jumlah' => $trip['baru'] + $trip['dihubungi'] + $trip['telat_lunas'],
                'judul' => self::rangkai([
                    [$trip['baru'], 'pendaftaran baru'],
                    [$trip['dihubungi'], 'sudah dihubungi, belum bayar'],
                    [$trip['telat_lunas'], 'lewat tenggat pelunasan'],
                ]),
            ],
            'admin.orcha.penyewaan' => [
                'jumlah' => $sewa['baru'] + $sewa['telat'] + $sewa['denda'],
                'judul' => self::rangkai([
                    [$sewa['baru'], 'pemesanan baru'],
                    [$sewa['telat'], 'unit belum kembali, lewat tenggat'],
                    [$sewa['denda'], 'denda belum ditetapkan'],
                ]),
            ],
            'admin.orcha.pembayaran' => [
                'jumlah' => $bukti,
                'judul' => self::rangkai([
                    [$bukti, 'bukti transfer menunggu dicek'],
                ]),
            ],
        ];
    }

    /** Seluruh pekerjaan yang menunggu di tiga tab — angka untuk SATU menu. */
    public static function jumlah(): int
    {
        return array_sum(array_column(self::perTab(), 'jumlah'));
    }

    /**
     * Kalimat untuk judul tempel menunya.
     *
     * Menyebut ketiganya terpisah, bukan cuma totalnya: satu menu kini
     * mewakili tiga pekerjaan yang berbeda, dan angka gabungan tanpa
     * rinciannya tidak memberi tahu tab mana yang harus dibuka.
     */
    public static function judul(): string
    {
        $bagian = [];

        foreach (self::perTab() as $tab) {
            if ($tab['jumlah'] > 0 && $tab['judul'] !== '') {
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
    private static function rangkai(array $bagian): string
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
