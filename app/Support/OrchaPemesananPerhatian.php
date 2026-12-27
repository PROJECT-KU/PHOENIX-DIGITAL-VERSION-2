<?php

namespace App\Support;

/**
 * Tiga daftar pesanan Orcha dalam satu hitungan.
 *
 * Pendaftaran Trip, Sewa Kendaraan, dan Bukti Pembayaran kini satu fitur
 * bertab. Angkanya dipakai di DUA tempat — penanda di bilah samping dan
 * penanda di tiap tab — dan aritmatika yang menyatukannya tinggal di
 * PerhatianBertab, dipakai bersama dua menu bertab lainnya.
 */
class OrchaPemesananPerhatian extends PerhatianBertab
{
    /** @return array<string, array{jumlah: int|null, judul: string}> */
    public static function perTab(): array
    {
        $trip = OrchaPendaftaranPerhatian::ambil();
        $sewa = OrchaSewaPerhatian::ambil();
        $bukti = OrchaMenungguDicek::jumlah();

        return [
            'admin.orcha.pendaftaran' => [
                'jumlah' => $trip['baru'] + $trip['dihubungi'] + $trip['telat_lunas'],
                'judul' => self::rangkai([
                    [$trip['baru'], 'pendaftaran baru'],
                    [$trip['dihubungi'], 'sudah dihubungi, belum bayar'],
                    [$trip['telat_lunas'], 'lewat tenggat pelunasan'],
                ]),
            ],
            'admin.orcha.penyewaan' => [
                'jumlah' => $sewa['baru'] + $sewa['telat'] + $sewa['denda'],
                'judul' => self::rangkai([
                    [$sewa['baru'], 'pemesanan baru'],
                    [$sewa['telat'], 'unit belum kembali, lewat tenggat'],
                    [$sewa['denda'], 'denda belum ditetapkan'],
                ]),
            ],
            'admin.orcha.pembayaran' => [
                'jumlah' => $bukti,
                'judul' => self::rangkai([
                    [$bukti, 'bukti transfer menunggu dicek'],
                ]),
            ],
        ];
    }
}
