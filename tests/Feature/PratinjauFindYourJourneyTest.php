<?php

/*
 | ALAT UKUR, bukan penjaga: menulis tangkapan HTML layar Find Your Journey
 | supaya bisa diukur di peramban. Tanpa PRATINJAU=1 ia dilewati, jadi suite
 | biasa tidak menyentuhnya.
 |
 |   PRATINJAU=1 php artisan test tests/Feature/PratinjauFindYourJourneyTest.php
 |   tests/browser/ukur-pratinjau.sh fyj fyj-sepi fyj-rinci
 |
 | Kenapa baru sekarang: kedua layar ini sudah dipindah ke bahasa rupa dsb-*
 | berbulan lalu, tapi TIDAK PERNAH diukur di peramban — tidak ada berkas
 | pratinjau untuknya. Setiap klaim "sudah sama dengan Pendaftaran Trip" di
 | layar ini selama ini dinilai mata, dan di repo ini mata sudah beberapa kali
 | melewatkan tombol terpotong, kolom terjepit, dan teks yang melipat.
 |
 | TIGA tangkapan:
 |
 |   fyj        — empat peserta yang keadaannya sengaja BERBEDA-BEDA: lengkap,
 |                tanpa instansi, nama & instansi panjang dengan banyak chip
 |                minat, dan yang mengisi sebelum kuis punya destinasi. Tanpa
 |                itu sel paling tinggi tidak pernah tergambar — padahal sel
 |                itulah yang menentukan tinggi barisnya.
 |   fyj-sepi   — belum ada yang mengisi; keadaan kosongnya berbeda sendiri,
 |                dan di layar ini kaki paginasi sengaja tidak digambar.
 |   fyj-rinci  — satu peserta beserta jawaban kuisnya.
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

function pfjAdmin(): User
{
    $role = Role::create(['name' => 'uji-pratinjau-fyj-'.uniqid(), 'description' => 'uji']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    // EmployeeDetail WAJIB: middleware mengalihkan pengguna yang datanya belum
    // lengkap ke /admin/profile, dan tangkapannya jadi halaman profil.
    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

function pfjTulis(string $nama, string $isi, string $penanda): void
{
    // Livewire menyuntikkan livewire.js sekali per daur hidup: tangkapan yang
    // kedua dalam SATU uji keluar tanpa skripnya, Alpine tidak pernah jalan,
    // dan halamannya tetap melaporkan angka yang kelihatan sah.
    expect($isi)->toContain('livewire.js');
    expect($isi)->toContain($penanda);

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/'.$nama.'.html',
        str_replace('http://localhost/', rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/', $isi)
    );

    expect(filesize($dir.'/'.$nama.'.html'))->toBeGreaterThan(20000);
}

function pfjPeserta(array $ganti = []): array
{
    return array_replace([
        'id' => 91,
        'voucher' => 'ORCHA-7KQ4MP',
        'nama' => 'Bu Yanti Kusumawardani',
        'wa' => '081233344455',
        'email' => 'yanti.kusumawardani@dinaspariwisata.go.id',
        'instansi' => 'Dinas Pariwisata Kabupaten Banyuwangi',
        'jabatan' => 'Kepala Seksi Promosi',
        'minat' => ['Pantai & pulau', 'Budaya'],
        'minat_teks' => 'Pantai & pulau, Budaya',
        'rencana' => '< 3 bulan',
        'gathering' => 'Ya, sedang direncanakan',
        'tipe' => 'The Explorer',
        'jawaban' => 'EEKET',
        'wilayah' => 'Labuan Bajo & Komodo',
        'tempat' => 'Pulau Padar',
        'rute' => ['Malang & Batu', 'Banyuwangi', 'Lombok & Rinjani'],
        'alternatif' => ['Kepulauan Derawan', 'Wakatobi'],
        'diisi_pada' => now()->subDays(3)->setTime(9, 14)->toIso8601String(),
        'dibuat_pada' => now()->subDays(3)->setTime(9, 14)->toIso8601String(),
    ], $ganti);
}

function pfjPalsukan(array $baris, array $meta = []): void
{
    Http::clearResolvedInstances();
    app()->forgetInstance(Illuminate\Http\Client\Factory::class);
    cache()->flush();

    Http::fake([
        '*/rujukan' => Http::response(['data' => ['paket_wisata' => []]]),
        '*' => Http::response([
            'data' => $baris,
            'meta' => array_replace([
                'halaman' => 1,
                'halaman_terakhir' => 3,
                'total' => count($baris),
                'total_peserta' => 142,
                'prospek_gathering' => 27,
                'trip_dekat' => 38,
            ], $meta),
        ]),
    ]);
}

