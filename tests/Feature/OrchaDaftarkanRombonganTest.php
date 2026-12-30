<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Mendaftarkan rombongan private trip dan study tour dari lemon.
 *
 * Keduanya tidak pernah mendaftar lewat website, dan itu bukan kekurangan
 * melainkan bentuk jualannya. Tetapi begitu disepakati, rombongannya HARUS
 * masuk sistem — tanpa itu ia tidak punya kode pemesanan, tidak bisa mengisi
 * riwayat kesehatan, tidak masuk manifes, dan tidak terhitung di laporan
 * keuntungan.
 */
function adminRombongan(): User
{
    $role = Role::create(['name' => 'uji-romb-'.uniqid(), 'description' => 'Peran untuk uji rombongan']);

    $permission = Permission::firstOrCreate(
        ['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']
    );
    $role->permissions()->attach($permission->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    // Bawaannya KOSONG dan TIDAK menolak: pita titipan yang terbit di tiap uji
    // lain membuat jarum "tidak ada" di uji mana pun berhenti berarti.
    config()->set('uji.saldo_pemesan', []);
    config()->set('uji.tolak_saldo', false);
    cache()->forget('orcha.rujukan');
    cache()->forget('orcha.rab.siap-pendaftaran');

    Http::fake(function ($permintaan) {
        /*
         | Daftar RAB siap pakai — dipanggil layarnya tiap kali digambar.
         |
         | Harus diperiksa SEBELUM cabang mana pun yang memulangkan bentuk
         | rujukan: tanpa cabangnya, panggilan ini jatuh ke balasan terakhir
         | dan layar mengira daftar RAB-nya berisi 'status_pendaftaran' serta
         | 'paket_wisata' — lalu mati saat membaca $r['kode'].
         */
        if (str_contains($permintaan->url(), '/rab/siap-pendaftaran')) {
            return Http::response(['data' => config('uji.rab_siap', [])]);
        }

        /*
         | Daftar pelanggan — dan cabangnya WAJIB ada di sini, bukan dipasang
         | Http::fake kedua di dalam ujinya: fake yang dipanggil dua kali
         | MENAMBAH tiruan dan yang terdaftar lebih dulu menang, jadi tiruan
         | pelanggan yang dipasang belakangan tidak pernah dipakai.
         |
         | Yang terjadi bukan uji merah yang jelas melainkan render MELEDAK:
         | balasan terakhir di bawah berisi 'status_pendaftaran' dan kawannya,
         | layar membacanya sebagai baris pelanggan, lalu mati di $orang['nama'].
         | Itu yang menyingkap cacatnya — barisnya kini disaring di komponen.
         */
        if (str_contains($permintaan->url(), '/pelanggan')) {
            return Http::response([
                'data' => config('uji.pelanggan', []),
                'meta' => [],
            ]);
        }

        /*
         | Kedua cabang ini WAJIB di atas cabang POST /pendaftaran di
         | bawahnya: alamatnya memuat "/pendaftaran" juga, dan Http::fake
         | memulangkan cabang yang cocok LEBIH DULU. Ditaruh di bawah,
         | permintaan bayar-doku dijawab dengan muatan pendaftaran — jawaban
         | yang bentuknya sah, jadi ujinya hijau tanpa pernah memanggil yang
         | dimaksud.
         */
        if (str_contains($permintaan->url(), '/bayar-doku')) {
            return Http::response([
                'data' => config('uji.tagihan_doku', [
                    'url' => 'https://sandbox.doku.com/bayar/abc123',
                    'kedaluwarsa_teks' => '30 menit',
                    'nominal_teks' => 'Rp 2.100.000',
                ]),
                'pesan' => 'Halaman pembayaran dibuatkan.',
            ]);
        }

        /*
         | Posisi tagihan, diminta sekali sesudah pendaftarannya tersimpan.
         | Bawaannya KOSONG: layarnya harus tetap utuh saat Orcha tidak
         | menjawab pertanyaan tambahan ini, dan uji yang selalu mendapat
         | angka tidak pernah membuktikannya.
         */
        /*
         | "Pakai titipan" — DI ATAS cabang POST /pendaftaran di bawahnya.
         |
         | Alamatnya memuat "/pendaftaran" juga, dan Http::fake memulangkan
         | cabang yang cocok LEBIH DULU. Ditaruh di bawah, permintaan titipan
         | dijawab dengan muatan pendaftaran — jawaban yang bentuknya sah,
         | jadi ujinya hijau tanpa pernah memanggil yang dimaksud.
         */
        if (str_contains($permintaan->url(), '/pakai-saldo')) {
            return config('uji.tolak_saldo')
                ? Http::response(['message' => 'Tidak ada titipan yang bisa dipakai.'], 422)
                : Http::response(['pesan' => 'Titipan dipakai.', 'data' => []], 201);
        }

        if (preg_match('#/pendaftaran/\d+$#', $permintaan->url()) && $permintaan->method() === 'GET') {
            return Http::response(['data' => [
                'tagihan' => config('uji.tagihan', []),
                // Titipan pemesannya menumpang permintaan yang sama — begitu
                // juga di Orcha, dan itu yang membuat layar Daftarkan tidak
                // perlu satu perjalanan jaringan lagi.
                'saldo_pemesan' => config('uji.saldo_pemesan', []),
            ]]);
        }

        if (str_contains($permintaan->url(), '/pendaftaran') && $permintaan->method() === 'POST') {
            return Http::response(['data' => [
                'id' => 12, 'kode' => 'OT-0309-K7QMXV', 'nama' => 'Panitia Sekolah',
                'whatsapp' => '081234567890', 'jumlah_peserta' => 3,
                'paket' => ['id' => 5, 'nama' => 'Study Tour SMA Uji', 'titik_jemput' => []],
                /*
                 | Alamatnya disetel lewat config supaya uji bisa menggantinya.
                 |
                 | Http::fake yang dipanggil dua kali MENAMBAH tiruan, bukan
                 | menggantinya — dan yang terdaftar lebih dulu menang. Uji yang
                 | memasang tiruannya sendiri di tengah jalan lalu tidak berlaku,
                 | tanpa galat apa pun.
                 */
                'tautan_kesehatan' => config('uji.tautan_kesehatan',
                    'https://orchajourney.com/riwayat-kesehatan?kode=OT-0309-K7QMXV'),
            ]], 201);
        }

        return Http::response(['data' => [
            'status_pendaftaran' => ['baru' => 'Baru'],
            /*
             | Dua kunci yang menghidupkan panel "Bantu bayar" di lembar
             | serah. Bawaannya MATI — panel yang muncul di setiap uji
             | lain akan membuat jarum "tidak ada" di uji mana pun berhenti
             | berarti, dan layarnya memang menyembunyikan seluruh seksi
             | saat Orcha tidak menawarkan satu jalur pun.
             */
            'doku' => config('uji.doku', ['aktif' => false, 'metode' => []]),
            'pembayaran' => config('uji.pembayaran', []),
            /*
             | Daftarnya lewat config supaya uji bisa menggantinya.
             |
             | Http::fake yang dipanggil dua kali MENAMBAH tiruan, bukan
             | menggantinya — dan yang terdaftar lebih dulu menang. Uji yang
             | memasang tiruannya sendiri di tengah jalan lalu tidak berlaku,
             | tanpa galat apa pun.
             */
            'paket_wisata' => config('uji.paket_wisata', [
                ['id' => 5, 'nama' => 'Study Tour SMA Uji', 'kategori' => 'study_tour',
                    'tanggal_berangkat' => now()->addDays(30)->toDateString()],
                ['id' => 6, 'nama' => 'Open Trip Banyuwangi', 'kategori' => 'open_trip',
                    'tanggal_berangkat' => now()->addDays(10)->toDateString()],
                ['id' => 7, 'nama' => 'Private Trip Premium', 'kategori' => 'private_trip',
                    'tanggal_berangkat' => null],
            ]),
        ]]);
    });
});

function isiRombongan($halaman)
{
    /*
     | tanpaRab DINYATAKAN, bukan dibiarkan kosong.
     |
     | Sejak rombongan wajib tertaut RAB — kalau tidak ia hilang dari Rekap
     | Pengeluaran, Tunggakan, dan Keuangan Trip tanpa satu pun galat —
     | menyimpan tanpa memilih RAB ditahan di layar. Uji di berkas ini
     | menguji hal lain (tempelan nama, format rupiah, kuota tanggal), jadi
     | semuanya mengambil jalan "memang tanpa RAB" dengan sengaja; jalur
     | RAB-nya sendiri diuji di OrchaRombonganRabTest.
     */
    return $halaman
        ->set('tanpaRab', true)
        ->set('paketId', '5')
        ->set('nama', 'Panitia Sekolah')
        ->set('whatsapp', '081234567890')
        ->set('jumlahPeserta', 3)
        ->set('peserta', [
            ['nama' => 'Budi', 'titik_jemput' => 'Sekolah'],
            ['nama' => 'Sari', 'titik_jemput' => 'Sekolah'],
            ['nama' => 'Rian', 'titik_jemput' => 'Sekolah'],
        ]);
}

test('paketnya dikelompokkan, private trip dan study tour didahulukan', function () {
    // Merekalah yang mengisi layar ini. Open trip tetap ada — sebagian
    // pemesanannya pun datang lewat telepon.
    Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->assertSeeInOrder(['Private Trip', 'Study Tour', 'Open Trip']);
});

