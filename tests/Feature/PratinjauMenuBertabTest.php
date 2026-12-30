<?php

/*
 | ALAT UKUR, bukan penjaga: menulis tangkapan HTML ketiga layar yang kini
 | membawa bilah tab menu gabungan, supaya bilahnya bisa dipotret dan DIUKUR di
 | 390/768/1280. Tanpa PRATINJAU=1 ia dilewati, jadi suite biasa tidak
 | menyentuhnya.
 |
 |   PRATINJAU=1 php artisan test tests/Feature/PratinjauMenuBertabTest.php
 |   tests/browser/ukur-pratinjau.sh menu-pembatalan menu-titipan menu-calon
 |
 | Ketiganya, bukan satu: bilah yang sama dipakai tiga layar, dan bilah yang
 | rapi di satu kerangka belum tentu rapi di kerangka lainnya — tidak akan ada
 | galat apa pun yang menandainya.
 |
 | (Pesan Kontak dulu satu-satunya yang masih kartu Bootstrap di bawah bilah
 | ini; ia ikut dipindahkan ke bahasa rupa dsb-* pada 30 Des 2026 atas
 | permintaan pemilik proyek, dan tangkapan menu-calon sejak itu sekaligus
 | tangkapan ISI daftarnya, bukan bilahnya saja.)
 |
 | (Titipan Saldo ikut diporting 27 Des 2026; sebelum itu ia salah satu dari
 | dua kerangka Bootstrap di daftar ini. Tangkapan isinya ada di
 | PratinjauTitipanSaldoTest — yang di sini cuma bilah tabnya.)
 |
 | Titipan Saldo ikut dipotret karena kartunya menggambar "—", bukan angka:
 | satu-satunya kartu tab di seluruh aplikasi yang isinya bukan bilangan, jadi
 | satu-satunya yang bisa menggeser tinggi barisnya sendiri.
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

function pmbAdmin(): User
{
    $role = Role::create(['name' => 'uji-pratinjau-bertab-'.uniqid(), 'description' => 'uji']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

function pmbTulis(string $nama, string $isi): void
{
    /*
     | Livewire menyuntikkan livewire.js sekali per daur hidup. Dua halaman
     | diambil dalam SATU uji, yang kedua keluar tanpa skripnya — Alpine tidak
     | pernah jalan, seluruh x-cloak tetap tersembunyi, dan halamannya tetap
     | melaporkan angka yang kelihatan sah.
     */
    expect($isi)->toContain('livewire.js');

    // Dan bilah tabnya memang ada di dalamnya: tangkapan yang isinya bukan
    // yang dikira adalah tangkapan yang diukur dengan tenang lalu disimpulkan
    // salah.
    expect($isi)->toContain('ft-tab-butir');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/'.$nama.'.html',
        str_replace('http://localhost/', rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/', $isi)
    );

    expect(filesize($dir.'/'.$nama.'.html'))->toBeGreaterThan(20000);
}

