<?php

use App\Livewire\Pages\Admin\BotTurnitin\SetelanFilterTurnitinPage;
use App\Livewire\Pages\Public\ShopPage\JasaCekPage;
use App\Models\Customer;
use App\Models\EmployeeDetail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\SetelanFilterTurnitin as Setelan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Saringan Turnitin ditentukan admin, sekali, untuk semua pengecekan baru.
 *
 * Yang dijaga di sini bukan tampilannya, melainkan dua janji yang kalau
 * dilanggar TIDAK menimbulkan galat apa pun — hanya hasil Turnitin yang
 * saringannya bukan seperti yang ditetapkan:
 *
 *   1. Saringan yang dimatikan admin tidak pernah tersimpan ke order_uploads,
 *      walau kotaknya dipaksa muncul dan dicentang dari peramban. Kotak
 *      bibliografi & kutipan memakai wire:model biasa (tanpa .live), jadi
 *      TIDAK ada hook updated* yang menangkapnya — satu-satunya penjaga
 *      adalah pakaiSaringan() saat menyimpan.
 *   2. Bawaannya sama dengan perilaku sebelum fitur ini ada. Setelan baru yang
 *      diam-diam mengubah hasil setiap pelanggan yang tidak menyentuh panelnya
 *      adalah perubahan yang tidak pernah diminta siapa pun.
 */
beforeEach(function () {
    Storage::fake('local');
    Setting::query()->where('key', Setelan::KUNCI)->delete();
});