test('kategori yang belum punya paket TETAP ditulis', function () {
    /*
     | Bug yang ditemukan saat memakainya, bukan saat mengujinya.
     |
     | Grupnya dilewati begitu saja saat kosong, dan itu membuat layarnya
     | berbohong tentang dirinya sendiri: admin yang mencari Study Tour tidak
     | menemukannya, lalu menyimpulkan study tour tidak didukung — padahal
     | yang kurang cuma paketnya belum dibuat.
     |
     | Ketiadaan yang diam terbaca sebagai ketidakmampuan.
     */
    config()->set('uji.paket_wisata', [
        ['id' => 6, 'nama' => 'Open Trip Banyuwangi', 'kategori' => 'open_trip',
            'tanggal_berangkat' => now()->addDays(10)->toDateString()],
    ]);

    $k = Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class);

    /*
     | Sejak 23 Des 2026 bentuknya TAB, bukan optgroup — jadi "tetap ditulis"
     | kini berarti: tabnya ada, DAN angkanya 0 terbaca sebelum ditekan.
     | Angka itulah yang menggantikan baris "— belum ada paket X —" yang dulu
     | ada di dalam <select>: yang lama hanya terbaca sesudah pemilihnya
     | dibuka, yang sekarang terbaca tanpa dibuka sama sekali.
     */
    expect($k->instance()->tabKategori())->toBe([
        ['kunci' => 'private_trip', 'label' => 'Private Trip', 'jumlah' => 0],
        ['kunci' => 'study_tour', 'label' => 'Study Tour', 'jumlah' => 0],
        // Jenis keempat sejak 30 Des 2026. Didaftarkan APA ADANYA di sini,
        // bukan diturunkan dari labelKategori(): yang diuji justru bahwa
        // tabnya tergambar lengkap dengan urutannya, dan uji yang membaca
        // tabel yang sama dengan kode yang diujinya tidak membuktikan apa pun.
        ['kunci' => 'event_kantor', 'label' => 'Event Kantor', 'jumlah' => 0],
        ['kunci' => 'open_trip', 'label' => 'Open Trip', 'jumlah' => 1],
    ]);

    $k->assertSee('Study Tour');

    // Dan menekannya menyebut keadaannya BESERTA jalan keluarnya — keadaan
    // tanpa jalan keluar meninggalkan admin di layar yang sama.
    $k->call('pilihKategori', 'study_tour')
        ->assertSee('Belum ada paket Study Tour')
        ->assertSee('Buat paketnya dulu');
});

test('tab terbuka pada jenis yang BERISI, bukan pada yang kebetulan pertama', function () {
    /*
     | Membuka layar di Private Trip yang kebetulan kosong membuatnya terlihat
     | tidak punya paket sama sekali — padahal paketnya ada di tab sebelah.
     | Admin lalu pergi membuat paket yang sudah ada.
     */
    config()->set('uji.paket_wisata', [
        ['id' => 6, 'nama' => 'Open Trip Banyuwangi', 'kategori' => 'open_trip',
            'tanggal_berangkat' => now()->addDays(10)->toDateString()],
    ]);

    $k = Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class);

    expect($k->instance()->kategoriAktif())->toBe('open_trip');
    $k->assertSee('Open Trip Banyuwangi');
});

test('tab yang DIPILIH tangan menang, walau kosong', function () {
    // Kalau tidak, menekan tab kosong terlihat persis seperti tombol rusak.
    config()->set('uji.paket_wisata', [
        ['id' => 6, 'nama' => 'Open Trip Banyuwangi', 'kategori' => 'open_trip',
            'tanggal_berangkat' => now()->addDays(10)->toDateString()],
    ]);

    $k = Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class)
        ->call('pilihKategori', 'study_tour');

    expect($k->instance()->kategoriAktif())->toBe('study_tour');
    expect($k->instance()->paketTab())->toBe([]);
});

test('berpindah tab TIDAK membuang paket yang sudah dipilih', function () {
    /*
     | Admin yang mengintip tab sebelah untuk membandingkan harga lalu
     | kehilangan pilihannya akan mengetik ulang seluruh rombongannya.
     |
     | Dan pemilihnya tetap MENGGAMBAR pilihan itu: <select> yang menampilkan
     | "Pilih paket..." padahal paketId terisi membuat layar berbohong tentang
     | keadaannya sendiri, dan admin memilih ulang paket yang tidak pernah
     | lepas.
     */
    $k = Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')                 // Study Tour SMA Uji
        ->call('pilihKategori', 'open_trip');

    expect($k->get('paketId'))->toBe('5');
    expect($k->instance()->paketTerpilihDiLuarTab()['id'])->toBe(5);

    $k->assertSee('Sudah dipilih')
        ->assertSee('Study Tour SMA Uji');
});

test('tab hanya memuat paket jenisnya sendiri', function () {
    // Tab yang tetap menampilkan semuanya bukan tab, cuma hiasan.
    $k = Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class)
        ->call('pilihKategori', 'open_trip');

    $nama = array_column($k->instance()->paketTab(), 'nama');

    expect($nama)->toBe(['Open Trip Banyuwangi']);
});

test('jenis yang tidak dikenal tidak bisa dipaksa masuk lewat muatan Livewire', function () {
    /*
     | Dialog dan tab BUKAN pengaman — muatan Livewire bisa dikirim tanpa
     | pernah melewati layar. Kalau kunci asing diterima, kategoriAktif()
     | memulangkannya dan labelKategori()[...] mati dengan "Undefined array
     | key" — layar putih, bukan penolakan.
     */
    $k = Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class)
        ->call('pilihKategori', 'trip_bulan');

    expect($k->get('kategoriTab'))->toBe('');
    expect($k->instance()->kategoriAktif())->toBe('private_trip');
});

test('saat semua kategori terisi, tidak ada peringatan yang mengganggu', function () {
    // Peringatan yang muncul terus akhirnya diabaikan, termasuk saat ia benar.
    // Bawaannya sudah memuat ketiga kategori.
    Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->assertDontSee('belum ada paket');
});

test('tempelan boleh menyertakan titik jemput di baris yang sama', function () {
    /*
     | Daftar panitia hampir selalu memuat titik jemput di sebelah namanya —
     | kolom Excel yang disalin datang dipisah tab, ketikan tangan dipisah
     | koma. Sebelumnya seluruh baris dibaca sebagai nama, sehingga "Budi,
     | Terminal Bungurasih" masuk sebagai satu nama panjang yang lalu tidak
     | cocok dengan nama mana pun saat riwayat kesehatan diisi.
     */
    $halaman = Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('tempel', "Budi Santoso, Terminal Bungurasih\nSari Dewi; Stasiun Gubeng\nRian Pratama\tTerminal Bungurasih");

    $peserta = $halaman->get('peserta');

    expect($peserta[0])->toBe(['nama' => 'Budi Santoso', 'titik_jemput' => 'Terminal Bungurasih', 'jenis_kelamin' => ''])
        ->and($peserta[1])->toBe(['nama' => 'Sari Dewi', 'titik_jemput' => 'Stasiun Gubeng', 'jenis_kelamin' => ''])
        ->and($peserta[2])->toBe(['nama' => 'Rian Pratama', 'titik_jemput' => 'Terminal Bungurasih', 'jenis_kelamin' => '']);
});

test('baris tanpa titik jemput memakai titik jemput utama', function () {
    // Rombongan sekolah berangkat dari satu titik. Yang menyebut titiknya
    // sendiri menang; yang tidak, ikut titik utama.
    $halaman = Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('titikJemput', 'Halaman sekolah')
        ->call('tempel', "Budi\nSari, Stasiun Gubeng");

    $peserta = $halaman->get('peserta');

    expect($peserta[0]['titik_jemput'])->toBe('Halaman sekolah')
        ->and($peserta[1]['titik_jemput'])->toBe('Stasiun Gubeng');
});

test('daftar peserta bisa diunggah sebagai berkas CSV', function () {
    /*
     | Daftar study tour biasanya sudah berbentuk berkas sejak awal — dikirim
     | panitia sebagai lampiran. Menyuruh admin membukanya lalu menyalin
     | isinya ke kotak tempelan hanya memindahkan pekerjaan, dan pada empat
     | puluh baris pekerjaan itu cukup melelahkan untuk akhirnya dilewati.
     */
    $berkas = \Illuminate\Http\UploadedFile::fake()->createWithContent(
        'peserta.csv',
        "Nama,Titik Jemput\nBudi Santoso,Terminal Bungurasih\nSari Dewi,Stasiun Gubeng\n"
    );

    $halaman = Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('berkasPeserta', $berkas);

    $peserta = $halaman->get('peserta');

    // Baris judul "Nama" tidak ikut jadi peserta.
    expect($peserta)->toHaveCount(2)
        ->and($peserta[0]['nama'])->toBe('Budi Santoso')
        ->and($peserta[0]['titik_jemput'])->toBe('Terminal Bungurasih')
        ->and($halaman->get('jumlahPeserta'))->toBe(2);
});

test('berkas yang bukan Excel atau CSV ditolak', function () {
    Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('berkasPeserta', \Illuminate\Http\UploadedFile::fake()->image('foto.jpg'))
        ->assertHasErrors('berkasPeserta');
});

test('berkasnya dilepas setelah dibaca, tidak tertinggal', function () {
    /*
     | Berkas yang tertinggal terbaca lagi saat Livewire menggambar ulang, dan
     | daftar rombongan sebelumnya muncul di rombongan berikutnya.
     */
    $berkas = \Illuminate\Http\UploadedFile::fake()->createWithContent(
        'peserta.csv', "Budi Santoso,Terminal Bungurasih\n"
    );

    Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('berkasPeserta', $berkas)
        ->assertSet('berkasPeserta', null);
});

test('menempel daftar nama membuang nomor urutnya', function () {
    /*
     | Daftar peserta study tour datang sebagai satu blok teks, kadang
     | bernomor. Mengetiknya ulang untuk empat puluh siswa adalah pekerjaan
     | yang membuat layar ini tidak dipakai sama sekali, dan rombongannya
     | kembali dicatat di kertas.
     */
    $halaman = Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('tempel', "1. Budi Santoso\n2) Sari Dewi\n3 - Rian Pratama\n\n");

    expect($halaman->get('peserta'))->toHaveCount(3)
        ->and($halaman->get('peserta')[0]['nama'])->toBe('Budi Santoso')
        ->and($halaman->get('peserta')[2]['nama'])->toBe('Rian Pratama');
});

test('menempel daftar ikut menyesuaikan jumlah pesertanya', function () {
    /*
     | Angka itulah yang mengalikan harga jadi tagihan. Membiarkannya
     | tertinggal di angka lama setelah empat puluh nama ditempel berarti
     | rombongan empat puluh orang ditagih untuk satu orang.
     */
    Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('tempel', "Budi\nSari\nRian\nDewi")
        ->assertSet('jumlahPeserta', 4);
});

test('titik jemput utama menular ke tiap baris yang ditempel', function () {
    // Rombongan sekolah berangkat dari satu titik yang sama. Mengetiknya empat
    // puluh kali adalah pekerjaan yang akhirnya dilewati, dan manifes sopirnya
    // kosong.
    $halaman = Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('titikJemput', 'Halaman sekolah')
        ->call('tempel', "Budi\nSari");

    expect($halaman->get('peserta')[0]['titik_jemput'])->toBe('Halaman sekolah');
});

