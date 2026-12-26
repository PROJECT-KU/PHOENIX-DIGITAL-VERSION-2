<?php

/**
 * Kartu "Uang Masuk" di detail sewa — tiap bukti pembayaran satu per satu.
 *
 * Diminta pemilik proyek 26 Des 2026: "saat pembayaran di bantu admin maka
 * pembayaran transfer maupun doku tetap masuk ke tabs bukti pembayaran supaya
 * ter rekap semua nya seperti pendaftaran trip".
 *
 * Datanya memang sudah tercatat sejak lama — transfer yang dicatat admin dan
 * pembayaran DOKU sama-sama melahirkan baris di Orcha, dan halaman
 * /pembayaran sudah memuat keduanya. Yang tidak ada JALANNYA ke layar
 * pesanannya: kartu di atasnya cuma merekap per jenis, dan "DP Rp 150.000"
 * tidak menjawab transfer yang mana saat penyewa bilang sudah membayar dua
 * kali.
 *
 * Yang dijaga di sini terutama satu hal: kartunya SATU partial dengan detail
 * pendaftaran. Salinan kedua tidak akan ikut melewati belasan putaran koreksi
 * yang sudah dilewati bentuk ini.
 */

use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

require_once __DIR__.'/../Fikstur/sewa-vendor.php';

function barisBayarSewa(array $ubah = []): array
{
    return array_merge([
        'id' => 31, 'jenis' => 'dp', 'jenis_label' => 'Uang Muka (DP)',
        'kanal' => 'transfer', 'kanal_label' => 'Transfer bank', 'rincian' => null,
        'nominal' => 150000, 'nominal_formatted' => 'Rp 150.000',
        'tanggal_transfer' => '2026-12-20', 'bank_pengirim' => 'BCA',
        'atas_nama_pengirim' => 'Budi Santoso', 'bukti' => null,
        'catatan' => null, 'status' => 'diterima', 'status_label' => 'Diterima',
        'catatan_admin' => null, 'dibuat_pada' => '2026-12-20T10:00:00+07:00',
    ], $ubah);
}

function sewaUangMasuk(array $pembayaran, array $ubah = []): string
{
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => jvSewa(array_merge([
            'pembayaran' => $pembayaran,
            'tagihan' => [
                'total' => 500000, 'total_teks' => 'Rp 500.000',
                'sudah' => 150000, 'sudah_teks' => 'Rp 150.000',
                'sisa' => 350000, 'sisa_teks' => 'Rp 350.000',
                'dp' => 150000, 'dp_teks' => 'Rp 150.000', 'dp_persen' => 30,
                'lunas' => false, 'jenis_disarankan' => 'pelunasan',
            ],
            'menunggu_dicek' => ['nominal' => 0, 'berkas' => 0],
            'pembayaran_diterima' => [],
        ], $ubah))]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    return Livewire::actingAs(jvAdmin())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->html();
}

test('kartu Uang Masuk terbit di layar sewa, berikut jalan ke daftar lengkapnya', function () {
    $html = sewaUangMasuk([barisBayarSewa()]);

    expect($html)->toContain('Uang Masuk')
        ->toContain('Tiap transfer yang sudah tercatat')
        // Tautannya SUDAH TERSARING ke pesanan ini. Tautan ke daftar penuh
        // menyuruh admin mengetik ulang kode yang sedang ia lihat.
        ->toContain(route('admin.orcha.pembayaran', ['cari' => 'SW-0001']));
});

test('tiap bukti punya barisnya sendiri — bukan dijumlahkan per jenis', function () {
    /*
     | Inti permintaannya. Dua transfer DP yang dijumlahkan jadi satu baris
     | "Rp 300.000" tidak bisa dicocokkan dengan mutasi rekening, dan itu
     | justru pekerjaan yang dilakukan admin saat angkanya dipersoalkan.
     */
    $html = sewaUangMasuk([
        barisBayarSewa(['id' => 31, 'nominal_formatted' => 'Rp 150.000', 'tanggal_transfer' => '2026-12-20']),
        barisBayarSewa(['id' => 32, 'nominal_formatted' => 'Rp 200.000', 'tanggal_transfer' => '2026-12-22',
            'bank_pengirim' => 'Mandiri']),
    ]);

    expect(substr_count($html, 'orcha-bayar-baris'))->toBeGreaterThanOrEqual(2);
    expect($html)->toContain('Rp 150.000')
        ->toContain('Rp 200.000')
        ->toContain('Mandiri');
});

