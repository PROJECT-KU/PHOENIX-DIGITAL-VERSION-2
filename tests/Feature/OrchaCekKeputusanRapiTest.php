<?php

/**
 * Blok keputusan di layar "Cek Bukti Pembayaran": tiga lubang yang ditutup.
 *
 * Dikeluhkan pemilik proyek 26 Des 2026 — "perbaiki tampilan ini supaya rapi,
 * menarik dan clean. pastikan tidak ada space kosong" — dan ketiganya LOLOS
 * dari tujuh angka: tangkapan sebelum perbaikan melaporkan BERSIH di
 * 390/768/1280. Wadahnya memang berisi; yang salah perbandingan isi dengan
 * ruangnya, dan itu hanya terlihat oleh mata pada PNG-nya. Karena itu ketiga
 * aturannya dijaga di sini, bukan dititipkan ke alat ukur.
 *
 *   1. Bingkai lipatan ada di RINGKASANNYA, bukan di wadahnya.
 *   2. Pil keputusan dan pemicu pratayang berbagi satu baris.
 *   3. Kaki kartu mengisi lebar: "Kembali" di kiri, tindakannya di kanan.
 */

use App\Livewire\Pages\Admin\Orcha\Pembayaran\OrchaPembayaranCek;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function ckAdmin(): User
{
    $peran = Role::create(['name' => 'uji-ck-'.uniqid(), 'description' => 'Peran uji cek']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $peran->permissions()->attach($izin->id);

    $pengguna = User::factory()->create(['role_id' => $peran->id]);

    EmployeeDetail::create([
        'user_id' => $pengguna->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $pengguna->fresh();
}

/*
 | Datanya dititipkan lewat config, BUKAN lewat Http::fake() kedua.
 |
 | Http::fake() yang dipanggil dua kali dalam satu uji MENAMBAH pola, tidak
 | menggantinya, dan pola '*' yang terdaftar duluan menang. Akibatnya
 | pemanggilan kedua mengira ia melihat jalur gerbang padahal ia menerima
 | jawaban yang sama persis dengan yang pertama — penjaganya lalu membandingkan
 | dua layar yang identik dan lolos tanpa membuktikan apa pun. Sudah terjadi
 | saat penjaga ini ditulis.
 */
function ckLayar(array $ubah = []): string
{
    config()->set('uji.ck', array_merge([
        'id' => 5, 'kode' => 'OT-0309-K7QMXV', 'jenis' => 'dp',
        'jenis_label' => 'Uang Muka (DP)', 'nominal' => 1250000,
        'nominal_formatted' => 'Rp 1.250.000', 'tanggal_transfer' => '2026-12-22',
        'bank_pengirim' => 'BCA', 'atas_nama_pengirim' => 'SMA Negeri 3',
        'bukti' => null, 'bukti_riwayat' => [], 'catatan' => null,
        'status' => 'diterima', 'status_label' => 'Diterima', 'catatan_admin' => null,
        'kanal' => 'transfer', 'kanal_label' => 'Transfer bank',
        'pesanan' => ['kode' => 'OT-0309-K7QMXV', 'nama' => 'Bu Sri',
            'whatsapp' => '081234567890', 'tagihan' => []],
        'dibuat_pada' => '2026-12-22T11:30:00+07:00',
    ], $ubah));

    return Livewire::actingAs(ckAdmin())
        ->test(OrchaPembayaranCek::class, ['pembayaran' => 5])
        ->html();
}

function ckGaya(): string
{
    return file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pembayaran/cek.blade.php'
    ));
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => ['status_pembayaran' => [
                'menunggu' => 'Menunggu Dicek', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak',
            ]]]);
        }

        return Http::response(['data' => config('uji.ck')]);
    });
});

