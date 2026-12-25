<?php

/**
 * Surat tagihan SEWA KENDARAAN — berkas yang sampai 25 Des 2026 tidak ada.
 *
 * Dilaporkan pemilik proyek: "untuk sewa kendaraan untuk pdf tagihan belum
 * ada". Yang dipakai admin sebelumnya kwitansi sewa, dan kwitansi menjawab
 * pertanyaan yang lain: "berapa biayanya dan berapa yang sudah masuk".
 * Berkas yang judulnya terbaca sebagai bukti pembayaran, dikirim untuk
 * menagih uang yang belum masuk, berakhir diarsipkan sebagai bukti setor —
 * dan yang menemukannya kami, saat menagih pelunasan.
 *
 * Yang dijaga di sini: angkanya tidak bercabang, tombolnya tidak terbit
 * untuk keadaan yang Orcha pasti tolak, dan nama pilihan yang berbeda di
 * dua sisi diterjemahkan sebelum dikirim.
 */

use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail;
use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBantuBayar;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

require_once __DIR__.'/../Fikstur/sewa-vendor.php';

function adminTagihanSewa(): User
{
    $role = Role::create(['name' => 'uji-tag-sewa-'.uniqid(), 'description' => 'uji surat tagihan sewa']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

function sewaTagihanUji(array $ubah = []): array
{
    return array_merge([
        'id' => 5, 'kode' => 'SW-0001', 'nama' => 'Budi', 'whatsapp' => '0812', 'email' => null,
        'kendaraan' => ['id' => 1, 'nama' => 'Avanza', 'transmisi' => 'Matic', 'sebutan' => 'Mobil',
            'kapasitas' => 6, 'kursi_total' => 7],
        'sopir_label' => 'Lepas kunci', 'operasional_label' => '-', 'satuan' => 'hari',
        'satuan_label' => 'Hari', 'durasi' => 2, 'durasi_label' => '2 hari',
        'tanggal_mulai' => '2026-09-01', 'jam_mulai' => '08:00', 'dengan_sopir' => false,
        'lokasi_antar' => 'Jogja', 'lokasi_kembali' => 'Jogja', 'tujuan' => null, 'luar_kota' => false,
        'tanggal_selesai' => '2026-09-03', 'jam_selesai' => '08:00', 'jadwal_selesai' => null,
        'terlambat' => false, 'terlambat_menit' => 0,
        'denda_keterlambatan_usulan' => 0, 'denda_kerusakan_usulan' => 0,
        'rincian_denda_kerusakan' => [], 'rincian_denda' => [],
        'diserahkan_pada' => null, 'dikembalikan_pada' => null,
        'kilometer_awal' => null, 'kilometer_akhir' => null,
        'bahan_bakar_awal' => null, 'bahan_bakar_akhir' => null,
        'jaminan' => null, 'berkas_jaminan' => null,
        'kondisi_awal' => [], 'kondisi_akhir' => [], 'kerusakan_baru' => [],
        'kondisi_unit_terkini' => [], 'estimasi_biaya' => 500000,
        'denda_keterlambatan' => 0, 'denda_kerusakan' => 0, 'denda_lain' => 0,
        'catatan_denda' => null, 'total_denda' => 0, 'total_tagihan' => 500000,
        'catatan' => null,
        'status' => config('uji.tagsewa.status', 'baru'), 'status_label' => 'Baru',
        'dibuat_pada' => '2026-08-25T09:00:00+07:00',
        'tagihan' => [
            'total' => 500000, 'total_teks' => 'Rp 500.000',
            'sudah' => 0, 'sudah_teks' => 'Rp 0',
            'sisa' => config('uji.tagsewa.sisa', 500000),
            'sisa_teks' => 'Rp 500.000',
            'dp' => 150000, 'dp_teks' => 'Rp 150.000', 'dp_persen' => 30,
            'lunas' => config('uji.tagsewa.lunas', false),
            'jenis_disarankan' => 'dp',
        ],
        'menunggu_dicek' => ['nominal' => config('uji.tagsewa.menunggu', 0), 'berkas' => 0],
        'pembayaran_diterima' => [], 'pembayaran' => [], 'pembatalan' => null,
    ], $ubah);
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    config()->set('uji.tagsewa.lunas', false);
    config()->set('uji.tagsewa.status', 'baru');
    config()->set('uji.tagsewa.sisa', 500000);
    config()->set('uji.tagsewa.menunggu', 0);
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_penyewaan' => ['baru' => 'Baru'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)', 'sebagian' => 'Pembayaran Sebagian'],
                'doku' => ['aktif' => true, 'metode' => [
                    ['kode' => 'QRIS', 'label' => 'QRIS'],
                ]],
            ]]);
        }

        if (str_contains($permintaan->url(), '/tagihan')) {
            return Http::response('%PDF-1.4 surat tagihan sewa', 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="SURAT-TAGIHAN-SEWA-SW-0001.pdf"',
            ]);
        }

        return Http::response(['data' => sewaTagihanUji(), 'meta' => []]);
    });
});

