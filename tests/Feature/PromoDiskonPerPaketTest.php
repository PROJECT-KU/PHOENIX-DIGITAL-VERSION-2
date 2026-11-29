<?php

use App\Models\Product;
use App\Models\ProductBundlings;
use App\Models\Promo;
use App\Services\PromoService;
use App\Support\HargaPaket;

/*
 | SATU promo, beberapa paket, potongan berbeda-beda.
 |
 | Sebelum ini nilai diskon hanya ada di tingkat promo, jadi admin yang ingin
 | satu "Gebyar 12.12" memotong Rp 30.000 pada satu paket dan Rp 3.900 pada
 | paket lain terpaksa membuat TIGA promo bernama sama — dan pita flash sale
 | di beranda hanya menampilkan satu, sehingga dua di antaranya tidak pernah
 | terlihat pengunjung.
 |
 | Yang paling dijaga di sini: angka yang DIPAJANG sama dengan angka yang
 | DITAGIH. Keduanya dihitung di tempat berbeda — HargaPaket untuk kartu dan
 | halaman paket, PromoService untuk keranjang — dan selisih di antaranya
 | berarti pembeli melihat satu harga lalu membayar harga lain.
 |
 | Penolong diawali "dpp" (Diskon Per Paket): Pest menaruh fungsi penolong di
 | ruang nama GLOBAL, dan nama polos bertabrakan dengan berkas uji lain —
 | fatal error yang hanya muncul saat seluruh rangkaian dijalankan.
 */

function dppPromo(array $ubah = []): Promo
{
    return Promo::create(array_merge([
        'nama_promo' => 'Gebyar 12.12',
        'tipe_promo' => 'flash_sale',
        'tipe_diskon' => 'nominal',
        'diskon_member_nominal' => 10000,
        'diskon_non_member_nominal' => 10000,
        'is_active' => true,
        'mulai_promo' => now()->subDay(),
        'selesai_promo' => now()->addDay(),
        'prioritas' => 50,
    ], $ubah));
}

function dppPaket(string $nama, string $awal, string $bundling): ProductBundlings
{
    $produk = Product::create(['nama_akun' => 'Produk '.$nama, 'harga_perbulan' => 20000]);

    return ProductBundlings::create([
        'nama_paket' => $nama,
        'harga_awal' => $awal,
        'harga_bundling' => $bundling,
        'status' => 'active',
        'product_1' => $produk->id,
        'durations' => ['product_1' => ['value' => 1, 'type' => 'bulan']],
    ]);
}

function dppKeranjangPaket(ProductBundlings $paket): array
{
    return [[
        'product_id' => $paket->id,
        'product_name' => $paket->nama_paket,
        'type' => 'bundling',
        'harga_awal' => (int) preg_replace('/[^0-9]/', '', (string) $paket->harga_awal),
        'price' => HargaPaket::dasarKeranjang($paket),
        'quantity' => 1,
        'subtotal' => HargaPaket::dasarKeranjang($paket),
    ]];
}

/*
 | HargaPaket memegang peta promo di properti statis — dimuat sekali per
 | permintaan. Satu proses uji melayani banyak "permintaan", jadi petanya
 | harus dibuang setiap kali datanya berubah, kalau tidak uji kedua membaca
 | daftar promo milik uji pertama.
 */
function bersihkanPetaHargaPaket(): void
{
    HargaPaket::lupakan();
}

beforeEach(fn () => HargaPaket::lupakan());

test('satu promo memberi potongan berbeda untuk tiap paket', function () {
    $promo = dppPromo();

    $a = dppPaket('Paket Scopus Premium', 'Rp 100.000', 'Rp 95.000');
    $b = dppPaket('Paket Cek Plagiasi', 'Rp 50.000', 'Rp 48.000');

    $promo->bundlings()->sync([
        $a->id => ['tipe_diskon' => 'nominal', 'diskon_member' => 30000, 'diskon_non_member' => 30000],
        $b->id => ['tipe_diskon' => 'nominal', 'diskon_member' => 3900, 'diskon_non_member' => 3900],
    ]);

    bersihkanPetaHargaPaket();

    expect(HargaPaket::untuk($a->fresh())['potongan'])->toBe(30000);
    expect(HargaPaket::untuk($b->fresh())['potongan'])->toBe(3900);
});

