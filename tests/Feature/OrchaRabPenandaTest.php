<?php

use App\Livewire\Pages\Admin\Orcha\Rab\OrchaRabList;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Tiga penanda di daftar RAB & itinerary: jenis trip, keadaan jualan,
 * keadaan rekap keuangan.
 *
 * Ketiga pertanyaan ini sebelumnya hanya bisa dijawab dengan membuka tiap RAB
 * satu per satu:
 *
 *   1. Mana open trip, mana private — dan private-nya atas nama siapa.
 *   2. Mana yang BENAR-BENAR sudah dijual di halaman publik.
 *   3. Mana yang keuangannya belum direkap.
 *
 * Nomor 1 dan 2 datanya sudah lama dikirim Orcha dan tidak pernah digambar;
 * nomor 3 baru. Yang dijaga di sini bahwa ketiganya tergambar dari DATA, dan
 * bahwa saringannya benar-benar sampai ke Orcha — saringan yang diam adalah
 * daftar yang terbaca lengkap padahal tidak.
 */
function barisRabPenanda(array $ubah = []): array
{
    return array_merge([
        'id' => 3,
        'kode' => 'RAB-2611-MZBF',
        'judul' => 'Private Trip Dieng 1 Hari',
        'nama_pelanggan' => 'Bu Eva',
        'whatsapp' => '081234567890',
        'email' => null,
        'provinsi' => 'Jawa Tengah',
        'daerah' => 'Wonosobo',
        'tanggal_mulai' => '2026-11-20',
        'tanggal_pulang' => '2026-11-20',
        'jumlah_hari' => 1,
        'jumlah_malam' => 0,
        'jumlah_peserta' => 11,
        'margin_jenis' => 'persen',
        'margin_nilai' => 10,
        'pembulatan' => 1000,
        'harga_nego' => null,
        'status' => 'selesai',
        'status_label' => 'Selesai',
        'jenis' => 'private',
        'jenis_label' => 'Private Trip',
        'berlaku_sampai' => null,
        'kedaluwarsa' => false,
        'kode_pendaftaran' => null,
        'paket' => null,
        'rekap' => ['jumlah_biaya' => 9, 'sudah_direkap' => 0, 'keadaan' => 'belum', 'perlu' => true],
        'dibuat_oleh' => 'Berto',
        'dibuat_pada' => '2026-11-01T10:00:00+07:00',
        'harga_total_teks' => 'Rp 1.650.000',
        'harga_per_orang_teks' => 'Rp 150.000',
        'untung_teks' => '-Rp 45.000',
        'persen_untung' => -2.8,
        'jumlah_biaya' => 9,
    ], $ubah);
}

/** @param  array<int, array<string, mixed>>  $baris */
function palsukanDaftarRab(array $baris, array $ringkas = []): void
{
    Http::fake(function (Request $r) use ($baris, $ringkas) {
        $jalur = (string) parse_url($r->url(), PHP_URL_PATH);

        if (str_contains($jalur, '/rab/katalog')) {
            return Http::response(['data' => ['provinsi' => ['Jawa Tengah', 'DI Yogyakarta']]]);
        }

        return Http::response([
            'data' => $baris,
            'meta' => [
                'halaman' => 1, 'per_halaman' => 10, 'total' => count($baris), 'halaman_terakhir' => 1,
                'kosakata' => ['status' => [
                    'draf' => 'Draf', 'dikirim' => 'Dikirim ke pelanggan', 'disetujui' => 'Disetujui',
                    'selesai' => 'Selesai', 'batal' => 'Batal',
                ]],
                'ringkas' => array_merge([
                    'jumlah' => count($baris), 'draf' => 0, 'dikirim' => 0, 'disetujui' => 0,
                    'batal' => 0, 'kedaluwarsa' => 0, 'belum_direkap' => 0,
                ], $ringkas),
            ],
        ]);
    });
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
    cache()->forget('orcha.rab.katalog');
    cache()->forget('orcha.perlu-ditindak');
});

/* ==================== 1. JENIS & ATAS NAMA SIAPA ==================== */

