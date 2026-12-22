<?php

use App\Livewire\Pages\Admin\Orcha\VendorSewa\OrchaVendorSewaDetail;
use App\Livewire\Pages\Admin\Orcha\VendorSewa\OrchaVendorSewaList;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

require_once __DIR__.'/../Fikstur/sewa-vendor.php';

/*
 | Layar pengelola vendor sewa — fitur tersendiri, terpisah dari vendor RAB.
 |
 | Dibangun 22 Des 2026 untuk melengkapi permintaan pemilik proyek: "harga dari
 | vendor di buat fitur sendiri. dan untuk fitur vendor dan master harga nya
 | jangan di gabungkan dengan trip harus di sendirikan".
 |
 | Jalur API-nya sudah lengkap di Orcha sejak putaran sebelumnya, tetapi tidak
 | ada satu pun layar yang bisa mengisinya — sehingga kartu "Vendor yang punya
 | unit ini" di tiap pesanan sewa selalu kosong. Yang dijaga di sini: layar ini
 | benar-benar bisa MENGISINYA, dan angka yang diisi tidak berubah arti di
 | perjalanan.
 */

function vswVendor(array $ubah = []): array
{
    return array_merge([
        'id' => 4, 'nama' => 'PO Sumber Jaya', 'kontak' => '081234000111 (Pak Budi)',
        'provinsi' => 'DI Yogyakarta', 'catatan' => 'Pool di Maguwo', 'aktif' => true,
        'jumlah_unit' => 2, 'sewa_pesanan' => 7, 'sewa_terakhir' => '2026-12-01',
        'sewa_margin_persen' => 24.5, 'diubah_pada' => '2026-12-20T08:00:00+07:00',
    ], $ubah);
}

function vswHarga(array $ubah = []): array
{
    return array_merge([
        'id' => 11, 'vendor_sewa_id' => 4, 'vendor' => 'PO Sumber Jaya',
        'car_id' => 1, 'unit' => 'Xpander Ultimate', 'unit_sebutan' => 'Mitsubishi Xpander Ultimate 2023',
        'harga_per_hari' => 300_000, 'harga_12_jam' => 250_000, 'harga_per_jam' => null,
        'harga_sopir' => 150_000, 'harga_luar_kota' => null,
        'margin_harian' => 33.3, 'catatan' => 'Belum termasuk tol',
        'berlaku_sejak' => '2026-12-01', 'aktif' => true,
    ], $ubah);
}

/**
 * Peladen palsu untuk seluruh jalur yang disentuh dua layar ini.
 *
 * Dicocokkan dari jalur DAN metodenya, bukan berurutan: Http::fake yang
 * dirangkai per panggilan MENUMPUK, dan stub kedua tidak menggantikan yang
 * pertama — uji yang menyimpan lalu memuat ulang akan mendapat balasan yang
 * salah tanpa satu pun galat.
 */