/** Permintaan surat tagihan yang benar-benar sampai ke Orcha. */
function permintaanTagihanSewa(): ?string
{
    return collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => str_contains($p->url(), '/tagihan'))
        ?->url();
}

// ======================= BERKASNYA =======================

test('berkasnya diteruskan apa adanya, berikut nama berkas dari Orcha', function () {
    /*
     | Dirakit Orcha, bukan di sini: logo, alamat kantor, dan sosial di
     | kakinya hidup di sana. Menyalinnya ke lemon berarti dua tempat yang
     | harus diubah tiap kali alamat kantor berganti — dan yang satu akan
     | tertinggal.
     */
    $balasan = test()->actingAs(adminTagihanSewa())
        ->get('/admin/orcha/penyewaan/5/tagihan')
        ->assertOk();

    expect($balasan->headers->get('content-type'))->toContain('application/pdf');
    expect($balasan->headers->get('content-disposition'))
        ->toContain('SURAT-TAGIHAN-SEWA-SW-0001.pdf');
});

test('jalurnya menuju penyewaan, bukan pendaftaran', function () {
    // Dua jalur bernama /tagihan hidup berdampingan. Yang salah akan
    // membalas 404 dari Orcha untuk id yang kebetulan ada di tabel lain —
    // atau, lebih buruk, membalas surat milik pesanan orang lain.
    test()->actingAs(adminTagihanSewa())
        ->get('/admin/orcha/penyewaan/5/tagihan')
        ->assertOk();

    expect(permintaanTagihanSewa())
        ->toContain('/penyewaan/5/tagihan')
        ->not->toContain('/pendaftaran/');
});

test('jenis dan nominal yang dipilih admin ikut terkirim ke Orcha', function () {
    test()->actingAs(adminTagihanSewa())
        ->get('/admin/orcha/penyewaan/5/tagihan?jenis=sebagian&nominal=200000')
        ->assertOk();

    expect(permintaanTagihanSewa())
        ->toContain('jenis=sebagian')
        ->toContain('nominal=200000');
});

test('parameter karangan dari bilah alamat tidak diteruskan', function () {
    // Yang ditagihkan ke penyewa tidak boleh bisa disetir dari URL lebih
    // jauh daripada yang memang disediakan layarnya.
    test()->actingAs(adminTagihanSewa())
        ->get('/admin/orcha/penyewaan/5/tagihan?jenis=dp&potongan=99&kode=SW-LAIN')
        ->assertOk();

    expect(permintaanTagihanSewa())
        ->toContain('jenis=dp')
        ->not->toContain('potongan')
        ->not->toContain('SW-LAIN');
});

test('tanpa parameter, tidak ada jenis yang dipaksakan — Orcha yang menyarankan', function () {
    test()->actingAs(adminTagihanSewa())
        ->get('/admin/orcha/penyewaan/5/tagihan')
        ->assertOk();

    expect(permintaanTagihanSewa())->not->toContain('jenis=');
});

test('jalurnya menuntut izin Orcha', function () {
    // Suratnya memuat nama, WhatsApp, dan email penyewa.
    test()->actingAs(jvAdminTanpaIzin())
        ->get('/admin/orcha/penyewaan/5/tagihan')
        ->assertForbidden();
});

// ======================= TOMBOLNYA =======================

test('tombol surat tagihan ada di bilah perbuatan, di samping Kwitansi', function () {
    Livewire::actingAs(adminTagihanSewa())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->assertSee('Surat Tagihan')
        // Kwitansi tetap ada: dua berkas untuk dua pertanyaan, bukan
        // pengganti.
        ->assertSee('Kwitansi');
});

test('tombolnya hilang begitu lunas — Orcha menolak dengan 422', function () {
    /*
     | Tombol yang pasti gagal lebih buruk daripada tombol yang tidak ada:
     | yang menekannya membaca penolakan sebagai "berkasnya rusak", bukan
     | sebagai "uangnya sudah masuk".
     */
    config()->set('uji.tagsewa.lunas', true);
    config()->set('uji.tagsewa.sisa', 0);

    Livewire::actingAs(adminTagihanSewa())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->assertDontSee('Surat Tagihan');
});

