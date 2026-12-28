<?php

use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * Tangkapan halaman rincian saat uang yang masuk MELEBIHI tagihannya.
 *
 * Satu keadaan saja, dan ditulis sendiri karena halaman rincian tidak punya
 * pratinjau lain: pitanya duduk di antara empat kartu angka dan batang
 * kemajuan pembayaran — dua blok yang jaraknya sudah mapan, dan menyisipkan
 * sesuatu di antaranya adalah cara paling mudah membuat irama halaman patah
 * tanpa ada satu pun uji PHP yang bisa menyebutnya.
 */
function adminLebihBayar(): User
{
    $role = Role::create(['name' => 'uji-lebih-'.uniqid(), 'description' => 'Peran uji kelebihan bayar']);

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
    config()->set('uji.lebih_dicatat', 0);

    Http::fake([
        '*/rujukan*' => Http::response(['data' => [
            'status_pendaftaran' => ['baru' => 'Baru', 'lunas' => 'Lunas'],
            'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)', 'pelunasan' => 'Pelunasan'],
            'kanal_pembayaran' => ['transfer' => 'Transfer Manual', 'doku' => 'Pembayaran Online'],
            'pembayaran' => ['pelunasan_hari_sebelum' => 5],
            'paket_wisata' => [],
        ]]),
        /*
         | Closure, bukan Http::response() yang sudah jadi.
         |
         | Nilai yang sudah jadi dibentuk saat beforeEach berjalan — SEBELUM
         | tiap uji sempat menyetel config-nya — jadi keadaan "titipannya
         | sudah dibuat" tidak pernah sampai ke halamannya, dan tangkapannya
         | memotret keadaan pertama dua kali. Ketahuan karena penjaga isinya
         | merah, bukan karena tangkapannya dilihat.
         */
        '*/pendaftaran/7*' => fn () => Http::response(['data' => [
            'id' => 7, 'kode' => 'OT-0309-LEBIH1', 'nama' => 'Bu Sri Wahyuni',
            'whatsapp' => '081234567890', 'email' => null,
            'jumlah_peserta' => 4, 'pendamping_gratis' => 0, 'peserta_dibayar' => 4,
            'peserta' => [], 'jemput_per_titik' => [],
            'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
            'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false, 'peserta_belum_isi' => [],
            'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo Sunrise 2H1M', 'titik_jemput' => []],
            'nama_paket' => 'Open Trip Bromo Sunrise 2H1M',
            'tanggal_berangkat' => '2027-01-11', 'hari_ke_berangkat' => 18,
            'pengingat_pelunasan_pada' => null,
            'titik_jemput' => 'Terminal Giwangan', 'catatan' => null, 'catatan_internal' => null,
            'status' => 'lunas', 'status_label' => 'Lunas',
            'riwayat_penggantian' => [], 'surat_penggantian' => null, 'surat_penggantian_pada' => null,
            'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-0309-LEBIH1',
            'dibuat_pada' => '2026-12-20T09:00:00+07:00',

            /*
             | Delapan juta ditagih, sepuluh juta masuk: pemesan transfer
             | Rp 8.000.000 lalu tautan DOKU yang masih hidup terlanjur dibayar
             | Rp 2.000.000 juga. Sisanya DIJEPIT nol oleh Orcha — itu yang
             | membuat keadaan ini tidak terbaca sebelum pitanya ada.
             */
            'tagihan' => [
                'total' => 8000000, 'total_teks' => 'Rp 8.000.000',
                'sudah' => 10000000, 'sudah_teks' => 'Rp 10.000.000',
                'sisa' => 0, 'sisa_teks' => 'Rp 0',
                'dp' => 2000000, 'dp_teks' => 'Rp 2.000.000', 'dp_persen' => 25,
                'lunas' => true, 'jenis_disarankan' => 'pelunasan',
            ],
            'pembayaran' => [
                [
                    'id' => 91, 'jenis' => 'pelunasan', 'jenis_label' => 'Pelunasan',
                    'kanal' => 'transfer', 'kanal_label' => 'Transfer Manual',
                    'nominal' => 8000000, 'nominal_formatted' => 'Rp 8.000.000',
                    'tanggal_transfer' => '2026-12-24', 'bank_pengirim' => 'BCA',
                    'atas_nama_pengirim' => 'Bu Sri Wahyuni', 'status' => 'diterima',
                    'status_label' => 'Diterima', 'bukti' => null, 'catatan' => null, 'rincian' => null,
                    'catatan_admin' => 'Dicatat manual oleh admin — dicocokkan dengan mutasi rekening.',
                    'dibuat_pada' => '2026-12-24T10:12:00+07:00',
                ],
                [
                    'id' => 92, 'jenis' => 'dp', 'jenis_label' => 'Uang Muka (DP)',
                    'kanal' => 'doku', 'kanal_label' => 'Pembayaran Online',
                    'nominal' => 2000000, 'nominal_formatted' => 'Rp 2.000.000',
                    'tanggal_transfer' => '2026-12-24', 'bank_pengirim' => 'QRIS',
                    'atas_nama_pengirim' => 'Bu Sri Wahyuni', 'status' => 'diterima',
                    'status_label' => 'Diterima', 'bukti' => null, 'catatan' => null, 'rincian' => null,
                    'catatan_admin' => 'Dibayar lewat QRIS.',
                    'dibuat_pada' => '2026-12-24T10:31:00+07:00',
                ],
            ],
            /*
             | Angka kelebihan bayar dari Orcha — DAN berapa darinya yang
             | belum tercatat. Yang kedua yang menentukan tombolnya
             | tergambar atau tidak, jadi tangkapan tanpa kunci ini akan
             | memotret pita yang tidak bisa dikerjakan: bentuk yang persis
             | sedang ditinggalkan.
             */
            'kelebihan_bayar' => [
                'sudah_teks' => 'Rp 10.000.000', 'total_teks' => 'Rp 8.000.000',
                'nominal' => 2000000, 'nominal_teks' => 'Rp 2.000.000',
                'sudah_dicatat' => (int) config('uji.lebih_dicatat', 0),
                'sudah_dicatat_teks' => 'Rp '.number_format((int) config('uji.lebih_dicatat', 0), 0, ',', '.'),
                'belum_dicatat' => 2000000 - (int) config('uji.lebih_dicatat', 0),
                'belum_dicatat_teks' => 'Rp '.number_format(2000000 - (int) config('uji.lebih_dicatat', 0), 0, ',', '.'),
            ],
            'pembatalan' => null, 'tagihan_doku' => null,
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);
});

test('tulis pratinjau kelebihan bayar di halaman rincian', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    $html = $this->actingAs(adminLebihBayar())
        ->get('/admin/orcha/pendaftaran/7')->assertOk()->getContent();

    // Tanpa livewire.js halamannya mati dan ketujuh angkanya nol karena tidak
    // ada apa pun untuk diukur — bukan karena rapi.
    expect($html)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/pendaftaran-lebih-bayar.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $html,
    ));

    $tertulis = file_get_contents($dir.'/pendaftaran-lebih-bayar.html');

    // Pitanya BENAR-BENAR tergambar; yang tidak ada tetap terukur "bersih".
    expect($tertulis)->toContain('lebih banyak')->toContain('Rp 2.000.000')
        // Dan TOMBOLNYA ikut tergambar. Tangkapan pita tanpa tombol
        // mengukur bentuk yang sudah tidak berlaku.
        ->toContain('data-action="titipkanKelebihan"');
});

test('tulis pratinjau kelebihan bayar yang titipannya SUDAH dibuat', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Keadaan kedua, dan ia bukan sekadar "tombolnya hilang": yang
     | menggantikannya pil hijau selebar kalimatnya sendiri, di dalam kotak
     | kuning yang sama. Tinggi pitanya berubah, dan jarak ke batang kemajuan
     | di bawahnya ikut berubah — itu yang tidak bisa dinilai tanpa dipotret.
     */
    config()->set('uji.lebih_dicatat', 2000000);

    $html = $this->actingAs(adminLebihBayar())
        ->get('/admin/orcha/pendaftaran/7')->assertOk()->getContent();

    expect($html)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/pendaftaran-lebih-tercatat.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $html,
    ));

    expect(file_get_contents($dir.'/pendaftaran-lebih-tercatat.html'))
        ->toContain('Sudah tercatat sebagai titipan')
        ->not->toContain('data-action="titipkanKelebihan"');
});
