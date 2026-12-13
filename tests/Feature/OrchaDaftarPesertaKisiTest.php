<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPesertaForm;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Kisi daftar peserta: baris judul dan baris data memakai kisi YANG SAMA.
 *
 * Cacat nyata yang dijaga di sini. Dengan "bagi bus & kamar" menyala, satu
 * baris data memuat sembilan kolom, sementara kisi 12-kolom Bootstrap sudah
 * terpakai 11 kolom persen (titik 4 + L/P 2 + bus 2 + kursi 1 + kamar 2)
 * DITAMBAH 10rem kolom tetap. Jumlahnya lewat dari 100%, jadi Kamar dan Aksi
 * terlempar ke baris kedua — dan baris judulnya patah di tempat yang BERBEDA
 * dari baris datanya, sehingga judul "Kamar" berdiri di atas kotak nomor
 * kursi dan sisa baris keduanya kosong selebar 700px.
 *
 * Dua hal yang membuatnya tidak bisa terulang:
 *
 *   1. Baris judul dan baris data memakai KELAS KISI YANG SAMA (.ps-kisi,
 *      ditambah .is-bagi), jadi keduanya mustahil patah di tempat berbeda.
 *      Dulu keduanya cuma "kebetulan" punya daftar kolom yang sama, dan
 *      kebetulan itu harus diingat orang setiap kali menambah kolom.
 *
 *   2. Bentuknya dipilih menurut LEBAR KARTU (@container), bukan lebar layar.
 *      Keduanya tidak sebanding di panel ini: bilah samping 300px baru muncul
 *      pada 1200px, jadi kartu di layar 1200px (808px) lebih sempit daripada
 *      kartu di layar 1100px (1008px). @media akan memberi bentuk tabel
 *      kepada yang sempit dan bentuk kartu kepada yang lebar — terbalik.
 *
 * Tata letaknya sendiri diukur di peramban (bukan di sini): PHPUnit tidak
 * menata letak. Yang dijaga uji ini adalah hal-hal yang membuat pengukuran
 * itu tetap berlaku.
 */
