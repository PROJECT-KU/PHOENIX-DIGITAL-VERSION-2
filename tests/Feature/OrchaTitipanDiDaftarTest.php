<?php

/**
 * Lencana titipan di DAFTAR pesanan — trip maupun sewa.
 *
 * Pintu semi-otomatis ketiga, dan yang terakhir. Tombol "Pakai titipan"
 * berdiri di halaman detail sejak 27 Desember 2026, dan itu menyelesaikan
 * separuh persoalan: ia bekerja untuk admin yang SUDAH membuka pesanan yang
 * tepat. Yang tidak diselesaikannya adalah bagaimana admin tahu pesanan mana
 * yang perlu dibuka. Tanpa lencana ini jawabannya "buka semuanya satu per
 * satu" — yang berarti tidak ada yang melakukannya, dan pelanggan menyetor
 * ulang penuh sementara titipannya menggantung.
 *
 * Yang dijaga: lencananya terbit dengan angkanya, tidak terbit saat nol,
 * kalimatnya BERBEDA untuk yang sudah dijanjikan kembali, dan pesanan batal
 * tidak menyebutnya sama sekali.
 */

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranList;
use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function otdAdmin(): User
{
    $peran = Role::create(['name' => 'uji-otd-'.uniqid(), 'description' => 'Peran uji titipan di daftar']);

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

/** Titipan seperti yang dikirim Orcha di tiap baris daftar. */
function otdTitipan(int $nominal, bool $janji = false, int $jumlah = 1): array
{
    return [
        'nominal' => $nominal,
        'nominal_teks' => 'Rp '.number_format($nominal, 0, ',', '.'),
        'jumlah' => $jumlah,
        'minta_kembali' => $janji,
    ];
}

function otdBarisTrip(int $id, array $ubah = []): array
{
    return array_merge([
        'id' => $id, 'kode' => 'OT-1711-A'.$id, 'nama' => 'Pemesan '.$id,
        'whatsapp' => '08120000000'.$id, 'email' => null,
        'jumlah_peserta' => 2, 'pendamping_gratis' => 0, 'peserta_dibayar' => 2,
        'peserta' => [], 'jemput_per_titik' => [],
        'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false, 'peserta_belum_isi' => [],
        'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo', 'titik_jemput' => []],
        'keberangkatan_id' => 11,
        'keberangkatan' => ['id' => 11, 'rentang_tanggal' => '4 – 6 Des 2026', 'aktif' => true],
        'tanggal_berangkat' => now()->addDays(20)->toDateString(),
        'hari_ke_berangkat' => 20, 'pengingat_pelunasan_pada' => null,
        'titik_jemput' => 'Terminal', 'catatan' => null, 'catatan_internal' => null,
        'status' => 'baru', 'status_label' => 'Baru',
        'riwayat_penggantian' => [], 'surat_penggantian' => null, 'surat_penggantian_pada' => null,
        'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-1711-A'.$id,
        'dibuat_pada' => now()->toIso8601String(),
        'tagihan' => [
            'total' => 4000000, 'total_teks' => 'Rp 4.000.000',
            'sudah' => 0, 'sudah_teks' => 'Rp 0',
            'sisa' => 4000000, 'sisa_teks' => 'Rp 4.000.000',
            'dp' => 1000000, 'dp_teks' => 'Rp 1.000.000', 'dp_persen' => 25,
            'lunas' => false, 'jenis_disarankan' => 'dp',
        ],
        'pembayaran' => [], 'pembatalan' => null, 'angsuran' => null,
        'titipan' => otdTitipan(0),
    ], $ubah);
}

function otdBarisSewa(int $id, array $ubah = []): array
{
    return array_merge([
        'id' => $id, 'kode' => 'SW-1711-'.$id, 'nama' => 'Penyewa '.$id,
        'whatsapp' => '08120000000'.$id,
        'kendaraan' => ['nama' => 'Avanza 2022 · AB 1234 CD', 'transmisi' => 'Matic'],
        'tanggal_mulai' => now()->addDays($id)->toDateString(),
        'tanggal_selesai' => now()->addDays($id + 2)->toDateString(),
        'jam_mulai' => '08:00', 'jam_selesai' => '17:00',
        'durasi_label' => '3 hari', 'dengan_sopir' => true,
        'status' => 'baru', 'status_label' => 'Baru',
        'estimasi_biaya' => 850000,
        'terlambat' => false, 'terlambat_menit' => 0,
        'dikembalikan_pada' => null, 'total_denda' => 0,
        'titipan' => otdTitipan(0),
    ], $ubah);
}

function otdPasang(array $daftar, string $jalur): void
{
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) use ($daftar) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['baru' => 'Baru', 'dp_masuk' => 'DP Masuk', 'batal' => 'Batal'],
                'status_penyewaan' => ['baru' => 'Baru', 'batal' => 'Batal'],
                'jenis_pembayaran' => ['dp' => 'DP'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
                'paket_wisata' => [],
            ]]);
        }

        return Http::response([
            'data' => $daftar,
            'meta' => ['halaman' => 1, 'halaman_terakhir' => 1, 'total' => count($daftar),
                'jumlah_tab' => ['semua' => count($daftar)]],
        ]);
    });
}

test('baris pendaftaran yang pemesannya punya titipan diberi lencananya', function () {
    otdPasang([
        otdBarisTrip(1, ['titipan' => otdTitipan(750000, jumlah: 2)]),
        otdBarisTrip(2),
    ], 'pendaftaran');

    $html = Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html();

    expect($html)->toContain('punya titipan Rp 750.000');
    // SATU lencana, bukan dua. Lencana pada baris yang tidak punya titipan
    // membuat seluruh penandanya berhenti berarti dalam sehari.
    //
    // Dihitung lewat MARKAHNYA, bukan lewat kalimatnya: kalimat yang sama
    // juga ada di atribut title, jadi satu lencana terhitung dua kali dan
    // penjaganya merah atas layar yang sebenarnya benar.
    expect(substr_count($html, 'style="--c: #0f766e"'))->toBe(1);
});

