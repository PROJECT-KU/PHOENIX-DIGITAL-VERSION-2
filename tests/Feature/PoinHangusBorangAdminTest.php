<?php

use App\Livewire\Pages\Admin\Order\OrderForm;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Support\HargaPaket;
use Livewire\Livewire;

/**
 * Poin yang sudah hangus tidak boleh lagi jadi potongan di borang admin.
 *
 * Poin Phoenix hangus tiap pergantian tahun. Penolannya dikerjakan perintah
 * terjadwal — dan di Phoenix penjadwalnya MATI (hosting mematikan proc_open),
 * jadi satu-satunya yang benar-benar menolkan adalah applyYearlyExpiry():
 * penjaga malas yang dipanggil di tiap titik baca/pakai poin.
 *
 * Checkout publik memanggilnya. Borang pesanan admin tidak — tidak saat
 * menampilkan nilai poinnya, tidak saat memotongnya. Jadi sesudah 1 Januari
 * admin masih melihat "poin Rp 20.000 bisa dipakai" untuk poin tahun lalu
 * yang semestinya sudah nol, lalu memberikannya sebagai diskon.
 *
 * Yang kedua lebih mahal daripada kelihatannya: pesanan DIBUAT dengan
 * total yang sudah dipotong, sementara pemotongan poinnya dilewati karena
 * syaratnya tidak terpenuhi. Diskonnya nyata, poinnya tidak pernah keluar —
 * toko menanggung selisihnya tanpa satu pun baris yang menyebutkannya.
 */
beforeEach(function () {
    HargaPaket::lupakan();
});

function poinHangusProduk(): Product
{
    return Product::create(['nama_akun' => 'Akun Uji Poin', 'harga_perbulan' => 50000]);
}

function poinHangusAdmin(): \App\Models\User
{
    $peran = \App\Models\Role::create([
        'name' => 'uji-poin-'.\Illuminate\Support\Str::random(6),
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

function poinHangusPelanggan(int $poin, ?int $tahun): Customer
{
    return Customer::create([
        'nama' => 'Pelanggan Poin',
        'no_hp' => '+6281500000'.random_int(100, 999),
        'email' => 'poin'.random_int(1000, 9999).'@contoh.test',
        'point' => $poin,
        'point_balance' => 0,
        'points_year' => $tahun,
        'status_member' => 'active',
    ]);
}

test('poin tahun lalu tidak ditawarkan di borang admin', function () {
    $this->actingAs(poinHangusAdmin());

    $pelanggan = poinHangusPelanggan(40, (int) now()->year - 1);

    $borang = Livewire::test(OrderForm::class)
        ->set('no_hp', $pelanggan->no_hp)
        ->call('searchCustomer');

    // Dulu: 40 poin × Rp 500 = Rp 20.000 ditawarkan sebagai potongan.
    $borang->assertSet('customerFound', true);
    expect((int) $borang->get('pointsValue'))->toBe(0);

    // Dan penolannya benar-benar tercatat, bukan cuma disembunyikan di layar.
    expect((int) $pelanggan->fresh()->point)->toBe(0);
    expect((int) $pelanggan->fresh()->points_year)->toBe((int) now()->year);
});

test('poin tahun berjalan tetap bisa dipakai admin', function () {
    $this->actingAs(poinHangusAdmin());

    $p = poinHangusProduk();
    $pelanggan = poinHangusPelanggan(40, (int) now()->year);

    $borang = Livewire::test(OrderForm::class)
        ->set('no_hp', $pelanggan->no_hp)
        ->call('searchCustomer');

    expect((int) $borang->get('pointsValue'))->toBe(20000);

    $borang->set('items.0.product_id', $p->id)
        ->set('items.0.duration_value', 1)
        ->set('usePoints', true)
        ->set('payment_method', 'qris_dinamis')
        ->call('save');

    $order = Order::latest('created_at')->firstOrFail();

    expect((int) $order->points_discount)->toBe(20000);
    expect((int) $pelanggan->fresh()->point)->toBe(0);
});

test('poin yang hangus di tengah jalan membatalkan potongannya, bukan menggratiskannya', function () {
    $this->actingAs(poinHangusAdmin());

    $p = poinHangusProduk();
    $pelanggan = poinHangusPelanggan(40, (int) now()->year);

    $borang = Livewire::test(OrderForm::class)
        ->set('no_hp', $pelanggan->no_hp)
        ->call('searchCustomer')
        ->set('items.0.product_id', $p->id)
        ->set('items.0.duration_value', 1)
        ->set('usePoints', true)
        ->set('payment_method', 'qris_dinamis');

    expect((int) $borang->get('pointsDiscount'))->toBe(20000);

    /*
     | Tahunnya berganti setelah borangnya terbuka — persis keadaan yang
     | terjadi pada admin yang meninggalkan tab semalaman di akhir Desember.
     */
    $pelanggan->forceFill(['points_year' => (int) now()->year - 1])->save();

    $borang->call('save');

    // Pesanan TIDAK dibuat dengan diskon yang poinnya tidak pernah keluar.
    expect(Order::count())->toBe(0);

    // Admin diberi tahu, dan totalnya sudah dihitung ulang tanpa poin.
    $borang->assertDispatched('swal-error');
    $borang->assertSet('usePoints', false);
    expect((int) $borang->get('pointsDiscount'))->toBe(0);
});