test('lencana jenis digambar dari kolom jenis, bukan dari judulnya', function () {
    /*
     | Judulnya SENGAJA berselisih dengan jenisnya.
     |
     | Tulisan "Open Trip" / "Private Trip" yang selama ini terbaca admin di
     | daftar adalah JUDUL yang diketik tangan, sementara saringan jenis di
     | atasnya memakai kolom `jenis`. Dua sumber untuk satu hal: sekali ada
     | yang mengetik judul keliru, daftarnya berbohong tanpa galat apa pun
     | dan hasil saringannya jadi tidak masuk akal.
     */
    palsukanDaftarRab([barisRabPenanda([
        'judul' => 'Open Trip Bromo Sunrise',
        'jenis' => 'private',
        'jenis_label' => 'Private Trip',
        'nama_pelanggan' => 'Bu Eva',
    ])]);

    $layar = Livewire::actingAs(adminRab())->test(OrchaRabList::class);

    // Lencananya ikut kolom, bukan judulnya.
    $layar->assertSeeHtml('class="rb-jenis is-private"')
        ->assertDontSeeHtml('class="rb-jenis is-open"')
        // ...dan atas nama siapa tetap terbaca di baris yang sama.
        ->assertSee('Bu Eva');
});

test('open trip ditandai open, dan namanya berbunyi Umum', function () {
    palsukanDaftarRab([barisRabPenanda([
        'kode' => 'RAB-2610-OPEN', 'judul' => 'Dieng Ceria',
        'jenis' => 'open', 'jenis_label' => 'Open Trip', 'nama_pelanggan' => 'Umum',
    ])]);

    Livewire::actingAs(adminRab())->test(OrchaRabList::class)
        ->assertSeeHtml('class="rb-jenis is-open"')
        ->assertSee('Umum');
});

/* ==================== 2. SUDAH DIJUAL DI PUBLIK? ==================== */

test('paket draf tidak ditandai sudah dijual di publik', function () {
    /*
     | Keadaan ini NYATA: RAB-2611-MZBF di produksi adalah private trip yang
     | punya paket berstatus draf. Paketnya cuma wadah supaya pendaftarannya
     | punya tempat bergantung — bukan barang yang dipajang.
     |
     | Itu sebabnya "punya paket" adalah patokan yang salah, dan kenapa
     | lencananya membaca `tayang`, bukan ada-tidaknya paket.
     */
    palsukanDaftarRab([barisRabPenanda([
        'paket' => ['id' => 6, 'uuid' => 'uuid-6', 'nama' => 'Wadah Pendaftaran', 'status' => 'draf', 'tayang' => false],
        'kode_pendaftaran' => 'OT-2311-MZVT8W',
    ])]);

    /*
     | Yang diperiksa keterangan lencananya, bukan labelnya.
     |
     | "Tayang di publik" juga ada sebagai pilihan di kotak saringan di atas
     | tabel, jadi assertDontSee pada label akan selalu merah — merah karena
     | saringannya, bukan karena barisnya. Keterangan panjangnya hanya ada
     | di baris.
     */
    /*
     | Labelnya menyebut KEADAANNYA, bukan nama status mentahnya: "draf"
     | adalah kosakata orang yang sudah hafal layar paket, sedangkan yang
     | dicari pembaca daftar ini jawaban atas "sudah dijual belum". Status
     | aslinya tetap disebut di keterangan lencananya.
     */
    Livewire::actingAs(adminRab())->test(OrchaRabList::class)
        ->assertSee('Paket belum tayang')
        ->assertSee('belum tampil di halaman publik')
        ->assertSee('(draf)')
        ->assertDontSee('Sudah terbuka di halaman publik');
});

test('paket yang tayang ditandai sudah dijual di publik', function () {
    palsukanDaftarRab([barisRabPenanda([
        'jenis' => 'open', 'jenis_label' => 'Open Trip', 'nama_pelanggan' => 'Umum',
        'paket' => ['id' => 2, 'uuid' => 'uuid-2', 'nama' => 'Open Trip Bromo', 'status' => 'terbit', 'tayang' => true],
    ])]);

    Livewire::actingAs(adminRab())->test(OrchaRabList::class)
        ->assertSee('Tayang di publik')
        // Nama paketnya ikut, supaya jelas yang mana yang dipajang.
        ->assertSeeHtml('Open Trip Bromo');
});

