<?php

/*
 | TINDAK LANJUT PROSPEK FIND YOUR JOURNEY — sisi lemon.
 |
 | Semuanya lahir 1 Jan 2027, dari satu temuan yang diukur di data nyata:
 | 78 peserta terkumpul dari pameran, dan tidak ada satu pun tempat untuk
 | menuliskan bahwa seseorang sudah ditelepon. Akibatnya tidak bergejala —
 | tidak ada galat, tidak ada angka yang salah — orang yang sama ditelepon
 | berkali-kali oleh staf yang berbeda sementara yang lain tidak pernah
 | ditelepon sama sekali, dan tidak ada yang bisa membuktikan yang mana.
 |
 | Berkas SENDIRI, bukan ditambahkan ke OrchaFindYourJourneyTest: beforeEach
 | Pest berlaku per BERKAS, jadi penyiapan dan pembantunya harus ditulis
 | ulang di sini dengan awalan yang berbeda supaya tidak bertabrakan.
 */

use App\Livewire\Pages\Admin\Orcha\FindYourJourney\OrchaFyjDetail;
use App\Livewire\Pages\Admin\Orcha\FindYourJourney\OrchaFyjList;
use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function tlAdmin(): User
{
    $role = Role::create(['name' => 'uji-tl-'.uniqid(), 'description' => 'uji']);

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

function tlPeserta(array $ganti = []): array
{
    return array_replace([
        'id' => 7,
        'voucher' => 'ORCHA-TL0007',
        'nama' => 'Bu Yanti',
        'wa' => '081233344455',
        'email' => 'yanti@contoh.test',
        'instansi' => 'Dinas Pariwisata',
        'jabatan' => 'Kepala Seksi',
        'minat' => ['Pantai & pulau'],
        'minat_teks' => 'Pantai & pulau',
        'rencana' => '< 3 bulan',
        'gathering' => 'Ya, sedang direncanakan',
        'tipe' => 'The Explorer',
        'jawaban' => 'EEEEE',
        'wilayah' => 'Labuan Bajo & Komodo',
        'tempat' => 'Pulau Padar',
        'rute' => [],
        'alternatif' => [],
        'diisi_pada' => '2026-12-02T07:00:00+00:00',
        'dibuat_pada' => '2026-12-02T07:00:00+00:00',
        'dihubungi_pada' => null,
        'dihubungi_oleh' => null,
        'catatan' => null,
        'voucher_dipakai_pada' => null,
        'voucher_kode_pendaftaran' => null,
        'voucher_berlaku' => true,
        'voucher_sebab' => null,
        'pesanan_pada' => null,
        'pesanan_kode' => null,
        'jawaban_rinci' => [],
        'paket_cocok' => [],
        'pengisian_lain' => [],
        'pesanan' => [],
    ], $ganti);
}

/** Satu peserta di jalur rinci, dan daftar di jalur daftar. */
function tlPalsukan(array $peserta = [], array $meta = []): void
{
    Http::fake([
        '*/find-your-journey/peserta/*' => Http::response(['data' => $peserta ?: tlPeserta()]),
        '*' => Http::response([
            'data' => [$peserta ?: tlPeserta()],
            'meta' => array_replace([
                'halaman' => 1, 'per_halaman' => 10, 'total' => 1, 'halaman_terakhir' => 1,
                'total_peserta' => 1, 'prospek_gathering' => 1, 'trip_dekat' => 1,
                'belum_dihubungi' => 1, 'jadi_pesanan' => 0,
                'voucher_dipakai' => 0, 'voucher_potongan' => 0, 'voucher_aktif' => true,
            ], $meta),
        ]),
    ]);
}

/**
 * Tiruan lengkap untuk layar Daftarkan Rombongan.
 *
 * Layar itu memanggil beberapa alamat sekaligus dan membaca bentuk yang
 * BERBEDA dari masing-masing. Satu tiruan `'*'` membuat daftar RAB terisi
 * muatan rujukan, lalu bladenya mati di $r['kode'] — gagal yang pesannya
 * sama sekali tidak menyebut sebabnya. Urutan cabangnya menentukan:
 * Http::fake memulangkan yang cocok LEBIH DULU, dan '/bayar-doku' serta
 * '/pakai-saldo' memuat kata "pendaftaran" juga.
 */
function tlFakeDaftarkan(): void
{
    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rab/siap-pendaftaran')) {
            return Http::response(['data' => []]);
        }

        if (str_contains($permintaan->url(), '/pelanggan')) {
            return Http::response(['data' => [], 'meta' => []]);
        }

        if (str_contains($permintaan->url(), '/perkiraan')) {
            return Http::response(['data' => [
                'harga_satuan' => 1000000, 'peserta_dibayar' => 2,
                'sebelum_potongan' => 2000000, 'total' => 1850000,
                'dp_persen' => 30, 'dp' => 555000,
                'voucher_sah' => true, 'voucher_sebab' => null,
                'voucher_nama' => 'Bu Yanti', 'voucher_potongan' => 150000,
            ]]);
        }

        if (preg_match('#/pendaftaran/\d+$#', $permintaan->url()) && $permintaan->method() === 'GET') {
            return Http::response(['data' => ['tagihan' => [], 'saldo_pemesan' => []]]);
        }

        if (str_contains($permintaan->url(), '/pendaftaran') && $permintaan->method() === 'POST') {
            return Http::response(['data' => [
                'id' => 12, 'kode' => 'OT-2701-AAA111', 'nama' => 'Bu Yanti',
                'whatsapp' => '081233344455', 'jumlah_peserta' => 2,
                'paket' => ['id' => 5, 'nama' => 'Open Trip Uji', 'titik_jemput' => []],
            ]], 201);
        }

        return Http::response(['data' => [
            'status_pendaftaran' => ['baru' => 'Baru'],
            'doku' => ['aktif' => false, 'metode' => []],
            'pembayaran' => [],
            'paket_wisata' => [
                ['id' => 5, 'nama' => 'Open Trip Uji', 'kategori' => 'open_trip',
                    'tanggal_berangkat' => now()->addDays(30)->toDateString()],
            ],
        ]]);
    });
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
    cache()->flush();
});

