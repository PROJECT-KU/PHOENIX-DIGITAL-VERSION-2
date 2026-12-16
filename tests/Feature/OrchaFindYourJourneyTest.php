<?php

use App\Livewire\Pages\Admin\Orcha\FindYourJourney\OrchaFyjList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Layar peserta "Find Your Journey" di lemon.
 *
 * Datanya tidak ada di basis data lemon — dibaca dari API Orcha, jadi yang
 * diuji di sini perilakunya terhadap balasan API, bukan isi tabel.
 */
function adminFyj(array $izin = ['akses_orcha']): User
{
    $role = Role::create(['name' => 'uji-fyj-'.uniqid(), 'description' => 'uji']);

    foreach ($izin as $nama) {
        $permission = Permission::firstOrCreate(
            ['name' => $nama],
            ['display_name' => $nama, 'group' => 'orcha', 'description' => 'uji']
        );
        $role->permissions()->attach($permission->id);
    }

    $user = User::factory()->create(['role_id' => $role->id]);

    /*
     | EmployeeDetail WAJIB ada: middleware lemon mengalihkan pengguna yang
     | datanya belum lengkap ke /admin/profile, dan ujinya lalu merah dengan
     | 302 yang sama sekali tidak menyebut sebabnya.
     */
    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

function pesertaFyj(int $n, int $mulai = 1): array
{
    return collect(range($mulai, $mulai + $n - 1))->map(fn ($i) => [
        'id' => $i,
        'voucher' => 'ORCHA-UJI'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
        'nama' => 'Peserta '.$i,
        'wa' => '08120000'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
        'email' => 'peserta'.$i.'@contoh.test',
        'instansi' => 'PT Contoh',
        'jabatan' => 'Staf',
        'minat' => ['Open trip'],
        'minat_teks' => 'Open trip',
        'rencana' => '< 3 bulan',
        'gathering' => 'Ya, sedang direncanakan',
        'tipe' => 'The Explorer',
        'jawaban' => 'EEEEE',
        'wilayah' => 'Labuan Bajo & Komodo',
        'tempat' => 'Pulau Padar',
        'diisi_pada' => '2026-12-02T07:00:00+00:00',
        'dibuat_pada' => '2026-12-02T07:00:00+00:00',
    ])->all();
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
});

test('daftar peserta dan angka ringkasannya tampil', function () {
    Http::fake(['*' => Http::response([
        'data' => pesertaFyj(2),
        'meta' => ['halaman' => 1, 'per_halaman' => 10, 'total' => 2, 'halaman_terakhir' => 1,
            'total_peserta' => 2, 'prospek_gathering' => 2, 'trip_dekat' => 2],
    ])]);

    Livewire::actingAs(adminFyj())->test(OrchaFyjList::class)
        ->assertSee('Peserta 1')
        ->assertSee('ORCHA-UJI001')
        ->assertSee('The Explorer')
        // Angka ringkasan — yang paling dicari staf sesudah pameran.
        ->assertSee('Prospek gathering kantor');
});

test('layar tetap terbuka saat Orcha tidak terjangkau', function () {
    Http::fake(['*' => Http::response([], 500)]);

    /*
     | Layar yang ikut mati saat API-nya mati membuat admin mengira lemon yang
     | rusak. Yang benar: halamannya tetap terbuka dan menyebutkan bahwa
     | datanya yang tidak bisa diambil.
     */
    Livewire::actingAs(adminFyj())->test(OrchaFyjList::class)
        ->assertOk()
        ->assertSee('Find Your Journey');
});

test('keadaan kosong membedakan belum ada data dari saringan yang tidak cocok', function () {
    Http::fake(['*' => Http::response([
        'data' => [],
        'meta' => ['halaman' => 1, 'per_halaman' => 10, 'total' => 0, 'halaman_terakhir' => 1],
    ])]);

    $layar = Livewire::actingAs(adminFyj())->test(OrchaFyjList::class);

    // Tanpa saringan: memang belum ada yang mengisi.
    $layar->assertSee('Belum ada yang mengisi');

    /*
     | Dengan saringan: kalimat "belum ada data" menyesatkan — datanya bisa
     | saja ada, hanya tidak cocok. Admin yang membacanya akan berhenti
     | mencari.
     */
    $layar->set('cari', 'tidak ada')->assertSee('cocok dengan saringan');
});

