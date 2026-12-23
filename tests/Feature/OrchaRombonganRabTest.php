<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Rombongan yang dicatat tangan tetap tertaut ke RAB-nya.
 *
 * Yang dijaga di sini kegagalannya SUNYI. Rombongan tanpa RAB tetap dapat
 * kode pemesanan, tetap bisa mengisi riwayat kesehatan, tetap masuk manifes
 * tour leader. Yang tidak ada cuma dirinya di seluruh layar keuangan — Rekap
 * Pengeluaran, Tunggakan, Keuangan Trip — dan tidak satu pun pesan yang
 * pernah mengatakannya.
 *
 * Yang kedua: angka. Harga, modal, dan biaya tetap sudah dihitung baris per
 * baris di RAB; diketik ulang di layar ini, laporan keuntungan membaca angka
 * ketikan, bukan angka yang disepakati pelanggan.
 */
function adminRomb(): User
{
    $role = Role::create(['name' => 'uji-romb-'.uniqid(), 'description' => 'Peran uji rombongan RAB']);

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

/** Satu RAB siap pakai, sebagaimana dikirim /rab/siap-pendaftaran. */
function rabSiapUji(array $ubah = []): array
{
    return array_merge([
        'id' => 31, 'kode' => 'RAB-2612-ABCD', 'judul' => 'Study Tour SMA 1 Jogja',
        'jenis' => 'private', 'jenis_label' => 'Private Trip',
        'nama_pelanggan' => 'Bu Siti', 'whatsapp' => '081234567890', 'email' => 'panitia@sekolah.sch.id',
        'jumlah_peserta' => 17,
        'tanggal_mulai' => '2026-12-20', 'tanggal_teks' => '20 Des 2026',
        'harga_jual' => 750_000, 'harga_modal' => 500_000, 'biaya_tetap' => 3_000_000,
        'modal_total' => 11_500_000, 'untung' => 1_250_000,
        'travel_package_id' => null, 'paket_nama' => null, 'paket_kategori' => null,
    ], $ubah);
}

/** Muatan yang benar-benar terkirim ke /pendaftaran. */
function kirimanRomb(): ?array
{
    return collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => $p->method() === 'POST' && str_ends_with($p->url(), '/pendaftaran'))
        ?->data();
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    config()->set('uji.romb.rab', [rabSiapUji()]);
    config()->set('uji.romb.paket_rab', null);
    config()->set('uji.romb.paket_baru', null);
    cache()->forget('orcha.rujukan');
    cache()->forget('orcha.rab.siap-pendaftaran');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'paket_wisata' => [
                    [
                        'id' => 5, 'nama' => 'Study Tour Jogja', 'kategori' => 'study_tour',
                        'tanggal_berangkat' => '2026-12-20', 'keberangkatan' => [],
                        'rab' => config('uji.romb.paket_rab'),
                    ],
                    [
                        'id' => 9, 'nama' => 'Private Trip Bromo', 'kategori' => 'private_trip',
                        'tanggal_berangkat' => null, 'keberangkatan' => [],
                        'rab' => null,
                    ],
                ],
            ]]);
        }

        if (str_contains($permintaan->url(), '/rab/siap-pendaftaran')) {
            return Http::response(['data' => config('uji.romb.rab')]);
        }

        // POST /pendaftaran
        return Http::response(['data' => [
            'kode' => 'OT-2612-ROMB01', 'nama' => 'Bu Siti', 'jumlah_peserta' => 17,
            'whatsapp' => '081234567890',
            'paket' => ['nama' => 'Study Tour Jogja'],
            'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-2612-ROMB01',
            'rab' => ['id' => 31, 'kode' => 'RAB-2612-ABCD', 'judul' => 'Study Tour SMA 1 Jogja'],
            'paket_baru' => config('uji.romb.paket_baru'),
        ]], 201);
    });
});

test('pemilih RAB ada dan menyebut RAB yang siap dipakai', function () {
    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->assertSee('RAB rombongan ini')
        ->assertSee('RAB-2612-ABCD');
});

test('memilih RAB mengisi sendiri jumlah peserta dan ketiga angkanya', function () {
    /*
     | Bukan kenyamanan: harga per orang di RAB hanya sah untuk jumlah kepala
     | yang dipakai menghitungnya, jadi Orcha MENOLAK kiriman yang jumlahnya
     | berbeda. Mengisinya sendiri berarti admin diminta menyalin empat angka
     | tanpa satu pun keliru, lalu ditolak dengan pesan yang tidak menyebut
     | angka mana yang salah.
     */
    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31')
        ->assertSet('jumlahPeserta', 17)
        ->assertSet('hargaJual', '750.000')
        ->assertSet('hargaModal', '500.000')
        ->assertSet('biayaTetap', '3.000.000')
        ->assertSet('nama', 'Bu Siti')
        ->assertSet('whatsapp', '081234567890');
});

