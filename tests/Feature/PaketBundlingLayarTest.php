<?php

use App\Livewire\Pages\Admin\ProductBundlings\ProductBundlingsForm;
use App\Livewire\Pages\Admin\ProductBundlings\ProductBundlingsList;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductBundlings;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

/*
 | Layar Paket Bundling: daftar, tambah, dan ubah.
 |
 | Dua hal yang dijaga di sini, dan keduanya pernah benar-benar terjadi.
 |
 | 1. GAMBAR YANG TIDAK TERSIMPAN TANPA SATU PUN PESAN.
 |    Unggahan Livewire berjalan di latar. Admin yang menekan Simpan sebelum
 |    berkas beberapa MB selesai terkirim membuat save() berjalan dengan
 |    $gambar masih kosong — dan cabang "kalau kosong, pakai gambar lama"
 |    menyimpan paket itu dengan banner LAMA sambil memunculkan pesan
 |    "berhasil disimpan". Terbukti di produksi 29 Nov 2026: Paket Research Duo
 |    tercatat diperbarui 19:07 sementara berkas gambar terakhir yang pernah
 |    ditulis bertanggal 18 Agt. Penjaganya ada di tampilan — tombol Simpan
 |    ikut mati selama gambar diunggah — jadi uji di sini menjaga markah itu
 |    tetap ada.
 |
 | 2. LAYAR INI MEMAKAI BAHASA RUPA dsb-*, sama dengan Pesanan Toko dan Banner.
 |    Tiap layar yang membuat dialek gayanya sendiri menambah satu halaman lagi
 |    yang harus dinilai ulang dari nol.
 |
 | Penolong diawali "pbl" (Paket Bundling Layar): Pest menaruh fungsi penolong
 | di ruang nama GLOBAL, dan nama polos bertabrakan dengan berkas uji lain —
 | fatal error yang hanya muncul saat seluruh rangkaian dijalankan.
 */

function pblAdmin(array $izin = ['view_bundlings', 'create_bundlings', 'edit_bundlings', 'delete_bundlings']): User
{
    $peran = Role::create(['name' => 'uji-pbl-'.Str::random(5), 'description' => 'uji']);

    foreach ($izin as $nama) {
        $p = Permission::firstOrCreate(['name' => $nama], ['display_name' => $nama, 'group' => 'uji', 'description' => 'uji']);
        $peran->permissions()->attach($p->id);
    }

    return User::factory()->create(['role_id' => $peran->id, 'status' => 'active']);
}

function pblPaket(array $ubah = []): ProductBundlings
{
    $produk = Product::create(['nama_akun' => 'Produk '.Str::random(5), 'harga_perbulan' => 20000]);

    return ProductBundlings::create(array_merge([
        'nama_paket' => 'Paket '.Str::random(5),
        'harga_awal' => 'Rp 100.000',
        'harga_bundling' => 'Rp 80.000',
        'status' => 'active',
        'product_1' => $produk->id,
        'gambar' => 'lama.webp',
        'durations' => ['product_1' => ['value' => 1, 'type' => 'bulan']],
    ], $ubah));
}

function pblSumberForm(): string
{
    return file_get_contents(resource_path('views/livewire/pages/admin/ProductBundlings/ProductBundlings-form.blade.php'));
}

/*
 |--------------------------------------------------------------------------
 | Gambar
 |--------------------------------------------------------------------------
 */

test('tombol simpan ikut mati selama gambar diunggah', function () {
    /*
     | Inilah penjaga sebenarnya terhadap "gambar tidak tersimpan". Selama
     | unggahan berjalan, formulir tidak boleh bisa dikirim sama sekali —
     | bukan sekadar diberi tulisan "sedang mengunggah" yang boleh diabaikan.
     |
     | wire:target WAJIB menyebut 'gambar'; menyebut 'save' saja hanya membuat
     | tombol mati SESUDAH dikirim, yaitu sesudah kerusakannya terjadi.
     */
    $sumber = pblSumberForm();

    expect(str_contains($sumber, 'wire:loading.attr="disabled" wire:target="save,gambar"'))
        ->toBeTrue('Tombol Simpan tidak mati selama gambar diunggah — admin bisa menyimpan sebelum berkasnya sampai.');
});

test('keadaan sedang mengunggah terlihat, bukan diam saja', function () {
    $sumber = pblSumberForm();

    expect(str_contains($sumber, 'wire:loading.flex wire:target="gambar"'))
        ->toBeTrue('Tidak ada penanda "sedang mengunggah"; unggahan beberapa MB tampak seperti tidak terjadi apa-apa.');
});

