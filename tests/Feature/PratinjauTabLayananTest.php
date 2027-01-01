<?php

/*
 | ALAT UKUR, bukan penjaga: menulis tangkapan HTML kelima layar yang membawa
 | bilah tab baru di kelompok Layanan & Armada, supaya bilahnya bisa dipotret
 | dan DIUKUR di 390/768/1280. Tanpa PRATINJAU=1 ia dilewati.
 |
 |   PRATINJAU=1 php artisan test tests/Feature/PratinjauTabLayananTest.php
 |   tests/browser/ukur-pratinjau.sh tab-harga tab-rab tab-untung tab-potongan tab-armada
 |
 | KELIMA-limanya, bukan satu. Dua hal berbeda di tiap bilah, dan keduanya
 | menggeser tata letaknya:
 |
 |   1. JUMLAH tabnya — tiga (Harga & Kalender, Laporan Untung, Armada) lawan
 |      dua (RAB & Itinerary, Potongan Harga). Kisinya dibagi dari --n, jadi
 |      dua dan tiga adalah dua tata letak yang berbeda, bukan satu yang
 |      lebih sempit.
 |   2. KERANGKA halaman di bawahnya. Lima layar ini belum seragam: tiga
 |      masih kartu Bootstrap lewat partials/kepala, dua sudah dsb-*. Bilah
 |      yang rapi di satu kerangka belum tentu rapi di kerangka lainnya, dan
 |      tidak ada galat apa pun yang menandainya.
 |
 | Semua tab di sini TANPA ANGKA (tfTanpaAngka) — cabang tata letak yang
 | sebelumnya hanya dipakai satu kartu di seluruh aplikasi. Kartu tanpa angka
 | kehilangan satu anak di barisnya, dan itu persis tempat lubang muncul.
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

function ptlAdmin(): User
{
    $role = Role::create(['name' => 'uji-pratinjau-tablayanan-'.uniqid(), 'description' => 'uji']);

    foreach (['akses_orcha', 'view_orcha_keuangan_trip'] as $nama) {
        $izin = Permission::firstOrCreate(['name' => $nama],
            ['display_name' => $nama, 'group' => 'orcha', 'description' => 'uji']);
        $role->permissions()->attach($izin->id);
    }

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

function ptlPalsukan(): void
{
    cache()->flush();

    // Satu jawaban untuk semuanya: yang diukur bilah tabnya, dan isi daftarnya
    // sudah punya tangkapannya sendiri di berkas pratinjau masing-masing.
    Http::fake(['*' => Http::response(['data' => [], 'meta' => [
        'halaman' => 1, 'per_halaman' => 10, 'total' => 0, 'halaman_terakhir' => 1,
    ]])]);
}

function ptlTulis(string $nama, string $isi, int $tab): void
{
    /*
     | Livewire menyuntikkan livewire.js sekali per daur hidup. Dua halaman
     | diambil dalam SATU uji, yang kedua keluar tanpa skripnya — Alpine tidak
     | pernah jalan, seluruh x-cloak tetap tersembunyi, dan halamannya tetap
     | melaporkan angka yang kelihatan sah.
     */
    expect($isi)->toContain('livewire.js');

    // Bilahnya memang ada, dan tabnya memang sebanyak yang dikira: tangkapan
    // yang isinya bukan yang dikira adalah tangkapan yang diukur dengan tenang
    // lalu disimpulkan salah.
    expect(substr_count($isi, 'ft-tab-butir'))->toBe($tab);

    // Dan memang cabang TANPA ANGKA — bukan kartu berangka yang kebetulan nol.
    expect($isi)->toContain('ft-tab-polos');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/'.$nama.'.html',
        str_replace('http://localhost/', rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/', $isi)
    );

    expect(filesize($dir.'/'.$nama.'.html'))->toBeGreaterThan(20000);
}

dataset('ptl_layar', [
    'tab-harga' => ['tab-harga', 'admin.orcha.master-harga', 3],
    'tab-rab' => ['tab-rab', 'admin.orcha.rab.tunggakan', 2],
    'tab-untung' => ['tab-untung', 'admin.orcha.keuntungan', 3],
    'tab-potongan' => ['tab-potongan', 'admin.orcha.promo', 2],
    'tab-armada' => ['tab-armada', 'admin.orcha.armada', 3],
]);

test('tulis pratinjau bilah tab Layanan & Armada', function (string $nama, string $rute, int $tab) {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    ptlPalsukan();

    $isi = $this->actingAs(ptlAdmin())->get(route($rute))->assertOk()->getContent();

    ptlTulis($nama, $isi, $tab);
})->with('ptl_layar');
