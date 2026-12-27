<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Urutan pengecekan bot — langkah mana yang dipakai, dan yang mana lebih dulu.
 *
 * Sebelum ini rantainya ditulis keras di bot VPS: Turnitin V1, lalu V2 hanya
 * bila submitin mencabut V1, lalu cekplagiat.id hanya bila submitin sama sekali
 * tidak bisa dipakai. Setiap kali penyedianya berubah (submitin mencabut paket
 * Standard 14 Okt 2026, mematikan layanannya 6 Okt 2026, menghidupkan paket
 * "Max" lagi 23 Nov 2026) urutannya hanya bisa diubah dengan menyunting
 * `bot.mjs` lalu menyalinnya ke VPS — padahal yang berubah cuma keputusan
 * dagang, bukan kodenya.
 *
 * Sekarang admin yang menentukan, dari dasbor, dan bot menjemputnya tiap
 * putaran (lihat BotTurnitinController::tugas) — jadi perubahan berlaku dalam
 * hitungan menit tanpa menyentuh VPS sama sekali.
 *
 * DUA HAL yang bisa diatur, dan keduanya memang dibutuhkan terpisah:
 *   - AKTIF/MATI per langkah: "jangan pakai V2 sama sekali" (hasilnya tampilan
 *     baru yang tidak dikenali pelanggan) atau "jangan pakai cekplagiat.id"
 *     (satu cek ±Rp 22.000, empat kali lipat submitin).
 *   - URUTAN: yang dicoba lebih dulu. Dipakai saat harga berubah — mis. kalau
 *     suatu hari V2 lebih murah daripada V1, tinggal ditukar.
 *
 * YANG TIDAK DIUBAH SETELAN INI — sengaja, karena ini jalur uang:
 *   1. Langkah berikutnya HANYA dicoba kalau langkah sebelumnya gagal SEBELUM
 *      berkasnya terkirim. Begitu satu penyedia menerima berkas (kuota/koin
 *      terpotong), rantainya berhenti di situ apa pun isi setelan ini.
 *   2. Pesanan yang sudah berjalan membawa rantainya sendiri; mengubah setelan
 *      tidak pernah memindahkan pekerjaan yang sedang menunggu hasil.
 */
class SetelanUrutanBot
{
    public const KUNCI = 'bot_turnitin_urutan';

    /**
     * Langkah yang dikenal: kode => [label, ikon, penyedia, keterangan].
     *
     * Labelnya memakai nama yang dipakai penyedianya sendiri ("Turnitin V1",
     * "cekplagiat.id"). Satu hal yang dinamai dua cara membuat admin tidak bisa
     * memastikan yang dimatikannya memang yang itu.
     */
    public const LANGKAH = [
        'submitin_v1' => [
            'Turnitin V1', 'bi-patch-check', 'submitin.id',
            'Tampilan laporan yang biasa dikirim ke pelanggan. Paling murah '
                .'(dipotong dari paket submitin, atau saldo bila paketnya habis).',
        ],
        'submitin_v2' => [
            'Turnitin V2', 'bi-patch-check-fill', 'submitin.id',
            'Mesin baru submitin. Tampilan laporannya berbeda dari V1, jadi '
                .'hasilnya diberi catatan supaya pelanggan tidak bingung.',
        ],
        'cekplagiat' => [
            'cekplagiat.id', 'bi-life-preserver', 'cekplagiat.id',
            'Penyedia cadangan. Hanya Basic Report (skor + PDF, tanpa rincian '
                .'sumber) dan satu cek ±Rp 22.000 — jauh di atas submitin.',
        ],
    ];

    /**
     * Bawaan = PERILAKU HARI INI, bukan urutan yang "lebih masuk akal".
     *
     * V1 → V2 → cekplagiat persis seperti yang ditulis keras di bot.mjs sampai
     * sekarang. Setelan baru yang diam-diam mengubah lewat mana pesanan
     * dikerjakan adalah perubahan yang tidak pernah diminta siapa pun.
     */
    public const BAWAAN = ['submitin_v1', 'submitin_v2', 'cekplagiat'];