test('paket, nama, dan nomor wajib', function () {
    // tanpaRab dulu: penjaga RAB berdiri SEBELUM validasi, jadi tanpa ini
    // yang diperiksa cuma galat rabId dan ketiga medan ini tidak pernah
    // sampai divalidasi.
    Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->call('simpan')
        ->assertHasErrors(['paketId', 'nama', 'whatsapp']);
});

test('menyimpan tanpa menyebut RAB sama sekali ditahan', function () {
    /*
     | Penjaganya berdiri lebih dulu daripada validasi medan lain, dan itu
     | disengaja: yang hilang kalau dilewatkan tidak kelihatan sampai
     | berbulan kemudian, saat rekap pengeluaran dibuka dan rombongan ini
     | tidak ada di sana.
     */
    Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->set('nama', 'Panitia Sekolah')
        ->set('whatsapp', '081234567890')
        ->call('simpan')
        ->assertHasErrors('rabId');

    Http::assertNotSent(fn ($p) => $p->method() === 'POST');
});

test('nama peserta yang lebih banyak daripada jumlahnya ditahan', function () {
    /*
     | Selisihnya hampir selalu berarti admin menempel daftar lalu lupa
     | menyesuaikan angkanya — dan akibatnya tagihan yang tidak sesuai dengan
     | orang yang berangkat. Ditahan sebelum siapa pun menerima kode pemesanan
     | yang salah.
     */
    isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->set('jumlahPeserta', 2)
        ->call('simpan')
        ->assertHasErrors('jumlahPeserta');

    Http::assertNotSent(fn ($p) => $p->method() === 'POST');
});

test('nama peserta boleh menyusul, jumlahnya saja yang harus benar', function () {
    /*
     | Panitia sering menyepakati jumlahnya lebih dulu dan menyusul daftar
     | namanya seminggu kemudian. Menahan pendaftarannya sampai daftar nama
     | lengkap berarti rombongannya tidak punya kode pemesanan justru pada masa
     | ia paling perlu dikonfirmasi.
     */
    Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '5')
        ->set('nama', 'Panitia Sekolah')
        ->set('whatsapp', '081234567890')
        ->set('jumlahPeserta', 40)
        ->call('simpan')
        ->assertHasNoErrors();
});

test('yang tersimpan berpindah ke layar serah terima, bukan formulir lagi', function () {
    /*
     | Formulir yang tetap terbuka dengan pesan hijau kecil membuat admin ragu
     | apakah tersimpan, lalu menekan Simpan lagi — dan rombongan yang sama
     | masuk dua kali dengan dua kode berbeda.
     */
    isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->call('simpan')
        ->assertSee('Rombongan terdaftar')
        ->assertSee('OT-0309-K7QMXV')
        ->assertDontSee('Daftarkan rombongan</span>');
});

test('serah terima memuat tautan riwayat kesehatan apa adanya dari Orcha', function () {
    /*
     | Alamat publiknya milik Orcha. Merakitnya di lemon berarti nama rutenya
     | ditebak dari sini, dan tebakan itu diam saat rutenya berubah — tautan
     | yang salah membawa panitia ke halaman galat, dan yang menyalahkan
     | dirinya sendiri panitianya.
     */
    isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->call('simpan')
        ->assertSee('riwayat-kesehatan?kode=OT-0309-K7QMXV');
});

test('serah terima memperingatkan bahwa tautannya belum jalan sebelum dibayar', function () {
    /*
     | Formulir riwayat kesehatan menolak kode yang pesanannya belum membayar —
     | penjagaan yang memang diminta. Akibatnya tautan ini belum berguna sampai
     | statusnya dimajukan, dan yang menemukan penolakannya bukan admin
     | melainkan panitia yang sudah menyebarkannya ke empat puluh siswa.
     */
    isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->call('simpan')
        ->assertSee('belum bisa dipakai sebelum pembayaran tercatat');
});

test('tombol daftarkan lain mengosongkan layar', function () {
    isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->call('simpan')
        ->call('lagi')
        ->assertSet('hasil', [])
        ->assertSet('nama', '')
        ->assertSet('jumlahPeserta', 1)
        ->assertSee('Untuk rombongan yang sudah disepakati');
});

test('halamannya bisa dibuka, tidak tertelan rute berparameter', function () {
    /*
     | /admin/orcha/pendaftaran/{pendaftaran} terdaftar lebih dulu, jadi tanpa
     | penempatan yang benar "daftarkan" terbaca sebagai nomor pendaftaran dan
     | halaman ini tidak pernah bisa dibuka. Jebakan yang sama sudah pernah
     | kena di jalur API, pada "perhatian".
     */
    $this->actingAs(adminRombongan())
        ->get(route('admin.orcha.pendaftaran.daftarkan'))
        ->assertOk()
        ->assertSee('Daftarkan Rombongan');
});

test('nama yang ditempel BENAR-BENAR tergambar di kotaknya', function () {
    /*
     | Markup dari server tidak memuat nilai isian yang diikat wire:model; yang
     | mengisinya skrip Livewire setelah halaman hidup. Akibatnya empat puluh
     | nama yang baru ditempel tergambar sebagai empat puluh kotak kosong — dan
     | yang melihatnya menyimpulkan tempelannya gagal, lalu mengetiknya satu
     | per satu.
     |
     | Uji keadaan tidak menangkap ini: $peserta memang sudah terisi. Yang
     | perlu diperiksa MARKUP-nya, karena itu yang dilihat admin.
     */
    Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('titikJemput', 'Halaman sekolah')
        ->call('tempel', "Budi Santoso\nSari Dewi")
        ->assertSee('value="Budi Santoso"', false)
        ->assertSee('value="Sari Dewi"', false)
        ->assertSee('value="Halaman sekolah"', false);
});

test('jumlah peserta hasil tempelan juga tergambar, bukan kosong', function () {
    // Angka yang tergambar kosong membuat admin mengetiknya ulang — dan angka
    // itulah yang mengalikan harga jadi tagihan.
    Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('tempel', "Budi\nSari\nRian\nDewi")
        ->assertSee('value="4"', false);
});

test('SELURUH isian menulis nilainya ke markup, bukan cuma baris peserta', function () {
    /*
     | Bagian atas formulir mengidap hal yang sama: markup dari server tidak
     | memuat nilai yang diikat wire:model.
     |
     | Terasanya saat Livewire menggambar ulang halaman — misalnya sesudah
     | menempel daftar nama, atau sesudah validasi gagal. Isian yang sudah
     | diketik tergambar kosong, dan admin mengetiknya ulang seluruhnya.
     */
    Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('nama', 'Panitia SMA 3')
        ->set('whatsapp', '081234567890')
        ->set('email', 'panitia@sekolah.test')
        ->set('titikJemput', 'Halaman sekolah')
        ->set('hargaJual', '750000')
        ->set('catatan', 'Sudah termasuk konsumsi')
        // Harganya diformat ulang saat isiannya ditinggalkan, jadi yang
        // tergambar bentuk bertitiknya.
        ->assertSee('value="750.000"', false)
        ->assertSee('value="Panitia SMA 3"', false)
        ->assertSee('value="081234567890"', false)
        ->assertSee('value="panitia@sekolah.test"', false)
        ->assertSee('value="Halaman sekolah"', false)
        // Textarea menyimpan nilainya sebagai isi elemen, bukan atribut.
        ->assertSee('>Sudah termasuk konsumsi</textarea>', false);
});

test('tautan yang menunjuk mesin lokal ditahan sebelum terkirim', function () {
    /*
     | route() merakit alamatnya dari APP_URL di server Orcha. Bila kunci itu
     | masih berisi localhost — hal yang lolos diam-diam karena seluruh sisi
     | lain aplikasi tetap jalan — tautannya terkirim ke empat puluh siswa dan
     | tidak bisa dibuka siapa pun kecuali orang yang duduk di server itu.
     |
     | Kegagalannya baru ketahuan lewat keluhan, dan yang menanggung malunya
     | panitia yang menyebarkannya.
     */
    config()->set('uji.tautan_kesehatan', 'http://127.0.0.1:8000/riwayat-kesehatan?kode=OT-0309-K7QMXV');

    isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->call('simpan')
        ->assertSee('Jangan kirim tautan ini');
});

test('tautan yang sudah benar tidak ikut diperingatkan', function () {
    // Peringatan yang muncul terus akhirnya diabaikan, termasuk saat ia benar.
    isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->call('simpan')
        ->assertDontSee('Jangan kirim tautan ini');
});

test('harga tergambar bertitik, bukan deretan angka yang harus dihitung jarinya', function () {
    /*
     | "140000000" di layar memaksa yang membacanya menghitung nolnya dengan
     | jari — dan pada harga rundingan yang dirapatkan lewat telepon, satu nol
     | yang terlewat adalah selisih sepuluh kali lipat.
     |
     | Diformat saat isiannya DITINGGALKAN, bukan saat diketik: memformat tiap
     | ketukan membuat kursor melompat ke ujung setiap kali pemisah ribuan
     | bertambah.
     */
    Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('hargaJual', '140000000')
        ->assertSet('hargaJual', '140.000.000')
        ->set('hargaModal', 'Rp 19.000.000')
        ->assertSet('hargaModal', '19.000.000');
});

test('titik pemisah tidak pernah ikut terkirim ke Orcha', function () {
    // Yang dikirim angkanya, bukan yang tampil. Titik yang ikut membuat Orcha
    // menolaknya sebagai bukan-angka, dan penolakannya sampai ke admin sebagai
    // pesan yang tidak menunjuk kotak mana pun.
    isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->set('hargaJual', '140000000')
        ->set('hargaModal', '19000000')
        ->call('simpan');

    Http::assertSent(fn ($p) => $p->method() === 'POST'
        && $p['harga_jual'] === 140000000
        && $p['harga_modal'] === 19000000);
});

test('kolom di sebelah pendamping gratis tidak dibiarkan menganga', function () {
    /*
     | Dua isian pada baris bertiga menyisakan ruang kosong sepertiga lebar
     | layar, dan ruang kosong di tengah formulir terbaca sebagai sesuatu yang
     | belum selesai dimuat.
     |
     | Yang ditaruh di sana bukan pengisi: total tagihan adalah angka yang
     | admin hitung sendiri dengan kalkulator saat merundingkan harga per orang
     | dengan sekolah.
     */
    Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->assertSee('Total tagihan')
        // Sebelum harganya diisi, kotaknya tetap tergambar dengan keterangan —
        // bukan kosong yang membingungkan.
        ->assertSee('menunggu harga & jumlah');
});