function vswPalsu(?array $daftar = null, ?array $harga = null, ?array $vendor = null): void
{
    $daftar ??= [vswVendor(), vswVendor([
        'id' => 9, 'nama' => 'Sewa Mandiri', 'kontak' => null, 'provinsi' => null,
        'catatan' => null, 'jumlah_unit' => 0, 'sewa_pesanan' => 0,
        'sewa_margin_persen' => null,
    ])];
    $harga ??= [vswHarga()];
    $vendor ??= vswVendor();

    Http::fake(function (Request $r) use ($daftar, $harga, $vendor) {
        $jalur = parse_url($r->url(), PHP_URL_PATH);
        $metode = $r->method();

        return match (true) {
            str_contains($jalur, '/vendor-sewa') && str_ends_with($jalur, '/rincian') => Http::response(['data' => [
                'vendor' => $vendor,
                'harga' => $harga,
                'sewa' => [[
                    'id' => 5, 'kode' => 'SK-2512-ABCD', 'nama' => 'Budi', 'kendaraan' => 'Xpander Ultimate',
                    'tanggal_mulai' => '2026-12-10', 'durasi_label' => '3 hari', 'status' => 'selesai',
                    'status_label' => 'Selesai', 'modal' => 900_000, 'modal_teks' => 'Rp 900.000',
                ]],
                'sewa_jumlah' => 7, 'sewa_tanpa_modal' => 2,
                'belanja' => 4_500_000, 'belanja_teks' => 'Rp 4.500.000',
            ]]),
            str_contains($jalur, '/vendor-sewa') && str_contains($jalur, '/harga') && $metode === 'POST' => Http::response(['data' => vswHarga(), 'pesan' => 'Harga unit dicatat.'], 201),
            str_contains($jalur, '/vendor-sewa') && str_contains($jalur, '/harga') && $metode === 'DELETE' => Http::response(['pesan' => 'Harga unit dihapus.']),
            str_contains($jalur, '/vendor-sewa') && $metode === 'POST' => Http::response(['data' => vswVendor(), 'pesan' => 'Vendor ditambahkan.'], 201),
            str_contains($jalur, '/vendor-sewa') && in_array($metode, ['PATCH', 'PUT'], true) => Http::response(['data' => vswVendor(), 'pesan' => 'Vendor diperbarui.']),
            str_contains($jalur, '/vendor-sewa') && $metode === 'DELETE' => Http::response(['pesan' => 'Vendor dihapus.']),
            str_contains($jalur, '/vendor-sewa') => Http::response([
                'data' => $daftar,
                'meta' => [
                    'halaman' => 1, 'halaman_terakhir' => 1, 'total' => count($daftar), 'per_halaman' => 10,
                    'ringkas' => [
                        'semua' => 9, 'aktif' => 7, 'tanpa_kontak' => 1, 'tanpa_unit' => 3,
                        'provinsi' => ['Bali', 'DI Yogyakarta'],
                    ],
                ],
            ]),
            str_contains($jalur, '/kendaraan') => Http::response(['data' => [
                ['id' => 1, 'nama' => 'Xpander Ultimate', 'sebutan' => 'Mitsubishi Xpander Ultimate 2023',
                    'tarif' => ['hari' => 450_000, '12jam' => 350_000, 'jam' => 60_000,
                        'luar_kota' => null, 'sopir_per_hari' => 150_000]],
                ['id' => 2, 'nama' => 'Avanza', 'sebutan' => 'Toyota Avanza 2022',
                    'tarif' => ['hari' => 350_000, '12jam' => null, 'jam' => null,
                        'luar_kota' => null, 'sopir_per_hari' => null]],
            ], 'meta' => ['total' => 2]]),
            default => Http::response(['data' => [], 'meta' => []]),
        };
    });
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
});

test('daftar vendor sewa tergambar dengan unit, pesanan, dan marginnya', function () {
    vswPalsu();

    $this->actingAs(jvAdmin())->get('/admin/orcha/vendor-sewa')
        ->assertOk()
        ->assertSee('PO Sumber Jaya')
        ->assertSee('081234000111 (Pak Budi)')
        ->assertSee('unit terdaftar')
        ->assertSee('24,5%');
});

test('daftar vendor sewa diminta ke /vendor-sewa, BUKAN ke daftar vendor RAB', function () {
    /*
     | Pemisahannya hanya nyata kalau layar ini benar-benar bertanya ke tabel
     | yang lain. Kalau alamatnya tertinggal di /vendor, daftarnya akan terbit
     | utuh — berisi katering dan tiket masuk — tanpa satu pun galat, dan yang
     | terlihat admin cuma "kok ada asuransi di daftar vendor armada".
     */
    vswPalsu();

    $this->actingAs(jvAdmin())->get('/admin/orcha/vendor-sewa')->assertOk();

    Http::assertSent(fn (Request $r) => str_ends_with(parse_url($r->url(), PHP_URL_PATH), '/vendor-sewa'));
});

test('vendor tanpa satu pun unit disebut SEBABNYA, bukan cuma angka nol', function () {
    /*
     | Nol di kolom unit tidak memberi tahu apa pun. Yang perlu diketahui admin
     | adalah akibatnya: vendor itu tidak akan pernah muncul di kartu pilihan
     | vendor pesanan mana pun — jadi mendaftarkannya saja belum menyelesaikan
     | apa-apa.
     */
    vswPalsu();

    $this->actingAs(jvAdmin())->get('/admin/orcha/vendor-sewa')
        ->assertOk()
        ->assertSee('Sewa Mandiri')
        ->assertSee('tidak akan muncul di pilihan vendor')
        ->assertSee('Belum ada nomor');
});

test('layar menyebut bedanya dengan daftar vendor biasa dan dengan layar Armada', function () {
    /*
     | Dua layar yang sama-sama bernama "vendor" dan dua tempat berisi angka
     | harga untuk unit yang sama. Tanpa kalimat ini, harga vendor akan diketik
     | di layar Armada — dan di sana ia tersimpan sebagai harga JUAL, lalu
     | setiap pesanan untuk unit itu dijual seharga modalnya.
     */
    vswPalsu();

    $this->actingAs(jvAdmin())->get('/admin/orcha/vendor-sewa')
        ->assertOk()
        ->assertSee('terpisah dari daftar Vendor biasa')
        ->assertSee('harga dari vendor');
});

