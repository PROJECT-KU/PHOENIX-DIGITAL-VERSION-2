<?php

/**
 * Surat tagihan: lembar yang dibawa bendahara untuk mencairkan uang.
 *
 * Pasangan Bantu Bayar, bukan penggantinya. Bantu Bayar untuk panitia yang
 * membayar dari ponselnya; surat ini untuk bendahara sekolah yang harus
 * mengajukan pencairan lebih dulu, dan pengajuan itu menuntut lembar dengan
 * angka dan jatuh tempo — bukan tautan WhatsApp.
 *
 * Yang dijaga di sini: angkanya tidak bercabang. Jenis dan nominal yang sedang
 * dipilih di kartu Bantu Bayar ikut ke suratnya, sehingga tidak ada dua angka
 * beredar untuk satu kesepakatan yang sama.
 */

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranBantuBayar;
use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function adminSuratTagihan(): User
{
    $role = Role::create(['name' => 'uji-tagihan-'.uniqid(), 'description' => 'uji surat tagihan']);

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

function barisSuratTagihan(array $ubah = []): array
{
    return array_merge([
        'id' => 7, 'kode' => 'OT-0309-TAG001', 'nama' => 'Panitia Sekolah',
        'whatsapp' => '081234567890', 'email' => null,
        'jumlah_peserta' => 8, 'pendamping_gratis' => 0, 'peserta_dibayar' => 8,
        'peserta' => [], 'jemput_per_titik' => [],
        'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false, 'peserta_belum_isi' => [],
        'paket' => ['id' => 5, 'nama' => 'Study Tour SMA', 'titik_jemput' => []],
        'nama_paket' => 'Study Tour SMA',
        'tanggal_berangkat' => now()->addDays(40)->toDateString(),
        'hari_ke_berangkat' => 40, 'pengingat_pelunasan_pada' => null,
        'titik_jemput' => 'Halaman sekolah', 'catatan' => null, 'catatan_internal' => null,
        'status' => config('uji.tag.status', 'baru'), 'status_label' => 'Baru',
        'riwayat_penggantian' => [], 'surat_penggantian' => null, 'surat_penggantian_pada' => null,
        'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-0309-TAG001',
        'dibuat_pada' => now()->toIso8601String(),
        'tagihan' => [
            'total' => 8000000, 'total_teks' => 'Rp 8.000.000',
            'sudah' => 0, 'sudah_teks' => 'Rp 0',
            'sisa' => 8000000, 'sisa_teks' => 'Rp 8.000.000',
            'dp' => 2400000, 'dp_teks' => 'Rp 2.400.000', 'dp_persen' => 30,
            'lunas' => config('uji.tag.lunas', false),
            'jenis_disarankan' => 'dp',
        ],
        'pembayaran' => [], 'pembatalan' => null,
    ], $ubah);
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    config()->set('uji.tag.lunas', false);
    config()->set('uji.tag.status', 'baru');
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['baru' => 'Baru'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)', 'sebagian' => 'Pembayaran Sebagian'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
                'paket_wisata' => [],
                'doku' => ['aktif' => true, 'metode' => [
                    ['kode' => 'VIRTUAL_ACCOUNT_BCA', 'label' => 'Virtual Account BCA'],
                ]],
            ]]);
        }

        if (str_contains($permintaan->url(), '/tagihan')) {
            return Http::response('%PDF-1.4 surat tagihan', 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="SURAT-TAGIHAN-OT-0309-TAG001.pdf"',
            ]);
        }

        return Http::response(['data' => barisSuratTagihan()]);
    });
});

/** Permintaan surat tagihan yang benar-benar sampai ke Orcha. */
function permintaanSuratTagihan(): ?string
{
    return collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => str_contains($p->url(), '/tagihan'))
        ?->url();
}

test('berkasnya diteruskan apa adanya, berikut nama berkas dari Orcha', function () {
    /*
     | Dirakit Orcha, bukan di sini: logo, alamat kantor, dan sosial di kakinya
     | hidup di sana. Menyalinnya ke lemon berarti dua tempat yang harus diubah
     | tiap kali alamat kantor berganti — dan yang satu akan tertinggal.
     */
    $balasan = test()->actingAs(adminSuratTagihan())
        ->get('/admin/orcha/pendaftaran/7/tagihan')
        ->assertOk();

    expect($balasan->headers->get('content-type'))->toContain('application/pdf');
    expect($balasan->headers->get('content-disposition'))->toContain('SURAT-TAGIHAN-OT-0309-TAG001.pdf');
});