test('total tagihan menghitung yang DITAGIH, bukan yang berangkat', function () {
    // Guru pendamping ikut berangkat tetapi tidak dibayar. Total yang
    // mengalikan seluruh peserta membuat angka yang ditawarkan ke sekolah
    // lebih besar daripada yang akan ditagihkan.
    Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('hargaJual', '500000')
        ->set('jumlahPeserta', 42)
        ->set('pendampingGratis', 2)
        ->assertSee('Rp 20.000.000')
        ->assertSee('42 berangkat')
        ->assertSee('40 ditagih');
});

/* ---------------- BIAYA TETAP PER ROMBONGAN ---------------- */

test('biaya tetap terkirim terpisah dari modal per orang', function () {
    /*
     | Dua satuan yang berbeda, dan memaksanya jadi satu kolom menuntut admin
     | membagi sendiri tiap kali. Selama ia ingat, hasilnya benar. Yang
     | benar-benar terjadi adalah ia memakai ulang angka rombongan
     | sebelumnya — dan rombongan bertiga lalu dilaporkan untung besar padahal
     | satu carter busnya saja lebih mahal daripada seluruh omzetnya.
     */
    isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->set('hargaJual', '1000000')
        ->set('hargaModal', '400000')
        ->set('biayaTetap', '3.000.000')
        ->call('simpan');

    Http::assertSent(fn ($p) => $p->method() === 'POST'
        && $p['harga_modal'] === 400000
        && $p['biaya_tetap'] === 3000000);
});

test('biaya tetap yang dikosongkan terkirim nol, bukan null', function () {
    /*
     | Nol berarti "memang tidak ada", dan itu keadaan normal seluruh open
     | trip. Null berarti "belum diketahui" dan membuat laporan menolak
     | menghitung — arti yang sama sekali berbeda untuk kotak yang sengaja
     | dilewati admin.
     */
    isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->set('hargaJual', '1000000')
        ->call('simpan');

    Http::assertSent(fn ($p) => $p->method() === 'POST' && $p['biaya_tetap'] === 0);
});

test('biaya tetap ikut diformat bertitik', function () {
    Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('biayaTetap', 'Rp 3000000')
        ->assertSet('biayaTetap', '3.000.000');
});

test('akibat harga terbaca sebelum rombongannya masuk, bukan berbulan kemudian', function () {
    /*
     | Inilah satu-satunya tempat admin bisa melihat bahwa harga yang ia
     | sepakati ternyata merugi. Angka yang sama baru muncul di laporan
     | keuntungan berbulan-bulan kemudian — dan pada saat itu tidak ada lagi
     | yang bisa dikerjakan terhadapnya.
     */
    $layar = Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('jumlahPeserta', 3)
        ->set('hargaJual', '750000')
        ->set('hargaModal', '300000')
        ->set('biayaTetap', '3000000');

    // Modal sesungguhnya Rp 1.300.000 per kepala, bukan Rp 300.000 yang
    // diketik — dan harga Rp 750.000 berarti rugi Rp 1.650.000.
    expect($layar->instance()->modalPerKepala())->toBe(1_300_000)
        ->and($layar->instance()->perkiraanUntung())->toBe(-1_650_000);

    $layar->assertSee('Rp 1.300.000')
        ->assertSee('merugi');
});

test('rombongan besar dengan angka yang sama tidak diperingatkan', function () {
    // Penjaga arah sebaliknya: peringatan yang muncul di setiap rombongan
    // berhenti dibaca dalam sehari.
    $layar = Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('jumlahPeserta', 30)
        ->set('hargaJual', '750000')
        ->set('hargaModal', '300000')
        ->set('biayaTetap', '3000000');

    expect($layar->instance()->modalPerKepala())->toBe(400_000)
        ->and($layar->instance()->perkiraanUntung())->toBe(10_500_000);

    $layar->assertDontSee('merugi');
});

test('mengetik satu medan pemesan tidak menyentuh dua medan lainnya', function () {
    /*
     | Dilaporkan 23 Des 2026: "saat mengetik nama pemesan di nomor whatsapp
     | juga ikut ke ketik, ketik di email di nomor whatsapp juga ikut ke
     | ketik, saat ketik nomor whatsapp nama dan email juga ikut ke ketik".
     |
     | Uji ini memisahkan SERVER dari peramban. Kalau ia merah, penyebabnya
     | ada di komponen — hook updated(), properti yang berbagi nama, atau
     | wire:model yang tertukar. Kalau hijau, komponennya bersih dan yang
     | menyalin ada di sisi peramban, dan di situlah mencarinya.
     |
     | Dijalankan pertama kali ia HIJAU, jadi tidak ada penyalinan di server.
     | Tetap disimpan: ia yang menjaga agar perbaikan di sisi peramban tidak
     | ditambal dengan menyalin nilai di komponen.
     */
    $k = Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class)
        ->set('nama', 'joko');

    expect($k->get('whatsapp'))->toBe('')
        ->and($k->get('email'))->toBe('');

    $k->set('whatsapp', '08123');

    expect($k->get('nama'))->toBe('joko')
        ->and($k->get('email'))->toBe('');

    $k->set('email', 'joko@gmail.com');

    expect($k->get('nama'))->toBe('joko')
        ->and($k->get('whatsapp'))->toBe('08123');
});

test('atribut pemisah medan kontak benar-benar sampai ke HTML yang dirender', function () {
    /*
     | Penjaga di OrchaMedanKontakTerpisahTest membaca SUMBER Blade-nya. Itu
     | belum membuktikan atributnya sampai ke peramban: medan ini bisa saja
     | berada di dalam cabang @if yang tidak pernah menyala, dan penjaga
     | berbasis berkas akan tetap hijau sambil halaman sungguhan mengirim
     | input telanjang — persis bentuk "penjaga yang lolos hampa".
     |
     | Yang diperbaiki: Safari menebak nama/WhatsApp/email satu grup kartu
     | kontak dan mengisinya sekaligus. Dilaporkan 23 Des 2026.
     */
    $html = Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class)->html();

    foreach (['nama', 'whatsapp', 'surel'] as $medan) {
        expect($html)->toContain('id="dk-'.$medan.'"')
            ->toContain('name="pemesan_'.$medan.'"')
            ->toContain('for="dk-'.$medan.'"');
    }

    expect(substr_count($html, 'autocomplete="off"'))->toBeGreaterThanOrEqual(3);

    /*
     | Putaran kedua: type="email" dicabut juga, karena id/name/for/autocomplete
     | saja tidak menghentikan AutoFill Safari.
     */
    expect($html)->not->toContain('type="email"');
});

test('pencarian pemesan memanggil Orcha dan menggambar hasilnya', function () {
    /*
     | Dilaporkan 23 Des 2026: "Pernah memesan sebelumnya? ... belum jalan
     | untuk pencarian nya".
     |
     | Uji ini memisahkan lemon dari Orcha: kalau merah, jalur di lemon yang
     | putus (tombolnya tidak memanggil apa pun, atau jawabannya salah
     | dibaca); kalau hijau, lemon benar dan yang perlu diperiksa jawaban
     | Orcha sungguhan.
     */
    config()->set('uji.pelanggan', [
        ['nama' => 'SMP Negeri 1 Jombor', 'whatsapp' => '0812-3456-7890',
            'email' => 'tu@smpn1.sch.id', 'jumlah_trip' => 3, 'jumlah_sewa' => 1],
    ]);

    $k = Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class)
        ->set('pemesanCari', 'Jombor')
        ->call('cariPemesan');

    expect($k->get('pemesanDicari'))->toBeTrue()
        ->and($k->get('hasilPemesan'))->toHaveCount(1);

    $k->assertSee('SMP Negeri 1 Jombor');

    // Dan memilihnya mengisi ketiga medan kontak sekaligus.
    $k->call('pakaiPemesan', 0);

    expect($k->get('nama'))->toBe('SMP Negeri 1 Jombor')
        ->and($k->get('whatsapp'))->toBe('0812-3456-7890')
        ->and($k->get('email'))->toBe('tu@smpn1.sch.id');
});

test('Orcha yang tidak menjawab TIDAK dilaporkan sebagai "tidak ada yang cocok"', function () {
    /*
     | Inilah yang paling mungkin dialami pelapor 23 Des 2026 ("belum jalan
     | untuk pencarian nya"), dan sebelum ini layarnya tidak punya cara
     | mengatakannya: gagal menyambung dan hasil kosong menghasilkan kalimat
     | yang sama persis.
     |
     | Ruginya bukan kebingungan sesaat. Admin yang Orcha-nya sedang mati
     | menyimpulkan sekolah langganan itu belum pernah memesan, lalu mengetik
     | ulang nomornya dari ingatan — dan nomor yang meleset satu angka memecah
     | riwayatnya jadi dua pelanggan di seluruh laporan, persis yang hendak
     | dicegah kotak pencarian ini.
     */
    config()->set('orcha.url', '');

    $k = Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class)
        ->set('pemesanCari', 'Jombor')
        ->call('cariPemesan');

    expect($k->get('pemesanGagal'))->toBeTrue()
        ->and($k->get('hasilPemesan'))->toBe([]);

    $k->assertSee('Orcha tidak menjawab')
        ->assertDontSee('berarti pemesan baru');
});

test('baris yang bentuknya lain disaring, layarnya tidak mati', function () {
    /*
     | Yang digambar memanggil $orang['nama'] langsung, jadi satu baris
     | berbentuk lain mematikan SELURUH layar dengan "Undefined array key" —
     | bukan cuma mengosongkan daftarnya.
     |
     | Bukan kemungkinan yang dikarang: ini benar-benar terjadi saat uji
     | pencarian di atas ditulis, ketika tiruannya salah sasaran dan Orcha
     | "menjawab" bentuk rujukan. Jawaban yang terbungkus beda sesudah
     | perubahan di Orcha akan melakukan hal yang sama di produksi.
     */
    config()->set('uji.pelanggan', [
        ['status_pendaftaran' => ['baru' => 'Baru']],   // bentuk lain
        'bukan-array',                                   // bukan array sama sekali
        ['nama' => 'Bu Sari', 'whatsapp' => '08123'],    // yang sah
    ]);

    $k = Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class)
        ->set('pemesanCari', 'Sari')
        ->call('cariPemesan');

    expect($k->get('hasilPemesan'))->toHaveCount(1);

    $k->assertSee('Bu Sari');
});

