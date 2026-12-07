<?php

use App\Livewire\Pages\Admin\Orcha\Pembayaran\OrchaPembayaranList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Tab berbentuk kartu di layar Bukti Pembayaran.
 *
 * Yang dijaga di sini bukan rupanya, melainkan tiga hal yang kalau putus tidak
 * menimbulkan galat apa pun: tabnya menerjemahkan pilihan jadi saringan yang
 * benar, angkanya datang dari Orcha apa adanya, dan Orcha versi lama yang
 * belum mengirim angka itu tidak menjatuhkan halamannya.
 */

/*
 | Nama penolongnya sendiri: penolong Pest hidup di ruang nama GLOBAL, dan
 | adminPembayaran() sudah dipakai OrchaPembayaranTerarahTest.
 */
function adminTabBukti(): User
{
    $role = Role::create(['name' => 'uji-tab-bukti-'.uniqid(), 'description' => 'Peran uji tab bukti']);

    $izin = Permission::firstOrCreate(
        ['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']
    );
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

/** Balasan daftar pembayaran, dengan atau tanpa angka tab. */
function balasanBukti(?array $jumlahTab = null): array
{
    return ['data' => [], 'meta' => array_merge([
        'halaman' => 1, 'per_halaman' => 10, 'total' => 0, 'halaman_terakhir' => 1,
    ], $jumlahTab === null ? [] : ['jumlah_tab' => $jumlahTab])];
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->flush();
});

test('angka tiap tab digambar apa adanya dari Orcha', function () {
    Http::fake([
        '*/pembayaran/menunggu*' => Http::response(['data' => ['jumlah' => 4, 'nominal' => 0]]),
        '*/pembayaran*' => Http::response(balasanBukti([
            'semua' => 47, 'menunggu' => 4, 'diterima' => 40, 'ditolak' => 3, 'tak_dikenal' => 2,
        ])),
        '*' => Http::response(balasanBukti()),
    ]);

    $halaman = Livewire::actingAs(adminTabBukti())->test(OrchaPembayaranList::class);

    // Kelima tab ada, lengkap dengan angkanya. Tab tanpa angka adalah tombol
    // yang harus ditekan dulu untuk tahu ada pekerjaan di baliknya atau tidak.
    $halaman->assertSee('Menunggu dicek')->assertSee('Kode tak dikenal');

    /*
     | Lewat regex, bukan assertSeeHtml('>47<'): angkanya ditulis di baris
     | sendiri di dalam spannya, jadi yang sampai ke peramban adalah
     | ">\n  47\n  <". Pencocokan harfiah akan merah pada kode yang benar.
     */
    $html = $halaman->html();

    foreach ([47, 4, 40, 3, 2] as $angka) {
        expect($html)->toMatch('/pt-kartu-angka">\s*'.$angka.'\s*</');
    }
});

test('memilih tab status menyaring menurut statusnya', function () {
    Http::fake(['*' => Http::response(balasanBukti())]);

    Livewire::actingAs(adminTabBukti())
        ->test(OrchaPembayaranList::class)
        ->call('setTab', 'ditolak')
        ->assertSet('tabAktif', 'ditolak')
        ->assertSet('filterStatus', 'ditolak')
        // "Kode tak dikenal" bukan status, jadi ia harus padam di sini.
        ->assertSet('takDikenal', false);

    Http::assertSent(fn ($p) => ! str_contains($p->url(), '/pembayaran?')
        || str_contains(urldecode($p->url()), 'status=ditolak'));
});

test('tab kode tak dikenal dikirim sebagai parameter sendiri, bukan status', function () {
    Http::fake(['*' => Http::response(balasanBukti())]);

    Livewire::actingAs(adminTabBukti())
        ->test(OrchaPembayaranList::class)
        ->call('setTab', 'tak_dikenal')
        ->assertSet('takDikenal', true)
        /*
         | Statusnya WAJIB kosong. Mengirimnya sebagai status="tak_dikenal"
         | membuat Orcha menyaring kolom status dengan nilai yang tidak pernah
         | ada di sana — hasilnya daftar kosong, tanpa galat, dan tab yang
         | angkanya 2 menampilkan nol baris.
         */
        ->assertSet('filterStatus', '');

    Http::assertSent(fn ($p) => ! str_contains($p->url(), '/pembayaran?')
        || (str_contains(urldecode($p->url()), 'tak_dikenal=1')
            && ! str_contains(urldecode($p->url()), 'status=')));
});