/* ======================= SARINGAN & TAB ======================= */

test('saringan rencana benar-benar dikirim ke Orcha', function () {
    /*
     | Cacat nyata, dibuktikan dengan memanggil API lokal yang berisi 78 baris:
     | `?rencana=< 3 bulan` mengembalikan KETUJUH PULUH DELAPAN baris — sama
     | persis dengan tanpa saringan. Parameternya tidak pernah dibaca Orcha,
     | jadi pemilih "Rencana trip" di layar ini memang tidak melakukan apa pun.
     | Sisi Orcha sudah diperbaiki; penjaga ini memastikan sisi lemon memang
     | mengirimkannya, bukan cuma menyimpannya di properti.
     */
    tlPalsukan();

    Livewire::actingAs(tlAdmin())->test(OrchaFyjList::class)
        ->set('filterRencana', '< 3 bulan');

    Http::assertSent(fn ($r) => str_contains(urldecode($r->url()), 'rencana=< 3 bulan'));
});

test('saringan tipe dan rentang tanggal ikut terkirim', function () {
    // Satu pameran = satu rentang tanggal. Tanpa rentangnya, angka "berapa
    // prospek dari pameran kemarin" tidak bisa dijawab sama sekali — dan
    // itulah satu-satunya angka yang menilai apakah boothnya layak diulang.
    tlPalsukan();

    Livewire::actingAs(tlAdmin())->test(OrchaFyjList::class)
        ->set('filterTipe', 'The Taste Hunter')
        ->set('dari', '2026-12-01')
        ->set('sampai', '2026-12-03');

    Http::assertSent(fn ($r) => str_contains(urldecode($r->url()), 'tipe=The Taste Hunter'));
    Http::assertSent(fn ($r) => str_contains($r->url(), 'dari=2026-12-01')
        && str_contains($r->url(), 'sampai=2026-12-03'));
});

