<?php

use App\Livewire\Pages\Public\ShopPage\CheckoutPage;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\HargaPaket;
use Livewire\Livewire;

/**
 * Uang yang disimpan checkout publik HARUS lahir dari perhitungan server.
 *
 * Berkas ini menjaga DUA cacat yang berbeda, ditemukan dari satu pesanan yang
 * sama (INV-20260901-0001: total_discount 1.000 sementara promo_discount,
 * points_discount, dan referral_discount semuanya 0).
 *
 * 1. SEBAB ASLINYA — 'used_points', 'points_discount', dan
 *    'points_calculated' tidak terdaftar di Order::$fillable, jadi Eloquent
 *    membuangnya tanpa galat. Dari 459 pesanan, nol yang mencatat pemakaian
 *    poin, padahal promo_discount terisi di 350. Potongan poinnya nyata dan
 *    pembelinya ditagih benar; rinciannya yang tidak pernah tersimpan.
 *
 * 2. CACAT YANG TERSINGKAP SAAT MENELUSURINYA — seluruh angka uang adalah
 *    properti PUBLIK Livewire, dan calculateTotal(), meski dipanggil dari
 *    sembilan tempat, tidak pernah dipanggil dari checkout(). Yang tersimpan
 *    adalah angka terakhir yang dipegang peramban. Ini sekelas dengan
 *    kejadian Orcha: kursi Rp 5,5 juta terbeli Rp 2.039.
 */
beforeEach(function () {
    HargaPaket::lupakan();
});

function produkCheckout(int $harga = 30000): Product
{
    return Product::create([
        'nama_akun' => 'Akun Uji Hitung',
        'harga_perbulan' => $harga,
    ]);
}

function keranjangSatuProduk(Product $p, int $harga = 30000): void
{
    session()->put('cart', ["p_{$p->id}" => [
        'product_id' => $p->id,
        'product_name' => $p->nama_akun,
        'product_image' => null,
        'duration_type' => 'bulan',
        'duration_value' => 1,
        'price' => $harga,
        'quantity' => 1,
        'subtotal' => $harga,
    ]]);
}

function borangCheckout(string $nomor)
{
    // Urutan penting: mengisi no_hp memicu pencarian pelanggan yang menimpa
    // nama dan email.
    return Livewire::test(CheckoutPage::class)
        ->set('no_hp', $nomor)
        ->set('nama', 'Pembeli Uji')
        ->set('email', 'pembeli.hitung@contoh.test');
}

test('pemakaian poin tercatat di pesanan, bukan dibuang diam-diam', function () {
    keranjangSatuProduk(produkCheckout());

    Customer::create([
        'nama' => 'Member Berpoin',
        // Disimpan dalam bentuk E164: updatedNoHp memformat nomornya lalu
        // mencari pelanggan dengan hasil format itu.
        'no_hp' => '+6281300000011',
        'email' => 'pembeli.hitung@contoh.test',
        'point' => 4,
        'point_balance' => 0,
        'points_year' => (int) now()->year,
        'status_member' => 'active',
    ]);

    borangCheckout('081300000011')->set('usePoints', true)->call('checkout');

    $order = Order::latest('created_at')->firstOrFail();

    /*
     | Inilah cacat aslinya. Ketiga kolom ini dikirim ke Order::create() sejak
     | lama, tapi tidak terdaftar fillable sehingga dibuang tanpa galat —
     | tersimpan 0 pada seluruh 459 pesanan di basis data.
     |
     | 4 poin x Rp 500 = Rp 2.000.
     */
    expect((int) $order->points_discount)->toBe(2000);
    expect((bool) $order->used_points)->toBeTrue();

    // Jumlah komponen tetap sama dengan totalnya.
    expect((int) $order->total_discount)->toBe(2000);
});

test('pesanan berpoin tidak ikut diberi poin lagi', function () {
    keranjangSatuProduk(produkCheckout());

    Customer::create([
        'nama' => 'Member Berpoin',
        'no_hp' => '+6281300000012',
        'email' => 'pembeli.hitung@contoh.test',
        'point' => 4,
        'point_balance' => 0,
        'points_year' => (int) now()->year,
        'status_member' => 'active',
    ]);

    borangCheckout('081300000012')->set('usePoints', true)->call('checkout');

    $order = Order::latest('created_at')->firstOrFail();

    /*
     | OrderObserver dan Customer memberi poin HANYA untuk pesanan
     | ber-used_points = false. Selama kolomnya selalu tersimpan false,
     | pelanggan yang MENUKAR poin tetap menerima poin lagi dari pesanan yang
     | sama — poinnya menggelembung tanpa ada yang tahu.
     */
    expect((bool) $order->used_points)->toBeTrue();
});

