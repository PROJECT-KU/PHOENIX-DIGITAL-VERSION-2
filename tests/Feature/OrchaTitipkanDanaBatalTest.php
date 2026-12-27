<?php

/**
 * "Titipkan saldonya" di layar detail pembatalan — jalurnya dibetulkan.
 *
 * Tombolnya sudah ada sejak 27 Desember 2026 pagi, tetapi menembak endpoint
 * yang SALAH: `/saldo`, yaitu pencatatan titipan MANUAL. Titipannya memang
 * lahir — dan baris pembatalannya tidak ditandai sama sekali. Dua akibatnya
 * nyata, dan keduanya diam:
 *
 *   1. Pembatalan yang sudah beres terbaca SELAMANYA sebagai "belum
 *      dikembalikan" (`nominal_dikembalikan` tetap null), jadi ia terus
 *      muncul di daftar yang perlu ditindak. Admin yang membukanya lagi
 *      melihat tombolnya masih ada dan menekannya lagi.
 *
 *   2. Yang berarti DUA baris titipan bernilai penuh untuk satu pembatalan.
 *      Uang yang tidak pernah ada, tercatat sebagai janji kepada pelanggan —
 *      dan janji itulah yang dibaca saat ia menagih.
 *
 * Sekarang lewat jalur pengembalian yang sama dengan transfer, dengan
 * cara='saldo'. Orcha yang menautkan keduanya dan menolak yang kedua.
 */

use App\Livewire\Pages\Admin\Orcha\Pembatalan\OrchaPembatalanDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function tdbAdmin(): User
{
    $peran = Role::create(['name' => 'uji-tdb-'.uniqid(), 'description' => 'Peran uji titip batal']);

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

function tdbData(array $ubah = []): array
{
    return array_merge([
        'id' => 11,
        'kode_pendaftaran' => 'OT-0309-K7QMXV',
        'jenis' => 'open_trip',
        'jenis_label' => 'Open Trip',
        'nama_pemohon' => 'Budi Santoso',
        'whatsapp' => '081234567890',
        'email' => 'budi@contoh.test',
        'alasan' => 'kondisi_kesehatan',
        'alasan_label' => 'Kondisi kesehatan',
        'penjelasan' => null,
        'jumlah_dibatalkan' => 2,
        'status' => 'disetujui',
        'status_label' => 'Disetujui',
        'catatan_admin' => null,
        'potongan_ditetapkan' => 600000,
        'rekening' => ['bank' => 'BCA', 'nomor' => '1234567890', 'atas_nama' => 'Budi Santoso'],
        'pesanan' => [
            'jenis' => 'open_trip', 'nama' => 'Budi Santoso', 'whatsapp' => '081234567890',
            'email' => 'budi@contoh.test', 'status' => 'dp_masuk', 'status_label' => 'DP Masuk',
            'keterangan' => 'Open Trip Bromo', 'mulai' => '2027-01-20',
            'jumlah_peserta' => 2, 'durasi_label' => null,
        ],
        'pembayaran' => [],
        'perkiraan' => [
            'jenis' => 'open_trip', 'sebagian' => false,
            'peserta' => 2, 'dibatalkan' => 2, 'bagian' => 1500000, 'bagian_teks' => 'Rp 1.500.000',
            'total' => 2000000, 'total_teks' => 'Rp 2.000.000',
            'dibayar' => 1500000, 'dibayar_teks' => 'Rp 1.500.000',
            'sisa_tagihan' => 500000, 'sisa_tagihan_teks' => 'Rp 500.000',
            'dapat_dikembalikan' => 1500000,
            'persen' => 40, 'potongan' => 600000, 'potongan_teks' => 'Rp 600.000',
            'usulan' => 600000, 'usulan_teks' => 'Rp 600.000',
            'kembali' => 900000, 'kembali_teks' => 'Rp 900.000',
            'ditetapkan' => 600000,
            'batas' => 'lebih dari 14 hari sebelum berangkat',
            'jam_tersisa' => 600, 'lewat' => false,
        ],
        'pengembalian' => [
            'nominal' => null, 'nominal_teks' => null, 'pada' => null,
            'bukti' => null, 'dicatat_oleh' => null, 'tercatat' => false,
            'cara' => 'transfer', 'disimpan_jadi_titipan' => false, 'titipan_id' => null,
        ],
        'dibuat_pada' => '2026-12-22T11:30:00+07:00',
    ], $ubah);
}

function tdbPasang(array $ubah = []): void
{
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    config()->set('uji.tdb', tdbData($ubah));
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => []]);
        }

        if ($permintaan->method() === 'POST' && str_contains($permintaan->url(), '/pengembalian')) {
            return Http::response(['pesan' => 'Dananya disimpan sebagai titipan atas nama pemohon.']);
        }

        return Http::response(['data' => config('uji.tdb')]);
    });
}

