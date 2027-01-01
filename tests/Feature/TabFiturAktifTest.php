<?php

/*
 | Penanda "Anda di sini" pada bilah tab Orcha.
 |
 | Lahir dari cacat yang dilaporkan pemilik proyek: menekan "Catat titipan"
 | membuat seluruh tab padam. Sebabnya sama sekali bukan tombol itu — bilah
 | ini menentukan tab aktifnya dengan request()->routeIs(), yang benar pada
 | pemuatan halaman dan HANYA itu. Setiap aksi Livewire menggambar ulang
 | bilahnya di dalam POST ke /livewire/update, dan di sana routeIs() palsu
 | untuk semua tab sekaligus.
 |
 | DIUJI LEWAT ENDPOINT SUNGGUHAN, dan itu bukan kerumitan yang dicari-cari:
 | Livewire::test() memasang komponennya di URI sintetis
 | (/livewire-unit-test-endpoint/xxxx), jadi jalur halaman di dalam
 | snapshot-nya tidak pernah jalur rute yang sebenarnya. Uji yang memakainya
 | melaporkan "tidak ada tab menyala" baik sebelum maupun sesudah perbaikan —
 | hijau yang tidak membuktikan apa pun. Yang di bawah ini mengambil snapshot
 | dari halaman yang BENAR-BENAR dibuka, lalu mengirimkannya seperti peramban.
 */

use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;

function tfaAdmin(): User
{
    $role = Role::create(['name' => 'uji-tabaktif-'.uniqid(), 'description' => 'uji']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

/**
 * Buka halamannya sungguhan, lalu jalankan satu aksi Livewire di atasnya
 * persis seperti peramban: snapshot yang sama, endpoint yang sama.
 *
 * @return array{0: string, 1: string} [html pemuatan pertama, html sesudah aksi]
 */
function tfaAksi(User $admin, string $rute, string $kelas, array $panggil, array $ubah = []): array
{
    $halaman = test()->actingAs($admin)->get(route($rute))->assertOk()->getContent();

    /*
     | Snapshot KOMPONEN HALAMANNYA, dipilih lewat namanya.
     |
     | Mengambil wire:snapshot yang pertama saja tidak cukup: yang pertama di
     | dokumen adalah bilah samping (layout.sidebar), dan mengirim panggilan
     | halaman ke sana menghasilkan 500 "Method [bukaTambah] does not exist on
     | component [layout.sidebar]" — kegagalan yang nyaring, tetapi di uji lain
     | bentuk salah-pilih seperti ini bisa saja menghasilkan balasan 200 yang
     | diperiksa dengan tenang dan salah.
     */
    $nama = app(\Livewire\Mechanisms\ComponentRegistry::class)->getName($kelas);

    preg_match_all('/wire:snapshot="([^"]*)"/', $halaman, $semua);

    $snapshot = null;

    foreach ($semua[1] as $satu) {
        $isi = html_entity_decode($satu, ENT_QUOTES);

        if (data_get(json_decode($isi, true), 'memo.name') === $nama) {
            $snapshot = $isi;
            break;
        }
    }

    expect($snapshot)->not->toBeNull('snapshot komponen '.$nama.' tidak ketemu di halaman');

    $balasan = test()->actingAs($admin)
        ->withHeaders(['X-Livewire' => 'true'])
        ->postJson('/livewire/update', [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => $ubah,
                'calls' => $panggil,
            ]],
        ])->assertOk();

    return [$halaman, $balasan->json('components.0.effects.html') ?? ''];
}

