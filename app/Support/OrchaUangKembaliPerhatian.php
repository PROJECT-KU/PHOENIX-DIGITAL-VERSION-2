<?php

namespace App\Support;

/**
 * Menu "Pembatalan & Titipan": dua daftar tentang uang yang BUKAN pendapatan.
 *
 * Keduanya menjawab satu pertanyaan yang sama — uang pelanggan yang sudah di
 * kas kami tetapi belum jadi milik kami — dan di situlah titipan sebagian
 * besar lahir: dana pembatalan yang dipilih disimpan, dan kelebihan bayar
 * saat rombongan pindah paket. Admin yang menyetujui sebuah pembatalan lalu
 * harus memeriksa titipannya dulu, dan dua menu berjauhan membuat tiap
 * perpindahan kembali ke bilah samping.
 *
 * Yang dihitung hanya PEMBATALAN. Titipan Saldo sengaja tanpa angka — lihat
 * perTab() di bawah.
 */
class OrchaUangKembaliPerhatian extends PerhatianBertab
{
    /** @return array<string, array{jumlah: int|null, judul: string}> */
    public static function perTab(): array
    {
        $batal = OrchaPembatalanPerhatian::ambil();

        return [
            'admin.orcha.pembatalan' => [
                'jumlah' => $batal['diajukan'] + $batal['diproses'] + $batal['disetujui'],

                // Tiap status disebut apa adanya, bukan dua kelompok gabungan:
                // yang dikerjakan admin memang berbeda untuk tiap status.
                'judul' => self::rangkai([
                    [$batal['diajukan'], 'diajukan'],
                    [$batal['diproses'], 'sedang diproses'],
                    [$batal['disetujui'], 'disetujui, dana belum dikirim'],
                ]),
            ],

            /*
             | TANPA angka, dan itu bukan kelalaian.
             |
             | Titipan tidak pernah "menunggu dikerjakan": uangnya menunggu
             | DIPAKAI pelanggan, dan yang memakainya bukan admin. Angka 0
             | yang menetap di kartunya akan terbaca sebagai "tidak ada
             | titipan" — kesimpulan yang salah, dan yang salah di sini uang
             | pelanggan yang masih kami pegang.
             |
             | Orcha juga belum punya jalur /saldo/perhatian; menghitungnya
             | dari daftar penuh berarti menembak Orcha sekali lagi di SETIAP
             | halaman admin, untuk angka yang ternyata tidak dipakai.
             */
            'admin.orcha.saldo' => [
                'jumlah' => null,
                'judul' => '',
            ],
        ];
    }
}
