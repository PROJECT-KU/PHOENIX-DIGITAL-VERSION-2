<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

require_once __DIR__.'/OrchaLengkapiPesertaTest.php';

/**
 * Lubang-lubang yang tersisa di layar Daftarkan Rombongan.
 *
 * Lima hal yang hilang diam-diam, dan tujuh hal yang membuat borang
 * terpanjang di lemon lebih berat daripada seharusnya. Yang paling mahal
 * kode rujukan: rombongan yang dibawa mitra lewat WhatsApp lalu dicatat di
 * sini kehilangan potongan pelanggannya DAN komisi mitranya, tanpa satu pun
 * galat — dan yang menagih belakangan pemilik kode, dengan perhitungannya
 * sendiri.
 */

/** @var array<string, mixed> Jawaban /pendaftaran/perkiraan yang dipalsukan. */
function perkiraanUji(array $ubah = []): array
{
    return array_merge([
        'harga_satuan' => 1_000_000,
        'harga_dari' => 'paket',
        'peserta_dibayar' => 4,
        'sebelum_potongan' => 4_000_000,
        'promo_potongan' => 0,
        'promo_label' => null,
        'promo_gratis_orang' => 0,
        'rujukan_sah' => false,
        'rujukan_kode' => null,
        'rujukan_nama' => null,
        'rujukan_sebab' => null,
        'rujukan_potongan' => 0,
        'rujukan_imbalan' => 0,
        'total' => 4_000_000,
        'dp_persen' => 30,
        'dp' => 1_200_000,
    ], $ubah);
}

function palsukanRombonganLengkap(array $perkiraan = [], array $pelanggan = []): void
{
    Http::fake(function ($permintaan) use ($perkiraan, $pelanggan) {
        $alamat = $permintaan->url();

        // Sebelum '*/pendaftaran*': tanpa ini perkiraannya terbaca sebagai
        // daftar pendaftaran dan memulangkan senarai kosong.
        if (str_contains($alamat, '/pendaftaran/perkiraan')) {
            return Http::response(['data' => $perkiraan ?: perkiraanUji()]);
        }

        if (str_contains($alamat, '/pelanggan')) {
            return Http::response(['data' => $pelanggan, 'meta' => []]);
        }

        if (str_contains($alamat, '/rujukan')) {
            return Http::response(['data' => [
                'paket_wisata' => [[
                    'id' => 7, 'nama' => 'Open Trip Banyuwangi', 'kategori' => 'open_trip',
                    'tanggal_berangkat' => null, 'keberangkatan' => [],
                    'titik_jemput' => [], 'harga' => 1_000_000, 'harga_modal' => 600_000,
                ]],
                'status_pendaftaran' => ['baru' => 'Baru'],
                'kategori_paket' => ['open_trip' => 'Open Trip'],
            ]]);
        }

        if ($permintaan->method() === 'POST') {
            return Http::response(['data' => [
                'id' => 12, 'kode' => 'OT-1012-ABC123', 'nama' => 'Bu Rina', 'jumlah_peserta' => 4,
                'whatsapp' => '081234567890', 'paket' => ['nama' => 'Open Trip Banyuwangi'],
                'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-1012-ABC123',
            ]], 201);
        }

        return Http::response(['data' => [], 'meta' => []]);
    });

    cache()->forget('orcha.rujukan');
    cache()->forget('orcha.rab.siap-pendaftaran');
}

/** Borang yang sudah cukup terisi untuk bisa disimpan. */
function borangSiap($uji)
{
    return $uji->set('tanpaRab', true)
        ->set('paketId', '7')
        ->set('nama', 'Bu Rina')
        ->set('whatsapp', '081234567890')
        ->set('jumlahPeserta', 4);
}

/*
|--------------------------------------------------------------------------
| Kode rujukan
|--------------------------------------------------------------------------
*/

test('kode rujukan bisa dicatat dari layar admin', function () {
    palsukanRombonganLengkap();

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->html();

    expect($isi)->toContain('Kode rujukan');
});

test('kode rujukan yang sah menyebut pemilik dan komisinya', function () {
    /*
     | Bukan hiasan: admin perlu tahu kodenya benar-benar diterima SEBELUM
     | menyimpan. Kode yang diam-diam dibuang membuatnya mengira komisi
     | mitranya sudah tercatat.
     */
    palsukanRombonganLengkap(perkiraanUji([
        'rujukan_sah' => true,
        'rujukan_kode' => 'BUDI-K7QM',
        'rujukan_nama' => 'Budi',
        'rujukan_potongan' => 50_000,
        'rujukan_imbalan' => 75_000,
        'total' => 3_950_000,
    ]));

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->set('jumlahPeserta', 4)
        ->set('kodeRujukan', 'budi-k7qm')
        ->html();

    expect($isi)
        ->toContain('BUDI-K7QM')
        ->toContain('Budi')
        ->toContain('Rp 50.000')
        ->toContain('Rp 75.000');
});

