<?php

namespace App\Support;

/**
 * Menentukan satu kursi itu di jendela, di lorong, atau di tengah.
 *
 * Diminta pemilik proyek: lembar denah harus menyebut yang mana yang dekat
 * jendela. Itu bukan hiasan — permintaan yang benar-benar datang dari
 * pelanggan berbunyi "ibu saya minta dekat jendela", dan tanpa keterangan ini
 * admin menghitungnya sendiri dari gambar setiap kali, lalu salah pada bus
 * yang tatanya bukan 2-2.
 *
 * KENAPA TIDAK DITEBAK DARI "BERSEBELAHAN DENGAN null":
 *
 * Di petak yang dikirim Orcha, null dipakai untuk DUA hal yang berbeda —
 * lorong di tengah baris, dan pengganjal di ujung bangku belakang (lihat
 * TataKursi::petak, yang sengaja membiarkan baris terakhir jadi bangku
 * belakang bila jumlah kursinya tidak habis dibagi). Aturan "bersebelahan
 * dengan null berarti lorong" akan menandai kursi terakhir bangku belakang
 * sebagai kursi lorong, padahal di sana tidak ada lorong sama sekali.
 *
 * Karena itu bangku belakang disebut APA ADANYA dan tidak diklaim jendela
 * maupun lorong: petaknya memang tidak menyimpan di sebelah mana bangku itu
 * berhenti. Menebaknya berarti menjanjikan kursi jendela kepada orang yang
 * belum tentu mendapatkannya — dan itu diketahui setelah ia sudah duduk.
 */
class PosisiKursi
{
    public const JENDELA = 'jendela';

    public const LORONG = 'lorong';

    public const TENGAH = 'tengah';

    public const BELAKANG = 'belakang';

    /** @var array<string, string> */
    public const LABEL = [
        self::JENDELA => 'Jendela',
        self::LORONG => 'Lorong',
        self::TENGAH => 'Tengah',
        self::BELAKANG => 'Bangku belakang',
    ];

    /**
     * Posisi tiap kursi satu kendaraan: nomor kursi => salah satu tetapan di atas.
     *
     * @param  array<string, mixed>  $petak  Satu bus dari TataKursi::semua()
     * @return array<string, string>
     */
    public static function peta(array $petak): array
    {
        $hasil = [];

        foreach (($petak['baris'] ?? []) as $sel) {
            foreach (self::baris(array_values($sel)) as $nomor => $posisi) {
                $hasil[$nomor] = $posisi;
            }
        }

        return $hasil;
    }

    /**
     * Posisi tiap kursi dalam SATU baris.
     *
     * @param  array<int, ?string>  $sel
     * @return array<string, string>
     */
    public static function baris(array $sel): array
    {
        $lebar = count($sel);
        $lorong = self::lorong($sel);

        $hasil = [];

        foreach ($sel as $i => $nomor) {
            if ($nomor === null) {
                continue;
            }

            $nomor = (string) $nomor;

            // Tanpa lorong di baris ini, ia bangku belakang. Disebut apa
            // adanya — lihat alasannya di keterangan kelas.
            if ($lorong === null) {
                $hasil[$nomor] = self::BELAKANG;

                continue;
            }

            $hasil[$nomor] = match (true) {
                $i === 0, $i === $lebar - 1 => self::JENDELA,
                $i === $lorong - 1, $i === $lorong + 1 => self::LORONG,
                default => self::TENGAH,
            };
        }

        return $hasil;
    }

    /**
     * Letak lorong di satu baris, atau null bila baris itu tidak punya lorong.
     *
     * Lorong adalah null yang MASIH ADA KURSI SESUDAHNYA. null di ujung
     * hanyalah pengganjal bangku belakang.
     *
     * @param  array<int, ?string>  $sel
     */
    private static function lorong(array $sel): ?int
    {
        foreach ($sel as $i => $nilai) {
            if ($nilai !== null) {
                continue;
            }

            foreach (array_slice($sel, $i + 1) as $sesudah) {
                if ($sesudah !== null) {
                    return $i;
                }
            }
        }

        return null;
    }

    /** Nama yang dibaca orang untuk satu posisi. */
    public static function label(?string $posisi): string
    {
        return self::LABEL[$posisi] ?? '—';
    }
}
