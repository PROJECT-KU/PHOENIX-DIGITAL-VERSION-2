<?php

/*
 | ALAT UKUR, bukan penjaga: menulis tangkapan HTML layar Daftar Tunggu
 | sesudah pindah ke bahasa rupa dsb-* (31 Des 2026). Tanpa PRATINJAU=1 ia
 | dilewati, jadi suite biasa tidak menyentuhnya.
 |
 |   PRATINJAU=1 php artisan test tests/Feature/PratinjauDaftarTungguTest.php
 |   tests/browser/ukur-pratinjau.sh daftar-tunggu daftar-tunggu-sepi
 |
 | DUA tangkapan:
 |
 |   daftar-tunggu       — empat baris yang keadaannya sengaja BERBEDA-BEDA:
 |                         perlu ditelepon, kursi ditahan, tahanan lewat, dan
 |                         sudah dihubungi. Tanpa itu sel Kabar yang paling
 |                         tinggi tidak pernah tergambar, dan justru sel itu
 |                         yang menentukan tinggi barisnya.
 |   daftar-tunggu-sepi  — antrean kosong, yang keadaan kosongnya berbeda
 |                         sendiri.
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

function pdtAdmin(): User
{
    $role = Role::create(['name' => 'uji-pratinjau-tunggu-'.uniqid(), 'description' => 'uji']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

function pdtTulis(string $nama, string $isi): void
{
    // Livewire menyuntikkan livewire.js sekali per daur hidup: tangkapan yang
    // kedua dalam SATU uji keluar tanpa skripnya, Alpine tidak pernah jalan,
    // dan halamannya tetap melaporkan angka yang kelihatan sah.
    expect($isi)->toContain('livewire.js');
    expect($isi)->toContain('dsb dt-daftar');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/'.$nama.'.html',
        str_replace('http://localhost/', rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/', $isi)
    );

    expect(filesize($dir.'/'.$nama.'.html'))->toBeGreaterThan(20000);
}

function pdtBaris(array $ganti = []): array
{
    return array_replace([
        'id' => 51,
        'nama' => 'Bu Yanti Kusumawardani',
        'whatsapp' => '081233344455',
        'email' => null,
        'jumlah_peserta' => 4,
        'paket' => 'Open Trip Bromo Midnight 2H1M',
        'paket_id' => 7,
        'menunggu_sejak' => now()->subDays(11)->toIso8601String(),
        'dikabari_pada' => now()->subDay()->toIso8601String(),
        'dihubungi_pada' => null,
        'dihubungi_oleh' => null,
        'keberangkatan_id' => null,
        'rombongan' => null,
        'ditawarkan_pada' => null,
        'ditahan_sampai' => null,
        'keadaan_tawaran' => 'belum',
    ], $ganti);
}

function pdtPalsukan(array $baris, array $meta = []): void
{
    Http::clearResolvedInstances();
    app()->forgetInstance(Illuminate\Http\Client\Factory::class);
    cache()->flush();

    Http::fake([
        '*/rujukan' => Http::response(['data' => ['paket_wisata' => [
            ['id' => 7, 'name' => 'Open Trip Bromo Midnight 2H1M', 'keberangkatan' => [
                ['id' => 301, 'aktif' => true, 'tanggal_berangkat' => now()->addMonth()->toDateString(),
                    'rentang_tanggal' => '20–22 Jan 2027', 'sisa_kursi' => 2],
                ['id' => 302, 'aktif' => true, 'tanggal_berangkat' => now()->addMonths(2)->toDateString(),
                    'rentang_tanggal' => '14–16 Feb 2027', 'sisa_kursi' => 5],
            ]],
            ['id' => 9, 'name' => 'Private Trip Dieng Sunrise', 'keberangkatan' => []],
        ]]]),
        '*/paket-wisata/*' => Http::response(['data' => ['keberangkatan' => []]]),
        '*' => Http::response([
            'data' => $baris,
            'meta' => array_replace([
                'halaman' => 1,
                'halaman_terakhir' => 2,
                'total' => count($baris),
                'perlu_dihubungi' => 2,
                'paket' => [
                    7 => 'Open Trip Bromo Midnight 2H1M',
                    9 => 'Private Trip Dieng Sunrise',
                ],
            ], $meta),
        ]),
    ]);
}

test('tulis pratinjau daftar tunggu dengan empat keadaan berbeda', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    pdtPalsukan([
        // Perlu ditelepon: kursinya terbuka, tanpa email, belum dihubungi.
        pdtBaris(),

        // Kursi ditahan — sel Kabar yang paling tinggi, dan yang paling mudah
        // meluber menindih kolom di sebelahnya.
        pdtBaris([
            'id' => 48,
            'nama' => 'Pak Bambang Sutrisno',
            'email' => 'bambang@contoh.test',
            'jumlah_peserta' => 2,
            'keadaan_tawaran' => 'ditahan',
            'rombongan' => '20–22 Jan 2027',
            'ditahan_sampai' => now()->addHours(5)->toIso8601String(),
            'menunggu_sejak' => now()->subDays(6)->toIso8601String(),
        ]),

        // Tahanan sudah lewat, dan orangnya sudah pernah ditelepon: DUA
        // lencana dalam satu sel.
        pdtBaris([
            'id' => 44,
            'nama' => 'Ibu Ratna',
            'email' => null,
            'jumlah_peserta' => 6,
            'paket' => 'Private Trip Dieng Sunrise',
            'paket_id' => 9,
            'keadaan_tawaran' => 'lewat',
            'rombongan' => '3–4 Jan 2027',
            'dihubungi_pada' => now()->subHours(20)->toIso8601String(),
            'dihubungi_oleh' => 'Rina Puspitasari',
            'menunggu_sejak' => now()->subDays(3)->toIso8601String(),
        ]),

        // Baru menunggu, kursinya belum terbuka.
        pdtBaris([
            'id' => 40,
            'nama' => 'Dimas',
            'email' => 'dimas@contoh.test',
            'jumlah_peserta' => 1,
            'dikabari_pada' => null,
            'menunggu_sejak' => now()->subHours(9)->toIso8601String(),
        ]),
    ]);

    $isi = $this->actingAs(pdtAdmin())
        ->get('/admin/orcha/daftar-tunggu')->assertOk()->getContent();

    // Isinya memang yang dikira: tangkapan separuh diukur dengan tenang lalu
    // disimpulkan salah.
    expect($isi)->toContain('Kursi terbuka — belum bisa dikabari')
        ->toContain('Kursi 20–22 Jan 2027 ditahan sampai')
        ->toContain('Tahanan kursi 3–4 Jan 2027 sudah lewat')
        ->toContain('2 perlu dihubungi');

    pdtTulis('daftar-tunggu', $isi);
});

test('tulis pratinjau daftar tunggu yang kosong', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    pdtPalsukan([], ['total' => 0, 'halaman_terakhir' => 1, 'perlu_dihubungi' => 0]);

    $isi = $this->actingAs(pdtAdmin())
        ->get('/admin/orcha/daftar-tunggu')->assertOk()->getContent();

    expect($isi)->toContain('Belum ada yang menunggu');

    pdtTulis('daftar-tunggu-sepi', $isi);
});
