<?php

use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

require_once __DIR__.'/../Fikstur/sewa-vendor.php';

/**
 * Rekam jejak vendor di pemilih vendor layar Sewa Kendaraan.
 *
 * Masalah yang dijawabnya, dan ini pertanyaan pemilik proyek sendiri: kalau
 * ada orderan Avanza yang bisa dipasok dua vendor berbeda dengan harga yang
 * SAMA, apa dasarnya memilih? Sebelumnya tidak ada — pemilihnya cuma daftar
 * nama, dan pilihannya jatuh pada yang kebetulan paling atas.
 */

/**
 * Membuka BORANG vendor pada detail sewa, mengembalikan HTML-nya.
 *
 * Lewat Livewire, bukan GET biasa: pemilih vendornya hidup di dalam borang
 * yang baru terbit setelah `bukaBorangVendor()` — GET ke halamannya tidak
 * memuat satu pun <option>, dan uji yang memeriksa HTML itu akan merah untuk
 * alasan yang sama sekali bukan yang sedang diujinya.
 */
function layarJejak(array $vendor, array $sewa = []): string
{
    Http::fake([
        '*/vendor*' => Http::response(['data' => $vendor, 'meta' => []]),
        '*/penyewaan*' => Http::response(['data' => jvSewa($sewa)]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    return Livewire::actingAs(jvAdmin())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('bukaBorangVendor')
        ->html();
}

test('daftar vendor diminta ke /vendor-sewa, bukan ke daftar vendor RAB', function () {
    /*
     | DIBALIK 22 Des 2026, saat vendor sewa disendirikan dari vendor RAB atas
     | permintaan pemilik proyek. Sebelumnya penjaga ini menuntut `rekam_sewa=1`
     | terkirim ke /vendor; sekarang yang benar justru sebaliknya — endpoint
     | barunya SELALU memulangkan rekam jejak, karena di daftar vendor sewa ia
     | isi layarnya dan bukan tambahan.
     |
     | Yang tetap berlaku dari bentuk lamanya: `hanya_aktif` TIDAK boleh
     | dikirim. Itu yang akan menghapus opsi vendor nonaktif yang sudah
     | terpasang pada pesanan lama — peramban jatuh ke "belum ditentukan", dan
     | menyimpan borangnya MENGHAPUS vendor yang sebenarnya memasok unit itu.
     */
    layarJejak([['id' => 9, 'nama' => 'CV Rekanan']]);

    /*
     | Dua pernyataan terpisah, dan itu bukan kelebihan.
     |
     | Bentuk pertama penjaga ini satu assertSent dengan `return true` untuk
     | permintaan yang bukan /vendor — dan itu LOLOS HAMPA: assertSent lulus
     | begitu ADA satu permintaan yang cocok, jadi permintaan lain yang
     | dikembalikan true sudah meluluskannya sendiri. Yang melarang harus
     | assertNotSent.
     */
    Http::assertSent(fn ($r) => str_contains($r->url(), '/vendor-sewa')
        && $r->method() === 'GET');

    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'hanya_aktif'));
    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'rekam_sewa'));
});

test('tiap vendor membawa berapa kali dipakai dan untungnya', function () {
    $isi = layarJejak([
        ['id' => 9, 'nama' => 'CV Rekanan',
            'aktif' => true, 'sewa_pesanan' => 7, 'sewa_margin_persen' => 24.0],
    ]);

    expect($isi)->toContain('7× dipakai')
        ->toContain('untung 24%');
});

test('vendor yang modalnya belum dicatat bilang begitu, bukan untung 0%', function () {
    /*
     | 0% berarti "dijual seharga modalnya". Vendor yang modalnya belum pernah
     | dicatat bukan vendor yang tidak menguntungkan — ia vendor yang belum
     | diketahui, dan dua kalimat itu mengarahkan pilihan ke arah berlawanan.
     */
    $isi = layarJejak([
        ['id' => 9, 'nama' => 'CV Rekanan',
            'aktif' => true, 'sewa_pesanan' => 3, 'sewa_margin_persen' => null],
    ]);

    expect($isi)->toContain('modal belum dicatat')
        ->not->toContain('untung 0%');
});

