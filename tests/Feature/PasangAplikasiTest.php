<?php

use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;

/**
 * Tombol "Pasang Aplikasi" di dasbor.
 *
 * Lemon sudah lama bisa dipasang sebagai aplikasi — manifest, service worker,
 * dan ikonnya sudah ada. Yang tidak pernah ada cuma pintunya: satu-satunya
 * jalan adalah ikon kecil di bilah alamat Chrome, tempat yang tidak dilihat
 * orang yang tidak tahu harus mencarinya.
 *
 * Yang dijaga di sini dua hal yang jebol TANPA BUNYI:
 *
 * 1. Penangkap 'beforeinstallprompt' harus ada di KEPALA layout. Chrome
 *    menembakkannya sekali, beberapa ratus milidetik sesudah halaman dimuat,
 *    dan tidak pernah mengulanginya. Kalau penangkapnya ikut pindah ke berkas
 *    dasbor (yang dirender Livewire, belakangan), peluangnya hangus — tombolnya
 *    tetap tampil, diklik, dan tidak terjadi apa-apa.
 *
 * 2. Tombolnya harus ada di KEDUA dasbor. Dasbor karyawan berkas terpisah dari
 *    dasbor perusahaan, jadi menambah tombol di satu berkas menyisakan separuh
 *    pengguna tanpa jalan memasang aplikasinya.
 */
function penggunaPasangAplikasi(array $izin): User
{
    $peran = Role::firstOrCreate(
        ['name' => 'uji-pasang-aplikasi-'.implode('-', $izin)],
        ['description' => 'Peran uji tombol pasang aplikasi']
    );

    foreach ($izin as $nama) {
        $baris = Permission::firstOrCreate(
            ['name' => $nama],
            ['display_name' => $nama, 'group' => 'uji', 'description' => 'uji']
        );

        if (! $peran->permissions()->where('permissions.id', $baris->id)->exists()) {
            $peran->permissions()->attach($baris->id);
        }
    }

    $user = User::factory()->create(['role_id' => $peran->id, 'status' => 'active']);

    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

/*
 | Catatan soal dasbor PERUSAHAAN.
 |
 | Ia tidak dirender di sini. Kuerinya memakai MONTH() yang tidak ada di SQLite,
 | dan suite ini jalan di SQLite in-memory — jadi merendernya menguji keterbatasan
 | SQLite, bukan tombolnya. (Uji dasbor lain di repo ini sudah lama menghindarinya
 | dengan cara yang sama.) Yang dijaga untuk berkas itu: komponennya benar-benar
 | terpasang di sumbernya.
 */
test('kedua berkas dasbor memasang komponen tombolnya', function () {
    foreach (['dashboard', 'dashboard-karyawan'] as $berkas) {
        $isi = file_get_contents(resource_path("views/livewire/pages/admin/{$berkas}.blade.php"));

        // str_contains, bukan toContain(): toContain() menerima BANYAK teks,
        // jadi pesan galat yang dioper sebagai argumen kedua ikut dicari di
        // dalam berkas — dan ujinya merah karena pesannya sendiri, bukan
        // karena tombolnya hilang.
        expect(str_contains($isi, '<x-pasang-aplikasi />'))->toBeTrue(
            "Dasbor {$berkas} kehilangan tombol pasang aplikasi.");
    }
});

test('dasbor karyawan memuat tombol pasang aplikasi', function () {
    $user = penggunaPasangAplikasi(['view_dashboard']);

    $this->actingAs($user)
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('data-pasang-buka', false)
        ->assertSee('Pasang Aplikasi', false);
});

test('penangkap peluang pasang ada di kepala halaman, sebelum isi dasbor', function () {
    $user = penggunaPasangAplikasi(['view_dashboard']);

    $html = $this->actingAs($user)->get('/admin/dashboard')->assertOk()->getContent();

    $penangkap = strpos($html, "addEventListener('beforeinstallprompt'");
    $tombol = strpos($html, 'data-pasang-buka');

    expect($penangkap)->not->toBeFalse('Penangkap beforeinstallprompt hilang dari layout.');
    expect($tombol)->not->toBeFalse('Tombol pasang aplikasi hilang dari dasbor.');

    // Urutannya yang penting, bukan sekadar keduanya ada.
    expect($penangkap)->toBeLessThan($tombol,
        'Penangkap beforeinstallprompt harus dimuat SEBELUM tombolnya — kalau tidak, '
        .'peluang pasangnya sudah lewat saat tombolnya muncul.');
});

test('halaman tamu tidak memuat penangkap pasang aplikasi', function () {
    // Manifest lemon di-serve lewat route ber-auth: tamu memang tidak bisa
    // memasang apa pun, jadi skripnya tidak perlu ikut terkirim.
    $this->get('/login')
        ->assertOk()
        ->assertDontSee('beforeinstallprompt', false);
});

test('tombol pasang menunjukkan langkah manual, bukan diam, saat tidak ada jalan pintas', function () {
    $user = penggunaPasangAplikasi(['view_dashboard']);

    $html = $this->actingAs($user)->get('/admin/dashboard')->assertOk()->getContent();

    // Safari iPhone/iPad tidak punya API pemasangan sama sekali; satu-satunya
    // jalan langkah manual. Tombol yang diklik lalu diam adalah cacat yang
    // paling mahal di sini, karena tidak terlihat seperti cacat.
    expect($html)->toContain('Tambahkan ke Layar Utama');
    expect($html)->toContain('Instal aplikasi');
    expect($html)->toContain('data-pasang-langkah');
});

/*
 | Panduan iPhone — tiga ketukan, dan ketiganya harus benar.
 |
 | Di iPhone tidak ada jalan pintas sama sekali: WebKit tidak punya
 | beforeinstallprompt dan Apple tidak menyediakan API pemasangan apa pun.
 | Jadi panduan inilah SATU-SATUNYA jalan bagi pemakai iPhone — kalau satu
 | kalimatnya meleset, mereka berhenti di tengah dan tidak ada yang tahu.
 |
 | Yang dijaga khusus: sakelar "Buka sebagai Aplikasi Web" (iOS 26). Tanpa
 | menyebutnya, pengguna yang sakelarnya dimatikan mendapat ikon yang cuma
 | pintasan — terbuka dengan bilah alamat, persis yang ingin dihindari, dan
 | dari luar terlihat seperti pemasangannya yang gagal.
 */
test('panduan iPhone menyebut ketiga ketukan dan sakelar aplikasi web', function () {
    $user = penggunaPasangAplikasi(['view_dashboard']);

    $html = $this->actingAs($user)->get('/admin/dashboard')->assertOk()->getContent();

    foreach ([
        'Bagikan',
        'Tambahkan ke Layar Utama',
        'Buka sebagai Aplikasi Web',
        // Chrome di iPhone diarahkan pindah ke Safari lebih dulu.
        'CriOS',
    ] as $penggal) {
        expect(str_contains($html, $penggal))->toBeTrue(
            "Panduan iPhone kehilangan '{$penggal}'.");
    }
});

test('catatan penutup tidak memakai kalimat komputer di iPhone', function () {
    $isi = file_get_contents(resource_path('views/components/pasang-aplikasi.blade.php'));

    // "Kalau menu itu tidak ada, berarti sudah terpasang" benar di Chrome
    // komputer, tapi di iPhone menu Bagikan SELALU ada — kalimat itu di sana
    // membuat orang mengira langkahnya gagal.
    expect(str_contains($isi, "catatan: 'Sudah pernah ditambahkan?"))->toBeTrue(
        'Catatan khusus iPhone hilang; kalimat umum akan menyesatkan di sana.');
});
