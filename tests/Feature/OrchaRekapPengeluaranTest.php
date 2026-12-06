<?php

use App\Livewire\Pages\Admin\Orcha\Rab\OrchaRabRekap;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Layar rekap pengeluaran sesudah trip jalan.
 *
 * Hitungannya milik Orcha. Yang diuji di sini: lemon mengirim ke medan yang
 * benar, membedakan kosong dari nol, melampirkan bukti dengan NAMA MEDAN
 * yang diterima Orcha, dan MENGATAKAN bedanya hemat dengan kurang bayar —
 * dua hal berlawanan yang angkanya sama.
 */
function barisRekap(array $ubah = []): array
{
    return array_merge([
        'biaya_id' => 31,
        'realisasi_id' => null,
        'di_luar_rab' => false,
        'kategori' => 'akomodasi',
        'kategori_label' => 'Akomodasi',
        'nama' => 'Hotel Fave',
        'vendor' => 'Hotel Fave Malioboro',
        'vendor_kontak' => '0274-555000',
        'penjelasan' => 'Rp 8.000.000 × 1 rombongan',
        'rab' => 8_000_000,
        'rab_teks' => 'Rp 8.000.000',
        'tagihan' => null,
        'tagihan_teks' => null,
        'dibayar' => 0,
        'dibayar_teks' => 'Rp 0',
        'hemat' => null,
        'kurang_bayar' => null,
        'lunas' => false,
        'sudah_direkap' => false,
        'pic' => null,
        'catatan' => null,
        'tanpa_bukti' => 0,
        'bayar' => [],
    ], $ubah);
}

function palsukanRekap(array $baris, array $ringkas = [], string $status = 'selesai'): void
{
    Http::fake(function (Request $r) use ($baris, $ringkas, $status) {
        $jalur = parse_url($r->url(), PHP_URL_PATH);

        if (str_contains($jalur, '/rekap')) {
            return Http::response(['data' => array_merge([
                'baris' => $baris,
                'per_kategori' => [],
                'rab_total' => 8_000_000,
                'tagihan_total' => 0,
                'dibayar_total' => 0,
                'hemat' => 0,
                'kurang_bayar' => 0,
                'harga_jual' => 10_000_000,
                'untung_rencana' => 2_000_000,
                'untung_nyata' => 2_000_000,
                'jumlah_baris' => count($baris),
                'belum_direkap' => [],
                'bayar_tanpa_bukti' => 0,
                'lengkap' => true,
                'rab' => [
                    'id' => 7, 'kode' => 'RAB-2611-J2UX', 'judul' => 'Private Trip Dieng',
                    'status' => $status, 'status_label' => ucfirst($status),
                    'tanggal_mulai' => '2026-11-01', 'jumlah_peserta' => 11,
                ],
                'jenis_bayar' => [
                    'dp' => 'DP / Uang muka', 'pelunasan' => 'Pelunasan',
                    'cicilan' => 'Cicilan', 'refund' => 'Refund / Uang kembali',
                ],
                'kategori' => [
                    'transportasi' => 'Transportasi', 'akomodasi' => 'Akomodasi',
                    'konsumsi' => 'Konsumsi', 'lainnya' => 'Lain-lain',
                ],
            ], $ringkas)], str_contains($jalur, '/bayar') && $r->method() === 'POST' ? 201 : 200);
        }

        return Http::response(['data' => [], 'meta' => []]);
    });
}

/* ========================= KERANGKA & KALIMAT ========================= */

test('layar rekap memakai kerangka dasbor lemon', function () {
    palsukanRekap([barisRekap()]);

    $isi = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();

    foreach (['dsb-hero', 'dsb-rak', 'dsb-kartu', 'dsb-isian'] as $k) {
        expect($isi)->toContain($k);
    }

    expect($isi)->not->toContain('card border-0 shadow-sm rounded-4');
});

test('kurang bayar disebut utang, bukan untung', function () {
    palsukanRekap([barisRekap(['tagihan' => 8_000_000, 'dibayar' => 7_000_000, 'hemat' => 0,
        'kurang_bayar' => 1_000_000, 'sudah_direkap' => true])],
        ['tagihan_total' => 8_000_000, 'dibayar_total' => 7_000_000,
            'hemat' => 0, 'kurang_bayar' => 1_000_000]);

    /*
     | Inilah seluruh gunanya layar ini. "RAB − dibayar" pada kasus ini dan
     | pada kasus cashback sama persis: 1 juta. Yang satu utang, yang satu
     | untung.
     */
    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('Masih kurang bayar')
        ->assertSee('Ini utang, bukan untung.', false);
});

test('cashback disebut hemat', function () {
    palsukanRekap([barisRekap(['tagihan' => 7_000_000, 'dibayar' => 7_000_000, 'hemat' => 1_000_000,
        'kurang_bayar' => 0, 'lunas' => true, 'sudah_direkap' => true])],
        ['tagihan_total' => 7_000_000, 'dibayar_total' => 7_000_000,
            'hemat' => 1_000_000, 'kurang_bayar' => 0, 'untung_nyata' => 3_000_000]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('Hemat')
        ->assertSee('vendor menagih lebih murah daripada RAB', false);
});

test('baris yang belum direkap disebut namanya', function () {
    palsukanRekap([barisRekap()], ['belum_direkap' => ['Hotel Fave'], 'lengkap' => false]);

    /*
     | Satu hotel yang terlewat membuat seluruh laporannya salah, dan
     | angkanya tetap terlihat masuk akal.
     */
    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('belum diisi tagihannya')
        ->assertSee('Hotel Fave');
});

test('pembayaran tanpa bukti disebut', function () {
    palsukanRekap([barisRekap(['tanpa_bukti' => 1])], ['bayar_tanpa_bukti' => 1]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('belum ada buktinya');
});

test('trip yang belum selesai ditawari ditandai selesai', function () {
    palsukanRekap([barisRekap()], [], 'disetujui');

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('belum ditandai selesai', false)
        ->assertSee('Tandai Selesai');
});

test('trip selesai tidak menampilkan ajakan itu', function () {
    palsukanRekap([barisRekap()], [], 'selesai');

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertDontSee('Tandai Selesai');
});

/* ============================== PENGIRIMAN ============================== */

test('tagihan kosong dikirim null, bukan nol', function () {
    palsukanRekap([barisRekap(['tagihan' => 7_000_000, 'sudah_direkap' => true])]);

    Livewire::actingAs(adminRab())
        ->test(OrchaRabRekap::class, ['rab' => 7])
        ->set('tagihan.31', '')
        ->call('simpanTagihan', 31);

    /*
     | null mengembalikannya ke "belum direkap"; nol berarti tagihannya
     | memang nol — destinasi yang ternyata gratis. Mengirim 0 untuk kotak
     | yang dikosongkan menyembunyikan baris itu dari daftar tunggakan.
     */
    Http::assertSent(fn (Request $r) => $r->method() === 'POST'
        && str_contains($r->url(), '/rekap/biaya/31')
        && $r['tagihan'] === null);
});

test('tagihan nol dikirim sebagai nol', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())
        ->test(OrchaRabRekap::class, ['rab' => 7])
        ->set('tagihan.31', '0')
        ->call('simpanTagihan', 31);

    Http::assertSent(fn (Request $r) => $r->method() === 'POST'
        && str_contains($r->url(), '/rekap/biaya/31')
        && $r['tagihan'] === 0);
});

test('tagihan bertitik dikirim sebagai angka bersih', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())
        ->test(OrchaRabRekap::class, ['rab' => 7])
        ->set('tagihan.31', '7.000.000')
        ->set('pic.31', 'Berto')
        ->call('simpanTagihan', 31);

    // Disaring ke POST dulu: permintaan GET /rekap yang mendahuluinya tidak
    // punya kunci 'tagihan' sama sekali, dan membacanya melempar galat yang
    // menunjuk ke berkas uji alih-alih ke fiturnya.
    Http::assertSent(fn (Request $r) => $r->method() === 'POST'
        && str_contains($r->url(), '/rekap/biaya/31')
        && $r['tagihan'] === 7000000 && $r['pic'] === 'Berto');
});

test('pembayaran dikirim ke jalur bayar', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())
        ->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaBayar', 31)
        ->set('bayar.jenis', 'dp')
        ->set('bayar.nominal', '500.000')
        ->set('bayar.tanggal', '2026-10-20')
        ->call('simpanBayar')
        ->assertHasNoErrors();

    Http::assertSent(fn (Request $r) => $r->method() === 'POST'
        && str_contains($r->url(), '/rekap/biaya/31/bayar')
        && $r['jenis'] === 'dp' && $r['nominal'] === 500000);
});

test('nominal kosong ditolak sebelum menyentuh Orcha', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())
        ->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaBayar', 31)
        ->set('bayar.nominal', '')
        ->call('simpanBayar')
        ->assertHasErrors('bayar.nominal');

    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/bayar'));
});

test('bukti dilampirkan dengan nama medan bukti, bukan gambar', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())
        ->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaBayar', 31)
        ->set('bayar.nominal', '500.000')
        ->set('bukti', UploadedFile::fake()->image('transfer.jpg'))
        ->call('simpanBayar')
        ->assertHasNoErrors();

    /*
     | Orcha memvalidasi medan bernama `bukti`. Berkas yang sampai dengan
     | nama lain membuat validasinya berkata "bukti harus berupa gambar"
     | untuk berkas yang sebenarnya ADA — galat yang menunjuk ke arah yang
     | salah.
     */
    Http::assertSent(function (Request $r) {
        if (! str_contains($r->url(), '/bayar')) {
            return false;
        }

        $nama = collect($r->data())->pluck('name')->all();

        return in_array('bukti', $nama, true) && ! in_array('gambar', $nama, true);
    });
});

test('mengganti bukti dikirim ke jalur bukti', function () {
    palsukanRekap([barisRekap(['bayar' => [[
        'id' => 55, 'jenis' => 'dp', 'jenis_label' => 'DP / Uang muka',
        'nominal' => 500_000, 'nominal_teks' => 'Rp 500.000', 'arah' => 1,
        'tanggal' => '2026-10-20', 'tanggal_teks' => '20 Okt 2026',
        'bukti' => '/storage/bukti-bayar/a.webp', 'bukti_diganti' => 0, 'bukti_lain' => [], 'bukti_jumlah' => 1,
        'oleh' => 'Berto', 'catatan' => null,
    ]]])]);

    Livewire::actingAs(adminRab())
        ->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaGanti', 55)
        ->set('buktiBaru', UploadedFile::fake()->image('baru.jpg'))
        ->call('simpanGantiBukti')
        ->assertHasNoErrors();

    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/rekap/bayar/55/bukti'));
});

