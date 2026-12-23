<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Kursi tiap tanggal keberangkatan tidak boleh dibaca dari salinan.
 *
 * Dilaporkan pemilik proyek 24 Des 2026: "kenapa penuh padahal kuota kursi
 * untuk tanggal itu 100?". Layar Paket Wisata menulis "100 kursi · sisa 98",
 * Daftarkan Rombongan menulis "— penuh" dan "Sisa kursi tanggal ini 0".
 * Orcha sendiri menjawab sisa 98 saat diperiksa langsung ke basis datanya.
 *
 * Sebabnya rujukan(): ia menyimpan SELURUH jawaban /rujukan sepuluh menit, dan
 * sisa_kursi, penuh, serta aktif ikut tersimpan di dalamnya. Ketiganya berubah
 * tiap ada pendaftar, pembatalan, atau kuota yang diubah — jadi selama sepuluh
 * menit layar ini bercerita tentang keadaan yang sudah tidak ada.
 *
 * ARAH YANG BERBAHAYA BUKAN YANG TERLIHAT. "Penuh padahal kosong" menghalangi
 * pekerjaan dan langsung dikeluhkan, jadi ia memperbaiki dirinya sendiri.
 * "Kosong padahal penuh" meloloskan rombongan ke bus yang kursinya sudah
 * habis, tidak menimbulkan satu pun galat, dan baru ketahuan di hari
 * keberangkatan — saat orangnya sudah berdiri di titik jemput. Dua-duanya
 * dijaga di sini, dan yang kedua yang jadi alasan berkas ini ada.
 */
function adminKursi(): User
{
    $role = Role::create(['name' => 'uji-kursi-'.uniqid(), 'description' => 'Peran uji kursi']);

    $role->permissions()->attach(Permission::firstOrCreate(
        ['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']
    )->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

/**
 * Salinan BASI yang ditaruh langsung ke cache.
 *
 * Ditaruh langsung, bukan lewat tiruan /rujukan, supaya yang diuji benar-benar
 * keadaan yang dilaporkan: jawaban lama yang masih hidup di cache. Lewat
 * tiruan, kebasiannya cuma dianggap ada.
 *
 * Dua tanggal, karena pemilih tanggalnya baru digambar kalau paketnya memang
 * dijual untuk lebih dari satu tanggal.
 */
function taruhRujukanBasi(bool $penuh, ?int $sisa, bool $aktif = true): void
{
    cache()->put('orcha.rujukan', [
        'pembayaran' => ['rekening_admin' => ['bank' => 'Bank Mandiri', 'nomor' => '1400012345678', 'atas_nama' => null]],
        'doku' => ['aktif' => false, 'metode' => []],
        'paket_wisata' => [[
            'id' => 79,
            'nama' => 'Open Trip Dieng Sunrise',
            'kategori' => 'open_trip',
            'tanggal_berangkat' => now()->addDays(60)->toDateString(),
            'harga' => 675_000,
            'harga_modal' => 400_000,
            'titik_jemput' => [],
            'rab' => null,
            'keberangkatan' => [
                [
                    'id' => 12,
                    'rentang_tanggal' => '11 – 12 Januari 2027',
                    'tanggal_berangkat' => now()->addDays(60)->toDateString(),
                    'aktif' => $aktif,
                    'penuh' => $penuh,
                    'sisa_kursi' => $sisa,
                    // Namanya 'harga' DI SINI — /paket-wisata/{id} menyebutnya
                    // 'harga_dipakai'. Lihat uji harga di bawah.
                    'harga' => 675_000,
                    'harga_modal' => 400_000,
                ],
                [
                    'id' => 13,
                    'rentang_tanggal' => '18 – 19 Januari 2027',
                    'tanggal_berangkat' => now()->addDays(67)->toDateString(),
                    'aktif' => true,
                    'penuh' => false,
                    'sisa_kursi' => 20,
                    'harga' => 675_000,
                    'harga_modal' => 400_000,
                ],
            ],
        ]],
    ], now()->addMinutes(10));
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    config()->set('uji.kursi_mati', false);
    config()->set('uji.kursi_segar', null);
    cache()->forget('orcha.rab.siap-pendaftaran');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/paket-wisata/')) {
            if (config('uji.kursi_mati')) {
                return Http::response(['pesan' => 'Orcha mati'], 500);
            }

            return Http::response(['data' => ['keberangkatan' => config('uji.kursi_segar') ?? []]]);
        }

        if (str_contains($permintaan->url(), '/angsuran')) {
            return Http::response(['data' => ['boleh_diangsur' => false, 'alasan' => null, 'pilihan' => [], 'rencana' => null]]);
        }

        if (str_contains($permintaan->url(), '/rab/siap-pendaftaran')) {
            return Http::response(['data' => []]);
        }

        return Http::response(['data' => []]);
    });
});