test('tab nonaktif dan tanpa unit benar-benar dikirim sebagai saringan', function () {
    /*
     | Tab yang tidak menyaring apa pun lebih buruk daripada tab yang tidak ada:
     | daftarnya terbit utuh, dan admin membacanya sebagai "ternyata semuanya
     | nonaktif".
     */
    vswPalsu();

    Livewire::actingAs(jvAdmin())
        ->test(OrchaVendorSewaList::class)
        ->call('pilihTab', 'nonaktif')
        ->assertSet('filterAktif', 'nonaktif');

    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'status=nonaktif'));

    Livewire::actingAs(jvAdmin())
        ->test(OrchaVendorSewaList::class)
        ->call('pilihTab', 'tanpa_unit');

    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'tanpa_unit=1'));
});

test('tab MENGGANTI saringan sebelumnya, bukan menumpuk di atasnya', function () {
    /*
     | Dua saringan yang saling meniadakan memulangkan daftar kosong, dan
     | kosong itu terbaca sebagai jawaban ("tidak ada vendor nonaktif")
     | padahal ia cuma akibat dua tekanan tombol. Kata pencarian sengaja
     | DIPERTAHANKAN: itu satu-satunya saringan yang diketik sendiri.
     */
    vswPalsu();

    Livewire::actingAs(jvAdmin())
        ->test(OrchaVendorSewaList::class)
        ->set('cari', 'sumber')
        ->call('pilihTab', 'tanpa_kontak')
        ->call('pilihTab', 'nonaktif')
        ->assertSet('filterKontak', '')
        ->assertSet('filterUnit', '')
        ->assertSet('filterAktif', 'nonaktif')
        ->assertSet('cari', 'sumber');
});

test('vendor baru terkirim ke jalur sewa beserta kontaknya', function () {
    vswPalsu();

    Livewire::actingAs(jvAdmin())
        ->test(OrchaVendorSewaList::class)
        ->call('bukaTambah')
        ->set('isian.nama', 'PO Sumber Jaya')
        ->set('isian.kontak', '081234000111 (Pak Budi)')
        ->set('isian.provinsi', 'DI Yogyakarta')
        ->call('simpan')
        ->assertHasNoErrors();

    Http::assertSent(fn (Request $r) => $r->method() === 'POST'
        && str_ends_with(parse_url($r->url(), PHP_URL_PATH), '/vendor-sewa')
        && $r['nama'] === 'PO Sumber Jaya'
        && $r['kontak'] === '081234000111 (Pak Budi)'
        && $r['provinsi'] === 'DI Yogyakarta'
        && $r['aktif'] === true);
});

test('mematikan vendor membaca barisnya ULANG, bukan merakitnya dari markah', function () {
    /*
     | PATCH di sini mengirim SELURUH medan. Kalau nama dan kontaknya dirakit
     | dari apa yang kebetulan ada di markah, satu nilai yang salah ikut
     | menimpa nama vendor — dan muatan Livewire bisa dikirim tanpa pernah
     | melewati dialog konfirmasi mana pun.
     */
    vswPalsu();

    Livewire::actingAs(jvAdmin())
        ->test(OrchaVendorSewaList::class)
        ->call('matikan', 4);

    Http::assertSent(fn (Request $r) => str_ends_with(parse_url($r->url(), PHP_URL_PATH), '/vendor-sewa/4/rincian'));

    Http::assertSent(fn (Request $r) => in_array($r->method(), ['PATCH', 'PUT'], true)
        && $r['aktif'] === false
        && $r['nama'] === 'PO Sumber Jaya'
        && $r['kontak'] === '081234000111 (Pak Budi)');
});

test('halaman rincian menyebut harga per satuan dan satuan yang TIDAK dilayani', function () {
    /*
     | Satuan yang kosong ditulis apa adanya, bukan Rp 0. Nol berarti gratis,
     | dan sekali angka itu terbaca sebagai modal, untungnya tampil sebesar
     | seluruh harga jual sambil terlihat seperti hasil hitungan — angka yang
     | dipakai memutuskan menerima pesanan.
     */
    vswPalsu();

    $this->actingAs(jvAdmin())->get('/admin/orcha/vendor-sewa/4')
        ->assertOk()
        ->assertSee('Mitsubishi Xpander Ultimate 2023')
        ->assertSee('Rp 300.000')
        ->assertSee('Tidak dilayani')
        ->assertSee('margin 33,3% per hari')
        // Butir yang kosong ditandai kelasnya sendiri, bukan diisi angka:
        // penanda ini lahir HANYA bersama satuan yang tidak dilayani.
        ->assertSeeHtml('is-kosong');
});

