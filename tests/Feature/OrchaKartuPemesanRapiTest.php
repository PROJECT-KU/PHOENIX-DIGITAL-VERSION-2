<?php

/**
 * Bentuk kartu "Pemesan & Perjalanan" di layar Detail Pendaftaran.
 *
 * Lahir dari tangkapan layar pemilik proyek: kartunya dibelah dua kolom —
 * keterangan pemesan di kiri, keterangan perjalanan di kanan — dan keduanya
 * tidak pernah sama panjang. Pemesan punya empat medan teks; perjalanan punya
 * empat BARIS berikon yang jauh lebih tinggi. Kolom yang pendek berakhir di
 * tengah jalan sementara tetangganya terus ke bawah, meninggalkan petak putih
 * di dasar kartu.
 *
 * Terukur sebelum diperbaiki, dengan probe tersendiri (ruangMati): 113px pada
 * 1280px, dan 181px begitu ada catatan pemesan.
 *
 * Yang membuat cacat ini bertahan lama: TUJUH ANGKA BAKU MENYEBUTNYA BERSIH.
 * Petak putih di dasar kolom bukan wadah kosong (kolomnya berisi), bukan
 * tumpang tindih, dan tidak membuat halaman menggulir. Karena itu penjaganya
 * di sini memeriksa BENTUKNYA — kolomnya benar-benar dibubarkan — bukan
 * sekadar "tidak ada galat".
 */

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function adminKartuPemesan(): User
{
    $role = Role::create(['name' => 'uji-pemesan-'.uniqid(), 'description' => 'uji kartu pemesan']);

    foreach (['akses_orcha', 'view_orcha_kesehatan'] as $nama) {
        $izin = Permission::firstOrCreate(['name' => $nama],
            ['display_name' => $nama, 'group' => 'orcha', 'description' => 'uji']);
        $role->permissions()->attach($izin->id);
    }

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

function barisKartuPemesan(array $ubah = []): array
{
    return array_merge([
        'id' => 12, 'kode' => 'OT-1312-PEMESAN', 'nama' => 'Bu Sri',
        'whatsapp' => '081234567890', 'email' => 'sri@contoh.test',
        'jumlah_peserta' => 1, 'pendamping_gratis' => 0, 'peserta_dibayar' => 1,
        'peserta' => [], 'jemput_per_titik' => ['Jogja' => ['Bu Sri']],
        'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false, 'peserta_belum_isi' => [],
        'paket' => ['id' => 5, 'nama' => 'Dieng Sunrise Open Trip', 'titik_jemput' => []],
        'keberangkatan_id' => 11,
        'keberangkatan' => ['id' => 11, 'rentang_tanggal' => '7 – 8 Desember 2026', 'aktif' => true],
        'tanggal_berangkat' => '2026-12-07', 'hari_ke_berangkat' => 1,
        'pengingat_pelunasan_pada' => null, 'titik_jemput' => 'Jogja',
        'catatan' => null, 'catatan_internal' => null,
        'status' => 'dp_masuk', 'status_label' => 'DP Masuk',
        'riwayat_penggantian' => [], 'surat_penggantian' => null,
        'surat_penggantian_pada' => null, 'tautan_kesehatan' => null,
        'dibuat_pada' => '2026-11-17T08:00:00+07:00',
        'tagihan' => [
            'total' => 800000, 'total_teks' => 'Rp 800.000',
            'sudah' => 300000, 'sudah_teks' => 'Rp 300.000',
            'sisa' => 500000, 'sisa_teks' => 'Rp 500.000',
            'dp' => 200000, 'dp_teks' => 'Rp 200.000', 'dp_persen' => 25,
            'lunas' => false, 'jenis_disarankan' => 'pelunasan',
        ],
        'pembayaran' => [], 'pembatalan' => null,
    ], $ubah);
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['baru' => 'Baru', 'dp_masuk' => 'DP Masuk'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
                'paket_wisata' => [],
            ]]);
        }

        return Http::response(['data' => barisKartuPemesan(
            app()->bound('uji.pemesan-ubah') ? app('uji.pemesan-ubah') : []
        )]);
    });
});

function htmlKartuPemesan(): string
{
    return Livewire::actingAs(adminKartuPemesan())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 12])
        ->html();
}

test('kartunya satu aliran ubin, bukan dua kolom yang panjangnya tidak pernah sama', function () {
    $html = htmlKartuPemesan();

    // Kisi faktanya ada...
    expect(substr_count($html, 'class="pd-fakta"'))->toBe(1);

    // ...dan pembelah lamanya benar-benar hilang, bukan sekadar tertimpa gaya
    // baru. Selama markahnya masih ada, siapa pun yang menghidupkan kembali
    // aturan .pd-duo mengembalikan petak putihnya tanpa satu pun tes merah.
    expect($html)->not->toContain('class="pd-duo"')
        ->and($html)->not->toContain('<div class="pd-blok">');
});

test('tiap fakta jadi ubin berikon — delapan buah, bukan empat medan dan empat baris', function () {
    $html = htmlKartuPemesan();

    // 4 keterangan pemesan + 4 keterangan perjalanan.
    expect(substr_count($html, 'class="pd-ubin"'))->toBe(8)
        ->and(substr_count($html, 'pd-ubin-ikon is-pemesan'))->toBe(4)
        ->and(substr_count($html, 'pd-ubin-ikon is-jalan'))->toBe(4);
});

test('ubin rombongan hilang kalau pendaftarannya memang belum punya rombongan', function () {
    /*
     | Pendaftaran lama tidak punya rombongan. Ubin bertuliskan "—" cuma
     | menambah benda yang harus diabaikan mata — dan di kisi berpecahan, ubin
     | yang tidak perlu itu ikut menentukan apakah barisnya habis dibagi.
     */
    app()->instance('uji.pemesan-ubah', ['keberangkatan' => null]);

    $html = htmlKartuPemesan();

    expect(substr_count($html, 'class="pd-ubin"'))->toBe(7)
        ->and($html)->not->toContain('ROMBONGAN');
});

