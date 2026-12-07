<?php

use App\Livewire\Pages\Admin\Orcha\Keuangan\KeuanganTripDetail;
use App\Livewire\Pages\Admin\Orcha\Keuangan\KeuanganTripList;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Layar Keuangan Trip: rencana lawan kenyataan, dan siapa yang boleh melihat.
 *
 * Dua hal yang dijaga di sini, dan keduanya menentukan:
 *
 * 1. IZINNYA. Layar ini menyebut untung perusahaan per trip dan seluruhnya.
 *    'akses_orcha' saja TIDAK cukup — kalau cukup, setiap orang yang
 *    menyusun penawaran ikut melihat marginnya, dan itulah sebab fitur ini
 *    dipisah dari RAB & Itinerary sejak awal.
 *
 * 2. ANGKANYA DIGAMBAR, BUKAN DIHITUNG ULANG. Orcha yang merakitnya; lemon
 *    hanya menggambarnya. Dua tempat yang menghitung "untung nyata" suatu
 *    hari akan berselisih, dan selisihnya tidak akan terbaca sebagai bug.
 */
function tripKeuangan(array $ubah = []): array
{
    return array_merge([
        'rab_id' => 12,
        'kode' => 'RAB-2611-BWI',
        'judul' => 'Open Trip Banyuwangi 3H2N',
        'jenis' => 'open',
        'jenis_label' => 'Open Trip',
        'nama_pelanggan' => 'Umum',
        'status' => 'selesai',
        'status_label' => 'Selesai',
        'provinsi' => 'Jawa Timur',
        'daerah' => 'Banyuwangi',
        'tanggal_mulai' => '2026-11-20',
        'tanggal_teks' => '20 Nov 2026',
        'jumlah_hari' => 3,
        'jumlah_malam' => 2,
        'kode_pendaftaran' => 'OT-BWI-01',
        'peserta' => [
            'ada_pendaftaran' => true,
            'target' => 5,
            'minimum' => 5,
            'bep' => 4,
            'terdaftar' => 3,
            'ditagih' => 3,
            'lunas' => 3,
            'jumlah_pendaftaran' => 2,
            'selisih_target' => -2,
            'di_bawah_minimum' => true,
            'di_bawah_bep' => true,
        ],
        'masuk' => [
            'sumber' => 'pendaftaran',
            'rencana' => 7_500_000, 'rencana_teks' => 'Rp 7.500.000',
            'nyata' => 4_500_000, 'nyata_teks' => 'Rp 4.500.000',
            'lunas' => 4_500_000, 'lunas_teks' => 'Rp 4.500.000',
            'belum_lunas' => 0, 'belum_lunas_teks' => 'Rp 0',
            'lain' => 150_000, 'lain_teks' => 'Rp 150.000',
            'total' => 4_650_000, 'total_teks' => 'Rp 4.650.000',
        ],
        'keluar' => [
            'rab' => 6_000_000, 'rab_teks' => 'Rp 6.000.000',
            'tagihan' => 5_800_000, 'tagihan_teks' => 'Rp 5.800.000',
            'dibayar' => 5_000_000, 'dibayar_teks' => 'Rp 5.000.000',
            'kurang_bayar' => 800_000, 'kurang_bayar_teks' => 'Rp 800.000',
            'hemat' => 200_000, 'hemat_teks' => 'Rp 200.000',
        ],
        'untung' => [
            'rencana' => 1_500_000, 'rencana_teks' => 'Rp 1.500.000',
            'nyata' => -1_150_000, 'nyata_teks' => '-Rp 1.150.000',
            'geser' => -2_650_000, 'geser_teks' => 'Rp 2.650.000',
            'rugi' => true,
            'persen' => -19.8,
            'sebab' => [
                'peserta' => -3_000_000, 'peserta_teks' => 'Rp 3.000.000',
                'tagihan' => 200_000, 'tagihan_teks' => 'Rp 200.000',
                'lain' => 150_000, 'lain_teks' => 'Rp 150.000',
                'sisa' => 0, 'sisa_teks' => 'Rp 0',
            ],
        ],
        'rekap' => [
            'jumlah_baris' => 6, 'sudah_direkap' => 6,
            'lengkap' => true, 'terkunci' => false, 'bayar_tanpa_bukti' => 0,
        ],
    ], $ubah);
}