test('titipkan saldo menembak jalur pengembalian, bukan pencatatan titipan manual', function () {
    tdbPasang();

    Livewire::actingAs(tdbAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 11])
        ->call('titipkanSaldo');

    /*
     | Yang diperiksa ALAMAT dan MUATANNYA. Penjaga yang cuma memeriksa
     | "ada permintaan terkirim" tetap hijau pada jalur lama — dan jalur
     | lama itulah cacatnya.
     */
    Http::assertSent(function ($permintaan) {
        return $permintaan->method() === 'POST'
            && str_contains($permintaan->url(), '/pembatalan/11/pengembalian')
            && (int) ($permintaan->data()['nominal_dikembalikan'] ?? 0) === 900000
            && ($permintaan->data()['cara'] ?? null) === 'saldo';
    });

    // Dan TIDAK lewat pencatatan manual, yang tidak menautkan apa pun.
    Http::assertNotSent(fn ($permintaan) => str_ends_with($permintaan->url(), '/saldo'));
});

test('tidak menitipkan apa pun kalau angkanya belum tersimpan', function () {
    /*
     | Menitipkan angka yang belum disimpan berarti titipannya dan
     | pengajuannya menyebut dua jumlah berbeda — dan yang dibaca pelanggan
     | saat menagih adalah yang lebih besar.
     */
    tdbPasang();

    $layar = Livewire::actingAs(tdbAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 11])
        // Potongan diubah di layar tanpa disimpan.
        ->set('potongan', '100.000')
        ->call('titipkanSaldo');

    $layar->assertDispatched('toast-error');

    Http::assertNotSent(fn ($permintaan) => str_contains($permintaan->url(), '/pengembalian'));
});

test('kartu pengembalian menyebut "disimpan jadi titipan", bukan "sudah ditransfer"', function () {
    /*
     | Kalimat yang salah di sini merugikan sungguhan: admin berikutnya
     | membaca "Sudah ditransfer" lalu mencari mutasi rekening yang memang
     | tidak akan pernah ada, dan kalau tidak ketemu ia mentransfernya —
     | untuk kedua kalinya.
     */
    tdbPasang(['pengembalian' => [
        'nominal' => 900000, 'nominal_teks' => 'Rp 900.000',
        'pada' => '2026-12-27', 'bukti' => null, 'dicatat_oleh' => 'Admin Uji',
        'tercatat' => true, 'cara' => 'saldo',
        'disimpan_jadi_titipan' => true, 'titipan_id' => 42,
    ]]);

    $html = Livewire::actingAs(tdbAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 11])
        ->html();

    /*
     | Diperiksa pada BLOK JEJAKNYA saja, bukan seluruh halaman.
     |
     | Borang pencatatan transfer tetap berdiri di bawahnya — admin masih
     | boleh mencatat transfer sungguhan nanti — jadi kata "Tanggal transfer"
     | memang masih ada di halaman, sebagai label isian. Memeriksa seluruh
     | halaman membuat penjaga ini merah atas sesuatu yang benar.
     */
    /*
     | Dicari lewat bentuk MARKAHNYA, bukan nama kelasnya.
     |
     | strpos($html, 'pb-jejak') menemukan ATURAN GAYANYA lebih dulu — blok
     | <style> berdiri jauh di atas markah. Potongannya lalu berisi CSS, dan
     | penjaganya merah atas sesuatu yang benar. Jebakan ini sudah menggigit
     | beberapa kali di repo ini.
     */
    $awal = strpos($html, '<div class="pb-jejak">');
    expect($awal)->not->toBeFalse('blok jejak pengembalian tidak tergambar');

    $akhir = strpos($html, '<div class="dsb-rak pb-medan-rak">');
    expect($akhir)->not->toBeFalse('penanda akhir blok jejak tidak ada');
    expect($akhir)->toBeGreaterThan($awal);

    $jejak = substr($html, $awal, $akhir - $awal);

    expect($jejak)->toContain('Disimpan jadi titipan');
    expect($jejak)->not->toContain('Sudah ditransfer');
    expect($jejak)->not->toContain('Tanggal transfer');
    expect($jejak)->toContain('Tanggal dicatat');

    // Dan ada jalan ke tempat uangnya sekarang berada, tersaring ke kodenya —
    // tanpa itu admin mencari buktinya sampai menyerah.
    expect($html)->toContain('Lihat titipannya');
    expect($html)->toContain('cari=OT-0309-K7QMXV');
});

