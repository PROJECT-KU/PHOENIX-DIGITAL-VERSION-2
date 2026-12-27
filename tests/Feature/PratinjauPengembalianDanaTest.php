<?php

/*
 | ALAT UKUR, bukan penjaga: menulis tangkapan HTML layar Pengajuan Pembatalan
 | supaya kartu "Pengembalian Dana" bisa dipotret dan DIUKUR di 390/768/1280.
 | Tanpa PRATINJAU=1 ia dilewati.
 |
 |   PRATINJAU=1 php artisan test tests/Feature/PratinjauPengembalianDanaTest.php
 |
 | DUA keadaan, karena kaki kartunya berbeda tinggi di antara keduanya: belum
 | tercatat membawa pita peringatan tiga baris, sudah tercatat membawa jejak
 | empat kolom di atas isiannya dan pita kabar yang lebih pendek. Yang diukur
 | justru apakah perbedaan itu meninggalkan lubang.
 |
 | Alamat aset ditulis ulang DI SINI, ke porta server: @vite dan Livewire
 | menulis URL absolut dari APP_URL (http://localhost, tanpa porta), dan tanpa
 | penulisan ulang skripnya tidak termuat, Alpine mati, dan halamannya tetap
 | melaporkan angka nol — lolos sebagai "bersih" tanpa pernah terukur.
 */

use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;

