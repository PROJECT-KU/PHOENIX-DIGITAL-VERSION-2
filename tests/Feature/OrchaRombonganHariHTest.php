<?php

/**
 * Layar absensi hari H: siapa di rombongan ini, dan siapa yang sudah naik.
 *
 * Seluruh layar Orcha lain menyusun data menurut PESANAN — satu baris satu
 * pemesanan. Yang tidak terjawab di mana pun adalah pertanyaan tour leader di
 * parkiran: "rombongan 4–6 Desember itu siapa saja, dari belasan pemesanan,
 * dan siapa yang sudah naik". Pembagian kursi dan kamar sudah punya layarnya
 * sendiri, tetapi keduanya menjawab PENEMPATAN, bukan kehadiran.
 *
 * Yang dijaga di berkas ini: angkanya benar, saringannya tidak mengurung admin,
 * dan satu centang tetap satu panggilan ke Orcha.
 */

use App\Livewire\Pages\Admin\Orcha\Rombongan\OrchaRombonganHariH;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function adminHariH(): User
{
    $role = Role::create(['name' => 'uji-harih-'.uniqid(), 'description' => 'uji hari h']);
    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);
    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

/**
 * Bentuk jawaban /keberangkatan/{id}/rombongan, apa adanya dari Orcha.
 *
 * Tiga pesanan, lima nama terdata dari enam kursi terbayar — satu kursi
 * sengaja belum bernama, karena itu keadaan yang paling sering terjadi dan
 * paling berbahaya kalau tidak terlihat.
 */
function keadaanHariH(array $ubah = []): array
{
    $peserta = [
        ['kunci' => '7:0', 'kode' => 'OT-1711-R7', 'pemesan' => 'Bu Sri', 'nama' => 'Budi Santoso',
            'titik_jemput' => 'Terminal Giwangan', 'bus' => 'Bus 1', 'kursi' => '1', 'kamar' => '201',
            'hadir' => true, 'hadir_pada' => '2026-12-12T05:10:00+07:00', 'catatan_absen' => null],
        ['kunci' => '7:1', 'kode' => 'OT-1711-R7', 'pemesan' => 'Bu Sri', 'nama' => 'Siti Aminah',
            'titik_jemput' => 'Terminal Giwangan', 'bus' => 'Bus 1', 'kursi' => '2', 'kamar' => '201',
            'hadir' => false, 'hadir_pada' => null, 'catatan_absen' => null],
        ['kunci' => '8:0', 'kode' => 'OT-1711-R8', 'pemesan' => 'Pak Agus', 'nama' => 'Agus Priyanto',
            'titik_jemput' => 'Janti', 'bus' => 'Bus 2', 'kursi' => '15', 'kamar' => '202',
            'hadir' => false, 'hadir_pada' => null, 'catatan_absen' => null],
        ['kunci' => '8:1', 'kode' => 'OT-1711-R8', 'pemesan' => 'Pak Agus', 'nama' => 'Dewi Lestari',
            'titik_jemput' => 'Janti', 'bus' => 'Bus 2', 'kursi' => '16', 'kamar' => '202',
            'hadir' => true, 'hadir_pada' => '2026-12-12T05:20:00+07:00', 'catatan_absen' => 'Bawa kursi roda'],
        ['kunci' => '9:0', 'kode' => 'OT-1711-R9', 'pemesan' => 'Pak Hadi', 'nama' => 'Hadi Wijaya',
            'titik_jemput' => null, 'bus' => null, 'kursi' => null, 'kamar' => null,
            'hadir' => false, 'hadir_pada' => null, 'catatan_absen' => null],
    ];

    $pesanan = [
        ['id' => 7, 'kode' => 'OT-1711-R7', 'pemesan' => 'Bu Sri', 'whatsapp' => '081234567890',
            'status' => 'lunas', 'status_label' => 'Lunas', 'jumlah_peserta' => 2, 'nama_terdata' => 2,
            'hadir' => 1, 'sisa' => 0, 'sisa_teks' => 'Rp 0', 'lunas' => true],
        ['id' => 8, 'kode' => 'OT-1711-R8', 'pemesan' => 'Pak Agus', 'whatsapp' => '081234567891',
            'status' => 'dp', 'status_label' => 'DP Diterima', 'jumlah_peserta' => 3, 'nama_terdata' => 2,
            'hadir' => 1, 'sisa' => 750000, 'sisa_teks' => 'Rp 750.000', 'lunas' => false],
        ['id' => 9, 'kode' => 'OT-1711-R9', 'pemesan' => 'Pak Hadi', 'whatsapp' => '081234567892',
            'status' => 'lunas', 'status_label' => 'Lunas', 'jumlah_peserta' => 1, 'nama_terdata' => 1,
            'hadir' => 0, 'sisa' => 0, 'sisa_teks' => 'Rp 0', 'lunas' => true],
    ];

    return array_merge([
        'keberangkatan' => [
            'id' => 11, 'rentang_tanggal' => '4 – 6 Des 2026', 'tanggal_berangkat' => '2026-12-04',
            'kuota' => 40, 'kuota_dipakai' => 6,
            'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo'],
        ],
        'pesanan' => $pesanan,
        'peserta' => $peserta,
        'ringkasan' => [
            'pesanan' => 3, 'peserta' => 5, 'kursi_tanpa_nama' => 1,
            'hadir' => 2, 'belum_hadir' => 3, 'sudah_kursi' => 4, 'sudah_kamar' => 4,
            'pesanan_belum_lunas' => 1, 'sisa_tagihan' => 750000, 'sisa_tagihan_teks' => 'Rp 750.000',
        ],
    ], $ubah);
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
    config()->set('uji.harih.keadaan', []);
    config()->set('uji.harih.gagal', false);

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => []]);
        }

        /*
         | Kegagalannya disetel lewat config, BUKAN dengan Http::fake() kedua
         | di dalam ujinya.
         |
         | Http::fake() yang dipanggil dua kali tidak menimpa yang pertama — ia
         | menambahkan stub, dan yang pertama cocok lebih dulu. Stub di
         | beforeEach ini menangkap SEMUA alamat, jadi balasan 500 yang
         | dipasang di dalam uji tidak pernah terpakai: ujinya lalu gagal
         | dengan "toast-error tidak pernah dikirim" sementara yang salah
         | penyiapannya, bukan kodenya.
         */
        if (config('uji.harih.gagal')) {
            return Http::response(['message' => 'gagal'], 500);
        }

        if (str_contains($permintaan->url(), '/absensi')) {
            return Http::response(['pesan' => 'Siti Aminah ditandai sudah naik.',
                'data' => ['kunci' => '7:1', 'hadir' => true, 'hadir_jumlah' => 3]]);
        }

        return Http::response(['data' => keadaanHariH(config('uji.harih.keadaan') ?: [])]);
    });
});

