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

test('tulis pratinjau layar sewa lainnya', function (string $nama, string $alamat) {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    $sewa = sewaPratinjau([
        'vendor' => ['id' => 2, 'nama' => 'CV Rejeki Transport', 'whatsapp' => '0813'],
        'vendor_ditentukan' => true, 'modal' => 350000,
        'kilometer_awal' => 84120, 'diserahkan_pada' => '2026-08-26T08:00:00+07:00',
        'kondisi_awal' => ['bodi_depan' => 'baik', 'ban_depan' => 'baik'],
        'kondisi_akhir' => ['bodi_depan' => 'lecet'],
        'kerusakan_baru' => [['bagian' => 'Bodi depan', 'dari' => 'Baik', 'jadi' => 'Lecet / minor',
            'kunci' => 'bodi_depan', 'tarif' => 250000]],
    ]);

    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => $sewa]),
        '*/penyewaan*' => Http::response(['data' => [$sewa], 'meta' => []]),
        '*/kendaraan*' => Http::response(['data' => [
            ['id' => 1, 'nama' => 'Toyota Avanza', 'sebutan' => 'Avanza (matic)', 'kapasitas' => 6,
                'jenis_label' => 'Mobil keluarga', 'lepas_kunci' => true,
                'lepas_kunci_label' => 'Boleh lepas kunci', 'sopir_label' => 'Sopir opsional',
                'transmisi_tersedia' => ['Manual', 'Matic']],
        ]]),
        '*/rujukan*' => Http::response(['data' => [
            'jenis_pembayaran' => ['dp' => 'DP', 'pelunasan' => 'Pelunasan'],
            'status_penyewaan' => ['baru' => 'Baru', 'dp_masuk' => 'DP masuk'],
            'kondisi_pemeriksaan' => ['baik' => 'Baik', 'lecet' => 'Lecet / minor'],
            // Tanpa ini tabel pemeriksaan tergambar KOSONG, dan isian
            // ringkasnya tidak pernah terbentuk — tak ada yang terukur.
            'pemeriksaan_kendaraan' => [
                'bodi_depan' => 'Bodi depan', 'bodi_belakang' => 'Bodi belakang',
                'ban_depan' => 'Ban depan', 'interior' => 'Interior',
                'dongkrak' => 'Dongkrak & kunci roda',
            ],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())->get($alamat)->assertOk()->getContent();

    expect($isi)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/sewa-'.$nama.'.html',
        str_replace('http://localhost/', rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/', $isi)
    );

    expect(filesize($dir.'/sewa-'.$nama.'.html'))->toBeGreaterThan(20000);
})->with([
    'catat sewa' => ['baru', '/admin/orcha/penyewaan/baru'],
    'serah terima' => ['serah', '/admin/orcha/penyewaan/5/serah-terima'],
]);

test('tulis pratinjau panel pembatalan', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    $sewa = sewaPratinjau([
        'vendor' => ['id' => 2, 'nama' => 'CV Rejeki Transport', 'whatsapp' => '0813'],
        'vendor_ditentukan' => true, 'modal' => 350000,
    ]);

    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => $sewa]),
        '*/rujukan*' => Http::response(['data' => [
            'status_penyewaan' => ['baru' => 'Baru', 'berjalan' => 'Berjalan', 'batal' => 'Batal'],
            'alasan_pembatalan_sewa' => [
                'unit_tidak_ada' => 'Unit tidak tersedia',
                'vendor_batal' => 'Vendor membatalkan',
                'penyewa_batal' => 'Penyewa membatalkan',
            ],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    /*
     | Dua render komponen yang sama — satu tertutup, satu dengan panelnya
     | terbuka — lalu ISI yang tertutup DITUKAR di dalam halaman penuh.
     |
     | Memotong halaman pada "<script" pertama/terakhir pernah dicoba dan
     | SALAH: separuh skrip halaman ikut terbuang, Alpine tidak pernah
     | jalan, dan alat ukur menandainya TIDAK SAH. Menukar isi komponennya
     | membiarkan seluruh sisa halaman — gaya maupun skrip — utuh.
     */
    $tutup = Livewire::actingAs(adminPeserta())
        ->test(\App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5]);

    $buka = Livewire::actingAs(adminPeserta())
        ->test(\App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('ubahStatus', 'batal');

    expect($buka->get('borangBatal'))->toBeTrue();

    // Buang tag akarnya: wire:id dan wire:snapshot berbeda tiap render,
    // isinya tidak.
    $inti = static function (string $html): string {
        $html = trim($html);

        return substr($html, strpos($html, '>') + 1, -strlen('</div>'));
    };

    $penuh = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    $sebelum = $inti($tutup->html());
    expect(substr_count($penuh, $sebelum))->toBe(1);

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/sewa-batal.html',
        str_replace(
            'http://localhost/',
            rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
            str_replace($sebelum, $inti($buka->html()), $penuh)
        )
    );

    expect(file_get_contents($dir.'/sewa-batal.html'))->toContain('sw-batal-kepala');
});

test('tulis pratinjau rekap pembatalan', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    Http::fake([
        '*/penyewaan/rekap-pembatalan*' => Http::response(['data' => [
            'dari' => '2026-09-22', 'sampai' => '2026-12-21',
            'jumlah_batal' => 12, 'jumlah_pesanan' => 80,
            'per_alasan' => [
                ['alasan' => 'unit_tidak_ada', 'label' => 'Unit tidak tersedia', 'jumlah' => 7],
                ['alasan' => 'penyewa_batal', 'label' => 'Penyewa membatalkan', 'jumlah' => 3],
                ['alasan' => 'vendor_batal', 'label' => 'Vendor membatalkan', 'jumlah' => 2],
            ],
            'per_vendor' => [
                ['vendor_id' => 2, 'nama' => 'CV Rejeki Transport', 'jumlah' => 7],
                ['vendor_id' => 5, 'nama' => 'Bali Prima Rent', 'jumlah' => 2],
            ],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/rekap-batal')->assertOk()->getContent();

    expect($isi)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/sewa-rekap-batal.html',
        str_replace(
            'http://localhost/',
            rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
            $isi
        )
    );
});