test('paket ikut terpilih bila RAB-nya memang sudah punya paket', function () {
    config()->set('uji.romb.rab', [rabSiapUji(['travel_package_id' => 9])]);

    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31')
        ->assertSet('paketId', '9');
});

test('nama pemesan yang sudah diketik TIDAK ditimpa RAB', function () {
    /*
     | Yang tercatat di RAB kadang nama sekolahnya, sedangkan yang memegang
     | telepon panitianya — dan nomor itulah yang menerima kode pemesanan.
     */
    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('nama', 'Pak Budi (panitia)')
        ->set('whatsapp', '0899000111')
        ->set('rabId', '31')
        ->assertSet('nama', 'Pak Budi (panitia)')
        ->assertSet('whatsapp', '0899000111');
});

test('rab_id benar-benar terkirim ke Orcha', function () {
    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31')
        ->set('paketId', '5')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->call('simpan')
        ->assertHasNoErrors();

    expect(kirimanRomb()['rab_id'] ?? null)->toBe(31);
});

test('menyimpan tanpa memilih RAB dan tanpa menyatakannya DITAHAN', function () {
    /*
     | Ditahan sebelum satu pun baris dibuat. Dilewatkan, yang hilang baru
     | terasa berbulan kemudian saat rekap pengeluaran dibuka dan rombongan
     | ini tidak ada di sana.
     */
    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->call('simpan')
        ->assertHasErrors('rabId');

    expect(kirimanRomb())->toBeNull();
});

test('pernyataan "tanpa RAB" membuka jalannya, dan akibatnya dikatakan', function () {
    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->assertSee('tidak akan muncul di layar keuangan')
        ->set('paketId', '5')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->set('hargaJual', '750.000')
        ->call('simpan')
        ->assertHasNoErrors();

    // rab_id TIDAK ikut terkirim sama sekali — array_filter membuang yang
    // null, dan Orcha memperlakukan ketiadaannya sebagai "tanpa RAB".
    expect(kirimanRomb())->not->toHaveKey('rab_id');
});

test('mencentang "tanpa RAB" melepaskan RAB yang sudah terpilih', function () {
    /*
     | Dua pernyataan yang saling bertentangan tidak boleh berdiri bersamaan:
     | rab_id yang masih terkirim bersama pernyataan "tanpa RAB" membuat
     | layarnya mengatakan satu hal dan kirimannya hal lain.
     */
    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31')
        ->set('tanpaRab', true)
        ->assertSet('rabId', '')
        ->assertSet('rabTerpilih', []);
});

test('angka RAB tidak bisa diubah di layar selama RAB-nya terpilih', function () {
    /*
     | Isian yang masih bisa diketik padahal Orcha mengabaikannya adalah
     | isian yang membohongi pengetiknya: angka yang dimasukkannya tampak
     | tersimpan, dan yang masuk ke tagihan angka lain.
     */
    $uji = Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31');

    expect($uji->html())->toContain('Terisi dari')
        ->and($uji->html())->toContain('disabled');
});

test('paket yang tidak lahir dari RAB dikatakan apa adanya', function () {
    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->assertSee('Paket ini tidak lahir dari RAB');
});

test('paket yang RAB-nya belum disetujui disebut berikut statusnya', function () {
    config()->set('uji.romb.paket_rab', [
        'id' => 44, 'kode' => 'RAB-2611-ZZZZ', 'judul' => 'Belum disepakati',
        'status' => 'dikirim', 'status_label' => 'Dikirim ke pelanggan', 'disetujui' => false,
    ]);

    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->assertSee('RAB-2611-ZZZZ')
        ->assertSee('Dikirim ke pelanggan');
});

test('daftar RAB kosong menjelaskan sebabnya, bukan diam', function () {
    /*
     | Pemilih kosong tanpa keterangan terbaca sebagai layar yang rusak, dan
     | yang membacanya memilih "tanpa RAB" — tepat jalan keluar yang paling
     | mahal.
     */
    config()->set('uji.romb.rab', []);

    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->assertSee('Belum ada RAB yang bisa dipakai');
});

test('lembar serah terima menyebut RAB yang tertaut', function () {
    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31')
        ->set('paketId', '5')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->call('simpan')
        ->assertSee('RAB-2612-ABCD')
        ->assertSee('sudah masuk Rekap Pengeluaran');
});