function adminKisiPeserta(): User
{
    $role = Role::create(['name' => 'uji-kisi-peserta-'.uniqid(), 'description' => 'Peran uji kisi peserta']);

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

/** Tiga peserta: satu lengkap, satu dengan pembagian bus/kamar, satu kosong. */
function layarKisiPeserta(bool $bagi): string
{
    Http::fake([
        '*/pendaftaran/9' => Http::response(['data' => [
            'id' => 9, 'kode' => 'OT-1508-MUET', 'nama' => 'Siti Aminah',
            'whatsapp' => '081234567890', 'email' => null, 'jumlah_peserta' => 3,
            'peserta' => [
                ['nama' => 'Budi Santoso', 'titik_jemput' => 'Jogja', 'jenis_kelamin' => 'Laki-laki'],
                ['nama' => 'Siti Rahmawati', 'titik_jemput' => 'Terminal Giwangan',
                    'jenis_kelamin' => 'Perempuan', 'bus' => 'Bus 1', 'kursi' => '12', 'kamar' => 'A-3'],
                ['nama' => '', 'titik_jemput' => ''],
            ],
            'jemput_per_titik' => [], 'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false,
            'peserta_belum_isi' => [],
            'paket' => ['id' => 1, 'nama' => 'Open Trip Banyuwangi',
                'titik_jemput' => ['Jogja', 'Klaten', 'Terminal Giwangan']],
            'tanggal_berangkat' => '2026-10-19', 'titik_jemput' => 'Jogja, Klaten, Terminal Giwangan',
            'catatan' => null, 'status' => 'lunas', 'status_label' => 'Lunas',
            'jumlah_riwayat_kesehatan' => 0, 'dibuat_pada' => '2026-08-15T09:00:00+07:00',
            'tagihan' => [], 'pembayaran' => [], 'pembatalan' => null,
        ]]),
        '*/rujukan*' => Http::response(['data' => [
            'status_pendaftaran' => ['lunas' => 'Lunas'],
            'pembayaran' => ['dp_persen' => 30, 'pelunasan_hari_sebelum' => 5],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    return Livewire::actingAs(adminKisiPeserta())
        ->test(OrchaPesertaForm::class, ['pendaftaran' => 9])
        ->set('bagiKelompok', $bagi)
        ->html();
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
});

test('baris judul dan baris data memakai kisi yang sama', function () {
    $html = layarKisiPeserta(bagi: true);

    /*
     | Dihitung pada ATRIBUT class-nya (diakhiri tanda kutip), bukan pada
     | nama kelasnya saja: nama yang sama muncul puluhan kali di dalam
     | <style> halaman ini, dan penghitungan yang ikut mencacah selektor CSS
     | akan hijau walaupun tak satu pun baris tergambar.
     */
    expect(substr_count($html, 'orcha-baris-peserta ps-kisi is-bagi"'))->toBe(3);
    expect($html)->toContain('ps-kepala-kolom ps-kisi is-bagi"');

    /*
     | Tiap kolom muncul 4 kali: sekali di baris judul, tiga kali di baris
     | datanya. Inilah yang dulu hanya "kebetulan sama" — dan kebetulan itu
     | yang patah saat kolom bus/kursi/kamar ditambahkan.
     */
    foreach (['no', 'hati', 'nama', 'titik', 'lp', 'bus', 'kursi', 'kamar', 'aksi'] as $kolom) {
        expect(substr_count($html, 'ps-kol-'.$kolom.'"'))
            ->toBe(4, "kolom {$kolom} tidak sama banyak di judul dan data");
    }
});

test('tanpa pembagian bus & kamar, ketiga kolom itu tidak ada di judul maupun data', function () {
    // Untuk open trip berlima, tiga kolom yang selalu kosong hanya
    // menyempitkan kolom nama dan menambah benda yang harus diabaikan mata.
    $html = layarKisiPeserta(bagi: false);

    expect(substr_count($html, 'orcha-baris-peserta ps-kisi "'))->toBe(3);
    expect($html)->not->toContain('orcha-baris-peserta ps-kisi is-bagi"');
    expect($html)->not->toContain('ps-kepala-kolom ps-kisi is-bagi"');

    foreach (['bus', 'kursi', 'kamar'] as $kolom) {
        expect($html)->not->toContain('ps-kol-'.$kolom.'"');
    }

    foreach (['no', 'hati', 'nama', 'titik', 'lp', 'aksi'] as $kolom) {
        expect(substr_count($html, 'ps-kol-'.$kolom.'"'))->toBe(4);
    }
});

test('bentuknya dipilih menurut lebar KARTU, bukan lebar layar', function () {
    /*
     | Bilah samping 300px baru muncul pada 1200px, jadi kartu di layar 1200px
     | (808px) lebih sempit daripada kartu di layar 1100px (1008px). @media
     | akan memberi bentuk tabel kepada yang sempit dan bentuk kartu kepada
     | yang lebar — persis terbalik.
     */
    $html = layarKisiPeserta(bagi: true);

    expect($html)->toContain('.ps-kisi-wadah { container-type: inline-size; container-name: daftar-peserta; }');
    expect($html)->toContain('@container daftar-peserta (min-width: 880px)');
    expect($html)->toContain('@container daftar-peserta (min-width: 820px)');

    // Sembilan jalur, ditulis rem + fr. Persen Bootstrap tidak bisa
    // dipakai di sini: 11 dari 12 kolom plus 10rem kolom tetap tidak
    // menyisakan apa pun untuk kolom nama, berapa pun angkanya diatur ulang.
    expect($html)->toContain('7.75rem 4.75rem 3.75rem 4.75rem 5.4rem;');
});

test('kolom sempit tidak memakai lebar sebaris', function () {
    /*
     | style="width:2.9rem" sebaris mengalahkan selektor apa pun tanpa
     | !important, sehingga sel yang sudah punya jalurnya sendiri di kisi
     | tetap dipaksa selebar angka lama dan isinya berhenti di tengah
     | petaknya. Lebarnya karena itu pindah ke kelas.
     */
    $html = layarKisiPeserta(bagi: true);

    expect($html)->not->toContain('style="width:2.9rem"');
    expect($html)->not->toContain('style="width:1.7rem"');
    expect($html)->not->toContain('style="width:5.4rem"');
});