test('kode yang ditolak menyebut sebabnya di layar', function () {
    // Kode yang ditolak tanpa keterangan membuat admin mengetik ulang tiga
    // kali lalu menyerah — dan yang menyerah di sini komisi orang lain.
    palsukanRombonganLengkap(perkiraanUji([
        'rujukan_sebab' => 'Kode rujukan ini tidak dikenali. Periksa lagi ejaannya.',
    ]));

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->set('kodeRujukan', 'NGAWUR')
        ->html();

    expect($isi)->toContain('tidak dikenali');
});

test('kode rujukan ikut terkirim ke Orcha', function () {
    palsukanRombonganLengkap();

    borangSiap(Livewire::actingAs(adminPeserta())->test(OrchaDaftarkanRombongan::class))
        ->set('kodeRujukan', 'BUDI-K7QM')
        ->call('simpan')
        ->assertHasNoErrors();

    Http::assertSent(fn ($r) => $r->method() === 'POST'
        && str_ends_with($r->url(), '/pendaftaran')
        && ($r->data()['kode_rujukan'] ?? null) === 'BUDI-K7QM');
});

/*
|--------------------------------------------------------------------------
| Catatan internal & email
|--------------------------------------------------------------------------
*/

test('catatan internal ada dan ikut terkirim', function () {
    palsukanRombonganLengkap();

    $uji = borangSiap(Livewire::actingAs(adminPeserta())->test(OrchaDaftarkanRombongan::class))
        ->set('catatanInternal', 'Harga disetujui Pak Dedi.');

    /*
     | Keterangan "(opsional — tidak dilihat pelanggan)" dicabut 23 Des 2026
     | ("untuk pita teks hilang kan saja supaya clean"). Yang dijaga tetap
     | sama: medannya ADA di borang — kolomnya sudah lama ada di Orcha dan
     | satu-satunya saat alasan nego masih diingat adalah saat ini juga.
     | Kata "internal" di labelnya yang kini mengatakan ia tidak dibaca
     | pelanggan.
     */
    expect($uji->html())
        ->toContain('Catatan internal')
        ->toContain('wire:model="catatanInternal"')
        ->not->toContain('tidak dilihat pelanggan');

    $uji->call('simpan')->assertHasNoErrors();

    Http::assertSent(fn ($r) => $r->method() === 'POST'
        && str_ends_with($r->url(), '/pendaftaran')
        && ($r->data()['catatan_internal'] ?? null) === 'Harga disetujui Pak Dedi.');
});

test('kartu pemesan tanpa teks bantu — wajibnya ditandai bintang, sisanya tidak', function () {
    /*
     | DIBALIK 23 Des 2026. Sebelumnya uji ini menuntut keterangan "(opsional —
     | untuk faktur pembayaran)" ADA di kurung labelnya, supaya admin tahu
     | akibat mengosongkan email.
     |
     | Pemilik proyek melihat kartunya utuh dan memutuskan sebaliknya: "untuk
     | pita teks hilang kan saja supaya clean". Yang membedakan wajib dari
     | tidak tinggal bintang merahnya, dan itu memang aturan rumah — required
     | berbintang, nullable tidak pernah berbintang.
     |
     | Yang hilang bersamanya DICATAT di docs/RENCANA.md, bukan dianggap tidak
     | pernah ada: layar tidak lagi mengatakan bahwa faktur hanya terkirim
     | kalau alamatnya diisi.
     */
    palsukanRombonganLengkap();

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->html();

    expect($isi)
        ->not->toContain('untuk faktur pembayaran')
        ->not->toContain('cari supaya nomornya tidak meleset')
        ->not->toContain('Kode pemesanan dan tautannya dikirim ke nomor ini');

    // Yang wajib tetap bertanda, dan itu sekarang satu-satunya pembedanya.
    expect($isi)->toContain('Nomor WhatsApp <span class="dsb-wajib">*</span>');
});

/*
|--------------------------------------------------------------------------
| Total yang dihitung Orcha
|--------------------------------------------------------------------------
*/

