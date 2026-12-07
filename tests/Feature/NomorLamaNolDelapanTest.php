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

/*
|--------------------------------------------------------------------------
| Nomor yang tersimpan "+" tetapi BUKAN "+62"
|--------------------------------------------------------------------------
|
| Cacat yang sama persis, lubang yang berbeda — muncul lagi 7 Des 2026.
|
| cariDariNoHp() membangun daftar variannya dari INTI nomor: inti, "0"+inti,
| "62"+inti, "+62"+inti. Nomor yang disimpan sebagai "+66815000099" tidak
| pernah ada di daftar itu, karena normalisasinya hanya membuang awalan 62/0
| — "66…" dibiarkan utuh, lalu variannya dirakit ulang seolah-olah nomor
| Indonesia.
|
| Yang membuatnya menipu: searchCustomer() di borang admin memakai aturan
| LAIN — cocok PERSIS pada nomor yang diketik. Jadi layarnya menemukan
| pelanggannya (nama dan emailnya terisi sendiri), lalu penyimpanannya tidak
| menemukannya dan mencoba membuat pelanggan BARU beremail sama.
|
| Dua pencari untuk satu pertanyaan, dan yang satu lebih pemaaf daripada yang
| lain: selama keduanya berbeda, "ketemu saat dicari, hilang saat disimpan"
| akan terus lahir kembali.
*/
test('admin bisa membuatkan pesanan untuk pelanggan bernomor +66', function () {
    $this->actingAs(nolDelapanAdmin());

    $p = nolDelapanProduk();
    $pelanggan = nolDelapanPelanggan('+66815000099');

    $borang = Livewire::test(OrderForm::class)
        ->set('no_hp', $pelanggan->no_hp)
        ->call('searchCustomer')
        ->set('items.0.product_id', $p->id)
        ->set('items.0.duration_value', 1)
        ->set('payment_method', 'qris_dinamis')
        ->call('save');

    // Dulu: "Gagal membuat pesanan: SQLSTATE[23000] ... customers_email_unique".
    $borang->assertNotDispatched('swal-error');

    $order = Order::latest('created_at')->firstOrFail();

    expect($order->customer_id)->toBe($pelanggan->id);
    expect(Customer::count())->toBe(1);
});

test('nomor ketemu lewat bentuk tersimpannya apa pun awalannya', function () {
    $pelanggan = nolDelapanPelanggan('+66815000099');

    // Dicari dengan bentuk yang sama persis seperti tersimpan — kasus yang
    // paling sering, dan justru itu yang dulu luput.
    expect(Customer::cariDariNoHp('+66815000099')?->id)->toBe($pelanggan->id);

    // Dan lewat intinya, tanpa tanda plus.
    expect(Customer::cariDariNoHp('66815000099')?->id)->toBe($pelanggan->id);

    // Nomor Indonesia TIDAK ikut berubah perilakunya.
    $lama = nolDelapanPelanggan('081500000009');

    expect(Customer::cariDariNoHp('+6281500000009')?->id)->toBe($lama->id);
    expect(Customer::cariDariNoHp('081500000009')?->id)->toBe($lama->id);

    // Orang lain tetap orang lain.
    expect(Customer::cariDariNoHp('081500009999'))->toBeNull();
});

test('email milik orang lain ditolak dengan kalimat, bukan SQL mentah', function () {
    $this->actingAs(nolDelapanAdmin());

    $p = nolDelapanProduk();
    $pemilik = nolDelapanPelanggan('081500000011');

    /*
     | Nomor BARU, email milik pelanggan lain.
     |
     | Ini memang harus gagal — email unik antar pelanggan. Yang tidak boleh
     | adalah cara gagalnya: admin dulu disuguhi seluruh kalimat SQL berikut
     | isi barisnya, dan tidak satu pun katanya memberi tahu apa yang harus ia
     | lakukan.
     */
    $borang = Livewire::test(OrderForm::class)
        ->set('no_hp', '081500000012')
        ->set('nama', 'Pembeli Baru')
        ->set('email', $pemilik->email)
        ->set('items.0.product_id', $p->id)
        ->set('items.0.duration_value', 1)
        ->set('payment_method', 'qris_dinamis')
        ->call('save');

    $borang->assertHasErrors('email');

    expect(Order::count())->toBe(0);
    expect(Customer::count())->toBe(1);

    // Tidak ada SQL yang bocor ke layar.
    expect($borang->html())->not->toContain('SQLSTATE');
});

