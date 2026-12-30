<?php

/**
 * Layar Titipan Saldo: melimpahkan titipan ke orang lain.
 *
 * Akhir KEEMPAT sebuah titipan, diminta pemilik proyek 30 Desember 2026:
 * Joko punya titipan, saudaranya Biwi punya pesanan SENDIRI, dan Joko
 * memperbolehkan titipannya dipakai Biwi. Titipan terikat ke nomor WhatsApp,
 * jadi tanpa tombol ini admin memilih salah satu dari dua jalan pintas yang
 * keduanya merusak: menulis nomor Joko sebagai kontak pesanan Biwi (semua
 * pengingat dan kabar keberangkatan Biwi dikirim ke Joko), atau mencatat
 * titipan kedua atas nama Biwi tanpa menutup punya Joko (uang yang cuma ada
 * sekali tercatat dua kali).
 *
 * Yang dijaga di sini — dan yang TIDAK:
 *
 *   Dijaga: tombolnya menembak jalur PELIMPAHAN, buktinya terkirim dengan
 *   nama medan yang benar, pagar nominal dan pagar nomor-sama berjalan
 *   sebelum satu pun permintaan dikirim, dan baris yang sudah berakhir tidak
 *   menawarkan tombol apa pun.
 *
 *   TIDAK dijaga di sini: bahwa uangnya benar-benar berpindah tanpa
 *   berlipat. Itu di Orcha, di LimpahanTitipanTest — dan memang di sanalah
 *   tempatnya, karena muatan Livewire bisa dikirim tanpa pernah melewati
 *   borang ini.
 */

use App\Livewire\Pages\Admin\Orcha\Saldo\OrchaSaldoList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function oltAdmin(): User
{
    $peran = Role::create(['name' => 'uji-olt-'.uniqid(), 'description' => 'Peran uji limpahan titipan']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $peran->permissions()->attach($izin->id);

    $pengguna = User::factory()->create(['role_id' => $peran->id]);

    EmployeeDetail::create([
        'user_id' => $pengguna->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $pengguna->fresh();
}

/** Satu baris titipan milik JOKO, dalam bentuk yang dikirim Orcha. */
function oltBaris(array $ubah = []): array
{
    return array_merge([
        'id' => 7, 'whatsapp' => '081234567890', 'nama' => 'Joko',
        'nominal' => 2000000, 'nominal_teks' => 'Rp 2.000.000',
        'asal_kode' => 'OT-2412-JOKO01', 'alasan' => 'Rombongan berkurang 2 orang',
        'terpakai' => false, 'terpakai_kode' => null, 'terpakai_pada' => null,
        'dikembalikan' => false, 'dikembalikan_pada' => null,
        'dikembalikan_nominal' => null, 'dikembalikan_nominal_teks' => null,
        'dikembalikan_cara' => null, 'dikembalikan_ke' => null, 'dikembalikan_oleh' => null,
        'dilimpahkan' => false, 'dilimpahkan_pada' => null,
        'dilimpahkan_nominal' => null, 'dilimpahkan_nominal_teks' => null,
        'dilimpahkan_ke' => null, 'dilimpahkan_ke_nama' => null,
        'dilimpahkan_bukti' => null, 'dilimpahkan_oleh' => null,
        'dari_limpahan' => false, 'limpahan_dari' => null,
        'limpahan_dari_nama' => null, 'limpahan_dari_id' => null,
        'keadaan' => 'tersedia', 'minta_kembali' => false, 'mengendap' => false, 'umur_hari' => 10,
        'dicatat_oleh' => 'admin uji', 'dibuat_pada' => '2026-12-20T09:00:00+07:00',
    ], $ubah);
}

/**
 * Wadah yang IKUT TERISI sesudah dikembalikan — karena itu ArrayObject, bukan
 * array: array disalin saat dikembalikan, jadi uji yang memegangnya akan
 * selamanya melihat nol permintaan walau permintaannya benar-benar dikirim.
 * Penjaga yang lolos hampa, persis bentuk yang paling sulit terlihat.
 *
 * @return ArrayObject<int, array{jalur: string, medan: array<int, string>, data: array<string, mixed>}>
 */
function oltPasang(array $daftar): ArrayObject
{
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    $terkirim = new ArrayObject;

    Http::fake(function ($permintaan) use ($daftar, $terkirim) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => []]);
        }

        if ($permintaan->method() === 'POST'
            && (str_contains($permintaan->url(), 'limpahkan')
                || str_contains($permintaan->url(), 'batal-limpahan'))) {
            $terkirim[] = [
                'jalur' => $permintaan->url(),
                // Muatan berkas datang sebagai multipart; yang dibaca di sini
                // namanya saja, karena itulah yang pernah salah.
                'medan' => collect($permintaan->data())->pluck('name')->all(),
                'data' => $permintaan->data(),
            ];

            return Http::response(['pesan' => 'Oke.'], 200);
        }

        return Http::response([
            'data' => $daftar,
            'meta' => ['halaman' => 1, 'per_halaman' => 10, 'total' => count($daftar),
                'halaman_terakhir' => 1, 'ringkasan' => [
                    'tersedia_nominal' => 2000000, 'tersedia_teks' => 'Rp 2.000.000',
                    'tersedia_jumlah' => 1, 'orang' => 1,
                ]],
        ]);
    });

    return $terkirim;
}

