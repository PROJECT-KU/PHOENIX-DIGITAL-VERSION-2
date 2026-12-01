<?php

namespace App\Support\Cuti;

/**
 * Katalog jenis cuti & izin — SATU sumber kebenaran.
 *
 * Semua layar membaca dari sini: borang pengajuan karyawan, layar persetujuan
 * admin, validasi, dan rekap. Dulu daftar seperti ini biasanya ditulis ulang di
 * tiap tempat, dan begitu satu jatah berubah, dua layar bercerita beda tanpa
 * ada galat yang menandainya — yang menemukan karyawan, saat pengajuannya
 * ditolak dengan alasan yang tidak pernah ia lihat di layarnya.
 *
 * Isinya mengikuti daftar yang diberikan pemilik perusahaan (1 Des 2026),
 * termasuk nomor pasal yang ia sebutkan — ditulis apa adanya, bukan
 * ditafsirkan ulang. Nomor pasal hanya DITAMPILKAN sebagai rujukan; tidak ada
 * logika yang bergantung padanya.
 *
 * Arti tiap kunci:
 *
 *   kelompok  'cuti' | 'izin' — hanya untuk pengelompokan di layar.
 *   maks      Batas hari per pengajuan. null = tidak dibatasi sistem
 *             (mis. izin sakit: yang menentukan surat dokter, bukan aplikasi).
 *   satuan    'kerja' (Sen–Jum) atau 'kalender'. Menentukan cara hari dihitung.
 *   potong    true  = mengurangi saldo cuti tahunan 12 hari.
 *             false = jatah tersendiri, tidak menyentuh saldo tahunan.
 *   masa      Masa kerja minimal dalam BULAN sebelum jenis ini bisa dipakai.
 *   siklus    Jenis yang hanya boleh sekali dalam N tahun masa kerja
 *             (cuti besar). null = tidak dibatasi siklus.
 *   lampiran  true = wajib melampirkan surat (dokter/keterangan).
 *   upah      Persentase upah selama cuti. Dua bentuk:
 *               ['persen' => 100]                 — rata sepanjang cuti.
 *               ['tahap' => [[4,100],[6,75]]]     — BERTINGKAT menurut bulan
 *               ke berapa cuti itu berjalan: bulan 1–4 100%, bulan 5–6 75%.
 *               Pasangan terakhir boleh [null, x] = "dan seterusnya".
 *   dasar     Rujukan hukum sebagaimana disebutkan pemilik. null = tidak disebut.
 *   catatan   Kalimat yang DITAMPILKAN ke karyawan saat jenis ini dipilih.
 */
