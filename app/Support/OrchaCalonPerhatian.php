<?php

namespace App\Support;

/**
 * Menu "Calon Pelanggan": tiga daftar orang yang MENUNGGU dihubungi.
 *
 * Pesan Kontak, Daftar Tunggu, dan peserta Find Your Journey. Tak satu pun
 * dari ketiganya pesanan — tidak ada kode, tidak ada uang, tidak ada jadwal —
 * dan semuanya berakhir sama: seseorang mengangkat telepon. Dulu ketiganya
 * tiga baris menu berderet, dan yang mengerjakannya membuka ketiganya
 * berurutan tiap pagi.
 */
class OrchaCalonPerhatian extends PerhatianBertab
{
    /** @return array<string, array{jumlah: int|null, judul: string}> */
    public static function perTab(): array
    {
        $pesan = OrchaPesanPerhatian::ambil();
        $tunggu = OrchaDaftarTungguPerhatian::ambil();

        return [
            /*
             | Dihitung dari yang BELUM DIBALAS — berubah 31 Des 2026.
             |
             | Sampai hari itu yang dihitung "belum dibaca", karena balasannya
             | dikirim lewat WhatsApp dan Orcha tidak pernah tahu sebuah pesan
             | sudah dijawab atau belum. Sekarang penandanya ada, dan yang
             | dipakai yang benar-benar menyisakan pekerjaan: pesan yang dibuka
             | pagi-pagi untuk dilihat isinya hilang dari hitungan lama tanpa
             | pernah dibalas siapa pun.
             |
             | Pecahannya tetap menyebut yang belum DIBUKA, karena nada
             | pekerjaannya berbeda: yang belum dibuka mungkin sudah terjawab
             | sendiri, yang sudah dibuka dan didiamkan tidak.
             */
            'admin.orcha.pesan' => [
                'jumlah' => $pesan['belum_dibalas'],
                'judul' => self::rangkai([
                    [$pesan['baru'], 'pesan baru masuk'],
                    [$pesan['lama'], 'belum dibuka lewat sehari'],
                ]),
            ],

            /*
             | Daftar tunggu: HANYA yang kursinya sudah terbuka, tanpa surel,
             | dan belum dihubungi siapa pun.
             |
             | Antrean yang panjang bukan pekerjaan — sistem mengabari mereka
             | sendiri begitu ada kursi. Penanda yang menghitung seluruhnya
             | menyala terus tanpa pernah bisa dinolkan, dan penanda yang
             | tidak pernah padam berhenti dibaca orang — lalu ikut membawa
             | serta penanda lain yang mendesak.
             |
             | Judul tempelnya tetap menyebut seluruh antreannya, supaya angka
             | kecil tidak dibaca sebagai "cuma segini yang menunggu".
             */
            'admin.orcha.daftar-tunggu' => [
                'jumlah' => $tunggu['perlu_dihubungi'],
                'judul' => self::rangkai([
                    [$tunggu['perlu_dihubungi'], 'kursinya terbuka tetapi tanpa email — hubungi sendiri'],
                    [$tunggu['menunggu'], 'menunggu kursi'],
                ]),
            ],

            /*
             | TANPA angka, dan itu bukan kelalaian.
             |
             | Peserta kuis tidak punya penanda "sudah dihubungi" di mana pun:
             | saringan satu-satunya di layarnya adalah gathering mana ia
             | mengisi, bukan statusnya. Jadi tidak ada yang bisa dihitung
             | sebagai "menunggu dikerjakan", dan 0 yang menetap akan terbaca
             | sebagai "tidak ada peserta".
             */
            'admin.orcha.find-your-journey' => [
                'jumlah' => null,
                'judul' => '',
            ],
        ];
    }
}
