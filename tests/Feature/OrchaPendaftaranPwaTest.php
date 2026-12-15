<?php

/**
 * Pendaftaran Trip punya DUA tampilan: website apa adanya, dan rupa aplikasi
 * untuk PWA yang sudah dipasang di ponsel.
 *
 * Pemisahannya CSS murni — @media (display-mode: standalone) — bukan cabang di
 * PHP. Itu disengaja: tidak ada yang perlu dideteksi di server, tidak ada sesi
 * yang perlu diingat, dan tab peramban biasa tidak pernah mencocoki
 * pertanyaannya sehingga tampilan website mustahil ikut berubah.
 *
 * Yang dijaga berkas ini tiga hal yang masing-masing bisa rusak tanpa satu pun
 * galat:
 *   1. gerbangnya hilang → rupa ponsel bocor ke website;
 *   2. batas lebarnya hilang → aplikasi yang dipasang di Chrome MEJA (yang juga
 *      melapor standalone, di jendela 1400px) mendapat daftar bentuk ponsel;
 *   3. aturannya ditulis di luar gerbang → sama saja dengan nomor 1.
 */

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/** Sumber layarnya, diturunkan dari kelas komponennya — bukan jalur yang diketik. */
function sumberLayarPendaftaran(): string
{
    $berkas = (new ReflectionClass(OrchaPendaftaranList::class))->getFileName();
    // 7, bukan 6: berkasnya ada di app/Livewire/Pages/Admin/Orcha/Pendaftaran/.
    $akar = dirname($berkas, 7);

    return file_get_contents(
        $akar.'/resources/views/livewire/pages/admin/orcha/pendaftaran/index.blade.php'
    );
}

/** Isi satu blok @media, dipotong dengan menghitung kurung — bukan regex. */
function isiBlokMedia(string $sumber, string $pembuka): string
{
    $mulai = strpos($sumber, $pembuka);
    expect($mulai)->not->toBeFalse("Blok '{$pembuka}' tidak ada di layar Pendaftaran Trip.");

    $i = $mulai + strlen($pembuka);
    $dalam = 1;
    while ($i < strlen($sumber) && $dalam > 0) {
        $dalam += ($sumber[$i] === '{' ? 1 : ($sumber[$i] === '}' ? -1 : 0));
        $i++;
    }

    return substr($sumber, $mulai, $i - $mulai);
}

function adminPwaPendaftaran(): User
{
    $role = Role::create(['name' => 'uji-pwa-'.uniqid(), 'description' => 'Peran uji PWA']);

    foreach (['akses_orcha', 'view_orcha_kesehatan'] as $nama) {
        $izin = Permission::firstOrCreate(['name' => $nama],
            ['display_name' => $nama, 'group' => 'orcha', 'description' => 'uji']);
        $role->permissions()->attach($izin->id);
    }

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
    cache()->forget('orcha.rujukan');

    Http::fake(fn ($permintaan) => str_contains($permintaan->url(), '/rujukan')
        ? Http::response(['data' => [
            'status_pendaftaran' => ['baru' => 'Baru'],
            'jenis_pembayaran' => ['dp' => 'DP'],
            'pembayaran' => ['pelunasan_hari_sebelum' => 5],
            'paket_wisata' => [],
        ]])
        : Http::response(['data' => [], 'meta' => [
            'halaman' => 1, 'halaman_terakhir' => 1, 'total' => 0, 'jumlah_tab' => ['semua' => 0],
        ]]));
});

test('setiap aturan rupa PWA dibatasi lebar, bukan display-mode saja', function () {
    /*
     | Aplikasi yang dipasang di Chrome meja JUGA melapor display-mode:
     | standalone — di jendela selebar 1400px. Gerbang tanpa batas lebar
     | memberi meja kerja daftar berbentuk kartu ponsel, dan tidak ada satu
     | pun galat yang memberitahukannya.
     */
    $sumber = sumberLayarPendaftaran();

    preg_match_all('/@media[^{]*display-mode[^{]*\{/', $sumber, $cocok);

    expect($cocok[0])->not->toBeEmpty('Tidak ada satu pun gerbang display-mode di layar ini.');

    foreach ($cocok[0] as $baris) {
        expect(str_contains($baris, 'max-width'))->toBeTrue(
            "Gerbang display-mode tanpa batas lebar: {$baris}"
        );
    }
});