test('kegagalan unggah dimunculkan ke admin', function () {
    /*
     | Livewire memunculkan livewire-upload-error lalu diam. Tanpa penangan,
     | unggahan yang diputus di tengah jalan (mis. firewall hosting menolak
     | permintaannya sebelum PHP jalan, sehingga tak ada jejak di log sama
     | sekali) tampak persis seperti tidak terjadi apa-apa.
     */
    expect(str_contains(pblSumberForm(), 'livewire-upload-error'))
        ->toBeTrue('Kegagalan unggah tidak pernah diberitahukan ke admin.');
});

test('nama berkas dibersihkan sebelum diunggah', function () {
    /*
     | Firewall Hostinger memutus unggahan multipart yang NAMA berkasnya
     | memuat apostrof dengan HTTP 403 — sebelum Laravel jalan. Pembersihnya
     | sudah ada di layout admin; layar ini dulu tidak memanggilnya.
     */
    expect(str_contains(pblSumberForm(), 'amankanNamaBerkas'))
        ->toBeTrue('Nama berkas tidak dibersihkan; unggahan bernama apostrof akan ditolak 403 tanpa pesan.');
});

test('ubah dengan gambar baru menyimpan berkas baru dan membuang yang lama', function () {
    Storage::fake('public');
    Storage::disk('public')->put('img/ProductBundlings/lama.webp', 'isi lama');

    $paket = pblPaket();

    Livewire::test(ProductBundlingsForm::class, ['product_bundlings' => $paket])
        ->set('gambar', UploadedFile::fake()->image('banner.png', 800, 600))
        ->call('save')
        ->assertHasNoErrors();

    $baru = $paket->fresh()->gambar;

    expect($baru)->not->toBe('lama.webp');
    expect(Storage::disk('public')->exists('img/ProductBundlings/'.$baru))->toBeTrue();
    expect(Storage::disk('public')->exists('img/ProductBundlings/lama.webp'))
        ->toBeFalse('Berkas lama ditinggalkan; cakram hosting penuh sendiri lama-lama.');
});

test('ubah tanpa gambar baru mempertahankan gambar lama', function () {
    /*
     | Sisi sebaliknya, dan sama pentingnya: admin yang hanya membetulkan harga
     | tidak boleh kehilangan bannernya.
     */
    Storage::fake('public');

    $paket = pblPaket();

    Livewire::test(ProductBundlingsForm::class, ['product_bundlings' => $paket])
        ->set('harga_bundling', '75.000')
        ->call('save')
        ->assertHasNoErrors();

    expect($paket->fresh()->gambar)->toBe('lama.webp');
    expect($paket->fresh()->harga_bundling)->toBe('Rp 75.000');
});

/*
 |--------------------------------------------------------------------------
 | Daftar
 |--------------------------------------------------------------------------
 */

test('saringan keadaan menyaring di kueri, bukan sesudah paginasi', function () {
    /*
     | Status "active" saja tidak menjawab "apakah pembeli melihatnya
     | sekarang": paket aktif yang jadwalnya belum mulai atau sudah lewat tetap
     | tidak tampil. Menyaring hasil paginasi membuat halaman kedua berisi
     | lebih sedikit baris daripada halaman pertama, dan angka di kartu tidak
     | pernah cocok dengan isinya.
     */
    $this->actingAs(pblAdmin());

    $tayang = pblPaket(['nama_paket' => 'Paket Tayang']);
    $terjadwal = pblPaket(['nama_paket' => 'Paket Terjadwal', 'mulai_tayang' => now()->addWeek()]);
    $berakhir = pblPaket(['nama_paket' => 'Paket Berakhir', 'selesai_tayang' => now()->subDay()]);
    $mati = pblPaket(['nama_paket' => 'Paket Mati', 'status' => 'non-active']);

    $nama = fn ($t) => $t->viewData('ProductBundlings')->pluck('nama_paket')->all();

    $t = Livewire::test(ProductBundlingsList::class);
    expect($t->viewData('hitung'))->toMatchArray([
        'semua' => 4, 'tayang' => 1, 'terjadwal' => 1, 'berakhir' => 1, 'nonaktif' => 1,
    ]);

    $t->set('keadaan', 'tayang');
    expect($nama($t))->toBe([$tayang->nama_paket]);

    $t->set('keadaan', 'terjadwal');
    expect($nama($t))->toBe([$terjadwal->nama_paket]);

    $t->set('keadaan', 'berakhir');
    expect($nama($t))->toBe([$berakhir->nama_paket]);

    $t->set('keadaan', 'nonaktif');
    expect($nama($t))->toBe([$mati->nama_paket]);
});

test('keadaan dihitung dari jadwal, bukan dari kolom status saja', function () {
    expect(pblPaket()->keadaanTayang())->toBe(['Tayang', 'success']);
    expect(pblPaket(['status' => 'non-active'])->keadaanTayang())->toBe(['Non-Aktif', 'secondary']);
    expect(pblPaket(['mulai_tayang' => now()->addWeek()])->keadaanTayang())->toBe(['Terjadwal', 'info']);
    expect(pblPaket(['selesai_tayang' => now()->subDay()])->keadaanTayang())->toBe(['Berakhir', 'danger']);
});