test('pembayaran lewat DOKU terbit di kartu yang sama dengan transfer', function () {
    /*
     | "baik transfer maupun doku" — dua jalur, satu daftar. Selama baris
     | DOKU tidak ikut, admin melihat "sudah bayar" tanpa satu pun baris yang
     | menjelaskan dari mana, lalu menyimpulkan uangnya belum masuk.
     */
    $html = sewaUangMasuk([
        barisBayarSewa(['id' => 31, 'kanal' => 'transfer']),
        barisBayarSewa([
            'id' => 32, 'kanal' => 'doku', 'kanal_label' => 'Lewat halaman bayar',
            'jenis' => 'pelunasan', 'jenis_label' => 'Pelunasan',
            'nominal' => 350000, 'nominal_formatted' => 'Rp 350.000',
            'bank_pengirim' => 'Virtual Account BCA',
            // Bentuknya persis rincian_gerbang dari Orcha — enam kunci,
            // termasuk 'invoice' yang dibaca kartunya. Fikstur yang kurang
            // satu kunci memerahkan uji ini dengan "Undefined array key",
            // bukan karena kartunya salah.
            'rincian' => [
                'pokok' => 350000, 'kode_unik' => 889, 'total' => 350889,
                'invoice' => 'INV-SW-0001-02', 'channel' => 'VIRTUAL_ACCOUNT_BCA',
                'dibayar_pada' => '2026-12-22T11:30:00+07:00',
            ],
        ]),
    ]);

    expect($html)->toContain('Virtual Account BCA')
        ->toContain('Rp 350.000')
        ->toContain('Pelunasan');
});

test('bukti yang masih menunggu dicek tergambar sebagai menunggu, bukan hilang', function () {
    // Yang dicari admin di loket justru ini: unit hendak diserahkan,
    // statusnya masih "Baru", dan sebabnya buktinya belum sempat dibuka.
    $html = sewaUangMasuk([
        barisBayarSewa(['status' => 'menunggu', 'status_label' => 'Menunggu dicek']),
    ]);

    expect($html)->toContain('Menunggu dicek')
        ->toContain('orcha-lencana-bayar-menunggu');
});

test('sewa tanpa pembayaran menampilkan keadaan kosong, bukan kartu hampa', function () {
    $html = sewaUangMasuk([]);

    expect($html)->toContain('Belum ada uang yang masuk')
        // Dan menyebut tombol yang MEMANG ADA di layar ini. Kalimat yang
        // menyuruh menekan "Catat Uang Masuk" — nama tombol di layar
        // pendaftaran — membuat admin mencari tombol yang tidak ada di sini.
        ->toContain('Catat pembayaran')
        ->not->toContain('Catat Uang Masuk');
});

test('kaki kartu menutup hitungannya, jadi tidak ada yang menjumlah sendiri', function () {
    $html = sewaUangMasuk([barisBayarSewa()]);

    // class="…" lengkap, bukan potongan nama: jangkar yang longgar lolos
    // untuk kelas yang cuma BERAWALAN sama, dan mutasi pd-kaki-bayar-uji
    // sempat membuat penjaga ini hijau atas kartu yang kakinya hilang.
    expect($html)->toContain('class="pd-kaki-bayar"')
        ->toContain('Sudah diterima')
        ->toContain('Masih ditunggu')
        ->toContain('Rp 350.000');
});

