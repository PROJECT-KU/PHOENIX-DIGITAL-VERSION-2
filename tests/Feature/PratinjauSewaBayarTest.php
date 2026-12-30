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

/**
 * Tukar ISI komponen di dalam halaman penuh — tag akarnya DIPERTAHANKAN.
 *
 * Dipakai panel yang hanya muncul sesudah sebuah PERBUATAN, jadi tidak
 * ada URL yang merendernya.
 *
 * Tag akarnya sengaja tidak ikut ditukar, walau itu berarti wire:snapshot
 * di situ tetap keadaan TERTUTUP. Menukarnya seluruh elemen sudah dicoba
 * dan lebih buruk: html() dari Livewire::test() tidak membawa
 * wire:snapshot sama sekali, jadi di peramban Livewire tidak menemukan
 * snapshot apa pun dan MELEMPAR — alat ukur menandainya TIDAK SAH.
 *
 * BATAS yang harus diingat saat memakai berkasnya: karena snapshot-nya
 * tertutup, tiap medan ber-wire:model akan DIKOSONGKAN saat Livewire
 * mengikat di peramban. Jadi berkas hasilnya sah dipakai mengukur TATA
 * LETAK, dan TIDAK sah dipakai menjawab "apakah medan ini tergambar
 * terisi". Untuk pertanyaan itu pakai halaman sungguhan, seperti ?ubah=1.
 */
function sdTukarKomponen(string $penuh, string $tutup, string $buka): string
{
    $tutup = trim($tutup);
    $buka = trim($buka);

    $isi = fn (string $html) => substr($html, strpos($html, '>') + 1, -strlen('</div>'));

    $sebelum = $isi($tutup);

    expect(substr_count($penuh, $sebelum))->toBe(1);

    return str_replace($sebelum, $isi($buka), $penuh);
}