/*
 | Paket tanpa nilai khusus IKUT nilai promonya.
 |
 | Ini yang membuat seluruh promo lama tetap berperilaku sama: tidak satu pun
 | dari mereka punya nilai per paket, dan kalau kosong diartikan "nol" maka
 | setiap promo paket yang sudah berjalan mendadak berhenti memberi potongan.
 */
test('paket tanpa nilai khusus mengikuti nilai diskon promonya', function () {
    $promo = dppPromo(['diskon_member_nominal' => 12000, 'diskon_non_member_nominal' => 12000]);

    $a = dppPaket('Paket Ikut Promo', 'Rp 100.000', 'Rp 95.000');

    $promo->bundlings()->sync([$a->id]);

    bersihkanPetaHargaPaket();

    expect(HargaPaket::untuk($a->fresh())['potongan'])->toBe(12000);
});

/*
 | Yang DIPAJANG harus sama dengan yang DITAGIH.
 |
 | Dua perhitungan yang berbeda tempat: kartu etalase lewat HargaPaket,
 | keranjang lewat PromoService. Selisih di antaranya adalah jenis cacat yang
 | paling mahal — pembeli melihat Rp 70.000, membayar Rp 90.000, dan yang
 | menemukannya pembeli.
 */
test('potongan di etalase sama persis dengan yang dihitung keranjang', function () {
    $promo = dppPromo();

    $a = dppPaket('Paket Scopus Premium', 'Rp 100.000', 'Rp 95.000');
    $b = dppPaket('Paket Cek Plagiasi', 'Rp 50.000', 'Rp 48.000');

    $promo->bundlings()->sync([
        $a->id => ['tipe_diskon' => 'nominal', 'diskon_member' => 30000, 'diskon_non_member' => 30000],
        $b->id => ['tipe_diskon' => 'nominal', 'diskon_member' => 3900, 'diskon_non_member' => 3900],
    ]);

    bersihkanPetaHargaPaket();

    foreach ([$a, $b] as $paket) {
        $paket = $paket->fresh();
        $etalase = HargaPaket::untuk($paket);

        $hasil = app(PromoService::class)->calculateDiscount(dppKeranjangPaket($paket), null);

        expect((int) $hasil['total_discount'])
            ->toBe($etalase['potongan'], "Potongan {$paket->nama_paket} berbeda antara etalase dan keranjang");
    }
});

test('nilai persen per paket dihitung dari harga awal paket itu', function () {
    $promo = dppPromo();

    $a = dppPaket('Paket Persen', 'Rp 200.000', 'Rp 180.000');

    $promo->bundlings()->sync([
        $a->id => ['tipe_diskon' => 'persen', 'diskon_member' => 25, 'diskon_non_member' => 25],
    ]);

    bersihkanPetaHargaPaket();

    // 25% dari harga AWAL 200.000 = 50.000
    expect(HargaPaket::untuk($a->fresh())['potongan'])->toBe(50000);
});

/*
 | Satu sisi kosong jatuh ke sisi satunya, BUKAN ke nol.
 |
 | Admin yang hanya mengisi kolom non-member pasti bermaksud memberi
 | potongan itu kepada semua orang. Nol untuk member berarti member justru
 | membayar lebih mahal daripada bukan member — kebalikan dari maksudnya,
 | dan tidak ada galat yang menandainya.
 */
test('nilai member yang kosong mengikuti nilai non-member', function () {
    $promo = dppPromo();

    $a = dppPaket('Paket Sebelah', 'Rp 100.000', 'Rp 95.000');

    $promo->bundlings()->sync([
        $a->id => ['tipe_diskon' => 'nominal', 'diskon_member' => null, 'diskon_non_member' => 7000],
    ]);

    $promo->load('bundlings');

    expect($promo->diskonUntukPaket($a->id, true))->toBe(['tipe' => 'nominal', 'nilai' => 7000.0, 'khusus' => true]);
    expect($promo->diskonUntukPaket($a->id, false))->toBe(['tipe' => 'nominal', 'nilai' => 7000.0, 'khusus' => true]);
});