test('potongan hantu dari peramban tidak pernah jadi pesanan', function () {
    keranjangSatuProduk(produkCheckout());

    $sebelum = Order::count();

    // Inilah bentuk persis cacatnya: potongan tanpa satu pun komponen yang
    // menerangkannya, sebagaimana tersimpan di INV-20260901-0001.
    $hasil = borangCheckout('081300000001')
        ->set('totalDiscount', 1000)
        ->call('checkout');

    /*
     | Server menghitung potongannya NOL, jadi harga bersihnya lebih tinggi
     | daripada yang tertera di halaman. Menagih selisihnya diam-diam lebih
     | buruk daripada cacat yang ditutup di sini, maka pesanannya tidak
     | dibuat — bukan dibuat dengan potongan yang dicabut.
     */
    expect(Order::count())->toBe($sebelum);
    $hasil->assertDispatched('cart-error');
});

test('total diskon selalu sama dengan jumlah komponennya', function () {
    keranjangSatuProduk(produkCheckout());

    borangCheckout('081300000002')->call('checkout');

    $order = Order::latest('created_at')->firstOrFail();

    /*
     | Pemeriksaan inilah yang dulu tidak ada. Selama total_discount disimpan
     | sebagai angkanya sendiri, ia bisa menyimpang dari komponennya tanpa
     | satu pun galat — dan laporan Cash Flow memakai total_discount, jadi
     | omzetnya ikut salah tanpa ada yang tahu.
     */
    $jumlahKomponen = (int) $order->promo_discount
        + (int) $order->referral_discount
        + (int) $order->points_discount;

    expect((int) $order->total_discount)->toBe($jumlahKomponen);
});

test('subtotal pesanan cocok dengan item setelah potongan', function () {
    keranjangSatuProduk(produkCheckout());

    borangCheckout('081300000003')->call('checkout');

    $order = Order::latest('created_at')->firstOrFail();
    $item = OrderItem::where('order_id', $order->id)->firstOrFail();

    // Pada pesanan yang bermasalah selisih inilah satu-satunya jejak
    // potongannya: subtotal 30.000, item 29.000.
    expect((int) $item->subtotal)->toBe((int) $order->subtotal - (int) $order->total_discount);
});

test('harga di keranjang peramban diabaikan, yang dipakai isi sesi', function () {
    $p = produkCheckout();
    keranjangSatuProduk($p, 30000);

    $borang = borangCheckout('081300000004');

    // Keranjang juga properti publik: nilai dari peramban tidak boleh
    // menentukan tagihan.
    $borang->set('cart', ["p_{$p->id}" => [
        'product_id' => $p->id,
        'product_name' => $p->nama_akun,
        'product_image' => null,
        'duration_type' => 'bulan',
        'duration_value' => 1,
        'price' => 1000,
        'quantity' => 1,
        'subtotal' => 1000,
    ]])->call('checkout');

    $order = Order::latest('created_at')->firstOrFail();

    expect((int) $order->subtotal)->toBe(30000);
});

test('total pesanan adalah subtotal dikurangi potongan ditambah kode unik', function () {
    keranjangSatuProduk(produkCheckout());

    borangCheckout('081300000005')->call('checkout');

    $order = Order::latest('created_at')->firstOrFail();

    expect((int) $order->total)->toBe(
        (int) $order->subtotal - (int) $order->total_discount + (int) $order->unique_code
    );
});

test('kode unik di luar rentang 500-999 diganti, bukan ikut ditagih', function () {
    keranjangSatuProduk(produkCheckout());

    borangCheckout('081300000006')
        // 0 membuat tagihan tidak bisa dicocokkan dengan mutasi bank.
        ->set('uniqueCode', 0)
        ->call('checkout');

    $order = Order::latest('created_at')->firstOrFail();

    expect((int) $order->unique_code)->toBeGreaterThanOrEqual(500);
    expect((int) $order->unique_code)->toBeLessThanOrEqual(999);
});

test('pesanan tidak dibuat bila harganya naik dari yang dilihat pembeli', function () {
    keranjangSatuProduk(produkCheckout());

    $sebelum = Order::count();

    $hasil = borangCheckout('081300000007')
        // Pembeli "melihat" potongan Rp 25.000 — server menghitung nol,
        // persis seperti promo otomatis yang berakhir di sela pengisian.
        ->set('totalDiscount', 25000)
        ->call('checkout');

    /*
     | Menagih diam-diam lebih besar daripada yang tertera jauh lebih buruk
     | daripada cacat yang ditutup di sini. Jadi pesanannya TIDAK dibuat, dan
     | pembeli diberi tahu lewat event — halaman checkout tidak menampilkan
     | flash 'error' sama sekali, jadi flash hanya akan terlihat seperti
     | tombol Bayar yang tidak bereaksi.
     */
    expect(Order::count())->toBe($sebelum);
    $hasil->assertDispatched('cart-error');
});

