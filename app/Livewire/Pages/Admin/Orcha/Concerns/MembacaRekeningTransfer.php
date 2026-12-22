<?php

namespace App\Livewire\Pages\Admin\Orcha\Concerns;

/**
 * Rekening transfer perusahaan, dibaca dari Orcha.
 *
 * Dipakai dua layar: "Catat Sewa" menjawab "bayarnya ke mana" sesaat setelah
 * pesanan tersimpan, halaman rincian menjawab pertanyaan yang sama berhari-
 * hari kemudian. Keduanya membacakan nomor yang SAMA lewat telepon, jadi
 * keduanya harus membacanya dari satu tempat — dua salinan nomor rekening
 * adalah dua nomor yang bisa berbeda, dan yang membacakannya tidak punya cara
 * tahu mana yang benar.
 *
 * @property-read \App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha $this
 */
trait MembacaRekeningTransfer
{
    /**
     * TIDAK diketik di lemon; angkanya milik Orcha.
     *
     * Larik KOSONG saat nomornya belum disetel di sana, dan pemanggilnya
     * wajib menanganinya: jalur transfer yang tergambar tanpa nomor adalah
     * jalur yang admin tawarkan lalu tidak bisa ia selesaikan.
     *
     * @return array<string, string>
     */
    public function rekeningTransfer(): array
    {
        $pembayaran = $this->rujukan('pembayaran');
        $rekening = $pembayaran['rekening_admin'] ?? [];

        if (empty($rekening['nomor'])) {
            return [];
        }

        return [
            'bank' => (string) ($rekening['bank'] ?? 'Bank'),
            'nomor' => (string) $rekening['nomor'],
            /*
             | Nama penerima DITURUNKAN dari nama yang sudah dipakai kwitansi
             | dan surel tagihan — di rekening_admin ia sengaja null. Satu
             | nama untuk satu rekening; dua tempat yang menyebutnya adalah
             | dua tempat yang bisa berbeda.
             */
            'atas_nama' => (string) ($rekening['atas_nama']
                ?: ($pembayaran['atas_nama'] ?? 'PT ASTHANA CIPTA MANDIRI')),
        ];
    }
}