test('jenis dan nominal yang dipilih admin ikut terkirim ke Orcha', function () {
    test()->actingAs(adminSuratTagihan())
        ->get('/admin/orcha/pendaftaran/7/tagihan?jenis=sebagian&nominal=2000000')
        ->assertOk();

    expect(permintaanSuratTagihan())
        ->toContain('jenis=sebagian')
        ->toContain('nominal=2000000');
});

test('parameter karangan dari bilah alamat tidak diteruskan', function () {
    /*
     | Yang ditagihkan ke pelanggan tidak boleh bisa disetir dari URL lebih
     | jauh daripada yang memang disediakan layarnya.
     */
    test()->actingAs(adminSuratTagihan())
        ->get('/admin/orcha/pendaftaran/7/tagihan?jenis=dp&potongan=99&kode=OT-LAIN')
        ->assertOk();

    expect(permintaanSuratTagihan())
        ->toContain('jenis=dp')
        ->not->toContain('potongan')
        ->not->toContain('OT-LAIN');
});

test('tanpa parameter, tidak ada jenis yang dipaksakan — Orcha yang menyarankan', function () {
    // Dua jawaban untuk "apa yang ditagih berikutnya" adalah asal perselisihan
    // yang tidak bisa diselesaikan siapa pun.
    test()->actingAs(adminSuratTagihan())
        ->get('/admin/orcha/pendaftaran/7/tagihan')
        ->assertOk();

    expect(permintaanSuratTagihan())->not->toContain('jenis=');
});

test('tautan di laci Unduh ada selama masih ada yang harus dibayar', function () {
    Livewire::actingAs(adminSuratTagihan())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertSee('Surat tagihan (yang masih harus dibayar)')
        // Kwitansi tetap ada: dua berkas untuk dua pembaca, bukan pengganti.
        ->assertSee('Bukti pembayaran (kwitansi)');
});

test('tautannya hilang begitu lunas — Orcha menolak dengan 422', function () {
    /*
     | Tombol yang pasti gagal lebih buruk daripada tombol yang tidak ada: yang
     | menekannya membaca penolakan sebagai "sistemnya bermasalah".
     */
    config()->set('uji.tag.lunas', true);

    Livewire::actingAs(adminSuratTagihan())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertDontSee('Surat tagihan (yang masih harus dibayar)');
});

test('tautannya hilang untuk pendaftaran yang dibatalkan', function () {
    config()->set('uji.tag.status', 'batal');

    Livewire::actingAs(adminSuratTagihan())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertDontSee('Surat tagihan (yang masih harus dibayar)');
});

test('tombol di halaman Bantu Bayar membawa jenis dan nominal yang sedang dipilih', function () {
    /*
     | Inilah yang membuat dua berkas tidak pernah menagih dua angka: tautan
     | WhatsApp dan surat tagihan dibuat dari pilihan yang sama di layar yang
     | sama. Tanpa ini, admin yang sudah memilih "sebagian Rp 2.000.000" tetap
     | mengunduh surat bernominal uang muka.
     |
     | Dipindah ke OrchaPendaftaranBantuBayar bersama panelnya (24 Des 2026),
     | dan pemindahan itulah yang membuktikan penjaga ini bukan formalitas:
     | halaman barunya sempat menautkan surat tagihan TANPA kedua parameter,
     | dan uji inilah yang menangkapnya.
     */
    $html = Livewire::actingAs(adminSuratTagihan())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '2.000.000')
        ->html();

    expect($html)->toContain('jenis=sebagian')
        ->toContain('nominal=2000000');
});

test('pada jenis yang nominalnya dihitung Orcha, tautannya tidak membawa nominal', function () {
    $html = Livewire::actingAs(adminSuratTagihan())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '2.000.000')
        ->set('bantuJenis', 'dp')
        ->html();

    expect($html)->toContain('jenis=dp')
        ->not->toContain('nominal=2000000');
});