/*
|--------------------------------------------------------------------------
| Pencari di layar harus SEPEMAAF pencari saat menyimpan
|--------------------------------------------------------------------------
|
| Sesudah cariDariNoHp() diperlonggar, ketimpangannya berbalik arah: yang
| menyimpan kini lebih pemaaf daripada yang mencari di layar. Akibatnya bukan
| galat, melainkan sesuatu yang jauh lebih sunyi — layar bilang "pembeli
| baru", admin mengetik nama & email, lalu penyimpanan MENEMUKAN pelanggan
| lama itu dan MENIMPA nama & emailnya. Tidak ada galat, tidak ada
| peringatan, dan poin pelanggannya juga tidak pernah ditawarkan.
|
| Jadi borang admin memakai pencari yang sama persis dengan penyimpanannya —
| seperti checkout publik yang sudah lama begitu.
*/
test('layar admin menemukan pelanggan lewat varian nomor yang sama dengan penyimpanannya', function () {
    $this->actingAs(nolDelapanAdmin());

    $pelanggan = nolDelapanPelanggan('+66815000099');

    // Diketik TANPA tanda plus. formatIndonesianPhone() membiarkannya apa
    // adanya (bukan 0/62), jadi dulu tidak cocok dengan bentuk tersimpannya.
    $borang = Livewire::test(OrderForm::class)
        ->set('no_hp', '66815000099')
        ->call('searchCustomer');

    $borang->assertSet('customerFound', true)
        ->assertSet('nama', $pelanggan->nama)
        ->assertSet('email', $pelanggan->email);
});

test('nomor 08 tetap ketemu ditulis dengan cara mana pun', function () {
    $this->actingAs(nolDelapanAdmin());

    $pelanggan = nolDelapanPelanggan('081500000021');

    foreach (['081500000021', '+6281500000021', '6281500000021'] as $ketikan) {
        $borang = Livewire::test(OrderForm::class)
            ->set('no_hp', $ketikan)
            ->call('searchCustomer');

        $borang->assertSet('customerFound', true, "Diketik: {$ketikan}");
        expect($borang->get('nama'))->toBe($pelanggan->nama, "Diketik: {$ketikan}");
    }

    // Dan orang lain tetap tidak ikut terbawa.
    Livewire::test(OrderForm::class)
        ->set('no_hp', '081500009999')
        ->call('searchCustomer')
        ->assertSet('customerFound', false);
});