test('baris yang masih bisa dipakai menawarkan tombol limpahkan', function () {
    oltPasang([oltBaris()]);

    $html = Livewire::actingAs(oltAdmin())->test(OrchaSaldoList::class)->html();

    expect($html)->toContain('wire:click="bukaLimpahkan(7)"')
        ->toContain('Limpahkan titipan Rp 2.000.000 ke orang lain');
});

test('baris yang SUDAH berakhir tidak menawarkan tombol limpahkan', function (array $ubah) {
    /*
     | Ketiga akhir diuji sekaligus. Yang berbahaya kalau tombolnya tetap
     | tergambar bukan tombolnya sendiri — Orcha menolaknya — melainkan
     | bahwa admin PERCAYA uang itu masih bisa dipindahkan, lalu menjanjikannya
     | ke pelanggan di telepon sebelum tahu bahwa tidak bisa.
     */
    oltPasang([oltBaris($ubah)]);

    $html = Livewire::actingAs(oltAdmin())->test(OrchaSaldoList::class)->html();

    expect($html)->not->toContain('wire:click="bukaLimpahkan(7)"');
})->with([
    'terpakai' => [['terpakai' => true, 'terpakai_kode' => 'OT-2412-LAIN01', 'keadaan' => 'terpakai']],
    'dikembalikan' => [['dikembalikan' => true, 'dikembalikan_nominal_teks' => 'Rp 2.000.000',
        'dikembalikan_ke' => 'BCA 123 a.n. Joko', 'keadaan' => 'dikembalikan']],
    'dilimpahkan' => [['dilimpahkan' => true, 'dilimpahkan_nominal_teks' => 'Rp 2.000.000',
        'dilimpahkan_ke' => '081299990000', 'dilimpahkan_ke_nama' => 'Biwi', 'keadaan' => 'dilimpahkan']],
]);

test('baris yang sudah dilimpahkan membacakan ke SIAPA uangnya pergi', function () {
    /*
     | Satu-satunya hal yang membedakan keadaan ini dari "terpakai" di mata
     | admin yang sedang mencari ke mana uang seseorang pergi. Lencana
     | "Dilimpahkan" tanpa nama penerimanya memaksa admin membuka Orcha
     | untuk menjawab pertanyaan yang sedang ditanyakan di telepon.
     */
    oltPasang([oltBaris([
        'dilimpahkan' => true, 'keadaan' => 'dilimpahkan',
        'dilimpahkan_nominal_teks' => 'Rp 2.000.000',
        'dilimpahkan_ke' => '081299990000', 'dilimpahkan_ke_nama' => 'Biwi',
        'dilimpahkan_pada' => '2026-12-30T10:00:00+07:00',
    ])]);

    $html = Livewire::actingAs(oltAdmin())->test(OrchaSaldoList::class)->html();

    expect($html)->toContain('>Dilimpahkan<')
        ->toContain('ke Biwi');
});