test('tipe pelancong yang ditawarkan memang empat tipe yang dipakai kuisnya', function () {
    /*
     | Nyaris lolos: daftar ini sempat diisi dua nama karangan — "The Dreamer"
     | dan "The Culture Seeker" — yang kedengaran masuk akal dan tidak ada di
     | data mana pun. Saringan berisi tipe yang tidak pernah ada selalu
     | mengembalikan nol baris, dan nol baris terbaca sebagai "tidak ada
     | pesertanya", bukan sebagai "pilihannya salah".
     */
    expect(OrchaFyjList::TIPE_PELANCONG)->toBe([
        'The Explorer', 'The Taste Hunter', 'The Memory Keeper', 'The Team Captain',
    ]);
});

test('tab belum dihubungi dan jadi pesanan menyaring, dan menyala dari saringannya', function () {
    tlPalsukan();

    $layar = Livewire::actingAs(tlAdmin())->test(OrchaFyjList::class);

    $layar->call('setTab', 'belum');
    expect($layar->instance()->belumSaja)->toBeTrue();
    expect($layar->instance()->tabAktif())->toBe('belum');
    Http::assertSent(fn ($r) => str_contains($r->url(), 'belum_dihubungi=1'));

    $layar->call('setTab', 'pesanan');
    expect($layar->instance()->belumSaja)->toBeFalse();
    expect($layar->instance()->pesananSaja)->toBeTrue();
    expect($layar->instance()->tabAktif())->toBe('pesanan');
    Http::assertSent(fn ($r) => str_contains($r->url(), 'jadi_pesanan=1'));

    $layar->call('setTab', 'semua');
    expect($layar->instance()->tabAktif())->toBe('semua');
});

test('unduhan CSV memakai saringan yang sama dengan daftarnya', function () {
    /*
     | Dulu saringan dirakit dua kali — sekali untuk render, sekali untuk CSV —
     | dan keduanya SUDAH bercabang: tipe dan rentang tanggal tidak ikut. Tidak
     | ada galat; berkas yang terunduh cuma berisi peserta pameran lain
     | daripada yang sedang dilihat orang yang menekan tombolnya.
     */
    tlPalsukan();

    $layar = Livewire::actingAs(tlAdmin())->test(OrchaFyjList::class)
        ->set('filterTipe', 'The Explorer')
        ->set('dari', '2026-12-01');

    ob_start();
    $layar->instance()->unduhCsv()->sendContent();
    ob_get_clean();

    Http::assertSent(fn ($r) => str_contains(urldecode($r->url()), 'tipe=The Explorer')
        && str_contains($r->url(), 'dari=2026-12-01')
        && str_contains($r->url(), 'per_halaman=200'));
});

test('CSV membawa kolom tindak lanjut, bukan hanya data kuisnya', function () {
    // Berkas ini dipakai MEMBAGI daftar telepon ke beberapa orang. Tanpa kolom
    // "sudah dihubungi", pembagiannya dimulai dari nol tiap kali.
    tlPalsukan(tlPeserta([
        'dihubungi_pada' => '2026-12-30T03:00:00+00:00',
        'dihubungi_oleh' => 'Rina Puspitasari',
        'catatan' => 'Minta ditelepon lagi lewat tanggal 10',
        'pesanan_kode' => 'OT-2601-AAA111',
    ]));

    ob_start();
    Livewire::actingAs(tlAdmin())->test(OrchaFyjList::class)->instance()->unduhCsv()->sendContent();
    $csv = ob_get_clean();

    expect($csv)->toContain('Sudah dihubungi')
        ->toContain('Dihubungi oleh')
        ->toContain('Catatan')
        ->toContain('Voucher dipakai')
        ->toContain('Jadi pesanan')
        ->toContain('Rina Puspitasari')
        ->toContain('OT-2601-AAA111');
});

/* ======================= TINDAK LANJUT ======================= */

test('menandai sudah dihubungi memanggil Orcha dengan POST', function () {
    tlPalsukan();

    Livewire::actingAs(tlAdmin())->test(OrchaFyjList::class)
        ->call('tandaiDihubungi', 'ORCHA-TL0007');

    Http::assertSent(fn ($r) => $r->method() === 'POST'
        && str_contains($r->url(), '/find-your-journey/peserta/ORCHA-TL0007/dihubungi')
        && $r['nyala'] === true);
});