test('halamannya terbuka dan memuat nama seluruh rombongan, dari semua pemesanan', function () {
    /*
     | Inti fiturnya: lima nama di layar ini datang dari TIGA pemesanan
     | berbeda. Sebelum layar ini ada, melihat kelimanya berarti membuka tiga
     | layar pesanan satu per satu.
     */
    test()->actingAs(adminHariH())
        ->get('/admin/orcha/rombongan/11')
        ->assertOk()
        ->assertSee('Absensi Hari H')
        ->assertSee('Budi Santoso')
        ->assertSee('Siti Aminah')
        ->assertSee('Agus Priyanto')
        ->assertSee('Dewi Lestari')
        ->assertSee('Hadi Wijaya');
});

test('angka "sudah naik" diambil dari Orcha, bukan dihitung ulang di lemon', function () {
    /*
     | Angka inilah satu-satunya alasan layar ini ada ("sudah berapa?"), dan ia
     | WAJIB sama dengan yang ada di basis data Orcha. Menghitungnya ulang dari
     | daftar yang sedang disaring akan melaporkan "2 dari 2 naik" begitu admin
     | memilih satu bus.
     */
    Livewire::actingAs(adminHariH())
        ->test(OrchaRombonganHariH::class, ['keberangkatan' => 11])
        ->assertSee('dari 5 naik')
        ->assertSee('3 pemesanan');
});

