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

test('panel kosong MENJELASKAN dirinya dan menunjuk ke Vendor Sewa', function () {
    /*
     | DIBALIK dari keputusan sebelumnya, karena keputusan itu salah di
     | lapangan.
     |
     | Semula panelnya sengaja tidak terbit sama sekali saat kosong: kepala
     | panel tanpa isi dianggap kotak kosong. Yang terjadi justru pertanyaan
     | yang persis sama — "kenapa belum ada pilihannya?" — karena pada
     | pemasangan baru daftar harga vendor memang masih nol, dan layar tidak
     | mengatakan apa pun tentang itu. Kekosongan yang diam terbaca sebagai
     | fitur yang tidak jalan.
     |
     | Yang benar: kosong boleh, asal menyebut SEBABNYA dan jalan keluarnya.
     */
    $isi = layarPiv([]);

    expect($isi)->toContain('Vendor yang punya unit ini')
        ->and($isi)->toContain('belum pernah disewa lewat vendor mana pun')
        // Tautannya ke Vendor Sewa, bukan ke daftar Vendor RAB.
        ->and($isi)->toContain(route('admin.orcha.vendor-sewa'))
        // Dan TIDAK ada kartu vendor satu pun — hanya penjelasannya.
        ->and($isi)->not->toContain('Bayar ke vendor');
});