test('lembar serah seragam dengan Catat Sewa: ikon bertint, dua kartu angka', function () {
    /*
     | Permintaan pemilik proyek 23 Des 2026: "buat seperti sewa kendaraan
     | supaya seragam". Kedua layar menjawab pertanyaan yang sama — pesanannya
     | jadi, inilah kodenya, inilah angkanya — jadi bentuk yang berbeda
     | memaksa admin membaca ulang tata letak yang sebenarnya sudah ia kenal.
     |
     | Ikonnya BERTINT dan kartunya BERIKON, keduanya karena sebab yang sama
     | seperti di layar sewa: kotak yang cuma memuat ikon font terhitung
     | wadahKosong oleh periksa-rapi.js, karena ::before tidak terlihat
     | olehnya — dan label terpanjangnya jauh lebih pendek daripada kartunya,
     | jadi tanpa ikon separuh kanannya putih.
     */
    $html = isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->call('simpan')
        ->html();

    expect($html)->toContain('dk-tuntas-ikon')
        ->toContain('<span class="dk-tuntas-pos-ikon"><i class="bi bi-people"></i></span>')
        ->toContain('Peserta');

    // Dan gayanya memang ada — kelas tanpa aturan adalah markup yang menipu.
    $berkas = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pendaftaran/daftarkan.blade.php'
    ));

    // width: 100% DINYATAKAN: induknya flex, jadi tanpa itu kotak ini
    // menyusut ke lebar isinya (terukur 394px di 1280, bukan 544px yang
    // dijanjikan max-width) dan dua kartu angkanya bertumpuk.
    expect($berkas)->toContain('.dk-tuntas { width: 100%; max-width: 34rem; margin: 0 auto 4px; text-align: center; }')
        ->toContain('width: 56px; height: 56px; border-radius: 50%;')
        ->toContain('.dk-tuntas-pos-teks { display: grid; min-width: 0; }');
});

test('kotak "Jangan kirim tautan ini" tidak pecah jadi empat kolom', function () {
    /*
     | .dk-kotak adalah flex, dan TIAP elemen di dalamnya jadi item
     | tersendiri — termasuk potongan teks di antara dua elemen, yang jadi
     | item anonim. Ditulis tanpa pembungkus, kalimat ini pecah jadi empat
     | kolom di layar: ikon | "...Betulkan" | APP_URL | "di server Orcha...".
     | Terpotret 23 Des 2026.
     |
     | Yang dijaga: seluruh kalimatnya berada DI DALAM satu <span>, sama
     | seperti kotak is-awas di bawahnya yang memakainya sejak awal.
     */
    $berkas = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pendaftaran/daftarkan.blade.php'
    ));

    // Dicocokkan TANPA mengunci indentasinya: uji yang merah cuma karena
    // berkasnya digeser empat spasi mengajari orang untuk tidak merapikan
    // struktur. Sudah terjadi 23 Des 2026, saat kotak ini masuk .dk-pita-rak.
    // Yang dijaga tetap sama: ikon, lalu <span>, lalu kalimatnya — tanpa satu
    // pun elemen atau potongan teks lain di antaranya.
    expect($berkas)->toMatch(
        '/<div class="dk-kotak is-bahaya">\s*'
        .'<i class="bi bi-exclamation-octagon"><\/i>\s*'
        .'<span>\s*'
        .'<strong>Jangan kirim tautan ini<\/strong>/',
        'kalimat "Jangan kirim tautan ini" tidak lagi utuh di dalam satu <span> — '
        .'tiap potongan teks di antara dua elemen jadi kolom flex tersendiri'
    );
});

/**
 * Menyalakan kedua jalur bayar di rujukan Orcha tiruan.
 *
 * Dipanggil SEBELUM komponennya digambar: rujukan disimpan sepuluh menit,
 * jadi config yang disetel sesudah penggambaran pertama tidak pernah terbaca.
 */
function hidupkanJalurBayar(): void
{
    config()->set('uji.pembayaran', [
        'rekening_admin' => ['bank' => 'Bank Mandiri', 'nomor' => '1400012345678', 'atas_nama' => null],
        'atas_nama' => 'PT ASTHANA CIPTA MANDIRI',
    ]);
    config()->set('uji.doku', [
        'aktif' => true,
        'metode' => [['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)']],
    ]);
    cache()->forget('orcha.rujukan');
}

test('lembar serah menjawab "bayarnya ke mana" DI TEMPAT, bukan lewat tautan', function () {
    /*
     | Permintaan pemilik proyek 23 Des 2026: "buatkan juga untuk bantu bayar
     | ada transfer bank dan lewat doku sama seperti bantu bayar di sewa
     | kendaraan".
     |
     | Putaran sebelumnya menaruh TAUTAN ?bantu=1 ke halaman rincian, dengan
     | alasan "mesinnya sudah lengkap di sana". Alasan itu benar tentang
     | mesinnya dan salah tentang tempatnya: menempuh tautan itu berarti
     | meninggalkan layar yang sedang memegang kode pemesanan dan tautan
     | riwayat kesehatan yang BELUM SEMPAT DIKIRIM — dua hal yang jadi alasan
     | layar ini ada. Teleponnya masih tersambung saat itu.
     |
     | Yang dibangun di sini jalurnya, BUKAN salinan mesinnya: gayanya berkas
     | yang sama dengan Catat Sewa (partials/bayar-gaya) dan kirimannya
     | endpoint yang sama dengan halaman rincian (/bayar-doku).
     |
     | ?bayar=1 TETAP ada, dan bedanya penting: ia untuk uang yang SUDAH
     | masuk, dan mencatatnya memang pekerjaan halaman rincian.
     */
    hidupkanJalurBayar();

    $html = isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->call('simpan')
        ->html();

    expect($html)->toContain('Bantu bayar')
        ->toContain('Transfer bank')
        ->toContain('Lewat DOKU')
        ->toContain('Bank Mandiri')
        // Jalurnya dipilih DI SINI, bukan di halaman lain.
        ->toContain("pilihBantuCara('transfer')")
        ->toContain("pilihBantuCara('doku')")
        // Tautan yang dicabut: ia mengirim admin pergi dari jawabannya.
        ->not->toContain('?bantu=1')
        // Yang lama tidak ikut dicabut — pekerjaannya berbeda.
        ->toContain('?bayar=1')
        // Teksnya dipecah <span> sejak 23 Des 2026 — di ponsel ia berbunyi
        // "Catat DP masuk", karena bentuk panjangnya menembus tepi kotaknya
        // di 390px (terukur: kanan=348, kotak=334).
        // Teksnya SATU item flex: .dsb-tombol punya gap, dan potongan teks di
        // antara dua elemen jadi item tersendiri — tanpa pembungkus tombolnya
        // terbaca "Catat DP  yang sudah  masuk".
        ->toContain('<span>Catat DP<span class="d-none d-sm-inline"> yang sudah</span> masuk</span>');
});

test('uang muka yang dibacakan DARI ORCHA, bukan dihitung lemon', function () {
    /*
     | Uang di telepon, jadi penjaganya menyentuh uang.
     |
     | Orcha memakai dua persen yang berbeda — orcha.pembayaran.dp_persen 30%
     | untuk trip biasa, dp_persen_study_tour 25% — dan layar ini paling
     | sering dipakai untuk study tour. Lemon yang menghitung sendiri "30%
     | dari total" akan menyebut angka yang LEBIH BESAR daripada tagihan
     | sebenarnya, lewat telepon, pada rombongan empat puluh anak. Selisihnya
     | bukan kerapian: ia uang yang ditransfer lalu harus dikembalikan.
     |
     | Yang dijaga: angkanya persis apa yang dikirim Orcha, termasuk persennya.
     */
    hidupkanJalurBayar();
    config()->set('uji.tagihan', [
        'total' => 10_000_000, 'total_teks' => 'Rp 10.000.000',
        'sisa' => 10_000_000, 'sisa_teks' => 'Rp 10.000.000',
        'dp' => 2_500_000, 'dp_teks' => 'Rp 2.500.000', 'dp_persen' => 25,
        'jenis_disarankan' => 'dp',
    ]);

    $html = isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->call('simpan')
        ->html();

    // 25%, bukan 30% — dan nominalnya yang dikirim Orcha, bukan hasil kali
    // mana pun di lemon.
    expect($html)->toContain('25%')
        ->toContain('Rp 2.500.000')
        ->not->toContain('Rp 3.000.000');
});

test('nominal yang ditagih ikut jenis yang dipilih', function () {
    /*
     | "Pelunasan" yang tetap menampilkan nominal uang muka adalah angka yang
     | salah di tempat yang paling dipercaya — admin membacakan apa yang
     | tertulis di kartu "Nominalnya", bukan menghitungnya ulang.
     */
    hidupkanJalurBayar();
    config()->set('uji.tagihan', [
        'total' => 10_000_000, 'total_teks' => 'Rp 10.000.000',
        'sisa' => 7_500_000, 'sisa_teks' => 'Rp 7.500.000',
        'dp' => 2_500_000, 'dp_persen' => 25, 'jenis_disarankan' => 'dp',
    ]);

    $halaman = isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->call('simpan');

    expect($halaman->html())->toContain('Rp 2.500.000');

    $halaman->set('bantuJenis', 'pelunasan');

    expect($halaman->html())->toContain('Rp 7.500.000');
});

test('jenis yang ditagih mengikuti saran Orcha, bukan selalu uang muka', function () {
    /*
     | Rombongan yang DP-nya sudah masuk lewat layar lain semenit lalu ditagih
     | PELUNASAN. Memutuskannya ulang di sini berarti dua aplikasi menagih
     | jenis yang berbeda untuk pesanan yang sama — dan yang menanggungnya
     | pemesan yang membayar uang muka dua kali.
     */
    hidupkanJalurBayar();
    config()->set('uji.tagihan', [
        'sisa' => 7_500_000, 'dp' => 2_500_000, 'jenis_disarankan' => 'pelunasan',
    ]);

    $halaman = isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->call('simpan');

    expect($halaman->get('bantuJenis'))->toBe('pelunasan');
});