test('tab tetap menyala sesudah aksi Livewire di layar Titipan Saldo', function () {
    Http::fake(['*' => Http::response(['data' => [], 'meta' => []], 200)]);

    [$awal, $sesudah] = tfaAksi(tfaAdmin(), 'admin.orcha.saldo',
        \App\Livewire\Pages\Admin\Orcha\Saldo\OrchaSaldoList::class, [
            ['method' => 'bukaTambah', 'params' => [], 'path' => ''],
        ]);

    // Pemuatan pertama: tepat satu tab menyala.
    expect(substr_count($awal, 'ft-tab-butir is-aktif'))->toBe(1);

    // Dan sesudah menekan "Catat titipan" — tetap satu, bukan nol.
    expect(substr_count($sesudah, 'ft-tab-butir is-aktif'))->toBe(
        1,
        'tab padam sesudah aksi Livewire — penanda "Anda di sini" hilang tanpa berpindah ke mana-mana'
    );

    // Dan yang menyala memang Titipan Saldo, bukan tab sebelahnya. 900
    // karakter, bukan 400: di antara kelas dan labelnya ada atribut gaya,
    // aria-current, dan judul tempel — 400 berhenti sebelum labelnya.
    $potong = substr($sesudah, strpos($sesudah, 'ft-tab-butir is-aktif'));
    expect(substr($potong, 0, 900))->toContain('Titipan Saldo');

    // aria-current ikut pindah, bukan cuma warnanya: pembaca layar membaca
    // itu, bukan kelas CSS-nya.
    expect(substr($potong, 0, 900))->toContain('aria-current="page"');
});

test('tab tetap menyala sesudah mengetik di kotak cari', function () {
    /*
     | Bukan tombolnya yang salah. Kalau penjaga di atas satu-satunya,
     | perbaikan yang cuma menambal tombol "Catat titipan" akan lolos.
     */
    Http::fake(['*' => Http::response(['data' => [], 'meta' => []], 200)]);

    // Mengetik itu UPDATES, bukan calls: $set bukan metode yang ada di
    // lapisan HTTP, dan mengirimkannya sebagai panggilan menghasilkan 500.
    [, $sesudah] = tfaAksi(tfaAdmin(), 'admin.orcha.saldo',
        \App\Livewire\Pages\Admin\Orcha\Saldo\OrchaSaldoList::class, [], ['cari' => 'eva']);

    expect(substr_count($sesudah, 'ft-tab-butir is-aktif'))->toBe(1);
});

test('tab tetap menyala sesudah aksi Livewire di layar Pembatalan', function () {
    /*
     | Bilahnya dipakai bersama tiga menu. Memperbaikinya di satu layar saja
     | meninggalkan saudaranya tetap padam — dan tidak ada galat apa pun yang
     | menandainya.
     */
    Http::fake(['*' => Http::response(['data' => [], 'meta' => []], 200)]);

    [, $sesudah] = tfaAksi(tfaAdmin(), 'admin.orcha.pembatalan',
        \App\Livewire\Pages\Admin\Orcha\Pembatalan\OrchaPembatalanList::class, [], ['cari' => 'eva']);

    expect(substr_count($sesudah, 'ft-tab-butir is-aktif'))->toBe(1);

    $potong = substr($sesudah, strpos($sesudah, 'ft-tab-butir is-aktif'));
    expect(substr($potong, 0, 900))->toContain('Pembatalan');
});

