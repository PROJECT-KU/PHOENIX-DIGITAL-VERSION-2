<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\RiwayatPoin;
use Illuminate\Support\Str;

/**
 * Mengisikan rincian poin pada pesanan lama yang kehilangannya.
 *
 * 24 pesanan (1 Sep – 2 Des 2026, Rp 92.500) menyimpan potongan poin tanpa
 * rinciannya: kolom poin tidak terdaftar di Order::$fillable sehingga
 * Order::create() membuangnya tanpa galat. Yang tersisa cuma selisih di
 * total_discount — dan seluruhnya kelipatan tepat Rp 500, tarif satu poin.
 *
 * Yang dijaga di sini terutama apa yang TIDAK BOLEH ikut berubah. Ini
 * penulisan ke data nyata pelanggan: rupiahnya tidak boleh bergeser,
 * saldo poin siapa pun tidak boleh bergerak, dan baris yang dipulihkan harus
 * bisa dibedakan dari catatan asli selamanya.
 */
function pulihPelanggan(int $poin = 10): Customer
{
    return Customer::create([
        'nama' => 'Pelanggan Pulih',
        'no_hp' => '+62817'.random_int(1000000, 9999999),
        'email' => 'pulih'.random_int(10000, 99999).'@contoh.test',
        'point' => $poin,
        'point_balance' => 0,
        'points_year' => (int) now()->year,
        'status_member' => 'active',
    ]);
}

function pulihPesanan(Customer $c, int $diskon, array $ubah = []): Order
{
    return Order::create(array_merge([
        'id' => Str::uuid(),
        'order_number' => 'INV-PULIH-'.Str::upper(Str::random(6)),
        'customer_id' => $c->id,
        'subtotal' => 450000,
        'total' => 450000 - $diskon + 516,
        'unique_code' => 516,
        'total_discount' => $diskon,
        'promo_discount' => 0,
        'referral_discount' => 0,
        // Inilah bentuk cacatnya: potongan tanpa satu pun komponen.
        'points_discount' => 0,
        'used_points' => false,
        'points_calculated' => true,
        'status' => 'completed',
        'payment_method' => 'qris_dinamis',
    ], $ubah));
}

test('rincian poin terisi di pesanan dan terbit di riwayat', function () {
    $c = pulihPelanggan();
    $o = pulihPesanan($c, 16000);

    $this->artisan('poin:pulihkan-rincian')->assertSuccessful();

    $o->refresh();

    // Rp 16.000 / Rp 500 = 32 poin.
    expect((int) $o->points_discount)->toBe(16000);
    expect((bool) $o->used_points)->toBeTrue();

    $r = RiwayatPoin::where('order_id', $o->id)->firstOrFail();

    expect($r->jenis)->toBe('keluar');
    expect($r->jumlah)->toBe(32);
    expect($r->nilai_rupiah)->toBe(16000);
    expect($r->dipulihkan)->toBeTrue();
});

test('saldo baris pulihan DIKOSONGKAN, bukan ditebak', function () {
    $c = pulihPelanggan(10);
    $o = pulihPesanan($c, 1000);

    $this->artisan('poin:pulihkan-rincian')->assertSuccessful();

    /*
     | Saldo poin pelanggan pada saat transaksi itu tidak tercatat di mana pun
     | dan tidak bisa dihitung mundur — poin juga bertambah dari pesanan lain
     | di sela-selanya. Mengisi angka tebakan justru merusak gunanya:
     | mencocokkan rangkaian. "0" bahkan akan terbaca sebagai poin habis.
     */
    expect(RiwayatPoin::where('order_id', $o->id)->firstOrFail()->saldo_sesudah)->toBeNull();
});

test('tidak ada rupiah yang bergeser', function () {
    $c = pulihPelanggan();
    $o = pulihPesanan($c, 16000);

    $sebelum = $o->only(['subtotal', 'total', 'total_discount', 'unique_code', 'promo_discount', 'referral_discount']);

    $this->artisan('poin:pulihkan-rincian')->assertSuccessful();

    // Pembelinya memang sudah ditagih benar. Yang dipulihkan penjelasannya,
    // bukan uangnya.
    expect($o->fresh()->only(array_keys($sebelum)))->toBe($sebelum);
});

test('saldo poin pelanggan tidak ikut bergerak', function () {
    $c = pulihPelanggan(10);
    pulihPesanan($c, 16000);

    $this->artisan('poin:pulihkan-rincian')->assertSuccessful();

    // Poinnya sudah terpotong dulu saat pesanan dibuat. Memotong lagi sekarang
    // berarti mengambil poin yang sama dua kali.
    expect((int) $c->fresh()->point)->toBe(10);
});