test('tulis pratinjau detail sewa', function (string $nama, string $tanya, bool $dokuAktif, bool $lunas = false) {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    $sewa = sewaPratinjau([
        'vendor' => ['id' => 2, 'nama' => 'CV Rejeki Transport', 'whatsapp' => '0813'],
        'vendor_ditentukan' => true, 'modal' => 350000, 'untung_kotor' => 150000,
        /*
         | Dua keadaan uang dipratinjau, karena ubin "Total tagihan" sekarang
         | memuat KETERANGAN yang panjangnya berbeda di keduanya: "Lunas — Rp
         | 500.000 sudah masuk" satu baris, sedangkan "Sisa Rp 350.000 · sudah
         | masuk Rp 150.000" dua kali lebih panjang. Yang paling mungkin rusak
         | dan tidak terlihat dari kode: baris itu melebarkan ubin di 390px
         | sampai angka di ubin sebelahnya pecah.
         */
        'tagihan' => $lunas ? [
            'total' => 500000, 'sudah' => 500000, 'sisa' => 0,
            'dp' => 150000, 'lunas' => true, 'jenis_disarankan' => null,
        ] : [
            'total' => 500000, 'sudah' => 150000, 'sisa' => 350000,
            'dp' => 150000, 'lunas' => false, 'jenis_disarankan' => 'pelunasan',
        ],
        /*
         | Keadaannya dp_masuk pada pratinjau yang lunas — di situlah lencana
         | keadaan dibacakan "Sudah dibayar", dan itu yang perlu dilihat:
         | katanya dua kata lebih panjang daripada "DP masuk", dan kotak pilih
         | di sudut kanan kepala punya lebar yang terbatas.
         */
        'status' => $lunas ? 'dp_masuk' : 'baru',
        'status_label' => $lunas ? 'DP masuk' : 'Baru',
        'pembayaran_diterima' => $lunas ? [
            ['jenis' => 'dp', 'label' => 'DP', 'nominal' => 150000, 'berkas' => 1],
            ['jenis' => 'pelunasan', 'label' => 'Pelunasan', 'nominal' => 350000, 'berkas' => 1],
        ] : [
            ['jenis' => 'dp', 'label' => 'DP', 'nominal' => 150000, 'berkas' => 1],
        ],
    ]);

    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => $sewa]),
        '*/penyewaan*' => Http::response(['data' => [$sewa], 'meta' => []]),
        '*/rujukan*' => Http::response(['data' => [
            'jenis_pembayaran' => ['dp' => 'DP', 'pelunasan' => 'Pelunasan', 'tambahan' => 'Tambahan'],
            'status_penyewaan' => ['baru' => 'Baru', 'dp_masuk' => 'DP masuk', 'berjalan' => 'Berjalan'],
            /*
             | Bendera yang menentukan terbit atau tidaknya kartu "Lewat DOKU"
             | di dalam blok Bantu bayar. Dipratinjau DUA-DUANYA: kartu yang
             | hilang mengubah susunan blok itu, dan satu-satunya cara tahu ia
             | tidak meninggalkan lubang adalah mengukur bentuk tanpa kartunya.
             |
             | Sejak 22 Des 2026 TOMBOLNYA sendiri tidak lagi ikut hilang —
             | jalur transfer tetap hidup, dan rekeningnya dikirim di bawah.
             */
            'doku' => ['aktif' => $dokuAktif, 'metode' => [
                ['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)'],
            ]],
            'pembayaran' => [
                'atas_nama' => 'PT ASTHANA CIPTA MANDIRI',
                'rekening_admin' => ['bank' => 'Bank Mandiri', 'nomor' => '1370027110804', 'atas_nama' => null],
            ],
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

    /*
     | Tangkapan yang isinya bukan yang dikira adalah tangkapan yang diukur
     | dengan tenang lalu disimpulkan salah.
     |
     | Hanya saat borang bayarnya TERTUTUP: borang yang terbuka menggantikan
     | seluruh baris ajakan bayar, jadi di situ tombolnya memang tidak ada
     | dan ketiadaannya tidak membuktikan apa pun tentang DOKU.
     */
    if ($tanya === '' && ! $lunas) {
        /*
         | Sejak 22 Des 2026 tombolnya membuka DUA jalur, jadi DOKU yang mati
         | tidak lagi menghilangkannya — fake ini mengirim rekening, dan
         | transfer tetap bisa dilayani dari sini. Itu INTI perubahannya, dan
         | karena itu dijaga pada kedua nilai benderanya.
         |
         | Kartu "Lewat DOKU" sendiri belum tergambar di sini: blok Bantu
         | bayar baru terbit sesudah tombolnya ditekan, dan bentuk terbukanya
         | dipotret oleh "tulis pratinjau Bantu bayar di halaman rincian".
         */
        expect($isi)->toContain('Bantu bayar')
            ->not->toContain('Lewat DOKU');
    }
})->with([
    'borang tertutup' => ['tutup', '', true],
    'borang bayar terbuka' => ['bayar', '?bayar=1', true],
    'DOKU dimatikan di Orcha' => ['doku-mati', '', false],
    'tagihannya sudah lunas' => ['lunas', '', true, true],
]);

test('tulis pratinjau kartu vendor dengan pilihan vendornya', function (string $nama, array $pilihan) {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Panel "Vendor yang punya unit ini" — permintaan pemilik proyek 22 Des
     | 2026. Diukur tersendiri karena bentuknya berbeda jauh dari kartu
     | vendor yang kosong: tiga kartu berdampingan yang masing-masing memuat
     | dua angka uang, di dalam kartu yang sudah memuat borang.
     |
     | Yang paling mungkin rusak dan tidak terlihat dari kode: angka uang
     | pecah dua baris di 390px. Pembacanya menduga digit yang hilang lalu
     | memakainya memutuskan vendor mana yang dipilih.
     */
    $sewa = sewaPratinjau([
        'vendor' => null, 'vendor_ditentukan' => false, 'modal' => null,
        'milik_sendiri' => false,
        'penawaran' => [], 'penawaran_menunggu' => 0,
        'pilihan_vendor' => $pilihan,
    ]);

    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => $sewa]),
        '*/penyewaan*' => Http::response(['data' => [$sewa], 'meta' => []]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5')->assertOk()->getContent();

    expect($isi)->toContain('livewire.js')
        // Penjaga isi: tangkapan yang panelnya tidak terbentuk akan diukur
        // dengan tenang lalu dilaporkan BERSIH.
        ->and($isi)->toContain('Vendor yang punya unit ini');

    // Dan isi yang MEMBEDAKAN kedua keadaan — judulnya sendiri kini terbit
    // di keduanya, jadi ia tidak lagi membuktikan yang mana yang tergambar.
    //
    // Nama vendor baris pertama dipakai sebagai penandanya, bukan "Bayar ke
    // vendor": petak angka itu TIDAK ada pada baris riwayat, jadi penjaga
    // yang memakainya merah untuk tangkapan yang sebenarnya benar.
    $pilihan === []
        ? expect($isi)->toContain('belum pernah disewa lewat vendor mana pun')
        : expect($isi)->toContain($pilihan[0]['nama']);

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/sewa-'.$nama.'.html',
        str_replace('http://localhost/', rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/', $isi)
    );

    expect(filesize($dir.'/sewa-'.$nama.'.html'))->toBeGreaterThan(20000);
})->with([
    // Tiga vendor berangka penuh: bentuk yang paling padat.
    'tiga vendor terdaftar' => ['pilih-vendor', [
        [
            'vendor_id' => 12, 'nama' => 'CV Rejeki Transport', 'kontak' => '0813-5555-7777',
            'provinsi' => 'DI Yogyakarta', 'sumber' => 'terdaftar', 'harga_id' => 1,
            'modal' => 600000, 'untung' => 300000, 'margin_persen' => 33.3,
            'rincian_modal' => [], 'catatan' => null, 'berlaku_sejak' => null,
            'sudah_ditanya' => null, 'sudah_ditanya_label' => null,
        ],
        [
            'vendor_id' => 13, 'nama' => 'PO Sumber Jaya Armada Nusantara',
            'kontak' => '0812-1111-2222', 'provinsi' => 'Jawa Tengah',
            'sumber' => 'terdaftar', 'harga_id' => 2,
            'modal' => 640000, 'untung' => 260000, 'margin_persen' => 28.9,
            'rincian_modal' => [], 'catatan' => 'Minimal 2 hari, sopir menginap ditanggung penyewa',
            'berlaku_sejak' => null, 'sudah_ditanya' => 'bisa', 'sudah_ditanya_label' => 'Bisa',
        ],
        [
            'vendor_id' => 14, 'nama' => 'Hartono Rent', 'kontak' => null,
            'provinsi' => null, 'sumber' => 'terdaftar', 'harga_id' => 3,
            'modal' => null, 'untung' => null, 'margin_persen' => null,
            'rincian_modal' => [], 'catatan' => null, 'berlaku_sejak' => null,
            'sudah_ditanya' => null, 'sudah_ditanya_label' => null,
        ],
    ]],
    // Satu baris riwayat: bentuk yang angkanya TIDAK terhitung, dan yang
    // kalimatnya paling panjang.
    'riwayat saja' => ['pilih-vendor-riwayat', [
        [
            'vendor_id' => 15, 'nama' => 'CV Langganan Lama', 'kontak' => '0856-9999-0000',
            'provinsi' => null, 'sumber' => 'riwayat', 'harga_id' => null,
            'modal' => null, 'untung' => null, 'margin_persen' => null,
            'rincian_modal' => [], 'catatan' => null, 'berlaku_sejak' => null,
            'dipakai' => 4, 'modal_terakhir' => 580000, 'durasi_terakhir' => '2 hari',
            'terakhir_dipakai' => '2026-11-01',
            'sudah_ditanya' => null, 'sudah_ditanya_label' => null,
        ],
    ]],
    /*
     | KOSONG — dan ini keadaan yang paling sering dilihat orang, bukan yang
     | paling jarang: pada pemasangan baru daftar harga vendor masih nol, jadi
     | inilah yang terbit di layar pertama kali. Dulu panelnya tidak terbit
     | sama sekali di sini, dan yang terlihat admin cuma kartu tanpa pilihan —
     | yang dibacanya sebagai fitur yang tidak jalan. Diukur supaya kalimat
     | penjelasnya tidak meninggalkan lubang.
     */
    'belum ada yang punya unitnya' => ['pilih-vendor-kosong', []],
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
        // Tanpa ini panel perkiraan tergambar kosong — dan panel kosong
        // tidak bisa diukur, cuma bisa lolos sebagai bersih.
        '*/penyewaan/cek-bentrok*' => Http::response(['data' => [
            'bentrok' => false, 'jumlah' => 0, 'sampai' => '2027-03-12 08:00', 'pesanan' => [],
            'estimasi' => 1000000,
            'rincian' => [
                ['label' => 'Tarif sewa', 'keterangan' => 'Rp 350.000 × 2 hari', 'jumlah' => 700000],
                ['label' => 'Sopir', 'keterangan' => 'Rp 150.000 × 2 hari', 'jumlah' => 300000],
            ],
        ]]),
        '*/penyewaan*' => Http::response(['data' => [$sewa], 'meta' => []]),
        '*/kendaraan*' => Http::response(['data' => [
            ['id' => 1, 'nama' => 'Toyota Avanza', 'sebutan' => 'Avanza (matic)', 'kapasitas' => 6,
                'jenis_label' => 'Mobil keluarga', 'lepas_kunci' => true,
                'lepas_kunci_label' => 'Boleh lepas kunci', 'sopir_label' => 'Sopir opsional',
                'transmisi_tersedia' => ['Manual', 'Matic'],
                // Bentuk tarif yang BENAR-BENAR dikirim KendaraanResource,
                // lima kunci. Tanpa ini kotak Satuan tergambar dari jalur
                // cadangan dan yang terpotret bukan layar yang sebenarnya.
                'tarif' => ['jam' => 55000, '12jam' => 280000, 'hari' => 350000,
                    'luar_kota' => 500000, 'sopir_per_hari' => 150000]],
        ]]),
        '*/rujukan*' => Http::response(['data' => [
            'jenis_pembayaran' => ['dp' => 'DP', 'pelunasan' => 'Pelunasan'],
            'status_penyewaan' => ['baru' => 'Baru', 'dp_masuk' => 'DP masuk'],
            'kondisi_pemeriksaan' => ['baik' => 'Baik', 'lecet' => 'Lecet / minor'],
            'satuan_sewa' => [
                'jam' => ['label' => 'Per jam', 'satuan' => 'jam', 'maks' => 23],
                '12jam' => ['label' => 'Paket 12 jam', 'satuan' => '× 12 jam', 'maks' => 2],
                'hari' => ['label' => 'Per hari (24 jam)', 'satuan' => 'hari', 'maks' => 30],
            ],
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
    // ?unit=1 supaya panel perkiraannya terbentuk: borang dengan unit
    // kosong memperlihatkan satu kalimat, bukan panel yang perlu diukur.
    'catat sewa' => ['baru', '/admin/orcha/penyewaan/baru?unit=1'],
    'serah terima' => ['serah', '/admin/orcha/penyewaan/5/serah-terima'],
]);

test('tulis pratinjau pita unit bertabrakan', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Keadaan yang belum pernah diukur sama sekali: pita peringatan di atas
     | borang. Ia hanya terbit kalau cek-bentrok menjawab bentrok, jadi tidak
     | ada URL yang merendernya — badan komponennya ditukar ke dalam halaman
     | penuh, sama seperti kartu tuntas.
     */
    Http::fake([
        '*/penyewaan/cek-bentrok*' => Http::response(['data' => [
            'bentrok' => true, 'jumlah' => 1, 'estimasi' => 700000,
            'rincian' => [['label' => 'Tarif sewa', 'keterangan' => 'Rp 350.000 × 2 hari', 'jumlah' => 700000]],
            'pesanan' => [[
                'kode' => 'SK-2212-HFMC6X', 'nama' => 'Pak Hadi', 'status' => 'baru',
                'status_label' => 'Baru', 'mulai' => '2026-12-22 08:00',
                'selesai' => '2026-12-24 08:00',
            ]],
        ]]),
        '*/kendaraan*' => Http::response(['data' => [
            ['id' => 1, 'nama' => 'Toyota Avanza', 'sebutan' => 'Avanza (matic)', 'kapasitas' => 6,
                'jenis_label' => 'Mobil keluarga', 'lepas_kunci' => true,
                'lepas_kunci_label' => 'Boleh lepas kunci', 'sopir_label' => 'Sopir opsional',
                'transmisi_tersedia' => ['Manual', 'Matic'],
                'tarif' => ['jam' => 55000, '12jam' => 280000, 'hari' => 350000,
                    'luar_kota' => 500000, 'sopir_per_hari' => 150000]],
        ]]),
        '*/rujukan*' => Http::response(['data' => [
            'status_penyewaan' => ['baru' => 'Baru', 'dp_masuk' => 'DP masuk'],
            'satuan_sewa' => [
                'hari' => ['label' => 'Per hari (24 jam)', 'satuan' => 'hari', 'maks' => 30],
            ],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = fn () => Livewire::actingAs(adminPeserta())
        ->test(\App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBaru::class);

    $tutup = $isi();
    $buka = $isi()->set('unitId', '1')->set('tanggalMulai', '2026-12-22');

    expect($buka->get('bentrok'))->not->toBeEmpty();

    $penuh = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/baru')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/sewa-bentrok.html',
        str_replace(
            'http://localhost/',
            rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
            sdTukarKomponen($penuh, $tutup->html(), $buka->html())
        )
    );

    // Pitanya harus BENAR-BENAR ada — tangkapan tanpa pita tetap terukur
    // bersih, karena tidak ada apa pun untuk diukur.
    expect(file_get_contents($dir.'/sewa-bentrok.html'))
        ->toContain('SK-2212-HFMC6X')
        // Dan tanggalnya terbaca orang, bukan terbaca mesin.
        ->toContain('22 Des 2026, 08:00')
        ->not->toContain('2026-12-22 08:00');
});

test('tulis pratinjau kartu tuntas beserta Bantu bayar', function (string $nama, string $cara, bool $sudahJadi) {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Keadaan SESUDAH Simpan, dengan panel DOKU terbuka dan tautannya sudah
     | jadi — bentuk terpanjang yang bisa dicapai layar ini.
     |
     | Diukur dari yang terpanjang, bukan dari yang terpendek: panel yang
     | tertutup tidak punya isian, tidak punya tombol sebaris, dan tidak punya
     | URL yang bisa melebarkan halaman. Mengukur bentuk pendek lalu
     | menyimpulkan "rapi" adalah cara paling mudah lolos tanpa menguji apa
     | pun.
     */
    $fake = [
        /*
         | Nominalnya sengaja TIDAK BULAT, dan pokok + kode uniknya ikut —
         | seperti yang benar-benar dipulangkan TagihanDokuHidup::ringkas().
         | Fake berangka bulat membuat baris "Rp x + kode unik y" tidak pernah
         | tergambar, jadi tangkapannya bersih untuk bentuk yang tidak pernah
         | ada di dunia nyata: DOKU selalu menambahkan kode uniknya.
         */
        '*/penyewaan/31/bayar-doku' => Http::response(['data' => [
            'url' => 'https://sandbox.doku.com/checkout/link/INV-SK-2612-ABC123',
            'nominal_teks' => 'Rp 1.500.913', 'metode_label' => 'Virtual Account Mandiri',
            'nominal_pokok' => 1500000, 'kode_unik' => 913,
            'jenis_label' => 'Uang muka', 'invoice' => 'INV-SK-2612-ABC123',
        ]]),
        '*/penyewaan/cek-bentrok*' => Http::response(['data' => ['bentrok' => false]]),
        '*/kendaraan*' => Http::response(['data' => [
            ['id' => 1, 'nama' => 'Toyota Avanza', 'sebutan' => 'Avanza (matic)', 'kapasitas' => 6,
                'jenis_label' => 'Mobil keluarga', 'lepas_kunci' => true,
                'lepas_kunci_label' => 'Boleh lepas kunci', 'sopir_label' => 'Sopir opsional',
                'transmisi_tersedia' => ['Manual', 'Matic'],
                'tarif' => ['jam' => 55000, '12jam' => 280000, 'hari' => 350000,
                    'luar_kota' => 500000, 'sopir_per_hari' => 150000]],
        ]]),
        '*/rujukan*' => Http::response(['data' => [
            'status_penyewaan' => ['baru' => 'Baru', 'dp_masuk' => 'DP masuk'],
            'satuan_sewa' => [
                'jam' => ['label' => 'Per jam', 'satuan' => 'jam', 'maks' => 23],
                'hari' => ['label' => 'Per hari (24 jam)', 'satuan' => 'hari', 'maks' => 30],
            ],
            'doku' => ['aktif' => true, 'metode' => [
                ['kode' => 'VIRTUAL_ACCOUNT_BCA', 'label' => 'Virtual Account BCA'],
                ['kode' => 'VIRTUAL_ACCOUNT_BANK_MANDIRI', 'label' => 'Virtual Account Mandiri'],
                ['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)'],
            ]],
            'pembayaran' => [
                'atas_nama' => 'PT ASTHANA CIPTA MANDIRI',
                'rekening_admin' => ['bank' => 'Bank Mandiri', 'nomor' => '1370027110804', 'atas_nama' => null],
            ],
        ]]),
        // Didaftarkan SEBELUM pola pembuatan pesanan: Http::fake mencocokkan
        // berurutan. Lima juta supaya cicilannya ikut terpotret — di bawah
        // ambang sejuta pilihannya tidak terbit sama sekali, dan tangkapan
        // yang bersih karena isinya tidak ada bukan tangkapan yang
        // membuktikan apa pun.
        //
        // (Polanya tidak ditulis di dalam komentar blok: bintang-garis-miring
        // di tengahnya menutup komentarnya lebih awal. Sudah terjadi.)
        '*/penyewaan/31/angsuran' => Http::response(['data' => [
            // Termin menghitung uang muka sebagai yang pertama; CICILAN
            // tidak. Lantainya 3 termin = 2 cicilan sejak 22 Des 2026, jadi
            // pilihan "2 termin" tidak lagi pernah dikirim Orcha — tangkapan
            // yang memuatnya mengukur tombol yang tidak ada.
            'maks_termin' => 4, 'maks_cicilan' => 3,
            'min_termin' => 3, 'min_cicilan' => 2,
            'boleh_diangsur' => true, 'lunas' => false,
            'total' => 5000000, 'total_teks' => 'Rp 5.000.000', 'alasan' => null,
            'pilihan' => [
                ['jumlah_termin' => 3, 'jumlah_cicilan' => 2, 'termin' => [
                    ['urutan' => 1, 'nominal' => 1500000, 'nominal_teks' => 'Rp 1.500.000', 'jatuh_tempo' => '2026-12-23'],
                    ['urutan' => 2, 'nominal' => 1750000, 'nominal_teks' => 'Rp 1.750.000', 'jatuh_tempo' => '2027-01-20'],
                    ['urutan' => 3, 'nominal' => 1750000, 'nominal_teks' => 'Rp 1.750.000', 'jatuh_tempo' => '2027-03-10'],
                ]],
                ['jumlah_termin' => 4, 'jumlah_cicilan' => 3, 'termin' => [
                    ['urutan' => 1, 'nominal' => 1500000, 'nominal_teks' => 'Rp 1.500.000', 'jatuh_tempo' => '2026-12-23'],
                    ['urutan' => 2, 'nominal' => 1167000, 'nominal_teks' => 'Rp 1.167.000', 'jatuh_tempo' => '2027-01-06'],
                    ['urutan' => 3, 'nominal' => 1167000, 'nominal_teks' => 'Rp 1.167.000', 'jatuh_tempo' => '2027-02-03'],
                    ['urutan' => 4, 'nominal' => 1166000, 'nominal_teks' => 'Rp 1.166.000', 'jatuh_tempo' => '2027-03-10'],
                ]],
            ],
            'rencana' => null,
        ]]),
        '*/penyewaan' => Http::response(['data' => [
            'id' => 31, 'kode' => 'SK-2612-ABC123', 'nama' => 'Bu Sari',
            'nama_kendaraan' => 'Avanza (matic)', 'whatsapp' => '0812-3456-7890',
            'estimasi_biaya' => 5000000, 'jadwal_selesai' => '2027-03-12T08:00:00+07:00',
            // Seperti dikirim PenyewaanResource: lengkap dengan uang mukanya.
            'tagihan' => [
                'total' => 5000000, 'total_teks' => 'Rp 5.000.000',
                'sudah' => 0, 'sudah_teks' => 'Rp 0',
                'sisa' => 5000000, 'sisa_teks' => 'Rp 5.000.000',
                'dp' => 1500000, 'dp_teks' => 'Rp 1.500.000', 'dp_persen' => 30,
                'lunas' => false, 'jenis_disarankan' => 'dp',
            ],
        ]], 201),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ];

    Http::fake($fake);

    $isi = fn () => Livewire::actingAs(adminPeserta())
        ->test(\App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBaru::class);

    $tutup = $isi();

    $buka = $isi()
        ->set('unitId', '1')
        ->set('nama', 'Bu Sari')
        ->set('whatsapp', '0812-3456-7890')
        ->set('lokasiAntar', 'Bandara YIA')
        ->set('tujuan', 'Borobudur')
        ->set('tanggalMulai', '2027-03-10')
        ->call('simpan')
        ->call('pilihCara', in_array($cara, ['cicilan', 'sebagian'], true) ? 'transfer' : $cara);

    if ($cara === 'sebagian') {
        /*
         | Bentuk yang isian nominalnya terbit — satu-satunya jenis yang
         | menambah medan ke blok "Yang ditagih", jadi satu-satunya yang bisa
         | membuktikan medan itu tidak meninggalkan lubang di sebelahnya.
         */
        $buka->set('bantuJenis', 'sebagian');
    }

    if ($cara === 'cicilan') {
        // Bentuk terpanjang blok "Yang ditagih": jadwal tiga terminnya
        // ikut tergambar, lengkap dengan tombol pilih berapa kali.
        $buka->set('bantuJenis', 'cicilan')->set('cicilanTermin', 3);
    }

    if ($cara === 'doku') {
        $buka->set('bantuMetode', 'VIRTUAL_ACCOUNT_BANK_MANDIRI');

        /*
         | Dua bentuk, dua berkas. Yang SUDAH jadi punya blok hijau berisi
         | tautannya; yang BARU DIPILIH tidak punya apa-apa selain kotak
         | channel dan tombolnya — dan justru bentuk kedua itu yang dilihat
         | admin paling lama, karena ia yang terbuka sebelum tombolnya
         | ditekan. Mengukur hanya bentuk pertama membuat lubang di bentuk
         | kedua tidak pernah terlihat; itu persis yang terjadi sampai
         | 22 Des 2026.
         */
        if ($sudahJadi) {
            $buka->call('buatkanTagihan');

            expect($buka->get('tagihanBantu'))->not->toBeEmpty();
        } else {
            expect($buka->get('tagihanBantu'))->toBeEmpty();
        }
    }

    $penuh = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/baru')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/sewa-tuntas-'.$nama.'.html',
        str_replace(
            'http://localhost/',
            rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
            sdTukarKomponen($penuh, $tutup->html(), $buka->html())
        )
    );

    /*
     | Batas berkas ini, supaya tidak dipakai menjawab yang tidak bisa
     | dijawabnya: wire:snapshot di tag akarnya tetap keadaan SEBELUM disimpan
     | (tidak ada URL yang merender kartu tuntas — ia lahir dari perbuatan),
     | jadi di peramban Livewire menghidrasi dari situ lalu MENGOSONGKAN tiap
     | medan yang wire:model-nya menunjuk properti yang menurut snapshot itu
     | masih kosong. Kotak "Mau bayar lewat apa" karena itu terpotret pada
     | pilihan pertamanya, bukan pada yang disetel di sini.
     |
     | Untuk TATA LETAK berkas ini tetap sah — yang diukur kotak, bukan isi
     | pilihannya. Pilihan yang benar-benar terkirim dijaga uji Livewire di
     | OrchaSewaBaruTest, bukan di sini.
     */

    /*
     | Isinya harus BENAR-BENAR ada di berkasnya.
     |
     | Tangkapan yang kehilangan panelnya tetap terukur "bersih" — bukan
     | karena rapi, melainkan karena tidak ada apa pun untuk diukur. Itu sudah
     | terjadi di repo ini pada popup foto bukti, dan sempat dilaporkan
     | sebagai bersih.
     */
    $berkas = file_get_contents($dir.'/sewa-tuntas-'.$nama.'.html');

    expect($berkas)->toContain('SK-2612-ABC123');

    // Uang mukanya DISEBUT angkanya di ketiga tangkapan: itu inti perubahan
    // 22 Des 2026, dan tangkapan tanpa angkanya tidak membuktikannya.
    expect($berkas)->toContain('Yang ditagih sekarang');

    if ($cara === 'transfer') {
        expect($berkas)->toContain('1370027110804')
            ->toContain('PT ASTHANA CIPTA MANDIRI')
            ->toContain('Rp 1.500.000');
    } elseif ($cara === 'cicilan') {
        expect($berkas)->toContain('Rp 1.750.000')
            ->toContain('Cicilan ke-2');
    } elseif ($cara === 'sebagian') {
        expect($berkas)->toContain('sw-bantu-nominal')
            // Isiannya hidup DI DALAM kartu nominal, bukan di medan terpisah
            // di bawahnya — penandanya kelas kartu itu, bukan labelnya.
            ->toContain('sw-ditagih-angka');
    } elseif ($sudahJadi) {
        expect($berkas)->toContain('sandbox.doku.com')
            ->toContain('Virtual Account Mandiri')
            /*
             | Dua hal yang diminta pemilik proyek 22 Des 2026 dan sebelumnya
             | TIDAK ada di tangkapan ini: asal angkanya (pokok + kode unik)
             | dan tombol menyalin tautannya. Ditegaskan di sini supaya
             | keduanya benar-benar IKUT TERUKUR, bukan cuma diuji sebagai
             | potongan HTML — yang diukur ketujuh angka hanya yang tergambar.
             */
            ->toContain('<span class="lbl">Asalnya</span>')
            ->toContain('+ 913')
            ->toContain('Salin tautan');
    } else {
        // Bentuk sebelum tombolnya ditekan: kotak channel dan tombolnya ada,
        // blok hijau tautannya BELUM. Keduanya ditegaskan — berkas yang
        // kehilangan panelnya juga tidak memuat 'sandbox.doku.com'.
        expect($berkas)->toContain('sw-doku-samping')
            ->toContain('Mau bayar lewat apa')
            ->not->toContain('sandbox.doku.com');
    }
})->with([
    // Satu berkas per bentuk: kelimanya tidak bisa terbuka bersamaan, dan
    // yang tidak dipotret tidak pernah diukur.
    'jalur transfer' => ['transfer', 'transfer', false],
    'jalur DOKU, tautannya sudah jadi' => ['doku', 'doku', true],
    'jalur DOKU, baru dipilih' => ['doku-kosong', 'doku', false],
    'jadwal cicilan' => ['cicilan', 'cicilan', false],
    'nominal disebut sendiri' => ['sebagian', 'sebagian', false],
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
    $penuh = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/sewa-batal.html',
        str_replace(
            'http://localhost/',
            rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
            sdTukarKomponen($penuh, $tutup->html(), $buka->html())
        )
    );

    expect(file_get_contents($dir.'/sewa-batal.html'))->toContain('sw-batal-kepala');
});

/*
 | Batas berkas sewa-batal.html, supaya tidak dipakai menjawab pertanyaan
 | yang tidak bisa dijawabnya.
 |
 | Panel pembatalan dibuka oleh sebuah PERBUATAN, jadi tidak ada URL yang
 | merendernya — badan komponennya ditukar ke dalam halaman penuh, dan
 | wire:snapshot di tag akarnya tetap keadaan TERTUTUP. Di peramban
 | Livewire menghidrasi dari situ lalu MENGOSONGKAN kembali tiap medan
 | yang wire:model-nya menunjuk properti yang menurut snapshot itu masih
 | kosong.
 |
 | Untuk panel ini akibatnya bisa diterima — satu-satunya isiannya memang
 | kosong saat dibuka — jadi TATA LETAKNYA sah diukur dari berkas itu.
 | Yang TIDAK sah: apakah sebuah medan tergambar terisi. Untuk pertanyaan
 | itu pakai halaman sungguhan, seperti ?ubah=1 di bawah.
 */

test('tulis pratinjau rekap pembatalan', function (string $nama, array $data) {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    Http::fake([
        '*/penyewaan/rekap-pembatalan*' => Http::response(['data' => $data]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/rekap-batal')->assertOk()->getContent();

    expect($isi)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/'.$nama.'.html',
        str_replace(
            'http://localhost/',
            rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
            $isi
        )
    );
})->with([
    /*
     | DUA keadaan, dan yang kedua justru yang dipotret pemilik proyek.
     |
     | Rentang yang sama sekali kosong dulu menggambar DUA tabel yang
     | isinya cuma judul kolom — dan itu bentuk yang tidak pernah diukur
     | karena pratinjaunya selalu berisi data. Keadaan kosong di layar
     | mana pun wajib ikut dipotret; ia yang paling sering dilihat pada
     | pemasangan baru.
     */
    'berisi' => ['sewa-rekap-batal', [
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
    ]],
    'kosong' => ['sewa-rekap-batal-kosong', [
        'dari' => '2026-09-22', 'sampai' => '2026-12-21',
        'jumlah_batal' => 0, 'jumlah_pesanan' => 0,
        'per_alasan' => [], 'per_vendor' => [],
    ]],
]);

test('tulis pratinjau daftar penyewaan', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    $baris = function (int $i, array $ganti = []) {
        return array_merge(sewaPratinjau(), [
            'id' => $i,
            'kode' => 'SW-000'.$i,
        ], $ganti);
    };

    Http::fake([
        '*/penyewaan*' => Http::response([
            'data' => [
                $baris(1, ['tagihan' => ['sudah' => 0, 'sisa' => 500000,
                    'sisa_teks' => 'Rp 500.000', 'lunas' => false]]),
                $baris(2, ['tagihan' => ['sudah' => 200000, 'sisa' => 300000,
                    'sisa_teks' => 'Rp 300.000', 'lunas' => false],
                    'nama' => 'Siti Aminah', 'status' => 'berjalan', 'status_label' => 'Berjalan',
                    'nama_kendaraan' => 'Innova Reborn', 'vendor' => ['id' => 2, 'nama' => 'CV Rejeki Transport'],
                    'vendor_ditentukan' => true, 'modal' => 600000]),
                $baris(3, ['tagihan' => ['sudah' => 900000, 'sisa' => 0,
                    'sisa_teks' => 'Rp 0', 'lunas' => true],
                    'nama' => 'Pak Hendra', 'status' => 'selesai', 'status_label' => 'Selesai',
                    'nama_kendaraan' => 'Hiace Commuter', 'vendor' => ['id' => 5, 'nama' => 'Bali Prima Rent'],
                    'vendor_ditentukan' => true, 'modal' => 900000]),
                $baris(4, ['nama' => 'Ibu Wayan', 'status' => 'batal', 'status_label' => 'Batal',
                    'alasan_pembatalan_label' => 'Unit tidak tersedia']),
            ],
            'meta' => ['total' => 4, 'per_halaman' => 10, 'halaman' => 1, 'halaman_terakhir' => 1],
        ]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan')->assertOk()->getContent();

    expect($isi)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/sewa-daftar.html',
        str_replace(
            'http://localhost/',
            rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
            $isi
        )
    );
});

test('tulis pratinjau borang ubah pesanan', function (string $nama, array $tambah) {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    $sewa = sewaPratinjau(array_merge([
        'nama' => 'Budi Santoso', 'whatsapp' => '081234567890',
        'tanggal_mulai' => '2027-03-10T00:00:00+07:00', 'jam_mulai' => '08:00',
        'lokasi_antar' => 'Bandara YIA, Kulon Progo',
        'catatan' => 'Tolong mobilnya yang bersih ya.',
        'catatan_internal' => 'Pernah telat 2 hari, minta jaminan KTP asli.',
        'vendor' => ['id' => 2, 'nama' => 'CV Rejeki Transport', 'whatsapp' => '0813'],
        'vendor_ditentukan' => true, 'modal' => 350000,
    ], $tambah));

    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => $sewa]),
        '*/rujukan*' => Http::response(['data' => [
            'status_penyewaan' => ['baru' => 'Baru', 'berjalan' => 'Berjalan', 'batal' => 'Batal'],
            // Larik, bukan teks — lihat rujukanSewa() di OrchaDashboardTest.
            'satuan_sewa' => [
                'jam' => ['label' => 'Per jam', 'satuan' => 'jam', 'maks' => 23],
                'hari' => ['label' => 'Per hari (24 jam)', 'satuan' => 'hari', 'maks' => 30],
            ],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    /*
     | Halaman SUNGGUHAN lewat ?ubah=1, bukan badan komponen yang ditukar.
     |
     | Menukar badan komponen sudah dicoba dua kali dan dua-duanya salah:
     | menukar ISINYA saja meninggalkan wire:snapshot keadaan tertutup,
     | jadi Livewire menghidrasi lalu MENGOSONGKAN tiap medan — borangnya
     | tergambar kosong padahal berkasnya berisi value="Budi Santoso".
     | Menukar SELURUH elemennya membuang snapshot itu, dan Livewire
     | melempar; alat ukur menandainya TIDAK SAH.
     */
    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5?ubah=1')->assertOk()->getContent();

    expect($isi)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/'.$nama.'.html',
        str_replace(
            'http://localhost/',
            rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
            $isi
        )
    );

    expect($isi)->toContain('sw-bilah-pilih')
        ->toContain('value="Budi Santoso"')
        // Snapshot akarnya menyebut borangnya TERBUKA — itu yang membuat
        // Livewire tidak mengosongkannya lagi di peramban.
        ->not->toContain('borangUbah&quot;:false');
})->with([
    /*
     | DUA keadaan, karena bilah pilihannya berbeda isi di antara keduanya —
     | dan lubang yang diperbaiki putaran ini hanya terlihat kalau keduanya
     | diukur. Lepas kunci: tempat Tujuan diisi kalimat penjelas. Bersopir:
     | medan Tujuan memakan sisa lebar bilahnya.
     */
    'lepas kunci' => ['sewa-ubah', []],
    'bersopir' => ['sewa-ubah-sopir', [
        'dengan_sopir' => true, 'luar_kota' => true, 'tujuan' => 'Bali — Indonesia',
    ]],
]);

/*
 | Bilah massal BELUM bisa dipratinjau, dan itu disengaja dicatat.
 |
 | Ia muncul hanya sesudah ada baris yang dicentang, jadi tidak ada URL
 | yang merendernya — dan penukaran badan komponen yang dipakai panel
 | pembatalan tidak bisa dipakai di sini: isi komponen daftar BERBEDA
 | antara Livewire::test() dan GET halaman sungguhan (paginasinya menulis
 | URL permintaan), jadi potongannya tidak pernah ketemu.
 |
 | Akibatnya tata letak bilah itu belum pernah diukur di peramban.
 | Tercatat di docs/RENCANA.md; jangan menyatakannya "rapi" sampai
 | terukur.
 */

test('tulis pratinjau rencana cicilan di halaman Bantu bayar', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Panel cicilan di halaman detail, dengan jadwal tiga termin yang salah
     | satunya sudah LUNAS dan satunya TELAT — bentuk terpanjang sekaligus
     | yang paling banyak warnanya. Jadwal yang semua terminnya "menunggu"
     | tidak pernah menguji lencana statusnya.
     */
    $sewa = sewaPratinjau([
        'vendor' => ['id' => 2, 'nama' => 'CV Rejeki Transport', 'whatsapp' => '0813'],
        'vendor_ditentukan' => true, 'modal' => 3000000,
        'estimasi_biaya' => 5000000, 'total_tagihan' => 5000000,
        'tagihan' => [
            'total' => 5000000, 'total_teks' => 'Rp 5.000.000',
            'sudah' => 1500000, 'sudah_teks' => 'Rp 1.500.000',
            'sisa' => 3500000, 'sisa_teks' => 'Rp 3.500.000',
            'dp' => 1500000, 'dp_teks' => 'Rp 1.500.000', 'dp_persen' => 30,
            'lunas' => false, 'jenis_disarankan' => 'pelunasan',
        ],
    ]);

    Http::fake([
        '*/penyewaan/5/angsuran' => Http::response(['data' => [
            'maks_termin' => 3, 'boleh_diangsur' => true, 'lunas' => false,
            'total' => 5000000, 'total_teks' => 'Rp 5.000.000', 'alasan' => null,
            'pilihan' => [],
            'rencana' => [
                'id' => 9, 'jumlah_termin' => 3, 'jumlah_cicilan' => 2, 'catatan' => null,
                'dibuat_oleh' => 'admin', 'dibuat_pada' => '2026-12-22T09:00:00+07:00',
                'termin' => [
                    ['urutan' => 1, 'nominal' => 1500000, 'nominal_teks' => 'Rp 1.500.000',
                        'jatuh_tempo' => '2026-12-23', 'kurang' => 0, 'status' => 'lunas'],
                    ['urutan' => 2, 'nominal' => 1750000, 'nominal_teks' => 'Rp 1.750.000',
                        'jatuh_tempo' => '2026-12-20', 'kurang' => 1750000, 'status' => 'telat'],
                    ['urutan' => 3, 'nominal' => 1750000, 'nominal_teks' => 'Rp 1.750.000',
                        'jatuh_tempo' => '2027-03-10', 'kurang' => 1750000, 'status' => 'menunggu'],
                ],
            ],
        ]]),
        '*/penyewaan/5*' => Http::response(['data' => $sewa]),
        '*/rujukan*' => Http::response(['data' => [
            'jenis_pembayaran' => ['dp' => 'DP', 'pelunasan' => 'Pelunasan'],
            'status_penyewaan' => ['baru' => 'Baru', 'berjalan' => 'Berjalan'],
            'doku' => ['aktif' => true, 'metode' => [
                ['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)'],
            ]],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $komponen = fn () => Livewire::actingAs(adminPeserta())
        ->test(\App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBantuBayar::class, ['penyewaan' => 5]);

    $tutup = $komponen();

    $buka = $komponen()
        ->set('tautanJenis', 'cicilan');

    $penuh = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5/bantu-bayar')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/sewa-cicilan.html',
        str_replace(
            'http://localhost/',
            rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
            sdTukarKomponen($penuh, $tutup->html(), $buka->html())
        )
    );

    // Isinya harus BENAR-BENAR ada: tangkapan yang kehilangan panelnya tetap
    // terukur "bersih" — bukan karena rapi, melainkan karena tidak ada apa
    // pun untuk diukur.
    expect(file_get_contents($dir.'/sewa-cicilan.html'))
        // CICILANNYA yang disebut, bukan terminnya: rencana 3 termin =
        // 2 cicilan, karena uang muka bukan cicilan.
        ->toContain('Dicicil 2× — rencananya berlaku.')
        ->toContain('Cicilan ke-2')
        ->toContain('Telat')
        ->toContain('Lunas');
});

test('tulis pratinjau tautan bayar', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    Http::fake([
        // Tidak bulat, dan pokok + kode uniknya ikut: lihat catatan pada
        // fake bayar-doku di pratinjau kartu tuntas.
        '*/bayar-doku' => Http::response(['data' => [
            'url' => 'https://bayar.orchajourney.com/inv/SW-0001-A7K3',
            'nominal_teks' => 'Rp 250.731',
            'nominal_pokok' => 250000, 'kode_unik' => 731,
        ], 'pesan' => 'Halaman pembayaran dibuatkan.']),
        '*/penyewaan/5*' => Http::response(['data' => sewaPratinjau([
            'nama' => 'Budi Santoso', 'whatsapp' => '081234567890',
            'vendor' => ['id' => 2, 'nama' => 'CV Rejeki Transport', 'whatsapp' => '0813'],
            'vendor_ditentukan' => true, 'modal' => 350000,
        ])]),
        // DOKU hidup, karena halaman ini memeriksanya sebelum menawarkan
        // tautan bayar. Rujukan kosong berarti borangnya tidak pernah terbuka
        // dan pratinjaunya tertulis sebagai halaman tanpa borang — bersih,
        // dan salah.
        '*/rujukan*' => Http::response(['data' => [
            'doku' => ['aktif' => true, 'metode' => [
                ['kode' => 'VIRTUAL_ACCOUNT_BANK_MANDIRI', 'label' => 'Virtual Account Mandiri'],
                ['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)'],
            ]],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $tutup = Livewire::actingAs(adminPeserta())
        ->test(\App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBantuBayar::class, ['penyewaan' => 5]);

    $buka = Livewire::actingAs(adminPeserta())
        ->test(\App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('buatkanTautan');

    $penuh = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5/bantu-bayar')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/sewa-tautan.html',
        str_replace(
            'http://localhost/',
            rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
            sdTukarKomponen($penuh, $tutup->html(), $buka->html())
        )
    );

    expect(file_get_contents($dir.'/sewa-tautan.html'))
        ->toContain('bayar.orchajourney.com')
        ->toContain('<span class="lbl">Asalnya</span>')
        ->toContain('+ 731')
        ->toContain('Salin tautan');
});

test('tulis pratinjau halaman Bantu bayar', function (string $nama, string $cara) {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Bentuk yang diminta pemilik proyek 22 Des 2026: "Bantu bayar" punya
     | HALAMAN SENDIRI, bukan panel di tengah halaman rincian. Tiga keadaan,
     | tiga berkas: yang tidak dipotret tidak pernah diukur, dan ketiganya
     | tidak bisa terbuka bersamaan.
     */
    Http::fake([
        // DIDAFTARKAN SEBELUM pola penyewaan, dan itu yang menentukan.
        //
        // Http::fake mencocokkan BERURUTAN, dan pola penyewaan di bawah ini
        // berbintang di ujung — ia ikut cocok dengan alamat angsuran. Selama
        // ia di atas, jawaban angsuran TIDAK PERNAH dipakai. Yang terjadi
        // bukan uji merah melainkan tangkapan yang kehilangan satu barisnya:
        // "Belum bisa dicicil ..." tidak pernah tergambar, jadi tidak pernah
        // ikut terukur. Ketahuan 22 Des 2026 saat memeriksa apakah kalimat
        // penolakan yang baru muat di layar.
        //
        // Komentarnya SATU BARIS, bukan blok: teksnya menyebut pola yang
        // memuat bintang-garis-miring, dan urutan itu menutup komentar blok
        // di tengah kalimat. Sudah terjadi di berkas ini.
        '*/angsuran' => Http::response(['data' => [
            'boleh_diangsur' => false, 'lunas' => false, 'maks_termin' => 0,
            'total' => 500000, 'total_teks' => 'Rp 500.000', 'pilihan' => [], 'rencana' => null,
            /*
             | Kalimat penolakan TERPANJANG yang benar-benar dikirim Orcha —
             | sejak 22 Des 2026 ia menyebut tanggal dan sisa harinya, bukan
             | cuma aturannya. Fake yang memakai kalimat pendek membuat
             | tangkapannya mengukur bentuk yang tidak pernah muncul di layar
             | sungguhan, dan pembungkusan barisnya yang paling berat justru
             | tidak pernah teruji.
             */
            'alasan' => 'Sewanya mulai 24 Desember 2026, tinggal 1 hari. '
                .'Waktunya cuma cukup untuk 1 cicilan, sedangkan paling sedikit 2.',
        ]]),
        '*/penyewaan/5*' => Http::response(['data' => sewaPratinjau([
            'nama' => 'Budi Santoso', 'whatsapp' => '081234567890',
            'tagihan' => [
                'total' => 500000, 'total_teks' => 'Rp 500.000',
                'sudah' => 0, 'sudah_teks' => 'Rp 0',
                'sisa' => 500000, 'sisa_teks' => 'Rp 500.000',
                'dp' => 150000, 'dp_teks' => 'Rp 150.000', 'dp_persen' => 30,
                'lunas' => false,
            ],
        ])]),
        // Rujukan LENGKAP: rekening DAN DOKU. Fake yang kehilangan salah
        // satunya membuat kartu jalurnya tidak terbit, dan tangkapan tanpa
        // kartunya terukur bersih tanpa mengukur apa pun.
        '*/rujukan*' => Http::response(['data' => [
            'jenis_pembayaran' => ['dp' => 'DP', 'pelunasan' => 'Pelunasan'],
            'status_penyewaan' => ['baru' => 'Baru', 'berjalan' => 'Berjalan'],
            'doku' => ['aktif' => true, 'metode' => [
                ['kode' => 'VIRTUAL_ACCOUNT_BANK_MANDIRI', 'label' => 'Virtual Account Mandiri'],
                ['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)'],
            ]],
            'pembayaran' => [
                'atas_nama' => 'PT ASTHANA CIPTA MANDIRI',
                'rekening_admin' => ['bank' => 'Bank Mandiri', 'nomor' => '1370027110804', 'atas_nama' => null],
            ],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $komponen = fn () => Livewire::actingAs(adminPeserta())
        ->test(\App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBantuBayar::class, ['penyewaan' => 5]);

    $tutup = $komponen();
    $buka = $komponen();

    if ($cara !== '') {
        $buka->call('pilihCaraTautan', $cara)->assertSet('tautanCara', $cara);
    }

    $penuh = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5/bantu-bayar')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/'.$nama.'.html',
        str_replace(
            'http://localhost/',
            rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
            sdTukarKomponen($penuh, $tutup->html(), $buka->html())
        )
    );

    $berkas = file_get_contents($dir.'/'.$nama.'.html');

    // Kepala, ringkasan pesanan, dan KEDUA kartu jalur ada di ketiga berkas.
    expect($berkas)->toContain('Bantu bayar')
        ->toContain('SW-0001')
        ->toContain('Transfer bank')
        ->toContain('Lewat DOKU')
        ->toContain('Yang ditagih');

    if ($cara === 'transfer') {
        expect($berkas)->toContain('1370027110804')
            ->toContain('PT ASTHANA CIPTA MANDIRI');
    } elseif ($cara === 'doku') {
        expect($berkas)->toContain('Mau bayar lewat apa')
            ->toContain('sw-doku-samping');
    } else {
        // Belum memilih: tidak ada panel jalur sama sekali.
        expect($berkas)->not->toContain('1370027110804')
            ->not->toContain('Mau bayar lewat apa');
    }

    // Kartu "uangnya sudah masuk" ada di KETIGANYA — mencatat uang tidak
    // menunggu satu pun jalur bayar dipilih, apalagi hidup.
    expect($berkas)->toContain('Uangnya sudah masuk?')
        ->toContain('Catat pembayaran');

    /*
     | Kalimat penolakan cicilan BENAR-BENAR tergambar.
     |
     | Sampai 22 Des 2026 ia tidak pernah ada di satu pun tangkapan: fake
     | angsurannya ditelan pola penyewaan di atasnya, jadi barisnya hilang
     | tanpa membuat apa pun merah. Tangkapan yang kehilangan satu baris
     | tetap terukur "bersih" — bukan karena rapi, melainkan karena tidak
     | ada apa pun untuk diukur. Penegasan ini yang menutup pintu itu.
     |
     | Dan yang ditegaskan TANGGALNYA, bukan cuma kalimat aturannya: itu
     | bagian yang membuat barisnya panjang, dan panjang itulah yang perlu
     | diukur pembungkusannya.
     */
    expect($berkas)->toContain('Belum bisa dicicil')
        ->toContain('Sewanya mulai 24 Desember 2026, tinggal 1 hari');
})->with([
    'belum memilih jalur' => ['sewa-bantu-bayar', ''],
    'jalur transfer' => ['sewa-bantu-transfer', 'transfer'],
    'jalur DOKU' => ['sewa-bantu-doku', 'doku'],
]);

test('tulis pratinjau borang catat uang masuk di halaman Bantu bayar', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Berkas SENDIRI karena borangnya enam medan dan tidak bisa terbuka
     | bersamaan dengan kartu ajakannya. Yang diukur di sini: enam medan
     | ditambah medan berkas tidak membuat halaman menggulir mendatar, dan
     | kaki borangnya tidak menumpuk tombol di ponsel.
     */
    Http::fake([
        // DIDAFTARKAN SEBELUM pola penyewaan, dan itu yang menentukan.
        //
        // Http::fake mencocokkan BERURUTAN, dan pola penyewaan di bawah ini
        // berbintang di ujung — ia ikut cocok dengan alamat angsuran. Selama
        // ia di atas, jawaban angsuran TIDAK PERNAH dipakai. Yang terjadi
        // bukan uji merah melainkan tangkapan yang kehilangan satu barisnya:
        // "Belum bisa dicicil ..." tidak pernah tergambar, jadi tidak pernah
        // ikut terukur. Ketahuan 22 Des 2026 saat memeriksa apakah kalimat
        // penolakan yang baru muat di layar.
        //
        // Komentarnya SATU BARIS, bukan blok: teksnya menyebut pola yang
        // memuat bintang-garis-miring, dan urutan itu menutup komentar blok
        // di tengah kalimat. Sudah terjadi di berkas ini.
        '*/angsuran' => Http::response(['data' => [
            'boleh_diangsur' => false, 'lunas' => false, 'maks_termin' => 0,
            'total' => 500000, 'total_teks' => 'Rp 500.000', 'pilihan' => [], 'rencana' => null,
            /*
             | Kalimat penolakan TERPANJANG yang benar-benar dikirim Orcha —
             | sejak 22 Des 2026 ia menyebut tanggal dan sisa harinya, bukan
             | cuma aturannya. Fake yang memakai kalimat pendek membuat
             | tangkapannya mengukur bentuk yang tidak pernah muncul di layar
             | sungguhan, dan pembungkusan barisnya yang paling berat justru
             | tidak pernah teruji.
             */
            'alasan' => 'Sewanya mulai 24 Desember 2026, tinggal 1 hari. '
                .'Waktunya cuma cukup untuk 1 cicilan, sedangkan paling sedikit 2.',
        ]]),
        '*/penyewaan/5*' => Http::response(['data' => sewaPratinjau([
            'nama' => 'Budi Santoso', 'whatsapp' => '081234567890',
            'tagihan' => [
                'total' => 500000, 'total_teks' => 'Rp 500.000',
                'sudah' => 0, 'sudah_teks' => 'Rp 0',
                'sisa' => 500000, 'sisa_teks' => 'Rp 500.000',
                'dp' => 150000, 'dp_teks' => 'Rp 150.000', 'dp_persen' => 30,
                'lunas' => false, 'jenis_disarankan' => 'dp',
            ],
        ])]),
        '*/rujukan*' => Http::response(['data' => [
            'jenis_pembayaran' => ['dp' => 'DP', 'pelunasan' => 'Pelunasan'],
            'status_penyewaan' => ['baru' => 'Baru', 'berjalan' => 'Berjalan'],
            'doku' => ['aktif' => true, 'metode' => [
                ['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)'],
            ]],
            'pembayaran' => [
                'atas_nama' => 'PT ASTHANA CIPTA MANDIRI',
                'rekening_admin' => ['bank' => 'Bank Mandiri', 'nomor' => '1370027110804', 'atas_nama' => null],
            ],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $komponen = fn () => Livewire::actingAs(adminPeserta())
        ->test(\App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBantuBayar::class, ['penyewaan' => 5]);

    $tutup = $komponen();
    $buka = $komponen()
        ->call('pilihCaraTautan', 'transfer')
        ->call('bukaFormulirBayar')
        ->assertSet('borangBayar', true);

    $penuh = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5/bantu-bayar')->assertOk()->getContent();

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/sewa-bantu-catat.html',
        str_replace(
            'http://localhost/',
            rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
            sdTukarKomponen($penuh, $tutup->html(), $buka->html())
        )
    );

    expect(file_get_contents($dir.'/sewa-bantu-catat.html'))
        ->toContain('Catat uang yang diterima')
        ->toContain('Nominal diterima')
        ->toContain('Bukti transfer')
        // Nominalnya DIISIKAN dari tagihan, bukan dikosongkan: angka jutaan
        // yang diketik ulang adalah angka yang satu digitnya hilang.
        ->toContain('value="150.000"')
        ->toContain('type="file"');
});

test('tulis pratinjau tautan DOKU yang sudah hidup saat halaman dibuka', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Keadaan yang sebelum 22 Des 2026 TIDAK PERNAH tergambar: halaman dibuka
     | dan tautannya sudah ada sejak tadi. Yang diukur di sini blok "Tautan
     | yang sudah jadi" bersama kartu jalur DOKU di atasnya — keduanya tampil
     | sekaligus, dan itu baris paling padat di halaman ini.
     */
    Http::fake([
        // DIDAFTARKAN SEBELUM pola penyewaan, dan itu yang menentukan.
        //
        // Http::fake mencocokkan BERURUTAN, dan pola penyewaan di bawah ini
        // berbintang di ujung — ia ikut cocok dengan alamat angsuran. Selama
        // ia di atas, jawaban angsuran TIDAK PERNAH dipakai. Yang terjadi
        // bukan uji merah melainkan tangkapan yang kehilangan satu barisnya:
        // "Belum bisa dicicil ..." tidak pernah tergambar, jadi tidak pernah
        // ikut terukur. Ketahuan 22 Des 2026 saat memeriksa apakah kalimat
        // penolakan yang baru muat di layar.
        //
        // Komentarnya SATU BARIS, bukan blok: teksnya menyebut pola yang
        // memuat bintang-garis-miring, dan urutan itu menutup komentar blok
        // di tengah kalimat. Sudah terjadi di berkas ini.
        '*/angsuran' => Http::response(['data' => [
            'boleh_diangsur' => false, 'lunas' => false, 'maks_termin' => 0,
            'total' => 500000, 'total_teks' => 'Rp 500.000', 'pilihan' => [], 'rencana' => null,
            /*
             | Kalimat penolakan TERPANJANG yang benar-benar dikirim Orcha —
             | sejak 22 Des 2026 ia menyebut tanggal dan sisa harinya, bukan
             | cuma aturannya. Fake yang memakai kalimat pendek membuat
             | tangkapannya mengukur bentuk yang tidak pernah muncul di layar
             | sungguhan, dan pembungkusan barisnya yang paling berat justru
             | tidak pernah teruji.
             */
            'alasan' => 'Sewanya mulai 24 Desember 2026, tinggal 1 hari. '
                .'Waktunya cuma cukup untuk 1 cicilan, sedangkan paling sedikit 2.',
        ]]),
        '*/penyewaan/5*' => Http::response(['data' => sewaPratinjau([
            'nama' => 'Budi Santoso', 'whatsapp' => '081234567890',
            'tagihan' => [
                'total' => 500000, 'total_teks' => 'Rp 500.000',
                'sudah' => 0, 'sudah_teks' => 'Rp 0',
                'sisa' => 500000, 'sisa_teks' => 'Rp 500.000',
                'dp' => 150000, 'dp_teks' => 'Rp 150.000', 'dp_persen' => 30,
                'lunas' => false, 'jenis_disarankan' => 'dp',
            ],
            'tagihan_doku' => [
                'invoice' => 'SK-2212-ABC123-DP-417X',
                'url' => 'https://sandbox.doku.com/checkout/link/hidup',
                'jenis' => 'dp', 'jenis_label' => 'Uang Muka (DP)',
                'nominal' => 150417, 'nominal_teks' => 'Rp 150.417',
                'nominal_pokok' => 150000, 'kode_unik' => 417,
                'metode' => 'QRIS', 'metode_label' => 'QRIS (semua e-wallet & m-banking)',
                'kedaluwarsa_pada' => now()->addMinutes(25)->toIso8601String(),
            ],
        ])]),
        '*/rujukan*' => Http::response(['data' => [
            'jenis_pembayaran' => ['dp' => 'DP', 'pelunasan' => 'Pelunasan'],
            'status_penyewaan' => ['baru' => 'Baru', 'berjalan' => 'Berjalan'],
            'doku' => ['aktif' => true, 'metode' => [
                ['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)'],
            ]],
            'pembayaran' => [
                'atas_nama' => 'PT ASTHANA CIPTA MANDIRI',
                'rekening_admin' => ['bank' => 'Bank Mandiri', 'nomor' => '1370027110804', 'atas_nama' => null],
            ],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $komponen = fn () => Livewire::actingAs(adminPeserta())
        ->test(\App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBantuBayar::class, ['penyewaan' => 5]);

    $tutup = $komponen();
    $buka = $komponen()->assertSet('tautanCara', 'doku');

    $penuh = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5/bantu-bayar')->assertOk()->getContent();

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/sewa-bantu-hidup.html',
        str_replace(
            'http://localhost/',
            rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
            sdTukarKomponen($penuh, $tutup->html(), $buka->html())
        )
    );

    expect(file_get_contents($dir.'/sewa-bantu-hidup.html'))
        // Tanpa titik: sejak 22 Des 2026 ia lencana, bukan kalimat.
        ->toContain('Halaman bayarnya siap')
        ->toContain('https://sandbox.doku.com/checkout/link/hidup')
        ->toContain('Rp 150.417')
        // Asal angkanya dan tombol salinnya ikut terukur, bukan cuma diuji.
        ->toContain('<span class="lbl">Asalnya</span>')
        ->toContain('+ 417')
        ->toContain('Salin tautan');
});

test('tulis pratinjau Bantu bayar saat Orcha tidak menjawab soal angsuran', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Keadaan KETIGA, yang sampai 22 Des 2026 tidak pernah tergambar sama
     | sekali: bukan "boleh dicicil", bukan "ditolak dengan alasan", melainkan
     | pertanyaannya sendiri yang gagal. Dulu ia terbaca persis seperti
     | penolakan — pilihan "Cicilan" hilang tanpa satu kalimat pun.
     |
     | Kalimatnya perlu tangkapan SENDIRI karena ia tiga baris di ponsel dan
     | menempati tempat yang di tangkapan lain diisi kalimat penolakan; di
     | berkas yang sama keduanya tidak pernah muncul bersamaan.
     */
    Http::fake([
        // Didaftarkan SEBELUM pola penyewaan — lihat alasannya di uji
        // sebelumnya; pola berbintang di bawah ikut menelan alamat ini.
        '*/angsuran' => Http::response(['message' => 'galat'], 500),
        '*/penyewaan/5*' => Http::response(['data' => sewaPratinjau([
            'nama' => 'Budi Santoso', 'whatsapp' => '081234567890',
            'tagihan' => [
                'total' => 500000, 'total_teks' => 'Rp 500.000',
                'sudah' => 0, 'sudah_teks' => 'Rp 0',
                'sisa' => 500000, 'sisa_teks' => 'Rp 500.000',
                'dp' => 150000, 'dp_teks' => 'Rp 150.000', 'dp_persen' => 30,
                'lunas' => false,
            ],
        ])]),
        '*/rujukan*' => Http::response(['data' => [
            'jenis_pembayaran' => ['dp' => 'DP', 'pelunasan' => 'Pelunasan'],
            'status_penyewaan' => ['baru' => 'Baru', 'berjalan' => 'Berjalan'],
            'doku' => ['aktif' => true, 'metode' => [
                ['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)'],
            ]],
            'pembayaran' => [
                'atas_nama' => 'PT ASTHANA CIPTA MANDIRI',
                'rekening_admin' => ['bank' => 'Bank Mandiri', 'nomor' => '1370027110804', 'atas_nama' => null],
            ],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $komponen = fn () => Livewire::actingAs(adminPeserta())
        ->test(\App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBantuBayar::class, ['penyewaan' => 5]);

    $tutup = $komponen();
    $buka = $komponen()->call('pilihCaraTautan', 'transfer')->assertSet('tautanCara', 'transfer');

    $penuh = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5/bantu-bayar')->assertOk()->getContent();

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/sewa-bantu-sunyi.html',
        str_replace(
            'http://localhost/',
            rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
            sdTukarKomponen($penuh, $tutup->html(), $buka->html())
        )
    );

    /*
     | Jarumnya POTONGAN SATU BARIS. Kalimatnya dibungkus di sumber Blade,
     | jadi di HTML ia memuat pergantian baris berikut indentasinya; jarum
     | yang melintasi pergantian baris itu merah walaupun kalimatnya benar
     | tergambar. Sudah terjadi di putaran ini.
     */
    expect(file_get_contents($dir.'/sewa-bantu-sunyi.html'))
        ->toContain('Pilihan cicilan belum bisa ditampilkan')
        ->toContain('Muat ulang halamannya')
        // Dan BUKAN kalimat penolakan: keduanya tidak pernah bersamaan.
        ->not->toContain('Belum bisa dicicil');
});

test('tulis pratinjau borang vendor dengan pil keterangannya', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Dua pil keterangan (.ob-ket) di kartu Vendor & Modal — permintaan
     | pemilik proyek 25 Des 2026, "di singkat tapi jelas dan berikan span".
     |
     | Butuh tangkapannya SENDIRI: pil itu duduk di dalam borang vendor, yang
     | hanya terbuka sesudah tombol "Pilih vendor" ditekan. Tangkapan
     | sewa-pilih-vendor yang sudah ada TIDAK memuatnya — terukur: nol
     | kemunculan 'class="ob-ket"' di berkas itu. Mengukur di sana lalu
     | menyimpulkan "bersih" adalah salah-lulus.
     |
     | Yang paling mungkin rusak dan tidak kelihatan dari kode: pil yang
     | lebarnya fit-content tetapi isinya satu kalimat panjang melebar
     | melewati kotak pilih di atasnya, dan tautan "Vendor Sewa" di dalamnya
     | pecah ke baris sendiri di 390px.
     */
    $sewa = sewaPratinjau([
        'vendor' => null, 'vendor_ditentukan' => false, 'modal' => null,
        'milik_sendiri' => false, 'penawaran' => [], 'penawaran_menunggu' => 0,
        'pilihan_vendor' => [],
    ]);

    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => $sewa]),
        '*/vendor-sewa*' => Http::response(['data' => [
            ['id' => 12, 'nama' => 'CV Rejeki Transport', 'jumlah_unit' => 2,
                'sewa_pesanan' => 7, 'sewa_margin_persen' => 24.5],
            ['id' => 4, 'nama' => 'PO Sumber Jaya Transportindo Nusantara', 'jumlah_unit' => 0,
                'sewa_pesanan' => 0, 'sewa_margin_persen' => null],
        ], 'meta' => []]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $tutup = Livewire::actingAs(adminPeserta())
        ->test(\App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5]);

    $buka = Livewire::actingAs(adminPeserta())
        ->test(\App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('bukaBorangVendor');

    $penuh = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    $hasil = str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        sdTukarKomponen($penuh, $tutup->html(), $buka->html())
    );

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);
    file_put_contents($dir.'/sewa-borang-vendor.html', $hasil);

    // Penjaga isi: keduanya harus benar-benar ada di berkasnya, kalau tidak
    // yang diukur adalah halaman tanpa pil sama sekali.
    expect(substr_count($hasil, 'class="ob-ket"'))->toBe(2)
        ->and($hasil)->toContain('.ob-ket {');
});

test('tulis pratinjau kartu Uang Masuk di detail sewa', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Kartu "Uang Masuk" di tab Uang, terisi TIGA baris yang berbeda bentuk —
     | transfer yang sudah diterima, DOKU dengan rincian gerbangnya, dan satu
     | yang masih menunggu dicek.
     |
     | Tiga, bukan satu, dan itu bukan kelengkapan demi kelengkapan: tiap
     | rupa punya lencana dan baris keterangan yang panjangnya berbeda, dan
     | lubang di tata letak hanya muncul saat rupa-rupa itu BERSISIAN. Satu
     | baris saja terukur rapi tanpa membuktikan apa pun tentang kartunya.
     |
     | Kartunya SATU partial dengan detail pendaftaran, jadi tangkapan ini
     | sekaligus mengukur ulang bentuk yang sudah dipakai layar itu.
     */
    $bayar = fn (array $ubah = []) => array_merge([
        'id' => 31, 'jenis' => 'dp', 'jenis_label' => 'Uang Muka (DP)',
        'kanal' => 'transfer', 'kanal_label' => 'Transfer bank', 'rincian' => null,
        'nominal' => 150000, 'nominal_formatted' => 'Rp 150.000',
        'tanggal_transfer' => '2026-12-20', 'bank_pengirim' => 'BCA',
        'atas_nama_pengirim' => 'Budi Santoso', 'bukti' => null,
        'catatan' => null, 'status' => 'diterima', 'status_label' => 'Diterima',
        'catatan_admin' => null, 'dibuat_pada' => '2026-12-20T10:00:00+07:00',
    ], $ubah);

    $sewa = sewaPratinjau([
        'vendor' => ['id' => 2, 'nama' => 'CV Rejeki Transport', 'whatsapp' => '0813'],
        'vendor_ditentukan' => true, 'modal' => 350000, 'untung_kotor' => 150000,
        'tagihan' => [
            'total' => 500000, 'total_teks' => 'Rp 500.000',
            'sudah' => 150000, 'sudah_teks' => 'Rp 150.000',
            'sisa' => 350000, 'sisa_teks' => 'Rp 350.000',
            'dp' => 150000, 'dp_teks' => 'Rp 150.000', 'dp_persen' => 30,
            'lunas' => false, 'jenis_disarankan' => 'pelunasan',
        ],
        'pembayaran_diterima' => [
            ['jenis' => 'dp', 'label' => 'DP', 'nominal' => 150000, 'berkas' => 1],
        ],
        'menunggu_dicek' => ['nominal' => 100000, 'berkas' => 1],
        'pembayaran' => [
            $bayar([
                'id' => 33, 'jenis' => 'pelunasan', 'jenis_label' => 'Pelunasan',
                'nominal' => 100000, 'nominal_formatted' => 'Rp 100.000',
                'tanggal_transfer' => '2026-12-24', 'bank_pengirim' => 'Mandiri',
                'status' => 'menunggu', 'status_label' => 'Menunggu dicek',
                'catatan' => 'Sisanya menyusul besok pagi, titip dicek dulu ya.',
                'dibuat_pada' => '2026-12-24T08:15:00+07:00',
                'bukti' => '/storage/bukti-bayar/menunggu.webp',
                // Satu baris yang buktinya PERNAH diganti: penandanya menambah
                // satu keping ke deret yang sudah paling padat di kartu ini,
                // dan di situlah pembungkusannya perlu diukur.
                'bukti_riwayat' => [
                    ['bukti' => '/storage/bukti-bayar/lama.webp',
                        'diganti_pada' => '2026-12-23T19:40:00+07:00', 'oleh' => 'Rina'],
                ],
            ]),
            $bayar([
                'id' => 32, 'jenis' => 'pelunasan', 'jenis_label' => 'Pelunasan',
                'kanal' => 'doku', 'kanal_label' => 'DOKU', 'bank_pengirim' => null,
                'atas_nama_pengirim' => null, 'tanggal_transfer' => '2026-12-22',
                'nominal' => 350889, 'nominal_formatted' => 'Rp 350.889',
                'dibuat_pada' => '2026-12-22T11:30:00+07:00',
                'rincian' => [
                    'pokok' => 350000, 'kode_unik' => 889, 'total' => 350889,
                    'invoice' => 'INV-SW-0001-02', 'channel' => 'VIRTUAL_ACCOUNT_BCA',
                    'dibayar_pada' => '2026-12-22T11:30:00+07:00',
                ],
            ]),
            $bayar(),
        ],
    ]);

    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => $sewa]),
        '*/rujukan*' => Http::response(['data' => [
            'jenis_pembayaran' => ['dp' => 'DP', 'pelunasan' => 'Pelunasan'],
            'status_penyewaan' => ['baru' => 'Baru', 'dp_masuk' => 'DP masuk'],
            'doku' => ['aktif' => true, 'metode' => [['kode' => 'QRIS', 'label' => 'QRIS']]],
            'pembayaran' => [
                'atas_nama' => 'PT ASTHANA CIPTA MANDIRI',
                'rekening_admin' => ['bank' => 'Bank Mandiri', 'nomor' => '1370027110804', 'atas_nama' => null],
            ],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5')->assertOk()->getContent();

    expect($isi)->toContain('livewire.js');

    $hasil = str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $isi
    );

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);
    file_put_contents($dir.'/sewa-uang-masuk.html', $hasil);

    /*
     | Penjaga isi. Tangkapan yang kehilangan ketiga barisnya tetap terukur
     | "bersih" — bukan karena rapi, melainkan karena tidak ada apa pun untuk
     | diukur. Itu sudah terjadi dua kali di repo ini.
     */
    expect($hasil)->toContain('Uang Masuk')
        ->toContain('Rp 350.889')
        ->toContain('INV-SW-0001-02')
        ->toContain('Menunggu dicek')
        ->toContain('Budi Santoso')
        // Tiga butir yang baru ditambahkan 27 Des 2026. Tangkapan yang
        // kehilangan salah satunya tetap terukur "bersih" — bukan karena
        // rapi, melainkan karena tidak ada apa pun untuk diukur.
        ->toContain('Catatan pelanggan')
        ->toContain('Bukti pernah diganti (1)')
        ->toContain('Buka ceknya')
        ->and(substr_count($hasil, 'class="orcha-bayar-baris"'))->toBe(3);
});

test('tulis pratinjau pita titipan di halaman Bantu bayar sewa', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Pita "Pakai titipan", dipasang 30 Des 2026 atas permintaan pemilik
     | proyek ("pasang juga di bantu bayar sewa").
     |
     | Berkasnya SENDIRI, bukan menumpang tiga tangkapan Bantu bayar yang
     | sudah ada: pitanya cuma terbit kalau penyewanya memang punya titipan,
     | dan menambahkannya ke fake yang dipakai tiga berkas lain berarti
     | ketiganya ikut berubah tanpa ada yang memintanya.
     |
     | Angkanya SAMA dengan pratinjau trip (Rp 1.750.000, seluruhnya muat),
     | supaya kedua tangkapan bisa ditumpuk dan bedanya terlihat. Sewanya
     | dibesarkan ke Rp 5.000.000 — titipan Rp 1.750.000 pada sewa Rp 500.000
     | tidak akan pernah "seluruhnya muat".
     */
    Http::fake([
        '*/angsuran' => Http::response(['data' => [
            'boleh_diangsur' => false, 'lunas' => false, 'maks_termin' => 0,
            'total' => 5000000, 'total_teks' => 'Rp 5.000.000', 'pilihan' => [], 'rencana' => null,
            'alasan' => 'Sewanya mulai 24 Desember 2026, tinggal 1 hari. '
                .'Waktunya cuma cukup untuk 1 cicilan, sedangkan paling sedikit 2.',
        ]]),
        '*/penyewaan/5*' => Http::response(['data' => sewaPratinjau([
            'nama' => 'Budi Santoso', 'whatsapp' => '081234567890',
            'estimasi_biaya' => 5000000, 'total_tagihan' => 5000000,
            'tagihan' => [
                'total' => 5000000, 'total_teks' => 'Rp 5.000.000',
                'sudah' => 0, 'sudah_teks' => 'Rp 0',
                'sisa' => 5000000, 'sisa_teks' => 'Rp 5.000.000',
                'dp' => 1500000, 'dp_teks' => 'Rp 1.500.000', 'dp_persen' => 30,
                'lunas' => false, 'jenis_disarankan' => 'dp',
            ],
            'saldo_pemesan' => [
                'nominal' => 1750000, 'nominal_teks' => 'Rp 1.750.000', 'jumlah' => 1,
                'bisa_dipakai' => 1750000, 'bisa_dipakai_teks' => 'Rp 1.750.000',
            ],
        ])]),
        '*/rujukan*' => Http::response(['data' => [
            'jenis_pembayaran' => ['dp' => 'DP', 'pelunasan' => 'Pelunasan'],
            'status_penyewaan' => ['baru' => 'Baru', 'berjalan' => 'Berjalan'],
            'doku' => ['aktif' => true, 'metode' => [
                ['kode' => 'VIRTUAL_ACCOUNT_BANK_MANDIRI', 'label' => 'Virtual Account Mandiri'],
                ['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)'],
            ]],
            'pembayaran' => [
                'atas_nama' => 'PT ASTHANA CIPTA MANDIRI',
                'rekening_admin' => ['bank' => 'Bank Mandiri', 'nomor' => '1370027110804', 'atas_nama' => null],
            ],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $penuh = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5/bantu-bayar')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/sewa-bantu-pita-titipan.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $penuh
    ));

    /*
     | Pitanya BENAR-BENAR tergambar di berkasnya.
     |
     | Tangkapan yang kehilangan pitanya tetap terukur "bersih" — bukan karena
     | rapi, melainkan karena tidak ada apa pun untuk diukur. Sudah terjadi di
     | berkas ini untuk kalimat penolakan cicilan.
     */
    expect(file_get_contents($dir.'/sewa-bantu-pita-titipan.html'))
        ->toContain('Penyewa ini punya titipan')
        ->toContain('Rp 1.750.000')
        ->toContain('Pakai titipan')
        // Dan angka yang DITAGIH tetap uang mukanya, bukan titipannya.
        ->toContain('Rp 1.500.000');
});

test('tulis pratinjau pita titipan di kartu tuntas Catat Sewa', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Pita "Pakai titipan" di kartu tuntas layar Catat Sewa, dipasang
     | 30 Des 2026 atas permintaan pemilik proyek ("pasang juga di catat sewa
     | dan daftarkan").
     |
     | Berkasnya SENDIRI, bukan menumpang enam tangkapan sewa-tuntas-* yang
     | sudah ada: pitanya cuma terbit kalau penyewanya memang punya titipan,
     | dan menambahkan saldo_pemesan ke fake yang dipakai keenam berkas itu
     | berarti keenamnya ikut berubah tinggi tanpa ada yang memintanya.
     |
     | Angkanya SAMA dengan pratinjau trip dan Bantu bayar sewa
     | (Rp 1.750.000, seluruhnya muat pada sewa Rp 5.000.000), supaya ketiga
     | tangkapan bisa ditumpuk dan bedanya terlihat.
     */
    Http::fake([
        '*/penyewaan/cek-bentrok*' => Http::response(['data' => ['bentrok' => false]]),
        '*/kendaraan*' => Http::response(['data' => [
            ['id' => 1, 'nama' => 'Toyota Avanza', 'sebutan' => 'Avanza (matic)', 'kapasitas' => 6,
                'jenis_label' => 'Mobil keluarga', 'lepas_kunci' => true,
                'lepas_kunci_label' => 'Boleh lepas kunci', 'sopir_label' => 'Sopir opsional',
                'transmisi_tersedia' => ['Manual', 'Matic'],
                'tarif' => ['jam' => 55000, '12jam' => 280000, 'hari' => 350000,
                    'luar_kota' => 500000, 'sopir_per_hari' => 150000]],
        ]]),
        '*/rujukan*' => Http::response(['data' => [
            'status_penyewaan' => ['baru' => 'Baru', 'dp_masuk' => 'DP masuk'],
            'satuan_sewa' => [
                'jam' => ['label' => 'Per jam', 'satuan' => 'jam', 'maks' => 23],
                'hari' => ['label' => 'Per hari (24 jam)', 'satuan' => 'hari', 'maks' => 30],
            ],
            'doku' => ['aktif' => true, 'metode' => [
                ['kode' => 'VIRTUAL_ACCOUNT_BANK_MANDIRI', 'label' => 'Virtual Account Mandiri'],
                ['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)'],
            ]],
            'pembayaran' => [
                'atas_nama' => 'PT ASTHANA CIPTA MANDIRI',
                'rekening_admin' => ['bank' => 'Bank Mandiri', 'nomor' => '1370027110804', 'atas_nama' => null],
            ],
        ]]),
        // Cicilannya ditolak: yang diukur di sini pitanya, dan blok cicilan
        // tiga termin akan mendorongnya keluar layar 844px tanpa menambah
        // satu pun hal yang belum terukur di sewa-tuntas-cicilan.
        '*/penyewaan/31/angsuran' => Http::response(['data' => [
            'boleh_diangsur' => false, 'lunas' => false, 'maks_termin' => 0,
            'total' => 5000000, 'total_teks' => 'Rp 5.000.000', 'pilihan' => [], 'rencana' => null,
            'alasan' => 'Sewanya mulai 10 Maret 2027, tinggal 1 hari. '
                .'Waktunya cuma cukup untuk 1 cicilan, sedangkan paling sedikit 2.',
        ]]),
        // Titipannya DIBALAS oleh POST pembuatan pesanan — itu perubahan
        // Orcha 30 Des 2026 (PenyewaanController::store), dan tanpa itu layar
        // ini tidak akan pernah tahu penyewanya punya titipan.
        '*/penyewaan' => Http::response(['data' => [
            'id' => 31, 'kode' => 'SK-2612-ABC123', 'nama' => 'Bu Sari',
            'nama_kendaraan' => 'Avanza (matic)', 'whatsapp' => '0812-3456-7890',
            'estimasi_biaya' => 5000000, 'jadwal_selesai' => '2027-03-12T08:00:00+07:00',
            'tagihan' => [
                'total' => 5000000, 'total_teks' => 'Rp 5.000.000',
                'sudah' => 0, 'sudah_teks' => 'Rp 0',
                'sisa' => 5000000, 'sisa_teks' => 'Rp 5.000.000',
                'dp' => 1500000, 'dp_teks' => 'Rp 1.500.000', 'dp_persen' => 30,
                'lunas' => false, 'jenis_disarankan' => 'dp',
            ],
            'saldo_pemesan' => [
                'nominal' => 1750000, 'nominal_teks' => 'Rp 1.750.000', 'jumlah' => 1,
                'bisa_dipakai' => 1750000, 'bisa_dipakai_teks' => 'Rp 1.750.000',
            ],
        ]], 201),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = fn () => Livewire::actingAs(adminPeserta())
        ->test(\App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBaru::class);

    $tutup = $isi();

    $buka = $isi()
        ->set('unitId', '1')
        ->set('nama', 'Bu Sari')
        ->set('whatsapp', '0812-3456-7890')
        ->set('lokasiAntar', 'Bandara YIA')
        ->set('tujuan', 'Borobudur')
        ->set('tanggalMulai', '2027-03-10')
        ->call('simpan')
        ->call('pilihCara', 'transfer');

    $penuh = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/baru')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/sewa-catat-pita-titipan.html',
        str_replace(
            'http://localhost/',
            rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
            sdTukarKomponen($penuh, $tutup->html(), $buka->html())
        )
    );

    /*
     | Pitanya BENAR-BENAR tergambar di berkasnya.
     |
     | Tangkapan yang kehilangan pitanya tetap terukur "bersih" — bukan karena
     | rapi, melainkan karena tidak ada apa pun untuk diukur.
     */
    expect(file_get_contents($dir.'/sewa-catat-pita-titipan.html'))
        ->toContain('Penyewa ini punya titipan')
        ->toContain('Rp 1.750.000')
        ->toContain('Pakai titipan')
        // Dan angka yang DITAGIH tetap uang mukanya, bukan titipannya.
        ->toContain('Rp 1.500.000');
});