test('poin tidak terpakai bila pelanggannya tidak berhak', function () {
    keranjangSatuProduk(produkCheckout());

    Customer::create([
        'nama' => 'Bukan Member',
        'no_hp' => '+6281300000008',
        'email' => 'pembeli.hitung@contoh.test',
        'point' => 40,
        'point_balance' => 0,
        'points_year' => (int) now()->year,
        // Bukan member aktif: poinnya tidak boleh dipakai.
        'status_member' => 'inactive',
    ]);

    borangCheckout('081300000008')
        ->set('usePoints', true)
        ->set('pointsValue', 20000)
        ->set('pointsDiscount', 20000)
        ->call('checkout');

    $order = Order::latest('created_at')->firstOrFail();

    expect((int) $order->points_discount)->toBe(0);
    expect((bool) $order->used_points)->toBeFalse();
});

test('checkout memanggil perhitungan server, bukan memakai properti apa adanya', function () {
    $isi = file_get_contents(app_path('Livewire/Pages/Public/ShopPage/CheckoutPage.php'));

    $mulai = strpos($isi, 'public function checkout()');
    $badan = substr($isi, $mulai, 4000);

    /*
     | Dijaga di tingkat sumber karena inilah inti cacatnya: selama
     | checkout() tidak menghitung ulang, uji perilaku berapa pun hanya akan
     | menangkap kombinasi yang kebetulan diuji.
     */
    expect(str_contains($badan, 'hitungUlangDiServer()'))->toBeTrue();
});

test('flash sale yang masih berlaku tetap jadi potongan di pesanan', function () {
    keranjangSatuProduk(produkCheckout());

    \App\Models\Promo::create([
        'nama_promo' => 'Flash Sale Uji',
        'tipe_promo' => 'flash_sale',
        'tipe_diskon' => 'persen',
        'diskon_member_persen' => 10,
        'diskon_non_member_persen' => 10,
        'is_active' => true,
        'mulai_promo' => now()->subDay(),
        'selesai_promo' => now()->addDay(),
        'prioritas' => 50,
    ]);

    borangCheckout('081300000009')->call('checkout');

    $order = Order::latest('created_at')->firstOrFail();

    /*
     | Penjagaan terpenting di berkas ini. Perhitungan ulang memvalidasi lagi
     | promo dan referral, jadi kalau validasinya berbeda dari alur semula,
     | potongan yang SAH akan ikut terhapus — dan penjaga "harga naik" lalu
     | memblokir checkout yang sebenarnya tidak bermasalah.
     */
    expect((int) $order->promo_discount)->toBe(3000);
    expect((int) $order->total_discount)->toBe(3000);
    expect($order->applied_promos)->not->toBeEmpty();
    expect((int) $order->total)->toBe(30000 - 3000 + (int) $order->unique_code);
});

test('flash sale yang berakhir di sela pengisian tidak ikut tertagih', function () {
    keranjangSatuProduk(produkCheckout());

    \App\Models\Promo::create([
        'nama_promo' => 'Flash Sale Habis',
        'tipe_promo' => 'flash_sale',
        'tipe_diskon' => 'persen',
        'diskon_member_persen' => 10,
        'diskon_non_member_persen' => 10,
        'is_active' => true,
        'mulai_promo' => now()->subDay(),
        'selesai_promo' => now()->addMinutes(5),
        'prioritas' => 50,
    ]);

    // Halaman dibuka selagi promo masih hidup.
    $borang = borangCheckout('081300000010');

    expect((int) $borang->get('totalDiscount'))->toBe(3000);

    $sebelum = Order::count();

    // Promo berakhir selagi pembeli masih mengisi nama & email — inilah
    // kejadian yang menghasilkan INV-20260901-0001.
    $this->travel(10)->minutes();

    $borang->call('checkout');

    /*
     | Dulu: pesanan tetap terbuat, total_discount 1.000 tersimpan tanpa satu
     | pun komponen yang menerangkannya, dan item pesanan ikut dipotong
     | sehingga subtotal pesanan tidak lagi sama dengan isinya.
     |
     | Sekarang: tidak ada pesanan, dan pembeli diberi tahu harganya berubah.
     */
    expect(Order::count())->toBe($sebelum);
    $borang->assertDispatched('cart-error');

    $this->travelBack();
});