function ringkasKeuangan(array $ubah = []): array
{
    return array_merge([
        'jumlah_trip' => 9,
        'trip_rugi' => 2,
        'trip_di_bawah_minimum' => 1,
        'trip_rekap_lengkap' => 6,
        'masuk_rencana' => 118_400_000, 'masuk_rencana_teks' => 'Rp 118.400.000',
        'masuk_nyata' => 104_900_000, 'masuk_nyata_teks' => 'Rp 104.900.000',
        'masuk_lunas' => 98_000_000, 'masuk_lunas_teks' => 'Rp 98.000.000',
        'masuk_belum_lunas' => 6_900_000, 'masuk_belum_lunas_teks' => 'Rp 6.900.000',
        'masuk_lain' => 3_150_000, 'masuk_lain_teks' => 'Rp 3.150.000',
        'masuk_total' => 108_050_000, 'masuk_total_teks' => 'Rp 108.050.000',
        'keluar_rab' => 107_000_000, 'keluar_rab_teks' => 'Rp 107.000.000',
        'keluar_tagihan' => 104_600_000, 'keluar_tagihan_teks' => 'Rp 104.600.000',
        'keluar_dibayar' => 92_300_000, 'keluar_dibayar_teks' => 'Rp 92.300.000',
        'kurang_bayar' => 12_300_000, 'kurang_bayar_teks' => 'Rp 12.300.000',
        'untung_rencana' => 11_400_000, 'untung_rencana_teks' => 'Rp 11.400.000',
        'untung_nyata' => 3_450_000, 'untung_nyata_teks' => 'Rp 3.450.000',
        'geser' => -7_950_000, 'geser_teks' => 'Rp 7.950.000',
        'persen' => 3.3,
        'sebab' => [
            'peserta' => -13_500_000, 'peserta_teks' => 'Rp 13.500.000',
            'tagihan' => 2_400_000, 'tagihan_teks' => 'Rp 2.400.000',
            'lain' => 3_150_000, 'lain_teks' => 'Rp 3.150.000',
            'sisa' => 0, 'sisa_teks' => 'Rp 0',
        ],
    ], $ubah);
}

/** @param  array<int, array<string, mixed>>  $daftar */
function palsukanKeuangan(array $daftar, ?array $ringkas = null, ?array $rincian = null): void
{
    Http::fake(function (Request $r) use ($daftar, $ringkas, $rincian) {
        $jalur = (string) parse_url($r->url(), PHP_URL_PATH);

        if (preg_match('#/rab/keuangan-trip/\d+$#', $jalur)) {
            return Http::response(['data' => $rincian ?? ($daftar[0] ?? [])]);
        }

        return Http::response([
            'data' => $daftar,
            'meta' => ['total' => count($daftar), 'ringkas' => $ringkas ?? ringkasKeuangan()],
        ]);
    });
}

/** Admin bagian keuangan: akses Orcha DAN izin keuangan trip. */
function adminKeuangan(): \App\Models\User
{
    return adminRab(['akses_orcha', 'view_orcha_keuangan_trip']);
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
    cache()->forget('orcha.perlu-ditindak');
});

/* ========================= SIAPA YANG BOLEH MELIHAT ========================= */

test('akses Orcha saja tidak cukup untuk membuka keuangan trip', function () {
    /*
     | Inti pemisahan fitur ini. Kalau akses_orcha cukup, setiap orang yang
     | menyusun penawaran ikut melihat margin perusahaan — dan layar ini
     | dipisah dari RAB & Itinerary justru supaya tidak begitu.
     */
    palsukanKeuangan([tripKeuangan()]);

    $this->actingAs(adminRab(['akses_orcha']))
        ->get(route('admin.orcha.keuangan-trip'))
        ->assertForbidden();
});

test('bagian keuangan boleh membuka daftar maupun rinciannya', function () {
    palsukanKeuangan([tripKeuangan()]);

    $admin = adminKeuangan();

    $this->actingAs($admin)->get(route('admin.orcha.keuangan-trip'))->assertOk();
    $this->actingAs($admin)->get(route('admin.orcha.keuangan-trip.rincian', 12))->assertOk();
});

test('menunya hanya tampil bagi yang izinnya ada', function () {
    palsukanKeuangan([tripKeuangan()]);

    $this->actingAs(adminKeuangan())
        ->get(route('admin.orcha.keuangan-trip'))
        ->assertSee('Keuangan Trip');

    $this->actingAs(adminRab(['akses_orcha']))
        ->get(route('admin.orcha.rab'))
        ->assertDontSeeHtml(route('admin.orcha.keuangan-trip'));
});

/* ========================= RINGKASAN SELURUH TRIP ========================= */