test('aturan rupa PWA ditulis DI DALAM gerbangnya, bukan di luar', function () {
    /*
     | Satu aturan yang tercecer di luar gerbang sudah cukup membuat tampilan
     | website ikut berubah — dan itu persis yang tidak boleh terjadi, sebab
     | yang diminta DUA tampilan yang berbeda.
     |
     | Dipotong dengan menghitung kurung, bukan regex: blok ini memuat blok
     | @media lain di dalamnya dan regex serakah akan menelan sisa berkas.
     */
    $sumber = sumberLayarPendaftaran();
    $gerbang = '@media (display-mode: standalone) and (max-width: 767.98px) {';
    $blok = isiBlokMedia($sumber, $gerbang);

    // Penanda yang HANYA boleh berlaku di aplikasi ponsel: judul kolom
    // dilepas, kotak centang ditambatkan ke pojok, hero kehilangan hiasannya.
    $khasPwa = [
        '.pd-daftar .pd-tabel tbody td[data-judul]::before { content: none; }',
        '.pd-daftar .pd-tabel tbody td.pd-td-centang {',
        '.pd-daftar .dsb-hero-ket span.d-block + span.d-block { display: none !important; }',
        // Kanvas abu: kalau yang ini bocor, SELURUH lemon di peramban ikut
        // berubah latar — aturannya menyentuh <body>, bukan satu kartu.
        'body:has(.pd-daftar) #main { background: #eef1f5; }',
    ];

    foreach ($khasPwa as $aturan) {
        expect(substr_count($sumber, $aturan))->toBe(1, "Aturan ini harus ada tepat sekali: {$aturan}");
        expect(str_contains($blok, $aturan))->toBeTrue("Aturan ini bocor ke luar gerbang PWA: {$aturan}");
    }

    expect(strlen($blok))->toBeGreaterThan(1500, 'Blok PWA terlalu pendek — isinya mungkin terhapus.');
});

test('keterangan panjang disembunyikan dengan !important, sebab .d-block Bootstrap memakainya', function () {
    /*
     | Terukur sebelum !important dipasang: kedua baris keterangan tetap
     | `display: block`. Bootstrap menulis `.d-block { display: block
     | !important }`, jadi aturan biasa seberapa pun khususnya kalah — dan
     | kalimat sepanjang tiga baris mendorong daftarnya turun satu layar.
     */
    $blok = isiBlokMedia(
        sumberLayarPendaftaran(),
        '@media (display-mode: standalone) and (max-width: 767.98px) {'
    );

    expect(str_contains($blok, 'span.d-block + span.d-block { display: none !important; }'))
        ->toBeTrue('Tanpa !important aturan ini kalah oleh .d-block milik Bootstrap.');
});

test('lubang 544px di kepala ponsel tertutup, dan itu berlaku juga di website', function () {
    /*
     | .dsb-hero jadi flex KOLOM di bawah 768px, dan di kolom flex-basis
     | berarti TINGGI. `flex: 1 1 34rem` pada petak tombol karena itu
     | berubah arti jadi "tinggi 544px", lalu kisi di dalamnya membagikan
     | sisa tingginya ke antar-baris: terukur ±130px kosong di antara tombol.
     |
     | Perbaikannya sengaja TIDAK dikurung gerbang PWA — cacatnya ada di
     | website juga, dan memperbaikinya hanya untuk aplikasi berarti
     | membiarkan lubang yang sudah diukur.
     */
    $blok = isiBlokMedia(sumberLayarPendaftaran(), '@media (max-width: 767.98px) {');

    expect(str_contains($blok, '.pd-daftar .dsb-hero-aksi { flex: 0 0 auto; align-content: start; }'))
        ->toBeTrue('Penutup lubang 544px hilang dari blok lebar ponsel.');
});