test('melepas tanda dihubungi mengirim nyala=false, bukan memanggil jalur lain', function () {
    tlPalsukan();

    Livewire::actingAs(tlAdmin())->test(OrchaFyjList::class)
        ->call('tandaiDihubungi', 'ORCHA-TL0007', false);

    Http::assertSent(fn ($r) => $r->method() === 'POST'
        && str_contains($r->url(), '/dihubungi')
        && $r['nyala'] === false);
});

test('menyimpan catatan mengirim teks yang diketik, bukan teks kosong', function () {
    /*
     | CACAT YANG SUDAH PERNAH LOLOS DI DAFTAR TUNGGU, dan bentuknya persis
     | sama: tutupCatatan() mengosongkan $catatTeks, jadi membaca properti itu
     | SESUDAH panelnya ditutup mengirimkan catatan kosong. Tiap penyimpanan
     | menghapus apa yang baru saja diketik, tanpa satu pun galat di layar.
     */
    tlPalsukan();

    Livewire::actingAs(tlAdmin())->test(OrchaFyjList::class)
        ->call('bukaCatatan', 'ORCHA-TL0007')
        ->set('catatTeks', 'Anggarannya 2 juta per orang')
        ->call('simpanCatatan');

    Http::assertSent(fn ($r) => str_contains($r->url(), '/find-your-journey/peserta/ORCHA-TL0007/catatan')
        && $r['catatan'] === 'Anggarannya 2 juta per orang');
});

test('panel catatan tertutup sesudah disimpan', function () {
    tlPalsukan();

    $layar = Livewire::actingAs(tlAdmin())->test(OrchaFyjList::class)
        ->call('bukaCatatan', 'ORCHA-TL0007')
        ->set('catatTeks', 'Sudah fix 32 orang')
        ->call('simpanCatatan');

    expect($layar->instance()->catatVoucher)->toBeNull();
    expect($layar->instance()->catatTeks)->toBe('');
});

test('catatan lebih dari 2000 huruf ditolak sebelum dikirim', function () {
    // Bukan soal rapi: Orcha menyimpannya di kolom text dan lemon tidak boleh
    // mengirimkan sesuatu yang pasti ditolak lalu melaporkannya sebagai
    // "Orcha tidak terjangkau" — kalimat yang membuat orang mengulang tiga kali.
    tlPalsukan();

    Livewire::actingAs(tlAdmin())->test(OrchaFyjList::class)
        ->call('bukaCatatan', 'ORCHA-TL0007')
        ->set('catatTeks', str_repeat('a', 2001))
        ->call('simpanCatatan')
        ->assertHasErrors('catatTeks');

    Http::assertNotSent(fn ($r) => str_contains($r->url(), '/catatan'));
});

test('layar rinci bisa menandai dan mencatat untuk vouchernya sendiri', function () {
    tlPalsukan();

    $layar = Livewire::actingAs(tlAdmin())
        ->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-TL0007']);

    $layar->call('tandaiDihubungi');
    Http::assertSent(fn ($r) => str_contains($r->url(), '/peserta/ORCHA-TL0007/dihubungi'));

    $layar->call('bukaCatatan')->set('catatTeks', 'Kirim itinerary')->call('simpanCatatan');
    Http::assertSent(fn ($r) => str_contains($r->url(), '/peserta/ORCHA-TL0007/catatan')
        && $r['catatan'] === 'Kirim itinerary');
});

/* ======================= SERAH TERIMA KE PENDAFTARAN ======================= */

test('daftarkan dari layar rinci menitipkan isian lalu mengalihkan', function () {
    tlPalsukan();

    $layar = Livewire::actingAs(tlAdmin())
        ->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-TL0007']);

    $layar->call('daftarkanOrang')
        ->assertRedirect(route('admin.orcha.pendaftaran.daftarkan', ['fyj' => 'ORCHA-TL0007']));

    $titipan = cache()->get(OrchaFyjList::kunciSerahTerima('ORCHA-TL0007'));

    expect($titipan['nama'])->toBe('Bu Yanti');
    expect($titipan['whatsapp'])->toBe('081233344455');
    expect($titipan['voucher_fyj'])->toBe('ORCHA-TL0007');
});