test('ringkasan seluruh trip menyebut masuk, keluar, dan untung nyatanya', function () {
    palsukanKeuangan([tripKeuangan()]);

    Livewire::actingAs(adminKeuangan())->test(KeuanganTripList::class)
        ->assertSee('Seluruh trip yang sudah jalan')
        ->assertSee('Rp 104.900.000')
        ->assertSee('Rp 3.150.000')
        ->assertSee('Rp 108.050.000')
        ->assertSee('Rp 104.600.000')
        ->assertSee('Rp 12.300.000')
        ->assertSee('Untung nyata')
        ->assertSee('Rp 3.450.000')
        ->assertSee('Rp 11.400.000');
});

test('menyebut sebab pergeseran untungnya, bukan cuma selisihnya', function () {
    /*
     | "Untung rencana 11jt, untung nyata 3jt" adalah kalimat yang membuat
     | orang bertanya, bukan kalimat yang menjawab.
     */
    palsukanKeuangan([tripKeuangan()]);

    Livewire::actingAs(adminKeuangan())->test(KeuanganTripList::class)
        ->assertSee('Kenapa bergeser')
        ->assertSee('Peserta yang mendaftar')
        ->assertSee('Rp 13.500.000')
        ->assertSee('Tagihan vendor')
        ->assertSee('Pemasukan lain');
});

test('mengingatkan bahwa rekap vendornya belum utuh', function () {
    palsukanKeuangan([tripKeuangan()], ringkasKeuangan(['trip_rekap_lengkap' => 4]));

    Livewire::actingAs(adminKeuangan())->test(KeuanganTripList::class)
        ->assertSee('utuh di 4 dari 9 trip')
        ->assertSee('belum final');
});

test('ringkasannya tidak ikut mengecil saat daftarnya disaring', function () {
    palsukanKeuangan([tripKeuangan()]);

    Livewire::actingAs(adminKeuangan())->test(KeuanganTripList::class)
        ->set('cari', 'banyuwangi')
        // Ringkasnya tetap sembilan trip, meski daftarnya tinggal satu.
        ->assertSee('9 trip')
        ->assertSee('tidak mengikuti saringan di bawah');
});

/* ========================= BARIS PER TRIP ========================= */

test('baris trip menyebut peserta nyata lawan target, dan untung nyatanya', function () {
    palsukanKeuangan([tripKeuangan()]);

    Livewire::actingAs(adminKeuangan())->test(KeuanganTripList::class)
        ->assertSee('Open Trip Banyuwangi 3H2N')
        ->assertSee('3 dari 5 target')
        ->assertSee('Jalan di bawah minimum')
        ->assertSee('Impas di 4 peserta')
        ->assertSee('Rp 4.500.000')
        ->assertSee('-Rp 1.150.000')
        ->assertSeeHtml('class="dsb-tabel-angka kt-untung is-rugi"');
});

test('trip tanpa pendaftaran disebut memakai harga penawaran', function () {
    /*
     | Private trip ditagih lewat invoice sendiri. Menyebut pesertanya nol
     | akan membuat setiap private trip tampil "tidak ada yang ikut".
     */
    /*
     | Http::fake DIPANGGIL SEKALI. Panggilan kedua MENAMBAH stub, bukan
     | menggantikannya — yang pertama menang, dan layarnya akan menggambar
     | data lama sementara ujinya tampak sudah mengubahnya.
     */
    $trip = tripKeuangan();
    $trip['jenis'] = 'private';
    $trip['jenis_label'] = 'Private Trip';
    $trip['peserta']['ada_pendaftaran'] = false;
    $trip['peserta']['di_bawah_minimum'] = false;
    $trip['peserta']['di_bawah_bep'] = false;
    $trip['masuk']['sumber'] = 'penawaran';

    palsukanKeuangan([$trip]);

    Livewire::actingAs(adminKeuangan())->test(KeuanganTripList::class)
        ->assertSee('Tanpa pendaftaran')
        ->assertSee('dari penawaran')
        // Dicari lewat kalimat yang hanya ada di BARISnya: "Jalan di bawah
        // minimum" juga nama ubin saringan di atas daftar, dan ubin itu
        // selalu ada — "tidak ada" jadi mustahil dibuktikan lewat kata itu.
        ->assertDontSee('3 dari 5 target');
});

test('ubin saringan memasang dan melepas saringannya', function () {
    palsukanKeuangan([tripKeuangan()]);

    Livewire::actingAs(adminKeuangan())->test(KeuanganTripList::class)
        ->call('pasangUbin', 'rugi')
        ->assertSet('keadaan', 'rugi')
        ->call('pasangUbin', 'rugi')
        ->assertSet('keadaan', '', 'menekan yang menyala melepaskannya');
});

