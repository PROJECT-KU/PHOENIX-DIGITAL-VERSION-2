<?php

namespace App\Livewire\Pages\Admin\Orcha\Concerns;

/**
 * Membaca nomor telepon dari kontak yang ditulis bebas.
 *
 * Ditarik keluar dari MenyuntingVendor saat daftar vendor SEWA lahir sebagai
 * fitur tersendiri (22 Des 2026). Keduanya menyimpan kontak dalam bentuk yang
 * sama — "0812-1111-2222 (Pak Budi)" — dan keduanya menawarkan tombol
 * WhatsApp dari nomor itu.
 *
 * Menyalinnya akan membuat dua layar membaca nomor dengan dua pola yang
 * berselisih belakangan, dan yang berselisih di sini bukan tampilan melainkan
 * KE NOMOR MANA tombolnya menelepon. Trait ini sengaja tidak tahu apa-apa
 * tentang vendor: isinya tiga fungsi pembaca teks, jadi memakainya di layar
 * sewa bukan menggabungkan kembali dua fitur yang baru saja dipisah.
 */
trait MembacaNomorKontak
{
    /**
     * Nomor yang bisa ditelepon, diambil dari kontak yang ditulis bebas.
     *
     * Kontaknya memang teks bebas — "081234000111 (Pak Budi)" justru bentuk
     * yang paling berguna. Yang diambil deretan angka pertama yang cukup
     * panjang untuk sebuah nomor; kalau tidak ada, tombolnya tidak muncul,
     * bukan muncul lalu menelepon entah ke mana.
     */
    public function nomorDari(?string $kontak): ?string
    {
        if (! preg_match('/\d[\d\s().+-]{6,}/', (string) $kontak, $cocok)) {
            return null;
        }

        $angka = preg_replace('/\D/', '', $cocok[0]);

        return strlen($angka) >= 7 ? $angka : null;
    }

    /** Bentuk 62… untuk WhatsApp; 0 di depan DIGANTI, bukan ditempeli. */
    public function nomorWa(?string $kontak): ?string
    {
        $angka = $this->nomorDari($kontak);

        if ($angka === null) {
            return null;
        }

        return str_starts_with($angka, '0') ? '62'.substr($angka, 1) : $angka;
    }

    /**
     * Nomor yang panjangnya di luar wajar.
     *
     * Bukan penolakan — kontaknya memang teks bebas, dan nomor kantor
     * berbeda panjang dari nomor seluler. Tetapi salah ketik satu digit
     * tetap tersimpan dengan yakin, dan tombol WhatsApp-nya mengarah ke
     * nomor orang lain tanpa satu pun tanda. Jadi ditandai, bukan ditolak.
     */
    public function nomorJanggal(?string $kontak): bool
    {
        $angka = $this->nomorDari($kontak);

        if ($angka === null) {
            return false;
        }

        $panjang = strlen($angka);

        return $panjang < 9 || $panjang > 15;
    }
}