test('halaman bayar DOKU dibuat lewat endpoint yang sama dengan halaman rincian', function () {
    /*
     | Satu jalur, dua layar. Endpoint kedua untuk pekerjaan yang sama adalah
     | dua tempat yang bisa menagih dengan aturan berbeda — dan yang
     | ketinggalan diubah tidak pernah ketahuan sampai ada tagihan ganda.
     |
     | 'metode' ikut terkirim walau kosong: itu penjagaan yang sudah berlaku
     | di halaman rincian, dan bentuk kiriman yang menyimpang di sini akan
     | membuat Orcha memakai ulang tagihan yang salah.
     */
    hidupkanJalurBayar();

    $halaman = isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->call('simpan')
        ->call('pilihBantuCara', 'doku')
        ->call('buatkanTagihan');

    Http::assertSent(fn ($permintaan) => str_contains($permintaan->url(), '/pendaftaran/12/bayar-doku')
        && $permintaan->method() === 'POST'
        && $permintaan['jenis'] === 'dp'
        && array_key_exists('metode', $permintaan->data()));

    // Tautannya tergambar sebagai TEKS yang bisa disalin, bukan cuma tombol
    // buka: yang dikirim admin ke pemesan adalah tautannya.
    expect($halaman->html())->toContain('https://sandbox.doku.com/bayar/abc123');
});

test('nominal "sebagian" yang melebihi sisa tagihan ditolak SEBELUM dikirim', function () {
    /*
     | Penolakan Orcha datang sebagai toast setelah satu perjalanan jaringan,
     | dan admin yang sedang berbicara di telepon membacanya sebagai
     | "sistemnya bermasalah". Yang di sini menempel pada isiannya dan
     | menyebut angka yang berlaku.
     |
     | Yang berwenang TETAP Orcha — ini cuma menahan yang sudah pasti salah.
     */
    hidupkanJalurBayar();
    config()->set('uji.tagihan', ['sisa' => 1_000_000, 'dp' => 300_000]);

    $halaman = isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->call('simpan')
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '5.000.000')
        ->call('buatkanTagihan');

    $halaman->assertHasErrors('bantuNominal');

    Http::assertNotSent(fn ($permintaan) => str_contains($permintaan->url(), '/bayar-doku'));
});

test('tagihan yang gagal diambil TIDAK dilaporkan sebagai pendaftaran gagal', function () {
    /*
     | Pendaftarannya sudah tersimpan dan kodenya sudah terbit; yang gagal
     | cuma pertanyaan tambahan tentang angkanya. Pita merah di kepala layar
     | ini akan membuat admin mendaftarkan ulang rombongan yang sudah ada —
     | dua kode, dua tagihan, dua baris di laporan keuntungan.
     |
     | Yang dijaga: kodenya tetap tergambar, dan kalimatnya menyebut bahwa
     | yang hilang cuma angkanya.
     */
    hidupkanJalurBayar();
    config()->set('uji.tagihan', []);

    $html = isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->call('simpan')
        ->html();

    expect($html)->toContain('OT-0309-K7QMXV')
        ->toContain('pendaftarannya')
        ->toContain('sudah tersimpan');
});

test('tanpa RAB yang bisa dipakai, pemilihnya TIDAK dirender sama sekali', function () {
    /*
     | Keluhan pemilik proyek 23 Des 2026: "pastikan tidak ada space kosong
     | seperti [Catat Sewa] yang clean".
     |
     | Yang terpotret bukan jarak yang kurang rapi melainkan kontrol yang tidak
     | punya isi: pemilih RAB selebar lajurnya — ±700px di layar 1470 — berisi
     | satu baris ajakan memilih dan NOL pilihan di baliknya, lalu di bawahnya
     | pita kuning yang mengatakan persis itu sekali lagi. Dua blok untuk satu
     | kabar, dan yang paling menonjol di antaranya yang paling kosong.
     |
     | Mengecilkan pemilihnya bukan jawabannya: pemilih kecil yang tetap tidak
     | bisa dipilih hanya memindahkan lubangnya ke kanan.
     |
     | Yang dijaga: kontrolnya hilang, kabarnya tetap ada, DAN tindakan yang
     | memang tersedia ikut hadir — tanpa yang terakhir, blok ini cuma
     | peringatan yang menyuruh orang mencari sendiri jalan keluarnya.
     */
    $html = Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->html();

    // Kontrolnya tidak ada — jarumnya MARKUP, bukan kalimat yang juga bisa
    // hidup di komentar CSS yang ikut terender.
    expect($html)->not->toContain('wire:model.live="rabId"');

    // Kabarnya tetap, sebabnya disebut, dan jalan keluarnya satu klik.
    test()->assertStringContainsString('Belum ada RAB yang bisa dipakai', $html);
    test()->assertStringContainsString('Buka daftar RAB', $html);
    test()->assertStringContainsString('class="dk-rab-kosong"', $html);

    // Pita kuning lama yang mengulang kabar yang sama sudah tidak ikut.
    expect(substr_count($html, 'Belum ada RAB yang bisa dipakai'))->toBe(1);
});

test('begitu ada RAB, pemilihnya kembali — blok kosongnya yang pergi', function () {
    /*
     | Penjaga pasangan, dan ia yang menahan "perbaikan" tadi jadi penghapusan.
     | Tanpa uji ini, mencabut pemilihnya selamanya juga lulus uji di atas.
     */
    config()->set('uji.rab_siap', [[
        'id' => 77, 'kode' => 'RAB-2612-4FXU', 'judul' => 'Study Tour SMA 3 — Bali 4H3M',
        'jumlah_peserta' => 42, 'tanggal_teks' => '12 Jan 2027',
        'harga_jual' => 750000, 'harga_modal' => 500000, 'biaya_tetap' => 0,
        'modal_total' => 21000000, 'untung' => 10500000,
        'punya_paket' => false, 'terpakai' => null, 'peserta_cocok' => true,
    ]]);

    $html = Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->html();

    expect($html)->toContain('wire:model.live="rabId"')
        ->toContain('RAB-2612-4FXU')
        ->not->toContain('class="dk-rab-kosong"');

    // Keterangannya menyebut JUMLAHNYA — pemilih yang tidak mengatakan berapa
    // isinya menuntut admin membukanya dulu untuk tahu ada apa di dalamnya.
    test()->assertStringContainsString('1 RAB siap dipakai', $html);
});

test('pita "belum ada RAB" berkisi: judul dan tombol sebaris, kalimatnya selebar sisa', function () {
    /*
     | Keluhan pemilik proyek 23 Des 2026 atas pita ini sendiri: "pastikan
     | tidak ada space kosong".
     |
     | Bentuk lenturnya menyisakan DUA lubang sekaligus. Kalimat keterangannya
     | berbagi lajur dengan tombol, jadi ia pecah dua baris padahal pitanya
     | selebar 1400px — lalu baris keduanya pendek, dan di sebelah kanannya
     | menganga ruang sampai ke tombol.
     |
     | Kisi menutup keduanya: judul dan tombol berbagi baris pertama, dan
     | kalimatnya menempati baris kedua SELEBAR sisa pita, termasuk ruang di
     | bawah tombolnya. Lajur pertama sengaja dibiarkan kosong supaya kalimat
     | itu menjorok sejajar judulnya, bukan sejajar ikonnya.
     |
     | Diperiksa pada SUMBERNYA: tujuh angka periksa-rapi.js tidak menyentuh
     | satu pun dari kedua lubang itu — tidak ada yang tertimpa, tidak ada
     | kotak kosong, tidak ada gulir mendatar.
     */
    $berkas = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pendaftaran/daftarkan.blade.php'
    ));

    test()->assertMatchesRegularExpression(
        '/\.dk-rab-kosong\s*\{[^}]*display:\s*grid/s',
        $berkas,
    );

    // Judul dan tombol di baris yang SAMA.
    test()->assertMatchesRegularExpression(
        '/\.dk-rab-kosong-judul\s*\{[^}]*grid-row:\s*1/s',
        $berkas,
    );
    test()->assertMatchesRegularExpression(
        '/\.dk-rab-kosong \.dsb-tombol\s*\{[^}]*grid-row:\s*1/s',
        $berkas,
    );

    // Kalimatnya menembus SAMPAI lajur tombol — itu yang menutup lubang di
    // bawah tombol. "2 / -1", bukan "2" telanjang.
    test()->assertMatchesRegularExpression(
        '/\.dk-rab-kosong-ket\s*\{[^}]*grid-column:\s*2 \/ -1/s',
        $berkas,
    );

    // Pembungkus teks yang dulu memaksa kalimatnya berbagi lajur dengan
    // tombol sudah tidak ada — ketiganya anak LANGSUNG kisinya.
    expect($berkas)->not->toContain('dk-rab-kosong-pokok')
        ->not->toContain('dk-rab-kosong-teks');
});

test('pernyataan "tanpa RAB" berwadah, bukan kalimat yang tercecer', function () {
    /*
     | Sebelumnya satu baris teks menggantung di bawah pita kuning, panjangnya
     | ±1150px di kartu selebar 1400 — sisanya kosong tanpa ada yang
     | menutupnya. Berwadah, barisnya penuh selebar kartu dan kartu 1 berisi
     | DUA benda yang sengaja.
     |
     | Garis rambut, bukan latar berwarna: ia bukan peringatan dan bukan
     | tindakan utama — ia pilihan yang sengaja dibuat tidak memanggil.
     | Latar berwarna di sini akan membuat "tanpa RAB" terbaca seperti jalan
     | yang ditawarkan, padahal ia jalan keluar yang paling mahal di layar ini.
     */
    $berkas = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pendaftaran/daftarkan.blade.php'
    ));

    test()->assertStringContainsString('<div class="dk-tanpa-kotak">', $berkas);
    test()->assertMatchesRegularExpression(
        '/\.dk-tanpa-kotak\s*\{[^}]*border:\s*1px solid var\(--dsb-tepi\)/s',
        $berkas,
    );

    // Dan ia memang membungkus pernyataannya, di KEDUA keadaan kartu 1 —
    // bukan cuma saat daftarnya kosong.
    $html = Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->html();

    test()->assertStringContainsString('dk-tanpa-kotak', $html);

    config()->set('uji.rab_siap', [[
        'id' => 77, 'kode' => 'RAB-2612-4FXU', 'judul' => 'Study Tour SMA 3',
        'jumlah_peserta' => 42, 'tanggal_teks' => '12 Jan 2027',
        'harga_jual' => 750000, 'harga_modal' => 500000, 'biaya_tetap' => 0,
        'modal_total' => 21000000, 'untung' => 10500000,
        'punya_paket' => false, 'terpakai' => null, 'peserta_cocok' => true,
    ]]);

    $berisi = Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->html();

    test()->assertStringContainsString('dk-tanpa-kotak', $berisi);
});

