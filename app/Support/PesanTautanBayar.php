<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Pesan WhatsApp yang menyertai tautan halaman bayar DOKU.
 *
 * Disusun di SATU tempat, bukan di tiga Blade. Panel "halaman bayarnya siap"
 * dipakai Catat Sewa, Bantu Bayar, dan Daftarkan Rombongan; selama pesannya
 * diketik di partial-nya, ketiganya terpaksa memakai kalimat yang sama
 * walaupun yang dibayar berbeda benda. Itu yang membuat pelanggan trip
 * menerima "tautan untuk membayar sewanya" — dilaporkan pemilik proyek
 * 24 Des 2026: "pesan nya kurang profesional dan belum sesuai".
 *
 * Yang dibawa pesan ini, dan masing-masing ada sebabnya:
 *
 * - NOMINAL PERSIS. Uang muka yang tidak pernah disebut angkanya bukan uang
 *   muka, cuma istilah. Sebab yang sama sudah tertulis di pesanTransfer().
 * - ASAL ANGKANYA. DOKU menagih pokok + kode unik, jadi nominalnya tidak
 *   pernah bulat. Yang menerima angka ganjil tanpa penjelasan membulatkannya,
 *   dan nominal yang dibulatkan tidak dikenali gerbangnya: uangnya masuk,
 *   pembayarannya tidak pernah tercatat, lalu dicari tangan.
 * - BATAS WAKTU. Halaman DOKU kedaluwarsa. Tautan yang dibuka besok
 *   memperlihatkan halaman mati, dan yang membukanya menyimpulkan tokonya
 *   yang rusak, bukan tautannya yang lewat.
 *
 * Yang SENGAJA tidak dibawa: nominal sisa, rincian paket, dan syarat
 * pembatalan. Pesan yang panjang dibaca sepintas, dan yang hilang saat dibaca
 * sepintas justru angka yang harus dibayar persis.
 */
final class PesanTautanBayar
{
    /**
     * @param  array<string, mixed>  $tagihan  bentuk TagihanDokuHidup::ringkas() dari Orcha
     * @param  string|null  $nama  nama pemesan/penyewa; kosong berarti sapaan tanpa nama
     * @param  string|null  $objek  apa yang dibayar, dalam frasa — "pendaftaran rombongan Dieng Sunrise"
     * @param  string|null  $kode  kode pemesanan, kalau ada
     */
    public static function susun(array $tagihan, ?string $nama = null, ?string $objek = null, ?string $kode = null): string
    {
        $url = trim((string) ($tagihan['url'] ?? ''));

        if ($url === '') {
            return '';
        }

        $nama = trim((string) $nama);
        $objek = trim((string) $objek);
        $kode = trim((string) $kode);

        $baris = [];
        $baris[] = $nama !== '' ? 'Halo Kak '.$nama.',' : 'Halo,';
        $baris[] = '';

        /*
         | Jenisnya disebut dalam kalimat, dan labelnya datang dari Orcha —
         | dua daftar jenis di dua aplikasi akan menyimpang begitu salah satu
         | bertambah. Catatan itu sudah ada di TagihanDokuHidup::ringkas().
         */
        $jenis = trim((string) ($tagihan['jenis_label'] ?? ''));
        $pembuka = 'Berikut halaman pembayaran';
        $pembuka .= $jenis !== '' ? ' '.$jenis : 'nya';
        $pembuka .= $objek !== '' ? ' untuk '.$objek : '';
        $baris[] = $pembuka.'.';

        /*
         | Kodenya di barisnya SENDIRI, tidak dikurung di ujung kalimat.
         | Nama paket sering sudah memuat kurung sendiri — "Open Trip Dieng
         | Sunrise (UJI COBA)" — dan kode yang menyusul menghasilkan dua
         | kurung berdampingan. Barisnya sendiri juga membuat kodenya bisa
         | disalin tanpa ikut membawa tanda baca.
         */
        if ($kode !== '') {
            $baris[] = 'Kode pemesanan: '.$kode;
        }

        $baris[] = '';

        $nominal = trim((string) ($tagihan['nominal_teks'] ?? ''));

        if ($nominal !== '') {
            // "Yang dibayar", kata yang sama dengan label di panelnya. Admin
            // membacakan panel dan pesannya bergantian; dua kata untuk satu
            // angka membuat yang mendengarnya bertanya apakah itu dua angka.
            $baris[] = 'Yang dibayar: '.$nominal;

            $kodeUnik = (int) ($tagihan['kode_unik'] ?? 0);
            $pokok = (int) ($tagihan['nominal_pokok'] ?? 0);

            if ($kodeUnik > 0 && $pokok > 0) {
                $baris[] = 'Mohon dibayar persis sejumlah itu — '.self::rupiah($pokok)
                    .' tagihan ditambah '.self::rupiah($kodeUnik)
                    .' kode unik. Nominal yang dibulatkan tidak terbaca otomatis oleh sistem,'
                    .' sehingga pembayarannya jadi tertunda.';
            }

            $baris[] = '';
        }

        $metode = trim((string) ($tagihan['metode_label'] ?? ''));
        $baris[] = $metode !== ''
            ? 'Pembayarannya lewat '.$metode.':'
            : 'Silakan dibuka lewat tautan berikut:';
        $baris[] = $url;

        $tenggat = self::tenggat($tagihan['kedaluwarsa_pada'] ?? null);

        if ($tenggat !== null) {
            $baris[] = '';
            $baris[] = 'Halaman ini berlaku sampai '.$tenggat.'.';
        }

        $baris[] = '';
        $baris[] = 'Kalau ada kendala saat membayar, silakan balas pesan ini. Terima kasih.';

        return implode("\n", $baris);
    }

    private static function rupiah(int $nilai): string
    {
        return 'Rp '.number_format($nilai, 0, ',', '.');
    }

    /**
     * Tenggat yang terbaca orang, dalam zona waktu aplikasi.
     *
     * Orcha memulangkannya sebagai ISO-8601 beserta offsetnya. Dibaca apa
     * adanya tanpa setTimezone, jam yang tampil adalah jam server Orcha — yang
     * kebetulan sama sekarang, dan diam-diam berbeda begitu salah satunya
     * dipindah. Yang membaca pesannya tidak punya cara tahu.
     */
    private static function tenggat(mixed $iso): ?string
    {
        $iso = trim((string) $iso);

        if ($iso === '') {
            return null;
        }

        try {
            /*
             | locale('id') DISEBUT, tidak diwarisi dari aplikasi: locale lemon
             | 'en', jadi translatedFormat memulangkan "25 December 2026" —
             | terpotret 24 Des 2026, di pesan yang seluruh kalimat lainnya
             | bahasa Indonesia. Yang membacanya pelanggan, bukan admin.
             */
            return Carbon::parse($iso)
                ->setTimezone(config('app.timezone', 'UTC'))
                ->locale('id')
                ->translatedFormat('j F Y, H.i');
        } catch (\Throwable) {
            // Tenggat yang tidak terbaca DIHILANGKAN, bukan ditulis apa
            // adanya: "berlaku sampai 2026-12-24T21:05:00+07:00" di WhatsApp
            // terbaca sebagai pesan yang salah kirim.
            return null;
        }
    }
}