test('total memakai angka Orcha, bukan hitungan sendiri', function () {
    /*
     | Layar ini dulu mengalikan sendiri harga x orang. Rumus itu benar
     | sampai paketnya ikut promo rombongan — dan angka di layar inilah yang
     | dibacakan admin ke pelanggan di WhatsApp.
     */
    palsukanRombonganLengkap(perkiraanUji([
        'promo_potongan' => 1_000_000,
        'promo_label' => 'Ajak 10 rekan — gratis 1 orang',
        'total' => 10_000_000,
        'peserta_dibayar' => 11,
    ]));

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->set('jumlahPeserta', 11);

    expect($uji->instance()->totalTagihan())->toBe(10_000_000);

    expect($uji->html())
        ->toContain('Rp 10.000.000')
        ->toContain('Ajak 10 rekan')
        ->toContain('sudah ikut dikurangkan');
});

test('Orcha tidak menyahut: totalnya jatuh ke hitungan lokal', function () {
    /*
     | Jaring pengaman, dan sengaja TIDAK menyimpan angka lama: angka basi
     | yang bertahan sesudah jumlah pesertanya diubah lebih berbahaya
     | daripada tidak ada angka sama sekali.
     */
    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/pendaftaran/perkiraan')) {
            return Http::response(['pesan' => 'gagal'], 500);
        }

        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'paket_wisata' => [[
                    'id' => 7, 'nama' => 'Open Trip Banyuwangi', 'kategori' => 'open_trip',
                    'tanggal_berangkat' => null, 'keberangkatan' => [],
                    'titik_jemput' => [], 'harga' => 1_000_000, 'harga_modal' => 600_000,
                ]],
            ]]);
        }

        return Http::response(['data' => [], 'meta' => []]);
    });
    cache()->forget('orcha.rujukan');

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->set('jumlahPeserta', 4);

    expect($uji->instance()->totalTagihan())->toBe(4_000_000);
});

/*
|--------------------------------------------------------------------------
| Pemesan yang sudah pernah memesan
|--------------------------------------------------------------------------
*/

test('pemesan lama bisa dicari dan dipakai', function () {
    /*
     | Nomor yang meleset satu angka berarti DUA pelanggan berbeda di seluruh
     | laporan, dan riwayatnya terpotong jadi dua — padahal "sudah berapa
     | kali ikut" itulah yang dipakai memutuskan diskon.
     */
    palsukanRombonganLengkap([], [[
        'nama' => 'SMA 1 Jogja', 'whatsapp' => '0812-3456-7890',
        'email' => 'panitia@sekolah.sch.id', 'jumlah_trip' => 3, 'jumlah_sewa' => 0,
    ]]);

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('pemesanCari', 'SMA 1')
        ->call('cariPemesan');

    expect($uji->html())->toContain('SMA 1 Jogja')->toContain('3 trip');

    $uji->call('pakaiPemesan', 0)
        ->assertSet('nama', 'SMA 1 Jogja')
        ->assertSet('whatsapp', '0812-3456-7890')
        ->assertSet('email', 'panitia@sekolah.sch.id');
});

test('pencarian kurang dari tiga huruf dikatakan, bukan didiamkan', function () {
    palsukanRombonganLengkap();

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('pemesanCari', 'SM')
        ->call('cariPemesan')
        ->html();

    expect($isi)->toContain('Ketik minimal tiga huruf');
});

test('tidak ada yang cocok pun dikatakan', function () {
    // Daftar yang tidak muncul terbaca sebagai tombol yang tidak berfungsi.
    palsukanRombonganLengkap([], []);

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('pemesanCari', 'Tidak Ada')
        ->call('cariPemesan')
        ->html();

    expect($isi)->toContain('berarti pemesan baru');
});