test('vendor baru dibilang belum pernah dipakai, dan tetap bisa dipilih', function () {
    // Hilang dari pemilih karena belum punya rekam jejak berarti ia tidak akan
    // pernah punya rekam jejak.
    $isi = layarJejak([
        ['id' => 9, 'nama' => 'CV Pendatang', 'jenis' => 'Armada',
            'aktif' => true, 'sewa_pesanan' => 0, 'sewa_margin_persen' => null],
    ]);

    expect($isi)->toContain('belum pernah dipakai')
        ->toContain('CV Pendatang');
});

test('vendor nonaktif tidak bisa dipilih lagi', function () {
    $isi = layarJejak([
        ['id' => 9, 'nama' => 'CV Pensiun', 'jenis' => 'Armada',
            'aktif' => false, 'sewa_pesanan' => 2, 'sewa_margin_persen' => 10.0],
    ]);

    // Masih terbit — supaya pesanan lama yang memakainya tetap terbaca — tapi
    // dilumpuhkan dan ditandai.
    expect($isi)->toContain('CV Pensiun')
        ->toContain('(nonaktif)')
        ->toContain('disabled');
});

test('vendor nonaktif yang SEDANG terpasang tetap bisa dipilih', function () {
    /*
     | Cacat yang dicegah uji ini, dan ia bukan dugaan: <select> hanya
     | merender opsi dari daftar vendor. Kalau opsi vendor yang sedang
     | terpasang dilumpuhkan atau hilang, peramban jatuh ke opsi pertama
     | ("— belum ditentukan —"), dan menekan Simpan mengirim vendor_id null —
     | MENGHAPUS vendor yang sebenarnya memasok unit itu, tanpa admin pernah
     | menyentuh pemilihnya.
     */
    $isi = layarJejak(
        [['id' => 9, 'nama' => 'CV Pensiun', 'jenis' => 'Armada',
            'aktif' => false, 'sewa_pesanan' => 2, 'sewa_margin_persen' => 10.0]],
        ['vendor' => ['id' => 9, 'nama' => 'CV Pensiun', 'kontak' => null, 'jenis' => 'Armada'],
            'vendor_ditentukan' => true, 'milik_sendiri' => false],
    );

    // Opsinya terpilih DAN tidak dilumpuhkan.
    expect($isi)->toMatch('/<option value="9"[^>]*selected(?![^>]*disabled)[^>]*>/');
});

test('peladen lama yang belum mengirim rekam jejak tidak melumpuhkan daftarnya', function () {
    /*
     | Kunci `aktif` yang hilang berarti "tidak tahu", bukan "nonaktif".
     | Menebaknya sebagai nonaktif membuat SELURUH pemilih lumpuh pada peladen
     | yang belum diperbarui — layar yang mati total, bukan layar yang kurang
     | keterangan.
     */
    $isi = layarJejak([['id' => 9, 'nama' => 'CV Rekanan', 'jenis' => 'Armada']]);

    /*
     | Diperiksa pada MARKAH <option>-nya, bukan pada seluruh halaman.
     |
     | Bentuk longgarnya — `not->toContain('× dipakai')` — merah untuk alasan
     | yang bukan yang diujinya: kalimat itu ada di dalam komentar CSS layout
     | dasbor ("mis. \"1× dipakai\" + \"Rp 21.000\""), yang ikut terkirim
     | karena gaya repo ini ditulis inline di blade.
     */
    expect($isi)->toMatch('/<option value="9"(?![^>]*disabled)[^>]*>\s*CV Rekanan\s*<\/option>/');
});

