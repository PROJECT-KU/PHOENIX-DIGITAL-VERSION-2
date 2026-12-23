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

test('layar MENGISI kotaknya dengan harga publik, bukan menyuruh mengosongkannya', function () {
    /*
     | DIBALIK pada 13 Des 2026, dan pembalikan itulah buktinya.
     |
     | Bentuk lamanya menuntut kalimat "Biarkan kosong — harganya sudah ada"
     | beserta tiga placeholder abu-abu, dan itu memang kemajuan dibanding
     | tiga kotak bisu sebelumnya. Tetapi placeholder BUKAN nilai: yang
     | terbaca admin tetap kotak KOSONG dengan contoh di dalamnya, dan dua
     | dari tiga contoh itu dikarang — tidak ada paket, RAB, atau tanggal
     | mana pun yang menyebut 500.000 atau 3.000.000. Pemilik proyek
     | memotretnya dan memintanya diisi sungguhan.
     |
     | Yang dituntut sekarang NILAINYA ada di dalam kotak.
     */
    palsukanPaketBerharga();

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7');

    $uji->assertSet('hargaJual', '1.300.000')
        // Modalnya ikut terisi: tanpa itu perkiraan untungnya terbaca
        // seolah seluruh tagihan adalah untung.
        ->assertSet('hargaModal', '900.000');

    expect($uji->instance()->angkaTerkunci())->toBeTrue();

    expect($uji->html())
        ->toContain('Terisi dari')
        ->toContain('harga paket')
        // Nasihat lama sekarang KELIRU: menurutinya berarti menghapus angka
        // yang baru saja diambil dari paketnya.
        ->not->toContain('Biarkan kosong — harganya sudah ada')
        // Penambahan nominal saat membayar tetap disebut supaya transfer yang
        // "ganjil" tidak dikira salah hitung. Katanya berubah: yang dulu
        // disebut "kode unik tiga angka" sebenarnya random_int(500, 1500) dan
        // DITAMBAHKAN ke pokok, bukan ditempel di belakangnya.
        ->toContain('penanda');
});

test('harga tanggal menang atas harga paket di layar', function () {
    // Akhir pekan dan musim ramai dijual lebih mahal lewat harga di
    // keberangkatan, dan ITU yang ditagih.
    palsukanPaketBerharga([], duaTanggalBerharga());

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->set('keberangkatanId', '2');

    // Kotaknya ikut berganti isi, bukan cuma kalimatnya di layar.
    $uji->assertSet('hargaJual', '1.650.000')
        ->assertSet('hargaModal', '1.050.000');

    $isi = $uji->html();

    expect($isi)
        ->toContain('1.650.000')
        ->toContain('14 Februari 2027');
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
        /*
         | Dari mana angkanya tetap DISEBUT — tanpa itu total yang muncul
         | sendiri terbaca seperti sisa isian sebelumnya.
         |
         | Katanya berubah dari "harga publik" jadi "dari harga paket":
         | syarat lamanya hargaJual === '', dan sejak kotaknya terisi sendiri
         | syarat itu tidak pernah benar lagi. Barisnya akan mati diam-diam
         | kalau uji ini tidak ikut dibalik.
         */
        ->toContain('dari harga paket')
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

    // Kotaknya TIDAK diisi angka karangan, dan tidak dikunci: tidak ada
    // sumber yang bisa diikuti, jadi yang benar meminta diketik.
    $uji->assertSet('hargaJual', '')
        ->assertSet('hargaModal', '');

    expect($uji->instance()->angkaTerkunci())->toBeFalse();

    // Tuntunannya pindah ke DALAM kotaknya 23 Des 2026; barisnya abu-abu di
    // bawah medan dicabut atas permintaan pemilik proyek.
    expect($uji->html())
        ->toContain('placeholder="Harga rundingannya"')
        ->not->toContain('belum berharga di sistem')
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
