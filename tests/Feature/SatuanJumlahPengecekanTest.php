<?php

use App\Models\Product;
use App\Models\ProductBundlings;
use App\Support\SatuanDurasi;

/*
 | Kartu paket tidak boleh berbunyi "1 Bulan" untuk layanan pengecekan.
 |
 | Slot produk JASA di form bundling menyimpan satuan 'bulan' — dipaksa begitu
 | justru karena satuannya tidak berpengaruh pada kuota (yang dihitung
 | Order::kuotaDasarPerJenis() adalah duration_value x quantity). Selama
 | satuan itu hanya tersimpan, tidak ada yang salah. Yang salah adalah
 | MENCETAKNYA: paket "Cek Plagiasi Turnitin" di /bundling/product tampil
 | "1 Bulan", dan pembeli membacanya sebagai layanan sebulan padahal yang
 | dijual satu kali pengecekan. Tidak ada galat untuk salah paham ini —
 | pesanannya jadi, dan yang menemukannya pelanggan saat kuotanya habis
 | setelah satu kali cek.
 |
 | Form admin sudah menyebutnya "Jumlah pengecekan" sejak 27 Nov 2026; uji ini
 | menjaga halaman pelanggan memakai kata yang sama.
 */

function sjpProdukJasa(array $ubah = []): Product
{
    return Product::create(array_merge([
        'nama_akun' => 'Cek Plagiasi Turnitin',
        'butuh_file' => 1,
        'pakai_exclude' => 1,
        'jasa_mode' => 'paket',
    ], $ubah));
}

function sjpPaket(Product $produk, string $tipe = 'bulan', int $nilai = 1): ProductBundlings
{
    return ProductBundlings::create([
        'nama_paket' => 'Paket '.$produk->nama_akun,
        'harga_awal' => 'Rp 100.000',
        'harga_bundling' => 'Rp 80.000',
        'status' => 'active',
        'product_1' => $produk->id,
        'durations' => ['product_1' => ['value' => $nilai, 'type' => $tipe]],
    ]);
}

test('kartu paket menyebut jumlah pengecekan, bukan bulan', function () {
    $paket = sjpPaket(sjpProdukJasa(), 'bulan', 1);

    $kartu = App\Support\KartuPaket::data($paket->fresh(['product1']));

    expect($kartu['isi'][0]['durasi'])->toBe('1 pengecekan');
});

test('satuan apa pun yang tersimpan di slot jasa tetap dibaca sebagai pengecekan', function () {
    /*
     | Paket lama bisa menyimpan 'tahun': satuan itu baru dipaksa 'bulan' pada
     | penyimpanan BERIKUTNYA, jadi data yang sudah ada belum ikut berubah.
     | Kartunya tidak boleh menunggu paketnya disentuh admin dulu.
     */
    $paket = sjpPaket(sjpProdukJasa(), 'tahun', 3);

    $kartu = App\Support\KartuPaket::data($paket->fresh(['product1']));

    expect($kartu['isi'][0]['durasi'])->toBe('3 pengecekan');
});

test('produk akun tetap memakai satuan waktunya', function () {
    /*
     | Penjaga arah sebaliknya: akun premium MEMANG dijual per bulan, dan
     | menyeragamkan semuanya jadi "pengecekan" merusak kartu yang sudah benar.
     */
    $akun = Product::create(['nama_akun' => 'Scopus Lisensi', 'harga_perbulan' => 30000]);

    $paket = sjpPaket($akun, 'bulan', 6);

    $kartu = App\Support\KartuPaket::data($paket->fresh(['product1']));

    expect($kartu['isi'][0]['durasi'])->toBe('6 Bulan');
});

test('satuan jasa yang punya arti sendiri tidak diseragamkan', function () {
    /*
     | 'halaman' dan 'kredit' adalah angka nyata milik pelanggan — banyaknya
     | halaman yang dikerjakan dan saldo — bukan satuan waktu yang kebetulan
     | tersimpan. Menyebutnya "pengecekan" justru menghapus keterangan yang
     | benar.
     */
    $jasa = sjpProdukJasa(['nama_akun' => 'Parafrase', 'jasa_mode' => 'halaman']);

    expect(SatuanDurasi::label($jasa, 'halaman'))->toBe('Halaman')
        ->and(SatuanDurasi::label($jasa, 'kredit'))->toBe('Kredit');
});

test('satuan "kali" produk jasa ikut disebut pengecekan', function () {
    /*
     | Pembelian jasa satuan menyimpan durasi_type 'kali' (lihat pilihan
     | "1 Kali / 3 Kali / 5 Kali" di halaman produk). Keranjang sudah
     | menyebutnya "pengecekan"; riwayat pesanan tidak boleh menyebutnya
     | "3 Kali" untuk barang yang sama.
     */
    $jasa = sjpProdukJasa();

    expect(SatuanDurasi::label($jasa, 'kali'))->toBe('pengecekan');
});

test('baris tanpa produk dicetak seadanya, tanpa menebak', function () {
    /*
     | Produk yang sudah dihapus dari katalog meninggalkan baris pesanan tanpa
     | relasi. Menebak "pengecekan" di situ bisa salah; satuan tersimpannya
     | tetap keterangan terbaik yang ada.
     */
    expect(SatuanDurasi::label(null, 'bulan'))->toBe('Bulan')
        ->and(SatuanDurasi::label(null, null))->toBe('Bulan');
});

test('riwayat pesanan memakai satuan yang sama dengan kartu paket', function () {
    /*
     | Dua halaman yang membaca baris yang sama harus menyebutnya sama. Kalau
     | kartunya bilang "1 pengecekan" dan riwayatnya bilang "1 Bulan",
     | pelanggan punya dua keterangan berbeda soal satu barang yang sudah
     | dibayar — dan yang kedua dibacanya setelah uangnya masuk.
     */
    $html = file_get_contents(resource_path('views/livewire/pages/public/shop-page/order-history.blade.php'));

    expect(str_contains($html, 'SatuanDurasi::label($prodItem, $item->duration_type)'))
        ->toBeTrue('Riwayat pesanan masih mencetak satuan tersimpan apa adanya.');
    expect(str_contains($html, 'ucfirst($item->duration_type)'))
        ->toBeFalse('Masih ada satuan mentah yang tercetak di riwayat pesanan.');
});
