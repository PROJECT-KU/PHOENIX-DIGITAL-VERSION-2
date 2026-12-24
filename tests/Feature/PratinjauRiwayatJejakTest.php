<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Tangkapan kartu "Riwayat Pendaftaran Ini" dalam keadaan TERBUKA.
 *
 * Kartunya tertutup sampai ada yang menekannya, jadi halaman yang diambil
 * lewat GET biasa tidak memuat satu pun barisnya — dan tujuh angka akan
 * melaporkan nol bukan karena rapi, melainkan karena tidak ada apa pun untuk
 * diukur. Caranya sama dengan pratinjau borang Bantu Bayar: isi komponen yang
 * sudah terbuka ditukarkan ke dalam halaman penuh.
 *
 * Isinya meniru tangkapan layar pemilik proyek: satu hari, lima catatan, dan
 * baris terakhir yang rinciannya panjang — baris itulah yang dulu melipat ke
 * baris kedua selebar kartu dan meninggalkan lubang di sisi kanan lencananya.
 */
function prjAdmin(): User
{
    $role = Role::create(['name' => 'uji-jejak-'.uniqid(), 'description' => 'Peran uji riwayat jejak']);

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

/** Lima catatan pada satu hari, persis bentuk yang dilaporkan. */
function prjJejak(): array
{
    return [
        ['id' => 5, 'admin' => 'Asthana', 'aksi' => 'membatalkan rencana angsuran',
            'ringkasan' => 'membatalkan rencana angsuran',
            'waktu' => '2026-12-24T23:43:00+07:00', 'waktu_teks' => '24 Desember 2026, 23:43'],
        ['id' => 4, 'admin' => 'Asthana', 'aksi' => 'membuat rencana angsuran',
            'ringkasan' => 'membuat rencana angsuran — termin: 5',
            'waktu' => '2026-12-24T22:03:00+07:00', 'waktu_teks' => '24 Desember 2026, 22:03'],
        ['id' => 3, 'admin' => 'Asthana', 'aksi' => 'unduh surat tagihan pendaftaran',
            'ringkasan' => 'unduh surat tagihan pendaftaran — jenis: dp, nominal: 1822500',
            'waktu' => '2026-12-24T20:56:00+07:00', 'waktu_teks' => '24 Desember 2026, 20:56'],
        ['id' => 2, 'admin' => 'Asthana', 'aksi' => 'buatkan halaman bayar DOKU',
            'ringkasan' => 'buatkan halaman bayar DOKU — invoice: OT-2412-UY334V-DP-CMTC, '
                .'jenis: dp, nominal: 1823459, metode: QRIS',
            'waktu' => '2026-12-24T20:56:00+07:00', 'waktu_teks' => '24 Desember 2026, 20:56'],
        ['id' => 1, 'admin' => 'Asthana', 'aksi' => 'daftarkan rombongan dari admin',
            // Baris terpanjang, dan yang memuat medan berjawaban KOSONG.
            'ringkasan' => 'daftarkan rombongan dari admin — paket: Open Trip Dieng Sunrise (UJI COBA), '
                .'kategori: open_trip, jumlah_peserta: 9, pendamping_gratis: 0, nama_terdata: 9, '
                .'paket_dibuat_dari_rab: , rab: tanpa rab',
            'waktu' => '2026-12-24T00:31:00+07:00', 'waktu_teks' => '24 Desember 2026, 00:31'],
    ];
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['dp_masuk' => 'DP Masuk'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)', 'pelunasan' => 'Pelunasan'],
                'kategori_paket' => ['open_trip' => 'Open Trip', 'private_trip' => 'Private Trip'],
                'kanal_pembayaran' => ['transfer' => 'Transfer Manual', 'doku' => 'Pembayaran Online'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
                'paket_wisata' => [],
            ]]);
        }

        if (str_contains($permintaan->url(), '/jejak-audit')) {
            return Http::response(['data' => prjJejak()]);
        }

        if (str_contains($permintaan->url(), '/pendaftaran/7')) {
            return Http::response(['data' => [
                'id' => 7, 'kode' => 'OT-2412-UY334V', 'nama' => 'Pak Joko Santoso',
                'whatsapp' => '081234567890', 'email' => null,
                'jumlah_peserta' => 9, 'pendamping_gratis' => 0, 'peserta_dibayar' => 9,
                'peserta' => [], 'jemput_per_titik' => [],
                'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
                'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false, 'peserta_belum_isi' => [],
                'paket' => ['id' => 5, 'nama' => 'Open Trip Dieng Sunrise', 'titik_jemput' => []],
                'nama_paket' => 'Open Trip Dieng Sunrise',
                'keberangkatan_id' => null, 'keberangkatan' => null,
                'tanggal_berangkat' => '2027-01-18', 'hari_ke_berangkat' => 25,
                'pengingat_pelunasan_pada' => null, 'titik_jemput' => 'Terminal Giwangan',
                'catatan' => null, 'catatan_internal' => null,
                'status' => 'dp_masuk', 'status_label' => 'DP Masuk',
                'riwayat_penggantian' => [], 'surat_penggantian' => null,
                'surat_penggantian_pada' => null, 'tautan_kesehatan' => null,
                'dibuat_pada' => '2026-12-24T00:31:00+07:00',
                'tagihan' => [
                    'total' => 7290000, 'total_teks' => 'Rp 7.290.000',
                    'sudah' => 1822500, 'sudah_teks' => 'Rp 1.822.500',
                    'sisa' => 5467500, 'sisa_teks' => 'Rp 5.467.500',
                    'dp' => 1822500, 'dp_teks' => 'Rp 1.822.500', 'dp_persen' => 25,
                    'lunas' => false, 'jenis_disarankan' => 'pelunasan',
                ],
                'pembayaran' => [], 'pembatalan' => null, 'tagihan_doku' => null,
            ]]);
        }

        return Http::response(['data' => [], 'meta' => []]);
    });
});

