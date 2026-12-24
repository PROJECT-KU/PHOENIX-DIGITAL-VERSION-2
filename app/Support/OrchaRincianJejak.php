<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Keterangan jejak audit, dibaca sebagai rincian berlabel.
 *
 * Orcha merakit keterangannya sebagai potongan berkas log:
 * "paket: Open Trip Dieng Sunrise, kategori: open_trip, jumlah_peserta: 9,
 * pendamping_gratis: 0, nama_terdata: 9". Apa adanya, yang perlu dibaca admin
 * (isinya) tenggelam di antara NAMA KOLOM beserta garis bawahnya — dan garis
 * bawah itu bukan hiasan yang bisa diabaikan: ia memberi tahu pembacanya bahwa
 * yang ia lihat bukan kalimat yang ditulis untuknya.
 *
 * Kelas ini ada karena jejak yang sama digambar di DUA layar: daftar Jejak
 * Audit dan kartu "Riwayat Pendaftaran Ini" di layar detail pendaftaran.
 * Aturannya sempat cuma ada di layar pertama, jadi kartu detail memajang
 * "jumlah_peserta: 9" berbulan-bulan tanpa ada yang menyebutnya rusak — bentuk
 * kelalaian yang SAMA dengan angka uang mentah yang memaksa OrchaUangJejak
 * lahir, di kartu yang sama, dari sebab yang sama. Dua kali sudah; kali ini
 * seluruh perakitnya yang dipindah, bukan satu aturannya saja.
 */
class OrchaRincianJejak
{
    /**
     * Palet label.
     *
     * Ungu #7c3aed sengaja TIDAK di sini: itu warna kata penghubung di daftar
     * Jejak Audit, dan dua peran berbeda dengan warna sama pada baris yang
     * sama justru menghapus penandanya.
     */
    public const WARNA = [
        '#0e7490', '#4338ca', '#b45309', '#047857', '#be185d', '#0369a1', '#7e22ce',
    ];

    /** Kelompok rujukan yang memberi nama manusiawi untuk nilai berkode. */
    public const GRUP_RUJUKAN = [
        'status_pendaftaran', 'status_penyewaan', 'status_pembatalan', 'status_pembayaran',
        'jenis_pembayaran', 'kategori_paket', 'jenis_kendaraan',
    ];

    /**
     * Peta nilai berkode → namanya, dari rujukan Orcha.
     *
     * Pemanggilnya menyerahkan cara mengambil rujukan (satu panggilan ber-cache
     * di MemanggilOrcha), supaya kelas ini tidak perlu tahu apa-apa soal HTTP.
     *
     * @param  callable(string): array  $rujukan
     */
    public static function peta(callable $rujukan): array
    {
        $peta = [];

        foreach (self::GRUP_RUJUKAN as $nama) {
            foreach ($rujukan($nama) as $kunci => $label) {
                // Sebagian rujukan isinya bersarang (katalog kendaraan);
                // yang bukan pasangan teks-ke-teks dilewati, bukan dipaksakan.
                if (is_string($kunci) && is_string($label) && $label !== '') {
                    $peta[$kunci] = $label;
                }
            }
        }

        return $peta;
    }