test('kartunya SATU partial dengan detail pendaftaran, bukan salinan', function () {
    /*
     | Yang dijaga di sini bukan kerapian. Bentuk kartu ini sudah melewati
     | belasan putaran koreksi — kolom gambar yang dibuang karena tiga
     | nominal berjajar pada tiga tepi kiri berbeda, enam baris lepas yang
     | disatukan jadi satu petak, deret penanda yang menggantikan tiga baris
     | berlubang. Salinan kedua tidak akan ikut melewati satu pun dari itu,
     | dan yang pertama menyimpang diam-diam pada koreksi berikutnya.
     */
    $partial = 'livewire.pages.admin.orcha.partials.uang-masuk';

    foreach ([
        'livewire/pages/admin/orcha/pendaftaran/detail.blade.php',
        'livewire/pages/admin/orcha/penyewaan/detail.blade.php',
    ] as $berkas) {
        $isi = file_get_contents(resource_path('views/'.$berkas));

        expect($isi)->toContain("@include('{$partial}'")
            // Dan markahnya BENAR-BENAR pergi dari sana: @include yang
            // ditambahkan sementara salinannya dibiarkan menggambar kartunya
            // dua kali, dan yang kedua tidak kelihatan sampai ada yang
            // menggulir.
            ->and($isi)->not->toContain('class="pd-kaki-bayar"');
    }
});

test('alamat bukti dihitung di partialnya, bukan dua kali di dua layar', function () {
    /*
     | Dulu tiap layar menghitung sendiri asal Orcha lalu mengirimnya sebagai
     | penutup. Begitu layar kedua ikut memakai kartu ini, dua layar
     | menghitung satu hal yang sama dengan dua cara yang berbeda — dan di
     | repo ini yang kedua selalu tertinggal saat yang pertama dibetulkan.
     |
     | Akibatnya kalau tertinggal: jalur mentah menunjuk lemon, peramban
     | dapat 404, dan yang terlihat admin cuma ikon gambar rusak tanpa satu
     | pun pesan galat.
     */
    $partial = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/partials/uang-masuk.blade.php')
    );

    expect($partial)->toContain('$tautanBukti = fn ($jalur)');

    foreach ([
        'livewire/pages/admin/orcha/pendaftaran/detail.blade.php',
        'livewire/pages/admin/orcha/penyewaan/detail.blade.php',
    ] as $berkas) {
        expect(file_get_contents(resource_path('views/'.$berkas)))
            ->not->toContain('$tautanBukti');
    }
});

test('Orcha yang belum dideploy tidak membuat layarnya melempar', function () {
    /*
     | Kunci 'pembayaran' baru ada di Orcha sejak 26 Des 2026. Selama
     | servernya belum diperbarui, kuncinya tidak dikirim sama sekali —
     | dan kartu yang melempar membuat SELURUH halaman detail 500, bukan
     | cuma kartunya yang kosong.
     */
    // jvSewa() memang TIDAK memuat kunci 'pembayaran' — itulah keadaan yang
    // diuji di sini, bukan kelalaian fikstur.
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => jvSewa()]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(jvAdmin())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->html();

    expect($html)->toContain('Belum ada uang yang masuk');
});

test('nominal di kaki kartu tidak boleh pecah dua baris', function () {
    /*
     | Cacat terukur 26 Des 2026 di 390px: baris kode unik tergambar "Rp" di
     | baris satu dan "889" di baris dua. Keterangannya panjang ("Di antaranya
     | kode unik (penanda, bukan cicilan)") dan kedua sisi sama-sama boleh
     | menyusut, jadi yang menyusut justru angkanya. Angka uang yang pecah
     | dibaca sebagai dua angka — dan kaki inilah yang dipakai admin
     | mencocokkan dengan dasbor DOKU.
     |
     | Dijaga di GAYANYA, bukan di tangkapan: tangkapan hanya membuktikan satu
     | panjang keterangan pada satu lebar, sementara aturannya berlaku untuk
     | semua baris kaki.
     */
    $gaya = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/partials/uang-masuk.blade.php'
    ));

    preg_match('/\.pd-kaki-bayar \.baris > :last-child \{([^}]*)\}/', $gaya, $cocok);

    expect($cocok[1] ?? '')->not->toBeEmpty()
        ->toContain('nowrap')
        ->toContain('flex-shrink: 0');
});