test('tulis pratinjau kartu riwayat pendaftaran dalam keadaan terbuka', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    $komponen = fn () => Livewire::actingAs(prjAdmin())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7]);

    $tutup = $komponen();
    $buka = $komponen()->call('togelRiwayat');

    $penuh = $this->actingAs(prjAdmin())
        ->get('/admin/orcha/pendaftaran/7')->assertOk()->getContent();

    // Tanpa livewire.js halamannya mati dan ketujuh angkanya nol karena tidak
    // ada apa pun untuk diukur — bukan karena rapi.
    expect($penuh)->toContain('livewire.js');

    $isi = fn (string $html) => substr(trim($html), strpos(trim($html), '>') + 1, -strlen('</div>'));

    $sebelum = $isi($tutup->html());
    expect(substr_count($penuh, $sebelum))->toBe(1);

    $halaman = str_replace($sebelum, $isi($buka->html()), $penuh);

    /*
     | Tabnya dibuka juga, dan ini BUKAN kerapian.
     |
     | Kartu riwayat duduk di tab "Pemesan", yang disembunyikan Alpine
     | (x-show) sampai tabnya ditekan. Tanpa baris ini seluruh kartunya
     | ber-display:none — dan ketujuh angka melaporkan BERSIH untuk halaman
     | yang tidak memuat satu pun elemen terukur. Benar-benar terjadi pada
     | putaran pertama kartu ini: lima baris jejak tergambar di markah, dan
     | probe getBoundingClientRect memulangkan NOL untuk semuanya.
     */
    $halaman = str_replace("x-data=\"{ tab: 'uang' }\"", "x-data=\"{ tab: 'pemesan' }\"", $halaman);
    expect($halaman)->toContain("tab: 'pemesan'");

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/pendaftaran-riwayat.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman,
    ));

    $tertulis = file_get_contents($dir.'/pendaftaran-riwayat.html');

    // Kartunya benar-benar TERBUKA, dan rinciannya benar-benar berlabel:
    // tangkapan yang kehilangan isinya tetap terukur "bersih".
    expect($tertulis)->toContain('5 catatan')
        ->toContain('>Jumlah peserta</span>')
        ->toContain('>Open Trip</span>')
        ->toContain('Rp 1.822.500')
        // Medan berjawaban kosong tidak ikut tergambar.
        ->not->toContain('Paket dibuat dari rab');
});
