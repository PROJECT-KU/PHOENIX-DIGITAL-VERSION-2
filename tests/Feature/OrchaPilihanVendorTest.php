<?php

use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

require_once __DIR__.'/../Fikstur/sewa-vendor.php';

/**
 * "Vendor yang punya unit ini" di kartu Vendor & Modal.
 *
 * Permintaan pemilik proyek 22 Des 2026: "misal ada cust sewa Xpander
 * Ultimate. Di vendor A tidak ada Xpander tapi vendor B dan C ada Xpander,
 * maka ditampilkan langsung vendor B dan C serta harga dari vendornya berapa,
 * supaya langsung kelihatan yang harus kita bayar ke vendor dan untungnya
 * berapa. Nantinya admin tinggal pilih mau vendor B atau C."
 *
 * Yang digantikannya: kartu kosong dengan satu tombol "Tanya vendor" yang
 * menuntut admin SUDAH TAHU siapa yang punya unitnya.
 *
 * Lemon TIDAK menghitung satu angka pun di sini — modal, untung, dan margin
 * datang utuh dari Orcha. Uji di bawah karena itu memalsukan jawabannya apa
 * adanya: yang diuji layarnya, bukan hitungannya.
 */

/** @return array<string, mixed> */
function pivBaris(array $ubah = []): array
{
    return array_merge([
        'vendor_id' => 11,
        'nama' => 'PO Sumber Jaya',
        'kontak' => '0812-1111-2222',
        'provinsi' => 'DI Yogyakarta',
        'sumber' => 'terdaftar',
        'harga_id' => 3,
        'modal' => 600000,
        'rincian_modal' => [['label' => 'Modal unit', 'keterangan' => 'Rp 300.000 × 2 hari', 'jumlah' => 600000]],
        'untung' => 300000,
        'margin_persen' => 33.3,
        'catatan' => null,
        'berlaku_sejak' => null,
        'sudah_ditanya' => null,
        'sudah_ditanya_label' => null,
        'harga_ditawarkan' => null,
    ], $ubah);
}