test('lebar ubin PECAHAN, dan patokannya lebar kartu — bukan lebar layar', function () {
    /*
     | Dua hal yang masing-masing pernah menggigit di repo ini.
     |
     | 1. flex-basis minimum (mis. 15.5rem) membuat jumlah ubin per baris
     |    berubah-ubah: pada satu ukuran empat ubin jatuh 3 + 1, dan ubin yang
     |    sendirian melar selebar kartu untuk memuat dua kata. Pecahan membuat
     |    empat ubin selalu 4 atau 2 per baris — habis dibagi.
     |
     | 2. @media salah patokan di panel ini: sidebar 300px baru muncul pada
     |    ≥1200px, jadi kartu pada layar 1200px LEBIH SEMPIT daripada kartu
     |    pada layar 1100px. @media akan memberi bentuk lebar kepada yang
     |    sempit, persis terbalik.
     */
    $html = htmlKartuPemesan();

    expect($html)
        ->toContain('container-type: inline-size; container-name: fakta-pemesan;')
        ->toContain('@container fakta-pemesan (min-width: 62rem)')
        ->toContain('@container fakta-pemesan (max-width: 30rem)')
        ->toMatch('/\.pd-ubin\s*\{[^}]*flex:\s*1 1 calc\(50% - 5px\)/')
        // Tidak boleh kembali ke patokan minimum.
        ->not->toContain('flex: 1 1 15.5rem');
});

test('email panjang dipatahkan, bukan dibiarkan melebarkan kartunya', function () {
    /*
     | Satu alamat panitia sekolah (44 huruf, tanpa spasi) sudah cukup membuat
     | halaman menggulir mendatar di tablet begitu ubinnya selebar seperempat
     | kartu. Yang menahannya overflow-wrap, bukan lebar ubinnya.
     */
    $html = htmlKartuPemesan();

    expect($html)->toMatch('/\.pd-ubin-nilai\s*\{[^}]*overflow-wrap:\s*anywhere/');
});

test('catatan pemesan sebahasa dengan ubin, bukan slab kelabu bawaan Bootstrap', function () {
    /*
     | `bg-light` membuat catatan — keterangan tambahan — jadi benda paling
     | mencolok di kartu, lebih berat daripada nomor WhatsApp yang justru
     | dicari orang.
     */
    app()->instance('uji.pemesan-ubah', ['catatan' => 'Minta kursi depan karena mabuk perjalanan.']);

    $html = htmlKartuPemesan();

    expect($html)->toContain('pd-fakta-lebar pd-catatan-pemesan')
        ->not->toContain('pd-fakta-lebar p-3 rounded-3 bg-light');
});

test('alamat email dipatahkan di tempat yang masuk akal, bukan di tengah kata', function () {
    /*
     | Dilaporkan pemilik proyek dari layar sungguhan: alamatnya tergambar
     | "bertojunikrisnanto@gma / il.com".
     |
     | Sebabnya ubin seperempat kartu: alamat 28 huruf tanpa spasi tidak muat
     | satu baris, dan satu-satunya jalan yang tersisa bagi peramban adalah
     | memotong di mana saja. Alamat yang terpotong di tengah kata tidak bisa
     | dibaca ulang dengan yakin — padahal admin menyalinnya untuk mengirim
     | kwitansi.
     |
     | <wbr> hanya MENAWARKAN tempat patah; peramban memakainya lebih dulu
     | daripada memotong di tengah kata, dan mengabaikannya kalau memang muat
     | satu baris. Terukur dengan probe patahTengahKata: 1 pada 1120px dan
     | 1280px sebelum diperbaiki, 0 sesudahnya.
     */
    app()->instance('uji.pemesan-ubah', ['email' => 'bertojunikrisnanto@gmail.com']);

    $html = htmlKartuPemesan();

    expect($html)->toContain('bertojunikrisnanto<wbr>@gmail.<wbr>com')
        // Nilainya tetap utuh di tautannya — yang dipecah cuma tampilannya.
        ->and($html)->toContain('mailto:bertojunikrisnanto@gmail.com');
});

test('nilai yang dicetak mentah tetap dilarikan', function () {
    /*
     | Ubin email mencetak HTML mentah supaya <wbr> ikut tergambar. Itu
     | membuka satu-satunya pintu XSS di kartu ini, dan pintunya harus
     | tertutup oleh e() SEBELUM <wbr> disisipkan — bukan sesudahnya.
     */
    app()->instance('uji.pemesan-ubah', ['email' => '<script>alert(1)</script>@x.test']);

    $html = htmlKartuPemesan();

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->and($html)->toContain('&lt;script&gt;');
});

test('tombol ubah catatan sejajar judulnya, bukan satu baris sendiri', function () {
    /*
     | Catatan sebaris ("test catatan internal") dulu jadi blok setinggi tiga
     | baris: judul, isi, lalu tombol di barisnya sendiri. Yang paling memakan
     | tempat justru keterangan yang paling jarang dibaca.
     */
    app()->instance('uji.pemesan-ubah', ['catatan_internal' => 'test catatan internal']);

    $html = htmlKartuPemesan();

    expect($html)->toContain('class="pd-catatan-kepala"')
        ->toMatch('/\.pd-catatan-kepala\s*\{[^}]*justify-content:\s*space-between/')
        // Tombolnya memang di dalam baris judul itu.
        ->toMatch('/pd-catatan-kepala.*?Ubah catatan/s');
});