test('bersihkan saringan ikut menghapus saringan rencana', function () {
    Http::fake(['*' => Http::response([
        'data' => [], 'meta' => ['halaman' => 1, 'per_halaman' => 10, 'total' => 0, 'halaman_terakhir' => 1],
    ])]);

    /*
     | Versi trait hanya mengosongkan cari dan filterStatus — ia tidak tahu
     | halaman ini punya saringan ketiga. Tanpa penimpaan, "bersihkan
     | saringan" menyisakan rencana trip tetap aktif: daftarnya tetap
     | terpotong padahal tombolnya sudah ditekan, dan tidak ada apa pun di
     | layar yang memberi tahu mengapa.
     */
    Livewire::actingAs(adminFyj())->test(OrchaFyjList::class)
        ->set('cari', 'budi')
        ->set('filterStatus', 'Mungkin')
        ->set('filterRencana', '< 3 bulan')
        ->call('bersihkanSaringan')
        ->assertSet('cari', '')
        ->assertSet('filterStatus', '')
        ->assertSet('filterRencana', '');
});

test('saringan gathering dan rencana dikirim ke Orcha', function () {
    Http::fake(['*' => Http::response([
        'data' => [], 'meta' => ['halaman' => 1, 'per_halaman' => 10, 'total' => 0, 'halaman_terakhir' => 1],
    ])]);

    Livewire::actingAs(adminFyj())->test(OrchaFyjList::class)
        ->set('filterStatus', 'Ya, sedang direncanakan')
        ->set('filterRencana', '< 3 bulan');

    Http::assertSent(function ($request) {
        // Jalur lengkapnya memuat /api/v1 — fake tanpa itu tidak pernah cocok.
        return str_contains($request->url(), '/find-your-journey/peserta')
            && str_contains(urldecode($request->url()), 'gathering=Ya, sedang direncanakan')
            && str_contains(urldecode($request->url()), 'rencana=< 3 bulan');
    });
});

test('unduhan membawa SELURUH peserta, bukan hanya halaman yang tampil', function () {
    /*
     | Inilah alasan utama data ini dikumpulkan: sesudah pameran daftarnya
     | dibawa ke tim penjualan. Unduhan yang hanya memuat halaman pertama
     | menghasilkan sepuluh baris dan diam-diam meninggalkan sisanya — dan
     | tidak ada yang menyadarinya sampai ada peserta yang tidak pernah
     | dihubungi.
     */
    Http::fake(function ($request) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $q);
        $halaman = (int) ($q['page'] ?? 1);

        // Dua halaman berisi, masing-masing 2 peserta dengan nama berbeda.
        return Http::response([
            'data' => pesertaFyj(2, $halaman * 10),
            'meta' => ['halaman' => $halaman, 'per_halaman' => 200, 'total' => 4, 'halaman_terakhir' => 2],
        ]);
    });

    $layar = Livewire::actingAs(adminFyj())->test(OrchaFyjList::class);

    $berkas = $layar->instance()->unduhCsv();

    ob_start();
    $berkas->sendContent();
    $csv = ob_get_clean();

    // Halaman 1 memberi peserta 10 & 11, halaman 2 memberi 20 & 21.
    expect($csv)->toContain('Peserta 10')
        ->and($csv)->toContain('Peserta 11')
        ->and($csv)->toContain('Peserta 20')
        ->and($csv)->toContain('Peserta 21');

    // Judul kolomnya ikut, kalau tidak berkasnya tidak bisa dibaca orang.
    expect($csv)->toContain('WhatsApp')->and($csv)->toContain('Gathering kantor');

    /*
     | BOM UTF-8 di depan. Tanpa ini Excel di Windows membaca berkas sebagai
     | Latin-1 dan huruf beraksen berubah jadi karakter aneh — staf lalu
     | mengira datanya rusak.
     */
    expect(str_starts_with($csv, "\xEF\xBB\xBF"))->toBeTrue();
});

test('menu Find Your Journey ada di bilah samping Orcha', function () {
    $isi = file_get_contents(resource_path('views/livewire/layout/sidebar.blade.php'));

    expect(str_contains($isi, "'admin.orcha.find-your-journey'"))->toBeTrue();
    expect(str_contains($isi, 'Find Your Journey'))->toBeTrue();
});