class JenisCuti
{
    public const ATURAN = [
        /* ----------------------------- CUTI ----------------------------- */

        'tahunan' => [
            'label' => 'Cuti Tahunan',
            'kelompok' => 'cuti',
            'maks' => 12,
            'satuan' => 'kerja',
            'potong' => true,
            'masa' => 12,
            'siklus' => null,
            'lampiran' => false,
            'upah' => ['persen' => 100],
            'dasar' => 'Pasal 118 dan 123',
            'catatan' => 'Minimal 12 hari kerja per tahun, baru bisa dipakai setelah masa kerja 1 tahun. Sisa yang tidak terpakai hangus di akhir tahun.',
        ],

        'besar' => [
            'label' => 'Cuti Besar (Istirahat Panjang)',
            'kelompok' => 'cuti',
            'maks' => 30,
            'satuan' => 'kalender',
            'potong' => false,
            'masa' => 60,
            'siklus' => 5,
            'lampiran' => false,
            'upah' => ['persen' => 100],
            'dasar' => 'Pasal 118',
            'catatan' => '30 hari kalender setiap 5 tahun masa kerja. Hanya sekali dalam tiap siklus 5 tahun.',
        ],

        /*
         | Cuti bersama MEMOTONG jatah tahunan.
         |
         | Itu bunyi aturannya, dan konsekuensinya besar bagi karyawan: sehari
         | cuti bersama = sehari jatah tahunannya berkurang. Karena itu
         | kalimatnya disebutkan di layar, bukan disimpan diam-diam di kode.
         */
        'bersama' => [
            'label' => 'Cuti Bersama',
            'kelompok' => 'cuti',
            'maks' => null,
            'satuan' => 'kerja',
            'potong' => true,
            'masa' => 12,
            'siklus' => null,
            'lampiran' => false,
            'upah' => ['persen' => 100],
            'dasar' => 'Pasal 118',
            'catatan' => 'Sesuai ketetapan pemerintah bila diterapkan perusahaan. Cuti bersama MENGURANGI jatah cuti tahunan Anda.',
        ],

        'haid' => [
            'label' => 'Cuti Haid',
            'kelompok' => 'cuti',
            'maks' => 2,
            'satuan' => 'kerja',
            'potong' => false,
            'masa' => 0,
            'siklus' => null,
            'lampiran' => false,
            'upah' => ['persen' => 100],
            'dasar' => 'Pasal 120 dan 149',
            'catatan' => 'Maksimal 2 hari apabila sakit. Tidak mengurangi jatah cuti tahunan.',
        ],

        'melahirkan' => [
            'label' => 'Cuti Melahirkan',
            'kelompok' => 'cuti',
            'maks' => 180,
            'satuan' => 'kalender',
            'potong' => false,
            'masa' => 0,
            'siklus' => null,
            'lampiran' => true,
            'upah' => ['tahap' => [[4, 100], [6, 75]]],
            'dasar' => 'Pasal 121 dan 123',
            'catatan' => '3 bulan, dapat diperpanjang hingga total 6 bulan bila ada kondisi khusus dengan surat dokter. Upah: bulan 1–4 dibayar 100%, bulan 5–6 dibayar 75%.',
        ],

        'keguguran' => [
            'label' => 'Cuti Keguguran',
            'kelompok' => 'cuti',
            'maks' => 45,
            'satuan' => 'kalender',
            'potong' => false,
            'masa' => 0,
            'siklus' => null,
            'lampiran' => true,
            'upah' => ['persen' => 100],
            'dasar' => 'Pasal 121 dan 123',
            'catatan' => '1,5 bulan (45 hari) atau sesuai keterangan medis.',
        ],

        'dampingi_melahirkan' => [
            'label' => 'Cuti Pendampingan Istri Melahirkan',
            'kelompok' => 'cuti',
            'maks' => 5,
            'satuan' => 'kerja',
            'potong' => false,
            'masa' => 0,
            'siklus' => null,
            'lampiran' => false,
            'upah' => ['persen' => 100],
            'dasar' => 'Pasal 124 dan 149',
            'catatan' => '2 hari, dapat ditambah 3 hari atas kesepakatan dengan perusahaan.',
        ],

        'dampingi_keguguran' => [
            'label' => 'Cuti Pendampingan Istri Keguguran',
            'kelompok' => 'cuti',
            'maks' => 2,
            'satuan' => 'kerja',
            'potong' => false,
            'masa' => 0,
            'siklus' => null,
            'lampiran' => false,
            'upah' => ['persen' => 100],
            'dasar' => 'Pasal 124 dan 149',
            'catatan' => '2 hari.',
        ],

        /* ----------------------------- IZIN ----------------------------- */

        'sakit' => [
            'label' => 'Izin Sakit',
            'kelompok' => 'izin',
            'maks' => null,
            'satuan' => 'kerja',
            'potong' => false,
            'masa' => 0,
            'siklus' => null,
            'lampiran' => true,
            'upah' => ['tahap' => [[4, 100], [8, 75], [12, 50], [null, 25]]],
            'dasar' => 'Pasal 149',
            'catatan' => 'Sesuai kondisi medis, wajib melampirkan surat dokter. Upah: 4 bulan pertama 100%, bulan 5–8 75%, bulan 9–12 50%, bulan 13 dan seterusnya 25%.',
        ],

        'menikah' => [
            'label' => 'Izin Menikah',
            'kelompok' => 'izin',
            'maks' => 3,
            'satuan' => 'kerja',
            'potong' => false,
            'masa' => 0,
            'siklus' => null,
            'lampiran' => false,
            'upah' => ['persen' => 100],
            'dasar' => 'Pasal 149',
            'catatan' => '3 hari.',
        ],

        'menikahkan_anak' => [
            'label' => 'Izin Menikahkan Anak',
            'kelompok' => 'izin',
            'maks' => 2,
            'satuan' => 'kerja',
            'potong' => false,
            'masa' => 0,
            'siklus' => null,
            'lampiran' => false,
            'upah' => ['persen' => 100],
            'dasar' => 'Pasal 149',
            'catatan' => '2 hari.',
        ],

        'khitan_anak' => [
            'label' => 'Izin Mengkhitankan Anak',
            'kelompok' => 'izin',
            'maks' => 2,
            'satuan' => 'kerja',
            'potong' => false,
            'masa' => 0,
            'siklus' => null,
            'lampiran' => false,
            'upah' => ['persen' => 100],
            'dasar' => 'Pasal 149',
            'catatan' => '2 hari.',
        ],

        'baptis_anak' => [
            'label' => 'Izin Membaptiskan Anak',
            'kelompok' => 'izin',
            'maks' => 2,
            'satuan' => 'kerja',
            'potong' => false,
            'masa' => 0,
            'siklus' => null,
            'lampiran' => false,
            'upah' => ['persen' => 100],
            'dasar' => 'Pasal 149',
            'catatan' => '2 hari.',
        ],

        'duka_pasangan' => [
            'label' => 'Izin Suami/Istri Meninggal',
            'kelompok' => 'izin',
            'maks' => 2,
            'satuan' => 'kerja',
            'potong' => false,
            'masa' => 0,
            'siklus' => null,
            'lampiran' => false,
            'upah' => ['persen' => 100],
            'dasar' => 'Pasal 149',
            'catatan' => '2 hari.',
        ],

        'duka_keluarga_inti' => [
            'label' => 'Izin Orang Tua, Mertua, Anak atau Menantu Meninggal',
            'kelompok' => 'izin',
            'maks' => 2,
            'satuan' => 'kerja',
            'potong' => false,
            'masa' => 0,
            'siklus' => null,
            'lampiran' => false,
            'upah' => ['persen' => 100],
            'dasar' => 'Pasal 149',
            'catatan' => '2 hari.',
        ],

        'duka_serumah' => [
            'label' => 'Izin Anggota Keluarga Serumah Meninggal',
            'kelompok' => 'izin',
            'maks' => 1,
            'satuan' => 'kerja',
            'potong' => false,
            'masa' => 0,
            'siklus' => null,
            'lampiran' => false,
            'upah' => ['persen' => 100],
            'dasar' => 'Pasal 149',
            'catatan' => '1 hari.',
        ],

        'ibadah_wajib' => [
            'label' => 'Izin Menjalankan Ibadah Wajib',
            'kelompok' => 'izin',
            'maks' => null,
            'satuan' => 'kalender',
            'potong' => false,
            'masa' => 0,
            'siklus' => null,
            'lampiran' => false,
            'upah' => ['persen' => 100],
            'dasar' => 'Pasal 119 dan 149',
            'catatan' => 'Sesuai kebutuhan dan ketentuan hukum.',
        ],
    ];