test('voucher yang sudah hangus TIDAK ikut dititipkan', function () {
    /*
     | Borang yang terbuka dengan kode hangus memajang potongan di layar, lalu
     | potongan itu hilang saat disimpan — sesudah angkanya dibacakan ke
     | pelanggan lewat telepon. Selisih yang muncul setelah janji diucapkan
     | harus ditanggung salah satu pihak.
     */
    tlPalsukan(tlPeserta([
        'voucher_berlaku' => false,
        'voucher_sebab' => 'Sudah dipakai di OT-2601-AAA111',
        'voucher_dipakai_pada' => '2026-12-20T03:00:00+00:00',
    ]));

    Livewire::actingAs(tlAdmin())
        ->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-TL0007'])
        ->call('daftarkanOrang');

    expect(cache()->get(OrchaFyjList::kunciSerahTerima('ORCHA-TL0007'))['voucher_fyj'])->toBe('');
});

test('titipan dikunci per admin, supaya dua orang tidak saling menimpa', function () {
    $a = tlAdmin();
    $b = tlAdmin();

    $this->actingAs($a);
    $kunciA = OrchaFyjList::kunciSerahTerima('ORCHA-TL0007');

    $this->actingAs($b);
    $kunciB = OrchaFyjList::kunciSerahTerima('ORCHA-TL0007');

    expect($kunciA)->not->toBe($kunciB);
});

test('borang pendaftaran terisi dari titipan, dan titipannya habis sekali pakai', function () {
    /*
     | Sekali pakai, sama seperti jalur daftar tunggu: admin yang membuka layar
     | ini lagi DARI MENU — untuk rombongan yang sama sekali lain — tidak boleh
     | mendapati nama orang tadi sudah terisi, lalu menimpanya satu per satu
     | tanpa menyadari ada baris yang tertinggal di bawah.
     */
    tlFakeDaftarkan();

    $admin = tlAdmin();
    $this->actingAs($admin);

    cache()->put(OrchaFyjList::kunciSerahTerima('ORCHA-TL0007'), [
        'nama' => 'Bu Yanti',
        'whatsapp' => '081233344455',
        'email' => 'yanti@contoh.test',
        'voucher_fyj' => 'ORCHA-TL0007',
    ], now()->addMinutes(15));

    /*
     | withQueryParams, BUKAN parameter mount.
     |
     | `fyj` adalah properti ber-#[Url], bukan argumen mount() — memberikannya
     | sebagai parameter kedua test() tidak menyetel apa pun dan juga tidak
     | melempar galat. Ujinya lalu merah dengan "'' bukan 'ORCHA-TL0007'",
     | seolah pengisiannya yang rusak, padahal alamatnya yang tidak pernah
     | sampai.
     */
    $layar = Livewire::withQueryParams(['fyj' => 'ORCHA-TL0007'])
        ->actingAs($admin)
        ->test(OrchaDaftarkanRombongan::class);

    expect($layar->instance()->nama)->toBe('Bu Yanti');
    expect($layar->instance()->whatsapp)->toBe('081233344455');
    expect($layar->instance()->voucherFyj)->toBe('ORCHA-TL0007');
    expect($layar->instance()->dariFyjNama)->toBe('Bu Yanti');

    expect(cache()->has(OrchaFyjList::kunciSerahTerima('ORCHA-TL0007')))->toBeFalse();
});

test('titipan yang sudah hangus tetap membawa kode vouchernya dari alamat', function () {
    /*
     | Titipannya berumur 15 menit. Sesudah itu nama dan nomornya memang harus
     | diketik — tapi KODE vouchernya ada di alamat, bukan di simpanan, dan
     | justru kode itulah satu-satunya bagian yang tidak bisa diketik ulang
     | dengan benar dari ingatan.
     */
    tlFakeDaftarkan();

    $layar = Livewire::withQueryParams(['fyj' => 'ORCHA-TL0007'])
        ->actingAs(tlAdmin())
        ->test(OrchaDaftarkanRombongan::class);

    expect($layar->instance()->voucherFyj)->toBe('ORCHA-TL0007');
    expect($layar->instance()->nama)->toBe('');
});