test('nama pelanggan lama tidak tertimpa karena layarnya gagal menemukannya', function () {
    $this->actingAs(nolDelapanAdmin());

    $p = nolDelapanProduk();
    $pelanggan = nolDelapanPelanggan('+66815000098');

    // Admin mengetik nomornya tanpa plus, lalu — karena layar DULU bilang
    // pembeli baru — mengetik nama seadanya.
    $borang = Livewire::test(OrderForm::class)
        ->set('no_hp', '66815000098')
        ->call('searchCustomer');

    // Sekarang layarnya mengenalinya, jadi namanya tidak perlu diketik ulang.
    $borang->assertSet('customerFound', true);

    $borang->set('items.0.product_id', $p->id)
        ->set('items.0.duration_value', 1)
        ->set('payment_method', 'qris_dinamis')
        ->call('save');

    expect($pelanggan->fresh()->nama)->toBe('Pelanggan Lama');
    expect(Customer::count())->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Nomor kembar dicegah di borang Pelanggan
|--------------------------------------------------------------------------
|
| Borang Pelanggan memeriksa email kembar, tetapi TIDAK nomornya. Padahal
| pelanggan dikenali dari nomornya, bukan emailnya: dua baris bernomor sama
| berarti satu orang punya dua kantong poin, dan pesanannya menumpuk di baris
| yang kebetulan ditemukan lebih dulu.
|
| Ditemukan 7 Des 2026 — ada satu pasang seperti itu di data toko.
*/
test('borang pelanggan menolak nomor yang sudah dipakai orang lain', function () {
    $this->actingAs(nolDelapanAdmin());

    $lama = nolDelapanPelanggan('+6281500000031');

    $borang = Livewire::test(\App\Livewire\Pages\Admin\Customer\CustomerForm::class)
        ->set('name', 'Orang Baru')
        ->set('phone', '081500000031')   // nomor yang SAMA, ditulis berbeda
        ->set('email', 'baru@contoh.test')
        ->set('statusMember', 'inactive')
        ->call('save');

    $borang->assertHasErrors('phone');

    expect(Customer::count())->toBe(1);
    expect($lama->fresh()->nama)->toBe('Pelanggan Lama');
});

test('menyunting pelanggan tidak dianggap bentrok dengan dirinya sendiri', function () {
    $this->actingAs(nolDelapanAdmin());

    $pelanggan = nolDelapanPelanggan('+6281500000032');

    Livewire::test(\App\Livewire\Pages\Admin\Customer\CustomerForm::class, ['customer' => $pelanggan])
        ->set('name', 'Nama Diperbaiki')
        ->set('phone', '081500000032')   // nomornya sendiri, ditulis lain
        ->call('save')
        ->assertHasNoErrors('phone');

    expect($pelanggan->fresh()->nama)->toBe('Nama Diperbaiki');
});

/*
 | Halaman "Tambah Data Pelanggan" sempat mati 500 tanpa ada yang tahu.
 |
 | Blok @php yang membangun $breadcrumbs TIDAK pernah ditutup — tidak ada
 | @endphp sama sekali di berkasnya. Yang tersisa cuma galat yang menunjuk
 | komponen breadcrumb, bukan blok yang lupa ditutup, dan tidak satu pun uji
 | pernah membuka halaman ini.
 |
 | Dibiarkan sejak 19 Sep 2025.
 */
test('halaman tambah pelanggan terbuka, bukan 500', function () {
    $peran = \App\Models\Role::create(['name' => 'uji-cust-'.\Illuminate\Support\Str::random(6), 'description' => 'uji']);

    foreach (['view_customer', 'create_customer'] as $nama) {
        $izin = \App\Models\Permission::firstOrCreate(
            ['name' => $nama],
            ['display_name' => $nama, 'group' => 'uji', 'description' => 'uji']
        );
        $peran->permissions()->attach($izin->id);
    }

    $pengguna = \App\Models\User::factory()->create(['role_id' => $peran->id, 'status' => 'active']);

    // Tanpa rincian kepegawaian, admin dialihkan sebelum halamannya sempat
    // digambar — dan ujinya akan lulus/gagal karena alasan yang salah.
    \App\Models\EmployeeDetail::create([
        'user_id' => $pengguna->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    $this->actingAs($pengguna->fresh())
        ->get(route('admin.customer.create'))
        ->assertOk()
        ->assertSee('Tambah Data Pelanggan');
});

test('pelanggan kembar yang sudah terlanjur ada tetap bisa disunting', function () {
    $this->actingAs(nolDelapanAdmin());

    /*
     | Dua baris bernomor sama sudah ada di data — itulah yang baru saja
     | dicegah terjadi lagi. Aturan barunya TIDAK boleh mengunci keduanya:
     | kalau tiap penyuntingan ditolak karena "nomor sudah dipakai", yang
     | tertinggal justru data kembar yang tidak bisa dibereskan siapa pun.
     |
     | Jadi yang diperiksa hanya nomor yang BERUBAH.
     */
    $a = nolDelapanPelanggan('+6281500000041');
    $b = Customer::create([
        'nama' => 'Kembaran', 'no_hp' => '+6281500000041',
        'email' => 'kembar@contoh.test', 'point' => 0, 'point_balance' => 0,
        'points_year' => (int) now()->year, 'status_member' => 'inactive',
    ]);

    Livewire::test(\App\Livewire\Pages\Admin\Customer\CustomerForm::class, ['customer' => $b])
        ->set('name', 'Kembaran Diperbaiki')
        ->set('phone', $b->no_hp)
        ->call('save')
        ->assertHasNoErrors('phone');

    expect($b->fresh()->nama)->toBe('Kembaran Diperbaiki');

    // Tetapi MEMINDAHKAN nomornya ke nomor milik orang lain tetap ditolak.
    $lain = nolDelapanPelanggan('+6281500000042');

    Livewire::test(\App\Livewire\Pages\Admin\Customer\CustomerForm::class, ['customer' => $a])
        ->set('name', $a->nama)
        ->set('phone', $lain->no_hp)
        ->call('save')
        ->assertHasErrors('phone');
});
