<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Isian Daftarkan Rombongan MENGIKUTI jenis rombongannya.
 *
 * Permintaan pemilik proyek 23 Des 2026: "untuk inputan antara study tour,
 * private trip dan open trip kan berbeda-beda sesuaikan — pastikan isiannya
 * saat dipilih tabnya juga berbeda, sekarang jangan dibuat global".
 *
 * Yang dijaga berkas ini bukan selera tata letak, melainkan empat hal yang
 * masing-masing salah dengan caranya sendiri kalau formulirnya seragam:
 *
 *  1. Pemilih RAB tergelar di tab Open Trip. Daftar yang ditawarkannya justru
 *     RAB PRIVATE — /rab/siap-pendaftaran memang mengecualikan yang berjenis
 *     open — jadi memilih salah satunya membuat RAB rombongan lain terpakai:
 *     kode_pendaftaran-nya terisi, ia lenyap dari daftar siap pakai, dan
 *     modal rombongan itu menempel di pendaftaran open trip. Penjaga Orcha
 *     tidak menyala karena yang ditolaknya hanya RAB berjenis open.
 *  2. "Pendamping gratis" tergelar di semua jenis, padahal guru pendamping
 *     cuma ada di study tour. Dan dua kali bintang pada hal yang tidak perlu
 *     membuat admin berhenti membaca petunjuk berikutnya.
 *  3. Titik jemput selalu tergelar sebagai DAFTAR paket, sehingga study tour
 *     — yang titiknya hampir selalu "halaman sekolah" — menuntut admin
 *     menekan "Titiknya tidak ada di daftar?" tiap kali mendaftarkan.
 *  4. Tab peserta selalu terbuka di Ketik, sehingga daftar empat puluh siswa
 *     disambut empat puluh kotak kosong — dan yang membacanya menyimpulkan
 *     memang begitu caranya, lalu mengetiknya satu per satu.
 */
function adminJenis(): User
{
    $role = Role::create(['name' => 'uji-jenis-'.uniqid(), 'description' => 'Peran uji per jenis']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

/**
 * Tiruannya BERDIRI SENDIRI di berkas ini, tidak di-require dari berkas uji
 * lain.
 *
 * beforeEach milik Pest TERIKAT pada berkas yang memanggilnya: require_once
 * membawa fungsi biasa tetapi TIDAK membawa beforeEach. Sudah pernah membuat
 * satu berkas uji di repo ini lulus tanpa satu pun tiruan terpasang —
 * kirimannya gagal diam-diam, assertHasNoErrors tetap hijau, dan tangkapan
 * yang dihasilkannya berisi formulir kosong.
 */
beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
    cache()->forget('orcha.rab.siap-pendaftaran');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'paket_wisata' => [
                    [
                        'id' => 5, 'nama' => 'Study Tour Jogja', 'kategori' => 'study_tour',
                        'tanggal_berangkat' => '2027-02-20', 'keberangkatan' => [],
                        // Titiknya PUNYA daftar — supaya uji titik jemput
                        // membuktikan bawaannya, bukan sekadar ketiadaan daftar.
                        'titik_jemput' => ['Halaman sekolah', 'Terminal Jombor Jogja'],
                        'rab' => ['kode' => 'RAB-STUDY', 'disetujui' => true, 'status_label' => 'Disetujui', 'per_keberangkatan' => false],
                    ],
                    [
                        'id' => 9, 'nama' => 'Private Trip Bromo', 'kategori' => 'private_trip',
                        'tanggal_berangkat' => null, 'keberangkatan' => [],
                        'titik_jemput' => ['Bandara YIA'],
                        'rab' => null,
                    ],
                    [
                        // Open trip yang belum lahir dari RAB — keadaan yang
                        // terpotret 23 Des 2026 masih menggelar pemilih RAB.
                        'id' => 8, 'nama' => 'Open Trip Dieng', 'kategori' => 'open_trip',
                        'tanggal_berangkat' => '2027-04-02', 'keberangkatan' => [],
                        'titik_jemput' => ['Terminal Jombor Jogja'],
                        'rab' => null,
                    ],
                    [
                        'id' => 7, 'nama' => 'Open Trip Banyuwangi', 'kategori' => 'open_trip',
                        'tanggal_berangkat' => '2027-03-01', 'keberangkatan' => [],
                        'titik_jemput' => ['Terminal Jombor Jogja', 'Masjid Agung Klaten'],
                        'rab' => ['kode' => 'RAB-OPEN', 'disetujui' => true, 'status_label' => 'Disetujui', 'per_keberangkatan' => true],
                    ],
                ],
            ]]);
        }

        if (str_contains($permintaan->url(), '/rab/siap-pendaftaran')) {
            return Http::response(['data' => [[
                'id' => 31, 'kode' => 'RAB-2612-ABCD', 'judul' => 'Study Tour SMA 1 Jogja',
                'jenis' => 'private', 'jenis_label' => 'Private Trip',
                'nama_pelanggan' => 'Bu Siti', 'whatsapp' => '081234567890', 'email' => '',
                'jumlah_peserta' => 17,
                'tanggal_mulai' => '2027-02-20', 'tanggal_teks' => '20 Feb 2027',
                'harga_jual' => 750_000, 'harga_modal' => 500_000, 'biaya_tetap' => 3_000_000,
                'modal_total' => 11_500_000, 'untung' => 1_250_000,
                'travel_package_id' => null, 'paket_nama' => null, 'paket_kategori' => null,
            ]]]);
        }

        if (str_contains($permintaan->url(), '/pelanggan')) {
            return Http::response(['data' => [
                ['nama' => 'Joko Susilo', 'whatsapp' => '081200001111', 'email' => 'joko@mail.test'],
            ], 'meta' => []]);
        }

        if (str_contains($permintaan->url(), '/pendaftaran/perkiraan')) {
            return Http::response(['data' => [
                'harga_satuan' => 750_000, 'harga_dari' => 'paket', 'peserta_dibayar' => 17,
                'sebelum_potongan' => 12_750_000, 'promo_potongan' => 0,
                'rujukan_sah' => false, 'rujukan_potongan' => 0,
                'total' => 12_750_000,
                // Study tour 25%, selebihnya 30% — angkanya milik Orcha.
                'dp_persen' => 25, 'dp' => 3_187_500,
            ]]);
        }

        return Http::response(['data' => ['kode' => 'OT-2612-X']], 201);
    });
});

