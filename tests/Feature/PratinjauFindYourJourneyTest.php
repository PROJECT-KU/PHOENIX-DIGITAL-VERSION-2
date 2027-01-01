<?php

/*
 | ALAT UKUR, bukan penjaga: menulis tangkapan HTML layar Find Your Journey
 | supaya bisa diukur di peramban. Tanpa PRATINJAU=1 ia dilewati, jadi suite
 | biasa tidak menyentuhnya.
 |
 |   PRATINJAU=1 php artisan test tests/Feature/PratinjauFindYourJourneyTest.php
 |   tests/browser/ukur-pratinjau.sh fyj fyj-saring fyj-catat fyj-sepi fyj-rinci \
 |       fyj-rinci-biasa fyj-rinci-sepi
 |
 | Kenapa baru sekarang: kedua layar ini sudah dipindah ke bahasa rupa dsb-*
 | berbulan lalu, tapi TIDAK PERNAH diukur di peramban — tidak ada berkas
 | pratinjau untuknya. Setiap klaim "sudah sama dengan Pendaftaran Trip" di
 | layar ini selama ini dinilai mata, dan di repo ini mata sudah beberapa kali
 | melewatkan tombol terpotong, kolom terjepit, dan teks yang melipat.
 |
 | TUJUH tangkapan:
 |
 |   fyj        — empat peserta yang keadaannya sengaja BERBEDA-BEDA: lengkap,
 |                tanpa instansi, nama & instansi panjang dengan banyak chip
 |                minat, dan yang mengisi sebelum kuis punya destinasi. Tanpa
 |                itu sel paling tinggi tidak pernah tergambar — padahal sel
 |                itulah yang menentukan tinggi barisnya.
 |   fyj-saring — kartu saringan dengan tombol "Bersihkan saringan" hidup;
 |                cabang tata letak yang muncul tiap kali saringannya dipakai.
 |   fyj-catat  — jendela catatan TERBUKA di atas daftarnya. Jendela tidak
 |                pernah lahir dari satu GET, jadi bloknya diambil dari muatan
 |                Livewire lalu disisipkan ke halaman utuh — teknik yang sudah
 |                dipakai PratinjauTitipanSaldoTest, beserta alasannya.
 |   fyj-sepi   — belum ada yang mengisi; keadaan kosongnya berbeda sendiri,
 |                dan di layar ini kaki paginasi sengaja tidak digambar.
 |   fyj-rinci  — satu peserta beserta jawaban kuisnya, SUDAH ditindaklanjuti:
 |                ada catatan telepon, ada paket yang cocok (termasuk satu yang
 |                tanggalnya belum dibuka), dan ada jejak pesanan lamanya.
 |   fyj-rinci-biasa — yang ada DI ANTARA keduanya, dan yang paling sering
 |                terjadi: tanpa jejak nomor, tanpa paket yang cocok, tapi
 |                rutenya ada. Dua kartu di tumpukan kiri lawan tiga di kanan.
 |   fyj-rinci-sepi — peserta yang belum disentuh siapa pun. Cabang kosong tiap
 |                kartu barunya BERBEDA bentuk, bukan sekadar lebih pendek.
 |
 | Alamat aset ditulis ulang DI SINI, ke porta server: @vite dan Livewire
 | menulis URL absolut dari APP_URL (http://localhost, tanpa porta), dan tanpa
 | penulisan ulang skripnya tidak termuat, Alpine mati, dan halamannya tetap
 | melaporkan angka nol — lolos sebagai "bersih" tanpa pernah terukur.
 */

use App\Livewire\Pages\Admin\Orcha\FindYourJourney\OrchaFyjList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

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

        /*
         | Kunci tindak lanjut & voucher IKUT di bawaan, semuanya kosong.
         |
         | Bukan kelengkapan sopan santun: lemon membaca tiap kunci Orcha
         | dengan ?? persis supaya kunci yang tidak terkirim tidak merobohkan
         | halaman, dan bawaan yang memuat semuanya membuat tangkapan ini
         | menguji jalur "sudah terkirim" — sementara baris yang menimpanya
         | dengan nilai yang mengujinya satu per satu.
         */
        'dihubungi_pada' => null,
        'dihubungi_oleh' => null,
        'catatan' => null,
        'voucher_dipakai_pada' => null,
        'voucher_kode_pendaftaran' => null,
        'voucher_berlaku' => true,
        'voucher_sebab' => null,
        'pesanan_pada' => null,
        'pesanan_kode' => null,
    ], $ganti);
}