test('pembayaran yang sudah tercatat tampil beserta penanda buktinya', function () {
    palsukanRekap([barisRekap(['bayar' => [
        [
            'id' => 55, 'jenis' => 'dp', 'jenis_label' => 'DP / Uang muka',
            'nominal' => 500_000, 'nominal_teks' => 'Rp 500.000', 'arah' => 1,
            'tanggal' => '2026-10-20', 'tanggal_teks' => '20 Okt 2026',
            'bukti' => null, 'bukti_diganti' => 0, 'bukti_lain' => [], 'bukti_jumlah' => 1, 'oleh' => 'Berto', 'catatan' => null,
        ],
        [
            'id' => 56, 'jenis' => 'refund', 'jenis_label' => 'Refund / Uang kembali',
            'nominal' => 1_000_000, 'nominal_teks' => 'Rp 1.000.000', 'arah' => -1,
            'tanggal' => '2026-11-02', 'tanggal_teks' => '2 Nov 2026',
            'bukti' => '/storage/bukti-bayar/b.webp', 'bukti_diganti' => 2, 'bukti_lain' => [], 'bukti_jumlah' => 1,
            'oleh' => 'Berto', 'catatan' => null,
        ],
    ]])]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('DP / Uang muka')
        ->assertSee('belum ada bukti')
        // Uang yang KEMBALI ditandai minus, bukan ikut terbaca sebagai keluar.
        ->assertSee('− Rp 1.000.000', false)
        // Berapa kali buktinya diganti — pertanyaan yang muncul saat catatan
        // uang dipersoalkan.
        ->assertSee('diganti 2×', false);
});

test('catatan pembayaran ikut terbaca, bukan hilang sesudah diketik', function () {
    /*
     | Kotak catatan ada di panel "Bayar", isinya dikirim dan disimpan Orcha —
     | lalu tidak pernah digambar lagi. Yang mengisinya yakin catatannya
     | tersimpan; yang membuka rekap sebulan kemudian tidak pernah tahu ia
     | ada. Justru di situ gunanya: kalimat seperti "transfer dari rekening
     | pribadi, diganti kantor" adalah yang dicari saat uangnya dipersoalkan.
     */
    palsukanRekap([barisRekap(['bayar' => [[
        'id' => 55, 'jenis' => 'dp', 'jenis_label' => 'DP / Uang muka',
        'nominal' => 500_000, 'nominal_teks' => 'Rp 500.000', 'arah' => 1,
        'tanggal' => '2026-10-20', 'tanggal_teks' => '20 Okt 2026',
        'bukti' => null, 'bukti_diganti' => 0, 'bukti_lain' => [], 'bukti_jumlah' => 1, 'oleh' => 'Berto',
        'catatan' => 'Transfer dari rekening pribadi, diganti kantor',
    ]]])]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('Transfer dari rekening pribadi, diganti kantor');
});

test('tautan bukti dipakai apa adanya dari Orcha, tidak dirakit ulang di lemon', function () {
    /*
     | Bukti transfer tinggal di cakram rahasia Orcha, dan alamatnya BERTANDA
     | TANGAN serta kedaluwarsa. Lemon tidak boleh menebak alamatnya sendiri —
     | satu-satunya yang tahu cara menandatanganinya adalah Orcha.
     |
     | Dulu Orcha mengirim jalur mentah "/storage/bukti-bayar/x.webp"; lemon
     | menggambarnya apa adanya, dan tautannya mati tanpa satu pun galat —
     | cuma tab baru yang kosong. Yang diperbaiki di Orcha; yang dijaga di
     | sini adalah bahwa lemon tetap meneruskannya UTUH.
     */
    $tanda = 'https://orcha.test/berkas-rahasia/bukti-bayar%2Fb.webp?expires=1&signature=abc';

    palsukanRekap([barisRekap(['bayar' => [[
        'id' => 56, 'jenis' => 'pelunasan', 'jenis_label' => 'Pelunasan',
        'nominal' => 1_000_000, 'nominal_teks' => 'Rp 1.000.000', 'arah' => 1,
        'tanggal' => '2026-11-02', 'tanggal_teks' => '2 Nov 2026',
        'bukti' => $tanda, 'bukti_diganti' => 0, 'bukti_lain' => [], 'bukti_jumlah' => 1, 'oleh' => 'Berto', 'catatan' => null,
    ]]])]);

    // Digambar sebagai PRATINJAU, jadi alamatnya mendarat di src — bukan
    // href seperti dulu.
    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('src="'.e($tanda).'"', false);
});

test('biaya lain-lain ikut tergambar di rekap', function () {
    /*
     | Biaya yang ditambahkan manual dari jendela "Biaya lain-lain" bukan
     | catatan tempelan: ia baris biaya yang sama, jadi ia ikut punya tagihan,
     | PIC, pembayaran, dan ikut dihitung. Layar rekap tidak pernah menyaring
     | apa pun berdasarkan kategori — uji ini yang menjaganya tetap begitu.
     */
    palsukanRekap([
        barisRekap(['biaya_id' => 11, 'nama' => 'Hotel Fave']),
        barisRekap([
            'biaya_id' => 12,
            'nama' => 'Dokumentasi drone',
            'kategori' => 'lainnya',
            'kategori_label' => 'Lain-lain',
        ]),
    ]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('Dokumentasi drone')
        ->assertSee('Lain-lain')
        // Dan ia dapat kotak isian yang sama, bukan cuma dibaca.
        ->assertSee('tagihan.12', false)
        ->assertSee('pic.12', false);
});

/* ============================== PENJAGA ============================== */

test('layar rekap memasang penangan toast-error', function () {
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/rab/rekap.blade.php'));

    expect($isi)->toContain("@include('livewire.pages.admin.orcha.partials.skrip')");
    expect($isi)->toContain('<style>');
    expect($isi)->not->toContain("@push('gaya')");
});

test('layar RAB menautkan ke rekap', function () {
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/rab/susun.blade.php'));

    // Layar yang tidak bisa ditemukan sama dengan layar yang tidak ada.
    expect($isi)->toContain("route('admin.orcha.rab.rekap'");
});

/* ============ PENGELUARAN TAK TERDUGA DI LUAR RAB ============ */

test('jendela pengeluaran di luar RAB tertutup sampai tombolnya ditekan', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        // rk-jl-nama hanya ada di dalam jendelanya. Kelasnya tidak dipakai
        // sebagai penanda: nama kelas juga berdiri di blok <style> yang
        // SELALU tergambar, jadi pemeriksaannya akan selalu hijau.
        ->assertDontSee('rk-jl-nama')
        ->call('bukaJendelaLuar')
        ->assertSee('rk-jl-nama')
        ->assertSee('Pengeluaran di luar RAB');
});

test('mengirim pengeluaran di luar RAB ke jalur tersendiri, bukan ke baris RAB', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaJendelaLuar')
        ->set('luar.nama', '  Ban bocor di Sapuangin  ')
        ->set('luar.kategori', 'lainnya')
        ->set('luar.nominal', '350.000')
        ->set('luar.pic', 'Hanifah')
        ->set('luar.catatan', 'dibayar tunai, nota ada')
        ->call('simpanLuar')
        ->assertHasNoErrors()
        // Jendelanya tertutup DAN borangnya bersih: yang berhasil mencatat
        // satu pengeluaran sering punya dua, dan borang yang masih berisi
        // yang pertama membuat yang kedua tercatat dengan nama yang salah.
        ->assertSet('bukaLuar', false)
        ->assertSet('luar.nama', '')
        ->assertSet('luar.nominal', '');

    $kirim = collect(Http::recorded())
        ->first(fn ($p) => str_contains($p[0]->url(), '/rekap/luar') && $p[0]->method() === 'POST');

    expect($kirim)->not->toBeNull();

    $muatan = $kirim[0]->data();

    expect($muatan['nama'])->toBe('Ban bocor di Sapuangin')
        ->and($muatan['kategori'])->toBe('lainnya')
        // Angka bulat, bukan untaian bertitik: Orcha memvalidasinya integer.
        ->and($muatan['nominal'])->toBe(350000)
        ->and($muatan['pic'])->toBe('Hanifah')
        ->and($muatan['catatan'])->toBe('dibayar tunai, nota ada');

    // Dan BUKAN lewat jalur baris RAB, yang akan mengubah penawaran.
    expect(collect(Http::recorded())
        ->contains(fn ($p) => str_contains($p[0]->url(), '/rekap/biaya')))->toBeFalse();
});

test('menolak pengeluaran tanpa nama atau tanpa nominal, tanpa menyentuh Orcha', function () {
    palsukanRekap([barisRekap()]);

    $uji = Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaJendelaLuar')
        ->set('luar.nama', '')
        ->set('luar.nominal', '350.000')
        ->call('simpanLuar')
        ->assertHasErrors(['luar.nama' => 'required'])
        // Jendelanya TETAP terbuka: yang tertutup sambil menyimpan galat
        // menyembunyikan pesannya sendiri.
        ->assertSet('bukaLuar', true);

    $uji->set('luar.nama', 'Parkir dadakan')->set('luar.nominal', 'Rp ')
        ->call('simpanLuar')
        ->assertHasErrors(['luar.nominal'])
        ->assertSet('bukaLuar', true);

    expect(collect(Http::recorded())
        ->contains(fn ($p) => str_contains($p[0]->url(), '/rekap/luar')))->toBeFalse();
});

test('nol ditolak: pengeluaran dicatat justru karena uangnya sudah keluar', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaJendelaLuar')
        ->set('luar.nama', 'Parkir dadakan')
        ->set('luar.nominal', '0')
        ->call('simpanLuar')
        ->assertHasErrors(['luar.nominal']);

    expect(collect(Http::recorded())
        ->contains(fn ($p) => str_contains($p[0]->url(), '/rekap/luar')))->toBeFalse();
});

test('ketikan tidak hilang kalau jendelanya tertutup tak sengaja', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaJendelaLuar')
        ->set('luar.nama', 'Tip porter Prambanan')
        ->call('tutupJendelaLuar')
        ->assertSet('bukaLuar', false)
        // Latar belakang tersenggol bukan alasan kehilangan kalimat yang
        // sudah diketik.
        ->assertSet('luar.nama', 'Tip porter Prambanan')
        ->call('bukaJendelaLuar')
        ->assertSet('luar.nama', 'Tip porter Prambanan');
});

test('baris di luar RAB kolom RAB-nya tidak berlaku, bukan Rp 0', function () {
    palsukanRekap([
        barisRekap(),
        barisRekap([
            'biaya_id' => 48, 'di_luar_rab' => true, 'nama' => 'Ban bocor di Sapuangin',
            'kategori' => 'lainnya', 'kategori_label' => 'Lain-lain', 'vendor' => null,
            'rab' => 0, 'rab_teks' => 'Rp 0', 'tagihan' => 350_000,
            'tagihan_teks' => 'Rp 350.000', 'hemat' => null, 'kurang_bayar' => 350_000,
            'sudah_direkap' => true,
        ]),
    ]);

    $isi = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();

    expect($isi)->toContain('di luar RAB')
        ->and($isi)->toContain('Ban bocor di Sapuangin')
        // Tombol hapusnya ADA untuk baris ini.
        ->and($isi)->toContain('data-action="hapusLuar" data-arg="48"');

    /*
     | "Rp 0" di kolom RAB adalah arti yang SALAH: ia berarti biaya yang
     | direncanakan gratis lalu ditagih 350 ribu — kelalaian mengisi harga.
     | Yang benar "tidak berlaku": baris ini tidak pernah ada di rencana.
     */
    $barisLuar = \Illuminate\Support\Str::after($isi, 'wire:key="rk-48"');
    // beforeLast, bukan before: Str::between() memotong di penutup TERAKHIR
    // di seluruh halaman, jadi irisannya akan memuat hampir seluruh tabel.
    $kolomRab = \Illuminate\Support\Str::before(
        \Illuminate\Support\Str::after($barisLuar, 'data-judul="RAB"'), '</td>');

    expect($kolomRab)->toContain('—')
        // "Rp 0" di sini berarti biaya yang direncanakan gratis.
        ->and($kolomRab)->not->toContain('Rp 0')
        // Sedangkan kolom DIBAYAR-nya memang boleh Rp 0 — belum dilunasi.
        ->and($kolomRab)->toContain('rk-nihil');

    // Dan baris RAB yang asli TIDAK boleh ikut punya tombol hapus: membuangnya
    // dari sini berarti mengubah penawaran dari tempat yang tidak
    // memperlihatkan akibatnya.
    expect($isi)->not->toContain('data-action="hapusLuar" data-arg="31"');
});

test('hemat yang turun karena pengeluaran tak terduga disebut sebabnya', function () {
    palsukanRekap([
        barisRekap(['tagihan' => 8_000_000, 'dibayar' => 8_000_000, 'hemat' => 0,
            'kurang_bayar' => 0, 'lunas' => true, 'sudah_direkap' => true]),
        barisRekap([
            'biaya_id' => 48, 'di_luar_rab' => true, 'nama' => 'Ban bocor',
            'rab' => 0, 'rab_teks' => 'Rp 0', 'tagihan' => 350_000,
            'tagihan_teks' => 'Rp 350.000', 'hemat' => null, 'kurang_bayar' => 350_000,
            'sudah_direkap' => true,
        ]),
    ], ['tagihan_total' => 8_350_000, 'dibayar_total' => 8_000_000,
        'hemat' => -350_000, 'kurang_bayar' => 350_000, 'untung_nyata' => 1_650_000]);

    /*
     | Tanpa kalimat ini, "Tagihan Rp 350.000 lebih mahal daripada RAB"
     | terbaca sebagai vendor yang menagih di atas kesepakatan — salah
     | menawar. Sebabnya sama sekali berbeda: ban bocor di jalan.
     */
    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('pengeluaran di luar RAB')
        ->assertSee('Rp 350.000')
        ->assertSee('Ia menurunkan untung nyata, bukan untung rencana.', false);
});

test('cip kepala memisahkan baris dari RAB dengan yang di luarnya', function () {
    palsukanRekap([
        barisRekap(),
        barisRekap(['biaya_id' => 48, 'di_luar_rab' => true, 'nama' => 'Ban bocor',
            'rab' => 0, 'rab_teks' => 'Rp 0', 'tagihan' => 350_000, 'tagihan_teks' => 'Rp 350.000']),
    ]);

    /*
     | "2 baris dari RAB" adalah angka yang salah, dan salahnya tidak
     | kelihatan: ia cocok dengan jumlah baris di layar, lalu tidak cocok
     | dengan RAB yang dicetak PDF-nya.
     */
    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('1 baris dari RAB')
        ->assertSee('1 di luar RAB');
});

test('tabel per kategori menyebut baris di luar RAB-nya', function () {
    palsukanRekap([barisRekap()], ['per_kategori' => [
        ['kategori' => 'akomodasi', 'label' => 'Akomodasi', 'rab' => 8_000_000,
            'rab_teks' => 'Rp 8.000.000', 'tagihan' => 8_000_000, 'tagihan_teks' => 'Rp 8.000.000',
            'dibayar' => 8_000_000, 'dibayar_teks' => 'Rp 8.000.000', 'hemat' => 0,
            'belum_direkap' => 0, 'di_luar_rab' => 0],
        ['kategori' => 'lainnya', 'label' => 'Lain-lain', 'rab' => 0,
            'rab_teks' => 'Rp 0', 'tagihan' => 350_000, 'tagihan_teks' => 'Rp 350.000',
            'dibayar' => 350_000, 'dibayar_teks' => 'Rp 350.000', 'hemat' => -350_000,
            'belum_direkap' => 0, 'di_luar_rab' => 1],
    ]]);

    /*
     | Barisnya tetap menampilkan selisih merah Rp 350.000 — uangnya memang
     | keluar. Yang ditambahkan cuma sebabnya: tanpa itu, angka merah di
     | kategori Lain-lain terbaca sebagai vendor yang menagih di atas
     | kesepakatan.
     */
    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('1 baris di luar RAB');
});

test('menghapus pengeluaran di luar RAB lewat jalurnya sendiri', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('hapusLuar', 48)
        ->assertHasNoErrors();

    $hapus = collect(Http::recorded())
        ->first(fn ($p) => $p[0]->method() === 'DELETE');

    expect($hapus)->not->toBeNull()
        ->and($hapus[0]->url())->toContain('/rab/7/rekap/luar/48');
});

test('jendela pengeluaran menutup panel bayar yang sedang terbuka', function () {
    palsukanRekap([barisRekap()]);

    /*
     | Dua borang terbuka sekaligus — satu di jendela, satu di balik
     | latarnya — membuat kotak yang terlihat tidak bisa ditekan dan kotak
     | yang bisa ditekan tidak terlihat.
     */
    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaBayar', 31)
        ->assertSet('bayarUntuk', 31)
        ->call('bukaJendelaLuar')
        ->assertSet('bayarUntuk', null)
        ->assertSet('bukaLuar', true);
});

/* ============ RUPA: SEBENTUK DENGAN PESANAN TOKO ============ */

test('rincian digambar sebagai tabel dsb, bukan satu kartu per baris', function () {
    palsukanRekap([barisRekap()]);

    $isi = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();

    /*
     | Dua puluh kartu yang masing-masing mengulang label RAB / TAGIHAN /
     | PIC / DIBAYAR berarti label itu terbaca delapan puluh kali, dan
     | angkanya tidak pernah sejajar — mata tidak bisa menuruni satu kolom.
     | Bentuknya karena itu disamakan dengan Item Pesanan di Pesanan Toko.
     */
    $rincian = \Illuminate\Support\Str::before(
        \Illuminate\Support\Str::after($isi, 'Rincian per biaya'), 'Per kategori');

    expect($rincian)->toContain('class="dsb-tabel rk-tabel"')
        ->and($rincian)->toContain('<thead>')
        // Kepala kolom ditulis SEKALI di atas, bukan sekali per baris.
        ->and(substr_count($rincian, 'Tagihan vendor</th>'))->toBe(1)
        ->and($rincian)->toContain('data-judul="Tagihan vendor"')
        // Kartu-per-baris yang lama tidak boleh tertinggal.
        ->and($rincian)->not->toContain('class="rk-baris ');
});

test('kaki tabel menjumlahkan kolomnya sendiri', function () {
    palsukanRekap([barisRekap()], ['rab_total' => 11_600_000,
        'tagihan_total' => 11_750_000, 'dibayar_total' => 10_350_000]);

    /*
     | Dua puluh angka tanpa jumlah di bawahnya memaksa orang
     | menjumlahkannya di kepala hanya untuk mencocokkannya dengan kartu
     | di atas.
     */
    $isi = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();
    $kaki = \Illuminate\Support\Str::before(
        \Illuminate\Support\Str::after($isi, '<tfoot>'), '</tfoot>');

    expect($kaki)->toContain('Rp 11.600.000')
        ->and($kaki)->toContain('Rp 11.750.000')
        ->and($kaki)->toContain('Rp 10.350.000');
});

