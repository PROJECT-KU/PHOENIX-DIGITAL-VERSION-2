<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Setelan global saringan Turnitin — satu tempat, berlaku untuk semua
 * pengecekan baru.
 *
 * Sebelum ini saringan sepenuhnya ditentukan customer di halaman /cek, dan
 * admin tidak punya satu pun cara mengaturnya: kalau submitin mencabut
 * "Exclude Sources" (pernah terjadi 14 Okt 2026), pilihannya tetap terpampang
 * di halaman customer dan baru ketahuan tidak terpakai setelah hasilnya
 * keluar. Sekarang admin yang menentukan saringan mana yang ada.
 *
 * TIGA KEADAAN per saringan, bukan dua. Dua keadaan memaksa memilih antara
 * "pilihan customer" dan "selalu dipakai", dan keduanya memang dibutuhkan:
 * Daftar Pustaka & Kutipan praktis selalu dipakai, sedangkan Source & Matches
 * hanya dipakai sebagian orang. Yang "mati" hilang sama sekali dari halaman
 * customer — itulah batas yang diminta: customer hanya bisa memakai saringan
 * yang sudah disetel admin.
 *
 * TIDAK berlaku surut. Unggahan yang sudah tersimpan membawa pilihannya
 * sendiri di barisnya masing-masing, dan BotTurnitin::filter() membaca baris
 * itu — bukan setelan ini. Jadi mengubah setelan tidak pernah mengubah
 * pengecekan yang sudah berjalan atau yang hasilnya sudah ada.
 */
class SetelanFilterTurnitin
{
    public const KUNCI = 'filter_turnitin';

    /** Tidak ditawarkan ke customer dan tidak pernah dipakai. */
    public const MATI = 'mati';

    /** Ditawarkan, tetapi awalnya tidak tercentang. */
    public const PILIHAN = 'pilihan';

    /** Ditawarkan dan sudah tercentang; customer boleh melepasnya. */
    public const NYALA = 'nyala';

    public const KEADAAN = [
        self::NYALA => 'Dipakai',
        self::PILIHAN => 'Boleh dipilih',
        self::MATI => 'Tidak dipakai',
    ];

    /**
     * Saringan yang dikenal: kode => [label, ikon, keterangan untuk admin].
     *
     * Labelnya sengaja sama persis dengan yang dilihat customer di /cek dan
     * dengan nama kotaknya di submitin.id. Satu hal yang dinamai tiga cara
     * membuat admin tidak bisa memastikan yang dimatikannya memang yang itu.
     */
    public const FILTER = [
        'bibliografi' => [
            'Exclude Daftar Pustaka', 'bi-journal-bookmark',
            'Daftar pustaka tidak ikut dihitung sebagai kemiripan.',
        ],
        'kutipan' => [
            'Exclude Kutipan', 'bi-quote',
            'Kalimat yang ditulis sebagai kutipan tidak ikut dihitung.',
        ],
        'sumber_kecil' => [
            'Exclude Source', 'bi-funnel',
            'Sumber yang kemiripannya di bawah ambang diabaikan.',
        ],
        'kecocokan_kecil' => [
            'Exclude Matches', 'bi-text-paragraph',
            'Potongan kalimat yang lebih pendek dari ambang diabaikan.',
        ],
    ];

    /**
     * Bawaan = PERILAKU HARI INI, bukan "semua nyala".
     *
     * Halaman /cek selama ini mencentang Daftar Pustaka & Kutipan dan
     * membiarkan Source & Matches kosong. Menyamakan semuanya jadi nyala akan
     * diam-diam mengubah hasil pengecekan setiap customer yang tidak menyentuh
     * panel itu — perubahan setelan yang tidak pernah diminta siapa pun.
     */
    public const BAWAAN = [
        'bibliografi' => self::NYALA,
        'kutipan' => self::NYALA,
        'sumber_kecil' => self::PILIHAN,
        'kecocokan_kecil' => self::PILIHAN,
    ];

    /**
     * Angka ambang yang diusulkan ke customer saat saringannya dicentang.
     *
     * Sama dengan angka yang selama ini ditulis keras di JasaCekPage (5% dan
     * 10 kata), jadi tidak ada yang berubah sampai admin menggantinya.
     */
    public const AMBANG_BAWAAN = [
        'sumber_nilai' => 5,
        'sumber_satuan' => 'persen',
        'kecocokan_nilai' => 10,
    ];

