<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Tiga kotak uang di Daftarkan Rombongan TERISI, dan terisi dari RAB-nya.
 *
 * Cacat yang melahirkan uji ini terpotret pemilik proyek: harga per orang,
 * modal per orang, dan biaya tetap rombongan muncul sebagai placeholder abu-abu
 * — "Rp 2.500.000", "Rp 500.000", "Rp 3.000.000" — sementara rel kanan
 * melaporkan "Modal per orang Rp 0" dan "Perkiraan untung Rp 2.500.000".
 *
 * Placeholder BUKAN nilai. Yang terbaca admin adalah tiga kotak kosong dengan
 * contoh di dalamnya, dan dua dari tiga contoh itu bahkan dikarang: tidak ada
 * paket, tidak ada RAB, dan tidak ada tanggal mana pun yang menyebut 500.000
 * atau 3.000.000. Kotak kosong lalu diisi angka dari ingatan — dan laporan
 * keuntungan memakai angka yang tidak pernah disetujui siapa pun.
 *
 * Urutan kerja di lapangan menentukan mana yang sah: RAB & itinerary disusun
 * DULU, nama paketnya menyusul. Jadi angka yang sah ada di RAB, dan layar ini
 * mengikutinya. "Mengikuti" di sini berarti dua hal sekaligus, dan keduanya
 * diuji di bawah:
 *
 *   1. Ketiga kotaknya BENAR-BENAR BERISI angka RAB — bukan menyarankannya.
 *   2. Admin tetap bisa mengambil alih, karena rombongan yang disepakati
 *      dengan harga lain memang ada. Yang dilarang cuma menyimpang TANPA
 *      DISENGAJA.
 */
function adminAngka(): User
{
    $role = Role::create(['name' => 'uji-angka-'.uniqid(), 'description' => 'Peran uji angka semi otomatis']);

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

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');

    /*
     | Angkanya sengaja memakai angka RAB sungguhan dari layar Susun RAB yang
     | dipotret: harga jual Rp 24.000, modal per kepala Rp 20.000, 14 peserta.
     | Angka bulat karangan membuat uji ini lolos walau pembulatan atau
     | pemisah ribuannya salah.
     */
    config()->set('uji.angka.paket_rab', [
        'id' => 88, 'kode' => 'RAB-2610-TUSA', 'judul' => 'Open Trip Tumpak Sewu',
        'status' => 'disetujui', 'status_label' => 'Disetujui', 'disetujui' => true,
        'jenis' => 'open', 'jenis_label' => 'Open Trip', 'per_keberangkatan' => true,
        'angka' => ['harga_jual' => 24_000, 'harga_modal' => 20_000, 'biaya_tetap' => 0],
    ]);
    config()->set('uji.angka.paket_harga', 24_000);

    cache()->forget('orcha.rujukan');
    cache()->forget('orcha.rab.siap-pendaftaran');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'paket_wisata' => [
                    [
                        'id' => 5, 'nama' => 'Open Trip Tumpak Sewu', 'kategori' => 'open_trip',
                        'harga' => config('uji.angka.paket_harga'), 'harga_modal' => 0,
                        'tanggal_berangkat' => '2026-12-28', 'keberangkatan' => [],
                        'rab' => config('uji.angka.paket_rab'),
                    ],
                    [
                        // Paket tanpa RAB dan tanpa harga: jalur "belum berharga".
                        'id' => 9, 'nama' => 'Private Trip Premium', 'kategori' => 'private_trip',
                        'harga' => 0, 'harga_modal' => 0,
                        'tanggal_berangkat' => null, 'keberangkatan' => [], 'rab' => null,
                    ],
                ],
            ]]);
        }

        if (str_contains($permintaan->url(), '/rab/siap-pendaftaran')) {
            return Http::response(['data' => [[
                'id' => 31, 'kode' => 'RAB-2612-ABCD', 'judul' => 'Study Tour SMA 1 Jogja',
                'jenis' => 'private', 'jenis_label' => 'Private Trip',
                'nama_pelanggan' => 'Bu Siti', 'whatsapp' => '081234567890', 'email' => null,
                'jumlah_peserta' => 17,
                'tanggal_mulai' => '2026-12-20', 'tanggal_teks' => '20 Des 2026',
                'harga_jual' => 812_500, 'harga_modal' => 541_250, 'biaya_tetap' => 3_000_000,
                'modal_total' => 11_500_000, 'untung' => 1_250_000,
                'travel_package_id' => null, 'paket_nama' => null, 'paket_kategori' => null,
            ]]]);
        }

        return Http::response(['data' => ['kode' => 'OT-2612-ROMB01']], 201);
    });
});

