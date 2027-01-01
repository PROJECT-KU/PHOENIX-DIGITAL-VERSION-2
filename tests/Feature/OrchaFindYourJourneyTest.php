<?php

use App\Livewire\Pages\Admin\Orcha\FindYourJourney\OrchaFyjDetail;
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
        'rute' => ['Malang & Batu', 'Banyuwangi', 'Lombok & Rinjani', 'Sumba', 'Raja Ampat'],
        'alternatif' => ['Kepulauan Derawan', 'Wakatobi'],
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
    $layar->set('cari', 'tidak ada')
        ->assertSee('Tidak ada yang cocok')
        ->assertDontSee('Belum ada yang mengisi');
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

test('layar Find Your Journey tetap punya pintu sesudah menunya dilebur', function () {
    /*
     | Sejak 27 Des 2026 ia bukan lagi baris menunya sendiri: ia tab ketiga di
     | dalam menu "Calon Pelanggan". Pintunya ada DUA sekarang, dan keduanya
     | harus tetap ada —
     |
     |   1. rutenya terdaftar sebagai rute pengiring menu itu, kalau tidak
     |      menunya padam begitu admin membuka tab ini dan bilah samping
     |      berhenti memberi tahu ia sedang berada di mana;
     |   2. kartu tabnya benar-benar tergambar di layarnya, kalau tidak tidak
     |      ada satu pun jalan menuju ke sini dari mana pun.
     |
     | Mencarinya sebagai teks di berkas bilah samping TIDAK cukup, dan itu
     | bukan kehati-hatian berlebihan: nama "Find Your Journey" kini disebut
     | di komentar blok menu itu, jadi penjaga yang mencari namanya akan tetap
     | hijau walaupun butirnya sudah hilang sama sekali.
     */
    $bilah = file_get_contents(resource_path('views/livewire/layout/sidebar.blade.php'));

    expect($bilah)->toContain("['admin.orcha.daftar-tunggu', 'admin.orcha.find-your-journey'],");

    $tab = \App\Support\OrchaCalonPerhatian::perTab();
    expect($tab)->toHaveKey('admin.orcha.find-your-journey');

    $isi = $this->actingAs(adminFyj())
        ->get(route('admin.orcha.find-your-journey'))->assertOk()->getContent();

    expect($isi)->toContain('ft-tab-butir')
        ->toContain('>Calon Pelanggan<');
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

test('alternatif dan rute ikut ke CSV, dengan nama kolom yang membedakannya', function () {
    /*
     | CSV inilah yang dibawa ke tim penjualan sesudah pameran, jadi di sinilah
     | dua kolom baru itu paling berguna — dan paling berbahaya kalau namanya
     | kabur.
     |
     | Alternatif SUDAH disaring ke katalog Orcha oleh halaman kuisnya: boleh
     | langsung ditawarkan. Rute TIDAK: isinya singgahan yang dipilih dari
     | jarak dan undian, dan boleh memuat wilayah yang tidak dilayani Orcha.
     | Digabung jadi satu kolom "Destinasi lain", staf menawarkan tempat yang
     | tidak ada paketnya. Karena itu dua kolom, dengan nama yang menyebut
     | isinya apa.
     */
    Http::fake(fn () => Http::response([
        'data' => pesertaFyj(1),
        'meta' => ['halaman' => 1, 'per_halaman' => 200, 'total' => 1, 'halaman_terakhir' => 1],
    ]));

    ob_start();
    Livewire::actingAs(adminFyj())->test(OrchaFyjList::class)->instance()->unduhCsv()->sendContent();
    $csv = ob_get_clean();

    expect($csv)->toContain('Alternatif tujuan')
        ->and($csv)->toContain('Rute di peta')
        ->and($csv)->toContain('Kepulauan Derawan; Wakatobi')
        // Urutan singgahan ikut, karena itulah isinya.
        ->and($csv)->toContain('Malang & Batu > Banyuwangi > Lombok & Rinjani > Sumba > Raja Ampat');

});

test('peserta tanpa alternatif dan rute menulis sel kosong di CSV, bukan tanda hubung', function () {
    /*
     | Berkasnya dibaca MESIN (WhatsApp blast, impor ke tim penjualan), dan
     | '-' ikut terkirim sebagai teks. Aturan yang sama sudah berlaku untuk
     | wilayah dan tempat; dua kolom baru tidak boleh memilih caranya sendiri.
     |
     | Uji sendiri, bukan disambung ke uji di atas: `Http::fake()` yang
     | dipanggil dua kali TIDAK mengganti tiruan pertama — callback-nya
     | ditumpuk dan yang pertama cocok duluan, jadi separuh keduanya menguji
     | data yang sama. Sudah terjadi persis di sini.
     */
    Http::fake(fn () => Http::response([
        'data' => collect(pesertaFyj(1))->map(fn ($r) => ['rute' => [], 'alternatif' => []] + $r)->all(),
        'meta' => ['halaman' => 1, 'per_halaman' => 200, 'total' => 1, 'halaman_terakhir' => 1],
    ]));

    ob_start();
    Livewire::actingAs(adminFyj())->test(OrchaFyjList::class)->instance()->unduhCsv()->sendContent();
    $csv = ob_get_clean();

    // Kolomnya tetap ada — yang hilang isinya, bukan kolomnya.
    expect($csv)->toContain('Alternatif tujuan')->and($csv)->toContain('Rute di peta');
    expect($csv)->not->toContain('Kepulauan Derawan');
    expect($csv)->not->toContain('-,');
});

test('tombol buka di daftar berbentuk sama dengan Pendaftaran Trip', function () {
    /*
     | Permintaan pemilik proyek: "buat sama seperti pendaftaran trip supaya
     | seragam". Dua daftar yang dibuka orang yang sama dalam satu sesi tidak
     | boleh menuntut dipelajari dua kali.
     |
     | Dibandingkan dengan berkas Pendaftaran Trip ITU SENDIRI, bukan dengan
     | bentuk yang disalin ke dalam uji ini: salinan akan tetap hijau setelah
     | Pendaftaran Trip berubah, dan "seragam" justru berhenti berlaku persis
     | ketika salah satunya bergerak.
     */
    $pendaftaran = file_get_contents(resource_path('views/livewire/pages/admin/orcha/pendaftaran/index.blade.php'));
    $fyj = file_get_contents(resource_path('views/livewire/pages/admin/orcha/find-your-journey/index.blade.php'));

    /*
     | Judul kolomnya BERBEDA di kedua layar sejak 1 Jan 2027, dan itu
     | disengaja: di Find Your Journey kolom itu memuat tiga tombol — tandai
     | dihubungi, catatan, buka — jadi menamainya "Buka" menyebut salah satu
     | dari tiga. Yang dituntut seragam bentuk TOMBOLNYA, bukan nama kolomnya;
     | itulah yang dilihat dan ditekan orang.
     */
    $kolom = ['pendaftaran' => 'data-judul="Buka"', 'find-your-journey' => 'data-judul="Aksi"'];

    foreach (['pendaftaran' => $pendaftaran, 'find-your-journey' => $fyj] as $nama => $isi) {
        $i = strpos($isi, $kolom[$nama]);
        expect($i)->not->toBeFalse("$nama tidak punya kolom aksi ({$kolom[$nama]})");

        $sel = substr($isi, $i, strpos($isi, '</td>', $i) - $i);

        expect(str_contains($sel, 'class="dsb-tabel-aksi"'))
            ->toBeTrue("tombol buka di $nama tidak dibungkus .dsb-tabel-aksi");
        expect(str_contains($sel, 'class="dsb-tabel-btn"'))
            ->toBeTrue("tombol buka di $nama bukan .dsb-tabel-btn");
        // Ikon saja. Label di dalam tombol ikon membuat lebarnya ikut panjang
        // kata, dan dua daftar lalu punya tombol yang berbeda bentuk.
        expect(preg_match('/<span>[^<]/', $sel))
            ->toBe(0, "tombol buka di $nama memakai label teks, bukan ikon saja");
    }
});

test('daftar mematok lebar kolomnya, dan patokannya dari ukuran', function () {
    /*
     | PENJAGA INI DIBALIK pada 31 Des 2026. Sebelumnya ia menuntut yang
     | SEBALIKNYA — "daftar tidak mematok lebar kolom dengan persen" — dan
     | alasannya saat itu terukur: dengan `table-layout: fixed`, kolom
     | Destinasi dipatok 17% dan "Taman Nasional Bunaken" pecah dua baris di
     | layar 1440px yang sebenarnya lapang.
     |
     | Yang membalikkannya pengukuran yang lebih lengkap. Tanpa patokan, tata
     | letak otomatis membagi kolom menurut kata TERPANJANG tiap kolom, bukan
     | menurut yang perlu terbaca. Terukur pada tangkapan `fyj` di 1280
     | (tabelnya 878px): kolom Instansi dapat ±70px dan "Dinas Pariwisata
     | Kabupaten Banyuwangi" tergambar ENAM BARIS dengan kata dipenggal di
     | TENGAH — "Pariwisat / a", "Kabupat / en" — dan satu barisnya setinggi
     | 230px.
     |
     | Dua baris pada nama destinasi yang memang panjang jauh lebih murah
     | daripada enam baris berisi penggalan kata. Keduanya nyata; yang
     | dipilih yang ruginya lebih kecil, bukan yang ditemukan lebih dulu.
     */
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/find-your-journey/index.blade.php'));

    /*
     | Komentar DIBUANG lebih dulu. Tanpa itu penjaga ini bisa hijau oleh
     | komentar yang kebetulan memuat kata yang dicarinya — penjaga yang
     | lolos oleh penjelasannya sendiri tidak menjaga apa pun.
     */
    $gaya = preg_replace('/\/\*.*?\*\//s', '', $isi);

    expect(str_contains($gaya, 'table-layout: fixed'))
        ->toBeTrue('lebar kolom dilepas lagi; Instansi akan dipenggal di tengah kata');

    // Tujuh kolom benar-benar dipatok di pita terlebar.
    preg_match_all('/\.fyj-tabel thead th:nth-child\(\d\) \{ width: \d+%/', $gaya, $cocok);
    expect(count($cocok[0]))->toBeGreaterThanOrEqual(7);

    /*
     | Dua patokan lama yang sebabnya SUDAH TIDAK berlaku, dan keduanya
     | memang harus pergi:
     |
     | - nowrap di SEL "Mengisi" ikut mengunci kalimat penggantinya, dan
     |   "waktunya tidak tercatat" lalu terpotong di tepi kolom. Sekarang
     |   nowrap-nya di ISI selnya.
     | - `width: 1%` pada kolom tombol tidak berlaku lagi di bawah
     |   `table-layout: fixed`; lebarnya dipatok 7–9% per pita.
     */
    expect(str_contains($gaya, '.fyj-daftar .fyj-tabel td[data-judul="Mengisi"] { white-space: nowrap; }'))
        ->toBeFalse('nowrap dipasang di sel Mengisi lagi; kalimat penggantinya akan terpotong');
    expect(str_contains($gaya, 'td[data-judul="Buka"] { width: 1%; white-space: nowrap; }'))
        ->toBeFalse('width: 1% tidak berlaku di bawah table-layout: fixed');

    // Tanggalnya tetap tidak boleh pecah dua baris — patokan itu masih sah,
    // cuma pindah tempat.
    expect(str_contains($gaya, '.fyj-daftar .fyj-tabel td[data-judul="Mengisi"] .dsb-tabel-judul,'))
        ->toBeTrue('tanggal boleh pecah dua baris lagi — tinggi seluruh baris naik demi satu kata');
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

test('jumlah sel baris sama dengan jumlah judul kolom', function () {
    /*
     | Lahir dari cacat nyata: kolom "Destinasi" ditambahkan dan colspan baris
     | "belum ada data" tertinggal di 7, sehingga baris itu berhenti di tengah
     | tabel dan menyisakan sel kosong di ujung.
     |
     | Bentuk penjaganya BERUBAH bersama layarnya, tidak dihapus. Keadaan
     | kosong sekarang blok .dsb-kosong di luar tabel — sama seperti
     | Pendaftaran Trip — jadi tidak ada colspan lagi yang bisa tertinggal,
     | dan penjaga lama berhenti menjaga apa pun sambil tetap hijau. Yang
     | masih bisa bergeser sekarang jumlah <td> terhadap jumlah <th>: tambah
     | satu kolom dan lupa satu selnya, seluruh baris bergeser satu kolom ke
     | kiri tanpa satu pun galat.
     */
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/find-your-journey/index.blade.php'));

    $jumlahTh = preg_match_all('/<th[ >]/', $isi);
    expect($jumlahTh)->toBeGreaterThan(5);

    $jumlahTd = preg_match_all('/<td[ >]/', $isi);
    expect($jumlahTd)->toBe($jumlahTh,
        'jumlah sel baris data tidak sama dengan jumlah judul kolom'
    );

    /*
     | Dan TIDAK ADA colspan sama sekali di layar ini.
     |
     | Dulu ada satu yang sah: baris editor catatan, satu <tr> berisi satu
     | <td colspan> yang menumpang di bawah baris yang sedang diubah. Atas
     | permintaan pemilik proyek catatan kini ditulis di JENDELA, jadi
     | tabelnya kembali lurus — dan tuntutannya boleh kembali ketat.
     |
     | Yang dijaga tetap cacat yang sama: keadaan kosong tidak boleh kembali
     | jadi <tr><td colspan>. Sebagai baris tabel ia mewarisi lagi persoalan
     | yang sudah hilang — colspan yang tertinggal di angka lama saat sebuah
     | kolom ditambah — dan di lebar ponsel, tempat tabelnya berubah jadi
     | kartu, ia ikut tergambar sebagai kartu bergrid dua kolom.
     */
    expect($isi)->not->toContain('colspan=');
    expect($isi)->toContain('dsb-kosong');
});

test('tiap baris punya jalan ke layar rincinya', function () {
    /*
     | Inti dari layar rinci: daftar sendirian tidak pernah bisa memuat lima
     | jawaban kuis, dan jawaban itulah satu-satunya hal yang benar-benar
     | diketahui tentang apa yang dicari peserta. Tanpa tautannya, staf yang
     | menelepon membuka daftar, melihat nama dan nomor, lalu menelepon tanpa
     | bahan apa pun untuk memulai pembicaraan.
     */
    Http::fake(['*' => Http::response([
        'data' => pesertaFyj(1),
        'meta' => ['halaman' => 1, 'per_halaman' => 10, 'total' => 1, 'halaman_terakhir' => 1],
    ])]);

    Livewire::actingAs(adminFyj())->test(OrchaFyjList::class)
        ->assertOk()
        // Tautannya dikunci VOUCHER, bukan id baris: voucher itulah yang ada
        // di tangan peserta dan bisa dibacakan lewat telepon.
        ->assertSee(route('admin.orcha.find-your-journey.detail', 'ORCHA-UJI001'), false);
});

/*
|--------------------------------------------------------------------------
| Layar rinci satu peserta
|--------------------------------------------------------------------------
|
| Kenapa ada, padahal daftarnya sudah memuat semua kolomnya: yang paling
| berguna justru TIDAK muat di baris tabel. Jawaban kuis tersimpan sebagai
| lima huruf dan tidak pernah ditampilkan di mana pun, sedangkan kalimat
| yang dipilih peserta adalah satu-satunya hal yang benar-benar diketahui
| tentang apa yang ia cari.
*/

function pesertaRinciFyj(array $ganti = []): array
{
    return array_merge(pesertaFyj(1)[0], [
        'jawaban_rinci' => [
            ['nomor' => 1, 'pertanyaan' => 'Liburan idealmu itu seperti apa?', 'jawaban' => 'Pantai dan pulau eksotis', 'tipe' => 'E', 'tipe_nama' => 'Si Penjelajah'],
            ['nomor' => 2, 'pertanyaan' => 'Biasanya kamu pergi bareng siapa?', 'jawaban' => 'Keluarga', 'tipe' => 'K', 'tipe_nama' => 'Si Penjaga Kenangan'],
            ['nomor' => 3, 'pertanyaan' => 'Apa yang bikin sebuah trip berkesan?', 'jawaban' => 'Pemandangan dan petualangannya', 'tipe' => 'E', 'tipe_nama' => 'Si Penjelajah'],
        ],
    ], $ganti);
}

test('layar rinci menampilkan pertanyaan beserta jawaban yang dipilih', function () {
    Http::fake(['*' => Http::response(['data' => pesertaRinciFyj()])]);

    Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-UJI001'])
        ->assertOk()
        ->assertSee('Peserta 1')
        ->assertSee('Liburan idealmu itu seperti apa?')
        ->assertSee('Pantai dan pulau eksotis')
        // Destinasi hasil kuis ikut, karena itu yang ditanyakan peserta di
        // telepon: "katanya saya cocok ke mana?"
        ->assertSee('Labuan Bajo & Komodo')
        ->assertSee('Pulau Padar');
});

test('kecenderungan dihitung dari jawabannya, bukan dari label hasil', function () {
    /*
     | Berguna justru ketika hasilnya TIDAK bulat. Peserta di bawah menjawab
     | 2 Penjelajah dan 1 Penjaga Kenangan, tetapi layar hasil cuma menyebut
     | "The Explorer" — padahal sepertiga jawabannya mengarah ke trip
     | keluarga, dan itu persis yang perlu diketahui orang yang menawarinya
     | paket.
     */
    $layar = Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-UJI001']);

    $hasil = $layar->instance()->kecenderungan(pesertaRinciFyj()['jawaban_rinci']);

    expect($hasil)->toHaveCount(2);
    // Terbanyak lebih dulu: yang dibaca pertama harus yang paling menentukan.
    expect($hasil[0]['tipe'])->toBe('E');
    expect($hasil[0]['jumlah'])->toBe(2);
    expect($hasil[0]['persen'])->toBe(67);
    expect($hasil[1]['tipe'])->toBe('K');
});

test('tipe yang dipakai di layar hasil hanya ditandai kalau benar-benar menang', function () {
    /*
     | Cacat yang dicegah: bar teratas terbaca sebagai "ini tipenya" walaupun
     | hasilnya SERI. Pada 2-2 tidak ada yang menang, dan staf yang menawarkan
     | paket menurut bar teratas menawarkan tipe yang sebetulnya kalah undi.
     | Karena itu `dominan` menuntut jumlahnya MELEBIHI yang berikutnya,
     | bukan sekadar berada di urutan pertama.
     */
    $layar = Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-UJI001']);
    $k = $layar->instance();

    // 2 E lawan 1 K — ada pemenang.
    $menang = $k->kecenderungan(pesertaRinciFyj()['jawaban_rinci']);
    expect($menang[0]['dominan'])->toBeTrue();
    expect($menang[1]['dominan'])->toBeFalse();

    // 1 E lawan 1 K — seri, tidak ada yang boleh ditandai.
    $seri = $k->kecenderungan([
        ['nomor' => 1, 'jawaban' => 'a', 'tipe' => 'E', 'tipe_nama' => 'Si Penjelajah'],
        ['nomor' => 2, 'jawaban' => 'b', 'tipe' => 'K', 'tipe_nama' => 'Si Penjaga Kenangan'],
    ]);
    expect($seri)->toHaveCount(2);
    foreach ($seri as $baris) {
        expect($baris['dominan'])->toBeFalse();
    }
});

test('hasil seri menyebutkan bahwa tidak ada yang menonjol', function () {
    /*
     | Lanjutan penjaga di atas, di sisi layar: pada hasil seri penandanya
     | HILANG, dan kalau tidak ada kalimat penggantinya kartunya jadi empat bar
     | tanpa keterangan — persis bentuk yang terbaca "yang atas pemenangnya".
     */
    Http::fake(['*' => Http::response(['data' => pesertaRinciFyj([
        'jawaban_rinci' => [
            ['nomor' => 1, 'pertanyaan' => 'Satu', 'jawaban' => 'a', 'tipe' => 'E', 'tipe_nama' => 'Si Penjelajah'],
            ['nomor' => 2, 'pertanyaan' => 'Dua', 'jawaban' => 'b', 'tipe' => 'K', 'tipe_nama' => 'Si Penjaga Kenangan'],
        ],
    ])])]);

    Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-UJI001'])
        ->assertOk()
        ->assertDontSee('dipakai di hasilnya')
        ->assertSee('tidak ada tipe yang menonjol');
});

test('tipe pemenang ditandai di layar, bukan cuma di hitungannya', function () {
    /*
     | Sisi sebaliknya dari penjaga di atas — dipisah jadi uji sendiri karena
     | `Http::fake()` yang dipanggil dua kali TIDAK mengganti tiruan pertama:
     | callback-nya ditumpuk dan yang pertama cocok duluan, jadi separuh kedua
     | uji gabungan sebenarnya menguji data yang sama. Lolos hampa.
     */
    Http::fake(['*' => Http::response(['data' => pesertaRinciFyj()])]);

    Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-UJI001'])
        ->assertOk()
        ->assertSee('dipakai di hasilnya')
        ->assertDontSee('tidak ada tipe yang menonjol');
});

test('kartu di dua tumpukan tidak memakai kelas rentang kolom', function () {
    /*
     | `k-5`/`k-7` adalah rentang kolom untuk `.dsb-rak` yang 12 kolom. Dipakai
     | di dalam `.fyj-kolom` — grid satu lajur — `grid-column: span 7` membuat
     | enam kolom bayangan, dan kartunya menyusut jadi sepertujuh lebar.
     | Tidak terbaca dari angka tata letak mana pun; karena itu dijaga di
     | sumbernya.
     */
    $berkas = resource_path('views/livewire/pages/admin/orcha/find-your-journey/detail.blade.php');
    $isi = file_get_contents($berkas);

    $susun = strpos($isi, 'class="fyj-susun');
    $gaya = strpos($isi, '<style>');
    expect($susun)->not->toBeFalse();
    expect($gaya)->toBeGreaterThan($susun);

    $markup = substr($isi, $susun, $gaya - $susun);

    expect(preg_match('/class="dsb-kartu[^"]*\bk-\d/', $markup))
        ->toBe(0, 'kartu di dalam .fyj-susun masih memakai kelas rentang kolom .dsb-rak');

    // Penjaganya jangan lolos hampa: markup-nya memang berisi kartu.
    expect(substr_count($markup, '<article class="dsb-kartu'))->toBeGreaterThanOrEqual(3);
});

test('seluruh perjalanan tergambar, bukan cuma destinasi terakhirnya', function () {
    /*
     | Permintaan pemilik proyek. Lima singgahan dan dua alternatif sudah
     | tampil di layar peserta lalu hilang; sejak disimpan, keduanya harus
     | sampai ke orang yang menelepon.
     |
     | URUTAN singgahan ikut dijaga: itulah yang membuatnya terbaca sebagai
     | perjalanan. Diperiksa dari letaknya di HTML, bukan sekadar "ada",
     | karena "ada" tetap hijau walau urutannya terbalik.
     */
    Http::fake(['*' => Http::response(['data' => pesertaRinciFyj()])]);

    $html = Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-UJI001'])
        ->assertOk()
        ->assertSee('Lewat mana saja di peta')
        ->assertSee('Kalau bukan ke sana')
        ->assertSee('Kepulauan Derawan')
        ->assertSee('Wakatobi')
        ->html();

    /*
     | Diperiksa di dalam KARTUNYA saja, bukan di seluruh halaman. Berkas gaya
     | yang ikut tersisip memuat nama wilayah di komentar CSS-nya ("Open Trip
     | Banyuwangi" sebagai contoh lebar kolom), dan letak komentar itu membuat
     | pemeriksaan urutan merah tanpa ada yang salah di kartunya. Sudah
     | terjadi saat uji ini ditulis.
     */
    $mulai = strpos($html, 'Lewat mana saja di peta');
    expect($mulai)->not->toBeFalse();
    $kartu = substr($html, $mulai, strpos($html, '</article>', $mulai) - $mulai);

    $letak = array_map(fn ($nama) => strpos($kartu, $nama), [
        'Malang &amp; Batu', 'Banyuwangi', 'Lombok &amp; Rinjani', 'Sumba', 'Raja Ampat',
    ]);

    foreach ($letak as $i => $posisi) {
        expect($posisi)->not->toBeFalse("singgahan ke-$i tidak tergambar");
    }

    $urut = $letak;
    sort($urut);
    expect($letak)->toBe($urut, 'singgahan tidak tergambar menurut urutan peserta melewatinya');

    // Titik berangkat ikut digambar walau tidak disimpan: tanpa ia, singgahan
    // pertama terbaca seperti tempat peserta memulai perjalanannya.
    expect(strpos($kartu, 'Yogyakarta'))->toBeLessThan($letak[0]);

    // Dan destinasinya menutup rutenya, bukan menggantung di kartu lain.
    expect(strpos($kartu, 'Labuan Bajo &amp; Komodo'))->toBeGreaterThan(max($letak));
});

test('chip alternatif mewarisi --c, kalau tidak garis dan warnanya hilang diam-diam', function () {
    /*
     | Cacat nyata, dan jenis yang paling sulit ketahuan.
     |
     | `.dsb-chip` merakit garis DAN warnanya dengan
     | `color-mix(in srgb, var(--c) 20%, #fff)`. Tanpa `--c`, kedua deklarasi
     | itu TIDAK SAH sekaligus — chip-nya kehilangan garis dan warnanya, lalu
     | tergambar sebagai teks tebal yang mengambang di tengah kartu. Tidak ada
     | galat di mana pun, dan tidak satu pun dari tujuh angka tata letak
     | bergerak: yang hilang gaya, bukan ruang. Ketahuan hanya karena
     | kartunya dipandang.
     */
    $berkas = resource_path('views/livewire/pages/admin/orcha/find-your-journey/detail.blade.php');
    $isi = file_get_contents($berkas);

    expect(str_contains($isi, '.fyj-rinci .fyj-alt { --c:'))
        ->toBeTrue('blok alternatif tidak lagi menetapkan --c — chip-nya akan kehilangan garis dan warnanya');

    // Dan chip-nya memang digambar DI DALAM blok itu, bukan di tempat lain
    // yang tidak mewarisi --c.
    Http::fake(['*' => Http::response(['data' => pesertaRinciFyj()])]);

    $html = Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-UJI001'])->html();

    $mulai = strpos($html, 'class="fyj-alt"');
    expect($mulai)->not->toBeFalse();
    $blok = substr($html, $mulai, strpos($html, '</div>', strpos($html, 'fyj-alt-ket', $mulai)) - $mulai);

    foreach (['Kepulauan Derawan', 'Wakatobi'] as $nama) {
        expect(str_contains($blok, $nama))->toBeTrue("alternatif $nama digambar di luar blok yang memegang --c");
    }
});

test('singgahan tidak disatukan dengan destinasi di layar', function () {
    /*
     | Singgahan dipilih dari kecocokan DIKURANGI jarak, ditambah undian kecil
     | pemecah seri, dan isinya BOLEH memuat wilayah yang tidak ada di katalog
     | Orcha — halaman kuisnya menyebutnya sendiri "cuma pemandangan di peta,
     | bukan tawaran". Disatukan dengan destinasi di satu kartu, deretan nama
     | itu terbaca sebagai daftar tawaran, dan staf menjanjikan tempat yang
     | tidak dilayani. Janji yang tidak bisa ditepati lebih buruk daripada
     | tidak menjanjikan apa-apa.
     |
     | Jadi: kartunya sendiri, dan keterangannya menyebut apa isinya.
     */
    Http::fake(['*' => Http::response(['data' => pesertaRinciFyj()])]);

    $html = Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-UJI001'])->html();

    $kartuRute = strpos($html, 'Lewat mana saja di peta');
    $kartuDestinasi = strpos($html, 'Destinasi dari kuisnya');

    expect($kartuRute)->not->toBeFalse();
    expect($kartuDestinasi)->not->toBeFalse();
    // Dua kartu terpisah, bukan dua judul di dalam satu kartu.
    expect(substr_count(substr($html, min($kartuRute, $kartuDestinasi), abs($kartuRute - $kartuDestinasi)), '</article>'))
        ->toBeGreaterThanOrEqual(1);

    expect(str_contains($html, 'bukan daftar tawaran'))
        ->toBeTrue('kartu singgahan tidak menyebutkan bahwa isinya bukan tawaran');
});

test('pil singgahan tidak pecah di dalam pilnya, dan tingginya dikunci', function () {
    /*
     | Permintaan pemilik proyek: dirapikan. Cacatnya terlihat di tangkapan
     | 1280 dan tidak tersentuh satu pun angka tata letak.
     |
     | Nama seperti "Malang & Batu", "Bandung & Lembang" dan "Dataran Tinggi
     | Dieng" pecah dua baris DI DALAM pilnya, jadi pil itu 56px sementara
     | "Bali" di sebelahnya 34px — deret yang seharusnya terbaca sebagai satu
     | perjalanan jadi tumpukan kotak yang tingginya berbeda-beda.
     |
     | Dua aturan yang menutupnya, dan keduanya harus ada: `nowrap` supaya
     | namanya tidak pecah, dan `min-height` supaya pil yang isinya pendek
     | tetap setinggi tetangganya.
     |
     | Dijaga di sumbernya karena tidak ada angka yang bisa menangkapnya:
     | tinggi yang tidak seragam bukan tumpang tindih, bukan gulir mendatar,
     | dan bukan wadah kosong.
     */
    $berkas = resource_path('views/livewire/pages/admin/orcha/find-your-journey/detail.blade.php');
    $isi = file_get_contents($berkas);

    expect(preg_match('/\.fyj-rute-nama \{[^}]*white-space: nowrap/', $isi))
        ->toBe(1, 'nama singgahan boleh pecah lagi — deret pilnya akan bergerigi');

    expect(preg_match('/\.fyj-rute-butir \{[^}]*min-height: 34px/s', $isi))
        ->toBe(1, 'tinggi pil singgahan tidak lagi dikunci');

    /*
     | Dan di layar sempit namanya justru BOLEH pecah lagi. Di 390px pilnya
     | turun satu-satu, jadi tidak ada deret yang bisa bergerigi; yang dicoba
     | lebih dulu — memotongnya dengan elipsis — membuang sepertiga nama
     | "Taman Nasional Bromo Tengger Semeru" (265px dapat 187px) di kartu yang
     | seluruh isinya nama tempat.
     */
    expect(str_contains($isi, '.fyj-rinci .fyj-rute-nama { white-space: normal;'))
        ->toBeTrue('nama singgahan di layar sempit tidak lagi boleh pecah — ia akan terpotong');
    expect(str_contains($isi, 'text-overflow: ellipsis'))
        ->toBeFalse('nama singgahan dipotong elipsis; nama tempat yang terpotong tidak bisa dikenali');
});

test('penyambung antar singgahan digambar, bukan diketik sebagai tanda baca', function () {
    /*
     | Permintaan pemilik proyek: panahnya kurang menarik.
     |
     | Yang dipakai dulu glif '\u203a' — sebuah tanda lebih-besar yang
     | diperkecil. Di antara dua pil ia terbaca sebagai tanda baca yang
     | nyasar, bukan sebagai perjalanan. Sekarang garis putus-putus berujung
     | panah, meminjam bentuk yang dipakai peta di halaman kuisnya sendiri
     | untuk menggambar rute penerbangan — jadi kartunya bercerita hal yang
     | sama dengan layar yang dilihat peserta.
     |
     | Digambar SVG SEBARIS, bukan berkas: satu hiasan tidak boleh berarti
     | satu permintaan jaringan, dan tidak boleh menambah elemen kosong ke
     | DOM (`wadahKosong` menghitungnya, dan benar).
     */
    $berkas = resource_path('views/livewire/pages/admin/orcha/find-your-journey/detail.blade.php');
    $isi = file_get_contents($berkas);

    expect(str_contains($isi, "content: '\\203A'"))
        ->toBeFalse('penyambung rute kembali jadi glif tanda baca');

    expect(preg_match("/\.fyj-rute-butir:not\(:last-child\)::after \{[^}]*data:image\/svg\+xml/s", $isi))
        ->toBe(1, 'penyambung rute tidak lagi digambar sebagai SVG sebaris');

    // Dan tidak ditarik dari luar: tidak ada url(http…) di seluruh berkas ini.
    expect(preg_match('/url\(["\']?https?:/', $isi))
        ->toBe(0, 'ada aset yang ditarik dari jaringan untuk sebuah hiasan');
});

test('medali kepala memakai huruf awal nama peserta, bukan huruf tetap', function () {
    /*
     | Kepala halaman dulu mulai langsung dengan nama rata kiri, dan di layar
     | lebar itu berarti satu blok teks yang menggantung sendirian dengan
     | separuh pita kosong di kanannya. Medali ini menjangkarnya.
     |
     | Yang dijaga di sini bukan ada-tidaknya medali, melainkan bahwa isinya
     | DITURUNKAN dari nama: huruf yang diketik tetap akan terlihat benar pada
     | peserta pertama yang dibuka dan salah pada semua peserta berikutnya.
     */
    Http::fake(['*' => Http::response(['data' => pesertaRinciFyj(['nama' => 'Wulandari'])])]);

    $html = Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-UJI001'])->html();

    expect(preg_match('/<span class="fyj-medali"[^>]*>\s*W\s*<\/span>/', $html))
        ->toBe(1, 'medali kepala tidak memakai huruf awal nama peserta');
});

test('nama kosong tidak membuat medali kepala jadi kotak hampa', function () {
    /*
     | Nama datang dari borang pengunjung di booth. Validator server mewajibkan
     | nama, tapi layar ini juga menggambar baris lama dan balasan yang
     | bentuknya tidak terduga — dan medali tanpa isi adalah kotak hampa 52px
     | di pojok kiri kepala halaman, yang terbaca sebagai gambar yang gagal
     | dimuat.
     */
    Http::fake(['*' => Http::response(['data' => pesertaRinciFyj(['nama' => ''])])]);

    $html = Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-UJI001'])->html();

    expect(preg_match('/<span class="fyj-medali"[^>]*>\s*\?\s*<\/span>/', $html))
        ->toBe(1, 'medali kepala kosong saat nama peserta kosong');
});

test('penanda di kepala halaman sama tinggi dan tidak berdempetan', function () {
    /*
     | Permintaan pemilik proyek, dua putaran berturut-turut: lencananya
     | terlalu rapat, lalu yang membungkus ke bawah terlalu dekat dengan baris
     | di atasnya.
     |
     | Jarak BARIS dibuat jauh lebih besar daripada jarak kolom (18 lawan 10),
     | dan itu bukan ketidakrapian: dua lencana bersebelahan sudah dipisahkan
     | oleh ujung bulatnya masing-masing, sedangkan dua lencana yang BERTUMPUK
     | punya sisi atas-bawah yang lurus sepanjang pil — pada jarak yang sama
     | keduanya terbaca sebagai satu blok warna yang menempel.
     |
     | Angkanya dinaikkan DUA KALI atas laporan pemilik proyek: 6 → 14 → 18.
     | 14px pun masih terbaca rapat, dan itu masuk akal — lencananya 26px,
     | jadi 14px cuma 54% tinggi pil. 18px (69%) barulah terbaca sebagai dua
     | baris yang berbeda. Dijaga angkanya supaya tidak diam-diam turun lagi
     | saat ada yang "merapikan" nilainya.
     |
     | Dan tingginya disamakan. Terukur sebelum diperbaiki: kode voucher 26px
     | bersebelahan dengan lencana 21–23px. Tidak tertangkap angka tata letak
     | mana pun — itu bukan tumpang tindih dan bukan wadah kosong — dan jarak
     | yang baru direnggangkan justru membuatnya lebih kelihatan.
     */
    $berkas = resource_path('views/livewire/pages/admin/orcha/find-your-journey/detail.blade.php');
    $isi = file_get_contents($berkas);

    expect(preg_match('/\.fyj-lencana-kepala \{[^}]*gap: 18px 10px/', $isi))
        ->toBe(1, 'jarak baris lencana kepala tidak lagi 18px — dua baris lencana akan menempel');

    expect(str_contains($isi, '.fyj-rinci .fyj-lencana-kepala > * { min-height: 26px; }'))
        ->toBeTrue('tinggi penanda di kepala halaman tidak lagi disamakan');

    /*
     | Jarak ikon ke kalimatnya ditulis di berkas ini, tidak dititipkan ke
     | `me-1` punya Bootstrap: kelas itu milik berkas lain yang bisa berubah
     | tanpa halaman ini ikut diperiksa, dan kalau ia hilang ikonnya menempel
     | ke huruf pertama tanpa ada yang menyadarinya.
     */
    expect(str_contains($isi, '.fyj-rinci .dsb-hero-ket .bi-calendar3 { margin-right'))
        ->toBeTrue('jarak ikon tanggal kembali bergantung pada kelas Bootstrap');
});

test('peserta lama tanpa rute tidak menggambar kartu kosong', function () {
    /*
     | Peserta yang mengisi sebelum kolomnya ada tidak punya singgahan maupun
     | alternatif. Kartunya harus HILANG, bukan tergambar kosong: kotak
     | berjudul tanpa isi terbaca sebagai data yang gagal dimuat, dan staf
     | mencarinya lagi di tempat lain.
     */
    Http::fake(['*' => Http::response(['data' => pesertaRinciFyj(['rute' => [], 'alternatif' => []])])]);

    Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-UJI001'])
        ->assertOk()
        ->assertSee('Labuan Bajo &amp; Komodo', false)
        ->assertDontSee('Lewat mana saja di peta')
        ->assertDontSee('Kalau bukan ke sana');
});

test('nomor WhatsApp jadi tautan wa.me yang benar', function () {
    $layar = Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-UJI001']);
    $k = $layar->instance();

    /*
     | 0 di depan diganti 62. Dibiarkan, wa.me gagal DIAM-DIAM: tautannya
     | terbuka, WhatsApp berkata nomornya tidak terdaftar, dan staf
     | menyimpulkan pesertanya memberi nomor palsu.
     */
    expect($k->tautanWa('081234567890'))->toBe('https://wa.me/6281234567890');
    expect($k->tautanWa('+62 812-3456-7890'))->toBe('https://wa.me/6281234567890');
    // Nomor kosong TIDAK menghasilkan tautan: tombol yang membuka percakapan
    // ke nomor hampa membuat staf mengira pesannya terkirim.
    expect($k->tautanWa(''))->toBe('');
    expect($k->tautanWa(null))->toBe('');
});

test('jawaban yang pertanyaannya sudah tidak ada tetap tergambar', function () {
    /*
     | Barisnya dibuang berarti peserta itu kehilangan jejak bahwa ia pernah
     | menjawabnya, dan jumlah jawaban di layar diam-diam berbeda dari yang
     | tersimpan.
     */
    Http::fake(['*' => Http::response(['data' => pesertaRinciFyj([
        'jawaban_rinci' => [
            ['nomor' => 1, 'pertanyaan' => null, 'jawaban' => null, 'tipe' => 'T', 'tipe_nama' => 'Si Kapten Tim'],
        ],
    ])])]);

    Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-UJI001'])
        ->assertOk()
        ->assertSee('Pertanyaan ini sudah tidak ada di kuis')
        ->assertSee('Si Kapten Tim');
});

test('peserta tanpa jawaban kuis tetap membuka halaman, bukan layar kosong', function () {
    Http::fake(['*' => Http::response(['data' => pesertaRinciFyj(['jawaban_rinci' => []])])]);

    Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-UJI001'])
        ->assertOk()
        ->assertSee('Peserta 1')
        ->assertSee('Jawabannya tidak tercatat');
});

test('voucher yang tidak ada memberi jalan pulang, bukan halaman setengah jadi', function () {
    /*
     | Orcha membalas 404; OrchaClient mengubahnya jadi OrchaTidakTerjangkau,
     | jadi $peserta kosong. Tanpa keadaan kosong yang disengaja, blade
     | membaca $peserta['nama'] pada larik kosong dan halamannya mati — admin
     | yang salah mengetik satu huruf kode voucher melihat layar error, bukan
     | kalimat yang memberitahunya cara kembali.
     */
    Http::fake(['*' => Http::response(['message' => 'Tidak ditemukan'], 404)]);

    Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-ZZZ99'])
        ->assertOk()
        ->assertSee('Peserta ini tidak ditemukan')
        ->assertSee('ORCHA-ZZZ99');
});

test('layar rinci hanya untuk pemegang akses Orcha', function () {
    Http::fake(['*' => Http::response(['data' => pesertaRinciFyj()])]);

    /*
     | Wewenang diperiksa di komponennya, bukan cuma di menu: muatan Livewire
     | bisa dikirim tanpa pernah melewati bilah samping mana pun.
     */
    $this->actingAs(adminFyj(izin: []))
        ->get(route('admin.orcha.find-your-journey.detail', 'ORCHA-UJI001'))
        ->assertForbidden();
});

test('layar rinci tidak menampilkan alamat IP peserta', function () {
    /*
     | IP dicatat Orcha untuk menelusuri penyalahgunaan pembatas laju. Kalau
     | suatu saat ia ikut terkirim, layar ini tidak boleh jadi tempat ia
     | muncul: tidak ada satu pun pekerjaan di sini yang membutuhkannya.
     */
    Http::fake(['*' => Http::response(['data' => pesertaRinciFyj(['ip' => '203.0.113.9'])])]);

    Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-UJI001'])
        ->assertOk()
        ->assertDontSee('203.0.113.9');
});

test('balasan yang bentuknya bukan satu peserta tidak mematikan halaman', function () {
    /*
     | Cacat nyata, ketemu saat menulis tangkapan layar: balasan berbentuk
     | DAFTAR peserta membuat $peserta terisi tapi berindeks angka, dan blade
     | membaca $peserta['nama'] lalu seluruh halaman mati dengan "Undefined
     | array key".
     |
     | Bisa terjadi di luar uji: alamat yang salah, pengalihan, atau API yang
     | berubah bentuk. Yang dilihat admin lalu layar galat — bukan kalimat
     | yang memberitahunya kodenya salah dan cara kembali ke daftar.
     */
    Http::fake(['*' => Http::response(['data' => pesertaFyj(3)])]);

    Livewire::actingAs(adminFyj())->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-UJI001'])
        ->assertOk()
        ->assertSee('Peserta ini tidak ditemukan');
});

test('teks pengganti sel kosong tidak memakai kelas yang disembunyikan di desktop', function () {
    /*
     | Cacat nyata, ketemu dengan MEMBACA gaya bersamanya — bukan dari angka.
     |
     | .dsb-tabel-samar sengaja `display: none` di ≥1200px: ia untuk
     | keterangan TAMBAHAN (email, jabatan, jam) yang boleh hilang saat
     | kolomnya sempit. Dipakai untuk kalimat PENGGANTI ("belum diisi"),
     | selnya tergambar benar-benar kosong di layar desktop — lubang di
     | tabel, tepat di baris yang datanya memang tidak ada.
     |
     | Dan `wadahKosong` tidak menangkapnya: teksnya ada di DOM, cuma tidak
     | tergambar. Satu-satunya yang menangkapnya penjaga ini.
     */
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/find-your-journey/index.blade.php'));

    $pengganti = [
        'bukan dari instansi',
        'minatnya tidak diisi',
        'mengisi sebelum kuis punya destinasi',
        // "rencananya belum diisi", bukan "belum diisi": di bawah 768px judul
        // kolom dilepas (sama seperti Pendaftaran Trip), jadi tiap kalimat
        // pengganti harus menyebut sendiri apa yang kosong.
        'rencananya belum diisi',
        'tipenya tidak tercatat',
        'waktunya tidak tercatat',
        // Lahir 1 Jan 2027 bersama kolom tindak lanjut.
        'belum ditelepon siapa pun',
    ];

    foreach ($pengganti as $frasa) {
        /*
         | Yang diperiksa DAFTAR KELAS span yang membungkus frasanya, bukan
         | satu bentuk atribut persis.
         |
         | Bentuk lama penjaga ini mencocokkan `<span class="fyj-sel-kosong">`
         | huruf demi huruf, jadi ia merah begitu span yang sama diberi kelas
         | KEDUA yang benar — dan hijau lagi hanya kalau kelas keduanya
         | dilepas. Ia menjaga ejaan atributnya, bukan hal yang membuat
         | kalimatnya tergambar.
         */
        $cocok = preg_match('/<span class="([^"]*)"[^>]*>(?:<i class="bi [^"]*"><\/i>)?'.preg_quote($frasa, '/').'</', $isi, $m);

        expect($cocok)->toBe(1, "teks pengganti \"$frasa\" tidak dibungkus span berkelas");

        $kelas = preg_split('/\s+/', trim($m[1]));

        expect(in_array('fyj-sel-kosong', $kelas, true))
            ->toBeTrue("teks pengganti \"$frasa\" tidak memakai .fyj-sel-kosong");

        // Inti penjaganya: kelas yang display:none di >=1200px tidak boleh
        // ikut, berapa pun kelas lain yang menyertainya.
        expect(in_array('dsb-tabel-samar', $kelas, true))
            ->toBeFalse("teks pengganti \"$frasa\" memakai .dsb-tabel-samar — hilang di layar >=1200px");
    }

    // Dan kelasnya memang punya gaya yang terlihat di layar ini.
    expect($isi)->toContain('.fyj-sel-kosong {');
});

/*
|--------------------------------------------------------------------------
| Rupa daftar: sama seperti Pendaftaran Trip
|--------------------------------------------------------------------------
|
| Ketujuh angka alat ukur melaporkan BERSIH untuk SETIAP cacat yang
| diperbaiki 31 Des 2026 di bawah ini. Semuanya ketemu dengan membuka
| tangkapan PNG-nya dan melihat. Penjaga di bagian ini merekam masing-masing
| supaya tidak perlu ditemukan dua kali.
*/

function fyjBerkasDaftar(): string
{
    return file_get_contents(resource_path('views/livewire/pages/admin/orcha/find-your-journey/index.blade.php'));
}

test('angka ringkasannya kartu tab yang bisa ditekan, bukan kartu mati', function () {
    /*
     | Dulu tiga kartu .dsb-stat yang tidak bisa ditekan: layar menyebut ada
     | 27 prospek gathering lalu membiarkan orangnya menebak sendiri bahwa
     | untuk melihat ke-27 itu ia harus membuka pemilih "Gathering kantor"
     | dan memilih jawaban yang bunyinya persis "Ya, sedang direncanakan".
     | Setiap daftar Orcha yang lain menjawabnya dengan satu tekanan, dan
     | memakai bentuk yang sama: .pt-kartu-tab dari partial bersama.
     */
    $isi = fyjBerkasDaftar();

    expect($isi)->toContain("@include('livewire.pages.admin.partials.kartu-tab-gaya')")
        ->toContain('pt-kartu-tab')
        ->toContain("wire:click=\"setTab('{{ \$kunci }}')\"");

    // Dan bentuk lamanya benar-benar pergi — dua rupa berdampingan lebih
    // buruk daripada salah satunya saja.
    expect($isi)->not->toContain('dsb-stat k-4');
});

test('menekan kartu tab menyaring daftarnya, dan tab menyala dari saringannya', function () {
    Http::fake(['*' => Http::response([
        'data' => pesertaFyj(1),
        'meta' => ['halaman' => 1, 'per_halaman' => 10, 'total' => 1, 'halaman_terakhir' => 1],
    ])]);

    $layar = Livewire::actingAs(adminFyj())->test(OrchaFyjList::class);

    expect($layar->instance()->tabAktif())->toBe('semua');

    $layar->call('setTab', 'gathering');
    expect($layar->get('filterStatus'))->toBe('Ya, sedang direncanakan');
    expect($layar->get('filterRencana'))->toBe('');
    expect($layar->instance()->tabAktif())->toBe('gathering');

    $layar->call('setTab', 'dekat');
    expect($layar->get('filterStatus'))->toBe('');
    expect($layar->get('filterRencana'))->toBe('< 3 bulan');
    expect($layar->instance()->tabAktif())->toBe('dekat');

    /*
     | Saringan yang bukan salah satu tab mematikan SEMUA tab — termasuk
     | "Semua peserta". Dihitung dari saringannya, bukan disimpan sendiri:
     | disimpan terpisah, memilih "Mungkin" akan meninggalkan satu tab
     | menyala di atas daftar yang bukan isinya.
     */
    $layar->set('filterRencana', '')->set('filterStatus', 'Mungkin');
    expect($layar->instance()->tabAktif())->toBe('');

    $layar->call('setTab', 'semua');
    expect($layar->get('filterStatus'))->toBe('');
    expect($layar->instance()->tabAktif())->toBe('semua');
});

test('tiap pita lebar kolom berjumlah 100 sendiri', function () {
    /*
     | Cacat nyata: lebar kolom sempat DILEPAS seluruhnya, dan tata letak
     | otomatis lalu membagi tujuh kolom menurut kata terpanjang tiap kolom.
     | Terukur pada tangkapan `fyj` di 1280 — kolom Instansi dapat ±70px dan
     | "Dinas Pariwisata Kabupaten Banyuwangi" tergambar enam baris dengan
     | kata dipenggal di tengah: "Pariwisat / a", "Kabupat / en".
     |
     | Sesudah dipatok, jebakan berikutnya penjumlahan: kolom yang
     | disembunyikan .k-lebar / .k-sedang tidak boleh ikut dihitung. Persen
     | yang berjumlah 130 dibagi ulang peramban menurut perbandingannya, jadi
     | angka yang ditulis berhenti berarti apa pun — dan tidak ada satu pun
     | galat yang menyebutkannya.
     */
    $isi = fyjBerkasDaftar();

    preg_match_all('/@media[^{]+\{(?:[^{}]|\{[^{}]*\})*\}/', $isi, $blok);

    $diukur = 0;

    foreach ($blok[0] as $satu) {
        preg_match_all('/\.fyj-tabel thead th:nth-child\(\d\) \{ width: (\d+)%/', $satu, $cocok);

        // Pita yang memang tidak mengatur lebar dilewati — tanpa ini penjaga
        // ini merah setiap kali satu aturan lain ditambahkan.
        if ($cocok[1] === []) {
            continue;
        }

        expect(count($cocok[1]))->toBeGreaterThanOrEqual(5);
        expect(array_sum(array_map('intval', $cocok[1])))->toBe(100);
        $diukur++;
    }

    // Tiga pita: ≥1200 (tujuh kolom), 992–1199 (.k-lebar pergi), 768–991
    // (.k-sedang ikut pergi).
    expect($diukur)->toBe(3);
});

test('kartu ponsel memakai flex yang membungkus, bukan petak 1fr auto', function () {
    /*
     | Cacat nyata, dan yang paling parah dari seluruh putaran ini.
     |
     | Bentuk kartunya dulu petak dua kolom `1fr auto`. Lebar kolom `auto`
     | ditentukan isi TERLEBAR-nya, dan deret chip minat yang boleh melipat
     | punya lebar maksimum sebesar JUMLAH seluruh chip-nya. Terukur pada
     | tangkapan `fyj` di 390px: kolom kanan mengambil ±250px, kolom kiri
     | tinggal ±20px, dan "Sekolah Tinggi Ilmu Pariwisata Nusantara
     | Yogyakarta" tergambar SATU HURUF PER BARIS setinggi ±900px — dengan
     | judul kolomnya saling menimpa jadi "INSTANSITIPE & MINAT".
     |
     | Ketujuh angka melaporkan BERSIH: petaknya memang muat (tidak ada gulir
     | mendatar), dan dua judul yang bertindihan itu anak dari sel yang
     | berbeda — bukan saudara sebaris yang diperiksa `tumpangTindih`.
     */
    $isi = fyjBerkasDaftar();

    expect($isi)->not->toContain('grid-template-columns: 1fr auto;');

    // Titik potongnya SAMA dengan Pendaftaran Trip: 768px, bukan 992px. Di
    // tablet yang sama, dua daftar yang dibuka bergantian tidak boleh
    // tergambar dua rupa.
    expect($isi)->toContain('@media (max-width: 767.98px) {')
        ->toContain('display: flex; flex-wrap: wrap; align-items: center; gap: 7px 10px;');
    expect($isi)->not->toContain('@media (max-width: 991.98px) {');
});

test('pemilih data-judul di dalam style memakai & apa adanya, bukan entitas', function () {
    /*
     | Cacat nyata, dan diam total: isi <style> adalah teks mentah — peramban
     | tidak mengurai entitas HTML di dalamnya. `[data-judul="Tipe &amp;
     | minat"]` mencari atribut yang isinya benar-benar lima huruf "&amp;"
     | dan tidak pernah cocok dengan apa pun. Tidak ada galat, tidak ada
     | angka yang bergerak; aturannya cuma tidak berlaku.
     */
    $isi = fyjBerkasDaftar();

    /*
     | Komentar CSS dibuang lebih dulu: komentar yang MENJELASKAN jebakan ini
     | memuat bentuk salahnya sebagai contoh, dan tanpa dibuang penjaga ini
     | merah oleh penjelasannya sendiri.
     */
    $gaya = preg_replace('/\/\*.*?\*\//s', '', substr($isi, strpos($isi, '<style>')));

    expect(str_contains($gaya, 'td[data-judul="Tipe & minat"]'))
        ->toBeTrue('pemilih kolom "Tipe & minat" hilang dari lembar gayanya');
    expect(str_contains($gaya, 'data-judul="Tipe &amp; minat"'))
        ->toBeFalse('pemilih di dalam <style> memakai &amp; — ia tidak akan pernah cocok');
});

test('minat di daftar dibatasi dua chip, sisanya dihitung', function () {
    /*
     | Lima chip dalam kolom selebar ±130px tergambar lima baris, dan
     | barisnya menaikkan tinggi SELURUH baris tabel jadi dua kali lipat —
     | terukur 230px pada tangkapan `fyj` di 1280. Minat lengkapnya tetap ada
     | di layar rinci dan di berkas CSV.
     */
    Http::fake(['*' => Http::response([
        'data' => [array_merge(pesertaFyj(1)[0], [
            'minat' => ['Pantai & pulau', 'Gunung', 'Budaya', 'Kuliner', 'Satwa liar'],
        ])],
        'meta' => ['halaman' => 1, 'per_halaman' => 10, 'total' => 1, 'halaman_terakhir' => 1],
    ])]);

    $html = Livewire::actingAs(adminFyj())->test(OrchaFyjList::class)
        ->assertSee('+3 lagi')
        ->html();

    /*
     | Dihitung sebagai CHIP, bukan sebagai teks: nama minat yang ke-5 tetap
     | ada di halaman — ia terbawa di atribut title "+3 lagi" supaya yang
     | mengarahkan tetikus ke sana tidak perlu membuka layar rinci. Yang
     | dilarang ia tergambar sebagai chip tersendiri.
     */
    $chip = substr_count($html, '<span class="dsb-chip">');

    expect($chip)->toBe(2);
    expect($html)->toContain('>Pantai &amp; pulau</span>')
        ->toContain('>Gunung</span>')
        ->toContain('<span class="dsb-chip">Gunung</span>')
        ->not->toContain('<span class="dsb-chip">Satwa liar</span>');

    // Judulnya memuat daftar lengkapnya.
    expect($html)->toContain('Satwa liar');
});

test('sel Mengisi tidak dikunci nowrap seluruhnya', function () {
    /*
     | Cacat nyata: nowrap dipasang di SEL, bukan di isinya, jadi ia ikut
     | mengunci kalimat pengganti saat waktunya tidak tercatat — dan kalimat
     | itu lebih lebar daripada kolomnya. Terukur pada tangkapan `fyj` di
     | 1280: "waktunya tidak tercatat" terpotong jadi "waktunya tidak ter"
     | tepat di tepi kolom. Teks terpotong bukan gulir dan bukan tumpang
     | tindih, jadi ketujuh angka melaporkan BERSIH.
     */
    $isi = fyjBerkasDaftar();

    expect($isi)->not->toContain('.fyj-tabel td[data-judul="Mengisi"] { white-space: nowrap; }');
    expect($isi)->toContain('.fyj-tabel td[data-judul="Mengisi"] .dsb-tabel-judul,');
});

test('kisi saringan tidak meninggalkan petak kosong di baris terakhir', function () {
    /*
     | Cacat nyata, disebut pemilik proyek DUA KALI ("masih ada space
     | kosong"): bentuk lama menaruh empat saringan di baris pertama lalu
     | meninggalkan rentang tanggal sendirian di baris kedua — terukur di
     | 1280: lubang 500px, separuh lebar kartunya.
     |
     | Ketujuh angka tidak bisa menangkapnya dan tidak akan pernah bisa:
     | petak kisi yang kosong BUKAN kotak kosong, ia memang tidak ada. Jadi
     | yang dijaga di sini aritmetikanya, bukan tampilannya — jumlah petak
     | yang ditempati seluruh medan harus habis dibagi jumlah kolom, pada
     | KEDUA cabang (tombol bersihkan ada dan tidak ada) di KEDUA pita lebar.
     |
     | Ujinya menghitung, bukan mencocokkan satu baris CSS: menambah saringan
     | keenam nanti akan membuatnya merah walaupun tidak satu pun aturan yang
     | sekarang diubah — dan itu memang saat yang tepat untuk memikirkan
     | barisnya lagi.
     */
    $isi = fyjBerkasDaftar();

    // Isi wadah saringan, persis urutan markupnya.
    $awal = strpos($isi, '<div class="fyj-saring">');
    expect($awal)->not->toBeFalse('wadah saringan tidak ketemu — kelasnya berubah');
    $akhir = strpos($isi, '@endif', $awal);
    $wilayah = substr($isi, $awal, $akhir - $awal);
    expect($wilayah)->toContain('Bersihkan saringan');

    preg_match_all('/<div class="dsb-medan([^"]*)"/', $wilayah, $m);
    $medan = array_map(fn ($sisa) => trim($sisa), $m[1]);
    expect(count($medan))->toBe(6, 'jumlah medan saringan berubah — hitung ulang barisnya');
    expect(end($medan))->toBe('fyj-medan-bersih', 'tombol bersihkan bukan medan terakhir lagi');

    // Satu pita lebar: kolomnya dan lebar tiap medan DIBACA dari CSS-nya.
    $pita = function (string $penanda) use ($isi, $medan) {
        $a = strpos($isi, $penanda);
        expect($a)->not->toBeFalse("pita {$penanda} tidak ketemu");
        $blok = substr($isi, $a, strpos($isi, "\n        }", $a) - $a);

        if (preg_match('/\.fyj-saring \{ grid-template-columns: repeat\((\d+), 1fr\); \}/', $blok, $k)) {
            $kolom = (int) $k[1];
        } else {
            preg_match('/\.fyj-saring \{ grid-template-columns: ([^;]+); \}/', $blok, $k);
            expect($k)->not->toBeEmpty("jumlah kolom pita {$penanda} tidak terbaca");
            $kolom = count(preg_split('/\s+/', trim($k[1])));
        }

        // Lebar satu medan: bawaannya satu petak, kecuali CSS menyatakan lain.
        $lebar = function (string $kelas, bool $terakhir) use ($blok, $kolom) {
            $pilih = $terakhir ? preg_quote($kelas, '/').':last-child' : preg_quote($kelas, '/');
            if (preg_match('/\.'.$pilih.'[^{]*\{ grid-column: span (\d+); \}/', $blok, $s)) {
                return (int) $s[1];
            }
            if (preg_match('/\.'.$pilih.'[^{]*\{ grid-column: (\d+) \/ -1; \}/', $blok, $s)) {
                return $kolom - (int) $s[1] + 1;
            }

            return $terakhir ? 0 : 1;
        };

        $hitung = function (array $daftar) use ($lebar) {
            $jumlah = 0;
            foreach ($daftar as $i => $kelas) {
                $akhir = $i === count($daftar) - 1;
                $petak = $kelas === '' ? 1 : ($akhir ? ($lebar($kelas, true) ?: $lebar($kelas, false)) : $lebar($kelas, false));
                $jumlah += $petak;
            }

            return $jumlah;
        };

        return [
            'kolom' => $kolom,
            'dengan' => $hitung($medan),
            'tanpa' => $hitung(array_slice($medan, 0, -1)),
        ];
    };

    foreach (['@media (min-width: 768px) and (max-width: 991.98px) {', '@media (min-width: 992px) {'] as $penanda) {
        ['kolom' => $kolom, 'dengan' => $dengan, 'tanpa' => $tanpa] = $pita($penanda);

        expect($dengan % $kolom)->toBe(0, "petak kosong di {$penanda} saat tombol bersihkan ADA: {$dengan} petak di kisi {$kolom} kolom");
        expect($tanpa % $kolom)->toBe(0, "petak kosong di {$penanda} saat tombol bersihkan TIDAK ADA: {$tanpa} petak di kisi {$kolom} kolom");
    }
});

test('kartu terakhir tiap tumpukan memanjang mengisi sisa lajurnya', function () {
    /*
     | Empat bentuk dicoba, empat kali dilaporkan pemilik proyek, dan tiap
     | kali dengan bentuk data yang berbeda:
     |
     |   1. `.dsb-rak` dua baris       172px dan 214px kosong
     |   2. dua tumpukan mengalir      28 / 564 / 162   (lengkap/biasa/sepi)
     |   3. kartu pilihan ditukar      192 / 348 / 162
     |   4. `columns: 2`               137 / 221 / 112
     |
     | Yang keempat sudah LANTAI untuk dua lajur: peramban memotong di batas
     | kartu, jadi tinggi lajurnya cuma bisa bernilai jumlah-awalan
     | 307/909/1259/1609 dari total 2033, dan yang terdekat ke setengahnya
     | (1016) adalah 909. Memindah kartu tidak akan menghabiskannya.
     |
     | Keputusan pemilik proyek: dua lajur tetap, dan kartu TERAKHIR di lajur
     | yang lebih pendek dipanjangkan mengisi sisanya. Terukur sesudahnya:
     | selisih 0 pada KETIGA bentuk data.
     |
     | Yang dijaga di sini rantai sebabnya, bukan tampilannya — tiap mata
     | rantai yang hilang mengembalikan lubangnya, dan tidak satu pun dari
     | ketujuh angka akan protes: lajur yang lebih pendek bukan kotak kosong.
     */
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/find-your-journey/detail.blade.php'));

    $awal = strpos($isi, '.fyj-rinci .fyj-susun {');
    expect($awal)->not->toBeFalse('aturan wadah dua tumpukan tidak ketemu');
    $wadah = substr($isi, $awal, 260);

    // 1. Kedua tumpukan diregangkan setinggi yang tertinggi. Dengan `start`
    //    — bentuk lamanya — tumpukan pendek berhenti di tinggi isinya dan
    //    tidak ada sisa untuk diisi siapa pun.
    expect($wadah)->toContain('align-items: stretch;');
    expect($wadah)->not->toContain('align-items: start;');

    // 2. Tumpukannya flex-column: `flex: 1` pada anak terakhir tidak berarti
    //    apa-apa di grid.
    $kolom = substr($isi, strpos($isi, '.fyj-rinci .fyj-kolom {'), 220);
    expect($kolom)->toContain('display: flex;')->toContain('flex-direction: column;');

    // 3. Anak terakhirnya yang memakan sisanya.
    expect($isi)->toContain('.fyj-rinci .fyj-kolom > :last-child {');
    $akhir = substr($isi, strpos($isi, '.fyj-rinci .fyj-kolom > :last-child {'), 200);
    expect($akhir)->toContain('flex: 1 1 auto;');

    /*
     | 4. Dan ISINYA ikut memanjang. Tanpa ini lubangnya cuma pindah dari luar
     |    kartu ke DALAM kartu — terukur: "Data yang diisinya" memanjang 465
     |    jadi 813px dengan 330px putih di bawah barisnya. Dua jalur, karena
     |    dua bentuk badan kartu yang berbeda: daftar baris (sisanya dibagi
     |    rata ke tiap baris) dan beberapa blok (sisanya diserap blok pertama
     |    lewat margin auto).
     */
    expect($isi)->toContain('.fyj-rinci .fyj-kolom > :last-child > .dsb-kartu-isi > :only-child {');
    expect($isi)->toContain('.fyj-rinci .fyj-kolom > :last-child .dsb-data-baris {');
    expect($isi)->toContain('.fyj-rinci .fyj-kolom > :last-child > .dsb-kartu-isi > :first-child:not(:only-child) {');

    /*
     | 5. Hanya di >=992px. Di bawah itu tumpukannya satu lajur: tidak ada
     |    lajur kedua yang menentukan tinggi, dan memanjangkan kartu terakhir
     |    di sana berarti kartu tinggi tanpa alasan di layar ponsel.
     */
    $pita = strpos($isi, '@media (min-width: 992px) {');
    expect($pita)->not->toBeFalse('aturan peregangan tidak dibatasi pita lebar');
    expect($pita)->toBeLessThan(strpos($isi, '.fyj-rinci .fyj-kolom > :last-child {'));
});