test('bingkai lipatan ada di ringkasannya, bukan di wadahnya', function () {
    /*
     | Cacat terukur di 1280: "Lihat pesan yang akan dikirim" tergambar sebagai
     | kotak berbingkai selebar kartu berisi satu tautan pendek — lubang
     | terbesar di layar ini, sekaligus bingkai kedua tepat di dalam bingkai
     | kartu yang baru digambar 16px di luarnya.
     |
     | Yang dijaga BUKAN sekadar "ada aturannya": wadahnya harus benar-benar
     | melepas bingkai DAN empuknya, kalau tidak lubangnya cuma mengecil.
     */
    $gaya = ckGaya();

    preg_match('/\n        \.ck-lipat \{([^}]*)\}/', $gaya, $wadah);
    preg_match('/\n        \.ck-lipat > summary \{([^}]*)\}/s', $gaya, $ringkas);

    expect($wadah[1] ?? '')->not->toBeEmpty()
        ->toContain('border: 0')
        ->toContain('padding: 0')
        ->toContain('background: transparent');

    // Dan bingkainya pindah, bukan hilang: tanpa ini pemicunya jadi tulisan
    // telanjang yang tidak terbaca sebagai sesuatu yang bisa ditekan.
    expect($ringkas[1] ?? '')->not->toBeEmpty()
        ->toContain('border: 1px solid')
        ->toContain('border-radius: 999px')
        ->toContain('background: #fff');
});

test('pil keputusan dan pemicu pratayang berbagi satu baris', function () {
    /*
     | Sebelumnya pemicunya berdiri di barisnya sendiri dan separuh kanan baris
     | pil ikut kosong — dua baris setengah terisi di tempat satu baris penuh.
     */
    $html = ckLayar();

    /*
     | Markahnya: pembungkusnya ADA dan kedua isinya di dalamnya. Dicocokkan
     | sebagai satu potongan supaya pembungkus yang kosong tidak lolos.
     |
     | Nama kelasnya dibatasi spasi atau kutip penutup. Pola [^"]* yang
     | longgar masih cocok dengan "ck-putusan-bariss", jadi mengganti nama
     | kelasnya — yang mematikan SELURUH aturan gayanya — sempat lolos di sini.
     */
    expect($html)->toMatch('/<div class="ck-putusan-baris(?: [^"]*)?">\s*<div class="ck-putusan">/');

    /*
     | Dipotong dari class="…", bukan dari nama kelasnya saja.
     |
     | Nama kelasnya muncul lebih dulu di blok <style> halaman ini, jadi
     | potongan yang dicari dari situ berisi ATURAN GAYA, bukan markah — dan
     | penjaganya merah karena alat potongnya, bukan karena layarnya. Sudah
     | terjadi saat penjaga ini ditulis.
     */
    $dari = strpos($html, 'class="ck-putusan-baris mt-2">');
    $sampai = strpos($html, 'class="dsb-medan', $dari);
    $baris = substr($html, $dari, $sampai - $dari);

    expect($baris)->toContain('Lihat pesan yang akan dikirim')
        ->toContain('Menunggu Dicek');

    // Pemicunya didorong ke kanan hanya saat tertutup; terbuka, ia mengambil
    // baris sendiri supaya pesannya terbaca selebar kartu.
    $gaya = ckGaya();
    expect($gaya)->toContain('.ck-putusan-baris > .ck-lipat { margin-left: auto; }')
        ->toContain('.ck-putusan-baris > .ck-lipat[open] { flex: 1 1 100%; margin-left: 0; }');
});

test('kaki kartu mengisi lebarnya — jalan keluar di kiri, tindakan di kanan', function () {
    /*
     | Deret tombol yang rata kiri berhenti seperempat baris sebelum tepi
     | kartu. Menyandingkannya dengan kabar email pada SATU baris sudah dicoba
     | dan diukur: di 1280 kartunya 834px sementara deret tombolnya sendiri
     | 595px, jadi kabarnya tinggal 227px dan kalimatnya pecah empat baris.
     */
    $html = ckLayar();
    $gaya = ckGaya();

    expect($html)->toContain('class="ck-kaki"');

    // Pembungkusnya memang MEMBUNGKUS keduanya — bukan kotak kosong yang
    // kebetulan bernama benar.
    $dari = strpos($html, 'class="ck-kaki">');
    $kaki = substr($html, $dari, 4000);
    expect($kaki)->toContain('ck-kabar')
        ->toContain('ck-tombol-deret');

    expect($gaya)->toContain('.ck-tombol-deret > :first-child { margin-right: auto; }');

    // Jarak antar baris kaki diurus pembungkusnya; mb-3 yang tertinggal
    // menambahinya sekali lagi.
    preg_match('/\n        \.ck-kaki \{([^}]*)\}/', $gaya, $k);
    expect($k[1] ?? '')->not->toBeEmpty()->toContain('gap');
    expect($html)->not->toContain('class="ck-kabar mb-3"');
});