    /** Semua kunci jenis — dipakai validasi `in:` dan kolom enum. */
    public static function kunci(): array
    {
        return array_keys(self::ATURAN);
    }

    /** Aturan satu jenis, atau null bila kuncinya tidak dikenal. */
    public static function aturan(?string $jenis): ?array
    {
        return $jenis ? (self::ATURAN[$jenis] ?? null) : null;
    }

    public static function label(?string $jenis): string
    {
        return self::aturan($jenis)['label'] ?? ($jenis ?? '—');
    }

    /** true bila jenis ini memotong saldo cuti tahunan 12 hari. */
    public static function memotongSaldo(?string $jenis): bool
    {
        return (bool) (self::aturan($jenis)['potong'] ?? false);
    }

    /**
     * Persentase upah pada BULAN KE-berapa cuti itu berjalan.
     *
     * Hampir semua jenis rata 100%, tapi dua yang paling panjang justru tidak:
     * izin sakit turun bertahap 100 → 75 → 50 → 25, dan perpanjangan cuti
     * melahirkan turun ke 75% di bulan ke-5. Menganggap semuanya 100% membuat
     * gaji karyawan yang sakit panjang dibayar lebih dari yang seharusnya,
     * tanpa ada yang menyadarinya sampai bertahun kemudian.
     *
     * $bulanKe dihitung 1 untuk 30 hari pertama, 2 untuk 30 hari berikutnya,
     * dan seterusnya.
     */
    public static function persenUpah(?string $jenis, int $bulanKe = 1): int
    {
        $upah = self::aturan($jenis)['upah'] ?? ['persen' => 100];

        if (isset($upah['persen'])) {
            return (int) $upah['persen'];
        }

        foreach ($upah['tahap'] as [$sampaiBulan, $persen]) {
            if ($sampaiBulan === null || $bulanKe <= $sampaiBulan) {
                return (int) $persen;
            }
        }

        // Tidak seharusnya tercapai: pasangan terakhir selalu [null, x].
        return 100;
    }

    /** true bila upah jenis ini turun seiring lamanya cuti. */
    public static function upahBertingkat(?string $jenis): bool
    {
        return isset(self::aturan($jenis)['upah']['tahap']);
    }

    /** Kalimat ringkas aturan upah, untuk ditampilkan di layar. */
    public static function teksUpah(?string $jenis): string
    {
        $upah = self::aturan($jenis)['upah'] ?? ['persen' => 100];

        if (isset($upah['persen'])) {
            return 'Upah dibayar '.$upah['persen'].'%.';
        }

        $bagian = [];
        $dari = 1;

        foreach ($upah['tahap'] as [$sampai, $persen]) {
            $bagian[] = $sampai === null
                ? 'bulan '.$dari.' dan seterusnya '.$persen.'%'
                : ($dari === $sampai ? 'bulan '.$dari : 'bulan '.$dari.'–'.$sampai).' '.$persen.'%';
            $dari = $sampai === null ? $dari : $sampai + 1;
        }

        return 'Upah: '.implode(', ', $bagian).'.';
    }

    /** Daftar jenis dikelompokkan 'cuti' / 'izin', untuk <optgroup> di borang. */
    public static function perKelompok(): array
    {
        $hasil = ['cuti' => [], 'izin' => []];

        foreach (self::ATURAN as $kunci => $a) {
            $hasil[$a['kelompok']][$kunci] = $a;
        }

        return $hasil;
    }
}