test('rincian menyebut pesanan yang belum dicatat modalnya, bukan menghitungnya nol', function () {
    /*
     | "Rp 0 dari 12 pesanan" dan "Rp 0 dari 0 pesanan" adalah dua keadaan yang
     | sangat berbeda, dan angka belanja inilah yang dipakai menawar harga tahun
     | depan.
     */
    vswPalsu();

    $this->actingAs(jvAdmin())->get('/admin/orcha/vendor-sewa/4')
        ->assertOk()
        ->assertSee('Rp 4.500.000')
        ->assertSee('belum dicatat');
});

test('harga unit tersimpan: yang dikosongkan terkirim NULL, bukan nol', function () {
    /*
     | Cacat yang paling mahal di layar ini, dan satu-satunya yang tidak
     | terlihat di tampilan: kotak yang dikosongkan terkirim sebagai 0.
     |
     | Nol lolos validasi, tersimpan dengan yakin, dan sejak itu setiap pesanan
     | untuk satuan itu melaporkan untung sebesar SELURUH harga jual — angka
     | yang tampil seperti hasil hitungan sehingga dipercaya. Yang benar: kosong
     | berarti vendornya tidak melayani satuan itu.
     */
    vswPalsu();

    Livewire::actingAs(jvAdmin())
        ->test(OrchaVendorSewaDetail::class, ['vendor' => 4])
        ->call('bukaHargaBaru')
        ->set('hargaIsian.car_id', '1')
        ->set('hargaIsian.harga_per_hari', '300000')
        ->set('hargaIsian.harga_sopir', '150000')
        ->call('simpanHarga')
        ->assertHasNoErrors();

    Http::assertSent(fn (Request $r) => $r->method() === 'POST'
        && str_ends_with(parse_url($r->url(), PHP_URL_PATH), '/vendor-sewa/4/harga')
        && $r['car_id'] === 1
        && $r['harga_per_hari'] === 300000
        && $r['harga_sopir'] === 150000
        && $r['harga_12_jam'] === null
        && $r['harga_per_jam'] === null
        && $r['harga_luar_kota'] === null);
});

test('harga NOL yang diketik sadar tetap terkirim nol, bukan ikut jadi null', function () {
    /*
     | Pasangan dari uji di atas, dan keduanya diperlukan. Nol yang ditulis
     | sengaja berarti gratis — unit yang dipinjamkan tanpa biaya memang ada,
     | dan mengubahnya jadi "tidak dilayani" menghapus keterangan yang benar.
     */
    vswPalsu();

    Livewire::actingAs(jvAdmin())
        ->test(OrchaVendorSewaDetail::class, ['vendor' => 4])
        ->call('bukaHargaBaru')
        ->set('hargaIsian.car_id', '1')
        ->set('hargaIsian.harga_per_hari', '0')
        ->call('simpanHarga')
        ->assertHasNoErrors();

    Http::assertSent(fn (Request $r) => $r->method() === 'POST'
        && array_key_exists('harga_per_hari', $r->data())
        && $r['harga_per_hari'] === 0);
});

test('harga sopir SAJA ditolak di layar, sebelum isiannya terlanjur hilang', function () {
    /*
     | Orcha juga menolaknya, dan penolakan itu memang sampai sebagai toast —
     | tetapi borangnya sudah tertutup bersama seluruh angka yang baru diketik.
     | Ditahan di sini supaya yang diketik masih ada saat pesannya dibaca.
     |
     | Sopir saja bukan penawaran unit: tidak ada satu pun satuan sewa yang bisa
     | dihitung modalnya dari angka itu.
     */
    vswPalsu();

    Livewire::actingAs(jvAdmin())
        ->test(OrchaVendorSewaDetail::class, ['vendor' => 4])
        ->call('bukaHargaBaru')
        ->set('hargaIsian.car_id', '1')
        ->set('hargaIsian.harga_sopir', '150000')
        ->call('simpanHarga')
        ->assertHasErrors('hargaIsian.harga_per_hari')
        // Borangnya TETAP terbuka, dan angkanya masih ada.
        ->assertSet('bukaHarga', true)
        ->assertSet('hargaIsian.harga_sopir', '150000');

    Http::assertNotSent(fn (Request $r) => $r->method() === 'POST'
        && str_contains(parse_url($r->url(), PHP_URL_PATH), '/harga'));
});

