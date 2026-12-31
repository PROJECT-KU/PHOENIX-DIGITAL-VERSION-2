<?php

/*
 | ALAT UKUR, bukan penjaga: menulis tangkapan HTML halaman DETAIL Pesan
 | Kontak sesudah dipindahkan ke bahasa rupa dsb-* (30 Des 2026), supaya
 | tata letaknya bisa dipotret dan DIUKUR di 390/768/1280. Tanpa PRATINJAU=1
 | ia dilewati, jadi suite biasa tidak menyentuhnya.
 |
 |   PRATINJAU=1 php artisan test tests/Feature/PratinjauPesanRinciTest.php
 |   tests/browser/ukur-pratinjau.sh pesan-rinci pesan-rinci-sepi
 |
 | DUA tangkapan, dan keduanya perlu:
 |
 |   pesan-rinci       — belum ditindaklanjuti sama sekali: kartu Tindak Lanjut
 |                       dalam bentuk TERTINGGINYA (kotak alasan arsip terbuka,
 |                       tiga keterangan panjang), riwayat terisi, empat tombol
 |                       di bilah. Jumlah tombol terbanyak, daftar terpanjang.
 |   pesan-rinci-sepi  — sudah dibalas, sudah ditangani, sudah diarsip, ada
 |                       catatan: sisi SEBALIKNYA dari kartu Tindak Lanjut,
 |                       beserta DUA kartu riwayat kosong berdampingan. Bentuk
 |                       inilah yang dulu menyisakan petak kosong selebar
 |                       setengah rak, jadi justru yang paling perlu diukur —
 |                       bukan yang terisi penuh.
 |
 | Alamat aset ditulis ulang DI SINI, ke porta server: @vite dan Livewire
 | menulis URL absolut dari APP_URL (http://localhost, tanpa porta), dan tanpa
 | penulisan ulang skripnya tidak termuat, Alpine mati, dan halamannya tetap
 | melaporkan angka nol — lolos sebagai "bersih" tanpa pernah terukur.
 */

use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;

