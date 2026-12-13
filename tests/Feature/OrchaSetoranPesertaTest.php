<?php

/**
 * Setoran peserta di layar detail: siapa yang sudah menyetor ke panitianya.
 *
 * Pertanyaan ini ditanyakan setiap hari pada rombongan study tour dan sebelum
 * ini tidak punya tempat di mana pun — yang tersimpan hanya uang yang sampai
 * ke KAMI, sementara yang ditanyakan bendahara kelas adalah "Rani sudah bayar
 * belum?".
 *
 * Yang dijaga PALING KERAS: layar ini tidak boleh membuat angkanya terbaca
 * sebagai pembayaran kepada kami. Uangnya masih di tangan panitia, dan kartu
 * yang menyaru sebagai bagian dari tagihan membuat admin berhenti menagih
 * uang yang belum pernah masuk rekening.
 */

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function adminSetoran(): User
{
    $role = Role::create(['name' => 'uji-setoran-'.uniqid(), 'description' => 'uji setoran peserta']);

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

function pendaftaranSetoran(array $ubah = []): array
{
    return array_merge([
        'id' => 9, 'kode' => 'OT-1212-SET001', 'nama' => 'Bu Rini (panitia)',
        'whatsapp' => '081234567890', 'email' => null,
        'jumlah_peserta' => 4, 'pendamping_gratis' => 0, 'peserta_dibayar' => 4,
        'peserta' => [
            ['nama' => 'Rani', 'titik_jemput' => 'Sekolah'],
            ['nama' => 'Bima', 'titik_jemput' => 'Sekolah'],
            ['nama' => 'Sari', 'titik_jemput' => 'Sekolah'],
            ['nama' => 'Dika', 'titik_jemput' => 'Sekolah'],
        ],
        'jemput_per_titik' => [], 'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false, 'peserta_belum_isi' => [],
        'paket' => ['id' => 5, 'nama' => 'Study Tour SMA', 'titik_jemput' => []],
        'nama_paket' => 'Study Tour SMA',
        'tanggal_berangkat' => now()->addDays(40)->toDateString(),
        'hari_ke_berangkat' => 40, 'pengingat_pelunasan_pada' => null,
        'titik_jemput' => 'Sekolah', 'catatan' => null, 'catatan_internal' => null,
        'status' => 'dp', 'status_label' => 'DP Masuk',
        'riwayat_penggantian' => [], 'surat_penggantian' => null, 'surat_penggantian_pada' => null,
        'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-1212-SET001',
        'dibuat_pada' => now()->toIso8601String(),
        'tagihan' => [
            'total' => 4000000, 'total_teks' => 'Rp 4.000.000',
            'sudah' => 1200000, 'sudah_teks' => 'Rp 1.200.000',
            'sisa' => 2800000, 'sisa_teks' => 'Rp 2.800.000',
            'dp' => 1000000, 'dp_teks' => 'Rp 1.000.000', 'dp_persen' => 25,
            'lunas' => false, 'jenis_disarankan' => 'pelunasan',
        ],
        'saldo_pemesan' => [
            'nominal' => 0, 'nominal_teks' => 'Rp 0', 'jumlah' => 0,
            'bisa_dipakai' => 0, 'bisa_dipakai_teks' => 'Rp 0',
        ],
        'setoran' => [
            'peserta' => [
                ['nama' => 'Rani', 'terkumpul' => 1000000, 'terkumpul_teks' => 'Rp 1.000.000', 'kali' => 2, 'belum_setor' => false],
                ['nama' => 'Bima', 'terkumpul' => 1000000, 'terkumpul_teks' => 'Rp 1.000.000', 'kali' => 1, 'belum_setor' => false],
                ['nama' => 'Sari', 'terkumpul' => 0, 'terkumpul_teks' => 'Rp 0', 'kali' => 0, 'belum_setor' => true],
                ['nama' => 'Dika', 'terkumpul' => 0, 'terkumpul_teks' => 'Rp 0', 'kali' => 0, 'belum_setor' => true],
            ],
            'terkumpul' => 2000000, 'terkumpul_teks' => 'Rp 2.000.000',
            'sampai_ke_kami' => 1200000, 'sampai_ke_kami_teks' => 'Rp 1.200.000',
            'di_tangan_panitia' => 800000, 'di_tangan_panitia_teks' => 'Rp 800.000',
            'belum_setor' => 2, 'sudah_setor' => 2,
            'jatah_rata' => 1000000, 'jatah_rata_teks' => 'Rp 1.000.000',
            'luar_daftar' => [],
        ],
        'pembayaran' => [], 'pembatalan' => null,
    ], $ubah);
}

function fakeSetoran(array $pendaftaran, array $riwayat = []): void
{
    Http::fake(function ($permintaan) use ($pendaftaran, $riwayat) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['dp' => 'DP Masuk'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
                'paket_wisata' => [],
                'doku' => ['aktif' => false, 'metode' => []],
            ]]);
        }

        if (str_contains($permintaan->url(), '/setoran')) {
            return $permintaan->method() === 'POST'
                ? Http::response(['pesan' => 'Setoran Rp 500.000 dari Sari dicatat.'], 201)
                : Http::response(['data' => ['ringkasan' => [], 'riwayat' => $riwayat]]);
        }

        return Http::response(['data' => $pendaftaran]);
    });
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
});