test('mengubah harga mengisi borang dari data yang SUDAH dimuat, dan mengunci unitnya', function () {
    /*
     | Barisnya dibaca dari data yang sudah ada di tangan, bukan dari markah:
     | muatan Livewire bisa dikirim tanpa melewati tombol mana pun.
     |
     | Unitnya dikunci karena barisnya ber-unique pada pasangan vendor+unit —
     | mengganti unitnya akan MENIMPA baris lain yang kebetulan sudah ada untuk
     | unit itu, diam-diam, dengan angka dari borang ini.
     */
    vswPalsu();

    Livewire::actingAs(jvAdmin())
        ->test(OrchaVendorSewaDetail::class, ['vendor' => 4])
        ->call('bukaHargaUbah', 11)
        ->assertSet('hargaId', 11)
        ->assertSet('hargaIsian.car_id', '1')
        ->assertSet('hargaIsian.harga_per_hari', '300000')
        // Yang null di peladen jadi KOSONG di borang, bukan "0".
        ->assertSet('hargaIsian.harga_per_jam', '')
        ->assertSee('tidak bisa diganti');
});

test('baris harga yang tidak ada di halaman ini tidak bisa dibuka lewat nomor karangan', function () {
    /*
     | Penjaga wewenang, bukan kenyamanan: tanpa ini sebuah id harga milik
     | vendor LAIN bisa dimuat ke borang lewat muatan Livewire, lalu tersimpan
     | kembali ke vendor yang sedang dibuka.
     */
    vswPalsu();

    Livewire::actingAs(jvAdmin())
        ->test(OrchaVendorSewaDetail::class, ['vendor' => 4])
        ->call('bukaHargaUbah', 999)
        ->assertSet('bukaHarga', false)
        ->assertDispatched('toast-error');
});

test('margin terbaca SAAT angkanya diketik, bukan sesudah tersimpan', function () {
    /*
     | Yang ingin diketahui admin saat mengetik 400.000 adalah apakah angka itu
     | masih menyisakan untung — bukan sesudah Simpan ditekan dan daftarnya
     | digambar ulang. Jual 450.000 lawan modal 400.000 menyisakan 11,1%.
     */
    vswPalsu();

    Livewire::actingAs(jvAdmin())
        ->test(OrchaVendorSewaDetail::class, ['vendor' => 4])
        ->call('bukaHargaBaru')
        ->set('hargaIsian.car_id', '1')
        ->set('hargaIsian.harga_per_hari', '400000')
        ->assertSee('11,1%')
        ->assertSee('Rp 450.000');
});

test('modal LEBIH MAHAL daripada harga jual ditandai rugi, bukan disamarkan', function () {
    /*
     | Satu-satunya angka yang wajib terbaca sebelum pesanan berikutnya
     | diberikan ke vendor ini. Jual 450.000 lawan modal 500.000 = -11,1%.
     */
    vswPalsu();

    Livewire::actingAs(jvAdmin())
        ->test(OrchaVendorSewaDetail::class, ['vendor' => 4])
        ->call('bukaHargaBaru')
        ->set('hargaIsian.car_id', '1')
        ->set('hargaIsian.harga_per_hari', '500000')
        ->assertSee('-11,1%')
        ->assertSeeHtml('is-rugi');
});

test('vendor yang sudah dipakai pesanan tidak ditawari tombol hapus', function () {
    /*
     | Menawarkannya lalu ditolak Orcha cuma memindahkan kekecewaan. Yang perlu
     | diketahui admin adalah bahwa jalannya memang mematikan — dan berapa
     | pesanan yang menahannya.
     */
    vswPalsu();

    $this->actingAs(jvAdmin())->get('/admin/orcha/vendor-sewa')
        ->assertOk()
        ->assertSee('Dipakai 7 pesanan');
});

test('seluruh layar vendor sewa butuh izin akses_orcha', function () {
    vswPalsu();

    $this->actingAs(jvAdminTanpaIzin())
        ->get('/admin/orcha/vendor-sewa')
        ->assertForbidden();

    $this->actingAs(jvAdminTanpaIzin())
        ->get('/admin/orcha/vendor-sewa/4')
        ->assertForbidden();
});