/**
 * Isian tambahan layar rinci: paket yang cocok, jejak nomor, tindak lanjut.
 *
 * Dipisah dari pfjPeserta() karena ketiganya HANYA dikirim Orcha di jalur
 * satu peserta — memasukkannya ke bawaan membuat tangkapan daftar memuat
 * kunci yang di dunia nyata tidak pernah sampai ke sana, dan tangkapan yang
 * lebih murah hati daripada kenyataan menyembunyikan tepat cacat yang dicari.
 */
function pfjRinciTambahan(): array
{
    return [
        'dihubungi_pada' => now()->subHours(6)->toIso8601String(),
        'dihubungi_oleh' => 'Rina Puspitasari',
        'catatan' => "Sudah ditelepon, berminat ke Labuan Bajo bulan depan.\nMinta dikirimi itinerary lewat WhatsApp, anggarannya sekitar Rp 4,5 juta per orang untuk 6 orang dari kantornya.",

        'paket_cocok' => [
            [
                'uuid' => 'uuid-1', 'nama' => 'Open Trip Labuan Bajo 3H2M Kapal Phinisi',
                'kategori' => 'open_trip', 'durasi' => '3 Hari 2 Malam', 'harga' => 4250000,
                'foto' => null, 'cocok' => ['Pulau Padar', 'Taman Nasional Komodo'],
                'berangkat' => ['tanggal' => now()->addDays(21)->toDateString(), 'sisa_kursi' => 6],
            ],
            [
                'uuid' => 'uuid-2', 'nama' => 'Private Trip Komodo',
                'kategori' => 'private_trip', 'durasi' => '4 Hari 3 Malam', 'harga' => 7800000,
                'foto' => null, 'cocok' => ['Pulau Padar'],
                // Tayang tapi tanggalnya belum dibuka: bentuk yang WAJIB
                // tergambar, karena kalimatnya berbeda dan warnanya berbeda.
                'berangkat' => null,
            ],
            [
                'uuid' => 'uuid-3', 'nama' => 'Open Trip Sumba Timur & Bukit Warinding Hemat',
                'kategori' => 'open_trip', 'durasi' => '3 Hari 2 Malam', 'harga' => 3150000,
                'foto' => null, 'cocok' => ['Sumba'],
                'berangkat' => ['tanggal' => now()->addDays(40)->toDateString(), 'sisa_kursi' => 0],
            ],
        ],

        'pengisian_lain' => [
            ['voucher' => 'ORCHA-5JJ18Z', 'tipe' => 'The Team Captain',
                'wilayah' => 'Bromo & Malang', 'diisi_pada' => now()->subMonths(7)->toIso8601String()],
        ],

        'pesanan' => [
            ['kode' => 'OT-2508-PP31AB', 'paket' => 'Open Trip Bromo Midnight 2H1M',
                'berangkat' => now()->subMonths(5)->toDateString(), 'status' => 'selesai',
                'dibuat_pada' => now()->subMonths(6)->toIso8601String()],
        ],
    ];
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
                'belum_dihubungi' => 94,
                'jadi_pesanan' => 11,
                'voucher_dipakai' => 9,
                'voucher_potongan' => 150000,
                'voucher_aktif' => true,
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
            'tipe' => 'The Taste Hunter',
            'wilayah' => '',
            'tempat' => '',
            'diisi_pada' => now()->subDay()->setTime(20, 3)->toIso8601String(),

            // Sudah ditelepon, dan catatannya PANJANG: sel catatan yang
            // memanjang mendorong lebar tabel kalau tidak dipotong, dan
            // itulah satu-satunya sel yang panjangnya diketik orang.
            'dihubungi_pada' => now()->subHours(5)->toIso8601String(),
            'dihubungi_oleh' => 'Rina Puspitasari',
            'catatan' => 'Minta ditelepon lagi lewat tanggal 10, anggarannya sekitar Rp 2 juta per orang untuk 4 orang, maunya yang tidak menginap di kapal.',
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
            'tipe' => 'The Memory Keeper',
            'wilayah' => 'Nusa Tenggara Timur & sekitarnya',
            'tempat' => 'Taman Nasional Komodo',
            'diisi_pada' => now()->subDays(9)->setTime(11, 47)->toIso8601String(),

            // Sudah jadi pesanan DAN vouchernya terpakai: baris dengan paling
            // banyak lencana sekaligus, dan satu-satunya yang menguji apakah
            // tiga lencana di satu sel melipat atau mendorong lebar kolomnya.
            'dihubungi_pada' => now()->subDays(7)->toIso8601String(),
            'dihubungi_oleh' => 'Agus Setiawan',
            'catatan' => 'Sudah fix 32 orang.',
            'voucher_dipakai_pada' => now()->subDays(6)->toIso8601String(),
            'voucher_kode_pendaftaran' => 'OT-2601-K7QM9P',
            'voucher_berlaku' => false,
            'voucher_sebab' => 'Sudah dipakai di OT-2601-K7QM9P',
            'pesanan_pada' => now()->subDays(6)->toIso8601String(),
            'pesanan_kode' => 'OT-2601-K7QM9P',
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

            // Vouchernya HANGUS tanpa pernah dipakai — kalimat sebabnya
            // berbeda dari yang sudah dipakai, dan panjangnya berbeda pula.
            'voucher_berlaku' => false,
            'voucher_sebab' => 'Sudah kedaluwarsa',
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
        'total_peserta' => 0, 'prospek_gathering' => 0, 'trip_dekat' => 0,
        // Nol pada KELIMA pilnya: pil yang angkanya nol digambar is-nol, dan
        // bentuk itu tidak pernah tergambar kalau hanya tiga yang nol.
        'belum_dihubungi' => 0, 'jadi_pesanan' => 0, 'voucher_dipakai' => 0,
        // Dan nominal potongan NOL, supaya pita peringatan "potongannya belum
        // disetel" ikut terukur. Tangkapan kaya memajang pita hijau yang
        // sudah berjalan; keduanya bentuk yang berbeda, dan yang kuning
        // justru yang akan dilihat orang pada hari pertama fiturnya hidup.
        'voucher_potongan' => 0]);

    $isi = $this->actingAs(pfjAdmin())
        ->get('/admin/orcha/find-your-journey')->assertOk()->getContent();

    expect($isi)->toContain('Belum ada yang mengisi kuis');

    pfjTulis('fyj-sepi', $isi, 'dsb fyj-daftar');
});