test('yang sudah dijanjikan kembali mendapat KALIMAT yang berbeda, bukan cuma warna', function () {
    /*
     | Menawarkan "pakai saja" atas uang yang sudah dijanjikan balik berarti
     | memakai uang yang sudah punya tujuan lain — dan yang mengetahuinya
     | belakangan adalah pelanggannya. Warna saja tidak cukup: admin yang
     | sedang terburu-buru membaca angkanya, bukan warnanya.
     */
    otdPasang([
        otdBarisTrip(1, ['titipan' => otdTitipan(500000, janji: true)]),
    ], 'pendaftaran');

    $html = Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html();

    expect($html)->toContain('menunggu dikembalikan')
        // Bentuk MARKAH, bukan kalimat: kalimat "punya titipan Rp 500.000"
        // memang ikut ada di atribut title lencana janji, dan penjaga yang
        // mencocokkannya akan merah atas layar yang benar.
        ->toContain('style="--c: #9a3412"')
        ->not->toContain('style="--c: #0f766e"');
});

test('baris tanpa titipan tidak menggambar apa pun', function () {
    otdPasang([otdBarisTrip(1)], 'pendaftaran');

    expect(Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html())
        ->not->toContain('bi-piggy-bank-fill');
});

test('kunci titipan yang TIDAK ADA sama sekali tidak melempar', function () {
    /*
     | Layar lama bisa saja menerima balasan Orcha versi sebelumnya — saat
     | penyebaran kedua repo tidak serempak, dan itu keadaan yang normal.
     | Halaman yang melempar karena kunci yang belum ada membuat seluruh
     | daftar pesanan hilang, bukan cuma lencananya.
     */
    $baris = otdBarisTrip(1);
    unset($baris['titipan']);

    otdPasang([$baris], 'pendaftaran');

    expect(Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html())
        ->not->toContain('bi-piggy-bank-fill');
});

test('daftar sewa mendapat penanda yang sama', function () {
    /*
     | Dua daftar, satu perlakuan. Penanda yang cuma ada di salah satunya
     | mengajari admin bahwa "tidak ada lencana" berarti "tidak punya
     | titipan" — kesimpulan yang benar di satu layar dan salah di
     | sebelahnya.
     */
    otdPasang([
        otdBarisSewa(1, ['titipan' => otdTitipan(400000)]),
        otdBarisSewa(2),
    ], 'penyewaan');

    $html = Livewire::actingAs(otdAdmin())->test(OrchaPenyewaanList::class)->html();

    expect($html)->toContain('Titipan Rp 400.000');
    // Satu baris berlencana dari dua baris. Dihitung lewat kelas pada
    // markah barisnya, bukan lewat nama kelas di mana pun — yang juga
    // muncul di lembar gayanya sendiri.
    expect(substr_count($html, 'class="sw-titipan"'))->toBe(1);
});

test('pesanan sewa yang BATAL tidak menyebut titipan sama sekali', function () {
    /*
     | Sama alasannya dengan sisa tagihan yang sudah lebih dulu disembunyikan
     | pada baris batal: tidak ada yang akan dibayar dari titipan itu, dan
     | menyebutnya di sana adalah tawaran untuk memakai uang pada pesanan
     | yang sudah tidak jalan.
     */
    otdPasang([
        otdBarisSewa(1, ['status' => 'batal', 'status_label' => 'Batal',
            'titipan' => otdTitipan(400000)]),
    ], 'penyewaan');

    expect(Livewire::actingAs(otdAdmin())->test(OrchaPenyewaanList::class)->html())
        ->not->toContain('Titipan Rp 400.000');
});

/** Menulis satu tangkapan pratinjau dari URL hidup. */
function otdTulis(string $nama, string $jalur, User $admin): void
{
    $halaman = test()->actingAs($admin)->get($jalur)->assertOk()->getContent();

    // Tanpa livewire.js, Alpine tidak jalan dan ketujuh angka keluar NOL —
    // bukan karena rapi, melainkan karena tidak ada yang terukur.
    expect($halaman)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/'.$nama.'.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman
    ));

    expect(file_exists($dir.'/'.$nama.'.html'))->toBeTrue();
}

test('tulis pratinjau lencana titipan di daftar pendaftaran', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    otdPasang([
        otdBarisTrip(1, ['nama' => 'Bu Eva Kurniawati',
            'titipan' => otdTitipan(750000, jumlah: 2)]),
        otdBarisTrip(2, ['nama' => 'Pak Hari Santoso',
            'titipan' => otdTitipan(1500000, janji: true)]),
        otdBarisTrip(3, ['nama' => 'Bu Sri']),
    ], 'pendaftaran');

    otdTulis('daftar-titipan-trip', '/admin/orcha/pendaftaran', otdAdmin());
})->group('pratinjau');

test('tulis pratinjau lencana titipan di daftar sewa', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    otdPasang([
        otdBarisSewa(1, ['nama' => 'Bu Eva Kurniawati',
            'titipan' => otdTitipan(400000)]),
        otdBarisSewa(2, ['nama' => 'Pak Hari Santoso',
            'titipan' => otdTitipan(1500000, janji: true)]),
        otdBarisSewa(3, ['nama' => 'Bu Sri']),
    ], 'penyewaan');

    otdTulis('daftar-titipan-sewa', '/admin/orcha/penyewaan', otdAdmin());
})->group('pratinjau');
