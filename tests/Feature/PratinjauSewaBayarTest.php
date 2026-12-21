<?php

/*
 | ALAT UKUR, bukan penjaga: ia menulis tangkapan HTML layar Detail Sewa ke
 | public/pratinjau supaya bisa dipotret dan DIUKUR di peramban. Tanpa
 | PRATINJAU=1 ia dilewati, jadi suite biasa tidak menyentuhnya.
 |
 |   PRATINJAU=1 php artisan test tests/Feature/PratinjauSewaBayarTest.php
 |   node tests/browser/ukur.mjs http://localhost:8000/pratinjau/sewa-detail-bayar.html \
 |       1440 /tmp/a.png tests/browser/periksa-rapi.js 900
 |
 | Dua hal yang sudah memakan waktu dan akan memakannya lagi:
 |
 | 1. Alamat aset ditulis ulang DI SINI, ke porta server. @vite dan Livewire
 |    menulis URL absolut dari APP_URL (http://localhost, tanpa porta); tanpa
 |    penulisan ulang, skripnya tidak termuat, Alpine mati, dan halamannya
 |    tetap melaporkan angka nol — lolos sebagai "bersih" tanpa terukur.
 |
 | 2. Halaman ini berat, dan periksa-rapi.js membandingkan pasangan elemen.
 |    Chrome headless yang sudah dipakai sekali untuk halaman ini kerap
 |    menggantung pada pengukuran BERIKUTNYA. Nyalakan Chrome baru tiap
 |    pengukuran; itu bukan kehati-hatian berlebihan, itu yang membedakan
 |    hasil keluar dari menunggu sepuluh menit tanpa apa pun.
 */

use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

require_once __DIR__.'/OrchaLengkapiPesertaTest.php';

function sewaPratinjau(array $ubah = []): array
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

test('tulis pratinjau detail sewa', function (string $nama, string $tanya) {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    $sewa = sewaPratinjau([
        'vendor' => ['id' => 2, 'nama' => 'CV Rejeki Transport', 'whatsapp' => '0813'],
        'vendor_ditentukan' => true, 'modal' => 350000, 'untung_kotor' => 150000,
        'tagihan' => [
            'total' => 500000, 'sudah' => 150000, 'sisa' => 350000,
            'dp' => 150000, 'lunas' => false, 'jenis_disarankan' => 'pelunasan',
        ],
        'pembayaran_diterima' => [
            ['jenis' => 'dp', 'label' => 'DP', 'nominal' => 150000, 'berkas' => 1],
        ],
    ]);

    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => $sewa]),
        '*/penyewaan*' => Http::response(['data' => [$sewa], 'meta' => []]),
        '*/rujukan*' => Http::response(['data' => [
            'jenis_pembayaran' => ['dp' => 'DP', 'pelunasan' => 'Pelunasan', 'tambahan' => 'Tambahan'],
            'status_penyewaan' => ['baru' => 'Baru', 'dp_masuk' => 'DP masuk', 'berjalan' => 'Berjalan'],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5'.$tanya)->assertOk()->getContent();

    /*
     | SATU halaman per uji, dan itu bukan selera.
     |
     | Livewire menyuntikkan livewire.js sekali per daur hidup. Dua halaman
     | diambil dalam SATU uji, yang kedua keluar tanpa skripnya — Alpine
     | tidak pernah jalan, seluruh x-cloak tetap tersembunyi, dan halamannya
     | tetap melaporkan angka yang kelihatan sah. Sudah terjadi: tangkapan
     | bertab terukur "BERSIH" sementara ketiga panelnya tidak pernah
     | terbentuk. Ditegaskan di bawah supaya tidak terulang diam-diam.
     */
    expect($isi)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/sewa-detail-'.$nama.'.html',
        str_replace('http://localhost/', rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/', $isi)
    );

    expect(filesize($dir.'/sewa-detail-'.$nama.'.html'))->toBeGreaterThan(20000);
})->with([
    'borang tertutup' => ['tutup', ''],
    'borang bayar terbuka' => ['bayar', '?bayar=1'],
]);