test('updated_at pesanan lama tidak digeser', function () {
    $c = pulihPelanggan();
    $o = pulihPesanan($c, 1000);
    $o->forceFill(['updated_at' => now()->subMonths(2)])->saveQuietly();
    $lama = $o->fresh()->updated_at->toDateTimeString();

    $this->artisan('poin:pulihkan-rincian')->assertSuccessful();

    // Pesanan ini tidak benar-benar berubah hari ini. Menggeser updated_at
    // membuat pesanan lama melompat ke atas pada daftar yang diurutkan
    // menurut kolom itu.
    expect($o->fresh()->updated_at->toDateTimeString())->toBe($lama);
});

test('potongan yang bukan kelipatan tarif poin TIDAK ditebak', function () {
    $c = pulihPelanggan();
    $o = pulihPesanan($c, 16321);

    $this->artisan('poin:pulihkan-rincian')->assertSuccessful();

    /*
     | Kelipatan Rp 500 adalah satu-satunya bukti bahwa potongan ini memang
     | poin. Selisih yang tidak bulat hampir pasti berasal dari hal lain, dan
     | menebaknya akan menulis catatan yang salah — lebih buruk daripada
     | kolom kosong.
     */
    expect((int) $o->fresh()->points_discount)->toBe(0);
    expect(RiwayatPoin::where('order_id', $o->id)->count())->toBe(0);
});

test('mode kering tidak menulis apa pun', function () {
    $c = pulihPelanggan();
    $o = pulihPesanan($c, 16000);

    $this->artisan('poin:pulihkan-rincian --kering')->assertSuccessful();

    expect((int) $o->fresh()->points_discount)->toBe(0);
    expect(RiwayatPoin::count())->toBe(0);
});

test('dijalankan dua kali tidak menggandakan riwayat', function () {
    $c = pulihPelanggan();
    $o = pulihPesanan($c, 16000);

    $this->artisan('poin:pulihkan-rincian')->assertSuccessful();
    $this->artisan('poin:pulihkan-rincian')->assertSuccessful();

    expect(RiwayatPoin::where('order_id', $o->id)->count())->toBe(1);
});

test('pesanan yang rinciannya sudah benar tidak disentuh', function () {
    $c = pulihPelanggan();
    $o = pulihPesanan($c, 16000, ['points_discount' => 16000, 'used_points' => true]);

    $this->artisan('poin:pulihkan-rincian')->assertSuccessful();

    expect(RiwayatPoin::where('order_id', $o->id)->count())->toBe(0);
    expect((int) $o->fresh()->points_discount)->toBe(16000);
});

test('layar pelanggan menandai baris pulihan dan tidak mencetak saldo nol', function () {
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/customer/customer-edit.blade.php'));

    expect(str_contains($isi, 'dipulihkan'))->toBeTrue();
    // Tanpa ini, saldo kosong tercetak sebagai "0" dan terbaca sebagai poin habis.
    expect(str_contains($isi, 'is_null($r->saldo_sesudah)'))->toBeTrue();
});

test('layar pesanan menyebut rinciannya pulihan, bukan catatan asli', function () {
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/order/order-detail.blade.php'));

    /*
     | Penandanya "±" di depan jumlah poin, BUKAN kalimat keterangan.
     | Kalimat sepanjang itu melebarkan kolom kiri sampai nominalnya terdorong
     | turun dan pecah dua baris — padahal baris ini dibaca orang untuk
     | angkanya. Asal-usul pulihan tetap terlihat di Riwayat Poin pada data
     | pelanggan.
     */
    expect(str_contains($isi, "\$poinRow && ! \$poinRow->dipulihkan ? '' : '± '"))->toBeTrue();
    expect(str_contains($isi, 'Rincian dipulihkan —'))->toBeFalse();
});

test('layar pelanggan benar-benar merender baris pulihan', function () {
    $peran = \App\Models\Role::create(['name' => 'uji-pulih-'.Str::random(6), 'description' => 'uji']);
    $izin = \App\Models\Permission::firstOrCreate(
        ['name' => 'view_customer'],
        ['display_name' => 'view_customer', 'group' => 'uji', 'description' => 'uji']
    );
    $peran->permissions()->attach($izin->id);
    $this->actingAs(\App\Models\User::factory()->create(['role_id' => $peran->id, 'status' => 'active']));

    $c = pulihPelanggan();
    $o = pulihPesanan($c, 16000);

    $this->artisan('poin:pulihkan-rincian')->assertSuccessful();

    /*
     | Memeriksa isi berkas blade saja tidak cukup: saldo yang KOSONG baru
     | benar-benar teruji saat dirender. Baris pulihan adalah satu-satunya
     | baris dengan saldo null, dan sebelum layarnya ditangani, null itu
     | tercetak sebagai string kosong di kolom yang semestinya berisi angka.
     */
    \Livewire\Livewire::test(\App\Livewire\Pages\Admin\Customer\CustomerEdit::class, ['customer' => $c])
        ->assertSee('dipulihkan')
        ->assertSee('32')
        ->assertSee($o->order_number);
});