test('angka besar berdiri di kanan bilah totalnya, bukan di kiri', function () {
    palsukanRekap([barisRekap()]);

    $isi = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();

    /*
     | .rk-total-nilai menempati dua baris petak. Tanpa grid-column yang
     | disebut tegas, penempatan otomatis menaruhnya di kolom PERTAMA:
     | angkanya pindah ke kiri, labelnya terdorong ke kanan, dan
     | susunannya terbaca terbalik — tanpa satu pun galat.
     */
    $aturan = \Illuminate\Support\Str::before(
        \Illuminate\Support\Str::after($isi, '.rk-total-nilai {'), '}');

    expect(str_contains($aturan, 'grid-column: 2'))->toBeTrue(
        '.rk-total-nilai harus menyebut grid-column, bukan hanya grid-row');
});

/* ===== PENGELUARAN LUAR RAB: PEMBAYARAN & KWITANSINYA ===== */

test('pembayaran ikut terkirim sekali jalan, lunas penuh sebagai bawaan', function () {
    palsukanRekap([barisRekap()]);

    /*
     | Uang tak terduga hampir selalu SUDAH keluar saat dicatat — sering
     | tunai, sering dari kantong orang. Dimulai dari "belum dibayar",
     | barisnya menggantung sebagai kurang bayar pada uang yang sebenarnya
     | lunas di tempat, dan yang mengetiknya satu-satunya orang yang masih
     | tahu jawabannya pada detik itu.
     */
    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->assertSet('luarSudahBayar', true)
        ->call('bukaJendelaLuar')
        ->set('luar.nama', 'Ban bocor di Sapuangin')
        ->set('luar.nominal', '350.000')
        ->call('simpanLuar')
        ->assertHasNoErrors();

    $muatan = collect(Http::recorded())
        ->first(fn ($p) => str_contains($p[0]->url(), '/rekap/luar'))[0]->data();

    expect($muatan['bayar_jenis'])->toBe('pelunasan')
        // Pelunasan = SELURUH pengeluarannya. Tidak ada kotak kedua yang
        // bisa salah ketik seratus ribu tanpa kelihatan.
        ->and($muatan['bayar_nominal'])->toBe(350000);
});

test('kotak nominal dibayar hanya muncul kalau bukan pelunasan', function () {
    palsukanRekap([barisRekap()]);

    $uji = Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaJendelaLuar')
        ->assertDontSee('rk-jl-dibayar')
        ->set('luar.bayar_jenis', 'dp')
        ->assertSee('rk-jl-dibayar');

    $uji->set('luar.nama', 'Sewa perahu dadakan')
        ->set('luar.nominal', '1.000.000')
        ->set('luar.bayar_nominal', '400.000')
        ->call('simpanLuar')
        ->assertHasNoErrors();

    $muatan = collect(Http::recorded())
        ->first(fn ($p) => str_contains($p[0]->url(), '/rekap/luar'))[0]->data();

    expect($muatan['nominal'])->toBe(1000000)
        ->and($muatan['bayar_jenis'])->toBe('dp')
        ->and($muatan['bayar_nominal'])->toBe(400000);
});

test('DP tanpa nominal ditolak sebelum menyentuh Orcha', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaJendelaLuar')
        ->set('luar.nama', 'Sewa perahu')
        ->set('luar.nominal', '1.000.000')
        ->set('luar.bayar_jenis', 'dp')
        ->call('simpanLuar')
        ->assertHasErrors(['luar.bayar_nominal'])
        ->assertSet('bukaLuar', true);

    expect(collect(Http::recorded())
        ->contains(fn ($p) => str_contains($p[0]->url(), '/rekap/luar')))->toBeFalse();
});

test('centang dilepas berarti tidak ada medan bayar yang terkirim sama sekali', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaJendelaLuar')
        ->set('luarSudahBayar', false)
        ->set('luar.nama', 'Tagihan katering tambahan')
        ->set('luar.nominal', '500.000')
        ->call('simpanLuar')
        ->assertHasNoErrors();

    $muatan = collect(Http::recorded())
        ->first(fn ($p) => str_contains($p[0]->url(), '/rekap/luar'))[0]->data();

    // Bukan nol, bukan null: TIDAK ADA. Orcha hanya membuat pembayaran
    // kalau medannya memang dikirim.
    expect($muatan)->not->toHaveKey('bayar_jenis')
        ->and($muatan)->not->toHaveKey('bayar_nominal');
});

test('kwitansi dilampirkan dengan nama medan bukti', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaJendelaLuar')
        ->set('luar.nama', 'Ban bocor')
        ->set('luar.nominal', '350.000')
        ->set('luarBukti', UploadedFile::fake()->image('kwitansi.jpg'))
        ->call('simpanLuar')
        ->assertHasNoErrors();

    // Orcha memvalidasi medan bernama `bukti`; berkas yang sampai dengan
    // nama lain membuat galatnya menunjuk ke arah yang salah.
    Http::assertSent(function (Request $r) {
        if (! str_contains($r->url(), '/rekap/luar')) {
            return false;
        }

        $nama = collect($r->data())->pluck('name')->all();

        return in_array('bukti', $nama, true) && ! in_array('gambar', $nama, true);
    });
});

test('kwitansi tidak ikut terkirim kalau centangnya dilepas', function () {
    palsukanRekap([barisRekap()]);

    /*
     | Kwitansi menempel pada PEMBAYARAN. Terkirim tanpa pembayaran, Orcha
     | menolaknya 422 — dan galat itu muncul untuk berkas yang sudah dipilih
     | lalu medannya disembunyikan, hal yang mustahil dimengerti dari layar.
     */
    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaJendelaLuar')
        ->set('luarBukti', UploadedFile::fake()->image('kwitansi.jpg'))
        ->set('luarSudahBayar', false)
        ->set('luar.nama', 'Tagihan katering')
        ->set('luar.nominal', '500.000')
        ->call('simpanLuar')
        ->assertHasNoErrors();

    Http::assertSent(function (Request $r) {
        if (! str_contains($r->url(), '/rekap/luar')) {
            return false;
        }

        return ! in_array('bukti', collect($r->data())->pluck('name')->all(), true);
    });
});

test('refund tidak ditawarkan saat pengeluaran baru lahir', function () {
    palsukanRekap([barisRekap()]);

    /*
     | Uang yang baru saja keluar tidak bisa sekaligus kembali. Kalau
     | vendornya mengembalikan sebagian, itu peristiwa KEDUA — lewat tombol
     | bayar di barisnya.
     */
    $html = Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaJendelaLuar')->html();

    $jendela = \Illuminate\Support\Str::before(
        \Illuminate\Support\Str::after($html, 'id="rk-jl-jenis"'), '</select>');

    expect($jendela)->toContain('Pelunasan')
        ->and($jendela)->toContain('DP / Uang muka')
        ->and($jendela)->not->toContain('Refund');
});

test('kotak centang sudah-dibayar menggambar keadaannya sendiri', function () {
    palsukanRekap([barisRekap()]);

    /*
     | wire:model pada kotak centang hanya menyalin DOM ke properti saat
     | ditekan — ia tidak pernah menggambar balik keadaannya. Tanpa @checked
     | yang ditulis sendiri, kotaknya tampil KOSONG padahal propertinya
     | true, dan pembayarannya diam-diam tidak pernah ikut terkirim.
     */
    $uji = Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaJendelaLuar');

    expect($uji->html())->toContain('wire:model.live="luarSudahBayar" checked');

    expect($uji->set('luarSudahBayar', false)->html())
        ->not->toContain('wire:model.live="luarSudahBayar" checked');
});

test('kelompok yang tidak ada di daftar diarahkan ke Lain-lain', function () {
    palsukanRekap([barisRekap()]);

    /*
     | Daftarnya memang tertutup, dan itu disengaja: kelompok yang sama
     | dipakai RAB, Master Harga, dan rekap per kategori, jadi kelompok
     | karangan sendiri membuat tiga layar itu berhenti bisa dijumlahkan.
     | Yang kurang cuma kalimat yang memberi tahu ke mana harus pergi.
     */
    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaJendelaLuar')
        ->assertSee('Tidak ada yang cocok? Pilih Lain-lain.')
        // Dan itu memang pilihan bawaannya: pengeluaran dadakan hampir
        // selalu di situ, dan membiarkannya "Transportasi" cuma karena
        // kebetulan berdiri paling atas menyalahkan rekap per kategori.
        ->assertSet('luar.kategori', 'lainnya');
});

/* ============== BEBERAPA LEMBAR BUKTI UNTUK SATU PEMBAYARAN ============== */

/**
 * Pembayaran palsu, dengan lembar tambahan kalau diminta.
 *
 * @param  array<int, array<string, mixed>>  $lain
 * @return array<string, mixed>
 */
function bayarRekap(array $lain = [], array $ubah = []): array
{
    return array_merge([
        'id' => 55, 'jenis' => 'pelunasan', 'jenis_label' => 'Pelunasan',
        'nominal' => 7_000_000, 'nominal_teks' => 'Rp 7.000.000', 'arah' => 1,
        'tanggal' => '2026-11-02', 'tanggal_teks' => '2 Nov 2026',
        'bukti' => 'https://orcha.test/b/1?signature=a',
        'bukti_unduh' => 'https://orcha.test/b/1?unduh=1&signature=a',
        'bukti_diganti' => 0,
        'bukti_lain' => $lain,
        'bukti_jumlah' => 1 + count($lain),
        'oleh' => 'Berto', 'catatan' => null,
    ], $ubah);
}

test('beberapa lembar dikirim sekali jalan: yang pertama jadi bukti, sisanya bukti_lain', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())
        ->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaBayar', 9)
        ->set('bayar.nominal', '7.000.000')
        ->set('bukti', [
            UploadedFile::fake()->image('kwitansi.jpg'),
            UploadedFile::fake()->image('nota.jpg'),
        ])
        ->call('simpanBayar')
        ->assertHasNoErrors();

    /*
     | Orcha memvalidasi `bukti` untuk lembar utama dan `bukti_lain[]` untuk
     | sisanya. Mengirim semuanya dengan satu nama tanpa kurung siku hanya
     | menyisakan berkas TERAKHIR — dan yang tersimpan jadi lembar yang
     | kebetulan dipilih paling belakang, tanpa satu pun galat.
     */
    Http::assertSent(function (Request $r) {
        if (! str_contains($r->url(), '/bayar')) {
            return false;
        }

        $nama = collect($r->data())->pluck('name')->all();

        return in_array('bukti', $nama, true) && in_array('bukti_lain[]', $nama, true);
    });
});

test('satu berkas tetap terkirim sebagai bukti tunggal, bukan sebagai lembar tambahan', function () {
    palsukanRekap([barisRekap()]);

    /*
     | Kotak ber-multiple memberi larik, kotak lama memberi satu berkas. Kalau
     | berkas tunggal ikut mendarat di bukti_lain[], pembayaran berbukti satu
     | lembar tersimpan BEDA dari sebelumnya — dan hitungan "bayar tanpa
     | bukti" di Orcha ikut berubah arti.
     */
    Livewire::actingAs(adminRab())
        ->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaBayar', 9)
        ->set('bayar.nominal', '7.000.000')
        ->set('bukti', UploadedFile::fake()->image('kwitansi.jpg'))
        ->call('simpanBayar')
        ->assertHasNoErrors();

    Http::assertSent(function (Request $r) {
        if (! str_contains($r->url(), '/bayar')) {
            return false;
        }

        $nama = collect($r->data())->pluck('name')->all();

        return in_array('bukti', $nama, true) && ! in_array('bukti_lain[]', $nama, true);
    });
});

test('lembar tambahan digambar bernomor beserta tautannya sendiri', function () {
    palsukanRekap([barisRekap(['bayar' => [bayarRekap([
        ['jalur' => '/storage/bukti-bayar/nota.webp',
            'tautan' => 'https://orcha.test/b/2?signature=b', 'urutan' => 2],
    ])]])]);

    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();

    expect($html)
        // Pratinjaunya memakai alamat lembar ITU, bukan lembar utama yang
        // digambar dua kali.
        ->toContain('src="https://orcha.test/b/2?signature=b"')
        ->toContain('alt="Lembar 2"')
        // Jumlahnya disebut, supaya yang membuka rekap tahu ada BERAPA lembar
        // — bukan cuma bahwa buktinya "ada".
        ->toContain('Lembar 1 dari 2')
        ->toContain('Lembar ke-2');
});

test('tombol lepas membawa pembayaran DAN jalur lembarnya', function () {
    palsukanRekap([barisRekap(['bayar' => [bayarRekap([
        ['jalur' => '/storage/bukti-bayar/nota.webp',
            'tautan' => 'https://orcha.test/b/2?signature=b', 'urutan' => 2],
    ])]])]);

    /*
     | Dua argumen, dan keduanya wajib: nomor urut saja tidak cukup
     | menyebutkan lembar mana, dan pembungkus konfirmasi bersama dulu hanya
     | meneruskan SATU argumen — tombolnya akan memanggil lepasLampiran()
     | tanpa jalur, lalu galat jauh dari tempat sebabnya.
     */
    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->getContent();

    expect($html)
        ->toContain('data-action="lepasLampiran"')
        ->toContain('data-arg="55"')
        ->toContain('data-arg2="/storage/bukti-bayar/nota.webp"');
});

test('pembungkus konfirmasi bersama meneruskan argumen kedua', function () {
    // Penjaga di berkas tata letaknya sendiri: tanpa data-arg2 di sana,
    // tombol di atas memanggil lepasLampiran() dengan satu argumen.
    expect(file_get_contents(resource_path('views/livewire/layout/templateindex.blade.php')))
        ->toContain('dataset.arg2');
});

test('menambah lembar memakai jalur lampiran, bukan jalur ganti bukti', function () {
    palsukanRekap([barisRekap(['bayar' => [bayarRekap()]])]);

    /*
     | Dua jalur yang berbeda ARTI: /bukti mengganti lembar utama dan
     | mengarsipkan yang lama; /lampiran menambah tanpa membuang apa pun.
     | Selama cuma ada yang pertama, orang memakainya untuk menambah — dan
     | lembar pertamanya hilang dari layar tanpa ada yang terasa salah.
     */
    Livewire::actingAs(adminRab())
        ->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaGanti', 55)
        ->set('lampiranBaru', [UploadedFile::fake()->image('nota.jpg')])
        ->call('tambahLampiran')
        ->assertHasNoErrors();

    Http::assertSent(function (Request $r) {
        if (! str_contains($r->url(), '/rekap/bayar/55/lampiran')) {
            return false;
        }

        return in_array('bukti_lain[]', collect($r->data())->pluck('name')->all(), true);
    });
});