test('saringan tak dikenal tidak ikut terkirim saat tabnya padam', function () {
    Http::fake(['*' => Http::response(balasanBukti())]);

    Livewire::actingAs(adminTabBukti())->test(OrchaPembayaranList::class);

    /*
     | Mengirim tak_dikenal=0 membuat Orcha membaca parameternya ADA. Daftar
     | biasa lalu ikut tersaring dan admin melihat daftar yang jauh lebih
     | pendek daripada seharusnya, tanpa satu pun tanda bahwa ada saringan
     | yang menyala.
     */
    Http::assertSent(fn ($p) => ! str_contains($p->url(), '/pembayaran?')
        || ! str_contains(urldecode($p->url()), 'tak_dikenal'));
});

test('tombol bersihkan mengembalikan tab ke Semua', function () {
    Http::fake(['*' => Http::response(balasanBukti())]);

    Livewire::actingAs(adminTabBukti())
        ->test(OrchaPembayaranList::class)
        ->set('cari', 'OT-1508')
        ->call('setTab', 'tak_dikenal')
        ->call('bersihkanSaringan')
        ->assertSet('tabAktif', 'semua')
        ->assertSet('cari', '')
        ->assertSet('filterStatus', '')
        // Tab yang tetap menyala setelah "tampilkan semua lagi" membuat admin
        // mengira saringannya tidak terhapus — dan daftarnya memang tidak.
        ->assertSet('takDikenal', false);
});

test('Orcha yang belum mengirim angka tab tidak menjatuhkan halamannya', function () {
    /*
     | Lemon bisa saja ter-deploy lebih dulu daripada Orcha. Tab tanpa angka
     | masih berguna; halaman yang mati karenanya tidak.
     */
    Http::fake([
        '*/pembayaran/menunggu*' => Http::response(['data' => ['jumlah' => 0, 'nominal' => 0]]),
        '*' => Http::response(balasanBukti()),
    ]);

    Livewire::actingAs(adminTabBukti())
        ->test(OrchaPembayaranList::class)
        ->assertOk()
        // Tanda pisah, bukan "0": nol yang keliru lebih buruk daripada tidak
        // ada angka sama sekali — ia berbohong bahwa tidak ada pekerjaan.
        ->assertSee('–')
        ->assertSee('Kode tak dikenal');
});

test('tab yang tidak dikenal jatuh ke Semua, bukan ke daftar kosong', function () {
    Http::fake(['*' => Http::response(balasanBukti())]);

    // Datang dari alamat yang sudah usang atau penanda halaman lama.
    Livewire::actingAs(adminTabBukti())
        ->test(OrchaPembayaranList::class)
        ->call('setTab', 'entah-apa')
        ->assertSet('tabAktif', 'semua')
        ->assertSet('filterStatus', '')
        ->assertSet('takDikenal', false);
});

/* ===================== KETERBACAAN BARIS =====================
 |
 | Yang dijaga di bawah ini seluruhnya hal yang kalau rusak TIDAK menimbulkan
 | galat apa pun: layarnya tetap terbuka, datanya tetap benar, dan admin yang
 | menebak salahlah yang menanggung akibatnya.
 */

/** Satu baris bukti, secukupnya untuk digambar. */
function barisBuktiUji(array $x = []): array
{
    return array_merge([
        'id' => 101, 'kode' => 'OT-1608-ZT8K',
        'pesanan' => ['nama' => 'Sofyan Hadi', 'keterangan' => 'Bromo Midnight'],
        'atas_nama_pengirim' => 'Sofyan Hadi', 'bank_pengirim' => 'BCA',
        'jenis' => 'dp', 'jenis_label' => 'DP',
        'nominal' => 250000, 'nominal_formatted' => 'Rp 250.000',
        'tanggal_transfer' => '2026-12-02', 'dibuat_pada' => '2026-12-02T09:14:00Z',
        'status' => 'menunggu', 'status_label' => 'Menunggu dicek',
        'bukti' => '/storage/bukti/a.jpg', 'kanal' => 'transfer',
    ], $x);
}

/** Markah daftar dengan baris-baris yang diberikan. */
function markahBukti(array $baris): string
{
    Http::fake([
        '*/pembayaran/menunggu*' => Http::response(['data' => ['jumlah' => 0, 'nominal' => 0]]),
        '*/pembayaran*' => Http::response(['data' => $baris, 'meta' => [
            'halaman' => 1, 'per_halaman' => 10, 'total' => count($baris), 'halaman_terakhir' => 1,
        ]]),
        '*' => Http::response(balasanBukti()),
    ]);

    return Livewire::actingAs(adminTabBukti())->test(OrchaPembayaranList::class)->html();
}