    /**
     * Seluruh setelan: ['filter' => [kode => keadaan], 'ambang' => [...]].
     *
     * Satu kueri untuk semuanya. Memanggil boleh() empat kali dari blade
     * berarti empat kueri pada halaman yang dibuka setiap customer.
     */
    public static function semua(): array
    {
        $tersimpan = json_decode((string) Setting::get(self::KUNCI, ''), true);
        $tersimpan = is_array($tersimpan) ? $tersimpan : [];

        $filter = [];
        foreach (self::BAWAAN as $kode => $bawaan) {
            $nilai = $tersimpan['filter'][$kode] ?? null;
            // Nilai asing (setelan lama, atau kode yang dibuang di versi
            // berikutnya) jatuh ke bawaannya, bukan ke "mati": saringan yang
            // hilang diam-diam mengubah hasil tanpa satu pun tanda.
            $filter[$kode] = array_key_exists($nilai, self::KEADAAN) ? $nilai : $bawaan;
        }

        $ambang = [];
        foreach (self::AMBANG_BAWAAN as $kunci => $bawaan) {
            $ambang[$kunci] = $tersimpan['ambang'][$kunci] ?? $bawaan;
        }

        $ambang['sumber_nilai'] = self::angkaWajar($ambang['sumber_nilai'], $ambang['sumber_satuan'] === 'persen' ? 100 : 9999, self::AMBANG_BAWAAN['sumber_nilai']);
        $ambang['sumber_satuan'] = in_array($ambang['sumber_satuan'], ['persen', 'kata'], true)
            ? $ambang['sumber_satuan']
            : self::AMBANG_BAWAAN['sumber_satuan'];
        $ambang['kecocokan_nilai'] = self::angkaWajar($ambang['kecocokan_nilai'], 9999, self::AMBANG_BAWAAN['kecocokan_nilai']);

        return ['filter' => $filter, 'ambang' => $ambang];
    }

    /** @return array<string, string> kode => keadaan */
    public static function filter(): array
    {
        return self::semua()['filter'];
    }

    public static function keadaan(string $kode): string
    {
        return self::filter()[$kode] ?? self::MATI;
    }

    /** Saringan ini boleh dipakai customer? */
    public static function boleh(string $kode): bool
    {
        return self::keadaan($kode) !== self::MATI;
    }

    /** Saringan ini sudah tercentang saat halaman dibuka? */
    public static function tercentang(string $kode): bool
    {
        return self::keadaan($kode) === self::NYALA;
    }

    /** Ada saringan yang masih boleh dipakai? Penentu tampil-tidaknya panel. */
    public static function adaYangBoleh(): bool
    {
        foreach (self::filter() as $keadaan) {
            if ($keadaan !== self::MATI) {
                return true;
            }
        }

        return false;
    }

    /**
     * Simpan setelan. Yang tidak dikenali dibuang, bukan disimpan apa adanya.
     *
     * @param  array<string, string>  $filter
     * @param  array<string, mixed>  $ambang
     */
    public static function simpan(array $filter, array $ambang = []): void
    {
        $bersih = [];
        foreach (self::BAWAAN as $kode => $bawaan) {
            $nilai = $filter[$kode] ?? $bawaan;
            $bersih[$kode] = array_key_exists($nilai, self::KEADAAN) ? $nilai : $bawaan;
        }

        $satuan = in_array($ambang['sumber_satuan'] ?? null, ['persen', 'kata'], true)
            ? $ambang['sumber_satuan']
            : self::AMBANG_BAWAAN['sumber_satuan'];

        Setting::set(self::KUNCI, json_encode([
            'filter' => $bersih,
            'ambang' => [
                'sumber_nilai' => self::angkaWajar($ambang['sumber_nilai'] ?? null, $satuan === 'persen' ? 100 : 9999, self::AMBANG_BAWAAN['sumber_nilai']),
                'sumber_satuan' => $satuan,
                'kecocokan_nilai' => self::angkaWajar($ambang['kecocokan_nilai'] ?? null, 9999, self::AMBANG_BAWAAN['kecocokan_nilai']),
            ],
        ]));
    }

    /**
     * Angka yang masuk akal, atau bawaannya.
     *
     * Nol dan angka di luar batas dipulangkan ke bawaan, bukan dipaksa ke 1:
     * "abaikan sumber di bawah 1%" adalah saringan yang praktis tidak
     * menyaring apa pun, dan admin yang salah ketik tidak akan menyadarinya
     * dari hasil pengecekan.
     */
    private static function angkaWajar(mixed $nilai, int $maks, int $bawaan): int
    {
        $angka = (int) $nilai;

        return ($angka >= 1 && $angka <= $maks) ? $angka : $bawaan;
    }
}