function layarPiv(array $pilihan, array $sewa = []): string
{
    Http::fake([
        '*/penyewaan*' => Http::response(['data' => jvSewa(array_merge([
            'pilihan_vendor' => $pilihan,
            'milik_sendiri' => false,
            'vendor' => null,
            'vendor_ditentukan' => false,
            'penawaran' => [],
            'penawaran_menunggu' => 0,
            'modal' => null,
            'rincian_modal' => [],
            'untung' => null,
            'margin_persen' => null,
            'saran_modal' => null,
        ], $sewa))]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    return Livewire::actingAs(jvAdmin())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->html();
}

test('vendor yang punya unitnya terbit berikut harga dan untungnya', function () {
    /*
     | Tiga angka dalam satu tarikan napas: siapa, bayar berapa, untung
     | berapa. Menampilkan namanya saja memindahkan dua pertanyaan berikutnya
     | ke telepon, dan itulah yang membuat kartu ini dulu tidak menolong.
     */
    $isi = layarPiv([
        pivBaris(['nama' => 'Vendor C', 'vendor_id' => 12, 'modal' => 600000, 'untung' => 300000, 'margin_persen' => 33.3]),
        pivBaris(['nama' => 'Vendor B', 'vendor_id' => 11, 'modal' => 640000, 'untung' => 260000, 'margin_persen' => 28.9]),
    ]);

    expect($isi)->toContain('Vendor yang punya unit ini')
        ->toContain('Vendor C')
        ->toContain('Vendor B')
        ->toContain('Rp 600.000')
        ->toContain('Rp 300.000')
        ->toContain('33.3%')
        // Urutan dari Orcha dipertahankan apa adanya: termurah sudah lebih
        // dulu di sana, dan mengurutkannya lagi di sini berarti dua aturan
        // urutan yang suatu hari berbeda.
        ->and(strpos($isi, 'Vendor C'))->toBeLessThan(strpos($isi, 'Vendor B'));
});

test('panelnya tidak terbit sama sekali kalau tidak ada yang punya unitnya', function () {
    /*
     | Kepala panel tanpa isi adalah kotak kosong — persis keluhan yang
     | melahirkan putaran ini. Yang benar: panelnya tidak ada, dan notis
     | "unitnya belum dicarikan" yang sudah berdiri di atasnya yang bicara.
     */
    expect(layarPiv([]))->not->toContain('Vendor yang punya unit ini');
});

test('unit milik sendiri tidak ditawari vendor sama sekali', function () {
    // Unit milik Orcha tidak perlu dicarikan ke siapa pun. Menawarkan vendor
    // untuknya membuat admin mengisi hal yang tidak ada.
    $isi = layarPiv([pivBaris()], ['milik_sendiri' => true]);

    expect($isi)->not->toContain('Vendor yang punya unit ini');
});

test('baris riwayat menyebut DURASINYA dan tidak menampilkan untung', function () {
    /*
     | Penjaga uang, dan arah salahnya cuma satu. Modal Rp 600.000 untuk 2
     | hari tidak bisa dipakai menghitung untung sewa 5 hari; angka untung di
     | baris ini hanya bisa lahir dari pembagian karangan. Dan tanpa
     | durasinya tercetak, angka itu sendiri terbaca sebagai harga untuk
     | pesanan ini.
     */
    $isi = layarPiv([pivBaris([
        'sumber' => 'riwayat',
        'modal' => null, 'untung' => null, 'margin_persen' => null, 'rincian_modal' => [],
        'modal_terakhir' => 600000, 'durasi_terakhir' => '2 hari',
        'terakhir_dipakai' => '2026-11-01', 'dipakai' => 3,
    ])]);

    expect($isi)->toContain('Pernah dipakai')
        ->toContain('Terakhir Rp 600.000')
        ->toContain('untuk 2 hari')
        /*
         | Yang tidak boleh ada: petak angkanya. Ditandai lewat label "Bayar
         | ke vendor" yang hanya hidup di dalam petak itu.
         |
         | Dua penanda yang lebih dulu dicoba dan KEDUANYA lolos hampa: kata
         | "Untung" sendiri (halaman ini memuat kartu untung pesanan di tempat
         | lain) dan nama kelas CSS-nya (gaya layar ini ditulis inline, jadi
         | tiap nama kelas selalu ada di halaman entah elemennya terbit atau
         | tidak). Penanda yang benar harus teks yang cuma lahir bersama
         | elemennya.
         */
        ->not->toContain('Bayar ke vendor');
});

test('vendor tanpa angka untuk satuan ini bilang begitu, bukan menampilkan nol', function () {
    /*
     | Nol membuat untungnya terbaca sebesar SELURUH harga sewa — angka
     | terbesar di layar, tepat di tempat admin memilih vendor.
     */
    $isi = layarPiv([pivBaris([
        'modal' => null, 'untung' => null, 'margin_persen' => null, 'rincian_modal' => [],
    ])]);

    expect($isi)->toContain('Harganya belum dicatat untuk satuan sewa ini')
        /*
         | Ditandai lewat label di dalam petaknya. "Rp 0" sendiri muncul di
         | baris denda halaman ini, dan nama kelasnya selalu ada karena
         | gayanya ditulis inline.
         */
        ->not->toContain('Bayar ke vendor');
});

test('vendor yang sedang terpasang ditandai, tidak tenggelam di antara yang lain', function () {
    // Tanpa penanda ini admin memilih ulang vendor yang sudah terpasang, dan
    // layar tidak memberi tanda apa pun bahwa tidak ada yang berubah.
    $isi = layarPiv(
        [pivBaris(['vendor_id' => 11, 'nama' => 'PO Sumber Jaya'])],
        ['vendor' => ['id' => 11, 'nama' => 'PO Sumber Jaya', 'kontak' => '0812', 'provinsi' => null],
            'vendor_ditentukan' => true, 'modal' => 600000],
    );

    expect($isi)->toContain('Terpasang')
        ->toContain('is-terpasang');
});

test('jawaban yang sudah didapat menempel di kartunya', function () {
    // Tanpa ini admin menelepon ulang vendor yang kemarin sudah bilang tidak
    // punya unit — cacat yang melahirkan panel "Vendor yang sudah ditanya",
    // cuma pindah panel.
    $isi = layarPiv([pivBaris([
        'sudah_ditanya' => 'tidak', 'sudah_ditanya_label' => 'Tidak bisa',
    ])]);

    expect($isi)->toContain('Tidak bisa')
        ->toContain('sw-vdr-jawab is-tidak');
});

test('Pakai mengisi borangnya dan TIDAK menyimpan apa pun ke Orcha', function () {
    /*
     | Memasang vendor begitu tombolnya ditekan menghapus langkah di mana
     | admin masih bisa berubah pikiran — dan di layar yang memperlihatkan
     | tiga vendor berdampingan, langkah itu justru intinya.
     */
    Http::fake([
        '*/penyewaan*' => Http::response(['data' => jvSewa([
            'pilihan_vendor' => [pivBaris(['vendor_id' => 11, 'modal' => 600000])],
            'milik_sendiri' => false, 'vendor' => null, 'vendor_ditentukan' => false,
            'penawaran' => [], 'penawaran_menunggu' => 0,
            'modal' => null, 'rincian_modal' => [], 'untung' => null,
            'margin_persen' => null, 'saran_modal' => null,
        ])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $layar = Livewire::actingAs(jvAdmin())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('pakaiPilihanVendor', 11);

    $layar->assertSet('vendorId', '11')
        ->assertSet('modal', '600.000')
        ->assertSet('borangVendor', true);

    // Tidak satu pun PATCH/POST terkirim: yang terjadi cuma pengisian borang.
    Http::assertNotSent(fn ($r) => in_array($r->method(), ['PATCH', 'POST'], true));
});

test('Pakai pada baris riwayat mengisi vendornya saja, bukan modal dari durasi lain', function () {
    /*
     | Inti penjaganya: modal_terakhir ada angkanya, dan angka itu menggoda
     | untuk diisikan. Mengisikannya berarti harga sewa 2 hari tersimpan
     | sebagai modal pesanan 5 hari — dan angka itu langsung dipakai
     | menghitung untung yang dilaporkan.
     */
    Http::fake([
        '*/penyewaan*' => Http::response(['data' => jvSewa([
            'pilihan_vendor' => [pivBaris([
                'vendor_id' => 11, 'sumber' => 'riwayat',
                'modal' => null, 'untung' => null, 'margin_persen' => null,
                'modal_terakhir' => 600000, 'durasi_terakhir' => '2 hari',
            ])],
            'milik_sendiri' => false, 'vendor' => null, 'vendor_ditentukan' => false,
            'penawaran' => [], 'penawaran_menunggu' => 0,
            'modal' => null, 'rincian_modal' => [], 'untung' => null,
            'margin_persen' => null, 'saran_modal' => null,
        ])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(jvAdmin())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('pakaiPilihanVendor', 11)
        ->assertSet('vendorId', '11')
        ->assertSet('modal', '');
});