test('pita jenis rombongan mengisi barisnya, pita Ketik/Tempel tetap berbaki', function () {
    /*
     | EMPAT putaran atas pita yang sama, 23 Des 2026, dan tiga di antaranya
     | salah karena saya salah membaca keluhannya. Yang dikatakan pemilik
     | proyek, tiga kali berturut-turut:
     |
     |   "di samping kanan tabs jadi ada space kosong"
     |   "di samping kanan tabs open trip jadi ada space kosong"
     |   "di samping kanan open trip masih ada space kosong"
     |
     | Tiga kali menyebut SISI KANAN RUAS TERAKHIR. Saya menjawabnya dengan
     | mengecilkan baki, lalu melebarkannya lagi, lalu membuang bakinya —
     | tiga perbaikan untuk masalah yang tidak pernah disebut. Yang terakhir
     | memang membuang kotaknya, tapi garis bawahnya tetap berjalan terus
     | sesudah ruas terakhir.
     |
     | Yang dijaga di sini: ruasnya HABIS sampai tepi kanan barisnya.
     |
     | Dan dijaga DUA-DUANYA, itu bukan kelebihan: .dk-tab dasar dipakai pita
     | Ketik/Tempel/Unggah yang tidak pernah dikeluhkan. Mengubah pita jenis
     | lewat .dk-tab akan ikut mengubah pita itu.
     */
    $berkas = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pendaftaran/daftarkan.blade.php'
    ));

    // Ruas membagi lebar barisnya sampai habis — tidak ada sisa di kanan.
    test()->assertMatchesRegularExpression(
        '/\.dk-tab-jenis button\s*\{[^}]*flex:\s*1 1 0/s',
        $berkas,
    );

    /*
     | Dan bakinya tetap tidak ada: tanpa latar, tanpa bingkai keliling, hanya
     | garis bawah. Kotak yang lebih lebar daripada isinya adalah bentuk yang
     | sudah tiga kali dikeluhkan dalam rupa yang berbeda-beda.
     */
    test()->assertMatchesRegularExpression(
        '/\.dk-tab-jenis\s*\{[^}]*background:\s*transparent/s',
        $berkas,
    );
    test()->assertMatchesRegularExpression(
        '/\.dk-tab-jenis\s*\{[^}]*border-bottom:\s*1px solid/s',
        $berkas,
    );
    test()->assertDoesNotMatchRegularExpression(
        '/\.dk-tab-jenis\s*\{[^}]*width:\s*fit-content/s',
        $berkas,
    );

    // Ruas aktif ditandai garis, bukan kotak putih bertepi.
    test()->assertMatchesRegularExpression(
        '/\.dk-tab-jenis button\.is-aktif\s*\{[^}]*box-shadow:\s*inset 0 -2px/s',
        $berkas,
    );

    /*
     | Di ponsel ruasnya DITUMPUK, bukan dibagi rata: tiga ruas dibagi 277px
     | tinggal 92px, sementara "Private Trip" berikut angkanya butuh ±100px.
     | Ditumpuk, tiap ruas selebar barisnya — tetap tidak ada sisa di kanan,
     | dan tidak ada nama jenis yang terpotong.
     */
    test()->assertMatchesRegularExpression(
        '/@media \(max-width: 575\.98px\)[^@]*\.dk-tab-jenis\s*\{[^}]*flex-direction:\s*column/s',
        $berkas,
    );

    // BUKAN digulir mendatar: ruas yang harus dicari dengan menggeser sama
    // saja tidak ada.
    test()->assertDoesNotMatchRegularExpression(
        '/\.dk-tab-jenis\s*\{[^}]*overflow-x:\s*auto/s',
        $berkas,
    );

    // Pita dasar TIDAK ikut berubah — ia masih dibagi rata dan masih berbaki.
    test()->assertMatchesRegularExpression(
        '/\.dk-tab\s*\{[^}]*grid-auto-columns:\s*minmax\(0, 1fr\)/s',
        $berkas,
    );
    test()->assertMatchesRegularExpression(
        '/\.dk-tab\s*\{[^}]*background:\s*#f6f8fb/s',
        $berkas,
    );

    // Dan keduanya memang terbit di layarnya, dengan kelas yang dijaga di atas.
    $html = Livewire::actingAs(adminRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->html();

    test()->assertStringContainsString('class="dk-tab dk-tab-jenis"', $html);
    test()->assertStringContainsString('Tempel dari WhatsApp', $html);
});

test('kartu hasil berseksi, dan kakinya rata tengah seperti Catat Sewa', function () {
    /*
     | Keluhan pemilik proyek 23 Des 2026, dua tangkapan: "tampilan nya masih
     | belum sama seperti [Catat Sewa]. perbaiki supaya rapi, menarik, dan
     | clean. pastikan tidak ada space kosong dan seragam".
     |
     | Dua hal yang membuatnya terbaca berbeda, dan keduanya diperiksa pada
     | SUMBERNYA karena tujuh angka periksa-rapi.js tidak menyentuh satu pun:
     |
     |  1. Isi kartunya tidak berseksi. Catat Sewa memberi tiap blok kepala
     |     berikon yang menyebut untuk apa blok itu ada; di sini dulu ada
     |     setumpuk pita berwarna, satu kotak hijau, dan satu label abu-abu
     |     sebesar huruf kaki — tiga bentuk berbeda untuk tiga hal yang
     |     sama-sama "lakukan ini sekarang".
     |  2. Kakinya rata KANAN, satu-satunya blok di kartu itu yang rata kanan.
     */
    $berkas = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pendaftaran/daftarkan.blade.php'
    ));

    // Ketiga seksinya ada, masing-masing dengan kepala berikon.
    test()->assertStringContainsString('<h3 class="dk-seksi-judul">Yang dikirim ke pemesan</h3>', $berkas);
    test()->assertStringContainsString('<h3 class="dk-seksi-judul">Bantu bayar</h3>', $berkas);
    test()->assertStringContainsString('<h3 class="dk-seksi-judul">Pesan yang akan dikirim</h3>', $berkas);

    // Kaki rata tengah — dan tidak ada sisa bentuk lamanya.
    test()->assertStringContainsString('<div class="dk-tuntas-kaki">', $berkas);
    expect($berkas)->not->toContain('<div class="d-flex flex-wrap gap-2 justify-content-end">');

    test()->assertMatchesRegularExpression(
        '/\.dk-tuntas-kaki\s*\{[^}]*justify-content:\s*center/s',
        $berkas,
    );
});

test('gaya bantu bayar DIPAKAI BERSAMA, bukan disalin ke layar ini', function () {
    /*
     | Tiga layar kini memakai blok yang sama: Catat Sewa, halaman rincian
     | penyewaan, dan lembar serah rombongan. Salinan ketiga akan menyimpang
     | suatu hari — dan admin yang berpindah di antaranya mengira salah
     | satunya rusak.
     |
     | Yang dijaga: berkas gayanya dipanggil, bukan diketik ulang. Penjaga
     | hampa di sini akan lolos tanpa membuktikan apa pun, jadi pembungkusnya
     | ikut diperiksa — tanpa .sw-bayar-blok, seluruh gaya itu tidak pernah
     | menyentuh satu elemen pun.
     */
    $berkas = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pendaftaran/daftarkan.blade.php'
    ));

    expect($berkas)->toContain('penyewaan.partials.bayar-gaya')
        ->toContain('class="dk-seksi sw-bayar-blok"')
        // Markup jalurnya memakai kelas milik berkas bersama itu, bukan
        // kelas baru yang digayakan sendiri di layar ini.
        ->toContain('class="sw-bantu-cara')
        ->toContain('class="sw-jenis-pil');

    // Dan berkas bersamanya memang ada di tempat yang disebut.
    expect(file_exists(resource_path(
        'views/livewire/pages/admin/orcha/penyewaan/partials/bayar-gaya.blade.php'
    )))->toBeTrue();
});

test('angka uang di kepala lembar serah tidak pecah dua baris', function () {
    /*
     | Terukur 23 Des 2026 di 768 dan 1280: "Rp 31.500.000" tergambar sebagai
     | "Rp" di baris satu dan angkanya di baris dua.
     |
     | Yang membacanya menduga digit yang hilang, dan di layar ini angkanya
     | adalah seluruh tagihan satu rombongan — 42 anak, puluhan juta.
     |
     | TUJUH ANGKA periksa-rapi.js TIDAK menyentuh cacat ini: tidak ada yang
     | tertimpa, tidak ada kotak kosong, tidak ada gulir mendatar. Yang
     | menangkapnya probe tinggi baris. Karena itu penjaganya memeriksa
     | SUMBERNYA — nowrap, dan basis kartu yang cukup lebar supaya nowrap itu
     | tidak pernah perlu memotong.
     */
    $berkas = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pendaftaran/daftarkan.blade.php'
    ));

    test()->assertStringContainsString(
        'font-variant-numeric: tabular-nums; white-space: nowrap;',
        $berkas,
        'Nilai di kartu angka harus nowrap — tanpa itu "Rp" dan angkanya terpisah baris.'
    );

    test()->assertStringContainsString(
        'flex: 1 1 12.5rem; min-width: 0;',
        $berkas,
        'Basis kartunya harus cukup lebar; nowrap pada kartu sempit memotong, bukan merapikan.'
    );
});

test('tombol di dalam kotak peringatan tidak menonjol keluar kotaknya', function () {
    /*
     | Terukur 23 Des 2026 di 390px: tombol "Catat DP yang sudah masuk"
     | menonjol 14px melewati tepi kanan kotak kuningnya (kanan=348,
     | kotak=334).
     |
     | Sebabnya .dk-kotak adalah flex dan anak flex memakai min-width: auto,
     | jadi ia tidak bisa menyusut di bawah lebar isi terlebarnya — begitu
     | sebuah tombol ditaruh di dalam kalimat, tombol itulah yang jadi lantai
     | lebarnya.
     |
     | Juga tidak tersentuh tujuh angka: menonjol keluar kotak induk bukan
     | gulir mendatar (halamannya tidak melebar) dan bukan tumpang tindih.
     */
    $berkas = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pendaftaran/daftarkan.blade.php'
    ));

    test()->assertStringContainsString(
        '.dk-kotak > span { min-width: 0; }',
        $berkas,
        'Kalimat di dalam .dk-kotak harus boleh menyusut, kalau tidak tombolnya menembus tepi.'
    );

    // Dan bentuk pendeknya ada: memotong dengan ellipsis membuat tombol
    // terbaca "Catat DP yang suda…", yang justru menahan tangan.
    test()->assertStringContainsString(
        '<span>Catat DP<span class="d-none d-sm-inline"> yang sudah</span> masuk</span>',
        $berkas,
        'Tombol terpanjang butuh bentuk pendek di ponsel, dan teksnya satu item flex.'
    );
});