test('voucher ikut terkirim saat rombongannya disimpan', function () {
    tlFakeDaftarkan();

    $layar = Livewire::actingAs(tlAdmin())->test(OrchaDaftarkanRombongan::class);

    $layar->set('paketId', '5')
        ->set('nama', 'Bu Yanti')
        ->set('whatsapp', '081233344455')
        ->set('jumlahPeserta', 2)
        ->set('hargaJual', '1.000.000')
        ->set('voucherFyj', 'ORCHA-TL0007')
        ->call('simpan');

    Http::assertSent(fn ($r) => $r->method() === 'POST'
        && str_contains($r->url(), '/pendaftaran')
        && ($r['voucher_fyj'] ?? null) === 'ORCHA-TL0007');
});

test('perkiraan tagihan ikut membawa vouchernya', function () {
    /*
     | Kalau potongannya hanya dihitung saat MENYIMPAN, angka yang dibaca admin
     | di layar berbeda dari tagihan yang tersimpan sesudahnya — dan angka itu
     | yang baru saja disebutkannya ke pelanggan lewat telepon.
     */
    tlFakeDaftarkan();

    Livewire::actingAs(tlAdmin())->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->set('jumlahPeserta', 2)
        ->set('voucherFyj', 'ORCHA-TL0007');

    Http::assertSent(fn ($r) => str_contains($r->url(), 'perkiraan')
        && str_contains($r->url(), 'voucher_fyj=ORCHA-TL0007'));
});

/* ======================= PITA NOMINAL VOUCHER ======================= */

test('pita peringatan muncul saat voucher aktif tapi potongannya masih nol', function () {
    /*
     | Keadaan yang paling mudah lolos dari semua orang: mesin vouchernya
     | lengkap — kodenya terbit, tercatat, sekali pakai, ada masa berlakunya —
     | tetapi nominal potongannya dimulai dari NOL, karena berapa rupiahnya
     | keputusan pemilik, bukan keputusan kode. Tanpa pita ini tidak ada satu
     | pun tempat yang mengatakannya, dan staf menyebut "ada potongan untuk
     | Bapak" atas tagihan yang tidak berkurang serupiah pun.
     */
    tlPalsukan(meta: ['voucher_aktif' => true, 'voucher_potongan' => 0]);

    Livewire::actingAs(tlAdmin())->test(OrchaFyjList::class)
        ->assertSee('nominal potongannya masih Rp 0', false)
        ->assertSee('ORCHA_VOUCHER_FYJ_POTONGAN');
});

test('pita peringatan hilang begitu nominalnya disetel', function () {
    tlPalsukan(meta: ['voucher_aktif' => true, 'voucher_potongan' => 150000, 'voucher_dipakai' => 9]);

    Livewire::actingAs(tlAdmin())->test(OrchaFyjList::class)
        ->assertDontSee('nominal potongannya masih Rp 0', false)
        ->assertSee('9 voucher sudah');
});

test('vouchernya dimatikan: tidak ada pita apa pun', function () {
    tlPalsukan(meta: ['voucher_aktif' => false, 'voucher_potongan' => 0]);

    Livewire::actingAs(tlAdmin())->test(OrchaFyjList::class)
        ->assertDontSee('nominal potongannya masih Rp 0', false)
        ->assertDontSee('voucher sudah ditukar');
});

/* ======================= KEAMANAN ======================= */

test('tanpa izin akses_orcha, tindak lanjut tidak bisa dipanggil sama sekali', function () {
    /*
     | Dialog dan tombol BUKAN pengamannya: muatan Livewire bisa dikirim tanpa
     | pernah melewati satu pun tombol. Jadi ujinya memanggil aksinya langsung.
     */
    $role = Role::create(['name' => 'uji-tl-tanpa-'.uniqid(), 'description' => 'uji']);
    $user = User::factory()->create(['role_id' => $role->id]);
    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Staf', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta',
    ]);

    tlPalsukan();

    /*
     | Lewat RUTE, bukan Livewire::test: pemeriksaan wewenangnya ada di
     | middleware rutenya, dan Livewire::test memanggil komponennya langsung
     | tanpa melewatinya. Uji yang memakai Livewire::test di sini selalu hijau
     | 200 dan tidak pernah membuktikan apa pun.
     */
    $this->actingAs($user->fresh())
        ->get(route('admin.orcha.find-your-journey'))
        ->assertForbidden();

    $this->actingAs($user->fresh())
        ->get(route('admin.orcha.find-your-journey.detail', 'ORCHA-TL0007'))
        ->assertForbidden();
});