test('RAB yang belum pernah jadi paket mengatakannya', function () {
    palsukanDaftarRab([barisRabPenanda(['paket' => null])]);

    Livewire::actingAs(adminRab())->test(OrchaRabList::class)
        ->assertSee('Belum jadi paket');
});

test('saringan jualan dikirim ke Orcha', function () {
    palsukanDaftarRab([]);

    Livewire::actingAs(adminRab())->test(OrchaRabList::class)->set('filterJualan', 'tayang');

    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/rab?')
        && str_contains(urldecode($r->url()), 'jualan=tayang'));
});

/* ==================== 3. BELUM DIREKAP KEUANGANNYA ==================== */

test('lencana rekap menyebut berapa dari berapa, bukan cuma kata keadaannya', function () {
    // "3 dari 9" menentukan apakah pekerjaannya dikerjakan sekarang atau
    // nanti; kata "sebagian" sendirian tidak memberi tahu apa-apa.
    palsukanDaftarRab([barisRabPenanda([
        'rekap' => ['jumlah_biaya' => 9, 'sudah_direkap' => 3, 'keadaan' => 'sebagian', 'perlu' => true],
    ])]);

    Livewire::actingAs(adminRab())->test(OrchaRabList::class)->assertSee('Rekap 3/9');
});

test('yang belum direkap ditandai, yang sudah lengkap juga', function () {
    palsukanDaftarRab([
        barisRabPenanda(['id' => 3, 'kode' => 'RAB-A',
            'rekap' => ['jumlah_biaya' => 9, 'sudah_direkap' => 0, 'keadaan' => 'belum', 'perlu' => true]]),
        barisRabPenanda(['id' => 4, 'kode' => 'RAB-B',
            'rekap' => ['jumlah_biaya' => 9, 'sudah_direkap' => 9, 'keadaan' => 'lengkap', 'perlu' => true]]),
    ]);

    Livewire::actingAs(adminRab())->test(OrchaRabList::class)
        ->assertSee('Uangnya sudah bergerak tetapi belum satu pun dari 9 baris biaya yang direkap.')
        ->assertSee('Seluruh 9 baris biaya sudah direkap.');
});

test('draf tidak ikut ditandai belum direkap', function () {
    /*
     | Menempelkan "belum direkap" pada SEMUA baris sama dengan tidak
     | menandai apa pun: peringatan yang menyala di mana-mana berhenti
     | dibaca, dan yang benar-benar menggantung ikut tidak terlihat.
     */
    palsukanDaftarRab([barisRabPenanda([
        'status' => 'draf', 'status_label' => 'Draf',
        'rekap' => ['jumlah_biaya' => 9, 'sudah_direkap' => 0, 'keadaan' => 'belum', 'perlu' => false],
    ])]);

    // Keterangan lencananya, bukan labelnya: "Belum direkap" juga ada
    // sebagai pilihan di kotak saringan rekap.
    Livewire::actingAs(adminRab())->test(OrchaRabList::class)
        ->assertSee('Draf')
        ->assertDontSee('Uangnya sudah bergerak');
});

test('RAB tanpa baris biaya tidak terbaca rekapnya lengkap', function () {
    // Rekap kosong yang terbaca "lengkap" adalah kabar baik palsu — dan
    // kabar baik palsu dipercaya justru karena menyenangkan.
    palsukanDaftarRab([barisRabPenanda([
        'jumlah_biaya' => 0,
        'rekap' => ['jumlah_biaya' => 0, 'sudah_direkap' => 0, 'keadaan' => 'tanpa_biaya', 'perlu' => true],
    ])]);

    // Keterangan lencananya, bukan labelnya: "Rekap lengkap" juga ada
    // sebagai pilihan di kotak saringan rekap.
    Livewire::actingAs(adminRab())->test(OrchaRabList::class)
        ->assertSee('Tanpa baris biaya')
        ->assertSee('tidak ada yang bisa direkap')
        ->assertDontSee('baris biaya sudah direkap');
});