/*
 |--------------------------------------------------------------------------
 | Pita "Pakai titipan" di layar Daftarkan Rombongan
 |--------------------------------------------------------------------------
 |
 | Diminta pemilik proyek 30 Des 2026: "pasang juga di catat sewa dan
 | daftarkan", sesudah pitanya terpasang di kedua halaman Bantu Bayar.
 |
 | Kenapa di SINI dan bukan cukup di Bantu Bayar: rombongannya baru saja
 | tersimpan, kartu "Yang ditagih" dan pesan WhatsApp-nya terbit di layar yang
 | sama, dan teleponnya masih tersambung. Angka yang admin sebut di detik itu
 | yang dipegang pemesan — dan kalau ia tidak pindah layar dulu, yang tersebut
 | uang muka PENUH atas orang yang uangnya sudah ada di kas kami.
 |
 | Angkanya: total Rp 10.000.000, uang muka 25% = Rp 2.500.000.
 */

/** Rombongan tersimpan yang pemesannya punya titipan. */
function rombonganBertitipan(int $punya, ?int $muat = null, int $sudah = 0): \Livewire\Features\SupportTesting\Testable
{
    $muat ??= $punya;
    $rp = fn (int $n) => 'Rp '.number_format($n, 0, ',', '.');

    hidupkanJalurBayar();

    config()->set('uji.tagihan', [
        'total' => 10_000_000, 'total_teks' => 'Rp 10.000.000',
        'sudah' => $sudah, 'sudah_teks' => $rp($sudah),
        'sisa' => 10_000_000 - $sudah, 'sisa_teks' => $rp(10_000_000 - $sudah),
        'dp' => 2_500_000, 'dp_teks' => 'Rp 2.500.000', 'dp_persen' => 25,
        'lunas' => false, 'jenis_disarankan' => $sudah < 2_500_000 ? 'dp' : 'pelunasan',
    ]);

    config()->set('uji.saldo_pemesan', [
        'nominal' => $punya, 'nominal_teks' => $rp($punya),
        'jumlah' => $punya > 0 ? 1 : 0,
        'bisa_dipakai' => $muat, 'bisa_dipakai_teks' => $rp($muat),
    ]);

    return isiRombongan(Livewire::actingAs(adminRombongan())->test(OrchaDaftarkanRombongan::class))
        ->call('simpan');
}

test('pita titipan terbit di lembar serah, lengkap dengan kedua angkanya', function () {
    /*
     | DUA angka, dan bedanya menentukan: yang ia PUNYA dan yang MUAT di
     | pesanan ini. Titipan Rp 12 juta pada rombongan yang tagihannya
     | Rp 10 juta cuma bisa dipakai Rp 10 juta, dan kalimat yang menyebut
     | angka pertama saja membuat admin menjanjikan potongan yang akan
     | ditolak server.
     */
    $html = rombonganBertitipan(12_000_000, 10_000_000)->html();

    expect($html)->toContain('Pemesan ini punya titipan')
        ->toContain('Rp 12.000.000')
        ->toContain('Rp 10.000.000')
        ->toContain('data-action="pakaiTitipan"')
        ->toContain('data-confirm="Ya, pakai titipan"')
        // Dialognya menyebut apa yang dipakai DAN apa yang tidak terjadi.
        ->toContain('Rp 10.000.000 dari titipan')
        ->toContain('Tidak ada uang yang berpindah rekening');
});

test('tanpa titipan, lembar serah tidak menyebut titipan sama sekali', function () {
    // Pita kosong "tidak ada titipan" adalah satu baris yang harus dibaca
    // setiap kali untuk menyimpulkan tidak ada apa-apa.
    $html = rombonganBertitipan(0)->html();

    expect($html)->not->toContain('punya titipan')
        ->not->toContain('data-action="pakaiTitipan"');
});

test('titipan rombongan yang tidak muat tetap DISEBUT, tanpa tombolnya', function () {
    // Pita yang lenyap tanpa sebab membuat admin mengira titipannya sudah
    // terpakai, lalu ia menjanjikan potongan yang tidak ada.
    $html = rombonganBertitipan(1_200_000, 0)->html();

    expect($html)->toContain('Pemesan punya titipan')
        ->toContain('tidak ada yang bisa dipakai di pesanan ini')
        ->not->toContain('data-action="pakaiTitipan"');
});

test('menekan tombolnya menyuruh Orcha memakai titipan rombongan ini', function () {
    /*
     | Badannya KOSONG: Orcha membaca nominal yang tidak dikirim sebagai
     | "sebanyak yang muat", dan itu satu-satunya bentuk yang ditawarkan di
     | sini. Mengirim angkanya sendiri berarti lemon ikut menghitung uang.
     */
    rombonganBertitipan(2_500_000)
        ->call('pakaiTitipan')
        ->assertDispatched('order-updated');

    Http::assertSent(fn ($r) => $r->method() === 'POST'
        && str_contains($r->url(), '/pendaftaran/12/pakai-saldo')
        && $r->data() === []);
});

test('angka di lembar serah IKUT MAJU sesudah titipannya dipakai', function () {
    /*
     | Inilah yang membedakan layar ini dari Bantu Bayar, dan kenapa kait
     | sesudahTitipanDipakai() ada: render() di sini TIDAK memuat ulang apa
     | pun — seluruh angkanya berasal dari jawaban penyimpanan tadi.
     |
     | Tanpa pembacaan ulang, tombolnya bekerja di server sementara kartu
     | "Yang ditagih" tetap menyebut uang muka penuh. Layar yang tombolnya
     | berhasil tetapi angkanya tidak bergerak terbaca sebagai tombol yang
     | gagal — dan yang ditekan berikutnya tombol yang sama.
     */
    $halaman = rombonganBertitipan(2_500_000);

    expect($halaman->html())->toContain('Rp 2.500.000');

    // Orcha menjawab berbeda sesudah titipannya masuk: uang mukanya tertutup,
    // dan titipannya habis.
    config()->set('uji.tagihan', [
        'total' => 10_000_000, 'total_teks' => 'Rp 10.000.000',
        'sudah' => 2_500_000, 'sudah_teks' => 'Rp 2.500.000',
        'sisa' => 7_500_000, 'sisa_teks' => 'Rp 7.500.000',
        'dp' => 2_500_000, 'dp_teks' => 'Rp 2.500.000', 'dp_persen' => 25,
        'lunas' => false, 'jenis_disarankan' => 'pelunasan',
    ]);
    config()->set('uji.saldo_pemesan', [
        'nominal' => 0, 'nominal_teks' => 'Rp 0', 'jumlah' => 0,
        'bisa_dipakai' => 0, 'bisa_dipakai_teks' => 'Rp 0',
    ]);

    $html = $halaman->call('pakaiTitipan')
        // Jenis yang ditagih ikut dihitung ULANG: uang mukanya sudah tertutup.
        ->assertSet('bantuJenis', 'pelunasan')
        ->html();

    // Yang ditagih kini sisanya, dan pitanya sudah tidak menawarkan apa pun.
    expect($html)->toContain('Rp 7.500.000')
        ->not->toContain('data-action="pakaiTitipan"');
});

test('jenis yang DIPILIH admin tidak ditimpa sesudah titipan rombongan dipakai', function () {
    // 'sebagian' keputusan admin, bukan saran. Menimpanya berarti nominal yang
    // baru saja ia ketik ditagihkan sebagai hal lain.
    rombonganBertitipan(2_500_000)
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '500.000')
        ->call('pakaiTitipan')
        ->assertDispatched('order-updated')
        ->assertSet('bantuJenis', 'sebagian')
        ->assertSet('bantuNominal', '500.000');
});

test('pakai titipan di lembar serah diperiksa ULANG di server', function () {
    // Dialog bukan pengaman dan tombol yang hilang juga bukan: muatan Livewire
    // bisa dikirim tanpa pernah melewati pita apa pun.
    rombonganBertitipan(0)
        ->call('pakaiTitipan')
        ->assertDispatched('toast-error');

    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'pakai-saldo'));
});

test('penolakan Orcha atas titipan rombongan sampai sebagai kalimat', function () {
    config()->set('uji.tolak_saldo', true);

    rombonganBertitipan(2_500_000)
        ->call('pakaiTitipan')
        ->assertDispatched('toast-error')
        ->assertNotDispatched('order-updated');
});

test('uang muka rombongan yang terbantu titipan menyebut ASAL angkanya', function () {
    /*
     | Baris kecil di bawah angka yang ditagih dulu satu kalimat untuk semua
     | keadaan uang muka — "dari Rp 10.000.000", yaitu totalnya. Benar selama
     | angkanya memang persentase dari total; salah begitu yang ditagih
     | KEKURANGAN uang muka, karena Rp 1.500.000 bukan bagian dari
     | Rp 10.000.000 melainkan sisa dari Rp 2.500.000.
     |
     | Keadaan ini BISA terjadi di layar ini sejak titipan bisa dipakai dari
     | sini: sesudah tombolnya ditekan, tagihannya dibaca ulang.
     */
    $html = rombonganBertitipan(0, 0, sudah: 1_000_000)->html();

    expect($html)->toContain('Rp 1.500.000')
        ->toContain('uang mukanya Rp 2.500.000, sudah masuk Rp 1.000.000')
        ->not->toContain('dari Rp 10.000.000');
});

test('pesan WhatsApp rombongan menyebut kekurangan uang muka, bukan persen', function () {
    /*
     | Yang membaca pesan ini PEMESAN, dan ia tidak punya cara memeriksanya.
     | Bentuk lamanya "Uang mukanya 25% = Rp 1.500.000" — dan Rp 1.500.000
     | bukan 25% dari apa pun; ia kekurangan uang muka sesudah titipan
     | membantu.
     */
    $pesan = rombonganBertitipan(0, 0, sudah: 1_000_000)
        ->instance()
        ->pesanTransfer();

    expect($pesan)->toContain('Uang mukanya Rp 2.500.000, sudah masuk Rp 1.000.000, jadi yang ditransfer Rp 1.500.000.')
        ->and($pesan)->not->toContain('25% = Rp 1.500.000');
});