test('baris yang LAHIR dari pelimpahan membacakan dari siapa, dan bisa dipulangkan', function () {
    /*
     | Titipan atas nama orang yang tidak pernah memesan apa pun selalu
     | memancing pertanyaan yang sama — "uang ini dari siapa". Dijawab di
     | barisnya, bukan ditinggalkan untuk dicari.
     */
    oltPasang([oltBaris([
        'id' => 9, 'whatsapp' => '081299990000', 'nama' => 'Biwi',
        'dari_limpahan' => true, 'limpahan_dari' => '081234567890',
        'limpahan_dari_nama' => 'Joko', 'limpahan_dari_id' => 7,
    ])]);

    $html = Livewire::actingAs(oltAdmin())->test(OrchaSaldoList::class)->html();

    expect($html)->toContain('>Limpahan<')
        ->toContain('dari Joko')
        ->toContain('data-action="batalLimpahan"')
        // Dialognya menyebut KEPADA SIAPA uangnya pulang. "Apakah Anda
        // yakin?" membuat orang menekan Ya untuk baris yang salah.
        ->toContain('Pulangkan Rp 2.000.000 ke Joko?');
});

test('titipan biasa tidak menawarkan pembatalan pelimpahan', function () {
    oltPasang([oltBaris()]);

    $html = Livewire::actingAs(oltAdmin())->test(OrchaSaldoList::class)->html();

    expect($html)->not->toContain('data-action="batalLimpahan"');
});