test('kotak pilih vendor merender opsinya tanpa bergantung kunci "armada" yang sudah tidak dikirim', function () {
    /*
     | Cacat yang lolos karena PHP memaafkan.
     |
     | Kotak pilih ini dulu dikelompokkan jadi optgroup "Vendor armada" dan
     | "Vendor lain" lewat where('armada', true|false). Sejak vendor sewa
     | dipisah, daftarVendorOrcha() tidak lagi mengirim kunci itu sama sekali
     | — dan seluruh vendor jatuh ke "Vendor lain" HANYA karena null == false
     | pada perbandingan longgar Collection::where().
     |
     | Jadi: namanya salah (semuanya pemilik armada), dan satu perbandingan
     | yang diperketat akan melenyapkan SELURUH opsi vendor tanpa satu pun
     | galat — kotak pilih yang cuma berisi "belum ditentukan", dan tidak ada
     | pesanan yang bisa dicatat vendornya lagi.
     */
    Http::fake([
        '*/penyewaan*' => Http::response(['data' => jvSewa([
            'pilihan_vendor' => [], 'milik_sendiri' => false, 'vendor' => null,
            'vendor_ditentukan' => false, 'penawaran' => [], 'penawaran_menunggu' => 0,
            'modal' => null, 'rincian_modal' => [], 'untung' => null,
            'margin_persen' => null, 'saran_modal' => null,
        ])]),
        // Bentuk baris PERSIS seperti /vendor-sewa memulangkannya: tidak ada
        // `armada`, tidak ada `jenis`.
        '*/vendor-sewa*' => Http::response([
            'data' => [
                ['id' => 11, 'nama' => 'PO Sumber Jaya', 'kontak' => '0812', 'provinsi' => 'DIY',
                    'aktif' => true, 'jumlah_unit' => 2, 'sewa_pesanan' => 3, 'sewa_margin_persen' => 24.5],
                ['id' => 12, 'nama' => 'Sewa Mandiri', 'kontak' => null, 'provinsi' => null,
                    'aktif' => true, 'jumlah_unit' => 0, 'sewa_pesanan' => 0, 'sewa_margin_persen' => null],
            ],
            'meta' => ['total' => 2],
        ]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = Livewire::actingAs(jvAdmin())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('bukaBorangVendor')
        ->html();

    expect($isi)->toContain('PO Sumber Jaya')
        ->and($isi)->toContain('Sewa Mandiri')
        // Sebutan yang salah itu sudah tidak dipakai.
        ->and($isi)->not->toContain('Vendor lain')
        // Berapa unit yang harganya terdaftar ikut disebut: nol berarti
        // vendor itu tidak akan pernah muncul di panel pilihan vendor, dan
        // modalnya harus diketik tangan.
        ->and($isi)->toContain('2 unit berharga')
        ->and($isi)->toContain('belum ada harga unit');
});

test('petunjuk "belum ada di daftar" menunjuk Vendor Sewa, BUKAN menu Vendor RAB', function () {
    /*
     | Petunjuk yang menyuruh ke tempat yang salah lebih buruk daripada tidak
     | ada petunjuk: admin mengerjakan sesuatu yang tidak bisa berhasil —
     | menambah vendor di daftar katering/tiket/asuransi — lalu menyimpulkan
     | kotak pilih ini yang rusak.
     */
    Http::fake([
        '*/penyewaan*' => Http::response(['data' => jvSewa([
            'pilihan_vendor' => [], 'milik_sendiri' => false, 'vendor' => null,
            'vendor_ditentukan' => false, 'penawaran' => [], 'penawaran_menunggu' => 0,
            'modal' => null, 'rincian_modal' => [], 'untung' => null,
            'margin_persen' => null, 'saran_modal' => null,
        ])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = Livewire::actingAs(jvAdmin())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('bukaBorangVendor')
        ->html();

    expect($isi)->toContain('Tambahkan dulu di')
        ->and($isi)->toContain(route('admin.orcha.vendor-sewa'))
        ->and($isi)->not->toContain('lewat menu Vendor.');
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

test('dua keterangan di kartu Vendor & Modal berbentuk pil, dan gayanya ikut termuat', function () {
    /*
     | Permintaan pemilik proyek 25 Des 2026: "untuk sewa kendaraan pada teks
     | bawah inputan di singkat tapi jelas dan berikan span".
     |
     | Dua hal yang dijaga di sini, dan yang kedua hampir lolos:
     |
     | 1. Keterangannya memakai pil bersama (.ob-ket) — bentuk yang sama
     |    dengan borang Catat pembayaran. Dua rupa berbeda untuk keterangan
     |    di bawah isian membuat yang satu terbaca sebagai sesuatu yang lain.
     |
     | 2. Berkas gayanya BENAR-BENAR ter-@include di layar ini. Kelas tanpa
     |    gayanya tergambar sebagai teks telanjang tanpa latar, tanpa padding —
     |    dan tidak ada satu pun uji markah yang mengeluh, karena kelasnya ada.
     |    Itu keadaan berkas ini sebelum include-nya ditambahkan.
     */
    Http::fake([
        '*/penyewaan*' => Http::response(['data' => jvSewa([
            'pilihan_vendor' => [pivBaris()], 'milik_sendiri' => false, 'vendor' => null,
            'vendor_ditentukan' => false, 'penawaran' => [], 'penawaran_menunggu' => 0,
            'modal' => null, 'rincian_modal' => [], 'untung' => null,
            'margin_persen' => null, 'saran_modal' => null,
        ])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    // Keduanya duduk DI DALAM borang vendor; tanpa membukanya, halamannya
    // tidak memuat satu pun dan penjaganya lolos atas kekosongan.
    $isi = Livewire::actingAs(jvAdmin())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('bukaBorangVendor')
        ->html();

    // Dua pil: vendor dan modal.
    expect(substr_count($isi, 'class="ob-ket"'))->toBe(2);

    // Gayanya termuat — bukan cuma kelasnya.
    expect($isi)->toContain('.ob-ket {')
        ->and($isi)->toContain('.ob-ket a {');

    // Yang panjang sudah pergi, faktanya tidak.
    expect($isi)->not->toContain('rekam jejaknya di sewa kendaraan')
        ->and($isi)->toContain('unit berharga')
        ->and($isi)->toContain('pesanan batal')
        ->and($isi)->toContain('Tambahkan dulu di')
        ->and($isi)->toContain('belum dicatat');

    // Bentuk lama tidak boleh tertinggal berdampingan dengan yang baru di
    // kedua tempat itu — kalau tertinggal, satu keterangan berpil dan yang
    // sebelahnya tidak.
    expect($isi)->not->toContain('class="sw-bantu">
                                        Angka di samping nama');
});

test('tautan di dalam pil keterangan punya warna tindakan, bukan tinta keterangan', function () {
    /*
     | "Vendor Sewa" di dalam pil itu kadang satu-satunya jalan ke layar
     | tempat vendornya ditambahkan. Tautan sewarna teks sekitarnya
     | (#475569, tinta keterangan) tidak terbaca sebagai sesuatu yang bisa
     | ditekan, dan di tablet tidak ada hover yang memperbaikinya kemudian.
     |
     | Warnanya diambil dari variabel bersama, bukan heksa yang diketik di
     | layar ini — kalau tiap layar memilih birunya sendiri, "biru = tautan"
     | berhenti terbaca sebagai aturan.
     */
    $gaya = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/partials/borang-gaya.blade.php'),
    );

    // Blok aturannya, bukan sekadar kata "color" di mana pun di berkas:
    // penjaga yang mencocokkan seluruh berkas lolos hampa — berkas ini
    // memuat belasan deklarasi color lain.
    expect($gaya)->toMatch('/\.ob-ket a \{[^}]*color: var\(--dsb-utama\)[^}]*\}/')
        ->and($gaya)->toMatch('/\.ob-ket a \{[^}]*text-decoration: none[^}]*\}/')
        // Dan namanya utuh dalam satu baris — terukur di 390px, sebelum
        // aturan ini "Vendor Sewa" pecah jadi dua kotak baris.
        ->and($gaya)->toMatch('/\.ob-ket a \{[^}]*white-space: nowrap[^}]*\}/')
        // Garis bawahnya muncul saat disorot, jadi yang bertetikus tetap
        // mendapat penegasan keduanya.
        ->and($gaya)->toMatch('/\.ob-ket a:hover \{[^}]*text-decoration: underline[^}]*\}/');
});