test('saklar di daftar menghidupkan dan mematikan paket', function () {
    $this->actingAs(pblAdmin());

    $paket = pblPaket();

    Livewire::test(ProductBundlingsList::class)->call('alihStatus', $paket->id);
    expect($paket->fresh()->status)->toBe('non-active');

    Livewire::test(ProductBundlingsList::class)->call('alihStatus', $paket->id);
    expect($paket->fresh()->status)->toBe('active');
});

test('saklar menolak admin yang tidak punya izin ubah', function () {
    /*
     | Tombolnya memang disembunyikan di tampilan, tetapi menyembunyikan tombol
     | bukan penjagaan: metodenya masih bisa dipanggil langsung dari peramban.
     */
    $this->actingAs(pblAdmin(['view_bundlings']));

    $paket = pblPaket();

    Livewire::test(ProductBundlingsList::class)
        ->call('alihStatus', $paket->id)
        ->assertDispatched('delete-error');

    expect($paket->fresh()->status)->toBe('active');
});

test('menghapus paket ikut membuang berkas gambarnya', function () {
    Storage::fake('public');
    Storage::disk('public')->put('img/ProductBundlings/lama.webp', 'isi lama');

    $this->actingAs(pblAdmin());
    $paket = pblPaket();

    Livewire::test(ProductBundlingsList::class)->call('deleteProductBundlings', $paket->id);

    expect(ProductBundlings::find($paket->id))->toBeNull();
    expect(Storage::disk('public')->exists('img/ProductBundlings/lama.webp'))->toBeFalse();
});

/*
 |--------------------------------------------------------------------------
 | Bahasa rupa
 |--------------------------------------------------------------------------
 */

test('ketiga layar memakai bahasa rupa dsb, sama dengan Pesanan Toko', function () {
    /*
     | Patokannya dasbor lemon (partials/dasbor-gaya). Saat user bilang satu
     | layar "belum seperti pemesanan toko", yang diminta kerangka dsb — hero,
     | kartu, tabel, lencana — bukan sekadar seragam dengan layar sebelah.
     */
    $berkas = [
        'ProductBundlings-list.blade.php',
        'ProductBundlings-create.blade.php',
        'ProductBundlings-edit.blade.php',
    ];

    foreach ($berkas as $nama) {
        $isi = file_get_contents(resource_path('views/livewire/pages/admin/ProductBundlings/'.$nama));

        expect(str_contains($isi, "@include('livewire.pages.admin.partials.dasbor-gaya')"))
            ->toBeTrue("{$nama} belum memuat bahasa rupa dsb-*.");
        expect(str_contains($isi, 'dsb-hero'))
            ->toBeTrue("{$nama} belum memakai kepala halaman dsb-hero.");
    }

    expect(str_contains(pblSumberForm(), 'dsb-kartu'))
        ->toBeTrue('Formulir belum memakai kartu dsb-kartu.');
});

test('tidak ada sisa dialek kartu glossy lama di layar ini', function () {
    /*
     | Dialek lama (card-header bg-*-opacity, gradient-text, btn-warning
     | btn-sm) adalah yang membuat layar ini terbaca berbeda dari Pesanan Toko.
     | Dibiarkan sedikit saja, ia menyebar lagi lewat salin-tempel.
     */
    foreach (['ProductBundlings-list', 'ProductBundlings-create', 'ProductBundlings-edit', 'ProductBundlings-form'] as $nama) {
        $isi = file_get_contents(resource_path('views/livewire/pages/admin/ProductBundlings/'.$nama.'.blade.php'));

        foreach (['gradient-text', 'card-header', 'btn btn-primary', 'btn-warning btn-sm'] as $peninggalan) {
            expect(str_contains($isi, $peninggalan))
                ->toBeFalse("{$nama} masih memakai '{$peninggalan}' dari dialek lama.");
        }
    }
});

test('skrip daftar & formulir berada di tumpukan, bukan di luar akar komponen', function () {
    /*
     | Komponen Livewire hanya boleh punya SATU elemen akar. Versi lama daftar
     | menaruh <script> sejajar dengan <div> pembungkusnya — akar kedua yang
     | membuat morph Livewire tidak dapat diandalkan.
     */
    foreach (['ProductBundlings-list', 'ProductBundlings-form'] as $nama) {
        $isi = file_get_contents(resource_path('views/livewire/pages/admin/ProductBundlings/'.$nama.'.blade.php'));

        expect(str_contains($isi, "@push('scripts')"))
            ->toBeTrue("{$nama} tidak menaruh skripnya di @push('scripts').");
        expect(trim($isi))->toEndWith('</div>');
    }
});
