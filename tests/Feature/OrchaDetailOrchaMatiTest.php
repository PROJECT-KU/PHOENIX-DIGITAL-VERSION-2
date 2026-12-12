<?php

/**
 * Detail pendaftaran saat Orcha TIDAK menjawab.
 *
 * Lahir dari cacat nyata: membuka /admin/orcha/pendaftaran/33 dengan server
 * Orcha mati menghasilkan layar galat merah — ErrorException
 * `Undefined array key "nama"` di detail.blade.php:546 — padahal layarnya
 * sudah punya keadaan kosong yang sopan dan menyebut sebabnya.
 *
 * Dua lapis penyebabnya, keduanya dijaga di berkas ini:
 *
 *   1. render() menulis `riwayat_penggantian` ke $this->data TANPA SYARAT.
 *      Larik kosong dari Orcha yang mati berubah jadi
 *      ['riwayat_penggantian' => []] — berhenti kosong, dan penjaga
 *      `@if (empty($pendaftaran))` lewat begitu saja.
 *   2. Popup pilihan pesan WhatsApp berdiri DI LUAR penjaga itu, beberapa
 *      ribu baris di bawahnya, dan menyentuh $pendaftaran['whatsapp'] apa
 *      adanya. Jadi memperbaiki yang pertama saja hanya memindahkan pecahnya
 *      dari "nama" ke "whatsapp".
 *
 * Ruginya bukan sekadar kurang rapi: layar galat merah tidak memberitahu
 * admin bahwa Orcha-lah yang perlu dinyalakan, jadi ia menyangka data
 * pendaftarannya yang rusak.
 */

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function adminOrchaMati(): User
{
    $role = Role::create(['name' => 'uji-mati-'.uniqid(), 'description' => 'uji orcha mati']);
    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);
    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
});

test('Orcha yang mati menggambar keadaan kosong, bukan layar galat', function () {
    /*
     | Status 000 dari curl — sambungan ditolak — sampai ke lemon sebagai
     | kegagalan yang sama dengan 404. Keduanya diuji karena keduanya
     | benar-benar terjadi: server belum dinyalakan, dan pendaftaran yang
     | sudah dihapus.
     */
    Http::fake(fn () => Http::response(['message' => 'Connection refused'], 500));

    Livewire::actingAs(adminOrchaMati())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 33])
        ->assertOk()
        ->assertSee('Data pendaftaran ini belum bisa ditampilkan')
        ->assertSee('Kembali ke daftar');
});

test('pendaftaran yang tidak ada pun tidak memecahkan halaman', function () {
    Http::fake(fn () => Http::response(['message' => 'Not Found'], 404));

    Livewire::actingAs(adminOrchaMati())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 33])
        ->assertOk()
        ->assertSee('Data pendaftaran ini belum bisa ditampilkan');
});

test('data kosong tetap KOSONG sesudah render — tidak diisi kunci bantu', function () {
    /*
     | Inti cacat lapis pertama, dijaga langsung di sumbernya.
     |
     | Diperiksa pada propertinya, bukan pada tampilan: selama $this->data
     | berhenti kosong, SETIAP penjaga `empty($pendaftaran)` di lembar
     | tampilan ikut lewat — yang sekarang ada maupun yang ditambahkan nanti.
     */
    Http::fake(fn () => Http::response(['message' => 'gagal'], 500));

    $layar = Livewire::actingAs(adminOrchaMati())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 33]);

    expect($layar->get('data'))->toBe([]);
});

test('popup pesan WhatsApp tidak digambar saat pendaftarannya tidak termuat', function () {
    /*
     | Cacat lapis kedua. Tanpa ini, memperbaiki lapis pertama hanya
     | memindahkan pecahnya dari "nama" ke "whatsapp" — dan itu terbaca
     | sebagai cacat baru, bukan sebagai cacat yang sama yang belum selesai.
     */
    Http::fake(fn () => Http::response(['message' => 'gagal'], 500));

    $html = Livewire::actingAs(adminOrchaMati())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 33])
        ->html();

    expect($html)->not->toContain('id="pilihanWa"');
});

test('sebab kegagalannya DISEBUT, bukan hanya "tidak bisa ditampilkan"', function () {
    /*
     | Kalimat yang tidak menyebut sebabnya membuat admin mencari di tempat
     | yang salah — ia menyangka data pendaftarannya rusak, lalu menghubungi
     | orang lain untuk memeriksanya.
     */
    Http::fake(fn () => Http::response(['message' => 'gagal'], 500));

    Livewire::actingAs(adminOrchaMati())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 33])
        ->assertSee('Sambungan ke Orcha sedang tidak bisa dipakai');
});