test('tombol titipkan hilang begitu dananya sudah dititipkan', function () {
    // Tombol yang tetap muncul mengundang tekanan kedua, dan tekanan kedua
    // dulu melahirkan titipan kedua bernilai penuh.
    tdbPasang(['pengembalian' => [
        'nominal' => 900000, 'nominal_teks' => 'Rp 900.000',
        'pada' => '2026-12-27', 'bukti' => null, 'dicatat_oleh' => 'Admin Uji',
        'tercatat' => true, 'cara' => 'saldo',
        'disimpan_jadi_titipan' => true, 'titipan_id' => 42,
    ]]);

    $html = Livewire::actingAs(tdbAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 11])
        ->html();

    expect($html)->not->toContain('data-action="titipkanSaldo"');
});

test('kartu pengembalian yang DITRANSFER tetap berbunyi seperti semula', function () {
    // Jalur lama tidak boleh ikut berubah kalimatnya hanya karena ada jalur
    // kedua — itu yang dibaca pada ribuan baris pembatalan yang sudah ada.
    tdbPasang(['pengembalian' => [
        'nominal' => 900000, 'nominal_teks' => 'Rp 900.000',
        'pada' => '2026-12-27', 'bukti' => '/berkas/bukti.webp', 'dicatat_oleh' => 'Admin Uji',
        'tercatat' => true, 'cara' => 'transfer',
        'disimpan_jadi_titipan' => false, 'titipan_id' => null,
    ]]);

    $html = Livewire::actingAs(tdbAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 11])
        ->html();

    /*
     | Dicari lewat bentuk MARKAHNYA, bukan nama kelasnya.
     |
     | strpos($html, 'pb-jejak') menemukan ATURAN GAYANYA lebih dulu — blok
     | <style> berdiri jauh di atas markah. Potongannya lalu berisi CSS, dan
     | penjaganya merah atas sesuatu yang benar. Jebakan ini sudah menggigit
     | beberapa kali di repo ini.
     */
    $awal = strpos($html, '<div class="pb-jejak">');
    expect($awal)->not->toBeFalse('blok jejak pengembalian tidak tergambar');

    $akhir = strpos($html, '<div class="dsb-rak pb-medan-rak">');
    expect($akhir)->not->toBeFalse('penanda akhir blok jejak tidak ada');
    expect($akhir)->toBeGreaterThan($awal);

    $jejak = substr($html, $awal, $akhir - $awal);

    expect($jejak)->toContain('Sudah ditransfer');
    expect($jejak)->toContain('Tanggal transfer');
    expect($jejak)->not->toContain('Disimpan jadi titipan');
});
