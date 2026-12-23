<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

require_once __DIR__.'/OrchaLengkapiPesertaTest.php';

/**
 * Titik jemput open trip DIPILIH dari daftar paketnya, tidak diketik ulang.
 *
 * Nama titik jemput bukan catatan bebas: ia yang dipakai mengelompokkan
 * peserta menjadi daftar jemput sopir, dan daftar itu dibentuk dengan
 * menyamakan teksnya. Diketik ulang dari ingatan, "Terminal Jombor" dan
 * "Terminal Jombor Jogja" menjadi dua kelompok — satu pesertanya berdiri
 * sendirian di kelompok yang tidak ada isinya, dan tidak satu pun pesan yang
 * mengatakannya. Yang menemukannya sopir, pagi itu, di jalan.
 *
 * Yang dijaga berkas ini sekaligus BATASNYA: ketikan bebas tidak boleh
 * dicabut. Private trip & study tour titiknya memang dirundingkan per
 * rombongan ("halaman sekolah", "depan hotel"), dan open trip pun kadang
 * menambah titik dadakan di tengah jalan. Pemilih yang menolak keduanya
 * membuat admin mengosongkan isiannya — dan kosong jauh lebih buruk daripada
 * teks yang tidak seragam.
 */

/** Dua paket: yang satu menjual titik jemput, yang lain tidak. */
function palsukanPaketJemput(array $titikPaketTujuh = ['Terminal Jombor Jogja', 'Masjid Agung Klaten']): void
{
    Http::fake([
        '*/rujukan' => Http::response(['data' => [
            'paket_wisata' => [
                [
                    'id' => 7, 'nama' => 'Open Trip Banyuwangi', 'kategori' => 'open_trip',
                    'tanggal_berangkat' => null, 'keberangkatan' => [],
                    'titik_jemput' => $titikPaketTujuh,
                ],
                [
                    // Private trip: titiknya dirundingkan, jadi tidak punya daftar.
                    'id' => 9, 'nama' => 'Private Trip Bromo', 'kategori' => 'private_trip',
                    'tanggal_berangkat' => null, 'keberangkatan' => [],
                    'titik_jemput' => [],
                ],
                [
                    'id' => 11, 'nama' => 'Open Trip Dieng', 'kategori' => 'open_trip',
                    'tanggal_berangkat' => null, 'keberangkatan' => [],
                    'titik_jemput' => ['Halaman sekolah', 'Terminal Jombor Jogja'],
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

test('titik jemput paket ditawarkan sebagai pilihan, bukan kotak kosong', function () {
    palsukanPaketJemput();

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->html();

    expect($isi)
        ->toContain('Terminal Jombor Jogja')
        ->toContain('Masjid Agung Klaten')
        // Penanda mode "daftar" adalah PINTU KELUARNYA, bukan kalimat bantu di
        // atasnya: kalimat itu dicabut 23 Des 2026 atas permintaan pemilik
        // proyek, tombolnya tetap karena ia satu-satunya jalan ke titik dadakan.
        ->toContain('Titiknya tidak ada di daftar?')
        // Kotak ketikannya menyingkir selama daftarnya dipakai.
        ->not->toContain('placeholder="Halaman sekolah"');
});

test('paket tanpa daftar titik jemput tetap diketik seperti sebelumnya', function () {
    /*
     | Private trip & study tour tidak pernah punya daftar titik jemput, dan
     | pemilih berisi satu baris "Belum ditentukan" adalah isian yang tidak
     | bisa dipakai sama sekali.
     */
    palsukanPaketJemput();

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->html();

    // Contohnya mengikuti jenis paketnya — paket 9 private trip. Yang dijaga
    // uji ini tetap sama: yang tergelar KOTAK KETIK, bukan pemilih.
    expect($isi)
        ->toContain('placeholder="Titik jemput yang disepakati"')
        ->not->toContain('Titiknya tidak ada di daftar?');
});

test('titik dadakan tetap bisa diketik lewat pintu keluarnya', function () {
    palsukanPaketJemput();

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7');

    expect($uji->html())->toContain('Titiknya tidak ada di daftar?');

    $uji->call('ketikJemputSendiri')
        ->assertSet('jemputKetik', true);

    // Paket 7 open trip: contohnya sengaja TIDAK menyerupai nama titik
    // sungguhan, supaya kotak ini tidak menuntun admin mengetik varian yang
    // berbeda satu kata dari titik yang sudah ada di daftar paketnya.
    expect($uji->html())->toContain('placeholder="Titik di luar daftar paket"');
});

test('kembali ke daftar membuang ketikan yang tidak ada di daftarnya', function () {
    /*
     | Dibiarkan tinggal, isiannya menjadi pemilih yang menampilkan "Belum
     | ditentukan" padahal titikJemput masih berisi "Pom bensin Prambanan" —
     | admin membaca layar sebagai kosong, menyimpan, dan titik yang sudah
     | dibatalkannya itu ikut tersimpan.
     */
    palsukanPaketJemput();

    Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->call('ketikJemputSendiri')
        ->set('titikJemput', 'Pom bensin Prambanan')
        ->call('pakaiDaftarJemput')
        ->assertSet('jemputKetik', false)
        ->assertSet('titikJemput', '');
});

test('kembali ke daftar mempertahankan titik yang memang ada di daftarnya', function () {
    palsukanPaketJemput();

    Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->call('ketikJemputSendiri')
        ->set('titikJemput', 'Masjid Agung Klaten')
        ->call('pakaiDaftarJemput')
        ->assertSet('titikJemput', 'Masjid Agung Klaten');
});

test('ganti paket tidak menyembunyikan titik yang sudah diketik', function () {
    /*
     | Pemilih hanya bisa menampilkan isi daftar paketnya. "Halaman sekolah"
     | yang tadi diketik tidak ada di daftar paket 7, jadi pemilihnya berdiri
     | di "Belum ditentukan" sementara titikJemput masih berisi — dan yang
     | tersimpan adalah titik yang tidak pernah ditampilkan.
     */
    palsukanPaketJemput();

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->set('titikJemput', 'Halaman sekolah')
        ->set('paketId', '7')
        ->assertSet('jemputKetik', true)
        ->assertSet('titikJemput', 'Halaman sekolah');

    expect($uji->html())->toContain('placeholder="Titik di luar daftar paket"');
});

test('ganti ke paket yang memuat titik itu kembali memakai daftarnya', function () {
    // Paket 11 memang menjual "Halaman sekolah", jadi tidak ada alasan
    // memaksa admin mengetiknya.
    palsukanPaketJemput();

    Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->set('titikJemput', 'Halaman sekolah')
        ->set('paketId', '11')
        ->assertSet('jemputKetik', false)
        ->assertSet('titikJemput', 'Halaman sekolah');
});

test('baris peserta menawarkan daftar titik jemput yang sama', function () {
    /*
     | Pengelompokan jemput dibentuk dari titik PER PESERTA, bukan dari titik
     | utama: satu rombongan keluarga kerap berpisah di dua titik. Jadi
     | daftarnya harus sampai ke baris peserta juga — di sana lewat
     | <datalist>, yang menawarkan tanpa menolak ketikan.
     */
    palsukanPaketJemput();

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->set('jumlahPeserta', 3)
        ->html();

    expect($isi)
        ->toContain('<datalist id="dk-titik-jemput">')
        ->and(substr_count($isi, 'list="dk-titik-jemput"'))->toBe(3);
});

test('paket tanpa daftar tidak memasang datalist kosong', function () {
    palsukanPaketJemput();

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->set('jumlahPeserta', 2)
        ->html();

    expect($isi)
        ->not->toContain('<datalist id="dk-titik-jemput">')
        ->not->toContain('list="dk-titik-jemput"');
});

test('titik jemput terpilih tetap yang terkirim ke Orcha', function () {
    // Pemilihnya menukar cara mengisi, bukan apa yang dikirim.
    palsukanPaketJemput();

    Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '7')
        ->set('titikJemput', 'Masjid Agung Klaten')
        ->set('nama', 'Bu Rina')
        ->set('whatsapp', '081234567890')
        ->set('jumlahPeserta', 2)
        ->call('simpan')
        ->assertHasNoErrors();

    Http::assertSent(fn ($r) => $r->method() === 'POST'
        && str_contains($r->url(), '/pendaftaran')
        && ($r->data()['titik_jemput'] ?? null) === 'Masjid Agung Klaten');
});