test('kepala promo menyebut potongan TERBESAR di antara paketnya', function () {
    $promo = dppPromo(['diskon_member_nominal' => 0, 'diskon_non_member_nominal' => 0]);

    $a = dppPaket('Paket Besar', 'Rp 100.000', 'Rp 95.000');
    $b = dppPaket('Paket Kecil', 'Rp 50.000', 'Rp 48.000');

    $promo->bundlings()->sync([
        $a->id => ['tipe_diskon' => 'nominal', 'diskon_member' => 30000, 'diskon_non_member' => 30000],
        $b->id => ['tipe_diskon' => 'nominal', 'diskon_member' => 3900, 'diskon_non_member' => 3900],
    ]);

    $komponen = new \App\Livewire\Components\FlashSaletimer;
    $komponen->flashSale = $promo->fresh()->load('bundlings');

    $terbaik = $komponen->getBestDiscount();

    expect($terbaik)->not->toBeNull();
    expect($terbaik['value'])->toBe(30000.0);
    expect($terbaik['isNominal'])->toBeTrue();
});

/*
 | Tiga paket dalam satu keranjang mendapat potongannya MASING-MASING.
 |
 | Diskon nominal milik promo adalah jatah satu keranjang — "potong Rp
 | 50.000" tidak boleh berlipat sebanyak itemnya. Nilai PER PAKET tidak ikut
 | aturan itu: angkanya melekat pada paketnya. Kalau ketiganya dipaksa
 | berbagi satu jatah, pembeli yang mengambil tiga paket hanya mendapat
 | potongan terbesar dari salah satunya — dan yang ditagih tidak lagi sama
 | dengan yang tertulis di tiap kartu.
 */
test('tiga paket dalam satu keranjang mendapat potongannya masing-masing', function () {
    $promo = dppPromo();

    $a = dppPaket('Paket A', 'Rp 100.000', 'Rp 95.000');
    $b = dppPaket('Paket B', 'Rp 50.000', 'Rp 48.000');
    $c = dppPaket('Paket C', 'Rp 80.000', 'Rp 75.000');

    $promo->bundlings()->sync([
        $a->id => ['tipe_diskon' => 'nominal', 'diskon_member' => 30000, 'diskon_non_member' => 30000],
        $b->id => ['tipe_diskon' => 'nominal', 'diskon_member' => 3900, 'diskon_non_member' => 3900],
        $c->id => ['tipe_diskon' => 'nominal', 'diskon_member' => 25000, 'diskon_non_member' => 25000],
    ]);

    HargaPaket::lupakan();

    $keranjang = array_merge(
        dppKeranjangPaket($a->fresh()),
        dppKeranjangPaket($b->fresh()),
        dppKeranjangPaket($c->fresh()),
    );

    $hasil = app(PromoService::class)->calculateDiscount($keranjang, null);

    expect((int) $hasil['total_discount'])->toBe(30000 + 3900 + 25000);
});

/*
 | Sebaliknya: nilai milik PROMO tetap satu jatah untuk satu keranjang.
 |
 | Aturan lama ini harus tetap berlaku, kalau tidak perbaikan di atas justru
 | menghidupkan kembali bug yang dulu membuat potongan nominal berlipat.
 */
test('nilai nominal milik promo tetap satu jatah untuk satu keranjang', function () {
    $promo = dppPromo(['diskon_member_nominal' => 10000, 'diskon_non_member_nominal' => 10000]);

    $a = dppPaket('Paket Ikut A', 'Rp 100.000', 'Rp 95.000');
    $b = dppPaket('Paket Ikut B', 'Rp 90.000', 'Rp 85.000');

    // Tanpa nilai khusus: keduanya ikut nilai promo.
    $promo->bundlings()->sync([$a->id, $b->id]);

    HargaPaket::lupakan();

    $keranjang = array_merge(
        dppKeranjangPaket($a->fresh()),
        dppKeranjangPaket($b->fresh()),
    );

    $hasil = app(PromoService::class)->calculateDiscount($keranjang, null);

    expect((int) $hasil['total_discount'])->toBe(10000);
});