test('tombol aksi utama bertulisan, dan tulisannya mengikuti keadaan barisnya', function () {
    /*
     | Dulu sebuah ikon sendirian, berdampingan dengan ikon lain seukurannya:
     | yang satu membuka gambar, yang lain membuka halaman keputusan menerima
     | atau menolak uang. Dua kotak bergaris yang nyaris kembar, dan tebakan
     | yang salah di kolom aksi mahal.
     */
    $markah = markahBukti([
        barisBuktiUji(),
        barisBuktiUji(['id' => 102, 'status' => 'diterima', 'status_label' => 'Diterima']),
    ]);

    expect($markah)->toContain('>Cek</span>')
        ->toContain('>Lihat</span>');

    // Dan tulisannya memang menempel pada tombolnya, bukan tercecer di tempat lain.
    expect($markah)->toMatch('/bb-btn-teks[^>]*>\s*<i class="bi bi-clipboard-check"><\/i>\s*<span>Cek<\/span>/')
        ->toMatch('/bb-btn-teks[^>]*>\s*<i class="bi bi-eye"><\/i>\s*<span>Lihat<\/span>/');
});

test('satu kosakata untuk pekerjaan yang sama', function () {
    /*
     | "Menunggu dicek" datang dari Orcha sebagai status_label dan tidak bisa
     | diubah dari lemon. Teks buatan sendiri karena itu wajib ikut kata yang
     | sama: tombol "Periksa" di sebelah lencana "Menunggu dicek" memaksa
     | pembaca menduga-duga apakah keduanya pekerjaan yang sama.
     */
    /*
     | Blok <style> dibuang dulu.
     |
     | Gayanya ditulis inline di dalam blade (public/build masuk .gitignore),
     | dan KOMENTAR di dalam <style> ikut terkirim utuh ke peramban. Tanpa
     | dibuang, kata apa pun yang kebetulan dipakai menerangkan sebuah aturan
     | CSS akan terbaca di sini seolah-olah tulisan yang dilihat admin — uji
     | yang merah karena komentar adalah uji yang mengajari orang menghindari
     | komentar.
     */
    $terlihat = preg_replace('/<style\b[^>]*>.*?<\/style>/s', '', markahBukti([barisBuktiUji()]));

    expect($terlihat)->toContain('menunggu dicek')
        ->not->toContain('diperiksa')
        ->not->toContain('Periksa');
});

test('ikon baris menyatakan cara bayar, bukan status yang sudah punya lencana', function () {
    $markah = markahBukti([
        barisBuktiUji(),
        barisBuktiUji(['id' => 102, 'status' => 'ditolak', 'status_label' => 'Ditolak']),
        barisBuktiUji(['id' => 103, 'kanal' => 'doku', 'bukti' => null,
            'status' => 'diterima', 'status_label' => 'Diterima']),
    ]);

    // Dua baris transfer berstatus BEDA memakai ikon yang sama — buktinya
    // ikonnya tidak lagi memikul status.
    expect(substr_count($markah, 'bi-bank'))->toBe(2);

    /*
     | Petir hanya SEKALI pada baris DOKU. Sebelumnya ia muncul sebagai ikon
     | baris dan sekali lagi di dalam lencananya — dua petir dalam satu baris
     | terbaca seperti dua hal berbeda.
     */
    expect(substr_count($markah, 'bi-lightning-charge-fill'))->toBe(1);
});

test('label kartu ponsel sepadan dengan judul kolomnya', function () {
    /*
     | data-judul adalah judul kolom versi ponsel, ditulis terpisah dari <th>.
     | Dua tempat untuk satu kata berarti suatu saat yang satu berubah dan yang
     | lain tidak — dan yang terlihat cuma kartu ponsel yang menyebut kolom
     | dengan nama yang sudah tidak dipakai di mana pun.
     */
    $sumber = file_get_contents(resource_path('views/livewire/pages/admin/orcha/pembayaran/index.blade.php'));

    preg_match('/<thead>(.*?)<\/thead>/s', $sumber, $kepala);
    preg_match_all('/<th[^>]*>(.*?)<\/th>/s', $kepala[1] ?? '', $th);
    $judul = array_map('trim', $th[1] ?? []);

    preg_match_all('/data-judul="([^"]+)"/', $sumber, $dj);

    expect($judul)->not->toBeEmpty()->and($dj[1])->not->toBeEmpty();

    foreach (array_unique($dj[1]) as $label) {
        expect($judul)->toContain($label);
    }
});