/*
 | Tangkapan KELIMA: kartu saringan dengan tombol "Bersihkan saringan" HIDUP.
 |
 | Cabang tata letaknya benar-benar berbeda, bukan sekadar satu tombol lebih
 | banyak: tombolnya menempati petak terakhir baris kedua, jadi rentang tanggal
 | menyusut dari tiga petak jadi dua. Diukur tanpa tombol saja, susunan yang
 | justru muncul setiap kali orang MEMAKAI saringannya tidak pernah terlihat —
 | dan lubang di kartu ini sudah dua kali disebut pemilik proyek.
 */
test('tulis pratinjau kartu saringan dengan tombol bersihkan', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    pfjPalsukan([pfjPeserta()], ['total' => 1]);

    $isi = $this->actingAs(pfjAdmin())
        ->get('/admin/orcha/find-your-journey?cari=yanti&tipe=The+Explorer&dari=2026-12-01')
        ->assertOk()->getContent();

    // Tombolnya memang tergambar: tanpa penegasan ini tangkapannya sama persis
    // dengan `fyj` dan mengukurnya tidak membuktikan apa pun.
    expect($isi)->toContain('Bersihkan saringan');

    pfjTulis('fyj-saring', $isi, 'dsb fyj-daftar');
});

/**
 * Menyisipkan blok jendela dari muatan Livewire ke halaman utuh.
 *
 * Jendela hanya lahir setelah sebuah tombol ditekan, sementara tangkapan
 * pratinjau lahir dari satu GET — jadi selama ini jendela di layar ini TIDAK
 * PERNAH diukur, dan itu tercatat sebagai utang di docs/RENCANA.md.
 *
 * Yang disisipkan HANYA blok jendelanya, bukan seluruh komponen. Menukar
 * seluruh elemen akar komponen membuat lembar gaya dan skrip di dalamnya
 * tergambar DUA KALI; peramban melempar "has already been declared", Livewire
 * gagal memasang komponennya, Alpine mati — dan ketujuh angka tetap NOL.
 * Salah-lulus, bukan salah-gagal. Alasan lengkapnya ada di
 * PratinjauTitipanSaldoTest, tempat teknik ini lahir.
 *
 * Blok .ts-modal-back + .ts-modal markah murni tanpa skrip, dan keduanya
 * position: fixed — tempat duduknya di dokumen tidak mengubah yang diukur.
 */