/* ======================= JENDELA CATATAN ======================= */

test('catatan ditulis di jendela, bukan di baris yang menumpang di tabel', function () {
    /*
     | Permintaan pemilik proyek: "di buat dengan popup modal saja".
     |
     | Yang dijaga bukan seleranya, melainkan apa yang ikut berubah. Bentuk
     | lama satu <tr class="fyj-baris-catat"> berisi <td colspan="7"> — dan
     | colspan itulah yang dulu menggeser seluruh tabel saat sebuah kolom
     | ditambah. Kalau suatu saat ada yang mengembalikannya "supaya catatan
     | terbaca di samping barisnya", persoalan itu kembali bersamanya.
     */
    tlPalsukan();

    $html = Livewire::actingAs(tlAdmin())->test(OrchaFyjList::class)
        ->call('bukaCatatan', 'ORCHA-TL0007', 'Sudah dikabari', 'Pak Bambang')
        ->html();

    expect($html)->toContain('ts-modal-card')
        ->toContain('role="dialog"')
        ->not->toContain('fyj-baris-catat');

    // Judulnya menyebut ORANGNYA, bukan "Catatan" saja: jendelanya menutupi
    // barisnya, jadi nama itu satu-satunya yang tersisa untuk memastikan
    // catatannya ditulis untuk orang yang benar.
    expect($html)->toContain('Catatan untuk Pak Bambang');
});

test('jendela catatan lahir DI LUAR kartu, bukan di dalamnya', function () {
    /*
     | Jebakan yang sudah menggigit di layar Titipan Saldo: .dsb-kartu
     | ber-overflow hidden, jadi jendela yang lahir di dalamnya ikut terpotong
     | begitu ada leluhur yang membuat blok penampung. Gejalanya jendela yang
     | "separuh hilang" dan tombol simpannya tidak bisa diklik sama sekali.
     |
     | Diperiksa di SUMBERNYA dengan pemotong <div> berimbang: tempat duduk
     | sebuah elemen tidak tergambar di HTML hasil render dengan cara yang
     | bisa ditanyakan lebih sederhana daripada ini.
     */
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/find-your-journey/index.blade.php'));

    $akar = strpos($isi, '<div class="dsb fyj-daftar">');
    expect($akar)->not->toBeFalse('pembungkus .dsb fyj-daftar tidak ketemu');

    // Tutup berimbang milik pembungkus itu.
    $dalam = 0;
    $tutup = null;

    for ($i = $akar; $i < strlen($isi); $i++) {
        if (substr($isi, $i, 4) === '<div') {
            $dalam++;
        } elseif (substr($isi, $i, 6) === '</div>') {
            $dalam--;

            if ($dalam === 0) {
                $tutup = $i;

                break;
            }
        }
    }

    expect($tutup)->not->toBeNull('penutup pembungkus tidak ketemu');

    $jendela = strpos($isi, '<div class="ts-modal-back"');
    expect($jendela)->not->toBeFalse('blok jendela tidak ketemu');
    expect($jendela)->toBeGreaterThan($tutup,
        'jendela catatan ada DI DALAM .dsb fyj-daftar — ia akan terpotong oleh overflow kartunya');
});

test('nama di jendela ikut bersih saat jendelanya ditutup', function () {
    /*
     | Kalau namanya tertinggal, jendela berikutnya yang dibuka dari baris
     | yang belum sempat mengirim namanya akan menyebut nama orang SEBELUMNYA
     | — dan yang membacanya menulis catatan untuk orang yang salah sambil
     | yakin sudah memeriksa. Sebangun dengan cacat $catatTeks yang sudah
     | pernah lolos di Daftar Tunggu.
     */
    tlPalsukan();

    $layar = Livewire::actingAs(tlAdmin())->test(OrchaFyjList::class)
        ->call('bukaCatatan', 'ORCHA-TL0007', 'isi', 'Pak Bambang');

    expect($layar->get('catatNama'))->toBe('Pak Bambang');

    $layar->call('tutupCatatan');

    expect($layar->get('catatNama'))->toBe('');
    expect($layar->get('catatVoucher'))->toBeNull();
});
