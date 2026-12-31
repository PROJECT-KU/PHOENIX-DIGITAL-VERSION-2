<?php

/*
 | ALAT UKUR, bukan penjaga: menulis tangkapan HTML KOTAK MASUK pesan kontak
 | sesudah penyaringnya jadi empat, kolom centang ditambahkan, dan keadaan
 | tiap baris memuat dibalas/umur/pemegang (31 Des 2026). Tanpa PRATINJAU=1 ia
 | dilewati, jadi suite biasa tidak menyentuhnya.
 |
 |   PRATINJAU=1 php artisan test tests/Feature/PratinjauPesanKotakTest.php
 |   tests/browser/ukur-pratinjau.sh pesan-kotak pesan-kotak-arsip
 |
 | DUA tangkapan:
 |
 |   pesan-kotak        — tab "Semua" dengan kata pencarian terpasang, jadi
 |                        sorotannya ikut terpotret. Barisnya sengaja
 |                        BERBEDA-BEDA keadaannya: belum dibaca & terlantar,
 |                        sudah dibaca tapi belum dibalas, sudah dibalas,
 |                        bercatatan, berpemegang. Tanpa itu kolom Keadaan
 |                        yang paling tinggi tidak pernah tergambar.
 |   pesan-kotak-arsip  — tab Arsip, yang lencananya dan keadaan kosongnya
 |                        berbeda sendiri.
 |
 | YANG TIDAK TERUKUR DI SINI: bilah perbuatan massal. Ia baru tergambar
 | sesudah ada baris yang dicentang, dan centangan itu tidak bisa dipasang
 | lewat satu GET — tangkapan ini dibuat dengan GET supaya aset dan tata letak
 | layoutnya ikut, persis seperti yang dilihat admin. Bentuk bilahnya dijaga
 | OrchaPesanKotakTest; geometrinya belum pernah diukur di peramban, dan itu
 | disebut apa adanya di sini supaya tidak dikira sudah.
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

function pkoAdmin(): User
{
    $role = Role::create(['name' => 'uji-pratinjau-kotak-'.uniqid(), 'description' => 'uji']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

function pkoTulis(string $nama, string $isi): void
{
    // Livewire menyuntikkan livewire.js sekali per daur hidup: tangkapan yang
    // kedua dalam SATU uji keluar tanpa skripnya, Alpine tidak pernah jalan,
    // dan halamannya tetap melaporkan angka yang kelihatan sah.
    expect($isi)->toContain('livewire.js');
    expect($isi)->toContain('dsb ps-daftar');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/'.$nama.'.html',
        str_replace('http://localhost/', rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/', $isi)
    );

    expect(filesize($dir.'/'.$nama.'.html'))->toBeGreaterThan(20000);
}

function pkoBaris(array $ganti = []): array
{
    return array_replace([
        'id' => 91,
        'nama' => 'Andi Prasetyo',
        'whatsapp' => '081234567890',
        'email' => 'andi@contoh.test',
        'keperluan' => 'open_trip',
        'keperluan_label' => 'Tanya Open Trip',
        'pesan' => 'Bromo 12 September masih ada kursi untuk 4 orang?',
        'sudah_dibaca' => false,
        'dibaca_pada' => null,
        'sudah_dibalas' => false,
        'diarsip' => false,
        'catatan' => null,
        'ditangani_oleh' => null,
        'menganggur' => false,
        'dibuat_pada' => '2026-12-28T08:14:00+07:00',
    ], $ganti);
}

function pkoPalsukan(array $baris, array $meta = []): void
{
    Http::clearResolvedInstances();
    app()->forgetInstance(Illuminate\Http\Client\Factory::class);
    cache()->flush();

    Http::fake([
        '*/rujukan' => Http::response(['data' => ['keperluan_kontak' => [
            'open_trip' => 'Tanya Open Trip',
            'private_trip' => 'Private Trip',
            'study_tour' => 'Study Tour',
            'event_kantor' => 'Tanya Event Kantor',
            'sewa_kendaraan' => 'Sewa Kendaraan',
            'kerja_sama' => 'Kerja Sama',
            'lainnya' => 'Lainnya',
        ]]]),
        '*' => Http::response([
            'data' => $baris,
            'meta' => array_replace([
                'halaman' => 1,
                'halaman_terakhir' => 3,
                'total' => count($baris),
                'belum_dibaca' => 4,
                'belum_dibalas' => 11,
                'arsip' => 6,
                'per_keperluan' => ['open_trip' => 6, 'sewa_kendaraan' => 3, 'study_tour' => 2],
            ], $meta),
        ]),
    ]);
}