function pfjSisipkanJendela(string $halaman, string $muatan): string
{
    $mulai = strpos($muatan, '<div class="ts-modal-back"');
    expect($mulai)->not->toBeFalse('blok jendela tidak ditemukan di muatan komponen');

    // Pemotong <div> BERIMBANG: tirai dan jendelanya dua elemen bersaudara,
    // jadi yang diambil sampai penutup yang KEDUA.
    $dalam = 0;
    $habis = null;

    for ($i = $mulai; $i < strlen($muatan); $i++) {
        if (substr($muatan, $i, 4) === '<div') {
            $dalam++;
        } elseif (substr($muatan, $i, 6) === '</div>') {
            $dalam--;

            if ($dalam === 0 && str_starts_with(ltrim(substr($muatan, $i + 6)), '<div class="ts-modal"')) {
                continue;
            }

            if ($dalam === 0) {
                $habis = $i + 6;

                break;
            }
        }
    }

    expect($habis)->not->toBeNull('penutup blok jendela tidak ketemu');

    $baru = str_replace(
        '</body>',
        substr($muatan, $mulai, $habis - $mulai)."\n</body>",
        $halaman,
    );

    // Dan TIDAK tergandakan. Yang dihitung bentuk MARKAHNYA: nama kelas
    // telanjang juga ada di aturan gayanya, jadi menghitung nama kelas selalu
    // satu lebih banyak dan penjaga ini akan menuding penggandaan yang tidak
    // pernah terjadi.
    expect(substr_count($baru, '<div class="ts-modal-back"'))->toBe(1);
    expect(substr_count($baru, '<div class="ts-modal">'))->toBe(1);

    return $baru;
}

/*
 | Tangkapan KEENAM: jendela catatan yang TERBUKA.
 |
 | Sampai sekarang bentuk terbukanya tidak pernah terukur sekalipun — ia cuma
 | "sederhana, pasti aman", dan di repo ini dugaan seperti itu sudah beberapa
 | kali salah. Sejak catatan pindah dari baris editor ke jendela, yang perlu
 | diperiksa justru bertambah: tinggi jendela terhadap layar (844px di ponsel),
 | kaki yang melipat, dan tombol simpan yang harus tetap terjangkau.
 */
test('tulis pratinjau jendela catatan yang terbuka', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    pfjPalsukan([pfjPeserta()], ['total' => 1]);

    $halaman = $this->actingAs(pfjAdmin())
        ->get('/admin/orcha/find-your-journey')->assertOk()->getContent();

    // Catatan yang PANJANG, bukan kotak kosong: yang menentukan tinggi badan
    // jendela isinya, dan kotak kosong tidak pernah menunjukkan batasnya.
    $muatan = Livewire::actingAs(pfjAdmin())->test(OrchaFyjList::class)
        ->call('bukaCatatan', 'ORCHA-7KQ4MP',
            'Minta ditelepon sesudah jam 4 sore, sedang rapat anggaran sampai Februari. '
            .'Rombongan kantornya 30 orang, dua di antaranya vegetarian.',
            'Bu Yanti Kusumawardani')
        ->html();

    expect($muatan)->toContain('Catatan untuk Bu Yanti Kusumawardani');

    $isi = pfjSisipkanJendela($halaman, $muatan);

    expect($isi)->toContain('Simpan catatan')->toContain('ORCHA-7KQ4MP');

    pfjTulis('fyj-catat', $isi, 'dsb fyj-daftar');
});