/* ========================= RINCIAN SATU TRIP ========================= */

test('rincian membedah sebab selisih, titik impas, dan pendaftarnya', function () {
    $rincian = tripKeuangan() + [
        'per_kategori' => [[
            'kategori' => 'transportasi', 'label' => 'Transportasi',
            'rab' => 3_000_000, 'rab_teks' => 'Rp 3.000.000',
            'tagihan' => 2_800_000, 'tagihan_teks' => 'Rp 2.800.000',
            'dibayar' => 2_800_000, 'dibayar_teks' => 'Rp 2.800.000',
            'hemat' => 200_000, 'belum_direkap' => 0, 'di_luar_rab' => 0,
            'selisih' => 200_000, 'selisih_teks' => 'Rp 200.000',
        ]],
        'pemasukan' => [[
            'id' => 3, 'nama' => 'Fee booking hotel', 'vendor' => 'Hotel Ketapang',
            'nominal' => 150_000, 'nominal_teks' => 'Rp 150.000',
            'tanggal_teks' => '21 Nov 2026',
        ]],
        'pendaftar' => [[
            'id' => 7, 'kode' => 'OT-2611-AAA', 'nama' => 'Rombongan Bu Rina',
            'jumlah_peserta' => 3, 'peserta_dibayar' => 3, 'status' => 'lunas',
            'status_label' => 'Lunas', 'lunas' => true,
            'omzet' => 4_500_000, 'omzet_teks' => 'Rp 4.500.000',
            'potongan_promo' => 0, 'potongan_rujukan' => 0,
            'tanggal_berangkat' => '2026-11-20',
        ]],
        'simulasi' => [
            ['peserta' => 3, 'modal' => 5_700_000, 'modal_tetap' => 3_000_000, 'pemasukan' => 4_500_000,
                'laba' => -1_200_000, 'modal_teks' => 'Rp 5.700.000', 'pemasukan_teks' => 'Rp 4.500.000', 'laba_teks' => '-Rp 1.200.000'],
            ['peserta' => 4, 'modal' => 6_600_000, 'modal_tetap' => 3_000_000, 'pemasukan' => 6_000_000,
                'laba' => -600_000, 'modal_teks' => 'Rp 6.600.000', 'pemasukan_teks' => 'Rp 6.000.000', 'laba_teks' => '-Rp 600.000'],
            ['peserta' => 5, 'modal' => 7_500_000, 'modal_tetap' => 3_000_000, 'pemasukan' => 7_500_000,
                'laba' => 0, 'modal_teks' => 'Rp 7.500.000', 'pemasukan_teks' => 'Rp 7.500.000', 'laba_teks' => 'Rp 0'],
        ],
        'biaya_tetap' => 3_000_000, 'biaya_tetap_teks' => 'Rp 3.000.000',
        'biaya_variabel' => 3_000_000, 'biaya_variabel_teks' => 'Rp 3.000.000',
        'harga_per_orang' => 1_500_000, 'harga_per_orang_teks' => 'Rp 1.500.000',
    ];

    palsukanKeuangan([], null, $rincian);

    Livewire::actingAs(adminKeuangan())->test(KeuanganTripDetail::class, ['rab' => 12])
        // Spanduk keadaan berdiri sebelum angka mana pun.
        ->assertSee('Trip ini jalan di bawah peserta minimum')
        // Sebab selisihnya.
        ->assertSee('Kenapa bergeser')
        ->assertSee('Peserta yang mendaftar')
        // Biaya rombongan yang tidak ikut menyusut — inti kasusnya.
        ->assertSee('Biaya rombongan (tidak ikut menyusut)')
        ->assertSee('Rp 3.000.000')
        // Titik impas beserta tabelnya.
        ->assertSee('Titik impas (biaya tertutup)')
        ->assertSee('titik impas')
        ->assertSee('yang mendaftar')
        // Pendaftar, kategori biaya, dan pemasukan lain.
        ->assertSee('Rombongan Bu Rina')
        ->assertSee('Transportasi')
        ->assertSee('Fee booking hotel');
});

test('rincian tetap berdiri saat Orcha tidak menyahut', function () {
    Http::fake(fn () => Http::response([], 500));

    Livewire::actingAs(adminKeuangan())->test(KeuanganTripDetail::class, ['rab' => 12])
        ->assertOk()
        ->assertSee('Data Orcha belum bisa ditampilkan');
});