/** Penanda yang bukan nol di semua tab: kartu berisi angka itu yang diukur. */
function pmbPenanda(): void
{
    cache()->flush();

    Http::fake([
        '*/pembatalan/perhatian*' => Http::response(['data' => [
            'diajukan' => 2, 'diproses' => 1, 'disetujui' => 4,
        ]]),
        '*/pesan/perhatian*' => Http::response(['data' => [
            'belum_dibaca' => 12, 'baru' => 9, 'lama' => 3,
        ]]),
        '*/daftar-tunggu/perhatian*' => Http::response(['data' => [
            'perlu_dihubungi' => 128, 'menunggu' => 64, 'dikabari' => 40,
        ]]),
        '*/pembatalan*' => Http::response(['data' => [[
            'id' => 3, 'jenis' => 'open_trip', 'kode_pendaftaran' => 'OT-1225-ABC123',
            'nama_pemohon' => 'Bu Eva Kurniawati', 'whatsapp' => '081234567890',
            'jumlah_dibatalkan' => 4, 'alasan_label' => 'Berhalangan hadir',
            'penjelasan' => 'Ada acara keluarga mendadak di hari keberangkatan.',
            'status' => 'diajukan', 'status_label' => 'Diajukan',
            'catatan_admin' => null, 'dibuat_pada' => '2026-12-20T09:00:00+07:00',
            'rekening' => ['bank' => 'BCA', 'nomor' => '1234567890', 'atas_nama' => 'Eva Kurniawati'],
            'perkiraan' => [
                'persen' => 50, 'batas' => '2026-12-28', 'dibayar_teks' => 'Rp 4.000.000',
                'kembali' => 2000000, 'kembali_teks' => 'Rp 2.000.000',
            ],
        ]], 'meta' => ['halaman' => 1, 'per_halaman' => 10, 'total' => 1, 'halaman_terakhir' => 1]]),
        '*/saldo*' => Http::response(['data' => [[
            'id' => 11, 'whatsapp' => '081234567890', 'nama' => 'Bu Eva',
            'nominal' => 2000000, 'nominal_teks' => 'Rp 2.000.000',
            'asal_kode' => 'OT-1125-LAMA1', 'alasan' => 'Kelebihan bayar setelah pindah paket',
            'terpakai' => false, 'terpakai_kode' => null, 'terpakai_pada' => null,
            'dicatat_oleh' => 'admin lama', 'dibuat_pada' => '2026-11-20T09:00:00+07:00',
        ]], 'meta' => [
            'halaman' => 1, 'per_halaman' => 10, 'total' => 1, 'halaman_terakhir' => 1,
            'ringkasan' => [
                'tersedia_nominal' => 2000000, 'tersedia_teks' => 'Rp 2.000.000',
                'tersedia_jumlah' => 1, 'orang' => 1,
            ],
        ]]),
        /*
         | TIGA baris, dan ketiganya berbeda dengan sengaja — sejak 30 Des
         | 2026 tangkapan ini juga dipakai mengukur isi daftarnya, bukan
         | bilah tabnya saja:
         |
         |   1. belum dibaca, pesan PANJANG — yang membuktikan cuplikannya
         |      benar-benar berhenti di dua baris, bukan menumbuhkan barisnya
         |   2. sudah dibaca, tanpa email — kolom pengirim yang isinya satu
         |      keping lebih sedikit, tempat lubang paling mungkin muncul
         |   3. belum dibaca, nama & keperluan PENDEK — supaya tabel yang
         |      melebar sendiri mengikuti isi terpanjang ketahuan
         */
        '*/pesan*' => Http::response(['data' => [
            [
                'id' => 8, 'nama' => 'Pak Dedi Supriyadi', 'whatsapp' => '081298765432',
                'email' => 'dedi@contoh.test', 'keperluan' => 'open_trip',
                'keperluan_label' => 'Open Trip',
                'pesan' => 'Halo, untuk Open Trip Bromo tanggal 20 Januari masih ada kursi untuk 4 orang? '
                    .'Kami berangkat dari Semarang, jadi mohon info titik jemputnya juga. Kalau bisa sekalian '
                    .'rincian biaya dan apa saja yang sudah termasuk, supaya bisa kami bandingkan dulu.',
                'sudah_dibaca' => false,
                'dibuat_pada' => '2026-12-26T19:30:00+07:00',
            ],
            [
                'id' => 9, 'nama' => 'Ibu Sri Wahyuningsih', 'whatsapp' => '085799887766',
                'email' => null, 'keperluan' => 'study_tour', 'keperluan_label' => 'Study Tour',
                'pesan' => 'Minta penawaran study tour untuk 120 siswa.',
                'sudah_dibaca' => true,
                'dibuat_pada' => '2026-12-24T08:05:00+07:00',
            ],
            [
                'id' => 10, 'nama' => 'Andi', 'whatsapp' => '081200001111',
                'email' => 'andi@contoh.test', 'keperluan' => 'sewa_kendaraan',
                'keperluan_label' => 'Sewa Kendaraan',
                'pesan' => 'Hiace tanggal 3 ada?',
                'sudah_dibaca' => false,
                'dibuat_pada' => '2026-12-23T21:12:00+07:00',
            ],
        ], 'meta' => [
            'halaman' => 1, 'per_halaman' => 10, 'total' => 23, 'halaman_terakhir' => 3,
            'belum_dibaca' => 12,
        ]]),
        '*' => Http::response(['data' => [], 'meta' => [
            'halaman' => 1, 'per_halaman' => 10, 'total' => 0, 'halaman_terakhir' => 1,
        ]]),
    ]);
}

test('tulis pratinjau bilah tab Pembatalan & Titipan', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    pmbPenanda();

    $admin = pmbAdmin();

    $isi = $this->actingAs($admin)->get('/admin/orcha/pembatalan')->assertOk()->getContent();
    expect($isi)->toContain('Bu Eva Kurniawati');
    pmbTulis('menu-pembatalan', $isi);
});

test('tulis pratinjau kartu tab tanpa angka di layar Titipan Saldo', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    pmbPenanda();

    $isi = $this->actingAs(pmbAdmin())->get('/admin/orcha/titipan-saldo')->assertOk()->getContent();

    // Kartu "—"-nya memang tergambar; tanpa penegasan ini tangkapan yang
    // gagal mengambil penandanya tetap terukur dengan tenang.
    expect($isi)->toContain('tidak punya angka yang menunggu dikerjakan');

    pmbTulis('menu-titipan', $isi);
});

test('tulis pratinjau bilah tab Calon Pelanggan', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    pmbPenanda();

    $isi = $this->actingAs(pmbAdmin())->get('/admin/orcha/pesan')->assertOk()->getContent();

    /*
     | Tiga angka dengan lebar yang berbeda jauh dalam satu bilah: 12, 128,
     | dan "—". Itu yang dicari — kartu yang angkanya tiga digit sempat
     | melebarkan kolomnya sendiri di bilah tab Pesanan Masuk.
     */
    expect($isi)->toContain('Pak Dedi Supriyadi')
        // Ketiga barisnya benar-benar tergambar, termasuk yang sudah dibaca:
        // tangkapan yang isinya separuh diukur dengan tenang lalu disimpulkan
        // salah.
        ->toContain('Ibu Sri Wahyuningsih')
        ->toContain('Andi')
        ->toContain('dsb-tabel ps-tabel');

    pmbTulis('menu-calon', $isi);
});