test('memilih paket MENGISI ketiga kotak uang dari RAB paketnya', function () {
    /*
     | Inti cacatnya. Sebelum ini memilih paket tidak menyentuh ketiga kotak
     | itu sama sekali — hanya RAB yang dipilih tangan yang mengisinya — jadi
     | open trip, yang justru tidak punya RAB untuk dipilih, selalu masuk
     | dengan tiga kotak kosong.
     */
    Livewire::actingAs(adminAngka())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->assertSet('hargaJual', '24.000')
        ->assertSet('hargaModal', '20.000')
        /*
         | Biaya tetap RAB ini Rp 0, dan nol itu DITULIS "0".
         |
         | keRupiah() menampilkan nol sebagai kosong — benar untuk isian
         | opsional, karena di sana kosong berarti "tidak diisi". Di sini
         | kotaknya terkunci: kosong + tidak bisa diketik terbaca sebagai layar
         | rusak, dan artinya pun berbeda. "0" mengatakan yang sebenarnya
         | disebut RAB-nya.
         */
        ->assertSet('biayaTetap', '0')
        ->assertSee('menyebut Rp 0');
});

test('kotaknya terkunci dan menyebut RAB-nya, bukan memajang contoh abu-abu', function () {
    Livewire::actingAs(adminAngka())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->assertSee('RAB-2610-TUSA')
        ->assertSee('Terisi dari')
        // Angka karangan yang dulu jadi placeholder tidak boleh ada lagi.
        ->assertDontSee('placeholder="3.000.000"', false)
        ->assertDontSee('placeholder="500.000"', false);
});

test('kotak terkunci memakai readonly, BUKAN disabled', function () {
    /*
     | Bentuk lamanya @disabled, dan disabled punya tiga akibat yang tidak
     | diinginkan sekaligus: nilainya tidak ikut terkirim pada pengiriman
     | borang biasa, isinya tidak bisa diseleksi — jadi harga yang mau
     | dibacakan ke pelanggan di WhatsApp harus diketik ulang tangan — dan
     | kotaknya tidak bisa difokus, jadi yang memakai pembaca layar atau Tab
     | melewatinya tanpa pernah tahu angkanya ada.
     |
     | Diuji di MARKUP-nya, bukan lewat ->call('simpan'): Livewire menyetel
     | propertinya langsung, jadi disabled maupun readonly sama-sama terkirim
     | di uji — dan uji yang mengaku menjaga ini lewat simpan() akan tetap
     | hijau sesudah readonly diganti disabled kembali.
     */
    $html = Livewire::actingAs(adminAngka())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->html();

    // Ketiga kotak uangnya terkunci.
    expect(substr_count($html, 'readonly'))->toBeGreaterThanOrEqual(3,
        'kotak uang yang terkunci tidak memakai readonly');

    foreach (['hargaJual', 'hargaModal', 'biayaTetap'] as $medan) {
        expect($html)->toMatch('/wire:model\.blur="'.$medan.'"[^>]*\breadonly\b/',
            "kotak {$medan} tidak readonly saat angkanya datang dari RAB");
        expect($html)->not->toMatch('/wire:model\.blur="'.$medan.'"[^>]*\bdisabled\b/',
            "kotak {$medan} memakai disabled — angkanya tidak bisa disalin maupun difokus");
    }
});

test('angka RAB benar-benar terkirim ke Orcha', function () {
    Livewire::actingAs(adminAngka())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->set('jumlahPeserta', 14)
        ->call('simpan')
        ->assertHasNoErrors();

    $kiriman = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => $p->method() === 'POST' && str_ends_with($p->url(), '/pendaftaran'))
        ?->data();

    expect($kiriman['harga_jual'] ?? null)->toBe(24_000)
        ->and($kiriman['harga_modal'] ?? null)->toBe(20_000);
});