test('kedua jalur layar ini memakai blok keputusan yang sama', function () {
    /*
     | Jalur gerbang menyembunyikan bloknya di balik <details>, jalur manual
     | menampilkannya sebagai kartu. Markah DI DALAMNYA satu, dan itu yang
     | membuat perbaikan di atas berlaku untuk dua-duanya sekaligus.
     */
    $manual = ckLayar();
    $gerbang = ckLayar(['kanal' => 'doku', 'kanal_label' => 'DOKU']);

    foreach (['manual' => $manual, 'gerbang' => $gerbang] as $layar) {
        expect($layar)->toContain('class="ck-putusan-baris mt-2">')
            ->toContain('class="ck-kaki"')
            ->toContain('Lihat pesan yang akan dikirim');
    }

    // Yang BERBEDA cuma pembungkusnya — penjaga di atas tidak boleh lolos
    // hanya karena kedua layar kebetulan jalur yang sama.
    expect($gerbang)->toContain('Perlu mengubah status pembayaran ini?');
    expect($manual)->not->toContain('Perlu mengubah status pembayaran ini?');
});

test('layar cek punya jalan balik ke pesanannya', function () {
    /*
     | Sampai 27 Des 2026 layar ini satu arah: admin masuk dari kartu Uang
     | Masuk, dan keluarnya cuma lewat tombol Back peramban — yang
     | mengembalikan dia ke posisi gulung yang hilang, bukan ke tab Uang yang
     | sedang ia kerjakan.
     |
     | Tautannya baru bisa dibangun sejak Orcha ikut mengirim id dan jenis
     | pesanannya; sebelumnya lemon memang tidak punya bahan, bukan lupa.
     */
    $sewa = ckLayar(['kode' => 'SK-0001', 'pesanan' => [
        'id' => 12, 'jenis' => 'sewa', 'nama' => 'Budi',
        'whatsapp' => '081234567890', 'tagihan' => [],
    ]]);

    $trip = ckLayar(['pesanan' => [
        'id' => 7, 'jenis' => 'pendaftaran', 'nama' => 'Bu Sri',
        'whatsapp' => '081234567890', 'tagihan' => [],
    ]]);

    expect($sewa)->toContain(route('admin.orcha.penyewaan.detail', 12))
        ->toContain('Buka pesanannya')
        // Dan BUKAN ke layar yang salah: pendaftaran ber-id 12 itu pesanan
        // orang lain, dan layarnya tidak kosong — ia menampilkan datanya.
        ->not->toContain(route('admin.orcha.pendaftaran.detail', 12));

    expect($trip)->toContain(route('admin.orcha.pendaftaran.detail', 7))
        ->not->toContain(route('admin.orcha.penyewaan.detail', 7));
});

test('bukti yang kodenya tidak menunjuk pesanan tidak menawarkan tautan buntu', function () {
    // Tombol yang mendarat di 404 lebih buruk daripada tidak ada tombol:
    // admin menyimpulkan pesanannya terhapus, padahal kodenya cuma salah ketik.
    $html = ckLayar(['pesanan' => null]);

    expect($html)->not->toContain('Buka pesanannya');
});

test('jenis pesanan dibaca dari Orcha, bukan ditebak dari awalan kodenya', function () {
    /*
     | "SK-" memang awalan sewa hari ini. Menebaknya di lemon berarti awalan
     | baru di Orcha diam-diam mengarahkan admin ke layar yang salah — dan
     | layar pendaftaran untuk id penyewaan tidak kosong.
     */
    $gaya = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pembayaran/cek.blade.php'
    ));

    expect($gaya)->toContain("match (data_get(\$bukti, 'pesanan.jenis'))")
        ->not->toContain("str_starts_with(\$bukti['kode'], 'SK-')");
});