/*
|--------------------------------------------------------------------------
| Jenis mana yang menentukan bentuk formulir
|--------------------------------------------------------------------------
*/

test('tab yang dipilih menentukan jenisnya selama belum ada paket terpilih', function () {
    // Inilah keadaan yang paling sering: admin memilih tab lebih dulu, karena
    // jenis rombongan sudah diketahuinya dari percakapan WhatsApp sebelum ia
    // tahu paket mana yang akan dipakai.
    $uji = Livewire::actingAs(adminJenis())->test(OrchaDaftarkanRombongan::class);

    $uji->call('pilihKategori', 'open_trip');
    expect($uji->instance()->jenisRombongan())->toBe('open_trip');

    $uji->call('pilihKategori', 'study_tour');
    expect($uji->instance()->jenisRombongan())->toBe('study_tour');
});

test('paket yang sudah dipilih MENANG atas tab yang sedang diintip', function () {
    /*
     | Yang akan TERSIMPAN adalah paket yang dipilih, jadi formulirnya pun
     | harus tetap berbentuk jenis paket itu. Formulir study tour yang
     | menyimpan private trip menanyakan hal yang salah dan menyembunyikan
     | hal yang benar — dan admin yang mengintip tab sebelah untuk
     | membandingkan harga tidak sedang mengganti jenis rombongannya.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->call('pilihKategori', 'study_tour');

    expect($uji->instance()->jenisRombongan())->toBe('private_trip');
    // Paketnya sendiri memang tidak ikut dibuang — itu perilaku yang dijaga
    // OrchaDaftarkanRombonganTest dan tetap berlaku.
    $uji->assertSet('paketId', '9');
});

/*
|--------------------------------------------------------------------------
| Kartu 1 — RAB tidak ditanyakan untuk open trip
|--------------------------------------------------------------------------
*/

test('tab Open Trip tidak lagi menggelar pemilih RAB, walau paketnya belum dipilih', function () {
    /*
     | Cacat yang sebenarnya: pemilihnya menawarkan RAB PRIVATE, karena
     | /rab/siap-pendaftaran mengecualikan yang berjenis open. Memilih salah
     | satunya membuat RAB rombongan lain terpakai tanpa satu pun galat.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('pilihKategori', 'open_trip');

    expect($uji->instance()->rabDitanya())->toBeFalse();

    $isi = $uji->html();

    // Paketnya belum dipilih, jadi yang bisa dikatakan baru asal-usulnya:
    // RAB-nya mengikuti paket. Yang TIDAK boleh dikatakan — dan dulu dikatakan
    // — adalah bahwa open trip tidak punya RAB.
    test()->assertStringContainsString('RAB-nya mengikuti paketnya', $isi);
    test()->assertStringNotContainsString('RAB-2612-ABCD', $isi);
});

test('tab Private Trip dan Study Tour tetap menanyakan RAB', function () {
    // Batas dari uji di atas: tanpa RAB, private trip & study tour tidak
    // punya angka modal di mana pun.
    $uji = Livewire::actingAs(adminJenis())->test(OrchaDaftarkanRombongan::class);

    foreach (['private_trip', 'study_tour'] as $jenis) {
        $uji->call('pilihKategori', $jenis);

        expect($uji->instance()->rabDitanya())->toBeTrue();
        test()->assertStringContainsString('RAB-2612-ABCD', $uji->html());
    }
});

test('open trip tanpa RAB tidak lagi ditahan galat "pilih RAB"', function () {
    /*
     | Sebelum ini penjaganya membaca paketPerKeberangkatan(), yang menuntut
     | paket terpilih lebih dulu — jadi menyimpan dari tab Open Trip dihentikan
     | galat rabId, sementara kartunya mengatakan tidak ada RAB yang perlu
     | dipilih. Layar yang menyalahkan isian yang tidak ditanyakannya.
     */
    Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('pilihKategori', 'open_trip')
        ->set('nama', 'Pak Budi')
        ->set('whatsapp', '081234567890')
        ->call('simpan')
        ->assertHasNoErrors('rabId')
        // Paketnya memang masih wajib, dan ITU galat yang benar di sini.
        ->assertHasErrors('paketId');
});

/*
|--------------------------------------------------------------------------
| RAB yang nyasar — tertaut padahal jenisnya tidak menautkan RAB
|--------------------------------------------------------------------------
*/

test('RAB yang tertinggal saat paketnya berpindah ke open trip DISEBUT, bukan dibuang diam-diam', function () {
    /*
     | Urutan yang benar-benar bisa terjadi: admin memilih RAB private, lalu
     | memilih paket open trip. Kartu RAB-nya lenyap seluruhnya — ia memang
     | disembunyikan untuk open trip — sementara rabId tetap ikut terkirim.
     | Akibatnya RAB rombongan lain terhitung terpakai: kode_pendaftaran-nya
     | terisi, ia hilang dari daftar RAB siap pakai, dan modal rombongan
     | private menempel di pendaftaran open trip.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31')
        ->set('paketId', '7');

    expect($uji->instance()->rabNyasar())->toBeTrue();
    test()->assertStringContainsString('Masih ada RAB tertaut', $uji->html());
});

test('menyimpan dengan RAB nyasar DITAHAN sebelum satu pun baris dibuat', function () {
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31')
        ->set('paketId', '7')
        ->set('nama', 'Pak Budi')
        ->set('whatsapp', '081234567890')
        ->call('simpan')
        ->assertHasErrors('rabId');

    // Tidak ada satu pun POST /pendaftaran yang terkirim.
    $terkirim = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->filter(fn ($p) => $p->method() === 'POST' && str_ends_with($p->url(), '/pendaftaran'));

    expect($terkirim)->toHaveCount(0);
});

test('melepas RAB nyasar mengembalikan angka ke paketnya, bukan menguncinya manual', function () {
    /*
     | Bedanya dengan lepasRab() biasa, dan bedanya penting. lepasRab()
     | menyerahkan ketiga angka kepada admin — orang yang menekannya memang
     | menyatakan rombongan ini berbeda dari RAB-nya. Di sini sebaliknya: yang
     | dilepas adalah RAB yang tidak pernah berhak ada, dan angka yang sah
     | untuk pendaftaran open trip adalah angka PAKETNYA. Dibiarkan manual,
     | harga RAB rombongan lain tertinggal di kotaknya lalu tersimpan.
     */
    Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31')
        ->set('paketId', '7')
        ->call('lepasRabNyasar')
        ->assertSet('rabId', '')
        ->assertSet('angkaManual', false);
});

/*
|--------------------------------------------------------------------------
| Kartu 4 — pendamping gratis
|--------------------------------------------------------------------------
*/

test('pendamping gratis tergelar sendiri HANYA untuk study tour', function () {
    $uji = Livewire::actingAs(adminJenis())->test(OrchaDaftarkanRombongan::class);

    $uji->call('pilihKategori', 'study_tour');
    expect($uji->instance()->pendampingDitanya())->toBeTrue();
    test()->assertStringContainsString('Guru pendamping gratis', $uji->html());

    $uji->call('pilihKategori', 'open_trip');
    expect($uji->instance()->pendampingDitanya())->toBeFalse();
    test()->assertStringContainsString('Ada peserta yang tidak ditagih?', $uji->html());
});

test('pintu pembukanya benar-benar menggelar isiannya', function () {
    /*
     | Disembunyikan sama sekali akan salah: panitia kantor yang ikut tanpa
     | dibayar itu nyata, dan tanpa pintu ini satu-satunya cara menyatakannya
     | adalah MENURUNKAN jumlah peserta — yang membuat orangnya hilang dari
     | kursi bus, manifes, dan riwayat kesehatan sekaligus.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('pilihKategori', 'private_trip')
        ->call('bukaPendamping');

    expect($uji->instance()->pendampingDitanya())->toBeTrue();
    test()->assertStringContainsString('Peserta gratis', $uji->html());
});

test('isian yang BERISI tidak pernah disembunyikan', function () {
    /*
     | Medan tersembunyi yang berisi tetap ikut terkirim. "2 orang tidak
     | ditagih" yang tak pernah terlihat adalah tagihan yang salah tanpa sebab
     | yang bisa ditunjuk admin — dan di sini keadaannya mudah terjadi: draf
     | dipulihkan, atau jenisnya berpindah setelah angkanya diisi.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('pilihKategori', 'study_tour')
        ->set('pendampingGratis', 2)
        ->call('pilihKategori', 'open_trip');

    expect($uji->instance()->pendampingDitanya())->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Kartu 2 — titik jemput
|--------------------------------------------------------------------------
*/

test('study tour mengetik titiknya walau paketnya punya daftar', function () {
    // Titik study tour dirundingkan per rombongan ("halaman sekolah"), dan
    // bawaan daftar memaksa admin menekan pintu keluarnya tiap kali.
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5');

    expect($uji->instance()->modeJemput())->toBe('ketik');
    test()->assertStringContainsString('placeholder="Halaman sekolah"', $uji->html());
});

test('open trip tetap MEMILIH dari daftar titik paketnya', function () {
    /*
     | Batas dari uji di atas, dan alasannya diukur di lapangan: nama titik
     | itulah yang mengelompokkan peserta jadi daftar jemput sopir. Diketik
     | ulang, "Terminal Jombor" dan "Terminal Jombor Jogja" jadi dua kelompok
     | — satu pesertanya berdiri sendirian, dan yang menemukannya sopir pagi
     | itu di jalan.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7');

    expect($uji->instance()->modeJemput())->toBe('daftar');
    test()->assertStringContainsString('Titiknya tidak ada di daftar?', $uji->html());
});

test('pilihan admin tetap menang atas bawaan jenisnya', function () {
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->call('pakaiDaftarJemput');

    expect($uji->instance()->modeJemput())->toBe('daftar');

    $uji->call('ketikJemputSendiri');
    expect($uji->instance()->modeJemput())->toBe('ketik');
});

/*
|--------------------------------------------------------------------------
| Kartu 4 — cara mengisi peserta
|--------------------------------------------------------------------------
*/

test('study tour terbuka di tab Tempel, jenis lain di tab Ketik', function () {
    $uji = Livewire::actingAs(adminJenis())->test(OrchaDaftarkanRombongan::class);

    $uji->call('pilihKategori', 'study_tour');
    expect($uji->instance()->caraAktif())->toBe('tempel');
    test()->assertStringContainsString('Tempel daftar peserta', $uji->html());

    $uji->call('pilihKategori', 'private_trip');
    expect($uji->instance()->caraAktif())->toBe('ketik');
    test()->assertStringContainsString('Tambah baris', $uji->html());
});

test('tempelan study tour TETAP mengembalikan layar ke daftar barisnya', function () {
    /*
     | Cacat yang lahir dari bawaan baru itu sendiri, dan tertangkap sebelum
     | sempat dikirim: tempel() dulu menyetel caraPeserta langsung, sehingga
     | bawaan "tempel" milik study tour tetap menang — empat puluh nama yang
     | baru ditempel tidak terlihat satu pun, dan yang membacanya
     | menempelkannya lagi. Persis kerusakan yang dicegah tempel() dulu, dalam
     | bentuk yang baru.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('pilihKategori', 'study_tour')
        ->call('tempel', "Budi Santoso\nSari Dewi");

    expect($uji->instance()->caraAktif())->toBe('ketik');
    $uji->assertSet('jumlahPeserta', 2);
    test()->assertStringContainsString('Budi Santoso', $uji->html());
});

/*
|--------------------------------------------------------------------------
| Label, contoh, dan DP
|--------------------------------------------------------------------------
*/

test('judul kartu harga menyebut yang sebenarnya terjadi di sana', function () {
    // "Rundingan" di atas harga yang sudah tayang di website mengundang admin
    // mengubahnya; harga open trip sudah dibaca pelanggan.
    $uji = Livewire::actingAs(adminJenis())->test(OrchaDaftarkanRombongan::class);

    $uji->call('pilihKategori', 'open_trip');
    expect($uji->instance()->judulHarga())->toBe('Harga kursi');

    $uji->call('pilihKategori', 'private_trip');
    expect($uji->instance()->judulHarga())->toBe('Harga rundingan');
});

test('contoh nama pemesan study tour menuntun ke nama SEKOLAH', function () {
    /*
     | Yang ditagih dan yang namanya tercetak di surat konfirmasi adalah
     | sekolahnya. Contoh "panitia / guru pendamping" menuntun admin mengetik
     | nama orang — lalu invoice atas nama Bu Sri, dan bendahara sekolah
     | menolaknya.
     */
    $isi = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('pilihKategori', 'study_tour')
        ->html();

    test()->assertStringContainsString('placeholder="SMA Negeri 1 Klaten"', $isi);

    /*
     | Dan contoh di dalam kotaknya SATU-SATUNYA yang menuntun sekarang. Satu
     | baris bantu di bawah medannya dicabut 23 Des 2026 ("untuk pita teks
     | hilang kan saja supaya clean"), jadi kalau placeholder-nya ikut hilang
     | suatu hari, tidak ada lagi yang memberi tahu bahwa yang diketik di situ
     | nama sekolah — dan uji ini yang menahannya.
     */
    test()->assertStringNotContainsString('Tulis nama sekolah atau yayasannya', $isi);
});

test('DP disebut dengan persen dari Orcha, bukan dihitung ulang di lemon', function () {
    /*
     | Study tour 25%, selebihnya 30% — dan angkanya datang dari
     | /pendaftaran/perkiraan, yang membacanya dari config Orcha yang sama
     | dengan yang nanti benar-benar menagih. Dihitung ulang di sini, dua
     | sumber untuk satu angka suatu hari berselisih; yang pertama tahu
     | pelanggan, saat nominal yang dibacakan admin di telepon ternyata bukan
     | nominal yang muncul di tagihan.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->set('jumlahPeserta', 17);

    expect($uji->instance()->dpPersen())->toBe(25);
    expect($uji->instance()->dpNominal())->toBe(3_187_500);

    test()->assertStringContainsString('DP 25%', $uji->html());
    test()->assertStringContainsString('Rp 3.187.500', $uji->html());
});

test('paket open trip yang BELUM lahir dari RAB pun tidak menggelar pemilih RAB', function () {
    /*
     | Terpotret 23 Des 2026 di pratinjau, bukan ditemukan uji: syarat lamanya
     | hanya membaca per_keberangkatan di RAB paketnya, dan paket yang tidak
     | punya RAB sama sekali membuatnya terbaca FALSE. Pemilih RAB lalu
     | tergelar lengkap dengan daftar RAB private di dalamnya — justru di
     | tempat yang paling tidak boleh menautkannya.
     |
     | Tujuh angka kerapian melaporkan BERSIH untuk halaman itu. Yang
     | menemukannya mata, di PNG-nya.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '8');

    expect($uji->instance()->rabDitanya())->toBeFalse();

    $isi = $uji->html();

    // Paket ini memang belum punya RAB, dan itu yang disebut — bukan
    // digeneralisasi jadi "open trip tidak punya RAB".
    test()->assertStringContainsString('Paket yang dipilih belum punya RAB', $isi);
    test()->assertStringNotContainsString('RAB-2612-ABCD', $isi);
});

/*
|--------------------------------------------------------------------------
| Open trip PUNYA RAB — tiga keadaan, tiga kalimat yang berbeda
|--------------------------------------------------------------------------
|
| Koreksi pemilik proyek, 23 Des 2026, atas kalimat yang dulu tergelar:
| "Open trip tidak menautkan RAB ke satu rombongan". Ia terbaca sebagai
| "open trip tidak punya RAB", dan itu keliru:
|
|   RAB-2612-4FXU · Open Trip Banyuwangi (Kawah Ijen Start Jakarta) 4D3N
|   jalan tiap akhir pekan sampai Maret dengan harga yang sama tiap
|   tanggalnya; rekap keuangannya dikelompokkan per tanggal keberangkatan,
|   dan RAB serta itinerary-nya tidak pernah berganti.
|
| Terbukti di Orcha, bukan diduga — KeuanganTrip::pendaftaran() menarik
| pendaftar lewat travel_package_id RAB-nya lalu menyaringnya ke
| tanggal_berangkat yang sama dengan tanggal RAB. Tidak ada rab_id sama
| sekali di kueri itu.
|
| Ruginya kalau kalimatnya dibiarkan: admin membuatkan RAB BARU untuk satu
| rombongan open trip, dan RAB itu terhitung sebagai bus kedua yang tidak
| pernah jalan.
*/

test('open trip yang paketnya punya RAB menyebut kode RAB-nya', function () {
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7');

    expect($uji->instance()->rabDitanya())->toBeFalse();

    $isi = $uji->html();

    // Kodenya DISEBUT: itu yang dicari admin saat ia mau membuka itinerary
    // atau Keuangan Trip-nya, dan tanpa kode ia akan mengira harus bikin baru.
    test()->assertStringContainsString('RAB-OPEN', $isi);
    test()->assertStringContainsString('RAB-nya sudah ditentukan paket ini', $isi);
    // Dua hal yang membuat kalimat ini menjawab, bukan sekadar memberi tahu.
    test()->assertStringContainsString('seluruh tanggal keberangkatannya', $isi);
    test()->assertStringContainsString('per tanggal berangkat', $isi);
});

test('keterangan asal-usul paket berdiri SELEBAR BARIS, bukan di dalam kolom paket', function () {
    /*
     | Terpotret 23 Des 2026. Di dalam kolom paket yang cuma setengah lebar,
     | kalimat satu baris "Paket ini tidak lahir dari RAB..." pecah jadi tiga,
     | dan karena kolom tanggal di sebelahnya berhenti lebih dulu, dua pertiga
     | lebar kartu di sampingnya kosong.
     |
     | Yang dijaga BUKAN jumlah barisnya — itu urusan lebar layar — melainkan
     | letaknya di pohon: kotaknya harus anak langsung .row, sesudah kedua
     | kolom, bukan anak kolom paket. Itu yang menentukan apakah lubangnya ada.
     */
    $isi = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '8')
        ->html();

    test()->assertStringContainsString('Paket ini tidak lahir dari RAB', $isi);

    // Kolomnya sendiri, dan pembawa kelas yang mencabut margin bawaan
    // .dk-kotak — tanpa itu jaraknya menumpuk di atas g-3 dan lubangnya
    // cuma pindah ke dasar kartu.
    test()->assertStringContainsString('col-12 dk-kotak-baris', $isi);

    // Dan TIDAK lagi di dalam kolom paket: data-isian="paketId" menandai
    // kolom itu, dan kotaknya harus sudah berada di luar penutupnya.
    /*
     | Yang dicari MARKAHNYA, bukan kalimatnya.
     |
     | $isi ini HTML yang sudah dirender, dan CSS layar ini ditulis inline di
     | dalamnya — aturan keras: public/build di-gitignore. Komentar di dalam
     | <style> IKUT terkirim, dan letaknya jauh di atas markah mana pun. Jadi
     | mencari kalimatnya apa adanya menemukan komentar CSS yang menyebut
     | kalimat itu, lalu urutan yang diperiksa di bawah terbalik — merah yang
     | tidak menunjuk cacat apa pun.
     |
     | Sudah terjadi 24 Des 2026, saat sebuah komentar CSS mengutip kalimatnya
     | untuk menerangkan kenapa pitanya mengisi lajur. Ini keluarga jebakan
     | yang sama dengan BladePhpSebarisTest: pemindai yang tidak membedakan
     | komentar dari isi.
     */
    $awalKolomPaket = strpos($isi, 'data-isian="paketId"');
    $letakKotak = strpos($isi, '<strong>Paket ini tidak lahir dari RAB.');
    $letakKolomBaris = strpos($isi, 'col-12 dk-kotak-baris');

    expect($letakKotak)->toBeInt('markah pitanya tidak ditemukan — '
        .'kalimatnya berubah, atau <strong>-nya dicabut');

    expect($awalKolomPaket)->toBeLessThan($letakKolomBaris);
    expect($letakKolomBaris)->toBeLessThan($letakKotak);
});

test('kepala kartu RAB tidak membantah isinya', function () {
    /*
     | Terpotret 23 Des 2026: kotak open trip berkata "RAB-nya sudah ditentukan
     | paket ini", sementara dua baris di atasnya kepala kartu masih berbunyi
     | "Yang sudah disetujui dan belum dipakai rombongan lain" — janji tentang
     | pemilih yang tidak tergelar, DAN kebalikan dari yang benar: RAB open trip
     | justru dipakai bersama seluruh keberangkatan.
     |
     | Tujuh angka kerapian melaporkan BERSIH. Yang menemukannya PNG-nya.
     */
    $terbuka = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->html();

    test()->assertStringContainsString('RAB yang mengaturnya', $terbuka);
    test()->assertStringNotContainsString('belum dipakai rombongan lain', $terbuka);

    // Dan kebalikannya tetap utuh: di mana pemilihnya MEMANG tergelar,
    // kepalanya tetap menerangkan daftar apa yang ada di dalamnya.
    $memilih = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->html();

    test()->assertStringContainsString('belum dipakai rombongan lain', $memilih);
    test()->assertStringNotContainsString('RAB yang mengaturnya', $memilih);
});

test('tiga keadaan open trip mengatakan tiga hal yang BERBEDA', function () {
    /*
     | Penjaga terhadap penyederhanaan yang menggoda: mengembalikan ketiganya
     | jadi satu kalimat umum. Kalimat umum itulah cacat yang dikoreksi —
     | "paket ini belum punya RAB" dan "RAB-nya ada, ini kodenya" adalah dua
     | keadaan yang tindakannya berlawanan.
     */
    $keadaan = [
        // [cara menyiapkan, kalimat yang HARUS ada]
        ['tanpa-paket', 'RAB-nya mengikuti paketnya'],
        ['7', 'RAB-nya sudah ditentukan paket ini'],
        ['8', 'Paket yang dipilih belum punya RAB'],
    ];

    foreach ($keadaan as [$siap, $punya]) {
        $uji = Livewire::actingAs(adminJenis())->test(OrchaDaftarkanRombongan::class);

        $siap === 'tanpa-paket'
            ? $uji->call('pilihKategori', 'open_trip')
            : $uji->set('paketId', $siap);

        $isi = $uji->html();

        test()->assertStringContainsString($punya, $isi, "keadaan {$siap} kehilangan kalimatnya");

        // Dan TIDAK memakai kalimat milik keadaan yang lain.
        foreach ($keadaan as [$lain, $bukan]) {
            if ($lain !== $siap) {
                test()->assertStringNotContainsString(
                    $bukan, $isi, "keadaan {$siap} memakai kalimat milik {$lain}"
                );
            }
        }
    }
});

test('paket PRIVATE yang belum lahir dari RAB tetap menanyakan RAB', function () {
    // Batasnya: yang dilonggarkan hanya open trip. Private trip tanpa RAB
    // tetap tidak punya angka modal di mana pun.
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9');

    expect($uji->instance()->rabDitanya())->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Baris peserta PERTAMA mengikuti pemesan; baris 2 ke bawah tidak
|--------------------------------------------------------------------------
|
| Permintaan pemilik proyek 23 Des 2026: "pada inputan 1 nama titik jemput
| mengikuti pemesan, baru yang ke-2 dst itu jika ada tambahan peserta input
| manual."
|
| Yang diselesaikannya nyata: rombongan sepasang suami istri tersimpan dengan
| manifes KOSONG, padahal nama pemesannya sudah ada di layar — admin membaca
| "nama boleh menyusul" lalu menutup layar, dan yang mencari namanya adalah
| tour leader di pagi keberangkatan.
*/

test('nama pemesan mengisi baris peserta pertama', function () {
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->set('nama', 'Andi Wijaya');

    expect($uji->instance()->peserta[0]['nama'])->toBe('Andi Wijaya');
});

test('baris KEDUA dan seterusnya tidak ikut — itu tambahan peserta', function () {
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->set('jumlahPeserta', 3)
        ->set('nama', 'Andi Wijaya');

    $peserta = $uji->instance()->peserta;

    expect($peserta)->toHaveCount(3);
    expect($peserta[0]['nama'])->toBe('Andi Wijaya');
    expect($peserta[1]['nama'])->toBe('');
    expect($peserta[2]['nama'])->toBe('');
});

test('membetulkan nama pemesan ikut membetulkan baris pertama', function () {
    // Satu huruf yang salah ketik dibetulkan di satu tempat, bukan dua.
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->set('nama', 'Andi Wijaya')
        ->set('nama', 'Andi Wijaya Kusuma');

    expect($uji->instance()->peserta[0]['nama'])->toBe('Andi Wijaya Kusuma');
});

test('nama yang diketik SENDIRI di baris pertama tidak pernah ditimpa', function () {
    /*
     | Batas yang menentukan. Tanpanya, membetulkan satu huruf di "Nama
     | pemesan" akan menghapus nama yang sudah diketik admin di baris 1 —
     | mis. pemesan "Bu Sri" yang mendaftarkan "Bapak Hartono" — dan yang
     | menemukannya tour leader, di manifes.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->set('nama', 'Bu Sri')
        ->set('peserta.0.nama', 'Bapak Hartono')
        ->set('nama', 'Bu Sri Wahyuni');

    expect($uji->instance()->peserta[0]['nama'])->toBe('Bapak Hartono');
});

test('titik jemput utama mengisi titik jemput baris pertama', function () {
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->call('ketikJemputSendiri')
        ->set('titikJemput', 'Bandara YIA');

    expect($uji->instance()->peserta[0]['titik_jemput'])->toBe('Bandara YIA');
});

test('study tour: titiknya ikut, NAMANYA tidak', function () {
    /*
     | "Nama pemesan" di study tour memang diminta berisi nama SEKOLAH — itu
     | yang ditagih dan yang tercetak di surat konfirmasi. Menyalinnya ke
     | baris peserta berarti "SMA Negeri 1 Klaten" berdiri di manifes
     | panggil-nama sebagai penumpang, lalu tour leader memanggilnya di pagi
     | keberangkatan dan tidak ada yang menyahut.
     |
     | Titik jemputnya tetap ikut: "halaman sekolah" memang titik yang benar
     | untuk peserta pertama, siapa pun dia.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->set('nama', 'SMA Negeri 1 Klaten')
        ->set('titikJemput', 'Halaman sekolah');

    expect($uji->instance()->pemesanJadiPesertaPertama())->toBeFalse();
    expect($uji->instance()->peserta[0]['nama'])->toBe('');
    expect($uji->instance()->peserta[0]['titik_jemput'])->toBe('Halaman sekolah');
});

test('pemesan yang dipilih dari pencarian juga mengisi baris pertama', function () {
    /*
     | Lewat jalur yang SAMA dengan ketikan tangan. Kalau baris 1 tidak ikut
     | di sini, "baris 1 mengikuti pemesan" jadi aturan yang berlaku setengah
     | waktu — dan aturan setengah waktu tidak bisa dipelajari siapa pun.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->set('pemesanCari', 'joko')
        ->call('cariPemesan')
        ->call('pakaiPemesan', 0);

    $uji->assertSet('nama', 'Joko Susilo');
    expect($uji->instance()->peserta[0]['nama'])->toBe('Joko Susilo');
});

test('menyimpan mengisi baris pertama yang MASIH kosong', function () {
    /*
     | Jaring terakhir. Nama pemesan diikat wire:model.blur, jadi admin yang
     | mengetik nama lalu langsung menekan Simpan mengirim keduanya dalam satu
     | permintaan yang sama — dan baris 1 belum sempat terisi. Tanpa jaring
     | ini rombongan sepasang suami istri tersimpan dengan manifes kosong,
     | padahal namanya sudah ada di layar.
     */
    Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->set('tanpaRab', true)
        ->set('whatsapp', '081234567890')
        ->set('nama', 'Andi Wijaya')
        /*
         | Baris 1 DIKOSONGKAN SESUDAH namanya diisi, dan itu bukan kerumitan
         | yang dikarang: inilah satu-satunya cara menirukan keadaan yang
         | sebenarnya — nama dan perintah simpan tiba dalam SATU permintaan,
         | sehingga hook updated() belum pernah berjalan untuk nama itu.
         |
         | Ditulis terbalik (nama disetel paling akhir), hook-nya sudah
         | mengisi baris 1 lebih dulu dan jaring di simpan() tidak pernah
         | tersentuh — uji yang hijau untuk kode yang dicabut. Sudah terjadi
         | di putaran pertama uji ini, ketahuan lewat mutasi.
         */
        ->set('peserta', [['nama' => '', 'titik_jemput' => '', 'jenis_kelamin' => '']])
        ->call('simpan')
        ->assertHasNoErrors();

    $kiriman = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => $p->method() === 'POST' && str_ends_with($p->url(), '/pendaftaran'))
        ?->data();

    expect($kiriman['peserta'][0]['nama'] ?? null)->toBe('Andi Wijaya');
});

test('baris pertama menyebut dirinya lewat placeholder, bukan baris keterangan baru', function () {
    $uji = Livewire::actingAs(adminJenis())->test(OrchaDaftarkanRombongan::class);

    $uji->call('pilihKategori', 'private_trip');
    test()->assertStringContainsString('placeholder="Sama dengan pemesan"', $uji->html());

    // Study tour tidak menyalin namanya, jadi janji itu pun tidak diucapkan.
    $uji->call('pilihKategori', 'study_tour');
    test()->assertStringNotContainsString('placeholder="Sama dengan pemesan"', $uji->html());
});

test('kotak peserta gratis bisa ditutup lagi — pintunya tidak satu arah', function () {
    /*
     | Ditanyakan pemilik proyek 24 Des 2026: "cara menyembunyikan peserta
     | gratis nya lagi gimana ?" — dan jawabannya waktu itu: tidak ada.
     |
     | bukaPendamping() hanya bisa menyetel penandanya jadi true, dan
     | satu-satunya yang mengembalikannya adalah "Daftarkan rombongan lain",
     | yang membuang seluruh isian lain juga. Admin yang menekan tautannya
     | untuk melihat isinya terjebak sampai akhir pengisian.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '8');          // open trip — bukan study tour

    expect($uji->instance()->pendampingDitanya())->toBeFalse();

    $uji->call('bukaPendamping');
    expect($uji->instance()->pendampingDitanya())->toBeTrue();
    expect($uji->instance()->pendampingBolehDitutup())->toBeTrue();

    $uji->call('tutupPendamping');
    expect($uji->instance()->pendampingDitanya())->toBeFalse(
        'kotaknya tidak bisa ditutup lagi — pintunya masih satu arah',
    );
});

test('yang sudah berisi TIDAK bisa disembunyikan, dan study tour tidak pernah', function () {
    /*
     | Dua pagar, keduanya bukan selera.
     |
     | Angka di atas nol: medan tersembunyi yang berisi TETAP ikut terkirim,
     | dan "2 orang tidak ditagih" yang tak pernah terlihat adalah tagihan
     | salah tanpa sebab yang bisa ditunjuk admin. Alasan yang sama persis
     | dengan yang membuat pendampingDitanya() menggelarnya saat terisi —
     | tombol tutup yang mengabaikannya menciptakan cacat yang justru
     | dicegah aturan itu.
     |
     | Study tour: di sana kotaknya memang selalu ditanyakan.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '8')
        ->call('bukaPendamping')
        ->set('pendampingGratis', 2);

    expect($uji->instance()->pendampingBolehDitutup())->toBeFalse();

    // Dan dipanggil langsung pun tidak menutup: muatan Livewire bisa dikirim
    // tanpa pernah melewati tombol yang tergelar. Pemeriksaannya di SERVER,
    // bukan hanya di Blade.
    $uji->call('tutupPendamping');
    expect($uji->instance()->pendampingDitanya())->toBeTrue()
        ->and((int) $uji->instance()->pendampingGratis)->toBe(2);

    /*
     | bukaPendamping() DIPANGGIL dulu untuk study tour, dan itu bukan
     | langkah berlebih — tanpa itu penjaga ini LOLOS HAMPA.
     |
     | Ketahuan lewat uji mutasi: mencabut syarat study_tour dari
     | pendampingBolehDitutup() tidak memerahkan apa pun, karena
     | pendampingTampil untuk study tour memang masih false dan syarat
     | PERTAMA sudah menutupnya. Yang diuji ternyata syarat yang salah.
     */
    $studi = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')           // study tour
        ->call('bukaPendamping');

    expect($studi->instance()->pendampingDitanya())->toBeTrue()
        ->and($studi->instance()->pendampingBolehDitutup())->toBeFalse();

    $studi->call('tutupPendamping');
    expect($studi->instance()->pendampingDitanya())->toBeTrue(
        'kotak study tour ikut tertutup — di sana ia memang selalu ditanyakan',
    );
});

/*
|--------------------------------------------------------------------------
| Kartu 5 — Event Kantor, jenis keempat
|--------------------------------------------------------------------------
|
| Gathering, outing, dan family day kantor sudah lama dijual, tetapi dicatat
| sebagai private trip karena bentuk perjalanannya memang mirip. Yang
| membedakan bukan bentuknya melainkan siapa yang membayar: kantor meminta
| kwitansi atas nama perusahaan, dan laporannya ditanya per tahun anggaran.
| Sejak kategorinya berdiri sendiri, layar ini harus ikut mengenalinya —
| kalau tidak, tabnya tidak pernah ada dan jenisnya tidak bisa dipilih sama
| sekali dari layar pendaftaran manual.
*/

test('event kantor punya tabnya sendiri di layar daftarkan rombongan', function () {
    $uji = Livewire::actingAs(adminJenis())->test(OrchaDaftarkanRombongan::class);

    expect($uji->instance()->labelKategori())->toHaveKey('event_kantor')
        ->and($uji->instance()->labelKategori()['event_kantor'])->toBe('Event Kantor');

    $uji->call('pilihKategori', 'event_kantor');

    expect($uji->instance()->jenisRombongan())->toBe('event_kantor');

    // Tabnya sungguh tergambar, bukan cuma ada di tabelnya.
    test()->assertStringContainsString('Event Kantor', $uji->html());
});

test('event kantor ikut ditanyai RAB, sama seperti rombongan tertutup lainnya', function () {
    /*
     | rabDitanya() berbunyi "bukan open trip", jadi event kantor ikut
     | sendirinya. Yang dijaga di sini bahwa bunyinya TIDAK diubah jadi
     | daftar putih berisi private_trip dan study_tour — tanpa RAB, event
     | kantor tidak punya angka modal di layar mana pun, dan marginnya
     | terbaca sebagai keuntungan penuh.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('pilihKategori', 'event_kantor');

    expect($uji->instance()->rabDitanya())->toBeTrue();
    test()->assertStringContainsString('RAB-2612-ABCD', $uji->html());
});

test('daftar peserta event kantor terbuka di Tempel, bukan tiga puluh kotak kosong', function () {
    /*
     | Alasannya persis sama dengan study tour, dan cacatnya pun sama: daftar
     | nama karyawan datang sebagai satu blok dari WhatsApp atau satu kolom
     | Excel dari bagian umum. Tab Ketik yang tergelar lebih dulu membuat
     | admin menyimpulkan memang begitu caranya, lalu mengetik tiga puluh
     | baris dengan tangan.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('pilihKategori', 'event_kantor');

    expect($uji->instance()->caraAktif())->toBe('tempel');

    // Dan pilihan admin tetap MENANG: bawaan bukan kuncian.
    $uji->call('pilihCara', 'ketik');
    expect($uji->instance()->caraAktif())->toBe('ketik');
});

test('contoh pemesan event kantor berupa nama kantor, bukan nama orang', function () {
    /*
     | Yang memesan hampir selalu bagian umum atau HRD, bukan pesertanya.
     | Contoh berupa nama orang menuntun admin mengetik nama PIC — lalu
     | kwitansinya terbit atas nama orang, dan kantor memintanya diganti.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('pilihKategori', 'event_kantor');

    $contoh = $uji->instance()->contohPemesan();

    expect($contoh)->not->toBe('Nama lengkap pemesan')
        ->and($contoh)->not->toBe('SMA Negeri 1 Klaten')
        ->and($contoh)->toContain('PT ');

    // Dan jenis lain TIDAK ikut berubah gara-gara match baru ini.
    $uji->call('pilihKategori', 'study_tour');
    expect($uji->instance()->contohPemesan())->toBe('SMA Negeri 1 Klaten');

    $uji->call('pilihKategori', 'open_trip');
    expect($uji->instance()->contohPemesan())->toBe('Nama lengkap pemesan');
});

test('pendamping gratis TETAP milik study tour saja', function () {
    /*
     | Batas yang gampang dilanggar saat menambah jenis: "guru pendamping
     | gratis" adalah kebiasaan sekolah, bukan kebiasaan kantor. Kantor
     | membayar seluruh pesertanya. Menggelar kotaknya untuk event kantor
     | berarti menawarkan potongan yang tidak pernah dijanjikan.
     */
    $uji = Livewire::actingAs(adminJenis())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('pilihKategori', 'event_kantor');

    expect($uji->instance()->pendampingDitanya())->toBeFalse();

    $uji->call('pilihKategori', 'study_tour');
    expect($uji->instance()->pendampingDitanya())->toBeTrue();
});
