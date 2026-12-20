<?php

use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

require_once __DIR__.'/../Fikstur/sewa-vendor.php';

/**
 * Daftar "vendor yang sudah ditanya" di layar detail sewa.
 *
 * Cacat yang dijawabnya nyata dan berulang: layar hanya memperlihatkan vendor
 * yang AKHIRNYA dipakai, jadi tiga vendor yang ditelepon dan menolak lebih
 * dulu tidak terekam di mana pun — dan admin kedua menelepon ulang vendor yang
 * kemarin sudah bilang tidak punya unit.
 */
function pvKomponen(array $sewa = [], array $vendor = []): \Livewire\Features\SupportTesting\Testable
{
    Http::fake([
        '*/vendor*' => Http::response(['data' => $vendor, 'meta' => []]),
        '*/penyewaan*' => Http::response(['data' => jvSewa($sewa)]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    return Livewire::actingAs(jvAdmin())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5]);
}

/** Satu baris penawaran sebagaimana dikirim Orcha. */
function pvBaris(array $ubah = []): array
{
    return array_merge([
        'id' => 1, 'vendor_id' => 9, 'vendor' => 'CV Satu',
        'jawaban' => 'bisa', 'jawaban_label' => 'Bisa',
        'harga' => 500000, 'catatan' => null,
        'ditanya_pada' => '2026-08-26T09:00:00+07:00',
        'dijawab_pada' => '2026-08-26T10:00:00+07:00',
    ], $ubah);
}

test('vendor yang sudah ditanya terbit berikut jawaban dan harganya', function () {
    $isi = pvKomponen(['penawaran' => [
        pvBaris(['vendor' => 'CV Satu', 'jawaban' => 'bisa', 'jawaban_label' => 'Bisa', 'harga' => 500000]),
        pvBaris(['id' => 2, 'vendor_id' => 10, 'vendor' => 'CV Dua', 'jawaban' => 'tidak',
            'jawaban_label' => 'Tidak bisa', 'harga' => null, 'catatan' => 'Unitnya dipakai']),
    ], 'penawaran_menunggu' => 0])->html();

    expect($isi)->toContain('Vendor yang sudah ditanya')
        ->toContain('CV Satu')
        ->toContain('Rp 500.000')
        ->toContain('CV Dua')
        ->toContain('Unitnya dipakai')
        // Warna jawabannya ikut kosakata status pesanan, bukan palet kedua.
        ->toContain('sw-lencana-jawab is-bisa')
        ->toContain('sw-lencana-jawab is-tidak');
});

test('harga yang belum disebut dikatakan begitu, bukan Rp 0', function () {
    /*
     | "Rp 0" di sini akan ditekan admin lewat "Pakai ini" lalu tersimpan
     | sebagai modal — dan untungnya terbaca sebesar SELURUH harga sewa.
     | Vendor yang menjawab "bisa" tanpa menyebut harga itu keadaan biasa.
     */
    $isi = pvKomponen(['penawaran' => [pvBaris(['harga' => null])]])->html();

    /*
     | Diperiksa pada span harganya sendiri, bukan seluruh halaman: bentuk
     | longgar `not->toContain('Rp 0<')` merah untuk alasan yang bukan yang
     | diujinya — medan denda di kartu lain memang menampilkan Rp 0, dan itu
     | benar di sana.
     */
    expect($isi)->toContain('harga belum disebut')
        ->not->toMatch('/class="sw-tanya-harga">\s*Rp 0\s*</');
});

test('berapa yang belum membalas disebut di kepalanya', function () {
    // Satu-satunya jawaban yang menuntut tindakan — vendor yang belum
    // membalas tidak akan membalas sendiri.
    $isi = pvKomponen([
        'penawaran' => [pvBaris(['jawaban' => 'menunggu', 'jawaban_label' => 'Belum menjawab', 'harga' => null])],
        'penawaran_menunggu' => 1,
    ])->html();

    expect($isi)->toContain('1 belum membalas');
});

test('belum ada yang ditanya pun menjelaskan gunanya, bukan diam', function () {
    // Keadaan kosong yang tidak menjelaskan apa-apa terbaca sebagai fitur
    // yang rusak, dan fitur ini justru paling berguna sebelum ada isinya.
    $isi = pvKomponen(['penawaran' => [], 'penawaran_menunggu' => 0])->html();

    expect($isi)->toContain('Belum ada satu pun yang dicatat')
        ->toContain('tidak menelepon ulang vendor yang sudah menolak');
});

test('unit milik sendiri tidak punya daftar penawaran sama sekali', function () {
    // Unit sendiri tidak perlu dicarikan ke siapa pun. Daftar kosong di situ
    // akan terus menagih admin menanyakan sesuatu yang tidak perlu ditanya.
    $isi = pvKomponen(['milik_sendiri' => true, 'penawaran' => [], 'penawaran_menunggu' => 0])->html();

    expect($isi)->not->toContain('Vendor yang sudah ditanya');
});

test('mencatat jawaban mengirim POST, dan harga kosong dikirim null', function () {
    pvKomponen()
        ->call('bukaBorangTanya')
        ->set('tanyaVendorId', '9')
        ->set('tanyaJawaban', 'bisa')
        ->set('tanyaHarga', '')
        ->call('simpanTanya');

    Http::assertSent(function ($r) {
        if (! str_contains($r->url(), '/penawaran') || $r->method() !== 'POST') {
            return false;
        }

        // null, bukan 0: nol berarti unitnya gratis.
        return $r->data()['vendor_id'] === 9
            && $r->data()['jawaban'] === 'bisa'
            && array_key_exists('harga', $r->data())
            && $r->data()['harga'] === null;
    });
});

test('harga berpemisah titik dikirim sebagai angka bulat', function () {
    // Medannya diketik "500.000" oleh pemformat rupiah. Terkirim apa adanya,
    // Orcha menolaknya sebagai bukan angka dan jawabannya hilang.
    pvKomponen()
        ->call('bukaBorangTanya')
        ->set('tanyaVendorId', '9')
        ->set('tanyaHarga', '500.000')
        ->call('simpanTanya');

    Http::assertSent(fn ($r) => str_contains($r->url(), '/penawaran')
        && $r->method() === 'POST'
        && $r->data()['harga'] === 500000);
});

test('tanpa vendor terpilih, tidak ada apa pun yang dikirim', function () {
    // Muatan Livewire bisa dikirim tanpa pernah melewati borangnya.
    pvKomponen()
        ->call('bukaBorangTanya')
        ->set('tanyaVendorId', '')
        ->call('simpanTanya');

    Http::assertNotSent(fn ($r) => str_contains($r->url(), '/penawaran'));
});

test('ubah jawaban membuka borang yang sudah terisi jawaban sebelumnya', function () {
    /*
     | Borangnya satu, dipakai menanya DAN mengubah. Dua borang terpisah akan
     | bercabang: yang satu mengirim harga mentah, yang lain sudah dibersihkan.
     */
    pvKomponen(['penawaran' => [pvBaris(['harga' => 450000, 'catatan' => 'tanpa sopir'])]])
        ->call('bukaBorangTanya', 9)
        ->assertSet('tanyaVendorId', '9')
        ->assertSet('tanyaJawaban', 'bisa')
        ->assertSet('tanyaHarga', '450.000')
        ->assertSet('tanyaCatatan', 'tanpa sopir');
});

test('pakai penawaran mengisi borang vendor, TIDAK menyimpan', function () {
    /*
     | Penawaran adalah proses mencari; memasang vendor begitu tombol ditekan
     | menghapus langkah di mana admin masih bisa berubah pikiran.
     */
    pvKomponen(['penawaran' => [pvBaris(['vendor_id' => 9, 'harga' => 500000])]])
        ->call('pakaiPenawaran', 9)
        ->assertSet('vendorId', '9')
        ->assertSet('modal', '500.000')
        ->assertSet('borangVendor', true);

    Http::assertNotSent(fn ($r) => $r->method() === 'PATCH');
});

test('penawaran tanpa harga tidak mengosongkan modal yang sudah tercatat', function () {
    /*
     | Yang diminta tombolnya adalah memakai penawaran ini — dan penawaran
     | tanpa harga tidak punya angka untuk dipakai. Mengosongkan modal yang
     | sudah dicatat berarti menghapus angka yang benar karena menekan tombol
     | yang tidak punya angka.
     */
    pvKomponen([
        'modal' => 700000,
        'penawaran' => [pvBaris(['harga' => null])],
    ])
        ->call('pakaiPenawaran', 9)
        ->assertSet('vendorId', '9')
        ->assertSet('modal', '700.000');
});

test('hapus catatan memakai konfirmasi seragam dan menyebut vendornya', function () {
    /*
     | Dialog yang tidak menyebut namanya membuat orang menekan "Ya" untuk
     | baris yang salah. Dan ia BUKAN pengamannya — wewenangnya diperiksa di
     | Orcha, uji keamanannya memanggil endpoint-nya langsung.
     */
    $isi = pvKomponen(['penawaran' => [pvBaris(['vendor' => 'CV Satu'])]])->html();

    expect($isi)->toContain('pcek-konfirmasi')
        ->toContain('data-action="hapusTanya"')
        ->toContain('Hapus catatan CV Satu?')
        // Akibatnya disebut apa adanya: pesanannya tidak ikut berubah.
        ->toContain('Pesanan dan vendor yang terpasang tidak ikut berubah');
});

test('hapus mengirim DELETE ke penawaran itu', function () {
    pvKomponen(['penawaran' => [pvBaris(['id' => 42])]])
        ->call('hapusTanya', 42);

    Http::assertSent(fn ($r) => str_contains($r->url(), '/penawaran/42')
        && $r->method() === 'DELETE');
});