/** Layar Daftarkan dengan paket 79 terpilih. */
function layarKursi(): \Livewire\Features\SupportTesting\Testable
{
    return Livewire::actingAs(adminKursi())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '79');
}

test('tanggal yang salinannya bilang PENUH tampil apa adanya kalau kursinya masih ada', function () {
    /*
     | Persis keadaan yang dilaporkan: kuota dinaikkan ke 100 di layar Paket
     | Wisata, dua kursi terpakai, dan salinan di lemon masih memegang jawaban
     | sebelum kuotanya dinaikkan.
     */
    taruhRujukanBasi(penuh: true, sisa: 0);

    config()->set('uji.kursi_segar', [
        ['id' => 12, 'sisa_kursi' => 98, 'penuh' => false, 'aktif' => true],
        ['id' => 13, 'sisa_kursi' => 20, 'penuh' => false, 'aktif' => true],
    ]);

    layarKursi()
        ->assertSee('sisa 98 kursi')
        ->assertDontSee('11 – 12 Januari 2027 — penuh');
});

test('ARAH YANG BERBAHAYA: salinan bilang masih ada kursi, Orcha bilang penuh', function () {
    /*
     | Yang ini tidak pernah dikeluhkan siapa pun, dan justru karena itu ia
     | yang paling mahal. Admin mendaftarkan rombongan ke tanggal yang
     | kursinya sudah habis, tidak ada satu pun galat, dan yang menemukannya
     | tour leader di hari keberangkatan.
     */
    taruhRujukanBasi(penuh: false, sisa: 98);

    config()->set('uji.kursi_segar', [
        ['id' => 12, 'sisa_kursi' => 0, 'penuh' => true, 'aktif' => true],
    ]);

    layarKursi()
        ->assertSee('11 – 12 Januari 2027')
        ->assertSee('— penuh')
        ->assertDontSee('sisa 98 kursi');
});

test('tanggal yang sudah DITUTUP di Orcha tidak lagi terbaca terbuka', function () {
    // aktif ikut berubah lewat tombol "Tutup"/"Buka lagi" di layar Paket
    // Wisata, jadi ia sama basinya dengan kursinya.
    taruhRujukanBasi(penuh: false, sisa: 98, aktif: true);

    config()->set('uji.kursi_segar', [
        ['id' => 12, 'sisa_kursi' => 98, 'penuh' => false, 'aktif' => false],
    ]);

    layarKursi()->assertSee('— ditutup');
});

test('Orcha tak terjangkau memakai salinan lama, bukan mengosongkan pemilihnya', function () {
    /*
     | Basi lebih baik daripada tidak ada. Pemilih tanggal yang mengosong
     | sendiri membuat layarnya tidak bisa dipakai sama sekali, dan itu
     | pilihan yang sama dengan yang sudah diambil rujukan() sendiri saat
     | Orcha diam.
     */
    taruhRujukanBasi(penuh: false, sisa: 77);
    config()->set('uji.kursi_mati', true);

    layarKursi()
        ->assertSee('11 – 12 Januari 2027')
        ->assertSee('sisa 77 kursi');
});

test('yang ditimpa HANYA kursinya — harga tanggal itu tidak ikut tertukar', function () {
    /*
     | /rujukan menyebut harganya 'harga'; /paket-wisata/{id} menyebutnya
     | 'harga_dipakai'. Mengganti seluruh entri tanggalnya dengan jawaban
     | segar akan menghapus kunci yang dibaca layar ini, dan hargaPublik()
     | jatuh ke nol tanpa satu pun galat — harga yang hilang diam-diam jauh
     | lebih mahal daripada kursi yang basi.
     */
    taruhRujukanBasi(penuh: true, sisa: 0);

    config()->set('uji.kursi_segar', [
        // Sengaja membawa nama kunci milik /paket-wisata/{id}, berikut angka
        // yang BERBEDA: kalau ia sampai menang, ujinya harus merah.
        ['id' => 12, 'sisa_kursi' => 98, 'penuh' => false, 'aktif' => true,
            'harga_dipakai' => 1, 'harga_modal' => 2],
    ]);

    $layar = layarKursi()->set('keberangkatanId', '12');

    expect($layar->instance()->hargaPublik())->toBe(675_000)
        ->and($layar->instance()->modalPublik())->toBe(400_000)
        ->and($layar->instance()->sisaKursi())->toBe(98);
});

