<?php

/*
 | ALAT UKUR, bukan penjaga: menulis tangkapan HTML layar Vendor Sewa ke
 | public/pratinjau supaya bisa dipotret dan DIUKUR di peramban. Tanpa
 | PRATINJAU=1 ia dilewati, jadi suite biasa tidak menyentuhnya.
 |
 |   PRATINJAU=1 php artisan test tests/Feature/PratinjauVendorSewaTest.php
 |   node tests/browser/ukur.mjs http://localhost:8000/pratinjau/vendor-sewa.html \
 |       390 /tmp/a.png tests/browser/periksa-rapi.js 844
 |
 | Alamat aset ditulis ulang DI SINI, ke porta server: @vite dan Livewire
 | menulis URL absolut dari APP_URL (http://localhost, tanpa porta), dan tanpa
 | penulisan ulang skripnya tidak termuat, Alpine mati, dan halamannya tetap
 | melaporkan angka nol — lolos sebagai "bersih" tanpa pernah terukur.
 */

use Illuminate\Support\Facades\Http;

require_once __DIR__.'/../Fikstur/sewa-vendor.php';

/** Vendor secukupnya untuk menggambar satu kartu daftar. */
function pvsVendor(array $ubah = []): array
{
    return array_merge([
        'id' => 4, 'nama' => 'PO Sumber Jaya', 'kontak' => '081234000111 (Pak Budi)',
        'provinsi' => 'DI Yogyakarta', 'catatan' => 'Pool di Maguwoharjo, DP 30% H-3',
        'aktif' => true, 'jumlah_unit' => 3, 'sewa_pesanan' => 7,
        'sewa_terakhir' => '2026-12-01', 'sewa_margin_persen' => 24.5,
        'diubah_pada' => '2026-12-20T08:00:00+07:00',
    ], $ubah);
}

function pvsTulis(string $nama, string $isi): void
{
    /*
     | Livewire menyuntikkan livewire.js sekali per daur hidup. Dua halaman
     | diambil dalam SATU uji, yang kedua keluar tanpa skripnya — Alpine tidak
     | pernah jalan, seluruh x-cloak tetap tersembunyi, dan halamannya tetap
     | melaporkan angka yang kelihatan sah. Ditegaskan supaya tidak terulang
     | diam-diam.
     */
    expect($isi)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/'.$nama.'.html',
        str_replace('http://localhost/', rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/', $isi)
    );

    expect(filesize($dir.'/'.$nama.'.html'))->toBeGreaterThan(20000);
}

test('tulis pratinjau daftar vendor sewa', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Tiga keadaan baris dalam satu tangkapan, karena ketiganya tingginya
     | berbeda dan yang diukur justru apakah perbedaan itu meninggalkan lubang:
     | vendor lengkap, vendor tanpa nomor DAN tanpa unit (dua peringatan
     | sekaligus), dan vendor yang sudah dimatikan.
     */
    $daftar = [
        pvsVendor(),
        pvsVendor([
            'id' => 9, 'nama' => 'Sewa Mandiri Jaya Abadi Nusantara', 'kontak' => null,
            'provinsi' => null, 'catatan' => null, 'jumlah_unit' => 0,
            'sewa_pesanan' => 0, 'sewa_margin_persen' => null,
        ]),
        pvsVendor([
            'id' => 12, 'nama' => 'CV Rejeki Transport', 'kontak' => '0813-5555-7777',
            'provinsi' => 'Jawa Tengah', 'catatan' => null, 'aktif' => false,
            'jumlah_unit' => 1, 'sewa_pesanan' => 2, 'sewa_margin_persen' => 8.2,
        ]),
    ];

    Http::fake(['*' => Http::response([
        'data' => $daftar,
        'meta' => [
            'halaman' => 1, 'halaman_terakhir' => 3, 'total' => 23, 'per_halaman' => 10,
            'ringkas' => [
                'semua' => 23, 'aktif' => 19, 'tanpa_kontak' => 4, 'tanpa_unit' => 6,
                'provinsi' => ['Bali', 'DI Yogyakarta', 'Jawa Tengah', 'Jawa Timur'],
            ],
        ],
    ])]);

    $isi = $this->actingAs(jvAdmin())->get('/admin/orcha/vendor-sewa')->assertOk()->getContent();

    // Tangkapan yang isinya bukan yang dikira adalah tangkapan yang diukur
    // dengan tenang lalu disimpulkan salah.
    expect($isi)->toContain('PO Sumber Jaya')
        ->and($isi)->toContain('Tanpa Unit');

    pvsTulis('vendor-sewa', $isi);
});