test('surel yang sudah diketik tidak ditimpa kosong oleh pelanggan lama', function () {
    // Pelanggan lama kerap belum pernah memberikan alamatnya.
    palsukanRombonganLengkap([], [[
        'nama' => 'SMA 1 Jogja', 'whatsapp' => '081234567890',
        'email' => null, 'jumlah_trip' => 1, 'jumlah_sewa' => 0,
    ]]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('email', 'baru@sekolah.sch.id')
        ->set('pemesanCari', 'SMA 1')
        ->call('cariPemesan')
        ->call('pakaiPemesan', 0)
        ->assertSet('email', 'baru@sekolah.sch.id');
});

/*
|--------------------------------------------------------------------------
| Draf
|--------------------------------------------------------------------------
*/

test('isian yang belum sempat disimpan ditawarkan saat layar dibuka lagi', function () {
    /*
     | Borang terpanjang di lemon, dan isinya benar-benar diketik: empat
     | puluh nama yang hilang karena tab tertutup adalah pekerjaan setengah
     | jam.
     */
    palsukanRombonganLengkap();

    $admin = adminPeserta();

    Livewire::actingAs($admin)
        ->test(OrchaDaftarkanRombongan::class)
        ->set('nama', 'Bu Rina')
        ->set('whatsapp', '081234567890');

    $lagi = Livewire::actingAs($admin)->test(OrchaDaftarkanRombongan::class);

    expect($lagi->html())->toContain('Ada isian yang belum sempat disimpan');

    // TIDAK dipulihkan sendiri: admin yang membuka layar untuk rombongan
    // BARU akan menimpa nama-nama lama tanpa menyadari ada yang tertinggal.
    $lagi->assertSet('nama', '')
        ->call('pulihkanDraf')
        ->assertSet('nama', 'Bu Rina')
        ->assertSet('whatsapp', '081234567890');
});

test('borang kosong tidak meninggalkan draf', function () {
    // Pita yang selalu muncul berhenti dibaca.
    palsukanRombonganLengkap();

    $admin = adminPeserta();

    Livewire::actingAs($admin)
        ->test(OrchaDaftarkanRombongan::class)
        ->set('jumlahPeserta', 3);

    expect(Livewire::actingAs($admin)->test(OrchaDaftarkanRombongan::class)->html())
        ->not->toContain('Ada isian yang belum sempat disimpan');
});

test('draf dibuang begitu rombongannya tersimpan', function () {
    // Dibiarkan tinggal, pitanya menawarkan memulihkan rombongan yang sudah
    // terdaftar.
    palsukanRombonganLengkap();

    $admin = adminPeserta();

    borangSiap(Livewire::actingAs($admin)->test(OrchaDaftarkanRombongan::class))
        ->call('simpan')
        ->assertHasNoErrors();

    expect(Livewire::actingAs($admin)->test(OrchaDaftarkanRombongan::class)->html())
        ->not->toContain('Ada isian yang belum sempat disimpan');
});

test('draf bisa dibuang tanpa dipulihkan', function () {
    palsukanRombonganLengkap();

    $admin = adminPeserta();

    Livewire::actingAs($admin)->test(OrchaDaftarkanRombongan::class)->set('nama', 'Bu Rina');

    $lagi = Livewire::actingAs($admin)->test(OrchaDaftarkanRombongan::class)->call('buangDraf');

    expect($lagi->html())->not->toContain('Ada isian yang belum sempat disimpan');
});

test('draf satu admin tidak terbaca admin lain', function () {
    // Dua admin di satu kantor tidak saling menimpa.
    palsukanRombonganLengkap();

    Livewire::actingAs(adminPeserta())->test(OrchaDaftarkanRombongan::class)->set('nama', 'Bu Rina');

    expect(Livewire::actingAs(adminPeserta())->test(OrchaDaftarkanRombongan::class)->html())
        ->not->toContain('Ada isian yang belum sempat disimpan');
});

/*
|--------------------------------------------------------------------------
| Penanda langkah & penuntun galat
|--------------------------------------------------------------------------
*/

test('penanda langkah menyala satu per satu', function () {
    palsukanRombonganLengkap();

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true);

    $langkah = collect($uji->instance()->langkah())->keyBy('nama');

    expect($langkah['RAB']['selesai'])->toBeTrue()
        ->and($langkah['Paket & pemesan']['selesai'])->toBeFalse();

    borangSiap($uji);

    $langkah = collect($uji->instance()->langkah())->keyBy('nama');

    expect($langkah['Paket & pemesan']['selesai'])->toBeTrue()
        ->and($langkah['Harga']['selesai'])->toBeTrue()
        ->and($langkah['Peserta']['selesai'])->toBeTrue();
});

test('nama yang lebih banyak daripada jumlahnya menandai langkah peserta belum beres', function () {
    // Penanda yang hijau pada borang yang akan ditolak lebih buruk daripada
    // tidak ada penanda sama sekali.
    palsukanRombonganLengkap();

    $uji = borangSiap(Livewire::actingAs(adminPeserta())->test(OrchaDaftarkanRombongan::class))
        ->set('jumlahPeserta', 2)
        ->set('peserta', [
            ['nama' => 'A', 'titik_jemput' => '', 'jenis_kelamin' => ''],
            ['nama' => 'B', 'titik_jemput' => '', 'jenis_kelamin' => ''],
            ['nama' => 'C', 'titik_jemput' => '', 'jenis_kelamin' => ''],
        ]);

    $langkah = collect($uji->instance()->langkah())->keyBy('nama');

    expect($langkah['Peserta']['selesai'])->toBeFalse();
});