// ======================= YANG PALING MENENTUKAN =======================

test('kartunya menyatakan angkanya TIDAK mengurangi tagihan', function () {
    fakeSetoran(pendaftaranSetoran());

    $html = Livewire::actingAs(adminSetoran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->assertOk()
        ->html();

    /*
     | Uangnya masih di tangan panitia. Kartu yang menyaru sebagai bagian dari
     | tagihan membuat admin berhenti menagih uang yang belum pernah masuk
     | rekening — dan itu kerugian yang tidak menghasilkan satu pun galat.
     */
    expect($html)->toContain('id="bg-setoran"');
    expect($html)->toContain('tidak mengurangi tagihan');
    expect($html)->toContain('bukan uang yang masuk ke kami');
});

test('kartunya ada di tab peserta, bukan di tab uang', function () {
    fakeSetoran(pendaftaranSetoran());

    $html = Livewire::actingAs(adminSetoran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->html();

    // Bersebelahan dengan Ringkasan Uang ia akan terbaca sebagai bagian dari
    // tagihan, dan itu persis kesalahan yang harus dicegah.
    expect($html)->toMatch('/x-show="tab === .peserta."[^>]*>\s*<div class="dsb-kartu k-12" id="bg-setoran"/');
});

test('menyebut selisih antara yang terkumpul panitia dan yang sampai ke kami', function () {
    fakeSetoran(pendaftaranSetoran());

    $html = Livewire::actingAs(adminSetoran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->html();

    // Perkara yang paling sering terjadi: panitia yakin sudah mengumpulkan
    // hampir semuanya, kami mencatat baru separuh, dan keduanya benar.
    expect($html)->toContain('Masih di tangan panitia');
    expect($html)->toContain('Rp 800.000');
});

test('selisih minus disebut artinya, bukan dibiarkan jadi angka bertanda', function () {
    $data = pendaftaranSetoran();
    $data['setoran']['di_tangan_panitia'] = -2000000;
    $data['setoran']['di_tangan_panitia_teks'] = 'Rp 2.000.000';
    fakeSetoran($data);

    $html = Livewire::actingAs(adminSetoran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->html();

    // Panitia yang sudah mentransfer lebih banyak daripada yang tercatat
    // terkumpul berarti ada setoran yang BELUM dicatat — keterangan yang
    // berguna, dan tidak terbaca dari angkanya sendiri.
    expect($html)->toContain('Belum dicatat setorannya');
    expect($html)->toContain('bukan kelebihan bayar');
});

// ======================= SIAPA YANG BELUM =======================

test('menandai siapa yang belum menyetor sama sekali', function () {
    fakeSetoran(pendaftaranSetoran());

    $html = Livewire::actingAs(adminSetoran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->html();

    expect($html)->toContain('2 belum menyetor');
    expect($html)->toContain('Belum ada setoran yang tercatat');
});

test('jatah rata disebut ancar-ancar, dan tidak dipakai menandai lunas', function () {
    fakeSetoran(pendaftaranSetoran());

    $html = Livewire::actingAs(adminSetoran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->html();

    /*
     | Rani menyetor Rp 1.000.000 dari jatah rata Rp 1.000.000, tetapi yang
     | tertulis "Sudah setor" — bukan "Lunas". Rombongan dengan pendamping
     | gratis atau harga berbeda per orang tidak terbagi rata, dan menandai
     | seseorang lunas dengan angka yang salah lebih buruk daripada tidak
     | menandai apa pun.
     */
    expect($html)->toContain('Ancar-ancar jatah rata');
    expect($html)->toContain('Bukan patokan lunas');
    expect($html)->toContain('Sudah setor');
});

test('setoran bernama di luar daftar peserta tetap disebut', function () {
    $data = pendaftaranSetoran();
    $data['setoran']['luar_daftar'] = [
        ['nama' => 'Anak Baru', 'terkumpul' => 600000, 'terkumpul_teks' => 'Rp 600.000'],
    ];
    fakeSetoran($data);

    $html = Livewire::actingAs(adminSetoran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->html();

    // Membuangnya membuat totalnya tidak pernah cocok dengan isi tabelnya, dan
    // yang mencari sebabnya tidak punya satu pun petunjuk.
    expect($html)->toContain('nama yang tidak ada di daftar peserta');
    expect($html)->toContain('Anak Baru');
});

// ======================= MENCATATNYA =======================

test('formulirnya hanya terbuka untuk peserta yang dipilih', function () {
    fakeSetoran(pendaftaranSetoran());

    $layar = Livewire::actingAs(adminSetoran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->call('bukaSetor', 'Sari');

    expect($layar->get('setorUntuk'))->toBe('Sari');
    // Tanggalnya hari ini: setoran dicatat pada hari uangnya diterima panitia.
    expect($layar->get('setor.tanggal'))->toBe(now()->toDateString());
    expect($layar->html())->toContain('Catat setoran Sari');
});

test('nominal dikirim sebagai angka, berikut nama pesertanya', function () {
    fakeSetoran(pendaftaranSetoran());

    Livewire::actingAs(adminSetoran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->call('bukaSetor', 'Sari')
        ->set('setor.nominal', '500.000')
        ->call('catatSetoran');

    $kirim = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => $p->method() === 'POST' && str_contains($p->url(), '/setoran'));

    expect($kirim)->not->toBeNull();
    expect($kirim->data()['nominal'])->toBe(500000);
    expect($kirim->data()['nama_peserta'])->toBe('Sari');
    expect($kirim->data()['cara'])->toBe('tunai');
});

test('menolak setoran nol tanpa menembak Orcha', function () {
    fakeSetoran(pendaftaranSetoran());

    Livewire::actingAs(adminSetoran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->call('bukaSetor', 'Sari')
        ->set('setor.nominal', '0')
        ->call('catatSetoran')
        ->assertHasErrors('setor.nominal');

    // Setoran nol tidak menyetor apa pun tetapi ikut menandai pesertanya
    // "sudah setor" — jawaban yang salah untuk pertanyaan utama kartu ini.
    $kirim = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => $p->method() === 'POST' && str_contains($p->url(), '/setoran'));

    expect($kirim)->toBeNull();
});

test('menolak setoran di bawah seribu — dan penjaganya BUKAN aturan required', function () {
    fakeSetoran(pendaftaranSetoran());

    /*
     | Uji ini lahir dari uji mutasi, dan sebabnya pantas dicatat.
     |
     | Kasus "setoran nol" di atas ternyata TIDAK menyentuh penjaga nominal
     | sama sekali: "0" dirapikan oleh keRupiah() menjadi teks KOSONG, lalu
     | ditangkap aturan required — jadi ujinya tetap hijau walau penjaganya
     | dimatikan. Penjaga yang lolos hampa seperti itu persis yang dicari uji
     | mutasi.
     |
     | Rp 500 bertahan melewati pemformatan, jadi yang menolaknya memang
     | penjaga nominalnya sendiri.
     */
    Livewire::actingAs(adminSetoran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->call('bukaSetor', 'Sari')
        ->set('setor.nominal', '500')
        ->call('catatSetoran')
        ->assertHasErrors('setor.nominal');

    $kirim = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => $p->method() === 'POST' && str_contains($p->url(), '/setoran'));

    expect($kirim)->toBeNull();
});

test('tidak menawarkan pencatatan pada pesanan yang dibatalkan', function () {
    fakeSetoran(pendaftaranSetoran(['status' => 'batal', 'status_label' => 'Batal']));

    $html = Livewire::actingAs(adminSetoran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->html();

    expect($html)->toContain('id="bg-setoran"');
    expect($html)->not->toMatch('/wire:click="bukaSetor\(/');
});

// ======================= RIWAYATNYA =======================

test('riwayat setoran tidak diambil sebelum panelnya dibuka', function () {
    fakeSetoran(pendaftaranSetoran());

    Livewire::actingAs(adminSetoran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9]);

    /*
     | Rombongan 45 orang yang menyetor dua kali masing-masing berarti 90 baris
     | terkirim di setiap pembukaan halaman, untuk daftar yang tidak tampil
     | sebelum ada yang mengetuknya.
     */
    $ambil = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => $p->method() === 'GET' && str_contains($p->url(), '/setoran'));

    expect($ambil)->toBeNull();
});

test('riwayatnya tampil setelah dibuka, dan bisa dihapus lewat dialog yang menyebut nominalnya', function () {
    fakeSetoran(pendaftaranSetoran(), [[
        'id' => 41, 'nama_peserta' => 'Rani', 'nominal' => 500000,
        'nominal_teks' => 'Rp 500.000', 'tanggal' => now()->toDateString(),
        'cara' => 'tunai', 'catatan' => 'Cicilan ke-2', 'dicatat_oleh' => 'admin',
        'dibuat_pada' => now()->toIso8601String(),
    ]]);

    $html = Livewire::actingAs(adminSetoran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->call('togelRiwayatSetor')
        ->html();

    /*
     | Nominal dan nama jadi DUA benda, bukan satu teks "Rp 500.000 · Rani".
     |
     | Bentuk lama merangkai keduanya dengan titik tengah dalam satu baris
     | tebal, lalu menaruh tanggal/cara/catatan di baris kedua — dan seluruh
     | sisa lebar baris, lebih dari separuh kartu, kosong sampai tombol hapus
     | di tepi kanan. Sekarang nominalnya tebal, namanya redup di sebelahnya,
     | dan keterangannya mengisi kolomnya sendiri.
     */
    expect($html)->toContain('<strong>Rp 500.000</strong>');
    expect($html)->toMatch('/<strong>Rp 500\.000<\/strong>\s*<span>Rani<\/span>/');
    expect($html)->not->toContain('Rp 500.000 · Rani');

    expect($html)->toContain('Cicilan ke-2');
    expect($html)->toMatch('/data-action="hapusSetoran"/');
    expect($html)->toContain('Hapus setoran Rp 500.000?');
    // Dialognya menyebutkan bahwa tagihan TIDAK berubah: peringatan yang lebih
    // menakutkan daripada kenyataannya membuat orang berhenti membacanya.
    expect($html)->toContain('Tagihan pesanan ini tidak berubah');
});

test('hapus setoran menembak alamat setoran pesanan ini', function () {
    fakeSetoran(pendaftaranSetoran());

    Livewire::actingAs(adminSetoran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->call('hapusSetoran', 41);

    $hapus = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => $p->method() === 'DELETE');

    expect($hapus)->not->toBeNull();
    expect($hapus->url())->toContain('/pendaftaran/9/setoran/41');
});

test('tidak ada kartu setoran kalau Orcha tidak mengirimnya', function () {
    // Orcha versi lama (belum ada tabelnya) tidak mengirim kunci 'setoran'.
    // Kartu yang tetap tergambar dari larik kosong menampilkan "Rp 0" di
    // semua angkanya dan terbaca sebagai "tidak ada yang menyetor".
    $data = pendaftaranSetoran();
    unset($data['setoran']);
    fakeSetoran($data);

    $html = Livewire::actingAs(adminSetoran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->html();

    expect($html)->not->toContain('id="bg-setoran"');
});