test('tulis pratinjau rincian vendor sewa', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    $harga = [
        [
            'id' => 11, 'vendor_sewa_id' => 4, 'vendor' => 'PO Sumber Jaya', 'car_id' => 1,
            'unit' => 'Xpander Ultimate', 'unit_sebutan' => 'Mitsubishi Xpander Ultimate 2023',
            'harga_per_hari' => 300_000, 'harga_12_jam' => 250_000, 'harga_per_jam' => null,
            'harga_sopir' => 150_000, 'harga_luar_kota' => 380_000, 'margin_harian' => 33.3,
            'catatan' => 'Belum termasuk tol, parkir, dan uang makan sopir',
            'berlaku_sejak' => '2026-12-01', 'aktif' => true,
        ],
        [
            // Baris kedua sengaja TIMPANG: hanya satu satuan yang dilayani,
            // marginnya tipis, dan sedang tidak dipakai. Ketiganya mengubah
            // tinggi kartunya, dan lubang muncul justru di antara kartu yang
            // tingginya berbeda.
            'id' => 12, 'vendor_sewa_id' => 4, 'vendor' => 'PO Sumber Jaya', 'car_id' => 3,
            'unit' => 'Hiace Premio', 'unit_sebutan' => 'Toyota Hiace Premio 2021',
            'harga_per_hari' => 1_150_000, 'harga_12_jam' => null, 'harga_per_jam' => null,
            'harga_sopir' => null, 'harga_luar_kota' => null, 'margin_harian' => 4.2,
            'catatan' => null, 'berlaku_sejak' => null, 'aktif' => false,
        ],
    ];

    Http::fake(function (\Illuminate\Http\Client\Request $r) use ($harga) {
        $jalur = parse_url($r->url(), PHP_URL_PATH);

        return match (true) {
            str_ends_with($jalur, '/rincian') => Http::response(['data' => [
                'vendor' => pvsVendor(),
                'harga' => $harga,
                'sewa' => [[
                    'id' => 5, 'kode' => 'SK-2512-ABCD', 'nama' => 'Budi Santoso',
                    'kendaraan' => 'Xpander Ultimate', 'tanggal_mulai' => '2026-12-10',
                    'durasi_label' => '3 hari', 'status' => 'selesai', 'status_label' => 'Selesai',
                    'modal' => 900_000, 'modal_teks' => 'Rp 900.000',
                ], [
                    'id' => 6, 'kode' => 'SK-2512-EFGH', 'nama' => 'Siti Rahayu',
                    'kendaraan' => 'Hiace Premio', 'tanggal_mulai' => '2026-12-18',
                    'durasi_label' => '2 hari', 'status' => 'berjalan', 'status_label' => 'Berjalan',
                    'modal' => null, 'modal_teks' => null,
                ]],
                'sewa_jumlah' => 7, 'sewa_tanpa_modal' => 2,
                'belanja' => 4_500_000, 'belanja_teks' => 'Rp 4.500.000',
            ]]),
            str_contains($jalur, '/kendaraan') => Http::response(['data' => [
                ['id' => 1, 'nama' => 'Xpander Ultimate', 'sebutan' => 'Mitsubishi Xpander Ultimate 2023',
                    'tarif' => ['hari' => 450_000, '12jam' => 350_000, 'jam' => 60_000,
                        'luar_kota' => null, 'sopir_per_hari' => 150_000]],
                ['id' => 3, 'nama' => 'Hiace Premio', 'sebutan' => 'Toyota Hiace Premio 2021',
                    'tarif' => ['hari' => 1_200_000, '12jam' => null, 'jam' => null,
                        'luar_kota' => null, 'sopir_per_hari' => null]],
            ], 'meta' => ['total' => 2]]),
            default => Http::response(['data' => [], 'meta' => []]),
        };
    });

    $isi = $this->actingAs(jvAdmin())->get('/admin/orcha/vendor-sewa/4')->assertOk()->getContent();

    expect($isi)->toContain('Mitsubishi Xpander Ultimate 2023')
        ->and($isi)->toContain('Tidak dilayani');

    pvsTulis('vendor-sewa-detail', $isi);
});
