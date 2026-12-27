<?php

use App\Livewire\Pages\Admin\Orcha\Pembayaran\OrchaPembayaranList;
use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranList;
use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\OrchaPemesananPerhatian;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Pendaftaran Trip, Sewa Kendaraan, dan Bukti Pembayaran = satu fitur bertab.
 *
 * Yang dijaga di sini bukan rupanya, melainkan tiga hal yang kalau putus tidak
 * menimbulkan galat apa pun: jalan antar-tab, menu yang tetap menyala di
 * ketiganya, dan angka penanda yang sama di menu maupun di tab.
 */
function adminPemesanan(): User
{
    $role = Role::create(['name' => 'uji-pemesanan-'.uniqid(), 'description' => 'Peran uji tab pemesanan']);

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

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');

    // Penanda disimpan sebentar lintas permintaan; sisa dari uji sebelumnya
    // membuat angka di sini terbaca seperti bug yang tidak ada.
    cache()->flush();

    /*
     | Satu panggilan Http::fake saja.
     |
     | Memanggilnya dua kali TIDAK mengganti daftar stub, melainkan
     | menambahkannya — dan yang pertama menang. Stub kedua tidak pernah jalan,
     | tanpa galat apa pun.
     */
    Http::fake([
        '*/pendaftaran/perhatian*' => Http::response(['data' => [
            'baru' => 2, 'dihubungi' => 1, 'telat_lunas' => 0,
        ]]),
        '*/penyewaan/perhatian*' => Http::response(['data' => [
            'baru' => 1, 'telat' => 0, 'denda' => 0,
        ]]),
        '*/pembayaran/menunggu*' => Http::response(['data' => [
            'jumlah' => 4, 'nominal' => 2_000_000,
        ]]),
        '*/rujukan*' => Http::response(['data' => [
            'status_pendaftaran' => ['baru' => 'Baru', 'lunas' => 'Lunas'],
            'status_pembayaran' => ['menunggu' => 'Menunggu', 'diterima' => 'Diterima'],
            'status_penyewaan' => ['baru' => 'Baru'],
            'paket_wisata' => [],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => [
            'halaman' => 1, 'per_halaman' => 10, 'total' => 0, 'halaman_terakhir' => 1,
        ]]),
    ]);
});

test('ketiga layar membawa bilah tab yang sama', function () {
    $layar = [
        OrchaPendaftaranList::class,
        OrchaPenyewaanList::class,
        OrchaPembayaranList::class,
    ];

    foreach ($layar as $komponen) {
        $halaman = Livewire::actingAs(adminPemesanan())->test($komponen);

        // Jalan ke DUA tab lain harus ada dari mana pun admin berada; satu
        // layar yang kehilangan bilahnya jadi jalan buntu tanpa galat.
        // ft-tab, bukan pm-tab: bentuk bilahnya kini dipakai bersama tiga
        // menu bertab (partials/tab-fitur), jadi kelas dan gayanya tidak lagi
        // milik Pemesanan sendiri.
        $halaman->assertSeeHtml('class="ft-tab"')
            ->assertSeeHtml('href="'.route('admin.orcha.pendaftaran').'"')
            ->assertSeeHtml('href="'.route('admin.orcha.penyewaan').'"')
            ->assertSeeHtml('href="'.route('admin.orcha.pembayaran').'"');
    }
});

test('tab yang sedang dibuka ditandai, yang lain tidak', function () {
    $pengguna = adminPemesanan();

    /*
     | Lewat HTTP, bukan Livewire::test().
     |
     | Penanda tab ini bersandar pada request()->routeIs(), dan di dalam uji
     | komponen tidak ada rute yang sedang dibuka — seluruh pil akan padam,
     | lalu ujinya menuduh kode yang sebenarnya benar.
     */
    foreach (['admin.orcha.pendaftaran', 'admin.orcha.penyewaan', 'admin.orcha.pembayaran'] as $rute) {
        $isi = $this->actingAs($pengguna)->get(route($rute))->assertOk()->getContent();

        // Hanya SATU pil yang boleh menyala. Dua pil menyala berarti admin
        // tidak bisa lagi membaca ia sedang di mana.
        expect(substr_count($isi, 'ft-tab-butir is-aktif'))->toBe(1, "Tab aktif di {$rute}");

        // Dan yang menyala memang tab yang halamannya sedang dibuka.
        $pil = strpos($isi, 'ft-tab-butir is-aktif');
        $potong = substr($isi, max(0, $pil - 400), 400);

        // toContain() menerima BANYAK jarum, bukan jarum + pesan: kalimat
        // yang dikira pesan akan ikut dicari di dalam halaman.
        expect($potong)->toContain(route($rute));
    }
});