    /**
     * Seluruh setelan: ['urutan' => [kode, …], 'aktif' => [kode => bool]].
     *
     * Satu kueri untuk semuanya — blade memanggilnya sekali lalu memakai
     * hasilnya, bukan bertanya per langkah.
     *
     * @return array{urutan: array<int, string>, aktif: array<string, bool>}
     */
    public static function semua(): array
    {
        $tersimpan = json_decode((string) Setting::get(self::KUNCI, ''), true);
        $tersimpan = is_array($tersimpan) ? $tersimpan : [];

        return [
            'urutan' => self::rapikanUrutan($tersimpan['urutan'] ?? null),
            'aktif' => self::rapikanAktif($tersimpan['aktif'] ?? null),
        ];
    }

    /**
     * Rantai yang benar-benar dipakai bot: langkah AKTIF saja, berurutan.
     *
     * @return array<int, string>
     */
    public static function urutan(): array
    {
        $setelan = self::semua();

        return array_values(array_filter(
            $setelan['urutan'],
            fn (string $kode) => $setelan['aktif'][$kode] ?? false,
        ));
    }

    public static function aktif(string $kode): bool
    {
        return self::semua()['aktif'][$kode] ?? false;
    }

    /** Ada langkah yang masih hidup? Kalau tidak, bot tidak boleh ambil antrean. */
    public static function adaYangAktif(): bool
    {
        return self::urutan() !== [];
    }

    /**
     * Rantai sebagai kalimat, untuk kartu dasbor & log bot.
     * Mis. "Turnitin V1 → Turnitin V2 → cekplagiat.id".
     */
    public static function ringkas(): string
    {
        $nama = array_map(fn (string $kode) => self::LANGKAH[$kode][0], self::urutan());

        return $nama ? implode(' → ', $nama) : 'belum ada langkah yang aktif';
    }

    /**
     * Simpan setelan. Yang tidak dikenali dibuang, bukan disimpan apa adanya.
     *
     * @param  array<int, string>  $urutan
     * @param  array<string, bool>  $aktif
     */
    public static function simpan(array $urutan, array $aktif): void
    {
        Setting::set(self::KUNCI, json_encode([
            'urutan' => self::rapikanUrutan($urutan),
            'aktif' => self::rapikanAktif($aktif),
        ]));
    }

    /**
     * Urutan yang sah: kode dikenal, tanpa kembar, dan LENGKAP.
     *
     * Langkah yang hilang dari setelan tersimpan ditambahkan di belakang
     * menurut urutan bawaannya — tidak dibuang. Kode baru yang muncul di versi
     * berikutnya akan ikut terlihat di halaman setelan; kalau dibuang, admin
     * tidak pernah tahu ada langkah baru yang bisa dipakai.
     *
     * @return array<int, string>
     */
    private static function rapikanUrutan(mixed $urutan): array
    {
        $bersih = [];

        foreach (is_array($urutan) ? $urutan : [] as $kode) {
            if (is_string($kode) && array_key_exists($kode, self::LANGKAH) && ! in_array($kode, $bersih, true)) {
                $bersih[] = $kode;
            }
        }

        foreach (self::BAWAAN as $kode) {
            if (! in_array($kode, $bersih, true)) {
                $bersih[] = $kode;
            }
        }

        return $bersih;
    }

    /**
     * Keadaan aktif per langkah.
     *
     * Langkah yang tidak disebut setelan tersimpan dianggap AKTIF, bukan mati:
     * langkah yang diam-diam mati berarti pesanan berhenti di penyedia yang
     * lebih mahal (atau tidak dikerjakan sama sekali) tanpa satu pun tanda.
     *
     * @return array<string, bool>
     */
    private static function rapikanAktif(mixed $aktif): array
    {
        $aktif = is_array($aktif) ? $aktif : [];
        $bersih = [];

        foreach (array_keys(self::LANGKAH) as $kode) {
            $bersih[$kode] = array_key_exists($kode, $aktif)
                ? filter_var($aktif[$kode], FILTER_VALIDATE_BOOL)
                : true;
        }

        return $bersih;
    }
}