test('kursinya ditanyakan sekali saja per permintaan, bukan sekali per pemakaian', function () {
    /*
     | keberangkatanSemua() dipanggil belasan kali dalam satu gambar ulang —
     | pemilih tanggal, kartu ringkasan, dan validasinya masing-masing
     | memanggilnya. Tanpa ingatan sepermintaan, satu ketikan admin berarti
     | belasan permintaan HTTP ke Orcha.
     */
    taruhRujukanBasi(penuh: true, sisa: 0);

    config()->set('uji.kursi_segar', [
        ['id' => 12, 'sisa_kursi' => 98, 'penuh' => false, 'aktif' => true],
    ]);

    layarKursi();

    $panggilan = 0;

    Http::recorded(function ($permintaan) use (&$panggilan) {
        if (str_contains($permintaan->url(), '/paket-wisata/')) {
            $panggilan++;
        }
    });

    /*
     | DUA BATAS, bukan satu. Batas atas saja lolos hampa: nol panggilan pun
     | memenuhinya, jadi ujinya tetap hijau justru ketika kursinya kembali
     | dibaca dari salinan basi. Ketahuan lewat uji mutasi — penimpaannya
     | dicabut dan uji ini satu-satunya yang tidak ikut memerah.
     */
    expect($panggilan)->toBeGreaterThanOrEqual(1)
        ->and($panggilan)->toBeLessThanOrEqual(2);
});

test('TIAP layar yang mengambil tanggal dari rujukan() menimpanya dengan kursi terkini', function () {
    /*
     | Penjaga pemindai, bukan daftar yang harus diingat orang.
     |
     | Cacat ini lahir di satu layar dan ternyata ada di empat: Daftarkan
     | Rombongan, dua pemilih "pindah tanggal" di detail pendaftaran, dan
     | pemilih tanggal di Daftar Tunggu. Semuanya membaca salinan yang sama,
     | dan tiga di antaranya memakainya untuk MEMINDAHKAN orang — kesalahan
     | yang lebih mahal daripada yang dilaporkan, karena rombongannya sudah
     | ada dan kursinya sudah dijanjikan.
     |
     | Memperbaiki empat tempat lalu menuliskan empat nama di catatan berarti
     | layar KELIMA mengulanginya. Jadi yang diperiksa SUMBERNYA: berkas yang
     | mengambil daftar tanggal dari rujukan('paket_wisata') wajib
     | melewatkannya ke denganKursiTerkini().
     |
     | Jalurnya diturunkan dari pemindaian direktori, bukan diketik — berkas
     | yang berpindah folder tidak boleh membuat uji ini merah, dan uji yang
     | merah karena kerapian mengajari orang untuk tidak merapikan.
     */
    $berkas = [];

    $jelajah = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(app_path(), FilesystemIterator::SKIP_DOTS)
    );

    foreach ($jelajah as $item) {
        if ($item->getExtension() !== 'php') {
            continue;
        }

        $isi = file_get_contents($item->getPathname());

        // Yang dicari: mengambil daftar tanggal DARI salinan rujukan.
        if (! str_contains($isi, "rujukan('paket_wisata')") || ! str_contains($isi, "['keberangkatan']")) {
            continue;
        }

        /*
         | Dua cara memenuhinya, dan yang kedua bukan celah.
         |
         | Ada satu pemakai yang sah tanpa penimpaan: saringan di daftar
         | pendaftaran, yang cuma membaca rentang_tanggal untuk label. Memaksa
         | ia memanggil Orcha berarti satu permintaan tambahan tiap kali admin
         | menyaring, demi angka yang tidak pernah digambar.
         |
         | Jadi penandanya WAJIB tertulis di berkasnya berikut alasannya —
         | keputusan yang terbaca di tempat kejadian, bukan pengecualian yang
         | disimpan di dalam uji ini dan tidak pernah ditemukan lagi oleh orang
         | yang sedang mengubah layarnya.
         */
        $berkas[$item->getPathname()] = str_contains($isi, 'denganKursiTerkini')
            || str_contains($isi, 'kursi-tidak-dipakai');
    }

    /*
     | Pemindai WAJIB menegaskan ia menemukan sesuatu. Tanpa ini, mengubah
     | nama metodenya membuat pemindaiannya tidak menemukan apa pun dan uji
     | ini lulus hampa — hijau karena tidak memeriksa apa-apa.
     */
    expect($berkas)->not->toBeEmpty()
        ->and(count($berkas))->toBeGreaterThanOrEqual(3);

    $lalai = array_keys(array_filter($berkas, fn ($pakai) => ! $pakai));

    expect($lalai)->toBe([], 'Mengambil tanggal dari salinan rujukan tanpa menimpanya dengan '
        .'kursi terkini: '.implode(', ', array_map('basename', $lalai)));
});