/** Admin yang berhak mengatur saringan. */
function adminSaringan(array $izin = ['view_pemesanantoko', 'edit_pemesanantoko']): User
{
    $role = Role::create(['name' => 'uji-saringan-'.uniqid(), 'description' => 'Peran uji saringan']);

    foreach ($izin as $nama) {
        $role->permissions()->attach(Permission::firstOrCreate(
            ['name' => $nama],
            ['display_name' => $nama, 'group' => 'pemesanan', 'description' => 'uji']
        )->id);
    }

    $user = User::factory()->create(['role_id' => $role->id]);

    // EnsureProfileComplete melempar karyawan berprofil kosong ke halaman
    // profil — 302, bukan 403. Tanpa ini, uji hak akses di bawah akan "merah
    // karena alasan yang salah": halaman memang tidak terbuka, tetapi bukan
    // karena izinnya kurang.
    EmployeeDetail::create([
        'user_id' => $user->id,
        'jabatan' => 'Admin Uji',
        'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01',
        'phone' => '081234567890',
        'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

/** Pesanan jasa plagiasi yang sudah lunas, berikut token halaman /cek. */
function pesananSaringan(): Order
{
    $order = Order::create([
        'id' => Str::uuid(),
        'order_number' => 'INV-SRG-'.Str::upper(Str::random(6)),
        'customer_id' => Customer::create([
            'nama' => 'Budi Santoso',
            'no_hp' => '0812'.random_int(10000000, 99999999),
            'email' => 'saringan'.uniqid().'@contoh.test',
        ])->id,
        'subtotal' => 15000,
        'total' => 15000,
        'unique_code' => 0,
        'status' => 'paid',
        'payment_method' => 'qris_dinamis',
        'expired_at' => now()->addDay(),
        'share_token' => Str::upper(Str::random(10)),
    ]);

    OrderItem::create([
        'id' => Str::uuid(),
        'order_id' => $order->id,
        'product_id' => Product::create([
            'nama_akun' => 'Cek Plagiasi Turnitin', 'butuh_file' => true, 'pakai_exclude' => true,
        ])->id,
        'product_name' => 'Cek Plagiasi Turnitin',
        'duration_type' => 'bulan',
        'duration_value' => 1,
        'price' => 15000,
        'quantity' => 1,
        'subtotal' => 15000,
    ]);

    return $order->fresh('items');
}

function halamanCekSaringan(Order $order)
{
    return Livewire\Livewire::test(JasaCekPage::class, ['token' => $order->share_token]);
}

it('tanpa setelan apa pun, saringan sama dengan perilaku sebelum fitur ini ada', function () {
    // Bibliografi & kutipan tercentang, source & matches ditawarkan tapi
    // kosong — persis angka yang dulu ditulis keras di JasaCekPage.
    expect(Setelan::filter())->toBe([
        'bibliografi' => Setelan::NYALA,
        'kutipan' => Setelan::NYALA,
        'sumber_kecil' => Setelan::PILIHAN,
        'kecocokan_kecil' => Setelan::PILIHAN,
    ]);

    expect(Setelan::semua()['ambang'])->toBe([
        'sumber_nilai' => 5,
        'sumber_satuan' => 'persen',
        'kecocokan_nilai' => 10,
    ]);
});

it('nilai tersimpan yang tidak dikenal jatuh ke bawaannya, bukan ke mati', function () {
    // Kalau nilai asing diartikan "mati", setelan lama atau JSON yang rusak
    // akan MENGHILANGKAN saringan dari semua pengecekan tanpa satu pun tanda.
    Setting::set(Setelan::KUNCI, json_encode([
        'filter' => ['bibliografi' => 'entah', 'kutipan' => Setelan::MATI],
        'ambang' => ['sumber_nilai' => 0, 'sumber_satuan' => 'inci', 'kecocokan_nilai' => 99999],
    ]));

    expect(Setelan::keadaan('bibliografi'))->toBe(Setelan::NYALA)
        ->and(Setelan::keadaan('kutipan'))->toBe(Setelan::MATI)
        // Kode yang sama sekali tidak ada di tersimpan tetap memakai bawaan.
        ->and(Setelan::keadaan('sumber_kecil'))->toBe(Setelan::PILIHAN);

    // Angka di luar batas dan satuan asing dipulangkan ke bawaan. Ambang 0%
    // adalah saringan yang praktis tidak menyaring apa pun.
    expect(Setelan::semua()['ambang'])->toBe([
        'sumber_nilai' => 5,
        'sumber_satuan' => 'persen',
        'kecocokan_nilai' => 10,
    ]);
});

it('admin menyimpan setelan, dan angka ambangnya ikut terpakai di halaman pelanggan', function () {
    Livewire\Livewire::actingAs(adminSaringan())->test(SetelanFilterTurnitinPage::class)
        ->call('pilih', 'bibliografi', Setelan::NYALA)
        ->call('pilih', 'kutipan', Setelan::MATI)
        ->call('pilih', 'sumber_kecil', Setelan::NYALA)
        ->call('pilih', 'kecocokan_kecil', Setelan::MATI)
        ->set('sumberNilai', 8)
        ->set('sumberSatuan', 'persen')
        ->set('kecocokanNilai', 15)
        ->call('simpan')
        ->assertHasNoErrors()
        ->assertDispatched('swal-success');

    expect(Setelan::keadaan('kutipan'))->toBe(Setelan::MATI)
        ->and(Setelan::keadaan('sumber_kecil'))->toBe(Setelan::NYALA);

    // Saringan NYALA tercentang sejak halaman dibuka, dan angkanya terisi
    // sendiri — kalau tidak, validasi langsung menolak dengan isian kosong.
    halamanCekSaringan(pesananSaringan())
        ->assertSet('exclude_bibliografi', true)
        ->assertSet('exclude_kutipan', false)
        ->assertSet('exclude_sumber_kecil', true)
        ->assertSet('ambang_nilai', 8)
        ->assertSet('exclude_kecocokan_kecil', false);
});

it('keadaan dan kode saringan asing dari peramban tidak pernah tersimpan', function () {
    $halaman = Livewire\Livewire::actingAs(adminSaringan())->test(SetelanFilterTurnitinPage::class)
        ->call('pilih', 'bibliografi', 'nyala-sekali')   // keadaan tidak dikenal
        ->call('pilih', 'exclude_apa_saja', Setelan::MATI); // kode tidak dikenal

    $halaman->assertSet('filter.bibliografi', Setelan::NYALA);

    $halaman->call('simpan')->assertHasNoErrors();

    expect(array_keys(Setelan::filter()))->toBe(array_keys(Setelan::FILTER));
});

it('admin tanpa izin ubah pesanan toko tidak bisa membuka setelan', function () {
    $this->actingAs(adminSaringan(['view_pemesanantoko']))
        ->get(route('admin.bot-turnitin.saringan'))
        ->assertForbidden();
});

it('saringan yang dimatikan admin HILANG dari halaman pelanggan', function () {
    Setelan::simpan([
        'bibliografi' => Setelan::NYALA,
        'kutipan' => Setelan::MATI,
        'sumber_kecil' => Setelan::MATI,
        'kecocokan_kecil' => Setelan::PILIHAN,
    ]);

    $html = halamanCekSaringan(pesananSaringan())
        ->set('dokumen', UploadedFile::fake()->create('bab3.pdf', 20, 'application/pdf'))
        ->html();

    expect($html)->toContain('Exclude Daftar Pustaka')
        ->toContain('Exclude Matches')
        // Hilang sama sekali, bukan sekadar nonaktif: kotak abu-abu yang tak
        // bisa ditekan membuat pelanggan mencari cara menyalakannya.
        ->not->toContain('Exclude Kutipan')
        ->not->toContain('Exclude Source');
});

it('saringan mati tidak tersimpan ke unggahan walau dicentang dari peramban', function () {
    Setelan::simpan([
        'bibliografi' => Setelan::MATI,
        'kutipan' => Setelan::MATI,
        'sumber_kecil' => Setelan::MATI,
        'kecocokan_kecil' => Setelan::NYALA,
    ], ['kecocokan_nilai' => 12]);

    $order = pesananSaringan();

    halamanCekSaringan($order)
        ->set('dokumen', UploadedFile::fake()->create('bab3.pdf', 20, 'application/pdf'))
        // Bibliografi & kutipan memakai wire:model TANPA .live, jadi tidak ada
        // hook updated* yang menangkap pemaksaan ini. Penjaganya hanya ada di
        // jalur penyimpanan.
        ->set('exclude_bibliografi', true)
        ->set('exclude_kutipan', true)
        ->set('exclude_sumber_kecil', true)
        ->set('ambang_nilai', 3)
        ->call('uploadDokumen')
        ->assertHasNoErrors();

    $up = $order->uploads()->firstOrFail();

    expect($up->exclude_bibliografi)->toBeFalse()
        ->and($up->exclude_kutipan)->toBeFalse()
        ->and($up->exclude_sumber_kecil)->toBeFalse()
        // Ambangnya tidak boleh ikut tersimpan: saringannya sendiri tidak dipakai.
        ->and($up->ambang_nilai)->toBeNull()
        // Yang diizinkan admin tetap jalan seperti biasa.
        ->and($up->exclude_kecocokan_kecil)->toBeTrue()
        ->and($up->ambang_kecocokan_kecil)->toBe(12);
});

it('kalau semua saringan dimatikan, panelnya tidak ditawarkan sama sekali', function () {
    Setelan::simpan(array_fill_keys(array_keys(Setelan::FILTER), Setelan::MATI));

    expect(Setelan::adaYangBoleh())->toBeFalse();

    $html = halamanCekSaringan(pesananSaringan())
        ->set('dokumen', UploadedFile::fake()->create('bab3.pdf', 20, 'application/pdf'))
        ->html();

    // Panel kosong berjudul "Kecualikan dari perhitungan kemiripan" lebih
    // membingungkan daripada tidak ada panel.
    expect($html)->not->toContain('Kecualikan dari perhitungan kemiripan');
});

it('mengubah setelan tidak menyentuh pengecekan yang sudah tersimpan', function () {
    // Permintaannya jelas: "kalau hasilnya sudah ada tidak perlu cek ulang,
    // untuk pengecekan baru saja". Yang menjamin itu: BotTurnitin::filter()
    // membaca baris unggahannya, bukan setelan ini.
    $order = pesananSaringan();

    halamanCekSaringan($order)
        ->set('dokumen', UploadedFile::fake()->create('bab3.pdf', 20, 'application/pdf'))
        ->call('uploadDokumen')
        ->assertHasNoErrors();

    $up = $order->uploads()->firstOrFail();
    expect($up->exclude_bibliografi)->toBeTrue();

    Setelan::simpan(array_fill_keys(array_keys(Setelan::FILTER), Setelan::MATI));

    expect($up->fresh()->exclude_bibliografi)->toBeTrue()
        ->and(\App\Support\BotTurnitin::filter($up->fresh())['excl_biblio'])->toBeTrue();
});