test('layar hanya untuk pemegang akses Orcha', function () {
    $role = Role::create(['name' => 'uji-tanpa-orcha-'.uniqid(), 'description' => 'uji']);
    $user = User::factory()->create(['role_id' => $role->id]);
    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Tanpa Akses', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    // Isinya nama, nomor WhatsApp, dan tempat kerja orang.
    $this->actingAs($user->fresh())
        ->get(route('admin.orcha.find-your-journey'))
        ->assertForbidden();
});

test('destinasi hasil kuis ikut ke layar dan ke CSV', function () {
    /*
     | Halaman Find Your Journey tidak lagi berakhir di tempat yang sama untuk
     | semua orang: rutenya disusun dari jawaban kuis, dan di wilayah terakhir
     | peserta memilih satu tempat. Dua keterangan itulah yang paling berguna
     | bagi tim penjualan — tahu seseorang "The Explorer" jauh kurang berguna
     | daripada tahu ia ingin ke Pulau Padar. Kalau kolomnya tidak ikut
     | terbawa, datanya tersimpan di server Orcha tapi tidak pernah terbaca
     | siapa pun, dan itu sama saja dengan tidak dikumpulkan.
     */
    Http::fake(fn () => Http::response([
        'data' => pesertaFyj(1),
        'meta' => ['halaman' => 1, 'per_halaman' => 200, 'total' => 1, 'halaman_terakhir' => 1],
    ]));

    $layar = Livewire::actingAs(adminFyj())->test(OrchaFyjList::class);

    $layar->assertSee('Labuan Bajo & Komodo')
        ->assertSee('Pulau Padar');

    ob_start();
    $layar->instance()->unduhCsv()->sendContent();
    $csv = ob_get_clean();

    expect($csv)->toContain('Wilayah tujuan')
        ->and($csv)->toContain('Tempat pilihan')
        ->and($csv)->toContain('Labuan Bajo & Komodo')
        ->and($csv)->toContain('Pulau Padar');
});

test('peserta lama tanpa destinasi tetap tampil utuh', function () {
    /*
     | Peserta yang mengisi SEBELUM pertanyaan destinasi ada tidak punya kedua
     | kolom itu sama sekali — kuncinya tidak ada di balasan API, bukan sekadar
     | bernilai kosong. Baris seperti ini dulu membuat layar melempar
     | "Undefined array key". Yang benar: barisnya tetap tampil, selnya diberi
     | penanda, dan CSV-nya berisi sel kosong (bukan '-', karena berkas itu
     | dibaca mesin untuk WhatsApp blast).
     */
    $tanpa = pesertaFyj(1);
    unset($tanpa[0]['wilayah'], $tanpa[0]['tempat']);

    Http::fake(fn () => Http::response([
        'data' => $tanpa,
        'meta' => ['halaman' => 1, 'per_halaman' => 200, 'total' => 1, 'halaman_terakhir' => 1],
    ]));

    $layar = Livewire::actingAs(adminFyj())->test(OrchaFyjList::class);

    $layar->assertOk()->assertSee('Peserta 1');

    ob_start();
    $layar->instance()->unduhCsv()->sendContent();
    $csv = ob_get_clean();

    // Judul kolomnya tetap ada supaya jumlah kolom tiap baris tidak bergeser.
    expect($csv)->toContain('Wilayah tujuan')->and($csv)->toContain('Tempat pilihan');
});

test('jumlah kolom kepala tabel sama dengan colspan baris kosong', function () {
    /*
     | Lahir dari cacat nyata: kolom "Destinasi" ditambahkan dan colspan baris
     | "belum ada data" tertinggal di 7. Akibatnya baris itu berhenti di tengah
     | tabel dan menyisakan sel kosong di ujung — terbaca sebagai tabel rusak,
     | bukan sebagai "belum ada data". Penjaga ini menghitung SUMBERNYA supaya
     | penambahan kolom berikutnya gagal di sini, bukan di mata orang.
     */
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/find-your-journey/index.blade.php'));

    $jumlahTh = preg_match_all('/<th[ >]/', $isi);
    expect($jumlahTh)->toBeGreaterThan(5);

    preg_match_all('/colspan="(\d+)"/', $isi, $cocok);
    expect($cocok[1])->not->toBeEmpty();

    foreach ($cocok[1] as $n) {
        expect((int) $n)->toBe($jumlahTh);
    }
});