test('saringan rekap dikirim ke Orcha', function () {
    palsukanDaftarRab([]);

    Livewire::actingAs(adminRab())->test(OrchaRabList::class)->set('filterRekap', 'belum');

    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/rab?')
        && str_contains(urldecode($r->url()), 'rekap=belum'));
});

test('ubin belum direkap memasang saringannya, dan menekan lagi melepasnya', function () {
    /*
     | Ubinnya memasang DUA saringan: rekap belum DAN status yang uangnya
     | sudah bergerak — karena angka di ubinnya dihitung Orcha dengan kedua
     | syarat itu. Memasang salah satunya saja membuat daftarnya memulangkan
     | jumlah yang berbeda dari angka yang baru saja diklik, dan yang
     | pertama dipercaya orang adalah angka besarnya.
     */
    palsukanDaftarRab([barisRabPenanda()], ['belum_direkap' => 16]);

    $layar = Livewire::actingAs(adminRab())->test(OrchaRabList::class);

    $layar->assertSee('Keuangan belum direkap')->assertSee('16');

    $layar->call('pasangUbin', 'belum_direkap')
        ->assertSet('filterRekap', 'belum')
        ->assertSet('filterStatus', 'selesai');

    expect($layar->instance()->ubinNyala('belum_direkap'))->toBeTrue();

    $layar->call('pasangUbin', 'belum_direkap')
        ->assertSet('filterRekap', '')
        ->assertSet('filterStatus', '');
});

/* ==================== SARINGAN YANG TERSEMBUNYI ==================== */

test('bersihkan saringan ikut melepas jualan dan rekap', function () {
    /*
     | Keduanya hidup di balik tombol "Saringan lainnya" yang terlipat.
     | Saringan yang bekerja tanpa terlihat membuat daftar yang "kurang"
     | terbaca seperti data hilang — dan tombol bersihkan yang menyisakan
     | salah satunya membuatnya tak bisa dilepas sama sekali tanpa
     | mengetik ulang alamatnya.
     */
    palsukanDaftarRab([]);

    $layar = Livewire::actingAs(adminRab())->test(OrchaRabList::class)
        ->set('cari', 'dieng')
        ->set('filterStatus', 'selesai')
        ->set('filterProvinsi', 'Jawa Tengah')
        ->set('filterJenis', 'private')
        ->set('filterJualan', 'tayang')
        ->set('filterRekap', 'belum')
        ->set('filterKedaluwarsa', true);

    // Angka di tombolnya menjelaskan ke mana sisa barisnya pergi; keduanya
    // harus ikut dihitung, kalau tidak angkanya lebih kecil dari kenyataan.
    expect($layar->instance()->jumlahSaringLanjut())->toBe(6);

    $layar->call('bersihkanSaringan')
        ->assertSet('filterJualan', '')
        ->assertSet('filterRekap', '')
        ->assertSet('filterJenis', '')
        ->assertSet('filterProvinsi', '')
        ->assertSet('filterStatus', '')
        ->assertSet('filterKedaluwarsa', false)
        ->assertSet('cari', '');

    expect($layar->instance()->adaSaringan())->toBeFalse();
});

test('layar tidak jatuh saat Orcha belum mengirim penanda baru', function () {
    /*
     | Orcha dan lemon dideploy terpisah, dan selalu ada jendela di mana
     | lemon sudah baru sementara Orcha masih lama. Baris tanpa kunci
     | `rekap` / `paket` tidak boleh menjatuhkan seluruh layar — kehilangan
     | satu lencana jauh lebih ringan daripada halaman yang tidak terbuka.
     */
    $baris = barisRabPenanda();
    unset($baris['rekap'], $baris['paket']);
    palsukanDaftarRab([$baris]);

    Livewire::actingAs(adminRab())->test(OrchaRabList::class)
        ->assertOk()
        ->assertSee('RAB-2611-MZBF')
        ->assertSee('Belum jadi paket');
});