test('tulis pratinjau layar rinci satu peserta', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    Http::clearResolvedInstances();
    app()->forgetInstance(Illuminate\Http\Client\Factory::class);
    cache()->flush();

    Http::fake(['*' => Http::response(['data' => pfjPeserta(array_merge(pfjRinciTambahan(), [
        'rute' => ['Malang & Batu', 'Banyuwangi', 'Lombok & Rinjani', 'Sumba', 'Labuan Bajo & Komodo'],
        'jawaban_rinci' => [
            ['nomor' => 1, 'pertanyaan' => 'Liburan idealmu itu seperti apa?', 'jawaban' => 'Pantai dan pulau eksotis', 'tipe' => 'E', 'tipe_nama' => 'Si Penjelajah'],
            ['nomor' => 2, 'pertanyaan' => 'Biasanya kamu pergi bareng siapa?', 'jawaban' => 'Keluarga', 'tipe' => 'K', 'tipe_nama' => 'Si Penjaga Kenangan'],
            ['nomor' => 3, 'pertanyaan' => 'Apa yang bikin sebuah trip berkesan?', 'jawaban' => 'Pemandangan dan petualangannya', 'tipe' => 'E', 'tipe_nama' => 'Si Penjelajah'],
            ['nomor' => 4, 'pertanyaan' => 'Kalau ada waktu luang di tengah trip, kamu pilih?', 'jawaban' => 'Mencoba makanan khas yang belum pernah dicoba', 'tipe' => 'T', 'tipe_nama' => 'Si Kapten Tim'],
            ['nomor' => 5, 'pertanyaan' => 'Satu hal yang wajib ada di trip?', 'jawaban' => 'Foto yang bagus', 'tipe' => 'E', 'tipe_nama' => 'Si Penjelajah'],
        ],
    ]))])]);

    $isi = $this->actingAs(pfjAdmin())
        ->get('/admin/orcha/find-your-journey/ORCHA-7KQ4MP')->assertOk()->getContent();

    expect($isi)->toContain('Bu Yanti Kusumawardani')
        ->toContain('Si Penjaga Kenangan')
        ->toContain('Pulau Padar')
        // Ketiga kartu yang baru benar-benar tergambar. Tanpa penegasan ini
        // tangkapan tanpa salah satunya tetap melaporkan angka nol — bersih
        // karena tidak ada apa pun untuk diukur.
        ->toContain('Paket yang cocok dengan jawabannya')
        ->toContain('Jejak nomor ini')
        ->toContain('Tindak lanjut')
        ->toContain('Open Trip Labuan Bajo');

    pfjTulis('fyj-rinci', $isi, 'fyj-rinci');
});

/*
 | Tangkapan KETIGA layar rinci: keadaan yang PALING SERING terjadi.
 |
 | Dua tangkapan sebelumnya memotret ujung-ujungnya: yang serba lengkap dan
 | yang serba kosong. Yang ada di antaranya tidak pernah terpotret — dan
 | justru itu yang dibuka pemilik proyek: nomornya belum pernah dipakai
 | memesan (kartu "Jejak nomor ini" HILANG), belum ada paket yang cocok
 | (kartu paket HILANG), tapi rutenya ada dan jawabannya terbagi rata
 | sehingga kartu "Condongnya ke mana" TETAP tergambar.
 |
 | Akibatnya tumpukan kirinya tinggal dua kartu sementara kanannya tiga —
 | dan lubang di bawah tumpukan kiri itulah yang ia laporkan. Keseimbangan
 | kedua tumpukan selama ini hanya pernah diukur pada tangkapan yang kaya.
 */