test('penolakan membawa layar ke isian yang ditolak', function () {
    /*
     | Pesan merahnya tergambar di tempatnya — misal di kartu 2 — sementara
     | admin di dasar kartu 4, di balik empat puluh baris. Yang terlihat dari
     | sana: tombol ditekan, layar tidak melakukan apa-apa.
     */
    palsukanRombonganLengkap();

    Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '7')
        ->set('jumlahPeserta', 4)
        ->call('simpan')
        ->assertHasErrors(['nama'])
        ->assertDispatched('gulir-ke-galat');
});

test('galat dirangkum di atas, bukan cuma di tempatnya', function () {
    palsukanRombonganLengkap();

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '7')
        ->call('simpan')
        ->html();

    expect($isi)->toContain('Belum bisa didaftarkan');
});

/*
|--------------------------------------------------------------------------
| Tab peserta, pemisah baris, dan bilah simpan
|--------------------------------------------------------------------------
*/

test('hanya satu cara mengisi peserta yang tergelar', function () {
    /*
     | Dirender server, bukan disembunyikan CSS: panel yang cuma
     | disembunyikan tetap mengirimkan isinya, dan tempelan yang tertinggal
     | di tab lain ikut terkirim tanpa pernah terlihat.
     */
    palsukanRombonganLengkap();

    $uji = Livewire::actingAs(adminPeserta())->test(OrchaDaftarkanRombongan::class);

    expect($uji->html())
        ->toContain('Tambah baris')
        ->not->toContain('Tempel daftar peserta');

    // Lewat aksinya, bukan menyetel propertinya: bawaan tab mengikuti jenis
    // rombongan sampai admin memilih sendiri, dan caraPeserta yang disetel
    // tanpa penanda "dipilih sendiri" memang sengaja diabaikan caraAktif().
    $uji->call('pilihCara', 'tempel');

    /*
     | Jarumnya MARKAH, bukan kalimat.
     |
     | Bentuk sebelumnya mencari label "Tambah baris" apa adanya, dan itu
     | membuatnya merah dua kali atas KOMENTAR CSS yang kebetulan menyebut
     | label yang sama — CSS inline ikut terkirim ke HTML terender. Penjaga
     | yang bisa dimerahkan oleh sebuah komentar akan dimatikan orang, dan
     | bersamanya hilang penjagaan atas hal yang sebenarnya dijaga: tab
     | "tempel" tidak boleh ikut menggelar tabel ketik.
     |
     | wire:click adalah jarum yang benar karena ia yang menentukan: tombol
     | tanpa pemanggil itu bukan tombol tambah baris, dan komentar tidak
     | pernah memuatnya.
     */
    expect($uji->html())
        ->toContain('Tempel daftar peserta')
        ->not->toContain('wire:click="tambahBaris"');

    $uji->call('pilihCara', 'berkas');

    expect($uji->html())->toContain('Atau unggah berkas');
});

test('tempelan mengembalikan layar ke daftar barisnya', function () {
    // Tetap di tab tempelan, yang terlihat cuma kotak yang baru dikosongkan
    // — dan yang membacanya menempelkannya lagi.
    palsukanRombonganLengkap();

    Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('caraPeserta', 'tempel')
        ->call('tempel', "Budi Santoso\nSari Dewi")
        ->assertSet('caraPeserta', 'ketik');
});

test('baris peserta diberi pemisah tiap lima', function () {
    // "Nama ke-23" tidak boleh dicari dengan menghitung dari atas: hitungan
    // yang meleset satu baris memindahkan titik jemput ke orang lain.
    palsukanRombonganLengkap();

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('jumlahPeserta', 12)
        ->html();

    // Baris ke-6 dan ke-11 (indeks 5 dan 10). Dihitung berikut kelas
    // barisnya, bukan 'is-pemisah' saja: aturan CSS-nya ikut tergambar di
    // halaman dan membuat hitungannya selalu lebih satu.
    expect(substr_count($isi, 'orcha-baris-peserta mb-2 is-pemisah'))->toBe(2);
});

test('bilah simpan membawa totalnya sekalian', function () {
    /*
     | Tombol Daftarkan dulu hanya ada di dasar halaman, dan totalnya
     | tertinggal jauh di atas di kartu 4 — padahal keduanya dibaca
     | bersamaan: yang akan ditagih, dan tombol yang menagihkannya.
     */
    palsukanRombonganLengkap();

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->set('jumlahPeserta', 4)
        ->html();

    $bilah = substr($isi, strpos($isi, 'dk-bilah'));

    expect($bilah)
        ->toContain('Rp 4.000.000')
        ->toContain('Daftarkan rombongan');
});

test('bilah simpan mengatakan apa adanya saat belum ada angka', function () {
    palsukanRombonganLengkap();

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->html();

    expect($isi)->toContain('Belum ada angka');
});
