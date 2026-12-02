<?php

use App\Livewire\Pages\Admin\Order\OrderForm;
use App\Livewire\Pages\Public\ShopPage\CheckoutPage;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\RiwayatPoin;
use App\Support\HargaPaket;
use Livewire\Livewire;

/**
 * Pelanggan lama yang nomornya tersimpan "08…", bukan "+628…".
 *
 * Kedua borang memformat nomor ketikan jadi +62, lalu menyimpan pelanggan
 * dengan pencocokan PERSIS pada nomor hasil format itu. Barisnya tidak ketemu
 * — padahal pencarian di layar MENEMUKANNYA lewat varian — sehingga
 * penyimpanan mencoba membuat pelanggan BARU beremail sama dan gagal di kunci
 * unik email.
 *
 * Gejalanya tidak menyebut sebab aslinya sama sekali:
 *  - admin  : "Gagal membuat pesanan: UNIQUE constraint failed: customers.email"
 *  - pembeli: "Email ini sudah terdaftar dengan nomor HP lain" — menuduh dia
 *             memakai email orang lain padahal email dan nomornya miliknya
 *             sendiri.
 *
 * Per 2 Des 2026: 10 dari 283 pelanggan bernomor "08…".
 */
beforeEach(function () {
    HargaPaket::lupakan();
});

function nolDelapanProduk(): Product
{
    return Product::create(['nama_akun' => 'Akun Uji Nomor', 'harga_perbulan' => 30000]);
}

function nolDelapanPelanggan(string $nomor, int $poin = 0): Customer
{
    return Customer::create([
        'nama' => 'Pelanggan Lama',
        'no_hp' => $nomor,
        'email' => 'lama'.random_int(1000, 9999).'@contoh.test',
        'point' => $poin,
        'point_balance' => 0,
        'points_year' => (int) now()->year,
        'status_member' => $poin > 0 ? 'active' : 'inactive',
    ]);
}

function nolDelapanAdmin(): \App\Models\User
{
    $peran = \App\Models\Role::create([
        'name' => 'uji-nomor-'.\Illuminate\Support\Str::random(6),
        'description' => 'uji',
    ]);

    foreach (['view_pemesanantoko', 'create_pemesanantoko'] as $nama) {
        $izin = \App\Models\Permission::firstOrCreate(
            ['name' => $nama],
            ['display_name' => $nama, 'group' => 'uji', 'description' => 'uji']
        );
        $peran->permissions()->attach($izin->id);
    }

    return \App\Models\User::factory()->create(['role_id' => $peran->id, 'status' => 'active']);
}

test('admin bisa membuatkan pesanan untuk pelanggan bernomor 08', function () {
    $this->actingAs(nolDelapanAdmin());

    $p = nolDelapanProduk();
    $pelanggan = nolDelapanPelanggan('081500000001');

    $borang = Livewire::test(OrderForm::class)
        ->set('no_hp', $pelanggan->no_hp)
        ->call('searchCustomer')
        ->set('items.0.product_id', $p->id)
        ->set('items.0.duration_value', 1)
        ->set('payment_method', 'qris_dinamis')
        ->call('save');

    // Dulu: galat kunci unik email, ditelan jadi swal-error, pesanan tidak ada.
    $borang->assertNotDispatched('swal-error');

    $order = Order::latest('created_at')->firstOrFail();

    // Dan TIDAK membuat pelanggan kembar.
    expect($order->customer_id)->toBe($pelanggan->id);
    expect(Customer::count())->toBe(1);
});

test('poin pelanggan bernomor 08 tetap terbaca di checkout', function () {
    $p = nolDelapanProduk();
    $pelanggan = nolDelapanPelanggan('081500000002', 4);

    session()->put('cart', ["p_{$p->id}" => [
        'product_id' => $p->id,
        'product_name' => $p->nama_akun,
        'product_image' => null,
        'duration_type' => 'bulan',
        'duration_value' => 1,
        'price' => 30000,
        'quantity' => 1,
        'subtotal' => 30000,
    ]]);

    $borang = Livewire::test(CheckoutPage::class)
        ->set('no_hp', '081500000002')
        ->set('nama', $pelanggan->nama)
        ->set('email', $pelanggan->email);

    /*
     | Tanpa pencocokan varian, pelanggan ini tampak seperti pembeli baru:
     | pilihan poin tidak muncul sama sekali, dan poin yang sudah mereka
     | kumpulkan tidak bisa dipakai.
     */
    $borang->assertSet('customerFound', true);
    expect((int) $borang->get('pointsValue'))->toBe(2000);

    $borang->set('usePoints', true)->call('checkout');

    $order = Order::latest('created_at')->firstOrFail();

    expect($order->customer_id)->toBe($pelanggan->id);
    expect((int) $order->points_discount)->toBe(2000);
    expect(RiwayatPoin::where('order_id', $order->id)->firstOrFail()->jumlah)->toBe(4);
    expect(Customer::count())->toBe(1);
});

test('pembeli bernomor 08 tidak lagi dituduh memakai email orang lain', function () {
    $p = nolDelapanProduk();
    $pelanggan = nolDelapanPelanggan('081500000003');

    session()->put('cart', ["p_{$p->id}" => [
        'product_id' => $p->id,
        'product_name' => $p->nama_akun,
        'product_image' => null,
        'duration_type' => 'bulan',
        'duration_value' => 1,
        'price' => 30000,
        'quantity' => 1,
        'subtotal' => 30000,
    ]]);

    Livewire::test(CheckoutPage::class)
        ->set('no_hp', '081500000003')
        ->set('nama', $pelanggan->nama)
        ->set('email', $pelanggan->email)
        ->call('checkout')
        ->assertHasNoErrors('email');

    expect(Order::count())->toBe(1);
});

test('email milik pelanggan LAIN tetap ditolak', function () {
    $p = nolDelapanProduk();
    $lain = nolDelapanPelanggan('081500000004');

    session()->put('cart', ["p_{$p->id}" => [
        'product_id' => $p->id,
        'product_name' => $p->nama_akun,
        'product_image' => null,
        'duration_type' => 'bulan',
        'duration_value' => 1,
        'price' => 30000,
        'quantity' => 1,
        'subtotal' => 30000,
    ]]);

    // Penjagaan lamanya TIDAK boleh ikut longgar: nomor yang benar-benar
    // berbeda dengan email yang sudah dipakai tetap harus ditolak, sebab
    // penyimpanannya memang akan gagal di kunci unik email.
    Livewire::test(CheckoutPage::class)
        ->set('no_hp', '081599999999')
        ->set('nama', 'Orang Lain')
        ->set('email', $lain->email)
        ->call('checkout')
        ->assertHasErrors('email');

    expect(Order::count())->toBe(0);
});

test('nomorSama membandingkan inti nomornya, bukan tulisannya', function () {
    expect(Customer::nomorSama('081400000099', '+6281400000099'))->toBeTrue();
    expect(Customer::nomorSama('6281400000099', '081400000099'))->toBeTrue();
    expect(Customer::nomorSama('081400000099', '081400000098'))->toBeFalse();

    // Nomor kosong bukan "sama dengan kosong" — kalau dianggap sama, dua
    // pelanggan tanpa nomor akan terbaca sebagai orang yang sama.
    expect(Customer::nomorSama('', ''))->toBeFalse();
    expect(Customer::nomorSama(null, null))->toBeFalse();
});