test('rombongan berikutnya tidak ditawari RAB yang baru saja terpakai', function () {
    /*
     | Salinan satu menitan itu masih memuat RAB yang baru dipakai rombongan
     | sebelumnya. Dibiarkan, rombongan berikutnya menawarkannya lagi lalu
     | ditolak Orcha dengan "sudah dipakai pendaftaran" — penolakan yang
     | benar, tetapi muncul setelah seluruh daftar peserta diketik ulang.
     */
    $hitung = fn () => collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->filter(fn ($p) => str_contains($p->url(), '/rab/siap-pendaftaran'))
        ->count();

    $uji = Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31')
        ->set('paketId', '5')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->call('simpan');

    $sebelum = $hitung();

    // Daftarnya DITANYAKAN ULANG ke Orcha, bukan dibaca dari salinan yang
    // masih memuat RAB yang baru saja terpakai.
    $uji->call('lagi');

    expect($hitung())->toBeGreaterThan($sebelum);
});

/*
|--------------------------------------------------------------------------
| Layar ini untuk SEMUA layanan, bukan cuma private trip & study tour
|--------------------------------------------------------------------------
|
| Yang membedakan cuma RAB-nya. Private trip & study tour dijual per
| rombongan: satu RAB satu rombongan. Open trip dijual per kursi — RAB-nya
| menghitung seluruh keberangkatan, dan menautkannya ke rombongan yang
| kebetulan mendaftar paling dulu membuat modal satu bus penuh tercatat atas
| nama empat orang.
|
| Sebelum ini layar menuntut RAB untuk apa pun, jadi mendaftarkan empat orang
| ke open trip hanya bisa lewat mencentang "rombongan ini tidak punya RAB" —
| pernyataan yang keliru, lengkap dengan peringatan merah yang juga keliru.
*/

/** Paket open trip beserta RAB keberangkatannya, sebagaimana dikirim rujukan. */
function rabOpenUji(array $ubah = []): array
{
    return array_merge([
        'id' => 77, 'kode' => 'RAB-2611-OPEN', 'judul' => 'Open Trip Banyuwangi',
        'status' => 'disetujui', 'status_label' => 'Disetujui', 'disetujui' => true,
        'jenis' => 'open', 'jenis_label' => 'Open Trip', 'per_keberangkatan' => true,
    ], $ubah);
}

test('open trip TIDAK menuntut RAB, dan mengatakan sebabnya', function () {
    config()->set('uji.romb.paket_rab', rabOpenUji());

    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->assertSee('RAB-nya sudah ditentukan paket ini')
        ->assertSee('RAB-2611-OPEN')
        // Pemilihnya memang tidak ada — bukan disembunyikan diam-diam.
        ->assertDontSee('Pilih RAB...');
});

test('rombongan open trip tersimpan tanpa RAB dan tanpa pernyataan apa pun', function () {
    config()->set('uji.romb.paket_rab', rabOpenUji());

    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->set('jumlahPeserta', 4)
        ->set('hargaJual', '750.000')
        ->call('simpan')
        ->assertHasNoErrors();

    expect(kirimanRomb())->not->toHaveKey('rab_id')
        ->and(kirimanRomb()['jumlah_peserta'] ?? null)->toBe(4);
});

test('paket private trip TETAP menuntut RAB-nya', function () {
    /*
     | Pengecualian open trip tidak boleh bocor ke layanan lain: di private
     | trip dan study tour, rombongan tanpa RAB memang tidak punya angka modal
     | di mana pun.
     */
    config()->set('uji.romb.paket_rab', rabOpenUji([
        'kode' => 'RAB-2611-PRIV', 'jenis' => 'private',
        'jenis_label' => 'Private Trip', 'per_keberangkatan' => false,
    ]));

    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->call('simpan')
        ->assertHasErrors('rabId');

    expect(kirimanRomb())->toBeNull();
});

test('paket tanpa RAB sama sekali tetap menuntut pernyataan', function () {
    /*
     | Paket yang tidak lahir dari RAB bukan open trip — ia paket yang
     | angkanya memang tidak bisa ditelusuri. Melonggarkannya di sini berarti
     | justru kasus paling buram yang lolos tanpa dicatat.
     */
    config()->set('uji.romb.paket_rab', null);

    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->call('simpan')
        ->assertHasErrors('rabId');
});

test('kalimat layarnya menyebut layanannya lebih dari dua', function () {
    /*
     | Bukan soal rasa bahasa. Admin yang membaca "private trip dan study
     | tour" di kepala halaman menyimpulkan layar ini bukan untuk open trip,
     | lalu mendaftarkan empat orang sekeluarga satu per satu lewat website —
     | pekerjaan yang justru hendak dihapus layar ini.
     */
    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->assertSee('Open trip')
        ->assertSee('study tour');
});

/*
|--------------------------------------------------------------------------
| Paket yang belum ada tidak lagi menghalangi
|--------------------------------------------------------------------------
|
| Ditanyakan 8 Des 2026: "paket nya juga tidak tampil padahal di rab sudah di
| setujui". RAB private trip memang biasanya belum punya paket — paketnya cuma
| wadah supaya pendaftarannya punya tempat berdiri, dan wadah itu dulu harus
| dibuat tangan di layar lain. Yang dihadapi admin: pemilih paket yang tidak
| memuat tripnya, isian bergaris merah, dan tidak satu pun kalimat yang
| menyebut jalan keluarnya.
*/

