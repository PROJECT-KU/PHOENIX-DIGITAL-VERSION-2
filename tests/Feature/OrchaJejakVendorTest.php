<?php

use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Rekam jejak vendor di pemilih vendor layar Sewa Kendaraan.
 *
 * Masalah yang dijawabnya, dan ini pertanyaan pemilik proyek sendiri: kalau
 * ada orderan Avanza yang bisa dipasok dua vendor berbeda dengan harga yang
 * SAMA, apa dasarnya memilih? Sebelumnya tidak ada — pemilihnya cuma daftar
 * nama, dan pilihannya jatuh pada yang kebetulan paling atas.
 */
function jvAdmin(): User
{
    $role = Role::create(['name' => 'uji-jejak-'.uniqid(), 'description' => 'uji jejak vendor']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);
    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

/** Satu pesanan sewa secukupnya untuk membuka borang vendornya. */
function jvSewa(array $ubah = []): array
{
    return array_merge([
        'id' => 5, 'kode' => 'SW-0001', 'nama' => 'Budi', 'whatsapp' => '0812', 'email' => null,
        'kendaraan' => ['id' => 1, 'nama' => 'Avanza', 'transmisi' => 'Matic', 'sebutan' => 'Mobil',
            'kapasitas' => 6, 'kursi_total' => 7],
        'sopir_label' => 'Lepas kunci', 'operasional_label' => '-', 'satuan' => 'hari',
        'satuan_label' => 'Hari', 'durasi' => 2, 'durasi_label' => '2 hari',
        'tanggal_mulai' => '2026-09-01', 'jam_mulai' => '08:00', 'dengan_sopir' => false,
        'lokasi_antar' => 'Jogja', 'lokasi_kembali' => 'Jogja', 'tujuan' => null, 'luar_kota' => false,
        'tanggal_selesai' => '2026-09-03', 'jam_selesai' => '08:00', 'jadwal_selesai' => null,
        'terlambat' => false, 'terlambat_menit' => 0,
        'denda_keterlambatan_usulan' => 0, 'denda_kerusakan_usulan' => 0,
        'rincian_denda_kerusakan' => [], 'rincian_denda' => [],
        'diserahkan_pada' => null, 'dikembalikan_pada' => null,
        'kilometer_awal' => null, 'kilometer_akhir' => null,
        'bahan_bakar_awal' => null, 'bahan_bakar_akhir' => null,
        'jaminan' => null, 'berkas_jaminan' => null,
        'kondisi_awal' => [], 'kondisi_akhir' => [], 'kerusakan_baru' => [],
        'kondisi_unit_terkini' => [], 'estimasi_biaya' => 500000,
        'denda_keterlambatan' => 0, 'denda_kerusakan' => 0, 'denda_lain' => 0,
        'catatan_denda' => null, 'total_denda' => 0, 'total_tagihan' => 500000,
        'catatan' => null, 'status' => 'baru', 'status_label' => 'Baru',
        'dibuat_pada' => '2026-08-25T09:00:00+07:00',
    ], $ubah);
}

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

test('rekam jejak diminta ke Orcha, bukan parameter aktif yang tidak pernah dibaca', function () {
    /*
     | Dulu di sini terkirim ?aktif=1 dengan maksud menyembunyikan vendor
     | nonaktif. Peladen tidak pernah membaca parameter bernama `aktif` — jadi
     | selama ini ia tidak menyaring apa pun, dan komentarnya berbohong.
     |
     | `hanya_aktif` juga TIDAK boleh dikirim: itu yang akan menghapus opsi
     | vendor nonaktif yang sudah terpasang pada pesanan lama.
     */
    layarJejak([['id' => 9, 'nama' => 'CV Rekanan', 'jenis' => 'Armada']]);

    /*
     | Dua pernyataan terpisah, dan itu bukan kelebihan.
     |
     | Bentuk pertama penjaga ini satu assertSent dengan `return true` untuk
     | permintaan yang bukan /vendor — dan itu LOLOS HAMPA: assertSent lulus
     | begitu ADA satu permintaan yang cocok, jadi permintaan lain yang
     | dikembalikan true sudah meluluskannya sendiri. Mutasi yang menambahkan
     | hanya_aktif=1 tetap hijau. Yang melarang harus assertNotSent.
     */
    Http::assertSent(fn ($r) => str_contains($r->url(), '/vendor')
        && $r->method() === 'GET'
        && str_contains($r->url(), 'rekam_sewa=1'));

    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'hanya_aktif'));
});

test('tiap vendor membawa berapa kali dipakai dan untungnya', function () {
    $isi = layarJejak([
        ['id' => 9, 'nama' => 'CV Rekanan', 'jenis' => 'Armada',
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
        ['id' => 9, 'nama' => 'CV Rekanan', 'jenis' => 'Armada',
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
