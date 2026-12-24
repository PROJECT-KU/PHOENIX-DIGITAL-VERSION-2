<?php

namespace App\Support;

/**
 * Bentuk bersama kabar WhatsApp untuk PELANGGAN.
 *
 * Empat layar sudah mengetik salam dan tanda tangannya masing-masing, dan
 * teksnya kebetulan sama — kebetulan yang tidak akan bertahan. Yang pertama
 * menyimpang sudah terjadi: kartu hasil "Daftarkan Rombongan" mengirim pesan
 * TANPA menyebut Orcha Journey sama sekali, tanpa menebalkan kodenya, dan
 * dengan nama pemesan apa adanya — "Halo Kak joko". Pelanggan yang sama bisa
 * menerima dua pesan dari nomor yang sama dengan dua nada berbeda, dan yang
 * kedua terbaca seperti bukan dari travel yang sama.
 *
 * Emoji ditulis sebagai TITIK KODE, bukan hurufnya. Alasannya sudah tertulis
 * panjang di partial salin-wa: emoji rusak jadi tanda tanya dalam perjalanan
 * lewat respons server, dan perakitnya ada di peramban.
 */
final class KabarWa
{
    /** Penanda emoji berikut satu spasi; kosong bila emoji dimatikan. */
    public static function e(string $titikKode): string
    {
        return self::pakaiEmoji() ? "[[E:{$titikKode}]] " : '';
    }

    public static function pakaiEmoji(): bool
    {
        return (bool) config('orcha.emoji_wa', true);
    }

    /**
     * Nama panggilan: kata pertama, dengan huruf awal dinaikkan HANYA bila
     * kata itu seluruhnya huruf kecil.
     *
     * Admin mengetik "joko" dan yang membaca pelanggan, bukan admin —
     * "Halo Kak joko" terbaca seperti tempelan basis data. Tapi menaikkan
     * semuanya lewat Str::title() salah ke arah lain: pemesan rombongan sering
     * lembaga, dan "SMA" akan berubah jadi "Sma". Jadi yang disentuh hanya
     * kata yang memang seluruhnya huruf kecil.
     */
    public static function panggilan(?string $namaLengkap): string
    {
        $kata = trim((string) $namaLengkap);

        if ($kata === '') {
            return '';
        }

        $kata = trim(explode(' ', $kata)[0] ?? '');

        if ($kata === '' || mb_strtolower($kata) !== $kata) {
            return $kata;
        }

        return mb_strtoupper(mb_substr($kata, 0, 1)).mb_substr($kata, 1);
    }

    /**
     * Salam pembuka untuk pelanggan.
     *
     * $kalimat adalah satu kalimat yang menyebut APA yang baru terjadi
     * ("Terima kasih sudah mendaftar *X* bersama Orcha Journey."), karena itu
     * satu-satunya yang berbeda antar layar.
     */
    public static function salam(?string $nama, string $kalimat, ?string $barisKode = null): string
    {
        $panggil = self::panggilan($nama);

        $salam = ($panggil !== '' ? 'Halo Kak '.$panggil : 'Halo')
            .(self::pakaiEmoji() ? ' [[E:1F44B]]' : '')
            ."\n\n".$kalimat;

        return $barisKode !== null && $barisKode !== ''
            ? $salam."\n".$barisKode
            : $salam;
    }

    /** Tanda tangan. Satu untuk seluruh kabar ke pelanggan. */
    public static function penutup(): string
    {
        return "\n\n".self::e('1F64F')."Terima kasih\n_Orcha Journey_";
    }

    /**
     * Versi tanpa penanda emoji, untuk href cadangan dan untuk pratayang yang
     * tergambar sebelum skrip perakitnya sempat jalan.
     *
     * Spasi di ujung baris ikut dibuang: penandanya membawa satu spasi, dan
     * penanda yang berdiri sendiri di awal baris meninggalkan baris yang mulai
     * dengan spasi.
     */
    public static function polos(string $pesan): string
    {
        $polos = (string) preg_replace('/\[\[E:[0-9A-F]+\]\] ?/', '', $pesan);

        return trim((string) preg_replace('/[ \t]+$/m', '', $polos));
    }
}