test('paket tidak lagi diminta saat RAB-nya belum punya paket', function () {
    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->call('simpan')
        ->assertHasNoErrors();

    // travel_package_id TIDAK ikut terkirim: Orcha yang membuatkan wadahnya
    // dari RAB itu, lengkap dengan tanggal, harga, modal, dan kuotanya.
    expect(kirimanRomb())->not->toHaveKey('travel_package_id')
        ->and(kirimanRomb()['rab_id'] ?? null)->toBe(31);
});

test('layarnya mengatakan paketnya akan dibuatkan, beserta kuotanya', function () {
    /*
     | Isian yang boleh kosong tanpa ada yang mengatakannya tetap dibaca
     | sebagai isian yang kurang — dan yang membacanya memilih paket lain yang
     | namanya mirip, lalu rombongannya tercatat di trip yang salah.
     */
    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31')
        ->assertSee('Paketnya dibuatkan sendiri dari RAB-2612-ABCD')
        ->assertSee('20 Des 2026')
        ->assertSee('17 orang')
        ->assertSee('lahir sebagai draf')
        // Dan ajakan yang tidak lagi benar DIBUANG: pekerjaan itu baru saja
        // diambil alih sistem.
        ->assertDontSee('Buat paketnya dulu');
});

test('ajakan membuat paket tetap ada saat rombongannya tanpa RAB', function () {
    /*
     | Pasangan uji di atas. Tanpa ini, menghapus seluruh ajakan itu juga
     | hijau — padahal admin yang mendaftarkan rombongan tanpa RAB ke kategori
     | yang belum punya paket memang tidak punya langkah berikutnya.
     */
    /*
     | Sejak 23 Des 2026 pemilih paketnya bertab, jadi ajakan ini mengikuti
     | tab yang TERBUKA, bukan menyebut semua kategori kosong sekaligus.
     |
     | Yang dijaga tetap sama persis: paketDibuatkan() yang mati tidak boleh
     | ikut menelan ajakan ini. Tabnya dibuka ke open_trip karena di tiruan
     | berkas ini hanya kategori itu yang belum punya paket — di situlah admin
     | memang tidak punya langkah berikutnya.
     */
    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->call('pilihKategori', 'open_trip')
        ->assertSee('Buat paketnya dulu')
        ->assertDontSee('Paketnya dibuatkan sendiri');
});

test('paket tetap wajib saat RAB-nya sudah punya paket', function () {
    /*
     | Di situ wadahnya sudah ada, dan mengirim kiriman tanpa paket berarti
     | meminta Orcha membuatkan yang kedua untuk trip yang sama.
     */
    config()->set('uji.romb.rab', [rabSiapUji(['travel_package_id' => 9])]);

    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31')
        ->assertSet('paketId', '9')
        // Dikosongkan tangan: pemilihnya tetap bisa dikembalikan ke
        // "Pilih paket..." oleh admin yang ragu.
        ->set('paketId', '')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->call('simpan')
        ->assertHasErrors('paketId');

    expect(kirimanRomb())->toBeNull();
});

test('paket yang dipilih admin tetap menang atas wadah yang bisa dibuatkan', function () {
    /*
     | Rombongan yang menumpang trip yang sudah dijadwalkan memang harus
     | masuk ke paket itu, bukan ke wadah baru yang tanggalnya sama.
     */
    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31')
        ->set('paketId', '9')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->call('simpan')
        ->assertHasNoErrors();

    expect(kirimanRomb()['travel_package_id'] ?? null)->toBe(9);
});

test('lembar serah terima menyebut wadah yang baru dibuatkan', function () {
    /*
     | Paket baru yang muncul tanpa ada yang mengaku membuatnya adalah
     | pertanyaan yang tidak punya jawaban di layar mana pun — dan admin yang
     | tidak menemukannya di daftar paket terbit akan membuat satu lagi dengan
     | tangan, lalu rombongan berikutnya masuk ke wadah yang keliru.
     */
    config()->set('uji.romb.paket_baru', ['id' => 41, 'nama' => 'Study Tour SMA 1 Jogja']);

    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->call('simpan')
        ->assertHasNoErrors()
        ->assertSee('dibuatkan sendiri dari')
        ->assertSee('kuotanya');
});

test('lembar serah terima tidak menyebut wadah baru bila paketnya memang sudah ada', function () {
    Livewire::actingAs(adminRomb())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31')
        ->set('paketId', '9')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->call('simpan')
        ->assertHasNoErrors()
        ->assertDontSee('dibuatkan sendiri dari');
});
