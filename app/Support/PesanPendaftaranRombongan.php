<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Kabar WhatsApp untuk rombongan yang BARU tercatat.
 *
 * Disusun di sini, bukan di dalam @php kartu hasilnya. Alasan yang sama
 * dengan PesanTautanBayar, dan sudah terbukti di layar ini sendiri: pesan
 * yang diketik di Blade tidak pernah ikut diuji, tidak pernah ikut dibaca
 * ulang, dan menyimpang dari pesan layar lain tanpa ada yang memutuskannya.
 *
 * Yang dibawa pesannya, masing-masing dengan sebabnya:
 *
 * - NAMA PAKET, TANGGAL BERANGKAT, JUMLAH PESERTA. Konfirmasi yang tidak
 *   menyebut isinya tidak bisa diperiksa penerimanya. Jumlah peserta adalah
 *   angka yang paling sering salah ketik di layar ini — ia menentukan tagihan
 *   dan kursi bus sekaligus — dan pesan ini satu-satunya kesempatan pelanggan
 *   menangkapnya sebelum uang berpindah.
 * - TAUTAN RIWAYAT KESEHATAN di barisnya sendiri. Tanda baca yang menempel di
 *   ujung URL ikut termakan WhatsApp dan menghasilkan halaman yang tidak
 *   ditemukan.
 *
 * Yang SENGAJA tidak dibawa: nominal dan cara membayar. Keduanya sudah punya
 * pesannya sendiri di layar yang sama (pesanTransfer dan panel tautan bayar).
 * Pesan WhatsApp yang panjang dibaca sepintas, dan yang hilang saat dibaca
 * sepintas justru angka yang harus dibayar persis.
 */
final class PesanPendaftaranRombongan
{
    public static function susun(array $hasil, ?string $tanggalBerangkat = null): string
    {
        $paket = trim((string) (data_get($hasil, 'paket.nama') ?: ''));
        $kode = trim((string) ($hasil['kode'] ?? ''));
        $tautan = trim((string) ($hasil['tautan_kesehatan'] ?? ''));
        $peserta = (int) ($hasil['jumlah_peserta'] ?? 0);

        $pesan = KabarWa::salam(
            $hasil['nama'] ?? null,
            'Terima kasih sudah mendaftar '.($paket !== '' ? '*'.$paket.'*' : 'perjalanan')
                .' bersama Orcha Journey.',
            $kode !== '' ? 'Kode pendaftaran Anda: *'.$kode.'*' : null,
        );

        $rincian = [];

        if (($berangkat = self::tanggal($tanggalBerangkat)) !== null) {
            $rincian[] = KabarWa::e('1F5D3').'Keberangkatan: *'.$berangkat.'*';
        }

        if ($peserta > 0) {
            $rincian[] = KabarWa::e('1F465').'Jumlah peserta: *'.$peserta.' orang*';
        }

        if ($rincian !== []) {
            /*
             | Diminta diperiksa, bukan sekadar diberitahukan. Pelanggan yang
             | cuma "diberi tahu" membaca sepintas; yang diminta memeriksa
             | membalas kalau angkanya meleset — dan satu balasan hari ini
             | jauh lebih murah daripada kursi bus yang kurang satu.
             */
            $pesan .= "\n\n".implode("\n", $rincian)
                ."\n\nMohon dicek dulu ya, kalau ada yang keliru tinggal balas pesan ini.";
        }

        if ($tautan !== '') {
            $pesan .= "\n\n".KabarWa::e('1F4CB')."*Langkah berikutnya*\n"
                ."Setiap peserta mohon mengisi riwayat kesehatan lewat tautan berikut:\n"
                .$tautan."\n\n"
                .'Yang perlu dilengkapi: golongan darah, alergi, dan kontak darurat. '
                .'Datanya dipakai tim lapangan bila terjadi sesuatu di perjalanan, '
                .'jadi kami butuhkan sebelum hari keberangkatan.';
        }

        return $pesan.KabarWa::penutup();
    }

    /** Versi tanpa penanda emoji — untuk href cadangan dan pratayang awal. */
    public static function polos(array $hasil, ?string $tanggalBerangkat = null): string
    {
        return KabarWa::polos(self::susun($hasil, $tanggalBerangkat));
    }

    /**
     * Tanggal berangkat dalam bahasa Indonesia, atau null.
     *
     * locale('id') disebut TEGAS. translatedFormat mewarisi locale aplikasi,
     * dan locale lemon 'en' — sudah terjadi sekali di PesanTautanBayar:
     * "25 December 2026" di tengah pesan yang seluruh kalimat lainnya bahasa
     * Indonesia, dan yang membacanya pelanggan.
     */
    private static function tanggal(mixed $iso): ?string
    {
        if (blank($iso)) {
            return null;
        }

        try {
            return Carbon::parse($iso)->locale('id')->translatedFormat('l, j F Y');
        } catch (\Throwable) {
            return null;
        }
    }
}