test('kursi yang belum bernama disebut, bukan dibiarkan terbaca sebagai rombongan lengkap', function () {
    /*
     | Rombongan 6 kursi dengan 5 nama terbaca sebagai rombongan 5 orang yang
     | lengkap. Yang menanggungnya tour leader, dengan absen kurang satu baris
     | yang tidak bisa dilengkapi siapa pun di parkiran.
     */
    $layar = Livewire::actingAs(adminHariH())
        ->test(OrchaRombonganHariH::class, ['keberangkatan' => 11]);

    /*
     | Sejak layar ini memakai bahasa rupa dasbor, angkanya tidak lagi satu
     | kalimat di lencana ("1 kursi belum bernama") melainkan kartu angka:
     | label, angka, lalu kalimat yang menerangkan akibatnya. Yang dituntut
     | di sini tetap sama — angkanya TERBACA — tetapi dipaku ke petak
     | angkanya, bukan ke potongan kalimat yang bisa saja muncul di tempat
     | lain di halaman.
     */
    $layar->assertSee('Kursi belum bernama')
        ->assertSee('<p class="dsb-stat-nilai">
                            1<span class="dsb-stat-satuan">kursi</span>', false)
        ->assertSee('belum ada namanya');
});

test('kursi yang semuanya sudah bernama tetap dijawab, bukan dibiarkan kosong', function () {
    /*
     | Kartunya TETAP ADA walau angkanya nol, dan itu lahir dari bentuk
     | lamanya: lencana peringatan hanya muncul saat angkanya di atas nol,
     | jadi tidak adanya lencana terbaca sama dengan "belum sempat
     | diperiksa". "0 kursi" adalah jawaban; tidak ada apa-apa di situ bukan.
     */
    $keadaan = keadaanHariH();
    $keadaan['ringkasan']['kursi_tanpa_nama'] = 0;
    config()->set('uji.harih.keadaan', $keadaan);

    Livewire::actingAs(adminHariH())
        ->test(OrchaRombonganHariH::class, ['keberangkatan' => 11])
        ->assertSee('Kursi belum bernama')
        ->assertSee('Semua kursi terbayar sudah ada namanya');
});

test('pesanan yang belum lunas beserta sisanya terbaca tanpa membuka layar pesanan', function () {
    /*
     | Yang memegang daftar ini juga ditanya "boleh naik?" oleh peserta yang
     | belum melunasi. Tanpa angkanya di sini ia membuka layar pesanan satu per
     | satu — belasan pemesanan, sambil bus menunggu.
     */
    Livewire::actingAs(adminHariH())
        ->test(OrchaRombonganHariH::class, ['keberangkatan' => 11])
        // Nominalnya di kartu angka "Belum lunas", BUKAN lagi di lencana.
        // Dipaku ke petak nilainya supaya tetap memerah kalau angkanya
        // hilang — "Belum lunas" saja akan lulus walaupun rupiahnya lenyap.
        ->assertSee('<p class="dsb-stat-nilai hh-uang is-merah">
                            Rp 750.000', false)
        ->assertSee('Dari 1 pesanan.')
        // Dan per pemesan, di tabel pemesanan di bawah daftar namanya.
        ->assertSee('Sisa Rp 750.000');
});

test('mencentang kehadiran mengirim satu panggilan, dengan kunci peserta yang ditekan', function () {
    /*
     | Satu panggilan satu orang, dan sengaja BUKAN penyimpanan seluruh daftar:
     | yang memakainya berdiri di parkiran dengan jaringan buruk. Kiriman yang
     | memuat seluruh rombongan berarti satu kali gagal kirim membatalkan
     | sepuluh centang yang sudah dikerjakan — dan ia tidak akan tahu yang mana.
     */
    Livewire::actingAs(adminHariH())
        ->test(OrchaRombonganHariH::class, ['keberangkatan' => 11])
        ->call('tandai', '7:1', true)
        ->assertDispatched('toast-sukses');

    Http::assertSent(fn ($p) => str_contains($p->url(), '/keberangkatan/11/absensi')
        && $p->method() === 'POST'
        && $p['kunci'] === '7:1'
        && $p['hadir'] === true);
});

test('mencabut kehadiran memakai jalur yang sama dengan hadir=false', function () {
    /*
     | Salah centang dibetulkan dengan satu ketuk lagi di baris yang sama.
     | Tanpa jalan mencabut, satu salah ketuk membuat angka "sudah naik"
     | berhenti bisa dipercaya sampai keberangkatannya selesai.
     */
    Livewire::actingAs(adminHariH())
        ->test(OrchaRombonganHariH::class, ['keberangkatan' => 11])
        ->call('tandai', '7:0', false);

    Http::assertSent(fn ($p) => str_contains($p->url(), '/absensi') && $p['hadir'] === false);
});

test('Orcha yang tak terjangkau memunculkan pesan, bukan layar galat', function () {
    /*
     | MEREKAM PERILAKU YANG BELUM BENAR — dicatat di docs/RENCANA.md sebagai
     | [SEDANG] "absensi butuh jaringan pada tiap centang".
     |
     | Yang dituntut di sini baru separuhnya: galatnya terbaca, bukan layar
     | pecah. Yang BELUM ada: centangnya diingat dan dikirim ulang saat
     | jaringan pulih. Parkiran dan terminal justru tempat sinyal paling buruk,
     | dan di situ absensinya berhenti dipakai lalu kembali ke kertas.
     |
     | Begitu antrean itu dibangun, uji ini WAJIB DIBALIK: centangnya harus
     | tetap tercentang di layar dan tersimpan untuk dikirim ulang. Pembalikan
     | itulah buktinya bahwa perbaikannya mengubah sesuatu.
     */
    config()->set('uji.harih.gagal', true);

    Livewire::actingAs(adminHariH())
        ->test(OrchaRombonganHariH::class, ['keberangkatan' => 11])
        ->call('tandai', '7:1', true)
        ->assertDispatched('toast-error')
        ->assertOk();
});

test('saringan bus menyisakan penumpang bus itu saja', function () {
    Livewire::actingAs(adminHariH())
        ->test(OrchaRombonganHariH::class, ['keberangkatan' => 11])
        ->set('filterBus', 'Bus 2')
        ->assertSee('Agus Priyanto')
        ->assertSee('Dewi Lestari')
        ->assertDontSee('Budi Santoso');
});

test('pilihan busnya dirakit dari daftar SEBELUM disaring', function () {
    /*
     | Cacat yang dihindari: pemilih bus yang dirakit dari daftar tersaring
     | menghapus Bus 1 begitu admin memilih Bus 2 — dan yang sudah masuk ke
     | satu bus tidak punya jalan kembali selain memuat ulang halaman.
     */
    Livewire::actingAs(adminHariH())
        ->test(OrchaRombonganHariH::class, ['keberangkatan' => 11])
        ->set('filterBus', 'Bus 2')
        // "Bus 1" sudah tidak ada di satu pun baris peserta yang tersisa, jadi
        // terlihatnya kata itu HANYA bisa datang dari pilnya.
        ->assertSee('Bus 1')
        ->assertDontSee('Budi Santoso');
});

test('"hanya yang belum naik" menyisakan yang belum, dan menyebut jumlahnya', function () {
    /*
     | Pertanyaan terakhir sebelum bus jalan: siapa yang belum naik. Mencarinya
     | dengan mata di daftar 44 nama yang separuhnya sudah tercentang adalah
     | cara kehilangan satu orang.
     */
    Livewire::actingAs(adminHariH())
        ->test(OrchaRombonganHariH::class, ['keberangkatan' => 11])
        // Angkanya kini duduk di kartu tabnya sendiri, bukan di dalam kurung
        // pada teks pil. Dipaku ke petak angkanya supaya tetap memerah kalau
        // kartunya kehilangan angkanya — "Belum naik" saja akan tetap lulus
        // walaupun angka 3-nya hilang.
        ->assertSee('<span class="pt-kartu-angka">3</span>', false)
        ->assertSee('<span class="pt-kartu-label">Belum naik</span>', false)
        ->set('hanyaBelum', true)
        ->assertSee('Siti Aminah')
        ->assertSee('Agus Priyanto')
        ->assertSee('Hadi Wijaya')
        ->assertDontSee('Budi Santoso');
});

test('pencarian menjangkau nama peserta, nama pemesan, dan kode pesanan', function () {
    /*
     | Tiga-tiganya, karena yang dipegang orang di parkiran bisa salah satu
     | saja: peserta menyebut namanya sendiri, pemesan menyebut nama rombongan
     | keluarganya, dan yang membawa kertas menyebut kodenya.
     */
    $layar = Livewire::actingAs(adminHariH())
        ->test(OrchaRombonganHariH::class, ['keberangkatan' => 11]);

    $layar->set('cari', 'dewi')->assertSee('Dewi Lestari')->assertDontSee('Budi Santoso');
    $layar->set('cari', 'Bu Sri')->assertSee('Budi Santoso')->assertDontSee('Dewi Lestari');
    $layar->set('cari', 'OT-1711-R9')->assertSee('Hadi Wijaya')->assertDontSee('Budi Santoso');
});

test('jumlah tersaring disebut terpisah dari jumlah rombongan', function () {
    /*
     | "12 dari 44" pada daftar yang sedang disaring per bus terbaca sebagai
     | seluruh rombongan — dan tour leader menyimpulkan 32 orang hilang.
     */
    Livewire::actingAs(adminHariH())
        ->test(OrchaRombonganHariH::class, ['keberangkatan' => 11])
        ->set('filterBus', 'Bus 2')
        ->assertSee('Menampilkan 2 dari 5 peserta');
});

test('tombol bersihkan mengembalikan seluruh saringan, cari ikut', function () {
    /*
     | bersihkanSaringan() di trait hanya tahu cari + filterStatus. Tanpa
     | ditimpa, menekan "Bersihkan" meninggalkan saringan bus menyala — dan
     | admin melihat tombolnya hilang sementara daftarnya tetap terpotong.
     */
    Livewire::actingAs(adminHariH())
        ->test(OrchaRombonganHariH::class, ['keberangkatan' => 11])
        ->set('filterBus', 'Bus 2')
        ->set('hanyaBelum', true)
        ->set('cari', 'dewi')
        ->call('bersihkanSaringan')
        ->assertSet('filterBus', '')
        ->assertSet('hanyaBelum', false)
        ->assertSet('cari', '')
        ->assertSee('Budi Santoso');
});

test('saringan bus ikut ke alamat, supaya tautannya bisa dikirim ke tour leader', function () {
    /*
     | Satu orang mengurus satu bus. Daftar 88 nama di layar ponsel membuatnya
     | menggulir mencari orang yang sudah berdiri di depannya.
     */
    /*
     | Nama kelasnya WAJIB berawalan backslash.
     |
     | Tanpa itu, `Livewire\Attributes\Url` dicocokkan lebih dulu dengan
     | `use Livewire\Livewire;` di atas — PHP me-resolve segmen PERTAMA sebuah
     | nama berkualifikasi lewat daftar use — sehingga yang dicari
     | `Livewire\Livewire\Attributes\Url`, kelas yang tidak ada.
     | getAttributes() lalu mengembalikan larik kosong TANPA galat, dan ujinya
     | gagal seolah #[Url]-nya hilang.
     */
    $sifat = (new ReflectionClass(OrchaRombonganHariH::class))->getProperty('filterBus');
    $url = $sifat->getAttributes(\Livewire\Attributes\Url::class);

    expect($url)->not->toBeEmpty('filterBus wajib ber-#[Url] supaya bisa ditautkan');
    expect($url[0]->newInstance()->as)->toBe('bus');
});

test('rombongan tanpa satu pun nama menjelaskan sebabnya, bukan "belum ada pendaftaran"', function () {
    /*
     | Dua keadaan kosong yang sama sekali berbeda akibatnya: belum ada yang
     | mendaftar (tak ada yang bisa dikerjakan) versus 6 kursi terbayar tanpa
     | satu nama pun (ada yang HARUS dikerjakan sebelum bus jalan). Satu pesan
     | untuk keduanya membuat yang kedua terbaca sebagai yang pertama.
     */
    config()->set('uji.harih.keadaan', array_merge(keadaanHariH(), [
        'peserta' => [],
        'ringkasan' => array_merge(keadaanHariH()['ringkasan'], [
            'peserta' => 0, 'hadir' => 0, 'belum_hadir' => 0, 'kursi_tanpa_nama' => 6,
        ]),
    ]));

    Livewire::actingAs(adminHariH())
        ->test(OrchaRombonganHariH::class, ['keberangkatan' => 11])
        ->assertSee('Nama peserta belum didata')
        ->assertDontSee('Belum ada pendaftaran di rombongan ini');
});

test('layar pembagian menautkan ke absensi hari H', function () {
    /*
     | Pembagian dikerjakan berhari-hari sebelum keberangkatan, absensi pada
     | hari itu sendiri — tetapi yang membuka keduanya orang yang sama. Tanpa
     | tautannya, ia mengetik alamatnya atau mencari keberangkatannya lagi dari
     | daftar.
     */
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/pembagian/index.blade.php'));

    expect($isi)->toContain("route('admin.orcha.rombongan', \$keberangkatanId)");
    expect($isi)->toContain('Absensi Hari H');
});

test('layar ini memakai bahasa rupa dasbor LENGKAP: pembungkus, berkas gaya, dan kartu tabnya', function () {
    /*
     | Uji ini DIBALIK, dan pembalikannya itu sendiri yang jadi buktinya.
     |
     | Dulu ia melarang: layar ini belum memakai bahasa rupa dasbor, jadi satu
     | pun kelas dsb-* di sini berarti kotak tanpa tepi. Peubah --dsb-*
     | ditetapkan pada kelas .dsb, bukan pada :root, dan aturan yang merujuk
     | peubah yang tidak ada DIBUANG seluruhnya — bukan dilemahkan. Tidak ada
     | galat apa pun; halamannya tetap 200 sambil tergambar telanjang.
     |
     | Sekarang layarnya sudah dipindahkan, jadi yang dijaga berbalik: ketiga
     | bagiannya harus ADA sekaligus. Memakai kelasnya tanpa memuat berkas
     | gayanya adalah cacat yang sama persis, cuma dari arah sebaliknya.
     */
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/rombongan/hari-h.blade.php'));

    // 1. Berkas gayanya dimuat — tanpa ini seluruh kelas dsb-* tak bergaya.
    expect($isi)->toContain("@include('livewire.pages.admin.partials.dasbor-gaya')");
    // 2. Kartu tab memakai definisi BERSAMA, bukan salinan yang akan
    //    berbeda diam-diam dari Pesanan Toko.
    expect($isi)->toContain("@include('livewire.pages.admin.partials.kartu-tab-gaya')");
    // 3. Pembungkusnya ada — tempat peubah --dsb-* benar-benar ditetapkan.
    expect($isi)->toMatch('/class="dsb(\s[^"]*)?"/');
    // 4. Dan kelasnya memang dipakai, kalau tidak ketiganya lulus hampa.
    expect($isi)->toContain('class="dsb-');
});

test('daftar peserta berupa tabel berkolom, bukan baris yang isinya menumpuk di tepi kiri', function () {
    /*
     | Bentuk lamanya satu baris flex: nama, lalu dua kalimat kecil abu-abu
     | yang memuat bus, kursi, kamar, titik jemput, dan kode sekaligus. Di
     | 1280px itu menyisakan lajur putih selebar ±900px di kanan tiap baris,
     | dan yang dicari mata di hari H — kursi, kamar, titik jemput orang yang
     | berdiri di depannya — justru yang paling kecil tulisannya.
     |
     | Yang dipaku di sini kolomnya, bukan rupanya: .dsb-tabel sudah tahu
     | sendiri cara berubah jadi kartu di bawah 768px, dan label kartunya
     | datang dari data-judul. Kolom tanpa data-judul akan kehilangan
     | labelnya di ponsel tanpa satu pun galat.
     */
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/rombongan/hari-h.blade.php'));

    expect($isi)->toContain('<table class="dsb-tabel hh-tabel">');

    foreach (['Bus &amp; kursi', 'Kamar', 'Titik jemput', 'Keadaan'] as $kolom) {
        expect($isi)->toContain('data-judul="'.$kolom.'"');
    }

    /*
     | Kolom tombol justru TIDAK boleh punya data-judul, dan itu kebalikan
     | dari aturan di atas — jadi dipaku, bukan dibiarkan jadi kelalaian
     | yang kelak "dirapikan" orang berikutnya.
     |
     | Tombolnya selebar penuh di mode kartu; dengan label, ia tidak muat di
     | sebelahnya dan turun baris, meninggalkan "NAIK" sendirian dengan
     | ruang kosong selebar kartu di kanannya. Judul kolomnya tetap ada di
     | <thead> untuk mode tabel.
     */
    expect($isi)->not->toContain('data-judul="Naik"');
    expect($isi)->toContain('<th class="hh-kolom-aksi">Naik</th>');
});

test('palang jumlah menempel, dan ia BUKAN anak .dsb-kartu', function () {
    /*
     | Angka "sudah berapa" ditanya terus-menerus; menggulir ke atas untuk
     | melihatnya berarti kehilangan posisi di daftar 44 nama.
     |
     | Jebakannya halus: .dsb-kartu memakai overflow:hidden untuk memotong
     | sudutnya, dan ancestor ber-overflow membuat position:sticky berhenti
     | bekerja terhadap layar. Tidak ada galat — palangnya cuma ikut
     | menggulir pergi. Karena itu palangnya duduk di SEBELAH kartunya.
     */
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/rombongan/hari-h.blade.php'));

    expect($isi)->toContain('position: sticky');

    // Palangnya dibuka SEBELUM kartu daftarnya, sebagai saudara — bukan
    // dibuka di dalamnya.
    $palang = strpos($isi, '<div class="hh-lekat">');
    $kartu = strpos($isi, '<div class="dsb-kartu hh-daftar">');

    expect($palang)->toBeGreaterThan(0)
        ->and($kartu)->toBeGreaterThan($palang);
});
