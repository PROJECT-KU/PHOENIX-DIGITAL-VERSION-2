<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\RiwayatPoin;
use Illuminate\Support\Carbon;

/**
 * Riwayat poin pelanggan.
 *
 * Sebelum ini poin cuma SALDO — satu angka di customers.point yang ditimpa
 * tiap kali berubah. Akibatnya pertanyaan "poin saya kok berkurang" tidak
 * pernah bisa dijawab, dan saat ada pesanan yang potongannya tidak bisa
 * dijelaskan (INV-20261202-0001, Rp 16.000 tanpa promo) tidak ada satu pun
 * catatan yang bisa memastikan apakah itu poin atau bukan.
 *
 * Yang dijaga: pencatatannya hidup di MODEL, bukan di layar. Poin berubah
 * lewat beberapa jalur — checkout publik, pesanan buatan admin, kedaluwarsa
 * tahunan — dan mencatatnya di tiap layar berarti satu jalur baru yang lupa
 * mencatat membuat riwayatnya bolong tanpa galat apa pun.
 */
function pelangganPoin(int $poin = 0, ?int $tahun = null): Customer
{
    return Customer::create([
        'nama' => 'Pelanggan Uji',
        'no_hp' => '0812'.random_int(10000000, 99999999),
        'email' => 'uji'.random_int(1000, 9999).'@contoh.test',
        'point' => $poin,
        'point_balance' => 0,
        'points_year' => $tahun ?? (int) now()->year,
        'status_member' => 'active',
    ]);
}

test('menukar poin tercatat sebagai baris keluar beserta nilainya', function () {
    $c = pelangganPoin(40);

    // Rp 16.000 pada tarif Rp 500/poin = 32 poin.
    $c->usePoints(16000);

    $r = RiwayatPoin::where('customer_id', $c->id)->firstOrFail();

    expect($r->jenis)->toBe('keluar');
    expect($r->jumlah)->toBe(32);
    expect($r->nilai_rupiah)->toBe(16000);
    expect($r->saldo_sesudah)->toBe(8);
    expect($c->fresh()->point)->toBe(8);
});

test('baris riwayat menyebut pesanannya bila nomornya dikirim', function () {
    $c = pelangganPoin(40);

    $o = Order::create([
        'order_number' => 'INV-UJI-0001',
        'customer_id' => $c->id,
        'subtotal' => 450000,
        'total' => 434516,
        'status' => 'pending',
    ]);

    $c->usePoints(16000, $o->id);

    // Tanpa tautan ini pelanggan melihat "poin berkurang 32" tanpa keterangan
    // dipakai untuk apa — persis pertanyaan yang ingin dijawab riwayat ini.
    expect(RiwayatPoin::where('customer_id', $c->id)->first()->order_id)->toBe($o->id);
});

test('poin nol tidak membuat baris riwayat kosong', function () {
    $c = pelangganPoin(0);

    $c->usePoints(16000);

    // Baris bernilai 0 hanya menambah keramaian tanpa menerangkan apa pun.
    expect(RiwayatPoin::where('customer_id', $c->id)->count())->toBe(0);
});

test('poin yang hangus di pergantian tahun ikut tercatat', function () {
    Carbon::setTestNow('2027-01-05');

    // Poin milik tahun lalu.
    $c = pelangganPoin(25, 2026);

    $c->applyYearlyExpiry();

    $r = RiwayatPoin::where('customer_id', $c->id)->where('jenis', 'hangus')->firstOrFail();

    // Inilah penurunan saldo yang paling sering ditanyakan pelanggan, dan
    // satu-satunya yang bukan akibat tindakan mereka sendiri.
    expect($r->jumlah)->toBe(25);
    expect($r->saldo_sesudah)->toBe(0);
    expect($c->fresh()->point)->toBe(0);

    Carbon::setTestNow();
});

test('tahun yang sama tidak menghanguskan apa pun', function () {
    Carbon::setTestNow('2026-12-02');

    $c = pelangganPoin(25, 2026);
    $c->applyYearlyExpiry();

    expect(RiwayatPoin::where('customer_id', $c->id)->count())->toBe(0);
    expect($c->fresh()->point)->toBe(25);

    Carbon::setTestNow();
});

test('nilai rupiah disimpan, bukan dihitung ulang dari tarif sekarang', function () {
    $c = pelangganPoin(10);
    $c->usePoints(5000);

    $r = RiwayatPoin::where('customer_id', $c->id)->firstOrFail();

    /*
     | Tarif poin bisa berubah sewaktu-waktu. Riwayat yang menghitung ulang
     | akan menulis ulang masa lalu: transaksi tahun lalu mendadak bernilai
     | lain. Kolomnya diisi saat itu juga, bukan diturunkan dari jumlah × tarif
     | saat dibaca.
     */
    expect(\Schema::hasColumn('tbl_riwayat_poin', 'nilai_rupiah'))->toBeTrue();
    expect($r->nilai_rupiah)->toBe(5000);
});

test('detail pesanan menyebutkan jumlah poin, bukan hanya rupiahnya', function () {
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/order/order-detail.blade.php'));

    // "Diskon Poin Rp 16.000" tidak menjawab pertanyaan yang sebenarnya
    // ditanyakan: berapa poin yang terpakai.
    expect(str_contains($isi, 'poin'))->toBeTrue();
    expect(str_contains($isi, 'NILAI_PER_POIN'))->toBeTrue();
});

test('detail pesanan membuka potongan yang tidak bisa dijelaskan', function () {
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/order/order-detail.blade.php'));

    /*
     | 14 pesanan (Sep–Des 2026) punya total_discount terisi dengan promo,
     | poin, dan referral semuanya nol. Selama selisihnya tidak disebut, layar
     | menampilkan "Tanpa Diskon" dan "Setelah Diskon" sekaligus, dan tidak ada
     | yang menyadari keduanya bertentangan.
     */
    expect(str_contains($isi, 'Potongan tanpa rincian'))->toBeTrue();
});