    /**
     * "paket: A, kategori: open_trip" → rincian berlabel, berwarna, siap gambar.
     *
     * @return array<int, array{label: string, nilai: string, warna: string}>
     */
    public static function pecah(?string $keterangan, array $peta = []): array
    {
        $teks = trim((string) $keterangan);

        if ($teks === '') {
            return [];
        }

        $rincian = [];

        foreach (explode(',', $teks) as $potong) {
            $potong = trim($potong);

            if ($potong === '') {
                continue;
            }

            /*
             | Koma yang ada DI DALAM nilai bukan pemisah rincian. Tanpa
             | penanganan ini "paket: Jogja, Solo" pecah jadi dua rincian, yang
             | kedua tanpa label — dan pembacanya tidak akan tahu bahwa yang
             | dilihatnya potongan dari nilai sebelumnya.
             */
            if (! str_contains($potong, ':')) {
                if ($rincian !== []) {
                    $rincian[array_key_last($rincian)]['nilai'] .= ', '.$potong;

                    continue;
                }

                $rincian[] = ['label' => '', 'nilai' => $potong];

                continue;
            }

            [$kunci, $nilai] = array_map('trim', explode(':', $potong, 2));

            /*
             | Medan yang nilainya kosong DIBUANG, bukan digambar sebagai label
             | tanpa jawaban.
             |
             | Orcha mengirim "paket_dibuat_dari_rab: " (tanpa apa pun sesudah
             | titik dua) untuk paket yang memang tidak lahir dari RAB. Digambar
             | apa adanya, ia jadi kotak berisi nama medan dan ruang kosong —
             | yang terbaca sebagai data yang gagal dimuat, bukan sebagai
             | jawaban "tidak ada". Jawaban "tidak ada" sudah disebut medan
             | sebelahnya ("rab: tanpa rab").
             */
            if ($nilai === '') {
                continue;
            }

            $rincian[] = [
                'label' => self::terbaca($kunci),
                'nilai' => self::nilaiTerbaca($kunci, $nilai, $peta),
            ];
        }

        return self::berwarna($rincian);
    }

    /** Nama kolom jadi kata: garis bawahnya spasi, huruf pertamanya besar. */
    public static function terbaca(string $kata): string
    {
        return Str::ucfirst(trim(str_replace('_', ' ', $kata)));
    }

    private static function nilaiTerbaca(string $kunci, string $nilai, array $peta): string
    {
        if ($nilai === '') {
            return '';
        }

        /*
         | Uang ditulis sebagai uang. "nominal: 1716000" menuntut pembacanya
         | menghitung sendiri ada berapa nol — dan satu nol terlewat pada
         | catatan audit pembayaran bukan salah baca yang kecil.
         */
        if (OrchaUangJejak::uang($kunci, $nilai)) {
            return OrchaUangJejak::keRupiah($nilai);
        }

        return $peta[$nilai] ?? self::terbaca($nilai);
    }

    /**
     * Memberi tiap jenis medan warnanya sendiri.
     *
     * Satu warna untuk seluruh label membuat "Paket", "Kategori", "Jumlah
     * peserta" dan isinya mengalir jadi satu untaian; mata harus mengeja
     * untuk tahu di mana satu medan berakhir dan medan berikutnya mulai.
     *
     * Warnanya dari nama medannya — jadi "Paket" berwarna sama di seluruh
     * daftar, dan matanya belajar.
     *
     * Awalannya ("ja:") BUKAN hiasan: ia dipilih karena dengannya seluruh nama
     * medan yang benar-benar dipakai Orcha hari ini jatuh ke warna yang
     * berbeda-beda di tiap baris. Geseran tetap ada sebagai jaring pengaman
     * untuk nama medan yang baru muncul nanti: di dalam satu baris, dapat
     * dibedakan lebih penting daripada tetap sama antarbaris. (Pelajaran dari
     * penyebar warna avatar, yang memakai crc32 % 6 dan membuat ketiga admin
     * yang benar-benar ada bersisa sama — penandanya tidak menandai apa pun.)
     *
     * @param  array<int, array{label: string, nilai: string}>  $rincian
     * @return array<int, array{label: string, nilai: string, warna: string}>
     */
    private static function berwarna(array $rincian): array
    {
        $jumlah = count(self::WARNA);
        $dipakai = [];

        foreach ($rincian as $i => $butir) {
            $mulai = $butir['label'] === ''
                ? 0
                : intval(substr(md5('ja:'.$butir['label']), 0, 8), 16) % $jumlah;

            $pilih = $mulai;

            for ($geser = 0; $geser < $jumlah; $geser++) {
                $calon = ($mulai + $geser) % $jumlah;

                if (! in_array($calon, $dipakai, true)) {
                    $pilih = $calon;
                    break;
                }
            }

            $dipakai[] = $pilih;
            $rincian[$i]['warna'] = self::WARNA[$pilih];
        }

        return $rincian;
    }
}