test('pelimpahan terkirim ke jalurnya, lengkap dengan bukti izinnya', function () {
    /*
     | Nama medan berkasnya ikut dituntut, dan itu lahir dari cacat yang
     | bentuknya sudah dikenal: OrchaClient menamai berkas 'gambar' kalau
     | tidak disebut lain, sedangkan Orcha membacanya sebagai 'bukti'.
     | Akibatnya permintaan yang JELAS membawa berkas ditolak dengan "bukti
     | izin wajib diisi" — galat yang benar menurut server dan tidak masuk
     | akal menurut admin yang baru saja memilih berkasnya.
     */
    $terkirim = oltPasang([oltBaris()]);

    Livewire::actingAs(oltAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaLimpahkan', 7)
        ->set('limpah.ke_nama', 'Biwi')
        ->set('limpah.ke_whatsapp', '081299990000')
        ->set('limpahBukti', UploadedFile::fake()->image('izin-joko.jpg'))
        ->call('limpahkan')
        ->assertHasNoErrors();

    expect(count($terkirim))->toBe(1);
    expect($terkirim[0]['jalur'])->toContain('/saldo/7/limpahkan');
    expect($terkirim[0]['medan'])->toContain('bukti');
});

test('nominalnya diisi PENUH saat panelnya dibuka', function () {
    /*
     | Hampir semua pelimpahan melimpahkan seluruhnya. Kolom kosong pada
     | angka uang memaksa admin mengetik ulang angka yang sudah terbaca di
     | barisnya sendiri — dan setiap pengetikan ulang angka uang adalah
     | peluang salah ketik yang tidak perlu ada.
     */
    oltPasang([oltBaris()]);

    Livewire::actingAs(oltAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaLimpahkan', 7)
        ->assertSet('limpahNominal', '2.000.000')
        // Penerimanya justru DIBIARKAN kosong: ini satu-satunya medan yang
        // tidak boleh ditebak, karena menebaknya berarti menebak kepada
        // siapa uang orang berpindah.
        ->assertSet('limpah.ke_nama', '')
        ->assertSet('limpah.ke_whatsapp', '');
});

test('bukti izinnya wajib, dan tanpanya tidak ada yang dikirim', function () {
    /*
     | Inilah pengamannya — bukan dialog konfirmasinya, dan bukan kode klaim
     | yang sempat diusulkan. Kode adalah surat bawa: siapa pun yang
     | membacanya membelanjakan uang Joko, dan ia tidak bisa dicabut setelah
     | terlihat.
     */
    $terkirim = oltPasang([oltBaris()]);

    Livewire::actingAs(oltAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaLimpahkan', 7)
        ->set('limpah.ke_nama', 'Biwi')
        ->set('limpah.ke_whatsapp', '081299990000')
        ->call('limpahkan')
        ->assertHasErrors(['limpahBukti' => 'required']);

    expect(count($terkirim))->toBe(0);
});

test('nomor penerima yang sama dengan pemiliknya ditahan sebelum dikirim', function () {
    /*
     | Dikirim dalam ejaan yang BERBEDA ("0812-3456-7890" vs "081234567890")
     | supaya yang diuji perbandingan angkanya, bukan perbandingan teks apa
     | adanya — orang yang sama menulis nomornya dengan kedua ejaan itu.
     |
     | Ditahan di layar, bukan dibiarkan jatuh ke Orcha: pagar yang
     | MENENTUKAN tetap di sana, tetapi tanpa pagar di sini admin menunggu
     | satu perjalanan ke server untuk mengetahui bahwa ia salah ketik satu
     | digit.
     */
    $terkirim = oltPasang([oltBaris()]);

    Livewire::actingAs(oltAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaLimpahkan', 7)
        ->set('limpah.ke_nama', 'Joko')
        ->set('limpah.ke_whatsapp', '0812-3456-7890')
        ->set('limpahBukti', UploadedFile::fake()->image('izin.jpg'))
        ->call('limpahkan')
        ->assertHasErrors('limpah.ke_whatsapp');

    expect(count($terkirim))->toBe(0);
});

test('yang dilimpahkan tidak boleh lebih besar daripada barisnya', function () {
    $terkirim = oltPasang([oltBaris()]);

    Livewire::actingAs(oltAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaLimpahkan', 7)
        ->set('limpah.ke_nama', 'Biwi')
        ->set('limpah.ke_whatsapp', '081299990000')
        ->set('limpahNominal', '2.000.001')
        ->set('limpahBukti', UploadedFile::fake()->image('izin.jpg'))
        ->call('limpahkan')
        ->assertHasErrors('limpahNominal');

    expect(count($terkirim))->toBe(0);
});

test('pembatalan pelimpahan menembak jalurnya sendiri', function () {
    /*
     | Jalur TERSENDIRI, bukan hapus yang kebetulan namanya mirip. Menghapus
     | baris penerima akan menyisakan baris pemberi yang tertutup selamanya
     | dan uang yang lenyap dari kedua nomor.
     */
    $terkirim = oltPasang([oltBaris([
        'id' => 9, 'whatsapp' => '081299990000', 'nama' => 'Biwi',
        'dari_limpahan' => true, 'limpahan_dari' => '081234567890',
        'limpahan_dari_nama' => 'Joko', 'limpahan_dari_id' => 7,
    ])]);

    Livewire::actingAs(oltAdmin())
        ->test(OrchaSaldoList::class)
        ->call('batalLimpahan', 9);

    expect(count($terkirim))->toBe(1);
    expect($terkirim[0]['jalur'])->toContain('/saldo/9/batal-limpahan');
});

test('saringan keadaan memuat "sudah dilimpahkan"', function () {
    oltPasang([oltBaris()]);

    $html = Livewire::actingAs(oltAdmin())->test(OrchaSaldoList::class)->html();

    expect($html)->toContain('value="dilimpahkan"');
});