function pprAdmin(): User
{
    $role = Role::create(['name' => 'uji-pratinjau-pesan-'.uniqid(), 'description' => 'uji']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

function pprTulis(string $nama, string $isi): void
{
    // Livewire menyuntikkan livewire.js sekali per daur hidup: tangkapan yang
    // kedua dalam SATU uji keluar tanpa skripnya, Alpine tidak pernah jalan,
    // dan halamannya tetap melaporkan angka yang kelihatan sah.
    expect($isi)->toContain('livewire.js');
    expect($isi)->toContain('dsb ps-rinci');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/'.$nama.'.html',
        str_replace('http://localhost/', rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/', $isi)
    );

    expect(filesize($dir.'/'.$nama.'.html'))->toBeGreaterThan(20000);
}

function pprPalsukan(array $pesan): void
{
    Http::clearResolvedInstances();
    app()->forgetInstance(Illuminate\Http\Client\Factory::class);
    cache()->flush();

    Http::fake([
        '*/pesan/*' => Http::response(['data' => $pesan]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);
}

test('tulis pratinjau detail pesan yang riwayatnya terisi', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    pprPalsukan([
        'id' => 8,
        'nama' => 'Pak Dedi Supriyadi',
        'whatsapp' => '081298765432',
        'email' => 'dedi.supriyadi@contohpanjang.test',
        'keperluan' => 'open_trip',
        'keperluan_label' => 'Open Trip',
        'pesan' => "Halo, untuk Open Trip Bromo tanggal 20 Januari masih ada kursi untuk 4 orang?\n"
            ."Kami berangkat dari Semarang, jadi mohon info titik jemputnya juga.\n\n"
            .'Kalau bisa sekalian rincian biaya dan apa saja yang sudah termasuk, supaya bisa '
            .'kami bandingkan dulu dengan penawaran lain sebelum memutuskan.',
        'sudah_dibaca' => false,
        'dibaca_pada' => null,

        // Belum ditindaklanjuti sama sekali: inilah bentuk TERTINGGI kartu
        // Tindak Lanjut — kotak alasan arsip terbuka, dan ketiga keterangannya
        // kalimat penuh. Yang terisi justru lebih pendek.
        'sudah_dibalas' => false,
        'dibalas_pada' => null,
        'dibalas_oleh' => null,
        'ditangani_oleh' => null,
        'catatan' => null,
        'diarsip' => false,
        'diarsip_pada' => null,
        'arsip_alasan' => null,
        'menganggur' => true,
        'ip' => '103.76.24.117',

        'dibuat_pada' => '2026-12-26T19:30:00+07:00',
        'pesanan_terkait' => [
            [
                'kode' => 'OT-1225-ABC123', 'jenis' => 'open_trip', 'jenis_label' => 'Open Trip',
                'keterangan' => 'Open Trip Bromo Midnight 2H1M', 'status' => 'dp_masuk',
                'status_label' => 'DP Masuk', 'mulai' => '2027-01-20',
            ],
            [
                'kode' => 'SK-1124-ZZ0099', 'jenis' => 'sewa_kendaraan',
                'jenis_label' => 'Sewa Kendaraan', 'keterangan' => 'Hiace Premio',
                'status' => 'selesai', 'status_label' => 'Selesai', 'mulai' => '2026-11-02',
            ],
            [
                'kode' => 'OT-0924-QQ7788', 'jenis' => 'open_trip', 'jenis_label' => 'Open Trip',
                'keterangan' => 'Open Trip Dieng Sunrise', 'status' => 'batal',
                'status_label' => 'Batal', 'mulai' => '2026-09-14',
            ],
        ],
        'pesan_lain' => [
            [
                'id' => 4, 'keperluan_label' => 'Sewa Kendaraan',
                'pesan' => 'Hiace tanggal 3 ada? Kalau ada sekalian minta harga lepas kunci dan '
                    .'apakah bisa dijemput di bandara. Terima kasih sebelumnya.',
                'sudah_dibaca' => false, 'dibuat_pada' => '2026-12-10T08:00:00+07:00',
            ],
            [
                'id' => 2, 'keperluan_label' => 'Lainnya',
                'pesan' => 'Mau tanya jam kantornya.',
                'sudah_dibaca' => true, 'dibuat_pada' => '2026-10-01T13:20:00+07:00',
            ],
        ],
    ]);

    $isi = $this->actingAs(pprAdmin())->get('/admin/orcha/pesan/8')->assertOk()->getContent();

    // Isinya memang yang dikira: tangkapan separuh diukur dengan tenang lalu
    // disimpulkan salah.
    /*
     | Isinya memang yang dikira: tangkapan separuh diukur dengan tenang lalu
     | disimpulkan salah.
     |
     | 'Tandai Belum Dibaca', bukan 'Tandai Dibaca': membuka halaman ini
     | menandai pesannya dibaca sendiri, jadi yang tergambar di bilah justru
     | jalan pulangnya. Jarum lama akan hijau selamanya kalau dibiarkan — ia
     | tercakup oleh yang baru.
     */
    expect($isi)->toContain('Pak Dedi Supriyadi')
        ->toContain('OT-1225-ABC123')
        ->toContain('Tandai Belum Dibaca')
        ->toContain('Tindak Lanjut')
        ->toContain('id="ps-alasan-arsip"');

    pprTulis('pesan-rinci', $isi);
});

test('tulis pratinjau detail pesan yang riwayatnya kosong', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    pprPalsukan([
        'id' => 10,
        'nama' => 'Andi',
        'whatsapp' => '081200001111',
        'email' => null,
        // Keperluan KETUJUH dengan sengaja: ia yang paling lama tidak punya
        // ikon maupun warna di lemon, jadi tangkapan inilah tempatnya
        // benar-benar dilihat — bukan cuma lulus penjaga.
        'keperluan' => 'event_kantor',
        'keperluan_label' => 'Tanya Event Kantor',
        'pesan' => 'Kami mau outing kantor 60 orang, Februari.',
        'sudah_dibaca' => true,
        'dibaca_pada' => '2026-12-27T07:15:00+07:00',

        // Sisi sebaliknya: keempat keadaan tindak lanjut TERISI. Tanpa
        // tangkapan ini, bentuk "sudah dibalas / sudah ditangani / sudah
        // diarsip" tidak pernah terpotret sama sekali — dan justru di situ
        // lencana dan tombolnya berganti semua.
        'sudah_dibalas' => true,
        'dibalas_pada' => '2026-12-27T08:05:00+07:00',
        'dibalas_oleh' => 'Rina Puspitasari',
        'ditangani_oleh' => 'Rina Puspitasari',
        'catatan' => 'Sudah dikirim penawaran 60 pax lewat WA. Menunggu konfirmasi tanggal '
            .'dari HRD-nya, katanya paling lambat 5 Januari.',
        'diarsip' => true,
        'diarsip_pada' => '2026-12-28T09:00:00+07:00',
        'arsip_alasan' => 'Sudah tuntas lewat telepon',
        'menganggur' => false,
        'ip' => '140.213.8.42',

        'dibuat_pada' => '2026-12-23T21:12:00+07:00',
        'pesanan_terkait' => [],
        'pesan_lain' => [],
    ]);

    $isi = $this->actingAs(pprAdmin())->get('/admin/orcha/pesan/10')->assertOk()->getContent();

    expect($isi)->toContain('Belum pernah memesan')
        ->toContain('Baru pertama kali menulis')
        ->toContain('data-keperluan="event_kantor"')
        ->toContain('bi-building')
        ->toContain('Rina Puspitasari')
        ->toContain('Sudah tuntas lewat telepon')
        ->toContain('wire:click="pulihkan"');

    pprTulis('pesan-rinci-sepi', $isi);
});