test('menolak menambah lembar tanpa memilih berkas', function () {
    palsukanRekap([barisRekap(['bayar' => [bayarRekap()]])]);

    Livewire::actingAs(adminRab())
        ->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaGanti', 55)
        ->call('tambahLampiran')
        ->assertHasErrors('lampiranBaru');

    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/lampiran'));
});

test('melepas lembar mengirim jalurnya di badan permintaan hapus', function () {
    palsukanRekap([barisRekap(['bayar' => [bayarRekap()]])]);

    Livewire::actingAs(adminRab())
        ->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('lepasLampiran', 55, '/storage/bukti-bayar/nota.webp');

    /*
     | DELETE berbadan: yang dihapus BAGIAN dari pembayaran, bukan
     | pembayarannya. Pembungkus hapus() lemon dulu tidak pernah mengirim
     | badan — jalurnya hilang di tengah jalan dan Orcha membalas 422 yang
     | terbaca seperti bug di sana.
     */
    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/rekap/bayar/55/lampiran')
        && $r->method() === 'DELETE'
        && ($r->data()['jalur'] ?? null) === '/storage/bukti-bayar/nota.webp');
});

test('menolak lembar yang melewati batas sebelum menyentuh Orcha', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())
        ->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaBayar', 9)
        ->set('bayar.nominal', '7.000.000')
        ->set('bukti', collect(range(1, 6))
            ->map(fn ($n) => UploadedFile::fake()->image($n.'.jpg'))->all())
        ->call('simpanBayar')
        ->assertHasErrors('bukti');

    // Ditolak DI SINI, bukan sesudah 24 MB terkirim lewat jaringan dan
    // diputus hosting tanpa pesan yang bisa dibaca admin.
    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/bayar'));
});

/** Apakah kotak berkas sebuah medan menerima lembar jamak. */
function kotakJamakRekap(string $html, string $medan): bool
{
    $cocok = preg_match(
        '/<input[^>]*wire:model(?:\.[a-z]+)?="'.preg_quote($medan, '/').'"[^>]*>/',
        $html,
        $m,
    );

    expect($cocok)->toBe(1, "kotak berkas '{$medan}' tidak tergambar sama sekali");

    return str_contains($m[0], 'multiple');
}

test('kotak berkasnya menerima beberapa lembar sekaligus', function () {
    palsukanRekap([barisRekap(['bayar' => [bayarRekap()]])]);

    /*
     | Tanpa atribut multiple, kotaknya hanya pernah memberi SATU berkas —
     | seluruh jalur jamak di belakangnya benar dan tidak pernah terpakai,
     | dan tidak ada satu pun galat yang menunjukkannya. Diperiksa dari
     | MARKAHNYA, bukan dari properti komponennya: properti larik menerima
     | larik walaupun kotaknya tidak pernah bisa memberi lebih dari satu.
     */
    $komponen = fn () => Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7]);

    // 31 = biaya_id baris palsunya; panel bayar hanya tergambar untuk baris
    // yang dibuka, jadi nomor lain memberi halaman tanpa kotak sama sekali.
    expect(kotakJamakRekap($komponen()->call('bukaBayar', 31)->html(), 'bukti'))->toBeTrue();
    expect(kotakJamakRekap($komponen()->call('bukaJendelaLuar')->html(), 'luarBukti'))->toBeTrue();

    $ganti = $komponen()->call('bukaGanti', 55)->html();

    expect(kotakJamakRekap($ganti, 'lampiranBaru'))->toBeTrue();
    // Lembar UTAMA memang tunggal: jalur itu mengganti satu lembar, dan
    // kotak jamak di situ menjanjikan hal yang tidak dilakukannya.
    expect(kotakJamakRekap($ganti, 'buktiBaru'))->toBeFalse();
});

test('muatan Orcha lama tanpa lembar tambahan tidak menjatuhkan layar', function () {
    /*
     | Urutan deploy-nya Orcha dulu, baru lemon. Kalau terbalik — atau kalau
     | lemon naik sendirian untuk perbaikan lain — muatan lama belum punya
     | kunci bukti_lain, dan layar rekap 500 TOTAL: bukan sekadar lembar
     | tambahan yang belum tergambar, tetapi seluruh halamannya hilang.
     */
    palsukanRekap([barisRekap(['bayar' => [[
        'id' => 55, 'jenis' => 'pelunasan', 'jenis_label' => 'Pelunasan',
        'nominal' => 7_000_000, 'nominal_teks' => 'Rp 7.000.000', 'arah' => 1,
        'tanggal' => '2026-11-02', 'tanggal_teks' => '2 Nov 2026',
        'bukti' => 'https://orcha.test/b/1?signature=a', 'bukti_diganti' => 0,
        'oleh' => 'Berto', 'catatan' => null,
    ]]])]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('Pelunasan');
});

test('pengeluaran luar RAB boleh berkwitansi beberapa lembar', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())
        ->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaJendelaLuar')
        ->set('luar.nama', 'Ganti ban bocor')
        ->set('luar.nominal', '350.000')
        ->set('luarBukti', [
            UploadedFile::fake()->image('kwitansi.jpg'),
            UploadedFile::fake()->image('nota-bengkel.jpg'),
        ])
        ->call('simpanLuar')
        ->assertHasNoErrors();

    Http::assertSent(function (Request $r) {
        if (! str_contains($r->url(), '/rekap/luar')) {
            return false;
        }

        $nama = collect($r->data())->pluck('name')->all();

        return in_array('bukti', $nama, true) && in_array('bukti_lain[]', $nama, true);
    });
});

test('kwitansi tambahan tidak ikut terkirim kalau centang bayar dilepas', function () {
    palsukanRekap([barisRekap()]);

    /*
     | Aturannya sama dengan kwitansi tunggal: bukti menempel pada
     | PEMBAYARAN. Lembar yang terkirim tanpa pembayaran ditolak Orcha, dan
     | galatnya menunjuk medan yang tidak terlihat di layar.
     */
    Livewire::actingAs(adminRab())
        ->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaJendelaLuar')
        ->set('luar.nama', 'Ganti ban bocor')
        ->set('luar.nominal', '350.000')
        ->set('luarSudahBayar', false)
        ->set('luarBukti', [UploadedFile::fake()->image('kwitansi.jpg')])
        ->call('simpanLuar')
        ->assertHasNoErrors();

    Http::assertSent(function (Request $r) {
        if (! str_contains($r->url(), '/rekap/luar')) {
            return false;
        }

        $nama = collect($r->data())->pluck('name')->all();

        return ! in_array('bukti', $nama, true) && ! in_array('bukti_lain[]', $nama, true);
    });
});

/* ================ PRATINJAU, KACA PEMBESAR & UNDUH ================ */

test('lembarnya digambar sebagai pratinjau yang dimuat malas', function () {
    palsukanRekap([barisRekap(['bayar' => [bayarRekap([
        ['jalur' => '/storage/bukti-bayar/nota.webp', 'tautan' => 'https://orcha.test/b/2?signature=b',
            'unduh' => 'https://orcha.test/b/2?unduh=1&signature=b', 'urutan' => 2],
    ])]])]);

    /*
     | Satu layar rekap bisa memuat puluhan lembar, dan semuanya gambar
     | 1920px. Tanpa loading="lazy" semuanya diunduh saat halaman dibuka,
     | dan yang terasa admin adalah layar rekap yang "makin lama makin
     | berat" tanpa ada satu pun galat.
     */
    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->getContent();

    expect(substr_count($html, 'loading="lazy"'))->toBeGreaterThanOrEqual(2);
});

test('kaca pembesarnya SATU untuk seluruh layar, bukan satu per lembar', function () {
    palsukanRekap([barisRekap(['bayar' => [
        bayarRekap([
            ['jalur' => '/storage/bukti-bayar/a.webp', 'tautan' => 'https://orcha.test/b/2?signature=b',
                'unduh' => 'https://orcha.test/b/2?unduh=1&signature=b', 'urutan' => 2],
            ['jalur' => '/storage/bukti-bayar/c.webp', 'tautan' => 'https://orcha.test/b/3?signature=c',
                'unduh' => 'https://orcha.test/b/3?unduh=1&signature=c', 'urutan' => 3],
        ]),
        bayarRekap([], ['id' => 56, 'jenis' => 'dp', 'jenis_label' => 'DP / Uang muka']),
    ]])]);

    /*
     | Lima pembayaran berlembar lima berarti dua puluh lima jendela
     | tersembunyi di markah, masing-masing memuat gambarnya sendiri — dan
     | semuanya ikut terunduh walau tak satu pun dibuka.
     */
    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->getContent();

    expect(substr_count($html, 'class="rk-kaca"'))->toBe(1);
});

test('tombol unduh memakai alamat unduh, bukan alamat tampil', function () {
    palsukanRekap([barisRekap(['bayar' => [bayarRekap([
        ['jalur' => '/storage/bukti-bayar/nota.webp', 'tautan' => 'https://orcha.test/b/2?signature=b',
            'unduh' => 'https://orcha.test/b/2?unduh=1&signature=b', 'urutan' => 2],
    ])]])]);

    /*
     | Dua alamat yang berbeda, dan keduanya ditandatangani di Orcha.
     | Menempelkan "&unduh=1" sendiri di lemon membatalkan tanda tangannya,
     | dan gejalanya 403 — bukan "unduhan gagal". Atribut download="" juga
     | tidak menolong: beda asal, jadi peramban mengabaikannya.
     */
    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->getContent();

    expect($html)
        ->toContain('unduh=1')
        // Alamat unduhnya milik lembar yang sedang dibuka, bukan alamat
        // tampilnya — kaca pembesarnya bisa pindah lembar.
        ->toContain('x-bind:href="kini.unduh"')
        ->not->toContain('download="');
});