function ppdAdmin(): User
{
    $role = Role::create(['name' => 'uji-pratinjau-kembali-'.uniqid(), 'description' => 'uji']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

function ppdPembatalan(array $ubah = []): array
{
    return ['data' => array_merge([
        'id' => 6, 'kode_pendaftaran' => 'OT-1608-FXYK',
        'jenis' => 'open_trip', 'jenis_label' => 'Open Trip',
        'nama_pemohon' => 'Suparjiman', 'whatsapp' => '081234567890',
        'email' => 'suparjiman@contoh.test',
        'alasan' => 'kondisi_kesehatan', 'alasan_label' => 'Kondisi kesehatan',
        'penjelasan' => 'Saya sakit dan disarankan tidak bepergian oleh dokter.',
        'jumlah_dibatalkan' => 2,
        'rekening' => ['bank' => 'BCA', 'nomor' => '1234567890', 'atas_nama' => 'Suparjiman'],
        'status' => 'disetujui', 'status_label' => 'Disetujui', 'catatan_admin' => null,
        'perkiraan' => [
            'jenis' => 'open_trip', 'batas' => '15 – 30 hari sebelum keberangkatan',
            'persen' => 25, 'lewat' => false, 'total' => 2000000, 'dibayar' => 2000000,
            'potongan' => 500000, 'kembali' => 1500000,
            'total_teks' => 'Rp 2.000.000', 'dibayar_teks' => 'Rp 2.000.000',
            'potongan_teks' => 'Rp 500.000', 'kembali_teks' => 'Rp 1.500.000',
            'ditetapkan' => true, 'usulan' => 500000, 'usulan_teks' => 'Rp 500.000',
        ],
        'potongan_ditetapkan' => 500000,
        'pengembalian' => [
            'nominal' => null, 'nominal_teks' => null, 'pada' => null,
            'bukti' => null, 'dicatat_oleh' => null, 'tercatat' => false,
        ],
        'pesanan' => [
            'jenis' => 'open_trip', 'nama' => 'Suparjiman', 'whatsapp' => '081234567890',
            'email' => 'suparjiman@contoh.test', 'status' => 'lunas', 'status_label' => 'Lunas',
            'keterangan' => 'Open Trip Banyuwangi', 'mulai' => '2026-09-10T00:00:00+07:00',
            'jumlah_peserta' => 2, 'durasi_label' => null,
        ],
        'pembayaran' => [[
            'id' => 3, 'jenis_label' => 'Pelunasan', 'nominal' => 2000000,
            'nominal_formatted' => 'Rp 2.000.000', 'tanggal_transfer' => '2026-08-15',
            'bank_pengirim' => 'BCA', 'atas_nama_pengirim' => 'Suparjiman',
            'bukti' => '/storage/bukti-bayar/a.webp', 'status' => 'diterima',
            'status_label' => 'Diterima', 'catatan_admin' => null,
        ]],
        'dibuat_pada' => '2026-08-16T10:00:00+07:00',
    ], $ubah)];
}

function ppdTulis(string $nama, string $isi): void
{
    /*
     | Livewire menyuntikkan livewire.js sekali per daur hidup. Dua halaman
     | diambil dalam SATU uji, yang kedua keluar tanpa skripnya — Alpine tidak
     | pernah jalan, seluruh x-cloak tetap tersembunyi, dan halamannya tetap
     | melaporkan angka yang kelihatan sah.
     */
    expect($isi)->toContain('livewire.js');

    // Dan kartunya memang ada di dalamnya: tangkapan yang isinya bukan yang
    // dikira adalah tangkapan yang diukur dengan tenang lalu disimpulkan salah.
    expect($isi)->toContain('Pengembalian Dana')
        ->toContain('class="pb-kaki"');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/'.$nama.'.html',
        str_replace('http://localhost/', rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/', $isi)
    );

    expect(filesize($dir.'/'.$nama.'.html'))->toBeGreaterThan(20000);
}

function ppdFake(array $ubah = []): void
{
    cache()->flush();

    Http::fake([
        // Label PERSIS seperti yang dipulangkan Orcha — "Sedang Diproses",
        // bukan "Diproses". Selisih tujuh huruf itu yang menentukan muat
        // tidaknya kelima pil sebaris, jadi memendekkannya di pratinjau
        // membuat yang diukur bukan yang dilihat admin.
        '*/rujukan*' => Http::response(['data' => ['status_pembatalan' => [
            'diajukan' => 'Diajukan', 'diproses' => 'Sedang Diproses', 'disetujui' => 'Disetujui',
            'dana_dikirim' => 'Dana Dikirim', 'ditolak' => 'Ditolak',
        ]]]),
        '*' => Http::response(ppdPembatalan($ubah)),
    ]);
}

test('tulis pratinjau kartu Pengembalian Dana yang belum tercatat', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    ppdFake();

    $isi = $this->actingAs(ppdAdmin())->get('/admin/orcha/pembatalan/6')->assertOk()->getContent();

    // Kotak unggahnya, BUKAN tombol "Choose File" bawaan peramban.
    expect($isi)->toContain('ub-kotak')
        ->toContain('Pilih bukti transfer')
        ->toContain('ditolak selama ketiganya belum tercatat');

    ppdTulis('pengembalian-kosong', $isi);
});

test('tulis pratinjau kartu Pengembalian Dana yang sudah tercatat', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    ppdFake(['status' => 'dana_dikirim', 'status_label' => 'Dana dikirim', 'pengembalian' => [
        'nominal' => 1500000, 'nominal_teks' => 'Rp 1.500.000', 'pada' => '2026-12-22',
        'bukti' => '/storage/bukti-kembali/transfer.webp',
        'dicatat_oleh' => 'Rina (keuangan)', 'tercatat' => true,
    ]]);

    $isi = $this->actingAs(ppdAdmin())->get('/admin/orcha/pembatalan/6')->assertOk()->getContent();

    expect($isi)->toContain('Sudah tercatat')
        ->toContain('Rina (keuangan)')
        ->toContain('Perbarui Catatan');

    ppdTulis('pengembalian-tercatat', $isi);
});

