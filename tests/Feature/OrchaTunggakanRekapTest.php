<?php

use App\Livewire\Pages\Admin\Orcha\Rab\OrchaRabTunggakan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/**
 * Layar tunggakan rekap: trip selesai yang uangnya masih menggantung.
 *
 * Jalurnya sudah ada di Orcha sejak rekap dibuat — lengkap dengan komentar
 * yang menjelaskan kenapa ia ada: rekap tanpa daftar tunggakan adalah rekap
 * yang dikerjakan untuk trip yang diingat saja. Yang belum ada cuma
 * layarnya, dan tanpa layar itu jawabannya hanya bisa didapat dengan
 * membuka trip satu per satu.
 */
function alamatOrchaUji(): void
{
    config()->set('orcha.api.kunci', 'kunci-uji');
    config()->set('orcha.api.alamat', 'https://orcha.test/api/v1');
}

function tunggakanPalsu(array $daftar): void
{
    alamatOrchaUji();

    Http::fake(fn (Request $r) => str_contains($r->url(), 'rekap-tunggakan')
        ? Http::response(['data' => $daftar, 'meta' => ['jumlah' => count($daftar)]])
        : Http::response(['data' => [], 'meta' => []]));
}

/** @return array<string, mixed> */
function barisTunggakan(array $ubah = []): array
{
    return array_merge([
        'id' => 7, 'kode' => 'RAB-2611-J2UX', 'judul' => 'Private Trip Dieng',
        'nama_pelanggan' => 'Pak Hendra', 'tanggal_mulai' => '2026-11-01',
        'tanggal_teks' => '1 Nov 2026', 'umur_hari' => 35,
        'jumlah_baris' => 4, 'sudah_direkap' => 4, 'belum_direkap' => 0,
        'kurang_bayar' => 2_000_000, 'kurang_bayar_teks' => 'Rp 2.000.000',
        'tanpa_bukti' => 0, 'lengkap' => true,
    ], $ubah);
}

test('layar tunggakan menggambar trip beserta uang yang menggantung', function () {
    tunggakanPalsu([barisTunggakan()]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/tunggakan')->assertOk()
        ->assertSee('Tunggakan Rekap')
        ->assertSee('Private Trip Dieng')
        ->assertSee('RAB-2611-J2UX')
        ->assertSee('Rp 2.000.000')
        // Umurnya, bukan tanggalnya: "35 hari" menuntut tindakan, "1 Nov
        // 2026" harus dihitung dulu di kepala sebelum artinya terasa.
        ->assertSee('35 hari')
        // Dan jalan langsung ke rekapnya — daftar yang menyebut masalah
        // tetapi tidak bisa membawa ke sana menyisakan pekerjaan terakhir
        // pada pembacanya.
        ->assertSee('/admin/orcha/rab/7/rekap', false);
});

test('trip yang tagihannya sudah lengkap tetapi belum lunas tetap disebut', function () {
    /*
     | Inilah keadaan yang paling mudah hilang: semua tagihan sudah dicatat,
     | jadi secara administratif "beres" — padahal vendornya belum dibayar.
     */
    tunggakanPalsu([barisTunggakan(['belum_direkap' => 0, 'tanpa_bukti' => 0])]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/tunggakan')->assertOk()
        ->assertSee('tinggal pelunasannya');
});

test('saringan memisahkan tiga pekerjaan yang menuntut orang berbeda', function () {
    tunggakanPalsu([
        barisTunggakan(['id' => 7, 'kode' => 'RAB-A', 'judul' => 'Trip Dieng',
            'belum_direkap' => 2, 'kurang_bayar' => 0, 'kurang_bayar_teks' => 'Rp 0', 'tanpa_bukti' => 0]),
        barisTunggakan(['id' => 8, 'kode' => 'RAB-B', 'judul' => 'Trip Bromo',
            'belum_direkap' => 0, 'kurang_bayar' => 3_000_000,
            'kurang_bayar_teks' => 'Rp 3.000.000', 'tanpa_bukti' => 0]),
        barisTunggakan(['id' => 9, 'kode' => 'RAB-C', 'judul' => 'Trip Karimun',
            'belum_direkap' => 0, 'kurang_bayar' => 0, 'kurang_bayar_teks' => 'Rp 0', 'tanpa_bukti' => 3]),
    ]);

    $k = Livewire::actingAs(adminRab())->test(OrchaRabTunggakan::class);

    $k->call('pakaiSaringan', 'belum-lunas')
        ->assertSee('Trip Bromo')->assertDontSee('Trip Dieng')->assertDontSee('Trip Karimun');

    $k->call('pakaiSaringan', 'tanpa-bukti')
        ->assertSee('Trip Karimun')->assertDontSee('Trip Bromo');

    $k->call('pakaiSaringan', 'belum-direkap')
        ->assertSee('Trip Dieng')->assertDontSee('Trip Bromo');
});

test('pencarian menyapu kode, judul, dan nama pelanggan', function () {
    tunggakanPalsu([
        barisTunggakan(['id' => 7, 'kode' => 'RAB-A', 'judul' => 'Trip Dieng', 'nama_pelanggan' => 'Pak Hendra']),
        barisTunggakan(['id' => 8, 'kode' => 'RAB-B', 'judul' => 'Trip Bromo', 'nama_pelanggan' => 'Bu Sinta']),
    ]);

    Livewire::actingAs(adminRab())->test(OrchaRabTunggakan::class)
        ->set('cari', 'sinta')
        ->assertSee('Trip Bromo')->assertDontSee('Trip Dieng');
});

test('angka besarnya dijumlahkan di atas daftar', function () {
    /*
     | Daftar sepuluh baris tanpa jumlah di atasnya tidak menjawab
     | pertanyaan pertama yang dibawa orang ke layar ini: seberapa parah.
     */
    tunggakanPalsu([
        barisTunggakan(['id' => 7, 'kurang_bayar' => 2_000_000, 'belum_direkap' => 1, 'tanpa_bukti' => 2]),
        barisTunggakan(['id' => 8, 'kurang_bayar' => 3_000_000, 'belum_direkap' => 2, 'tanpa_bukti' => 1]),
    ]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/tunggakan')->assertOk()
        ->assertSee('Rp 5.000.000')
        ->assertSee('3 baris')
        ->assertSee('3 pembayaran');
});

test('daftar kosong berkata beres, bukan sekadar kosong', function () {
    tunggakanPalsu([]);

    $this->actingAs(adminRab())->get('/admin/orcha/rab/tunggakan')->assertOk()
        ->assertSee('Tidak ada yang menggantung')
        ->assertDontSee('Buka rekap');
});
