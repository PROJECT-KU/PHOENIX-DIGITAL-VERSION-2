<?php

use App\Livewire\Pages\Admin\Customer\CustomerEdit;
use App\Livewire\Pages\Admin\Order\OrderForm;
use App\Livewire\Pages\Public\ShopPage\CheckoutPage;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\RiwayatPoin;
use App\Support\HargaPaket;
use Livewire\Livewire;

/**
 * Pemakaian poin harus terbaca di DUA layar sekaligus: data pesanan dan
 * riwayat poin di data pelanggan — baik pesanan dari pelanggan sendiri
 * maupun yang dibuatkan admin.
 *
 * Sebelum ini tidak satu pun dari 459 pesanan mencatatnya: kolom poin tidak
 * terdaftar di Order::$fillable sehingga dibuang diam-diam. Pesanan lama
 * dibiarkan apa adanya atas keputusan pemilik; yang dijaga di sini pesanan
 * BARU, dari kedua jalur.
 */
beforeEach(function () {
    HargaPaket::lupakan();
});

function poinProduk(int $harga = 30000): Product
{
    return Product::create(['nama_akun' => 'Akun Uji Poin', 'harga_perbulan' => $harga]);
}

function poinMember(string $nomor, int $poin = 4): Customer
{
    return Customer::create([
        'nama' => 'Member Poin',
        // Bentuk E164: borang checkout memformat 08… jadi +628… lalu mencari
        // pelanggan dengan hasil format itu.
        'no_hp' => $nomor,
        'email' => 'member.poin'.random_int(1000, 9999).'@contoh.test',
        'point' => $poin,
        'point_balance' => 0,
        'points_year' => (int) now()->year,
        'status_member' => 'active',
    ]);
}

function poinAdmin(): \App\Models\User
{
    $peran = \App\Models\Role::create(['name' => 'uji-poin-'.\Illuminate\Support\Str::random(6), 'description' => 'uji']);

    foreach (['view_pemesanantoko', 'create_pemesanantoko', 'edit_pemesanantoko', 'view_pelanggan'] as $nama) {
        $izin = \App\Models\Permission::firstOrCreate(
            ['name' => $nama],
            ['display_name' => $nama, 'group' => 'uji', 'description' => 'uji']
        );
        $peran->permissions()->attach($izin->id);
    }

    return \App\Models\User::factory()->create(['role_id' => $peran->id, 'status' => 'active']);
}

test('pesanan pelanggan sendiri mencatat poin di pesanan dan di riwayat', function () {
    $p = poinProduk();
    $pelanggan = poinMember('+6281400000001', 4);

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
        ->set('no_hp', '081400000001')
        ->set('nama', $pelanggan->nama)
        ->set('email', $pelanggan->email)
        ->set('usePoints', true)
        ->call('checkout');

    $order = Order::latest('created_at')->firstOrFail();

    // 4 poin x Rp 500 = Rp 2.000.
    expect((int) $order->points_discount)->toBe(2000);
    expect((bool) $order->used_points)->toBeTrue();

    $baris = RiwayatPoin::where('order_id', $order->id)->firstOrFail();

    // Kedua layar harus menyebut angka yang sama.
    expect($baris->jenis)->toBe('keluar');
    expect($baris->jumlah)->toBe(4);
    expect($baris->nilai_rupiah)->toBe((int) $order->points_discount);
});

test('pesanan yang dibuatkan admin juga mencatat poin di kedua tempat', function () {
    $admin = poinAdmin();
    $this->actingAs($admin);

    $p = poinProduk();
    $pelanggan = poinMember('+6281400000002', 4);

    Livewire::test(OrderForm::class)
        ->set('no_hp', $pelanggan->no_hp)
        ->call('searchCustomer')
        ->set('items.0.product_id', $p->id)
        ->set('items.0.duration_value', 1)
        ->set('usePoints', true)
        ->set('payment_method', 'qris_dinamis')
        ->call('save');

    $order = Order::latest('created_at')->firstOrFail();

    expect((int) $order->points_discount)->toBe(2000);
    expect((bool) $order->used_points)->toBeTrue();

    $baris = RiwayatPoin::where('order_id', $order->id)->firstOrFail();

    expect($baris->jumlah)->toBe(4);
    expect($baris->nilai_rupiah)->toBe((int) $order->points_discount);
});

test('admin memotong poin senilai diskonnya saja, bukan menghabiskan semuanya', function () {
    $admin = poinAdmin();
    $this->actingAs($admin);

    // Harga produk hanya Rp 1.000, sementara pelanggan punya 40 poin
    // (senilai Rp 20.000) — diskonnya dibatasi harga, jadi hanya 2 poin
    // yang benar-benar terpakai.
    $p = poinProduk(1000);
    $pelanggan = poinMember('+6281400000003', 40);

    Livewire::test(OrderForm::class)
        ->set('no_hp', $pelanggan->no_hp)
        ->call('searchCustomer')
        ->set('items.0.product_id', $p->id)
        ->set('items.0.duration_value', 1)
        ->set('usePoints', true)
        ->set('payment_method', 'qris_dinamis')
        ->call('save');

    $order = Order::latest('created_at')->firstOrFail();
    $baris = RiwayatPoin::where('order_id', $order->id)->firstOrFail();

    /*
     | Dulu usePoints() dipanggil TANPA nilai: seluruh 40 poin dinolkan
     | sementara pesanan hanya mencatat potongan Rp 1.000 (2 poin). Dua layar
     | yang semestinya menerangkan hal yang sama justru saling membantah, dan
     | pelanggan kehilangan 38 poin yang tidak pernah mereka belanjakan.
     */
    expect((int) $order->points_discount)->toBe(1000);
    expect($baris->jumlah)->toBe(2);
    expect((int) $pelanggan->fresh()->point)->toBe(38);
});

test('riwayat poin pelanggan menyebut nomor pesanannya', function () {
    $admin = poinAdmin();
    $this->actingAs($admin);

    $p = poinProduk();
    $pelanggan = poinMember('+6281400000004', 4);

    Livewire::test(OrderForm::class)
        ->set('no_hp', $pelanggan->no_hp)
        ->call('searchCustomer')
        ->set('items.0.product_id', $p->id)
        ->set('items.0.duration_value', 1)
        ->set('usePoints', true)
        ->set('payment_method', 'qris_dinamis')
        ->call('save');

    $order = Order::latest('created_at')->firstOrFail();

    // Tanpa nomor pesanannya, pelanggan melihat "poin berkurang 4" tanpa
    // keterangan dipakai untuk apa — persis pertanyaan yang ingin dijawab
    // riwayat ini.
    // Parameternya bernama $customer di mount(). Dengan kunci lain Livewire
    // menyuntikkan Customer KOSONG dari container, layarnya tetap terbuka,
    // dan riwayatnya kosong tanpa satu pun galat.
    Livewire::test(CustomerEdit::class, ['customer' => $pelanggan])
        ->assertSee($order->order_number);
});