test('muatan Orcha lama tanpa alamat unduh jatuh balik ke alamat tampil', function () {
    /*
     | Urutan deploy-nya Orcha dulu. Kalau terbalik, tombol unduhnya cukup
     | membuka gambarnya — bukan href kosong yang memuat ulang layar rekap
     | dan membuang apa pun yang sedang diketik.
     */
    palsukanRekap([barisRekap(['bayar' => [[
        'id' => 55, 'jenis' => 'pelunasan', 'jenis_label' => 'Pelunasan',
        'nominal' => 7_000_000, 'nominal_teks' => 'Rp 7.000.000', 'arah' => 1,
        'tanggal' => '2026-11-02', 'tanggal_teks' => '2 Nov 2026',
        'bukti' => 'https://orcha.test/b/1?signature=a', 'bukti_diganti' => 0,
        'oleh' => 'Berto', 'catatan' => null,
    ]]])]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('https://orcha.test/b/1?signature=a', false);
});

test('ubinnya memicu peristiwa DOM, bukan $dispatch Livewire', function () {
    palsukanRekap([barisRekap(['bayar' => [bayarRekap()]])]);

    /*
     | Di dalam komponen Livewire 3, $dispatch adalah sihir LIVEWIRE: ia
     | mengirim peristiwa ke komponen, bukan peristiwa DOM yang bisa
     | ditangkap x-on:rk-lihat.window milik kaca pembesar. Ubinnya akan diam
     | saat diklik — tanpa satu pun galat di konsol maupun di log.
     */
    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->getContent();

    expect($html)
        ->toContain("window.dispatchEvent(new CustomEvent('rk-lihat'")
        ->not->toContain("\$dispatch('rk-lihat'")
        // Dan penangkapnya memang dipasang.
        ->toContain('x-on:rk-lihat.window');
});

test('nomor lembar hanya terbit kalau lembarnya memang lebih dari satu', function () {
    /*
     | Nomornya digambar di SETIAP ubin lalu disembunyikan CSS lewat
     | `.rk-lembar.is-jamak`. Kalau penanda itu lepas, pembayaran berbukti
     | selembar ikut bertuliskan angka "1" di pojok fotonya — angka yang
     | tidak menjawab apa pun dan cuma meramaikan baris.
     */
    palsukanRekap([barisRekap(['bayar' => [
        bayarRekap([
            ['jalur' => '/storage/bukti-bayar/nota.webp',
                'tautan' => 'https://orcha.test/b/2?signature=b', 'urutan' => 2],
        ]),
        bayarRekap([], ['id' => 56, 'jenis' => 'dp', 'jenis_label' => 'DP / Uang muka']),
    ]])]);

    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();

    // Satu baki bertanda (yang berlembar dua), satu lagi tanpa tanda.
    expect(substr_count($html, 'class="rk-lembar is-jamak"'))->toBe(1)
        ->and(substr_count($html, 'class="rk-ubin-no"'))->toBe(3);
});

/* ========= KETIKAN YANG BELUM DISIMPAN ========= */

test('menyimpan satu baris tidak menyapu ketikan baris lain', function () {
    /*
     | Cacat yang pernah ada, dan bentuknya paling jahat: isi tagihan sepuluh
     | baris, tekan Simpan di baris pertama, sembilan sisanya kembali kosong.
     | Tanpa galat, tanpa pesan — kotaknya cuma kosong lagi, persis seperti
     | sebelum diketik. Sebabnya pengisian ulang dari jawaban Orcha yang
     | menimpa apa pun yang ada di kotak.
     */
    palsukanRekap([
        barisRekap(['biaya_id' => 31, 'nama' => 'Hotel']),
        barisRekap(['biaya_id' => 32, 'nama' => 'Bus']),
    ]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->set('tagihan.31', '7.500.000')
        ->set('tagihan.32', '3.200.000')
        ->call('simpanTagihan', 31)
        ->assertSet('tagihan.32', '3.200.000');
});

test('mencatat pembayaran tidak menyapu tagihan yang sedang diketik', function () {
    palsukanRekap([barisRekap(['biaya_id' => 31])]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->set('tagihan.31', '7.500.000')
        ->call('bukaBayar', 31)
        ->set('bayar.nominal', '500.000')
        ->call('simpanBayar')
        ->assertSet('tagihan.31', '7.500.000');
});

test('angka yang datang dari Orcha tetap masuk ke kotak yang belum disentuh', function () {
    /*
     | Sisi sebaliknya, dan sama pentingnya: menjaga ketikan tidak boleh
     | berarti layar membeku pada angka lama. Baris yang tidak sedang diketik
     | harus mengikuti Orcha.
     */
    palsukanRekap([barisRekap(['biaya_id' => 31, 'tagihan' => 6_000_000])]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->assertSet('tagihan.31', '6.000.000');
});

test('baris yang ketikannya belum tersimpan ditandai di layar', function () {
    palsukanRekap([barisRekap(['biaya_id' => 31])]);

    /*
     | Dicari lewat markahnya, bukan lewat kalimatnya: <style> di layar ini
     | sebaris dengan halaman, jadi komentar CSS yang menyebut "belum
     | disimpan" ikut terkirim sebagai isi halaman dan assertDontSee akan
     | selalu menemukannya.
     */
    $lencana = 'bi-pencil"></i>belum disimpan';

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->assertDontSee($lencana, false)
        ->set('tagihan.31', '7.500.000')
        ->assertSee($lencana, false)
        // Dan tombol borongnya menghitung barisnya.
        ->assertSee('Simpan semua (1)');
});

test('simpan semua mengirim hanya baris yang berubah, sekali jalan', function () {
    palsukanRekap([
        barisRekap(['biaya_id' => 31, 'nama' => 'Hotel']),
        barisRekap(['biaya_id' => 32, 'nama' => 'Bus', 'tagihan' => 3_000_000]),
        barisRekap(['biaya_id' => 33, 'nama' => 'Guide']),
    ]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->set('tagihan.31', '7.500.000')
        ->set('catatan.33', 'dibayar tunai di lokasi')
        ->call('simpanSemua');

    Http::assertSent(function ($r) {
        if (! str_contains($r->url(), '/rekap/biaya-massal')) {
            return false;
        }

        $baris = collect($r->data()['baris']);

        // Baris 32 tidak disentuh, jadi ia tidak ikut dikirim.
        return $baris->count() === 2
            && $baris->firstWhere('biaya_id', 31)['tagihan'] === 7500000
            && $baris->firstWhere('biaya_id', 33)['catatan'] === 'dibayar tunai di lokasi'
            && $baris->firstWhere('biaya_id', 32) === null;
    });
});

test('simpan semua tanpa perubahan tidak menyentuh Orcha', function () {
    palsukanRekap([barisRekap(['biaya_id' => 31])]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('simpanSemua');

    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'biaya-massal'));
});

test('catatan baris ikut terkirim saat barisnya disimpan sendiri', function () {
    palsukanRekap([barisRekap(['biaya_id' => 31])]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->set('catatan.31', 'tagihan naik karena extrabed')
        ->call('simpanTagihan', 31);

    Http::assertSent(fn ($r) => str_contains($r->url(), '/rekap/biaya/31')
        && ($r->data()['catatan'] ?? null) === 'tagihan naik karena extrabed');
});

/* ========= MEMPERBAIKI YANG SUDAH TERCATAT ========= */

test('panel perbaikan pembayaran terbuka sudah terisi nilainya yang sekarang', function () {
    /*
     | Terisi, bukan kosong: yang membukanya hendak membetulkan SATU hal —
     | biasanya satu digit — dan borang kosong memaksa mengetik ulang tanggal
     | serta catatan yang sebenarnya sudah benar.
     */
    palsukanRekap([barisRekap(['bayar' => [bayarRekap([], [
        'id' => 55, 'jenis' => 'dp', 'nominal' => 5_000_000,
        'tanggal' => '2026-11-02', 'catatan' => 'transfer BCA',
    ])]])]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaUbahBayar', 55)
        ->assertSet('bayar.jenis', 'dp')
        ->assertSet('bayar.nominal', '5.000.000')
        ->assertSet('bayar.tanggal', '2026-11-02')
        ->assertSet('bayar.catatan', 'transfer BCA');
});

test('perbaikan pembayaran dikirim lewat PATCH, tanpa menyentuh berkas', function () {
    palsukanRekap([barisRekap(['bayar' => [bayarRekap()]])]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaUbahBayar', 55)
        ->set('bayar.nominal', '7.250.000')
        ->call('simpanUbahBayar')
        ->assertSet('ubahBayarUntuk', null);

    // PATCH, bukan PUT: OrchaClient::ubah() memakai PATCH, dan rute PUT di
    // Orcha tidak akan pernah cocok dengannya — gejalanya 405, bukan galat
    // yang menyebut sebabnya.
    Http::assertSent(fn ($r) => $r->method() === 'PATCH'
        && str_contains($r->url(), '/rekap/bayar/55')
        && $r->data()['nominal'] === 7250000);
});

test('perbaikan baris di luar RAB tidak ikut mencatat pembayaran kedua', function () {
    /*
     | Jendelanya satu untuk dua pekerjaan. Kalau bagian pembayaran ikut
     | terkirim saat memperbaiki, membetulkan nama yang salah ketik diam-diam
     | mencatat uang keluar untuk kedua kalinya.
     */
    palsukanRekap([barisRekap([
        'biaya_id' => 44, 'di_luar_rab' => true, 'nama' => 'Ban bocor',
        'kategori' => 'lainnya', 'tagihan' => 350_000, 'pic' => 'Pak Dul',
    ])]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaUbahLuar', 44)
        ->assertSet('luar.nama', 'Ban bocor')
        ->assertSet('luar.nominal', '350.000')
        ->assertSet('luar.pic', 'Pak Dul')
        ->set('luar.nama', 'Ban bocor + tambal')
        ->call('simpanLuar')
        ->assertSet('luarUbahId', null);

    Http::assertSent(function ($r) {
        if ($r->method() !== 'PATCH' || ! str_contains($r->url(), '/rekap/luar/44')) {
            return false;
        }

        return $r->data()['nama'] === 'Ban bocor + tambal'
            && ! array_key_exists('bayar_nominal', $r->data());
    });
});

test('beralih dari ubah ke tambah mengosongkan borangnya', function () {
    /*
     | Kalau tidak, menekan "Pengeluaran di luar RAB" sesudah membatalkan
     | perbaikan akan menyimpan SALINAN KEDUA dari baris yang tadi
     | diperbaiki — dan dua baris kembar itu terbaca seperti pengeluaran
     | yang benar-benar terjadi dua kali.
     */
    palsukanRekap([barisRekap([
        'biaya_id' => 44, 'di_luar_rab' => true, 'nama' => 'Ban bocor', 'tagihan' => 350_000,
    ])]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaUbahLuar', 44)
        ->call('tutupJendelaLuar')
        ->call('bukaJendelaLuar')
        ->assertSet('luarUbahId', null)
        ->assertSet('luar.nama', '')
        ->assertSet('luar.nominal', '');
});

/* ========= PER VENDOR & CETAKAN REKAP ========= */

test('layar rekap menggambar daftar per vendor', function () {
    palsukanRekap([barisRekap()], ['per_vendor' => [
        ['vendor' => 'PO Sumber Alam', 'label' => 'PO Sumber Alam', 'jumlah_baris' => 2,
            'tagihan' => 7_000_000, 'tagihan_teks' => 'Rp 7.000.000',
            'dibayar' => 3_000_000, 'dibayar_teks' => 'Rp 3.000.000',
            'kurang_bayar' => 4_000_000, 'kurang_bayar_teks' => 'Rp 4.000.000',
            'lunas' => false, 'belum_direkap' => 0, 'kontak' => '0812-1111'],
        ['vendor' => null, 'label' => 'Tanpa vendor', 'jumlah_baris' => 1,
            'tagihan' => 8_000_000, 'tagihan_teks' => 'Rp 8.000.000',
            'dibayar' => 8_000_000, 'dibayar_teks' => 'Rp 8.000.000',
            'kurang_bayar' => 0, 'kurang_bayar_teks' => 'Rp 0',
            'lunas' => true, 'belum_direkap' => 0, 'kontak' => null],
    ]]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('Per vendor')
        ->assertSee('PO Sumber Alam')
        // Baris tanpa vendor tidak dibuang: uang yang keluar tanpa nama
        // penerima justru yang paling perlu kelihatan.
        ->assertSee('Tanpa vendor')
        ->assertSee('Rp 4.000.000');
});

test('muatan Orcha lama tanpa per_vendor tidak menjatuhkan layar', function () {
    palsukanRekap([barisRekap()]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertDontSee('<h2 class="dsb-judul">Per vendor</h2>', false);
});

test('tombol cetak membedakan rekap realisasi dari RAB rencana', function () {
    /*
     | Dua cetakan yang berbeda ISINYA. Selama satu-satunya tombol di layar
     | rekap bernama "PDF Internal", angka RENCANA yang dicetak lalu
     | dibacakan sebagai hasil di rapat keuangan.
     */
    palsukanRekap([barisRekap()]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('PDF Rekap')
        ->assertSee('PDF RAB rencana')
        ->assertSee('jenis=rekap', false);
});

test('jenis pdf yang tidak dikenal jatuh ke penawaran, bukan diteruskan', function () {
    /*
     | Daftar putih, bukan diteruskan apa adanya: jenis karangan sendiri akan
     | membuat Orcha memilihkan berkas yang bukan diminta — dan salah satunya
     | berisi harga pelanggan.
     */
    Http::fake(fn () => Http::response('%PDF-1.4 palsu', 200, ['Content-Type' => 'application/pdf']));

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/pdf?jenis=bukan-jenis')->assertOk();

    Http::assertSent(fn ($r) => str_contains($r->url(), 'jenis=penawaran'));
});

/* ========= LEMBAR BUKTI BERUPA PDF ========= */

test('lembar PDF digambar sebagai ubin dokumen, bukan gambar rusak', function () {
    /*
     | <img> yang menunjuk PDF cuma menghasilkan ikon gambar rusak, dan
     | deret buktinya jadi terlihat seperti berkasnya hilang.
     */
    palsukanRekap([barisRekap(['bayar' => [bayarRekap([
        ['jalur' => '/storage/bukti-bayar/invoice.pdf', 'tautan' => 'https://orcha.test/b/2?signature=b',
            'unduh' => 'https://orcha.test/b/2?unduh=1&signature=b', 'urutan' => 2, 'jenis' => 'pdf'],
    ], ['bukti_jenis' => 'gambar'])]])]);

    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();

    expect($html)
        ->toContain('rk-ubin-pdf')
        // Lembar utamanya tetap gambar, jadi <img>-nya masih ada.
        ->toContain('alt="Lembar 1"')
        ->not->toContain('alt="Lembar 2"')
        /*
         | Jenisnya ikut dikirim ke kaca pembesar supaya ia memilih iframe,
         | bukan <img>. Ditandai di atribut ubinnya sendiri, bukan dicari di
         | dalam muatan JSON yang pengutipannya berubah mengikuti @js.
         */
        ->toContain('data-jenis="pdf"');
});

test('kotak berkas menerima PDF, bukan hanya gambar', function () {
    palsukanRekap([barisRekap()]);

    $html = Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaBayar', 31)->html();

    expect($html)->toContain('accept="image/*,.pdf"');
});

test('kwitansi PDF lolos validasi lemon sebelum menyentuh Orcha', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaBayar', 31)
        ->set('bayar.nominal', '7.000.000')
        ->set('bukti', [UploadedFile::fake()->create('invoice.pdf', 100, 'application/pdf')])
        ->call('simpanBayar')
        ->assertHasNoErrors();
});

test('berkas yang bukan gambar maupun PDF tetap ditolak di lemon', function () {
    /*
     | Ditolak DI SINI, bukan dibiarkan Orcha yang menolaknya: pesan yang
     | datang sesudah berkas 4 MB terkirim melewati jaringan adalah pesan
     | yang datang terlambat.
     */
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaBayar', 31)
        ->set('bayar.nominal', '7.000.000')
        ->set('bukti', [UploadedFile::fake()->create('rekap.xlsx', 50)])
        ->call('simpanBayar')
        ->assertHasErrors('bukti.*');
});

/* ========= SARINGAN, JEJAK & RUPA BARIS ========= */

test('saringan menyisakan baris yang dicari saja', function () {
    palsukanRekap([
        // Vendor bawaan barisRekap() berbunyi "Hotel Fave Malioboro", jadi
        // nama barisnya dibuat benar-benar berbeda — kalau tidak,
        // assertDontSee menemukan namanya di kolom vendor baris lain.
        barisRekap(['biaya_id' => 31, 'nama' => 'Penginapan', 'vendor' => null, 'sudah_direkap' => true, 'lunas' => true]),
        barisRekap(['biaya_id' => 32, 'nama' => 'Bus Pariwisata', 'vendor' => null, 'sudah_direkap' => false]),
        barisRekap(['biaya_id' => 33, 'nama' => 'Guide lokal', 'vendor' => null, 'sudah_direkap' => true,
            'lunas' => false, 'kurang_bayar' => 500_000]),
    ]);

    $k = Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->assertSee('Penginapan')->assertSee('Bus Pariwisata')->assertSee('Guide lokal');

    $k->call('pakaiSaringan', 'belum-direkap')
        ->assertSee('Bus Pariwisata')
        ->assertDontSee('Penginapan')
        ->assertDontSee('Guide lokal');

    /*
     | Yang belum direkap TIDAK ikut "belum lunas": tagihannya belum
     | diketahui, jadi kurang bayar apa pun yang ditampilkan cuma selisih
     | terhadap angka yang belum ada.
     */
    $k->call('pakaiSaringan', 'belum-lunas')
        ->assertSee('Guide lokal')
        ->assertDontSee('Bus Pariwisata')
        ->assertDontSee('Penginapan');
});

test('pencarian menyapu nama biaya, vendor, dan PIC', function () {
    palsukanRekap([
        barisRekap(['biaya_id' => 31, 'nama' => 'Penginapan', 'vendor' => 'Fave Malioboro']),
        barisRekap(['biaya_id' => 32, 'nama' => 'Bus Pariwisata', 'vendor' => 'PO Sumber Alam',
            'pic' => 'Berto']),
    ]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->set('cari', 'sumber')
        ->assertSee('Bus Pariwisata')
        ->assertDontSee('Penginapan')
        ->set('cari', 'berto')
        ->assertSee('Bus Pariwisata');
});

test('ketikan pada baris yang tersaring keluar tetap ikut tersimpan', function () {
    /*
     | Menyaring SESUDAH kotaknya diisi ulang, bukan sebelum: kalau barisnya
     | disaring lebih dulu, ketikan pada baris yang sedang tersembunyi lenyap
     | dari catatan nilai aslinya — dan "Simpan semua" melewatkannya tanpa
     | ada yang terasa hilang.
     */
    palsukanRekap([
        barisRekap(['biaya_id' => 31, 'nama' => 'Penginapan', 'vendor' => null, 'sudah_direkap' => false]),
        barisRekap(['biaya_id' => 32, 'nama' => 'Bus Pariwisata', 'vendor' => null, 'sudah_direkap' => true, 'lunas' => true]),
    ]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->set('tagihan.32', '3.200.000')
        ->call('pakaiSaringan', 'belum-direkap')
        ->assertDontSee('Bus Pariwisata')
        ->assertSee('Simpan semua (1)')
        ->call('simpanSemua');

    Http::assertSent(fn ($r) => str_contains($r->url(), 'biaya-massal')
        && collect($r->data()['baris'])->firstWhere('biaya_id', 32)['tagihan'] === 3200000);
});

test('kartu peringatan bisa membawa langsung ke barisnya', function () {
    palsukanRekap([
        barisRekap(['biaya_id' => 31, 'nama' => 'Penginapan', 'vendor' => null, 'sudah_direkap' => true, 'lunas' => true]),
        barisRekap(['biaya_id' => 32, 'nama' => 'Bus Pariwisata', 'vendor' => null, 'sudah_direkap' => false]),
    ], ['belum_direkap' => ['Bus Pariwisata'], 'lengkap' => false]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->assertSee('Tampilkan barisnya saja')
        ->call('pakaiSaringan', 'belum-direkap')
        ->assertSet('saring', 'belum-direkap')
        ->assertDontSee('Penginapan');
});

test('baris menyebut siapa yang mengisi tagihannya', function () {
    palsukanRekap([barisRekap(['oleh' => 'Berto', 'diperbarui_teks' => '6 Des 2026'])]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('Berto, 6 Des 2026');
});

test('kaca pembesar bisa pindah lembar tanpa ditutup dulu', function () {
    /*
     | Lima lembar yang harus dibuka-tutup lima kali adalah lima lembar yang
     | tidak pernah dibandingkan — padahal membandingkan kwitansi dengan
     | notanya persis alasan lembarnya lebih dari satu.
     */
    palsukanRekap([barisRekap(['bayar' => [bayarRekap([
        ['jalur' => '/storage/bukti-bayar/b.webp', 'tautan' => 'https://orcha.test/b/2?signature=b',
            'unduh' => 'https://orcha.test/b/2?unduh=1&signature=b', 'urutan' => 2],
    ])]])]);

    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->getContent();

    expect($html)
        ->toContain('geser(-1)')
        ->toContain('geser(1)')
        // Panah papan ketik, karena perbandingannya dilakukan berkali-kali.
        ->toContain('x-on:keydown.arrow-right.window');
});

test('lebar kolom tabel rincian dikunci, bukan diserahkan ke isinya', function () {
    /*
     | Dengan tata letak tabel bawaan, kolom yang isinya tidak bisa
     | dipatahkan — tombol, lencana — merebut lebar lebih dulu, dan
     | satu-satunya kolom yang isinya BISA dipatahkan, yaitu nama biaya,
     | diremas sampai seratus piksel: nama vendor menurun enam baris,
     | "prambanan" patah jadi "prambana/n", satu baris setinggi setengah
     | layar. Penjaganya di sini karena gejalanya tidak pernah berupa galat.
     */
    palsukanRekap([barisRekap()]);

    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();

    /*
     | Dicari ATURANNYA, bukan kata "table-layout: fixed" saja: komentar CSS
     | ikut terkirim sebagai isi halaman di layar ini, dan komentar yang
     | menjelaskan aturannya akan membuat penjaga ini lulus walau aturannya
     | sendiri sudah dicabut.
     */
    expect($html)
        ->toContain('.rk-tabel { min-width: 1060px; table-layout: fixed; }')
        ->toContain('.rk-tabel thead th:nth-child(1) { width: 31%; }')
        // Dan dikembalikan ke auto di kartu ponsel: lebar persen yang
        // bertahan tetap mengunci sel yang sudah bukan sel tabel lagi.
        ->toContain('.rk-tabel { min-width: 0; table-layout: auto; }');
});

test('PIC tidak lagi jadi kolom sendiri, tetapi tetap bisa diisi', function () {
    /*
     | Sebagai kolom ia menuntut seratus piksel tetap — diambil dari kolom
     | nama biaya, satu-satunya kolom yang isinya panjang — padahal sembilan
     | dari sepuluh baris membiarkannya kosong.
     */
    palsukanRekap([barisRekap(['pic' => 'Berto'])]);

    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();

    expect($html)
        ->toContain('wire:model.blur="pic.31"')
        ->toContain('value="Berto"')
        // Kepala kolomnya hilang, jadi jumlah kolomnya harus ikut turun —
        // <th> yang tertinggal menggeser SELURUH sel satu ke kanan tanpa
        // satu pun galat.
        ->not->toContain('<th class="k-lebar">PIC</th>');

    /*
     | Jumlah kolom kepala, isi, dan kaki HARUS sama. Satu <th> yang
     | tertinggal saat kolomnya dibuang menggeser seluruh sel satu ke
     | kanan — angka dibayar terbaca di kolom keadaan — tanpa satu pun
     | galat di mana pun.
     */
    preg_match('#<table class="dsb-tabel rk-tabel">(.*?)</table>#s', $html, $m);
    $tabel = $m[1] ?? '';

    preg_match('#<thead>(.*?)</thead>#s', $tabel, $kepala);
    preg_match('#<tfoot>(.*?)</tfoot>#s', $tabel, $kaki);
    preg_match('#<tbody>.*?<tr[^>]*>(.*?)</tr>#s', $tabel, $baris);

    expect(substr_count($kepala[1], '<th'))->toBe(6)
        ->and(substr_count($kaki[1], '<td'))->toBe(6)
        ->and(substr_count($baris[1], '<td'))->toBe(6);
});

test('sel biaya dibaca menurun: nama, vendor, keterangan, isian', function () {
    /*
     | Enam hal dulu berebut di satu aliran meta yang sama, dan urutan
     | barisnya berubah-ubah mengikuti panjang nama vendor: kategori
     | terdorong sendirian ke satu baris penuh, nama vendor membungkus dua
     | baris, dan satu baris jadi setinggi setengah layar. Sekarang tiap
     | baris punya perannya.
     */
    palsukanRekap([barisRekap([
        'nama' => 'depok', 'kategori_label' => 'Tiket & Retribusi',
        'vendor' => 'Rerum cupiditate quibusdam facilis reprehenderit quae',
    ])]);

    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();

    expect($html)
        // Kategori berdampingan dengan namanya, bukan jadi keping meta.
        ->toContain('<span class="rk-kat">Tiket &amp; Retribusi</span>')
        // Nama vendor dipotong titik tiga, lengkapnya tetap di title —
        // nama katalog bisa sepanjang apa saja, dan dibiarkan membungkus
        // satu nama menentukan tinggi seluruh barisnya.
        ->toContain('class="rk-vendor" title="Rerum cupiditate quibusdam facilis reprehenderit quae"')
        /*
         | Dicari sebagai SATU aturan utuh: "text-overflow: ellipsis" juga
         | dipakai sistem desain di partial lain yang ikut tersisip di
         | halaman ini, jadi mencarinya sepotong membuat penjaga ini lulus
         | walau aturan .rk-vendor sendiri sudah dicabut.
         */
        ->toContain('white-space: nowrap; overflow: hidden; text-overflow: ellipsis;')
        // Dan dikembalikan boleh membungkus di kartu ponsel: dipotong,
        // lebar terkecilnya seluruh nama dalam satu baris, dan kartunya
        // terdorong melewati tepi layar.
        ->toContain('.rk-vendor { white-space: normal; overflow: visible; }');
});

test('Simpan dan Bayar dikunci sebaris, tidak bisa terpisah', function () {
    /*
     | Sebagai dua anak lepas dari wadah yang boleh berganti baris, keduanya
     | bertumpuk begitu kolomnya kurang beberapa piksel — dan "Bayar" di
     | bawah "Simpan" terbaca seperti lanjutannya, bukan tindakan lain.
     */
    palsukanRekap([barisRekap()]);

    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();

    preg_match('#<span class="rk-aksi-utama">(.*?)</span>\s*</span>#s', $html, $m);

    expect($m[1] ?? '')->toContain('simpanTagihan')->toContain('bukaBayar')
        ->and($html)->toContain('.rk-tabel .dsb-tabel-aksi > .rk-aksi-utama');
});

/* ================ PEMASUKAN LAIN: FEE, KOMISI, CASHBACK ================ */

/**
 * Nilai satu medan dari permintaan yang terkirim, apa pun bentuknya.
 *
 * OrchaClient mengirim multipart hanya kalau ADA berkas; tanpa berkas ia
 * mengirim borang biasa. Dua bentuk data yang berbeda sama sekali — larik
 * berkunci 'name'/'contents' versus larik asosiatif — dan uji yang
 * mengandaikan salah satunya gagal dengan "array offset on null", bukan
 * dengan kalimat yang menyebut sebabnya.
 */
function nilaiKirim($r, string $nama): mixed
{
    $data = $r->data();

    if (array_is_list($data)) {
        return collect($data)->firstWhere('name', $nama)['contents'] ?? null;
    }

    return $data[$nama] ?? null;
}

/** @return array<string, mixed> */
function masukRekap(array $ubah = []): array
{
    return array_merge([
        'id' => 9, 'nama' => 'Fee booking BJ Pool', 'vendor_id' => null, 'vendor' => null,
        'nominal' => 300_000, 'nominal_teks' => 'Rp 300.000',
        'tanggal' => '2026-11-03', 'tanggal_teks' => '3 Nov 2026',
        'catatan' => null, 'oleh' => 'Berto',
        'bukti' => null, 'bukti_unduh' => null, 'bukti_jenis' => null,
        'bukti_lain' => [], 'bukti_jumlah' => 0,
    ], $ubah);
}

test('layar rekap menggambar daftar pemasukan lain', function () {
    palsukanRekap([barisRekap()], [
        'pemasukan' => [masukRekap(['catatan' => 'diterima tunai Pak Dul'])],
        'pemasukan_total' => 300_000,
    ]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('Pemasukan lain')
        ->assertSee('Fee booking BJ Pool')
        ->assertSee('Rp 300.000')
        ->assertSee('diterima tunai Pak Dul')
        // Disebut di kartu untung juga: tanpa itu, selisih antara untung
        // rencana dan untung nyata terbaca seperti salah hitung.
        ->assertSee('pemasukan lain (1 catatan)');
});

test('keadaan kosongnya menjelaskan kenapa jalur ini ada', function () {
    /*
     | Jalurnya baru, dan yang membuka layar ini belum tentu tahu bahwa fee
     | vendor punya tempatnya sendiri sekarang — sebelumnya satu-satunya
     | cara adalah menurunkan tagihan vendornya diam-diam.
     */
    palsukanRekap([barisRekap()]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('Belum ada pemasukan lain')
        ->assertSee('bukan dengan menurunkan tagihan');
});

test('mencatat pemasukan mengirim nominal bersih beserta buktinya', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaJendelaMasuk')
        ->set('masuk.nama', 'Fee booking BJ Pool')
        ->set('masuk.nominal', '300.000')
        ->set('masukBukti', [UploadedFile::fake()->image('kwitansi.jpg')])
        ->call('simpanMasuk')
        ->assertSet('bukaMasuk', false)
        // Borangnya dikosongkan HANYA sesudah penyimpanan berhasil.
        ->assertSet('masuk.nama', '');

    Http::assertSent(fn ($r) => str_contains($r->url(), '/rekap/pemasukan')
        && $r->method() === 'POST'
        && nilaiKirim($r, 'nominal') === '300000');
});

test('nominal yang tidak terbaca sebagai angka ditolak sebelum menyentuh Orcha', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaJendelaMasuk')
        ->set('masuk.nama', 'Fee')
        ->set('masuk.nominal', 'Rp')
        ->call('simpanMasuk')
        ->assertHasErrors('masuk.nominal');

    Http::assertNotSent(fn ($r) => str_contains($r->url(), '/rekap/pemasukan'));
});

test('perbaikan pemasukan terisi nilainya dan dikirim lewat PATCH', function () {
    palsukanRekap([barisRekap()], [
        'pemasukan' => [masukRekap(['catatan' => 'dari invoice 2 jt'])],
        'pemasukan_total' => 300_000,
    ]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaUbahMasuk', 9)
        ->assertSet('masuk.nama', 'Fee booking BJ Pool')
        ->assertSet('masuk.nominal', '300.000')
        ->assertSet('masuk.catatan', 'dari invoice 2 jt')
        ->set('masuk.nominal', '350.000')
        ->call('simpanMasuk')
        ->assertSet('masukUbahId', null);

    /*
     | Lewat POST ber-_method=PATCH, bukan PATCH telanjang: badan multipart
     | tidak bisa dibawa permintaan PATCH biasa, dan berkas yang ikut
     | terkirim harus bisa menempel sebagai lembar baru.
     */
    Http::assertSent(fn ($r) => str_contains($r->url(), '/rekap/pemasukan/9')
        && nilaiKirim($r, '_method') === 'PATCH');
});

test('beralih dari ubah ke catat baru mengosongkan borangnya', function () {
    palsukanRekap([barisRekap()], ['pemasukan' => [masukRekap()], 'pemasukan_total' => 300_000]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaUbahMasuk', 9)
        ->call('tutupJendelaMasuk')
        ->call('bukaJendelaMasuk')
        ->assertSet('masukUbahId', null)
        ->assertSet('masuk.nama', '');
});

test('melepas lembar bukti pemasukan membawa jalurnya', function () {
    palsukanRekap([barisRekap()], ['pemasukan' => [masukRekap([
        'bukti' => 'https://orcha.test/m/1?signature=a', 'bukti_jenis' => 'gambar', 'bukti_jumlah' => 2,
        'bukti_lain' => [['jalur' => '/storage/bukti-bayar/n.webp',
            'tautan' => 'https://orcha.test/m/2?signature=b',
            'unduh' => 'https://orcha.test/m/2?unduh=1&signature=b', 'jenis' => 'gambar', 'urutan' => 2]],
    ])], 'pemasukan_total' => 300_000]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('lepasLembarMasuk', 9, '/storage/bukti-bayar/n.webp');

    Http::assertSent(fn ($r) => $r->method() === 'DELETE'
        && str_contains($r->url(), '/rekap/pemasukan/9/lembar')
        && ($r->data()['jalur'] ?? null) === '/storage/bukti-bayar/n.webp');
});

test('muatan Orcha lama tanpa pemasukan tidak menjatuhkan layar', function () {
    /*
     | Urutan deploy-nya Orcha dulu. Kalau terbalik, layarnya cuma kehilangan
     | bagian pemasukan — bukan 500 yang menutup seluruh rekap.
     */
    palsukanRekap([barisRekap()]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertDontSee('pemasukan lain (');
});

/* ============ DOKUMEN TAGIHAN & JATUH TEMPO ============ */

test('tombol dokumen tagihan menyebut jumlahnya, dan jendelanya membedakannya dari bukti bayar', function () {
    /*
     | Dua jenis berkas di layar ini paling mudah tertukar: dokumen tagihan
     | membuktikan kenapa angkanya segitu, bukti bayar membuktikan uangnya
     | keluar. Yang tertukar membuat hitungan "pembayaran tanpa bukti"
     | salah tanpa satu pun gejala.
     */
    palsukanRekap([barisRekap([
        'dokumen' => 'https://orcha.test/d/1?signature=a',
        'dokumen_jalur' => '/storage/bukti-bayar/inv.webp',
        'dokumen_unduh' => 'https://orcha.test/d/1?unduh=1&signature=a',
        'dokumen_jenis' => 'gambar', 'dokumen_lain' => [], 'dokumen_jumlah' => 1,
    ])]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('1 dokumen');

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaDokumen', 31)
        ->assertSee('Dokumen tagihan')
        ->assertSee('bukan bukti pembayaran');
});

test('baris tanpa dokumen mengajak melampirkannya', function () {
    palsukanRekap([barisRekap()]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('+ dokumen');
});

test('dokumen dikirim ke jalur dokumen, bukan jalur bukti bayar', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaDokumen', 31)
        ->set('dokumenBaru', [UploadedFile::fake()->image('invoice.jpg')])
        ->call('simpanDokumen')
        ->assertSet('dokumenUntuk', null);

    Http::assertSent(fn ($r) => str_contains($r->url(), '/rekap/biaya/31/dokumen'));
    Http::assertNotSent(fn ($r) => str_contains($r->url(), '/rekap/biaya/31/bayar'));
});

test('melepas lembar dokumen membawa jalur mentahnya, bukan alamat bertanda tangan', function () {
    /*
     | Alamat bertanda tangan berubah tiap kali dibuat, jadi ia tidak bisa
     | menunjuk berkas — Orcha akan menolaknya sebagai jalur asing.
     */
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('lepasDokumen', 31, '/storage/bukti-bayar/inv.webp');

    Http::assertSent(fn ($r) => $r->method() === 'DELETE'
        && str_contains($r->url(), '/rekap/biaya/31/dokumen')
        && ($r->data()['jalur'] ?? null) === '/storage/bukti-bayar/inv.webp');
});

test('jatuh tempo ikut tersimpan dan ditandai saat lewat', function () {
    palsukanRekap([barisRekap(['sisa_tempo' => -3, 'jatuh_tempo' => '2026-12-03',
        'jatuh_tempo_teks' => '3 Des 2026'])]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('lewat 3 hari');

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->set('tempo.31', '2026-12-20')
        ->call('simpanTagihan', 31);

    Http::assertSent(fn ($r) => str_contains($r->url(), '/rekap/biaya/31')
        && ($r->data()['jatuh_tempo'] ?? null) === '2026-12-20');
});

test('jatuh tempo yang baru diketik ikut menandai baris belum disimpan', function () {
    palsukanRekap([barisRekap()]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->set('tempo.31', '2026-12-20')
        ->assertSee('Simpan semua (1)');
});

test('berkas kosong ditolak dengan sebabnya, bukan disalahkan ke jaringan', function () {
    /*
     | Berkas nol byte membuat Guzzle melempar "A \'contents\' key is
     | required" — galat yang dulu tertangkap sebagai "Server Orcha tidak
     | bisa dihubungi", padahal sambungannya baik-baik saja. Admin lalu
     | mencoba lagi berkali-kali dengan berkas yang sama.
     |
     | Ukuran yang dilaporkan berkas Livewire tidak bisa dipakai
     | memeriksanya: ia dibaca dari nama berkas sementara, bukan dari
     | cakram.
     */
    palsukanRekap([barisRekap()]);

    $buat = function (string $nama, string $isi) {
        $tmp = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($tmp, $isi);

        return new Illuminate\Http\UploadedFile($tmp, $nama, null, null, true);
    };

    $klien = app(App\Services\OrchaClient::class);

    // Berisi: lolos.
    $klien->kirim('/rab/7/rekap/biaya/31/dokumen', [], null,
        ['bukti_lain' => [$buat('isi.pdf', "%PDF-1.4\ntrailer<</Root 1 0 R>>\n%%EOF")]]);

    // Kosong: ditolak, dan pesannya menyebut BERKASNYA.
    expect(fn () => $klien->kirim('/rab/7/rekap/biaya/31/dokumen', [], null,
        ['bukti_lain' => [$buat('kosong.pdf', '')]]))
        ->toThrow(App\Exceptions\OrchaTidakTerjangkau::class, 'kosong.pdf');
});

/* ================ TUTUP BUKU REKAP ================ */

test('rekap yang ditutup mengatakannya di atas, bukan lewat tombol yang hilang', function () {
    /*
     | Tombol yang lenyap tanpa penjelasan terbaca sebagai layar yang rusak,
     | dan orang mengira ia kehilangan izin.
     */
    palsukanRekap([barisRekap()], [
        'terkunci' => true, 'dikunci_oleh' => 'Berto',
        'dikunci_pada_teks' => '6 Des 2026, 17:40',
    ]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('Buku rekap ini sudah ditutup')
        ->assertSee('6 Des 2026, 17:40')
        ->assertSee('Berto')
        ->assertSee('Buka kunci');
});

test('isian dan tombol pengubah dimatikan saat terkunci', function () {
    palsukanRekap([barisRekap(['bayar' => [bayarRekap()]])], ['terkunci' => true]);

    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();

    foreach ([
        'wire:click="simpanTagihan(31)" disabled',
        'wire:click="bukaBayar(31)" disabled',
        'wire:click="bukaDokumen(31)" disabled',
        'wire:click="bukaUbahBayar(55)" disabled',
        'wire:click="bukaJendelaLuar" disabled',
        'wire:click="bukaJendelaMasuk" disabled',
    ] as $penanda) {
        expect($html)->toContain($penanda);
    }
});

test('tombol pengubah hidup lagi saat rekapnya tidak terkunci', function () {
    /*
     | Pasangan dari uji di atas, dan HARUS berkas uji terpisah dari
     | muatannya: Http::fake yang dipanggil dua kali MENAMBAH stub, bukan
     | mengganti — stub pertama yang menang, jadi dua keadaan di satu uji
     | sebenarnya memakai muatan yang sama.
     */
    palsukanRekap([barisRekap(['bayar' => [bayarRekap()]])]);

    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();

    expect($html)
        ->toContain('wire:click="simpanTagihan(31)"')
        ->not->toContain('wire:click="simpanTagihan(31)" disabled');
});

test('layar terkunci tetap bisa dibaca dan dicetak', function () {
    /*
     | Yang dikunci perubahannya, bukan laporannya — rekap yang ditutup
     | justru yang paling sering dibuka orang lain.
     */
    palsukanRekap([barisRekap(['tagihan' => 7_000_000, 'tagihan_teks' => 'Rp 7.000.000'])],
        ['terkunci' => true]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('Rp 7.000.000')
        ->assertSee('PDF Rekap');
});

test('muatan Orcha lama tanpa penanda kunci tidak mengunci layar', function () {
    palsukanRekap([barisRekap()]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertDontSee('Buku rekap ini sudah ditutup')
        ->assertSee('Tutup buku');
});

test('membuka kunci mengirim hapus, dan konfirmasinya menyebut jejak', function () {
    palsukanRekap([barisRekap()], ['terkunci' => true]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('tercatat di jejak audit');

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaKunciRekap');

    Http::assertSent(fn ($r) => $r->method() === 'DELETE'
        && str_contains($r->url(), '/rekap/kunci'));
});

/* ================ LEMBAR KERJA EXCEL ================ */

test('lembar kerja rekap memuat angka mentah dan ringkasannya', function () {
    palsukanRekap([barisRekap([
        'nama' => 'Hotel Fave', 'tagihan' => 7_000_000, 'tagihan_teks' => 'Rp 7.000.000',
        'dibayar' => 5_000_000, 'dibayar_teks' => 'Rp 5.000.000',
        'kurang_bayar' => 2_000_000, 'hemat' => 1_000_000, 'bayar' => [bayarRekap()],
    ])], [
        'rab_total' => 8_000_000, 'tagihan_total' => 7_000_000, 'dibayar_total' => 5_000_000,
        'pemasukan' => [], 'pemasukan_total' => 0,
    ]);

    $balasan = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap-excel');

    $balasan->assertOk();
    expect($balasan->headers->get('content-disposition'))->toContain('REKAP-RAB-2611-J2UX');
});

test('lembar kerja menulis angka telanjang, bukan rupiah berformat', function () {
    $r = [
        'rab' => ['kode' => 'RAB-A', 'judul' => 'Trip', 'tanggal_mulai' => '2026-11-01', 'jumlah_peserta' => 11],
        'baris' => [[
            'kategori_label' => 'Akomodasi', 'nama' => 'Hotel Fave', 'vendor' => 'Fave', 'pic' => 'Berto',
            'di_luar_rab' => false, 'rab' => 8_000_000, 'tagihan' => 7_000_000, 'dibayar' => 5_000_000,
            'kurang_bayar' => 2_000_000, 'hemat' => 1_000_000, 'jatuh_tempo' => '2026-12-20',
            'dokumen_jumlah' => 1, 'catatan' => 'cashback', 'oleh' => 'Berto',
            'bayar' => [[
                'jenis_label' => 'DP / Uang muka', 'nominal' => 5_000_000, 'arah' => 1,
                'tanggal' => '2026-11-02', 'bukti_jumlah' => 2, 'oleh' => 'Berto', 'catatan' => null,
            ]],
        ]],
        'pemasukan' => [], 'pemasukan_total' => 0,
        'rab_total' => 8_000_000, 'tagihan_total' => 7_000_000, 'dibayar_total' => 5_000_000,
        'kurang_bayar' => 2_000_000, 'hemat' => 1_000_000, 'harga_jual' => 10_000_000,
        'untung_rencana' => 2_000_000, 'untung_nyata' => 3_000_000,
    ];

    $html = view('exports.orcha-rab-rekap', ['r' => $r])->render();

    expect($html)
        ->toContain('<td>7000000</td>')
        ->toContain('<td>5000000</td>')
        // Dan TIDAK ada satu pun angka berformat rupiah.
        ->not->toContain('Rp 7.000.000');
});

test('baris di luar RAB dikosongkan kolom RAB-nya, bukan ditulis nol', function () {
    /*
     | Nol berarti "direncanakan gratis". Dijumlahkan ia memang tetap nol,
     | tetapi dibaca manusia ia berbohong — dan lembar kerja dibaca manusia
     | lebih dulu sebelum dijumlahkan.
     */
    $r = [
        'rab' => [], 'pemasukan' => [], 'baris' => [[
            'kategori_label' => 'Lain-lain', 'nama' => 'Ban bocor', 'vendor' => null, 'pic' => null,
            'di_luar_rab' => true, 'rab' => 0, 'tagihan' => 350_000, 'dibayar' => 350_000,
            'kurang_bayar' => 0, 'hemat' => null, 'jatuh_tempo' => null,
            'dokumen_jumlah' => 0, 'catatan' => null, 'oleh' => null, 'bayar' => [],
        ]],
    ];

    $html = view('exports.orcha-rab-rekap', ['r' => $r])->render();

    // Spasi antar-tag dibuang dulu: yang diperiksa URUTAN selnya, dan
    // indentasi Blade membuat perbandingan apa adanya rapuh tanpa alasan.
    $rapat = preg_replace('/>\s+</', '><', $html);

    expect($rapat)
        ->toContain('<td>Lain-lain</td><td>Ban bocor</td><td></td><td></td><td></td><td>350000</td>')
        ->toContain('<td>ya</td>');
});

/* ============ SATU TRANSFER UNTUK BEBERAPA TAGIHAN ============ */

test('jendela borongan hanya menawarkan tagihan yang masih menggantung', function () {
    /*
     | Baris yang belum diisi tagihannya tidak bisa dibayar borongan: tidak
     | ada angka yang bisa dilunasi, dan menawarkannya cuma mengundang
     | pembayaran yang nominalnya ditebak.
     */
    palsukanRekap([
        barisRekap(['biaya_id' => 31, 'nama' => 'Hotel Fave', 'vendor' => null,
            'sudah_direkap' => true, 'kurang_bayar' => 2_000_000]),
        barisRekap(['biaya_id' => 32, 'nama' => 'Bus Pariwisata', 'vendor' => null,
            'sudah_direkap' => true, 'lunas' => true, 'kurang_bayar' => 0]),
        barisRekap(['biaya_id' => 33, 'nama' => 'Guide lokal', 'vendor' => null,
            'sudah_direkap' => false, 'kurang_bayar' => null]),
    ]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaBorong')
        /*
         | Diperiksa lewat kunci barisnya, bukan lewat namanya: nama biaya
         | juga berdiri di tabel utama pada halaman yang sama, jadi
         | assertDontSee('Bus Pariwisata') selalu gagal walau jendelanya
         | benar.
         */
        ->assertSee('rkbg-31')
        ->assertDontSee('rkbg-32')
        ->assertDontSee('rkbg-33');
});

test('mengisikan sisa kurang bayar ke seluruh baris sekaligus', function () {
    palsukanRekap([
        barisRekap(['biaya_id' => 31, 'sudah_direkap' => true, 'kurang_bayar' => 2_000_000]),
        barisRekap(['biaya_id' => 32, 'sudah_direkap' => true, 'kurang_bayar' => 750_000]),
    ]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaBorong')
        ->call('isiSisaBorong')
        ->assertSet('borong.31', '2.000.000')
        ->assertSet('borong.32', '750.000');
});

test('baris bernominal kosong dilewati, bukan dikirim sebagai nol', function () {
    /*
     | Dipilih lewat ANGKANYA, bukan lewat centang tersendiri: centang dan
     | nominal yang berdiri sendiri-sendiri membuat baris tercentang
     | bernominal kosong — keadaan yang harus dijelaskan dengan pesan galat
     | yang tidak perlu ada.
     */
    palsukanRekap([
        barisRekap(['biaya_id' => 31, 'sudah_direkap' => true, 'kurang_bayar' => 2_000_000]),
        barisRekap(['biaya_id' => 32, 'sudah_direkap' => true, 'kurang_bayar' => 750_000]),
    ]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaBorong')
        ->set('borong.31', '2.000.000')
        ->set('borong.32', '')
        ->call('simpanBorong')
        ->assertSet('borongBuka', false);

    Http::assertSent(function ($r) {
        if (! str_contains($r->url(), '/rekap/bayar-massal')) {
            return false;
        }

        $baris = collect($r->data()['baris']);

        return $baris->count() === 1 && $baris->first()['nominal'] === 2000000;
    });
});

test('tidak ada satu pun nominal terisi ditolak sebelum menyentuh Orcha', function () {
    palsukanRekap([barisRekap(['biaya_id' => 31, 'sudah_direkap' => true, 'kurang_bayar' => 2_000_000])]);

    Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
        ->call('bukaBorong')
        ->call('simpanBorong')
        ->assertHasErrors('borong')
        ->assertSet('borongBuka', true);

    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'bayar-massal'));
});

test('tombol bayar borongan ikut mati saat rekapnya terkunci', function () {
    palsukanRekap([barisRekap()], ['terkunci' => true]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()
        ->assertSee('wire:click="bukaBorong" disabled', false);
});

test('tombol kartu peringatan sejajar kalimatnya, bukan di bawahnya', function () {
    /*
     | Di dalam blok teks ia jadi baris keempat dan kartunya tumbuh setinggi
     | dua kali lipat untuk satu tombol — padahal ruang di kanan kalimat itu
     | kosong melompong.
     */
    palsukanRekap([barisRekap()], [
        'belum_direkap' => ['depok'], 'lengkap' => false, 'bayar_tanpa_bukti' => 1,
    ]);

    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();
    $rapat = preg_replace('/>\s+</', '><', $html);

    // Tombolnya saudara dari blok teks, bukan anaknya: ia berdiri sesudah
    // </div> penutup .rk-guna-teks.
    expect(substr_count($rapat, '</div><button type="button" wire:click="pakaiSaringan('))->toBe(2)
        ->and($html)->toContain('.rk-guna-tombol { margin-left: auto; align-self: center; flex: 0 0 auto; }');
});

test('tiap jendela memberi jarak antar-medannya', function () {
    /*
     | Isi jendela TIDAK punya jarak bawaan: tanpa kelas pemberi jarak,
     | label baris berikutnya duduk persis di bawah kotak isian baris
     | sebelumnya dan keduanya terbaca sebagai satu blok.
     |
     | Dulu dua jendela memakai "dsb-rak-medan" — kelas yang tidak pernah
     | ada di bahasa rupa mana pun. Kelas karangan tidak menimbulkan galat
     | apa pun: ia hanya tidak melakukan apa-apa, dan bentuk yang salah
     | terbaca sebagai bentuk yang memang begitu.
     */
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/rab/rekap.blade.php'));

    // Tujuh jendela di layar ini: luar RAB, catat/perbaiki/unggah
    // pembayaran, bayar borongan, dokumen tagihan, dan pemasukan lain.
    expect(substr_count($isi, '<div class="dsb-jendela-isi rk-jendela-isi">'))->toBe(7)
        ->and($isi)->toContain('.rk-jendela-isi { display: flex; flex-direction: column; gap: 18px; }')
        // Jarak label ke kotaknya sendiri harus jelas lebih rapat daripada
        // jarak antar-medan; kalau sama, label terbaca milik keduanya.
        ->and($isi)->toContain('.rk-jendela-isi .dsb-medan { gap: 10px; }')
        // Dan kelas karangan itu tidak boleh kembali.
        ->and($isi)->not->toContain('dsb-rak-medan');
});

test('tombol dokumen berdiri sebaris dengan PIC dan catatan', function () {
    /*
     | Ketiganya satu jenis: hal kecil yang MENERANGKAN barisnya, bukan
     | angka yang dibaca sekilas. Di bawah kotak tagihan, tombol ini
     | menambah satu baris sendiri pada kolom yang isinya cuma satu angka.
     */
    palsukanRekap([barisRekap(['dokumen_jumlah' => 2])]);

    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();
    $rapat = preg_replace('/>\s+</', '><', $html);

    expect($rapat)
        // Di dalam baris isian senyap, sesudah kotak catatan.
        ->toContain('aria-label="Catatan untuk Hotel Fave"><button type="button" wire:click="bukaDokumen(31)"')
        ->and($html)->toContain('2 dokumen')
        /*
         | Lebar catatan dipilih lewat KELASNYA, bukan :last-child: begitu
         | tombol dokumen berdiri sesudahnya, catatan berhenti jadi anak
         | terakhir dan diam-diam kehilangan lebarnya.
         */
        ->and($html)->toContain('.rk-isian-senyap .is-catatan { flex: 1 1 140px; min-width: 110px; }')
        // Dan tanggal tidak boleh menyusut: tanggal setengah ("06/1")
        // tidak berarti apa-apa.
        ->and($html)->toContain('flex: 0 0 122px');
});

test('tombol aksi pembayaran seukuran tombol di kartu pemasukan', function () {
    /*
     | Tombol ikon tanpa tulisan yang memakai bantalan tombol BERTULISAN
     | jadi kotak 44px, dan tiga kotak sebesar itu di baris pembayaran
     | berteriak lebih keras daripada nominalnya sendiri. Dua tempat yang
     | mengerjakan hal yang sama — ubah & hapus satu catatan uang — harus
     | terlihat sama besar.
     */
    palsukanRekap([barisRekap(['bayar' => [bayarRekap()]])], [
        'pemasukan' => [masukRekap()], 'pemasukan_total' => 300_000,
    ]);

    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();
    $rapat = preg_replace('/\s+/', ' ', $html);

    expect($rapat)
        ->toContain('wire:click="bukaUbahBayar(55)" class="dsb-tabel-btn"')
        ->toContain('wire:click="bukaUbahMasuk(9)" class="dsb-tabel-btn"')
        // Dan tidak ada lagi tombol ikon berbantalan tombol bertulisan di
        // baris pembayaran.
        ->not->toContain('class="dsb-tombol is-lembut is-kecil" title="Perbaiki nominal');
});

test('catat, perbaiki, dan unggah bukti pembayaran jadi jendela, bukan panel dalam tabel', function () {
    /*
     | Ketiganya dulu mekar DI DALAM tabel. Satu panel terbuka mendorong
     | seluruh baris di bawahnya turun setengah layar, dan yang sedang
     | dibandingkan orang — baris biaya di atas dan di bawahnya — terdorong
     | keluar pandangan tepat saat ia mengetik angkanya.
     */
    palsukanRekap([barisRekap(['bayar' => [bayarRekap()]])]);

    foreach ([
        ['bukaBayar', 31, 'Catat pembayaran'],
        ['bukaUbahBayar', 55, 'Perbaiki pembayaran'],
        ['bukaGanti', 55, 'Lembar bukti pembayaran'],
    ] as [$metode, $arg, $judul]) {
        $html = Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
            ->call($metode, $arg)->html();

        expect($html)
            ->toContain('<div class="ts-modal">')
            ->toContain($judul)
            // Dan memakai pembungkus pemberi jarak yang sama dengan jendela
            // lain, bukan kelas panelnya sendiri.
            ->toContain('dsb-jendela-isi rk-jendela-isi');
    }
});

test('panel lama di dalam tabel sudah tidak ada', function () {
    palsukanRekap([barisRekap(['bayar' => [bayarRekap()]])]);

    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/rab/rekap.blade.php'));

    expect($isi)
        ->not->toContain('<div class="rk-tambah">')
        ->not->toContain('<div class="rk-tambah is-ubah">')
        ->not->toContain('<div class="rk-unggah">')
        /*
         | Sub-baris tidak lagi perlu terbuka demi panel bayar: ia hanya
         | terbit kalau memang ADA pembayarannya.
         */
        ->toContain("@if (0 < count(\$b['bayar']))");
});

test('bagian sudah-dibayar memakai jarak yang sama dengan jendela lain', function () {
    /*
     | Bagian itu pembungkus tersendiri, jadi jarak antar-medan milik
     | jendela tidak sampai ke dalamnya — dan selama angkanya berbeda,
     | separuh bawah jendela terasa lebih rapat daripada separuh atas tanpa
     | ada yang bisa menunjuk sebabnya.
     */
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/rab/rekap.blade.php'));

    expect($isi)
        ->toContain('.rk-jendela-isi { display: flex; flex-direction: column; gap: 18px; }')
        ->toContain("display: flex; flex-direction: column; gap: 18px;\n            padding-top: 18px;")
        ->and(substr_count($isi, 'gap: 14px'))->toBe(0);
});

test('lembar gaya tidak ikut dimorf Livewire', function () {
    /*
     | Lembar gaya hidup DI DALAM akar komponen, jadi ia ikut dimorf tiap
     | kali Livewire memperbarui layar — dan halaman yang sudah lama terbuka
     | bisa berakhir memegang markah BARU dengan gaya LAMA. Gejalanya tidak
     | terbaca sebagai masalah gaya sama sekali: tombol rata kanan jadi rata
     | kiri, garis pemisah hilang, dan ubin bukti 46px tergambar sebesar
     | gambar aslinya di belakang jendela.
     */
    palsukanRekap([barisRekap(['bayar' => [bayarRekap()]])]);

    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();

    expect($html)->toContain('<style wire:ignore>');
});

test('tiap ubin bukti punya kuncinya sendiri', function () {
    /*
     | Tanpa kunci, morf Livewire boleh memasangkan ubin baris ini dengan
     | ubin baris lain — dan yang berpindah bukan cuma gambarnya melainkan
     | atribut-atributnya.
     */
    palsukanRekap([barisRekap(['bayar' => [bayarRekap([
        ['jalur' => '/x/2', 'tautan' => 'https://orcha.test/b/2?signature=b',
            'unduh' => 'https://orcha.test/b/2?unduh=1&signature=b', 'urutan' => 2],
    ])]])], ['pemasukan' => [masukRekap(['bukti' => 'https://orcha.test/m/1?signature=a',
        'bukti_jenis' => 'gambar', 'bukti_jumlah' => 1])], 'pemasukan_total' => 300_000]);

    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();

    expect($html)
        ->toContain('wire:key="rku-55"')      // lembar utama pembayaran
        ->toContain('wire:key="rkl-55-2"')    // lembar tambahannya
        ->toContain('wire:key="rkmu-9"');     // lembar utama pemasukan
});

test('ubin bukti punya ukuran yang berlaku tanpa CSS sama sekali', function () {
    /*
     | Kalau lembar gaya sampai tidak terpakai — halaman lama yang memegang
     | markah baru — gambar bukti 1920px akan tergambar sebesar aslinya di
     | tengah layar, di belakang jendela yang sedang dibuka. Atribut ukuran
     | tetap berlaku tanpa satu baris CSS pun.
     */
    palsukanRekap([barisRekap(['bayar' => [bayarRekap([
        ['jalur' => '/x/2', 'tautan' => 'https://orcha.test/b/2?signature=b',
            'unduh' => 'https://orcha.test/b/2?unduh=1&signature=b', 'urutan' => 2],
    ])]])], ['pemasukan' => [masukRekap(['bukti' => 'https://orcha.test/m/1?signature=a',
        'bukti_jenis' => 'gambar', 'bukti_jumlah' => 1])], 'pemasukan_total' => 300_000]);

    $html = $this->actingAs(adminRab())->get('/admin/orcha/rab/7/rekap')->assertOk()->getContent();

    // Tiga ubin bergambar di layar ini: lembar utama & tambahan pembayaran,
    // dan lembar utama pemasukan.
    expect(substr_count($html, 'loading="lazy" width="46" height="46"'))->toBe(3)
        // Dan tidak ada satu pun <img> ubin yang lolos tanpa ukuran.
        ->and($html)->not->toContain('alt="Lembar 1" loading="lazy">');
});

test('membuka jendela tidak mengubah apa pun di tabel belakangnya', function () {
    /*
     | Dilaporkan: latar belakang "berubah" begitu jendela unggah bukti
     | dibuka — tabelnya menyempit dan isinya bertumpuk. Markahnya ternyata
     | SAMA PERSIS; yang berubah keadaan halaman di peramban, bukan yang
     | dikirim peladen.
     |
     | Penjaga ini mengunci kenyataan itu: kalau suatu saat membuka jendela
     | benar-benar menggambar ulang tabelnya dengan bentuk lain, gejalanya
     | akan tampak seperti bug rupa yang tidak masuk akal — dan yang dicari
     | orang pertama kali pasti CSS-nya.
     */
    $tabel = function (string $html) {
        preg_match('#<table class="dsb-tabel rk-tabel">.*?</table>#s', $html, $m);

        return $m[0] ?? '';
    };

    palsukanRekap([barisRekap(['bayar' => [bayarRekap()]])]);
    $tutup = $tabel(Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])->html());

    foreach (['bukaGanti', 'bukaUbahBayar'] as $metode) {
        palsukanRekap([barisRekap(['bayar' => [bayarRekap()]])]);
        $buka = $tabel(Livewire::actingAs(adminRab())->test(OrchaRabRekap::class, ['rab' => 7])
            ->call($metode, 55)->html());

        expect($buka)->toBe($tutup);
    }

    expect($tutup)->not->toBe('');
});

test('tombol tidak menempel pada judul bagian berikutnya', function () {
    /*
     | Tombol dan judul bagian berikutnya yang cuma berjarak sekian piksel
     | terbaca sebagai satu kelompok — dan tombol itu lalu tampak milik
     | judul di bawahnya, padahal artinya berlawanan: yang satu MENAMBAH
     | lembar, yang satu MENGGANTI lembar utama.
     |
     | Kelas tombolnya memakai .rk-unggah-aksi yang sudah lama ada, bukan
     | nama baru: dua nama untuk satu hal yang sama cuma menambah tempat
     | yang harus diingat saat jaraknya diubah lagi nanti.
     */
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/rab/rekap.blade.php'));

    expect($isi)
        ->toContain('<span class="rk-unggah-aksi">')
        ->not->toContain('rk-jendela-aksi-medan')
        ->toContain('margin-top: 8px; padding-top: 22px;');
});

test('baris total pemasukan sejajar dengan kolom di atasnya', function () {
    /*
     | Sel kaki tanpa aturan sama sekali tidak mewarisi bantalan sel isi —
     | baris totalnya lalu melenceng beberapa piksel dari kolom di atasnya,
     | cukup untuk terbaca salah tanpa cukup untuk terlihat sebagai bug.
     |
     | Dan uangnya dirata KANAN: angka rupiah yang rata kiri tidak bisa
     | dituruni mata, dan totalnya berhenti sejajar dengan angka yang
     | dijumlahkannya.
     */
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/rab/rekap.blade.php'));

    expect($isi)
        ->toContain(".rk-tabel tfoot td,\n        .rk-masuk-tabel tfoot td {")
        ->toContain(".rk-masuk-tabel thead th:nth-child(2),\n        .rk-masuk-tabel tbody td:nth-child(2),\n        .rk-masuk-tabel tfoot td:nth-child(2) { text-align: right; }")
        // Lebar kolomnya dikunci juga, sama seperti tabel rincian.
        ->toContain('.rk-masuk-tabel { min-width: 760px; table-layout: fixed; }');
});

test('tombol yang latarnya berubah saat disentuh ikut memutihkan ikonnya', function () {
    /*
     | Bahasa rupa dasbor mewarnai ikon tombol lewat var(--ikon), TERPISAH
     | dari warna tulisannya. Tombol yang latarnya berubah jadi ungu pekat
     | sementara ikonnya tetap ungu kehilangan ikonnya sama sekali —
     | tulisannya tetap terbaca, dan itu yang membuat hilangnya tidak
     | langsung terasa sebagai cacat.
     */
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/rab/rekap.blade.php'));

    expect($isi)->toContain(".rk-btn-bayar:hover {\n                --ikon: #fff;");
});