test('tulis pratinjau layar rinci tanpa jejak dan tanpa paket', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    Http::clearResolvedInstances();
    app()->forgetInstance(Illuminate\Http\Client\Factory::class);
    cache()->flush();

    Http::fake(['*' => Http::response(['data' => pfjPeserta([
        'id' => 77,
        'voucher' => 'ORCHA-EKSVC',
        'nama' => 'Pak Hendra',
        'wilayah' => 'Bunaken & Manado',
        'tempat' => 'Cagar Alam Tangkoko',
        'rute' => ['Malang & Batu', 'Bali', 'Bandung & Lembang', 'Dataran Tinggi Dieng', 'Banyuwangi'],
        'alternatif' => ['Bromo Tengger Semeru', 'Labuan Bajo & Komodo'],

        // LIMA jawaban, bukan tiga — kuisnya memang lima pertanyaan, dan
        // itulah yang dibuka pemilik proyek. Dengan tiga, kartu jawaban
        // kependekan ±150px dan tumpukan kirinya terukur lebih ringan
        // daripada yang sebenarnya.
        //
        // Terbagi rata-ratanya 2-2-1: tidak ada tipe yang menonjol, jadi
        // kartu "Condongnya ke mana" tergambar beserta peringatannya, dan
        // tiga batangnya membuat kartu itu setinggi yang sungguhan.
        'jawaban' => 'TMTMA',
        'jawaban_rinci' => [
            ['nomor' => 1, 'pertanyaan' => 'Liburan idealmu itu seperti apa?', 'jawaban' => 'Mencoba kuliner khas daerahnya', 'tipe' => 'M', 'tipe_nama' => 'Si Pemburu Rasa'],
            ['nomor' => 2, 'pertanyaan' => 'Biasanya kamu pergi bareng siapa?', 'jawaban' => 'Rombongan kantor', 'tipe' => 'T', 'tipe_nama' => 'Si Kapten Tim'],
            ['nomor' => 3, 'pertanyaan' => 'Apa yang bikin sebuah trip berkesan?', 'jawaban' => 'Makanannya', 'tipe' => 'M', 'tipe_nama' => 'Si Pemburu Rasa'],
            ['nomor' => 4, 'pertanyaan' => 'Kalau ada waktu luang di tengah trip, kamu pilih?', 'jawaban' => 'Mengatur jadwal rombongan supaya semua kebagian', 'tipe' => 'T', 'tipe_nama' => 'Si Kapten Tim'],
            ['nomor' => 5, 'pertanyaan' => 'Satu hal yang wajib ada di trip?', 'jawaban' => 'Pemandangan yang belum pernah dilihat', 'tipe' => 'E', 'tipe_nama' => 'Si Penjelajah'],
        ],

        // Yang membuat kedua kartu itu HILANG.
        'paket_cocok' => [],
        'pengisian_lain' => [],
        'pesanan' => [],
    ])])]);

    $isi = $this->actingAs(pfjAdmin())
        ->get('/admin/orcha/find-your-journey/ORCHA-EKSVC')->assertOk()->getContent();

    expect($isi)->toContain('Bunaken &amp; Manado')
        ->toContain('Lewat mana saja di peta')
        ->toContain('Si Pemburu Rasa')
        // Penegasan TERBALIK: tanpa ini tangkapannya diam-diam bisa berubah
        // jadi salinan `fyj-rinci`, dan yang diukur bukan keadaan ini lagi.
        //
        // Yang dicari MARKAH judulnya, bukan frasanya. Komentar CSS IKUT
        // terkirim ke peramban — tidak seperti komentar Blade — dan catatan
        // keseimbangan di <style> menyebut kedua nama kartu itu. Mencari
        // frasa telanjang membuat uji ini merah oleh prosa kodenya sendiri.
        ->not->toContain('<h2 class="dsb-kartu-judul">Paket yang cocok dengan jawabannya</h2>')
        ->not->toContain('<h2 class="dsb-kartu-judul">Jejak nomor ini</h2>');

    pfjTulis('fyj-rinci-biasa', $isi, 'fyj-rinci');
});

/*
 | Tangkapan KEDUA layar rinci: peserta yang belum disentuh siapa pun.
 |
 | Cabang kosong tiap kartu barunya BERBEDA bentuk, bukan sekadar lebih
 | pendek: tombolnya "Tandai sudah dihubungi" (hijau, lebih panjang) bukan
 | "Lepas tanda", catatannya kalimat hampa bukan kutipan, kartu paket dan
 | kartu jejak HILANG seluruhnya, dan vouchernya memakai lencana abu. Diukur
 | dengan tangkapan yang kaya saja, tidak satu pun dari bentuk itu pernah
 | tergambar — dan dua di antaranya justru yang paling sering terlihat admin.
 */
test('tulis pratinjau layar rinci peserta yang belum ditindaklanjuti', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    Http::clearResolvedInstances();
    app()->forgetInstance(Illuminate\Http\Client\Factory::class);
    cache()->flush();

    Http::fake(['*' => Http::response(['data' => pfjPeserta([
        'id' => 88,
        'voucher' => 'ORCHA-2BZ9XC',
        'nama' => 'Dimas',
        'email' => null,
        'instansi' => null,
        'jabatan' => null,
        'minat' => [],
        'minat_teks' => '',
        'rencana' => null,
        'gathering' => 'Tidak',
        'wilayah' => '',
        'tempat' => '',
        'rute' => [],
        'alternatif' => [],
        'voucher_berlaku' => false,
        'voucher_sebab' => 'Sudah kedaluwarsa',
        'jawaban_rinci' => [],
        'paket_cocok' => [],
        'pengisian_lain' => [],
        'pesanan' => [],
    ])])]);

    $isi = $this->actingAs(pfjAdmin())
        ->get('/admin/orcha/find-your-journey/ORCHA-2BZ9XC')->assertOk()->getContent();

    expect($isi)->toContain('Belum dihubungi siapa pun')
        ->toContain('Belum ada catatan telepon')
        ->toContain('Sudah kedaluwarsa')
        // Kartu yang memang TIDAK digambar — penegasan terbalik, supaya
        // tangkapan ini tidak diam-diam berubah jadi salinan yang kaya.
        ->not->toContain('Paket yang cocok dengan jawabannya');

    pfjTulis('fyj-rinci-sepi', $isi, 'fyj-rinci');
});
