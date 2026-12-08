<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

require_once __DIR__.'/OrchaLengkapiPesertaTest.php';

/**
 * Open trip tidak dirundingkan — harganya sudah dipajang di website.
 *
 * Orcha sudah lama membekukan harga publik ke pendaftaran yang kotak
 * harganya dibiarkan kosong, tetapi lemon tidak pernah tahu angkanya. Yang
 * terlihat admin cuma tiga kotak uang kosong di kartu "Harga rundingan",
 * dengan "Total tagihan: menunggu harga & jumlah" di bawahnya — kalimat yang
 * dibaca sebagai "isi dulu". Yang diisi lalu angka dari ingatan, dan open
 * trip yang dijual Rp 785.000 di website masuk dengan harga tahun lalu.
 * Tidak ada galat di mana pun; selisihnya ditanggung perusahaan, tiap orang,
 * dan baru terlihat di laporan keuntungan berbulan-bulan kemudian.
 */
function palsukanPaketBerharga(array $ubahPaket = [], array $keberangkatan = []): void
{
    Http::fake([
        '*/rujukan' => Http::response(['data' => [
            'paket_wisata' => [
                array_merge([
                    'id' => 7, 'nama' => 'Open Trip Banyuwangi', 'kategori' => 'open_trip',
                    'tanggal_berangkat' => null,
                    'harga' => 1_300_000, 'harga_modal' => 900_000,
                    'titik_jemput' => [],
                    'keberangkatan' => $keberangkatan,
                ], $ubahPaket),
                [
                    // Private trip: belum berharga, nolnya tersimpan karena
                    // kolomnya tidak boleh kosong.
                    'id' => 9, 'nama' => 'Private Trip Bromo', 'kategori' => 'private_trip',
                    'tanggal_berangkat' => null, 'harga' => 0, 'harga_modal' => null,
                    'titik_jemput' => [], 'keberangkatan' => [],
                ],
            ],
            'status_pendaftaran' => ['baru' => 'Baru'],
            'kategori_paket' => ['open_trip' => 'Open Trip', 'private_trip' => 'Private Trip'],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    cache()->forget('orcha.rujukan');
    cache()->forget('orcha.rab.siap-pendaftaran');
}

/** Dua tanggal: yang satu ikut harga paket, yang lain lebih mahal. */
function duaTanggalBerharga(): array
{
    return [
        ['id' => 1, 'rentang_tanggal' => '20 Januari 2027', 'tanggal_berangkat' => now()->addDays(43)->toDateString(),
            'aktif' => true, 'penuh' => false, 'sisa_kursi' => 10,
            'harga' => 1_300_000, 'harga_modal' => 900_000],
        ['id' => 2, 'rentang_tanggal' => '14 Februari 2027', 'tanggal_berangkat' => now()->addDays(68)->toDateString(),
            'aktif' => true, 'penuh' => false, 'sisa_kursi' => 10,
            'harga' => 1_650_000, 'harga_modal' => 1_050_000],
    ];
}

test('layar menyebut harga publiknya, bukan membiarkan kotaknya kosong', function () {
    palsukanPaketBerharga();

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->html();

    expect($isi)
        ->toContain('Biarkan kosong — harganya sudah ada')
        ->toContain('Rp 1.300.000 per orang')
        // Modalnya ikut disebut: tanpa itu perkiraan untungnya terbaca
        // seolah seluruh tagihan adalah untung.
        ->toContain('Rp 900.000 per orang')
        // Kode uniknya disebut supaya nominal transfer yang "ganjil" tidak
        // dikira salah hitung.
        ->toContain('kode unik');
});

test('harga tanggal menang atas harga paket di layar', function () {
    // Akhir pekan dan musim ramai dijual lebih mahal lewat harga di
    // keberangkatan, dan ITU yang ditagih.
    palsukanPaketBerharga([], duaTanggalBerharga());

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->set('keberangkatanId', '2')
        ->html();

    expect($isi)
        ->toContain('Rp 1.650.000 per orang')
        ->toContain('14 Februari 2027')
        ->not->toContain('Rp 1.300.000 per orang');
});

test('total tagihan terhitung dari harga publik tanpa diketik', function () {
    /*
     | Inti keluhannya: "menunggu harga & jumlah" pada rombongan yang
     | harganya sebenarnya sudah pasti. Angka itulah yang dipakai admin
     | menjawab pelanggan di WhatsApp, jadi ketiadaannya berarti ia
     | menghitung sendiri di kepala.
     */
    palsukanPaketBerharga();

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->set('jumlahPeserta', 4);

    expect($uji->instance()->totalTagihan())->toBe(5_200_000);
    expect($uji->html())
        ->toContain('Rp 5.200.000')
        ->toContain('harga publik')
        ->not->toContain('menunggu harga &amp; jumlah');
});

test('pendamping gratis tetap dipotong dari harga publik', function () {
    palsukanPaketBerharga();

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->set('jumlahPeserta', 4)
        ->set('pendampingGratis', 1);

    expect($uji->instance()->totalTagihan())->toBe(3_900_000);
});

test('harga yang diketik tetap menang atas harga publik', function () {
    // Rombongan yang memang dapat harga lain tidak boleh ditimpa kembali ke
    // harga publik — itu akan mengubah tagihan tanpa sepengetahuan siapa pun.
    palsukanPaketBerharga();

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->set('jumlahPeserta', 2)
        ->set('hargaJual', '1.000.000');

    expect($uji->instance()->totalTagihan())->toBe(2_000_000);
    expect($uji->html())->not->toContain('· harga publik');
});

test('perkiraan untung memakai modal paket, bukan nol', function () {
    /*
     | Dengan modal dibaca nol, rombongan empat orang di paket Rp 1.300.000
     | dilaporkan untung Rp 5.200.000 — seluruh omzetnya. Angka itu yang
     | dipakai memutuskan boleh atau tidaknya memberi diskon.
     */
    palsukanPaketBerharga();

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->set('jumlahPeserta', 4);

    // (1.300.000 - 900.000) x 4
    expect($uji->instance()->perkiraanUntung())->toBe(1_600_000);
});

test('paket yang belum berharga tetap meminta harga diketik', function () {
    // Private trip & study tour memang dihitung per rombongan; nol di sana
    // berarti "belum disetel", bukan "gratis".
    palsukanPaketBerharga();

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->set('jumlahPeserta', 4);

    expect($uji->instance()->hargaPublik())->toBeNull()
        ->and($uji->instance()->totalTagihan())->toBe(0);

    expect($uji->html())
        ->toContain('Kosongkan bila memakai harga paket')
        ->not->toContain('Biarkan kosong — harganya sudah ada');
});

test('harga publik tidak ikut terkirim sebagai angka ketikan', function () {
    /*
     | Yang dikirim tetap null saat kotaknya kosong. Mengirimkan angkanya
     | berarti harga rombongan ini dibekukan oleh LEMON — dan harga paket
     | yang naik seminggu kemudian tidak lagi berlaku untuk pendaftaran yang
     | baru dibuat hari ini lewat layar yang kebetulan masih terbuka.
     */
    palsukanPaketBerharga();

    Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '7')
        ->set('nama', 'Bu Rina')
        ->set('whatsapp', '081234567890')
        ->set('jumlahPeserta', 4)
        ->call('simpan')
        ->assertHasNoErrors();

    // Kosong boleh berarti null ATAU tidak ikut terkirim sama sekali:
    // kiriman multipart membuang nilai null diam-diam. Yang dijaga adalah
    // tidak adanya ANGKA, bukan bentuk kosongnya.
    Http::assertSent(function ($r) {
        $angka = $r->data()['harga_jual'] ?? null;

        return $r->method() === 'POST'
            && str_contains($r->url(), '/pendaftaran')
            && ($angka === null || $angka === '');
    });
});
