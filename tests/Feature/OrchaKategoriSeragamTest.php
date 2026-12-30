<?php

use App\Livewire\Pages\Admin\Orcha\Pembatalan\OrchaPembatalanList;
use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan;
use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\BalasanPesanKontak;
use Livewire\Livewire;

/**
 * Empat tabel kategori di lemon harus menyebut jenis yang SAMA.
 *
 * Kategori paket diketik di empat tempat yang berbeda, masing-masing untuk
 * keperluannya sendiri:
 *
 *   1. MemanggilOrcha::jenisPaket()            — ikon & warna lencana
 *   2. OrchaDaftarkanRombongan::labelKategori()— tab di layar pendaftaran
 *   3. OrchaPembatalanList::pilihanJenis()     — saringan daftar pembatalan
 *   4. BalasanPesanKontak::PERIHAL + LANJUTAN  — balasan siap kirim
 *
 * Keempatnya tidak bisa disatukan: yang satu butuh ikon, yang lain butuh
 * urutan tab, yang lain lagi butuh kalimat. Yang BISA dijaga adalah bahwa
 * tidak ada yang tertinggal — dan itulah yang terjadi waktu "Event Kantor"
 * ditambahkan. Tabel yang tertinggal tidak bersuara: tabnya tetap ada,
 * lencananya cuma tidak tergambar; saringannya tetap jalan, jenis itu saja
 * yang tidak bisa dipilih; balasannya tetap terkirim, cuma tanpa panduan.
 *
 * Tiap pemeriksaan di sini berangkat dari tabel yang sama — daftar tab di
 * layar daftarkan rombongan — karena di situlah admin memilih jenisnya.
 */
function ksAdmin(): User
{
    $role = Role::create(['name' => 'uji-ks-'.uniqid(), 'description' => 'Peran uji kategori seragam']);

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

function ksJenis(): array
{
    return Livewire::actingAs(ksAdmin())
        ->test(OrchaDaftarkanRombongan::class)
        ->instance()
        ->labelKategori();
}

test('daftar jenisnya sendiri memang sudah bertambah', function () {
    // Pagar untuk ketiga uji di bawah: kalau daftarnya menyusut jadi tiga
    // lagi, ketiganya tetap hijau tanpa menguji kategori baru sama sekali.
    expect(ksJenis())->toHaveKey('event_kantor')
        ->and(count(ksJenis()))->toBeGreaterThanOrEqual(4);
});

test('setiap jenis rombongan punya ikon dan warna lencananya', function () {
    $lencana = Livewire::actingAs(ksAdmin())->test(OrchaPendaftaranList::class)->instance();

    foreach (ksJenis() as $kunci => $label) {
        $jenis = $lencana->jenisPaket(['kategori' => $kunci, 'kategori_label' => $label]);

        expect($jenis)->not->toBeNull("jenis $kunci tidak punya lencana di jenisPaket()")
            ->and($jenis['ikon'])->toStartWith('bi-')
            ->and($jenis['warna'])->toMatch('/^#[0-9a-f]{6}$/')
            ->and($jenis['label'])->toBe($label);
    }
});

test('setiap jenis rombongan bisa disaring di daftar pembatalan', function () {
    /*
     | pilihanJenis() membaca config Orcha dengan cadangan yang diketik di
     | lemon. Cadangan itulah yang dipakai sehari-hari — lemon tidak punya
     | config/orcha.php berisi kategori_paket — jadi kategori yang hanya
     | ditambahkan di Orcha tidak pernah muncul di saringan ini.
     */
    $pilihan = Livewire::actingAs(ksAdmin())
        ->test(OrchaPembatalanList::class)
        ->instance()
        ->pilihanJenis();

    foreach (array_keys(ksJenis()) as $kunci) {
        expect($pilihan)->toHaveKey($kunci);
    }

    // Sewa kendaraan bukan kategori paket, tapi ia memang harus ikut di sini.
    expect($pilihan)->toHaveKey('sewa_kendaraan');
});

test('setiap jenis paket punya balasan pesan kontak yang terpandu', function () {
    /*
     | Tanpa barisnya di LANJUTAN, balasannya berhenti di "Ada yang bisa kami
     | bantu jelaskan lebih dulu?" — sopan, dan tidak menanyakan satu pun hal
     | yang dibutuhkan untuk membuat penawaran. Yang membacanya menjawab
     | "iya", lalu percakapannya mulai dari nol.
     */
    foreach (array_keys(ksJenis()) as $kunci) {
        $balasan = BalasanPesanKontak::untuk(['nama' => 'Bu Rini', 'keperluan' => $kunci]);

        expect($balasan)->toContain('Bu Rini')
            // Pest::toContain() menerima BANYAK jarum, bukan jarum + pesan.
            // Pesan yang ditulis di argumen kedua ikut dicari di teksnya.
            ->and($balasan)->toContain("\n- ")
            ->and($balasan)->not->toContain('Ada yang bisa kami bantu jelaskan lebih dulu?');
    }
});

test('balasan event kantor menanyakan hal yang khas kantor, bukan hal sekolah', function () {
    $balasan = BalasanPesanKontak::untuk(['nama' => 'Pak Yusuf', 'keperluan' => 'event_kantor']);

    expect($balasan)->toContain('Event Kantor')
        ->and($balasan)->toContain('perusahaan')
        // Kwitansi atas nama kantor itulah yang membedakannya dari private
        // trip, dan itu yang paling sering ditanyakan balik kalau tidak
        // disebutkan lebih dulu.
        ->and($balasan)->toContain('kwitansi')
        ->and($balasan)->not->toContain('siswa');
});