test('tulis pratinjau kotak masuk dengan kata pencarian tersorot', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    pkoPalsukan([
        pkoBaris([
            'id' => 91,
            'menganggur' => true,
            'dibuat_pada' => now()->subDays(4)->toIso8601String(),
        ]),
        pkoBaris([
            'id' => 89,
            'nama' => 'Ibu Siti Rahmawati Kusumaningrum',
            'email' => null,
            'keperluan' => 'study_tour',
            'keperluan_label' => 'Study Tour',
            'pesan' => 'Minta penawaran study tour Yogyakarta untuk 120 siswa, tiga hari dua malam. '
                .'Berangkat dari Bekasi, mohon sekalian rincian armadanya.',
            'sudah_dibaca' => true,
            'dibaca_pada' => now()->subDay()->toIso8601String(),
            'catatan' => 'Sudah ditelepon dua kali, tidak diangkat. Penawaran dikirim lewat email.',
            'ditangani_oleh' => 'Rina Puspitasari',
            'dibuat_pada' => now()->subDays(2)->toIso8601String(),
        ]),
        pkoBaris([
            'id' => 87,
            'nama' => 'Bapak Hendra',
            'keperluan' => 'sewa_kendaraan',
            'keperluan_label' => 'Sewa Kendaraan',
            'pesan' => 'Hiace ke Bromo tanggal 3, lepas kunci bisa?',
            'sudah_dibaca' => true,
            'dibaca_pada' => now()->subDays(3)->toIso8601String(),
            'sudah_dibalas' => true,
            'dibuat_pada' => now()->subDays(5)->toIso8601String(),
        ]),
    ]);

    $isi = $this->actingAs(pkoAdmin())
        ->get('/admin/orcha/pesan?cari=bromo')->assertOk()->getContent();

    // Isinya memang yang dikira: tangkapan separuh diukur dengan tenang lalu
    // disimpulkan salah.
    expect($isi)->toContain('<mark class="ps-sorot">Bromo</mark>')
        ->toContain('Tanya Open Trip (6)')
        ->toContain('4 hari')
        ->toContain('Rina Puspitas');

    pkoTulis('pesan-kotak', $isi);
});

test('tulis pratinjau kotak masuk tab arsip', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    pkoPalsukan([
        pkoBaris([
            'id' => 70,
            'nama' => 'Promo Backlink SEO',
            'email' => 'noreply@spam.test',
            'keperluan' => 'lainnya',
            'keperluan_label' => 'Lainnya',
            'pesan' => 'Hello, we offer high quality backlinks for your website.',
            'sudah_dibaca' => true,
            'dibaca_pada' => now()->subDays(6)->toIso8601String(),
            'diarsip' => true,
            'catatan' => null,
            'dibuat_pada' => now()->subDays(6)->toIso8601String(),
        ]),
    ], ['total' => 6, 'halaman_terakhir' => 1]);

    $isi = $this->actingAs(pkoAdmin())
        ->get('/admin/orcha/pesan?tampil=arsip')->assertOk()->getContent();

    expect($isi)->toContain('Diarsipkan')
        ->toContain('Arsip');

    pkoTulis('pesan-kotak-arsip', $isi);
});