test('tombolnya hilang untuk sewa yang dibatalkan', function () {
    config()->set('uji.tagsewa.status', 'batal');

    Livewire::actingAs(adminTagihanSewa())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->assertDontSee('Surat Tagihan');
});

test('bukti yang MASIH MENUNGGU dicek ikut menutup tombolnya', function () {
    /*
     | Cacat yang ditemukan saat jalur ini dibangun, dan ia tidak kelihatan
     | dari kode mana pun sendirian.
     |
     | Dua hitungan hidup berdampingan dan bedanya disengaja: `tagihan` dari
     | Orcha hanya menghitung uang yang sudah DITERIMA, supaya status pesanan
     | tidak bisa dimajukan oleh gambar yang belum diperiksa siapa pun.
     | Surat tagihan memakai hitungan yang lain — bukti yang masih menunggu
     | ikut dihitung, karena menagih ulang orang yang buktinya baru masuk
     | satu jam lalu membuatnya membayar dua kali.
     |
     | Tombol yang memakai hitungan pertama karena itu terbit untuk sewa yang
     | Orcha sendiri pasti tolak dengan 422.
     */
    config()->set('uji.tagsewa.menunggu', 500000);

    Livewire::actingAs(adminTagihanSewa())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->assertDontSee('Surat Tagihan');
});

// ======================= ANGKANYA TIDAK BERCABANG =======================

test('di halaman Bantu bayar pun, bukti yang menunggu dicek menutup tombolnya', function () {
    /*
     | Penjaga KEDUA untuk satu aturan, dan ia bukan salinan: syaratnya
     | dihitung di dua tempat — kartu di layar detail dan kaki borang di
     | halaman Bantu bayar — dan uji mutasi membuktikan yang kedua tidak
     | ikut terjaga oleh yang pertama. Mencabut pengurangnya dari komponen
     | Bantu bayar sempat LOLOS seluruh berkas uji ini.
     |
     | Dua tempat memang disengaja: layar detail membaca $sewa, halaman
     | Bantu bayar membaca $this->data, dan keduanya tidak saling melihat.
     */
    config()->set('uji.tagsewa.menunggu', 500000);

    $html = Livewire::actingAs(adminTagihanSewa())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->html();

    expect($html)->not->toContain('Surat tagihan (PDF)');
});

test('tombol di halaman Bantu bayar membawa jenis dan nominal yang sedang dipilih', function () {
    /*
     | Inilah yang membuat dua berkas tidak pernah menagih dua angka: tautan
     | WhatsApp dan surat tagihan lahir dari pilihan yang sama di layar yang
     | sama. Tanpa ini, admin yang baru memilih "sebagian Rp 200.000" tetap
     | mengunduh surat bernominal uang muka — dan penyewa mentransfer angka
     | yang tidak pernah dijanjikan.
     */
    $html = Livewire::actingAs(adminTagihanSewa())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->set('tautanJenis', 'sebagian')
        ->set('tautanNominal', '200.000')
        ->html();

    expect($html)->toContain('jenis=sebagian')
        ->toContain('nominal=200000');
});

test('pada jenis yang nominalnya dihitung Orcha, tautannya tidak membawa nominal', function () {
    $html = Livewire::actingAs(adminTagihanSewa())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->set('tautanJenis', 'sebagian')
        ->set('tautanNominal', '200.000')
        ->set('tautanJenis', 'dp')
        ->html();

    expect($html)->toContain('jenis=dp')
        ->not->toContain('nominal=200000');
});

test('"cicilan" diterjemahkan jadi "angsuran" sebelum dikirim ke Orcha', function () {
    /*
     | Penjaga yang lahir dari perbedaan nyata: layar sewa menamai pilihannya
     | 'cicilan', Orcha menamainya 'angsuran' dan memvalidasi dengan 'in:'.
     | Dikirim mentah, jawabannya 422 "jenis tagihan tidak sah" — dan admin
     | membaca itu sebagai berkasnya yang rusak, bukan sebagai dua nama untuk
     | satu hal.
     |
     | Keduanya TIDAK diseragamkan: mengganti nama pil berarti menyentuh dua
     | layar yang tidak dikeluhkan beserta ujinya. Yang diseragamkan apa yang
     | dikirim.
     */
    $komponen = Livewire::actingAs(adminTagihanSewa())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->set('tautanJenis', 'cicilan');

    expect($komponen->instance()->parameterSuratTagihan())
        ->toBe(['jenis' => 'angsuran']);
});