test('gerbang PWA benar-benar ikut terkirim ke peramban', function () {
    /*
     | Gayanya ditulis inline di Blade — bukan lewat Vite — sebab public/build
     | tidak ikut ter-deploy. Uji sumber saja tidak membuktikan ia sampai:
     | <style> bisa saja berada di cabang @if yang tidak pernah dirender.
     */
    $html = Livewire::actingAs(adminPwaPendaftaran())
        ->test(OrchaPendaftaranList::class)
        ->html();

    expect(str_contains($html, '@media (display-mode: standalone) and (max-width: 767.98px)'))
        ->toBeTrue('Gerbang PWA tidak ada di HTML yang benar-benar dirender.');
});

test('tampilan dipisah lewat CSS saja — tidak ada cabang PWA di PHP', function () {
    /*
     | Deteksi di server akan menuntut sesi atau parameter yang bertahan antar
     | halaman, dan setiap kali ia meleset, satu orang mendapat tampilan yang
     | salah tanpa cara memulihkannya. Gerbang CSS tidak bisa meleset.
     |
     | Yang diperiksa bagian PHP-nya saja: kata "standalone" memang WAJIB ada
     | di bagian CSS-nya.
     */
    $sumber = sumberLayarPendaftaran();
    $php = preg_replace('/<style>.*?<\/style>/s', '', $sumber);

    expect($php)->not->toBeNull();
    expect(str_contains($php, 'standalone'))->toBeFalse('Ada deteksi PWA di luar CSS.');
    expect(str_contains($php, 'display-mode'))->toBeFalse('Ada deteksi PWA di luar CSS.');
    expect(strlen($php))->toBeLessThan(strlen($sumber), 'Blok <style> tidak ketemu — pemeriksaan ini lolos hampa.');
});

test('tiap pendaftaran jadi kartunya sendiri, dan bayangannya tidak terpotong', function () {
    /*
     | Yang membuat daftar terasa aplikasi bukan kerapatannya, melainkan tiap
     | benda punya kartunya sendiri dengan jarak di antaranya — jarak itulah
     | yang memberi tahu ibu jari di mana satu benda berakhir, tanpa perlu
     | membaca garis pemisah.
     |
     | Dan satu hal yang mudah sekali hilang saat dirapikan: .dsb-kartu
     | bawaannya `overflow: hidden`. Tanpa membukanya, bayangan kartu baris
     | terpotong RATA di tepi pembungkusnya — hasilnya garis gelap lurus di
     | kiri dan kanan daftar, persis hal yang hendak dihilangkan.
     */
    $blok = isiBlokMedia(
        sumberLayarPendaftaran(),
        '@media (display-mode: standalone) and (max-width: 767.98px) {'
    );

    foreach ([
        'background: #fff; border-radius: 18px; border: 0;',
        'margin-bottom: 10px;',
        'background: none; box-shadow: none; overflow: visible;',
    ] as $aturan) {
        expect(str_contains($blok, $aturan))->toBeTrue("Hilang dari rupa kartu daftar: {$aturan}");
    }
});

test('satu tindakan utama berwarna pekat, sisanya tidak', function () {
    /*
     | Tiga tombol bergaris putih membuat mata tidak tahu harus ke mana lebih
     | dulu. "Daftarkan Rombongan" satu-satunya yang MEMBUAT sesuatu; dua
     | lainnya memindahkan ke tempat lain.
     |
     | Dijaga juga bahwa yang pekat TEPAT SATU: dua tombol pekat sama saja
     | dengan tidak ada yang pekat.
     */
    $blok = isiBlokMedia(
        sumberLayarPendaftaran(),
        '@media (display-mode: standalone) and (max-width: 767.98px) {'
    );

    expect(substr_count($blok, 'background: #16181d;'))->toBe(1,
        'Tindakan utama pekat harus tepat satu.');
    expect(str_contains($blok, '.pd-daftar .dsb-hero-aksi > a:first-child {'))->toBeTrue(
        'Pil pekat tidak lagi menempel pada tombol pertama.');
    expect(str_contains($blok, '.pd-daftar .dsb-hero-aksi > a:not(:first-child),'))->toBeTrue(
        'Tombol sekunder tidak lagi dibedakan dari yang utama.');
});