test('admin bisa mengambil alih ketiganya, lalu kembali mengikuti RAB', function () {
    /*
     | Rombongan yang disepakati dengan harga lain memang ada — dan tanpa
     | jalan mengetiknya, admin akan memakai layar lain atau tidak
     | mencatatnya sama sekali. Yang dilarang menyimpang TANPA DISENGAJA,
     | bukan menyimpang.
     */
    $uji = Livewire::actingAs(adminAngka())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5');

    expect($uji->instance()->angkaTerkunci())->toBeTrue('kotaknya seharusnya terkunci saat ada RAB');

    $uji->call('ubahAngkaManual')
        ->set('hargaJual', '30.000');

    expect($uji->instance()->angkaTerkunci())->toBeFalse('setelah diambil alih, kotaknya harus terbuka');

    // Mengambil alih TIDAK boleh ditimpa lagi oleh pengisian otomatis.
    $uji->set('jumlahPeserta', 9)->assertSet('hargaJual', '30.000');

    $uji->call('pakaiAngkaOtomatis')
        ->assertSet('hargaJual', '24.000')
        ->assertSet('hargaModal', '20.000');
});

test('melepas RAB membuat angkanya jadi milik admin, tidak ditimpa angka paket', function () {
    /*
     | lepasRab() sejak dulu MEMBIARKAN angka yang tersalin — itu memang
     | gunanya: yang melepas RAB sedang mengatakan rombongan ini berbeda.
     | Sejak angkanya diisi sendiri, membiarkannya saja tidak cukup; tanpa
     | tanda bahwa kepemilikannya berpindah, sentuhan berikutnya di layar
     | menimpanya dengan angka paket dan kesepakatannya hilang tanpa tanda.
     */
    $uji = Livewire::actingAs(adminAngka())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '31')
        ->assertSet('hargaJual', '812.500')
        ->call('lepasRab')
        ->set('paketId', '5');

    $uji->assertSet('hargaJual', '812.500')
        ->assertSet('biayaTetap', '3.000.000');

    expect($uji->instance()->angkaTerkunci())->toBeFalse();
});

test('harga paket yang BERBEDA dari RAB-nya disebut, tidak dipilih diam-diam', function () {
    /*
     | Keduanya seharusnya angka yang sama: satu dibaca pelanggan di website,
     | satu disetujui di RAB. Layar yang memilih sendiri salah satunya membuat
     | kelupaan memperbarui hidup berbulan-bulan tanpa ada yang tahu.
     */
    config()->set('uji.angka.paket_harga', 27_500);
    cache()->forget('orcha.rujukan');

    Livewire::actingAs(adminAngka())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->assertSee('Harga paket dan harga RAB berbeda')
        ->assertSee('Rp 27.500')
        ->assertSee('Rp 24.000')
        // Yang dipakai angka RAB-nya, bukan harga website.
        ->assertSet('hargaJual', '24.000');
});

test('paket yang memang belum berharga tetap meminta diisi, tanpa angka karangan', function () {
    Livewire::actingAs(adminAngka())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->assertSet('hargaJual', '')
        // Tuntunannya pindah ke DALAM kotaknya 23 Des 2026 ("untuk pita teks
        // hilang kan saja supaya clean"). Yang dijaga tetap sama: kotak uang
        // yang kosong tidak boleh membisu — kalau placeholder ini ikut hilang,
        // admin melihat kotak kosong tanpa satu pun petunjuk kenapa.
        ->assertSee('placeholder="Harga rundingannya"', escape: false)
        ->assertDontSee('belum berharga di sistem');
});

test('harga yang DIKETIK tangan tidak ditimpa saat paketnya diganti', function () {
    /*
     | Lubang yang terbuka justru OLEH pengisian otomatis, dan ditemukan saat
     | mencari cacat sendiri sesudah fiturnya jadi.
     |
     | Paket 9 belum berharga dan tidak punya RAB, jadi ketiga kotaknya
     | terbuka dan admin mengetik harga rundingan di sana — harga yang sudah
     | disebutkan ke pelanggan lewat WhatsApp. Berpindah ke paket 5, yang
     | punya RAB, dan isiAngkaOtomatis() akan menimpanya karena angkaManual
     | masih false. Tidak ada galat dan tidak ada peringatan; yang berubah
     | cuma tagihannya.
     |
     | Mengetik tangan karena itu MEMINDAHKAN kepemilikan angkanya ke admin.
     | Jalan pulangnya tetap ada dan disebut di layar: "Ikuti ... lagi".
     */
    $uji = Livewire::actingAs(adminAngka())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '9')
        ->set('hargaJual', '1.750.000')
        ->set('paketId', '5');

    $uji->assertSet('hargaJual', '1.750.000');

    expect($uji->instance()->angkaTerkunci())->toBeFalse();

    // Dan jalan pulangnya benar-benar bekerja.
    $uji->call('pakaiAngkaOtomatis')->assertSet('hargaJual', '24.000');
});