test('angka penanda di tab datang dari penghitung yang sama dengan menunya', function () {
    $perTab = OrchaPemesananPerhatian::perTab();

    expect($perTab['admin.orcha.pendaftaran']['jumlah'])->toBe(3)
        ->and($perTab['admin.orcha.penyewaan']['jumlah'])->toBe(1)
        ->and($perTab['admin.orcha.pembayaran']['jumlah'])->toBe(4);

    // Menunya memakai totalnya, jadi totalnya tidak boleh dihitung ulang.
    expect(OrchaPemesananPerhatian::jumlah())->toBe(8);

    // Judul tempelnya menyebut ketiganya terpisah: angka gabungan tanpa
    // rinciannya tidak memberi tahu tab mana yang harus dibuka.
    expect(OrchaPemesananPerhatian::judul())
        ->toContain('2 pendaftaran baru')
        ->toContain('1 pemesanan baru')
        ->toContain('4 bukti transfer menunggu dicek');
});

test('yang nol tidak ikut disebut di judul tempelnya', function () {
    /*
     | Angkanya ditaruh langsung di simpanan, BUKAN lewat Http::fake kedua.
     |
     | Memanggil Http::fake lagi di dalam satu uji tidak mengganti daftar
     | stub-nya, melainkan menambahkannya — dan yang pertama tetap menang.
     | Stub kedua tidak pernah jalan, tanpa galat apa pun, lalu ujinya
     | mengukur angka dari beforeEach sambil mengira itu angkanya sendiri.
     */
    cache()->put('orcha.pendaftaran.perhatian', ['baru' => 0, 'dihubungi' => 0, 'telat_lunas' => 0], 60);
    cache()->put('orcha.penyewaan.perhatian', ['baru' => 0, 'telat' => 0, 'denda' => 0], 60);
    cache()->put('orcha.pembayaran.menunggu', ['jumlah' => 0, 'nominal' => 0], 60);

    expect(OrchaPemesananPerhatian::jumlah())->toBe(0);

    // Kosong sama sekali, bukan "0 pendaftaran baru · 0 pemesanan baru":
    // angka nol di dalam kalimat panjang justru membuat yang bukan nol lebih
    // sulit ditemukan.
    expect(OrchaPemesananPerhatian::judul())->toBe('');
});

test('bilah samping punya satu menu Pemesanan yang menyala di ketiga tab', function () {
    $pengguna = adminPemesanan();

    foreach (['admin.orcha.pendaftaran', 'admin.orcha.penyewaan', 'admin.orcha.pembayaran'] as $rute) {
        $isi = $this->actingAs($pengguna)->get(route($rute))->assertOk()->getContent();

        $bilah = substr($isi, strpos($isi, 'Orcha Journey'));
        $bilah = substr($bilah, 0, strpos($bilah, 'Kembali ke lemon'));

        // Satu baris menu, bukan tiga.
        expect(substr_count($bilah, '>Pesanan Masuk<'))->toBe(1, "Menu Pesanan Masuk di {$rute}");
        expect($bilah)->not->toContain('>Bukti Pembayaran<');
        expect($bilah)->not->toContain('>Sewa Kendaraan<');

        /*
         | Dan menunya MENYALA, termasuk saat yang dibuka tab kedua atau
         | ketiga. Ini yang paling gampang putus tanpa jejak: pintunya tetap
         | ada, halamannya tetap terbuka, hanya bilah sampingnya berhenti
         | memberi tahu admin ia sedang berada di mana.
         */
        $sebelum = substr($bilah, 0, strpos($bilah, '>Pesanan Masuk<'));
        $li = strrpos($sebelum, '<li class="sidebar-item');

        expect(substr($sebelum, $li, 60))->toContain('active');
    }
});