/* ------------------- SARAN MODAL DARI KATALOG UNIT ------------------- */

/** Komponen detail dengan borang vendor terbuka, siap dipanggil metodenya. */
function jvBorang(array $sewa = [], array $vendor = []): \Livewire\Features\SupportTesting\Testable
{
    Http::fake([
        '*/vendor*' => Http::response(['data' => $vendor, 'meta' => []]),
        '*/penyewaan*' => Http::response(['data' => jvSewa($sewa)]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    return Livewire::actingAs(jvAdmin())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('bukaBorangVendor');
}

test('saran katalog terbit di borang, berikut vendor pemilik unitnya', function () {
    /*
     | Sebelum ini borang modal terbuka KOSONG: tidak ada satu pun angka
     | pembanding sebelum admin menelepon vendor, jadi apa pun yang diketik di
     | situ tidak bisa dibandingkan dengan apa pun.
     */
    $isi = jvBorang(['saran_modal' => [
        'jumlah' => 600000,
        'rincian' => [['label' => 'Modal 3 hari', 'keterangan' => '3 × 200.000', 'jumlah' => 600000]],
        'vendor' => ['id' => 9, 'nama' => 'CV Pemilik Unit', 'aktif' => true],
    ]])->html();

    expect($isi)->toContain('Menurut katalog unit ini')
        ->toContain('Rp 600.000')
        ->toContain('CV Pemilik Unit')
        // Disebut supaya tombolnya tidak terbaca sebagai "simpan".
        ->toContain('Ini perkiraan, bukan kesepakatan');
});

test('tanpa saran katalog, pitanya tidak terbit sama sekali', function () {
    // Pita kosong terbaca sebagai "katalognya bilang nol", dan nol berarti
    // unitnya gratis.
    $isi = jvBorang(['saran_modal' => null])->html();

    expect($isi)->not->toContain('Menurut katalog unit ini');
});

test('pakai angka ini mengisi borang, tetapi TIDAK menyimpan apa pun', function () {
    /*
     | Saran yang langsung tersimpan adalah saran yang tidak pernah sempat
     | ditolak. Angkanya masih harus bisa dikoreksi, dan Simpan tetap ditekan
     | sendiri — jadi tombol ini tidak boleh mengirim PATCH apa pun.
     */
    jvBorang(['saran_modal' => [
        'jumlah' => 600000, 'rincian' => [],
        'vendor' => ['id' => 9, 'nama' => 'CV Pemilik Unit', 'aktif' => true],
    ]])
        ->call('pakaiSaranModal')
        ->assertSet('modal', '600.000')
        ->assertSet('vendorId', '9');

    Http::assertNotSent(fn ($r) => $r->method() === 'PATCH');
});

test('saran tidak menimpa vendor yang sudah dipilih admin', function () {
    /*
     | Admin yang sudah memilih vendor LAIN melakukannya dengan alasan — unit
     | aslinya dipakai pesanan lain, atau vendornya tidak angkat telepon.
     | Tombol yang menimpanya membatalkan keputusan itu tanpa memberi tahu.
     | Modalnya tetap diisi: itu yang diminta tombolnya.
     */
    jvBorang(['saran_modal' => [
        'jumlah' => 600000, 'rincian' => [],
        'vendor' => ['id' => 9, 'nama' => 'CV Pemilik Unit', 'aktif' => true],
    ]])
        ->set('vendorId', '77')
        ->call('pakaiSaranModal')
        ->assertSet('vendorId', '77')
        ->assertSet('modal', '600.000');
});

test('tanpa saran, tombolnya tidak mengubah apa-apa', function () {
    // Muatan Livewire bisa dikirim tanpa pernah melewati tombol yang terbit.
    // Metodenya harus diam, bukan mengisi "0".
    jvBorang(['saran_modal' => null])
        ->set('modal', '')
        ->call('pakaiSaranModal')
        ->assertSet('modal', '');
});