test('tulis pratinjau pembatalan SEBAGIAN — 2 dari 5 peserta', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Keadaan ketiga, dan yang paling berbeda bentuknya: satu pita penjelas
     | tambahan di kartu perhitungan, baris peserta yang berubah bunyinya, dan
     | pita peringatan "belum tercatat batal" yang justru HARUS padam. Ketiganya
     | mengubah tinggi kartu, jadi tata letaknya diukur ulang, bukan dikira.
     */
    ppdFake([
        'penjelasan' => 'Dua peserta berhalangan; tiga lainnya tetap berangkat.',
        'perkiraan' => [
            'jenis' => 'open_trip', 'batas' => 'lebih dari 30 hari sebelum keberangkatan',
            'persen' => 0, 'lewat' => false, 'total' => 5000000, 'dibayar' => 5000000,
            'potongan' => 0, 'kembali' => 2000000,
            'total_teks' => 'Rp 5.000.000', 'dibayar_teks' => 'Rp 5.000.000',
            'potongan_teks' => 'Rp 0', 'kembali_teks' => 'Rp 2.000.000',
            'ditetapkan' => false, 'usulan' => 0, 'usulan_teks' => 'Rp 0',
            'peserta' => 5, 'dibatalkan' => 2, 'sebagian' => true,
            'bagian' => 2000000, 'bagian_teks' => 'Rp 2.000.000',
            'sisa_tagihan' => 3000000, 'sisa_tagihan_teks' => 'Rp 3.000.000',
            'dapat_dikembalikan' => 2000000,
        ],
        'pesanan' => [
            'jenis' => 'open_trip', 'nama' => 'Suparjiman', 'whatsapp' => '081234567890',
            'email' => 'suparjiman@contoh.test', 'status' => 'lunas', 'status_label' => 'Lunas',
            'keterangan' => 'Open Trip Banyuwangi', 'mulai' => '2027-02-10T00:00:00+07:00',
            'jumlah_peserta' => 5, 'durasi_label' => null,
        ],
    ]);

    $isi = $this->actingAs(ppdAdmin())->get('/admin/orcha/pembatalan/6')->assertOk()->getContent();

    expect($isi)->toContain('is-sebagian')
        ->toContain('2 dari 5 orang dibatalkan')
        ->toContain('Titipkan saldonya');

    ppdTulis('pembatalan-sebagian', $isi);
});

test('tulis pratinjau daftar pembatalan beserta kartu angkanya', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    cache()->flush();

    Http::fake([
        '*/rujukan*' => Http::response(['data' => ['status_pembatalan' => [
            'diajukan' => 'Diajukan', 'diproses' => 'Sedang Diproses', 'disetujui' => 'Disetujui',
            'dana_dikirim' => 'Dana Dikirim', 'ditolak' => 'Ditolak',
        ]]]),
        '*pembatalan/ringkasan*' => Http::response(['data' => [
            'menunggu_diputuskan' => 4,
            'menunggu_dikirim_jumlah' => 2,
            'menunggu_dikirim_nominal' => 8250000,
            'dikirim_bulan_ini_jumlah' => 3,
            'dikirim_bulan_ini_nominal' => 1750000,
        ]]),
        '*pembatalan/perhatian*' => Http::response(['data' => [
            'diajukan' => 3, 'diproses' => 1, 'disetujui' => 2,
        ]]),
        '*' => Http::response([
            'data' => [
                ppdPembatalan()['data'],
                ppdPembatalan([
                    'id' => 7, 'kode_pendaftaran' => 'SK-1702-QWER', 'jenis' => 'sewa_kendaraan',
                    'jenis_label' => 'Sewa Kendaraan', 'nama_pemohon' => 'Rina Puspitasari',
                    'status' => 'diajukan', 'status_label' => 'Diajukan',
                    'alasan_label' => 'Berubah rencana',
                ])['data'],
            ],
            'meta' => ['total' => 2, 'per_halaman' => 10, 'halaman' => 1, 'halaman_total' => 1],
        ]),
    ]);

    $isi = $this->actingAs(ppdAdmin())->get('/admin/orcha/pembatalan')->assertOk()->getContent();

    expect($isi)->toContain('Sudah dijanjikan, belum dikirim')
        ->toContain('Rp 8.250.000')
        ->toContain('Jenis pesanan')
        ->toContain('Tanggal pengajuan');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/pembatalan-daftar.html',
        str_replace('http://localhost/', rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/', $isi)
    );

    expect(filesize($dir.'/pembatalan-daftar.html'))->toBeGreaterThan(20000);
});