test('tulis pratinjau daftar peserta dengan empat keadaan berbeda', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    pfjPalsukan([
        // Lengkap: instansi + jabatan, prospek gathering, destinasi bernama
        // panjang, dan surel yang lebih panjang daripada kolomnya.
        pfjPeserta(),

        // Perorangan: tidak ada instansi, minatnya tidak diisi, dan rencananya
        // kosong. Tiga kalimat pengganti sel kosong dalam satu baris — bentuk
        // yang paling mudah terbaca sebagai baris yang gagal dimuat.
        pfjPeserta([
            'id' => 88,
            'voucher' => 'ORCHA-2BZ9XC',
            'nama' => 'Dimas',
            'wa' => '082198765432',
            'email' => null,
            'instansi' => null,
            'jabatan' => null,
            'minat' => [],
            'minat_teks' => '',
            'rencana' => null,
            'gathering' => 'Tidak',
            'tipe' => 'The Dreamer',
            'wilayah' => '',
            'tempat' => '',
            'diisi_pada' => now()->subDay()->setTime(20, 3)->toIso8601String(),
        ]),

        // Nama DAN instansi panjang, lima chip minat: baris paling tinggi, dan
        // satu-satunya yang menguji apakah chip-nya melipat di dalam selnya
        // atau mendorong lebar tabelnya.
        pfjPeserta([
            'id' => 85,
            'voucher' => 'ORCHA-9HTL44',
            'nama' => 'Muhammad Rizky Ramadhan Pratama Wibowo',
            'wa' => '085711122233',
            'email' => 'rizky@sekolahtinggiilmupariwisatanusantara.ac.id',
            'instansi' => 'Sekolah Tinggi Ilmu Pariwisata Nusantara Yogyakarta',
            'jabatan' => 'Ketua Panitia Study Tour Angkatan 2026',
            'minat' => ['Pantai & pulau', 'Gunung', 'Budaya', 'Kuliner', 'Satwa liar'],
            'minat_teks' => 'Pantai & pulau, Gunung, Budaya, Kuliner, Satwa liar',
            'rencana' => '3–6 bulan',
            'gathering' => 'Mungkin',
            'tipe' => 'The Culture Seeker',
            'wilayah' => 'Nusa Tenggara Timur & sekitarnya',
            'tempat' => 'Taman Nasional Komodo',
            'diisi_pada' => now()->subDays(9)->setTime(11, 47)->toIso8601String(),
        ]),

        // Peserta lama: mengisi sebelum kuis punya pertanyaan destinasi, dan
        // waktunya tidak tercatat sama sekali.
        pfjPeserta([
            'id' => 72,
            'voucher' => 'ORCHA-4PM0QQ',
            'nama' => 'Ibu Ratna',
            'wa' => '081900011122',
            'email' => null,
            'instansi' => 'CV Rasa Nusantara',
            'jabatan' => null,
            'minat' => ['Kuliner'],
            'minat_teks' => 'Kuliner',
            'rencana' => '> 6 bulan',
            'gathering' => 'Ya, sedang direncanakan',
            'tipe' => '',
            'wilayah' => '',
            'tempat' => '',
            'diisi_pada' => null,
            'dibuat_pada' => null,
        ]),
    ]);

    $isi = $this->actingAs(pfjAdmin())
        ->get('/admin/orcha/find-your-journey')->assertOk()->getContent();

    // Isinya memang yang dikira: tangkapan separuh diukur dengan tenang lalu
    // disimpulkan salah.
    expect($isi)->toContain('Muhammad Rizky Ramadhan Pratama Wibowo')
        ->toContain('Taman Nasional Komodo')
        ->toContain('bukan dari instansi')
        ->toContain('minatnya tidak diisi')
        ->toContain('waktunya tidak tercatat')
        ->toContain('Satwa liar');

    pfjTulis('fyj', $isi, 'dsb fyj-daftar');
});

test('tulis pratinjau daftar peserta yang masih kosong', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    pfjPalsukan([], ['total' => 0, 'halaman_terakhir' => 1,
        'total_peserta' => 0, 'prospek_gathering' => 0, 'trip_dekat' => 0]);

    $isi = $this->actingAs(pfjAdmin())
        ->get('/admin/orcha/find-your-journey')->assertOk()->getContent();

    expect($isi)->toContain('Belum ada yang mengisi kuis');

    pfjTulis('fyj-sepi', $isi, 'dsb fyj-daftar');
});

test('tulis pratinjau layar rinci satu peserta', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    Http::clearResolvedInstances();
    app()->forgetInstance(Illuminate\Http\Client\Factory::class);
    cache()->flush();

    Http::fake(['*' => Http::response(['data' => pfjPeserta([
        'rute' => ['Malang & Batu', 'Banyuwangi', 'Lombok & Rinjani', 'Sumba', 'Labuan Bajo & Komodo'],
        'jawaban_rinci' => [
            ['nomor' => 1, 'pertanyaan' => 'Liburan idealmu itu seperti apa?', 'jawaban' => 'Pantai dan pulau eksotis', 'tipe' => 'E', 'tipe_nama' => 'Si Penjelajah'],
            ['nomor' => 2, 'pertanyaan' => 'Biasanya kamu pergi bareng siapa?', 'jawaban' => 'Keluarga', 'tipe' => 'K', 'tipe_nama' => 'Si Penjaga Kenangan'],
            ['nomor' => 3, 'pertanyaan' => 'Apa yang bikin sebuah trip berkesan?', 'jawaban' => 'Pemandangan dan petualangannya', 'tipe' => 'E', 'tipe_nama' => 'Si Penjelajah'],
            ['nomor' => 4, 'pertanyaan' => 'Kalau ada waktu luang di tengah trip, kamu pilih?', 'jawaban' => 'Mencoba makanan khas yang belum pernah dicoba', 'tipe' => 'T', 'tipe_nama' => 'Si Kapten Tim'],
            ['nomor' => 5, 'pertanyaan' => 'Satu hal yang wajib ada di trip?', 'jawaban' => 'Foto yang bagus', 'tipe' => 'E', 'tipe_nama' => 'Si Penjelajah'],
        ],
    ])])]);

    $isi = $this->actingAs(pfjAdmin())
        ->get('/admin/orcha/find-your-journey/ORCHA-7KQ4MP')->assertOk()->getContent();

    expect($isi)->toContain('Bu Yanti Kusumawardani')
        ->toContain('Si Penjaga Kenangan')
        ->toContain('Pulau Padar');

    pfjTulis('fyj-rinci', $isi, 'fyj-rinci');
});