test('halaman anak menyalakan tab induknya, dan jalur bertanda hubung TIDAK', function () {
    /*
     | Aturan awalan, diuji sendiri — karena belum ada layar yang memakainya.
     |
     | Hari ini tidak satu pun halaman detail membawa bilah tab, jadi cabang
     | "halaman anak" tidak pernah dijalankan oleh uji mana pun. Mutasi
     | membuktikannya: mencabut pencocokan awalan membuat SEMUA penjaga lain
     | tetap hijau. Perilaku yang tidak ada ujinya akan "dirapikan" hilang
     | oleh orang berikutnya, lalu muncul kembali sebagai bilah tanpa tab
     | menyala begitu ada detail yang membawanya.
     |
     | Dan pasangannya sama pentingnya: /admin/orcha/pendaftaran-manifes
     | TIDAK boleh menyalakan tab Pendaftaran. Tanpa "/" di belakang awalan,
     | tiap jalur bertanda hubung yang kebetulan sepadan ikut menyala.
     */
    $gambar = function (string $jalur): string {
        \Illuminate\Support\Facades\Route::get($jalur, fn () => view(
            'livewire.pages.admin.orcha.partials.tab-fitur',
            [
                'tfJudul' => 'Uji',
                'tfKet' => 'Uji',
                'tfTab' => [],
                'tfButir' => [
                    ['admin.orcha.saldo', 'bi-wallet2', 'Titipan Saldo', '#0891b2'],
                    ['admin.orcha.pendaftaran', 'bi-people', 'Pendaftaran Trip', '#7c3aed'],
                ],
            ]
        ))->middleware('web');

        return test()->actingAs(tfaAdmin())->get($jalur)->assertOk()->getContent();
    };

    /*
     | Jalur anaknya di bawah Titipan Saldo, dan itu bukan pilihan sembarang:
     | /admin/orcha/pembatalan/99 sudah ditangkap rute detail yang terdaftar
     | lebih dulu, jadi yang tergambar halaman detail — yang memang tidak
     | membawa bilah tab — dan penjaganya merah karena alasan yang salah.
     | Titipan Saldo belum punya halaman anak sama sekali.
     */
    $anak = $gambar('/admin/orcha/titipan-saldo/anak-uji');
    expect(substr_count($anak, 'ft-tab-butir is-aktif'))->toBe(1);
    expect(substr(
        $anak,
        strpos($anak, 'ft-tab-butir is-aktif'),
        900
    ))->toContain('Titipan Saldo');

    // Jalur bertanda hubung: tidak satu pun menyala. Ini rute unduhan —
    // kalau ia ikut menyalakan tab, penandanya berbohong.
    $unduhan = $gambar('/admin/orcha/pendaftaran-manifes');
    expect(substr_count($unduhan, 'ft-tab-butir is-aktif'))->toBe(0);
});

test('dua tab yang jalurnya berawalan sama: hanya yang terpanjang menyala', function () {
    /*
     | Cacat nyata, ditemukan saat Layanan & Armada dilebur (2 Jan 2027).
     |
     | /admin/orcha/rab adalah AWALAN dari /admin/orcha/rab/tunggakan. Aturan
     | awalan yang menyalakan tab induk pada halaman anak — yang memang
     | diinginkan dan dijaga oleh penjaga di atas — membuat KEDUA tab menyala
     | begitu Tunggakan Rekap dibuka: satu karena jalurnya persis, satu karena
     | jalurnya awalan.
     |
     | Gejalanya bukan galat. Bilahnya tergambar dengan dua kartu bertanda
     | aktif, dan penandanya berhenti menjawab "saya sedang di mana".
     |
     | Yang memperbaikinya: pencocokan TERPANJANG yang menang. Jalur persis
     | selalu lebih panjang daripada awalan mana pun yang cocok, jadi satu
     | aturan menyelesaikan keduanya sekaligus — tanpa membuang cabang
     | halaman anak.
     */
    $isi = test()->actingAs(tfaAdmin())
        ->get(route('admin.orcha.rab.tunggakan'))
        ->assertOk()
        ->getContent();

    expect(substr_count($isi, 'ft-tab-butir is-aktif'))->toBe(1);

    $potong = substr($isi, strpos($isi, 'ft-tab-butir is-aktif'), 900);
    expect($potong)->toContain('Tunggakan Rekap');

    // Dan pasangannya: di RAB sendiri, yang menyala RAB — bukan Tunggakan,
    // yang jalurnya bukan awalan dari jalur RAB.
    $induk = test()->actingAs(tfaAdmin())
        ->get(route('admin.orcha.rab'))
        ->assertOk()
        ->getContent();

    expect(substr_count($induk, 'ft-tab-butir is-aktif'))->toBe(1);
    expect(substr($induk, strpos($induk, 'ft-tab-butir is-aktif'), 900))->toContain('RAB');
});
