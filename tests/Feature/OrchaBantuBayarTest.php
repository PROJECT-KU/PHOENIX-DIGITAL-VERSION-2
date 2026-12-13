<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Admin membantu pelanggan membayar lewat gerbang, dari lemon.
 *
 * Kebalikan arah dari "Catat Uang Masuk": yang itu mencatat uang yang SUDAH
 * masuk lewat transfer manual dan menuntut admin membuka mutasi rekening;
 * yang ini membukakan jalan supaya uangnya masuk sendiri.
 *
 * Yang terjadi sebelum layar ini ada: pelanggan bertanya lewat WhatsApp,
 * admin menjawab "mau bayar lewat apa?", lalu menyuruhnya membuka situs dan
 * menekan tombol bayar sendiri. Dua langkah terakhir itu yang paling sering
 * berhenti di tengah.
 */
function adminBantu(): User
{
    $role = Role::create(['name' => 'uji-bantu-'.uniqid(), 'description' => 'Peran uji bantu bayar']);

    foreach (['akses_orcha', 'view_orcha_kesehatan'] as $nama) {
        $izin = Permission::firstOrCreate(['name' => $nama],
            ['display_name' => $nama, 'group' => 'orcha', 'description' => 'uji']);
        $role->permissions()->attach($izin->id);
    }

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

function barisBantu(array $ubah = []): array
{
    return array_merge([
        'id' => 7, 'kode' => 'OT-0309-BANTU1', 'nama' => 'Bu Sri',
        'whatsapp' => '081234567890', 'email' => null,
        'jumlah_peserta' => 4, 'pendamping_gratis' => 0, 'peserta_dibayar' => 4,
        'peserta' => [], 'jemput_per_titik' => [],
        'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false, 'peserta_belum_isi' => [],
        'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo', 'titik_jemput' => []],
        'nama_paket' => 'Open Trip Bromo',
        'tanggal_berangkat' => now()->addDays(20)->toDateString(),
        'hari_ke_berangkat' => 20, 'pengingat_pelunasan_pada' => null,
        'titik_jemput' => 'Terminal', 'catatan' => null, 'catatan_internal' => null,
        'status' => 'baru', 'status_label' => 'Baru',
        'riwayat_penggantian' => [], 'surat_penggantian' => null, 'surat_penggantian_pada' => null,
        'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-0309-BANTU1',
        'dibuat_pada' => now()->toIso8601String(),
        'tagihan' => [
            'total' => 8000000, 'total_teks' => 'Rp 8.000.000',
            'sudah' => (int) config('uji.bantu.sudah', 0),
            'sudah_teks' => 'Rp '.number_format((int) config('uji.bantu.sudah', 0), 0, ',', '.'),
            'sisa' => 8000000 - (int) config('uji.bantu.sudah', 0),
            'sisa_teks' => 'Rp '.number_format(8000000 - (int) config('uji.bantu.sudah', 0), 0, ',', '.'),
            'dp' => (int) (8000000 * (int) config('uji.bantu.persen', 25) / 100),
            'dp_teks' => 'Rp '.number_format(8000000 * (int) config('uji.bantu.persen', 25) / 100, 0, ',', '.'),
            'dp_persen' => (int) config('uji.bantu.persen', 25),
            'lunas' => config('uji.bantu.lunas', false),
            'jenis_disarankan' => config('uji.bantu.jenis', 'dp'),
        ],
        'pembayaran' => [], 'pembatalan' => null,

        /*
         | Tagihan DOKU yang masih hidup, kalau Orcha punya.
         |
         | null adalah keadaan BIASA, bukan keadaan kosong darurat: tagihan
         | hanya hidup setengah jam, jadi hampir setiap pembukaan halaman
         | memang tidak menemukan apa pun.
         */
        'tagihan_doku' => config('uji.bantu.tagihan_doku'),
    ], $ubah);
}

/** Permintaan bayar-doku yang benar-benar terkirim ke Orcha. */
function kirimanBantu(): ?array
{
    $permintaan = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => str_contains($p->url(), '/bayar-doku'));

    return $permintaan?->data();
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    config()->set('uji.bantu.lunas', false);
    config()->set('uji.bantu.aktif', true);
    config()->set('uji.bantu.tolak', null);
    config()->set('uji.bantu.jenis', 'dp');
    config()->set('uji.bantu.sudah', 0);
    config()->set('uji.bantu.persen', 25);
    config()->set('uji.bantu.tagihan_doku', null);
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['baru' => 'Baru', 'dp_masuk' => 'DP Masuk'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)', 'pelunasan' => 'Pelunasan'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
                'paket_wisata' => [],
                'doku' => [
                    'aktif' => (bool) config('uji.bantu.aktif'),
                    'metode' => [
                        ['kode' => 'VIRTUAL_ACCOUNT_BCA', 'label' => 'Virtual Account BCA'],
                        ['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)'],
                    ],
                ],
            ]]);
        }

        if (str_contains($permintaan->url(), '/bayar-doku')) {
            if ($tolak = config('uji.bantu.tolak')) {
                return Http::response(['pesan' => $tolak], 422);
            }

            /*
             | Jawabannya DIRAKIT dari permintaannya, bukan dipatok 'dp'.
             |
             | Orcha memulangkan jenis dan nominal yang benar-benar ia
             | tagihkan, dan pesan WhatsApp di lemon menyebut keduanya. Fake
             | yang selalu menjawab "dp Rp 2.000.000" membuat uji jenis lain
             | hijau tanpa pernah memeriksa apa pun.
             */
            $isi = $permintaan->data();
            $jenis = (string) ($isi['jenis'] ?? 'dp');
            $pokok = (int) ($isi['nominal'] ?? 2000000);
            $label = [
                'dp' => 'Uang Muka (DP)', 'pelunasan' => 'Pelunasan',
                'angsuran' => 'Angsuran', 'sebagian' => 'Pembayaran Sebagian',
            ][$jenis] ?? 'Pembayaran';

            return Http::response(['pesan' => 'Halaman pembayaran dibuatkan.', 'data' => [
                'invoice' => 'OT-0309-BANTU1-DP-01',
                'url' => 'https://sandbox.doku.com/checkout/link/abc123',
                'jenis' => $jenis, 'jenis_label' => $label,
                'nominal' => $pokok + 257,
                'nominal_teks' => 'Rp '.number_format($pokok + 257, 0, ',', '.'),
                'nominal_pokok' => $pokok,
                'kode_unik' => 257, 'metode' => $isi['metode'] ?? null,
                'metode_label' => ($isi['metode'] ?? null) === 'VIRTUAL_ACCOUNT_BCA'
                    ? 'Virtual Account BCA' : null,
                'kedaluwarsa_pada' => now()->addMinutes(30)->toIso8601String(),
            ]], 201);
        }

        return Http::response(['data' => barisBantu()]);
    });
});

test('kartu Bantu Bayar ada selama belum lunas', function () {
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertSee('Bantu Bayar')
        ->assertSee('Buatkan Pembayaran');
});

test('kartu Bantu Bayar hilang begitu lunas', function () {
    config()->set('uji.bantu.lunas', true);

    /*
     | Membuatkan tagihan untuk pesanan yang sudah lunas hampir selalu salah
     | orang — dan yang terkirim ke pelanggan adalah permintaan membayar
     | sesuatu yang sudah ia bayar.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertDontSee('Buatkan Pembayaran');
});

test('DOKU yang mati di Orcha menyembunyikan kartunya, bukan menawarkan tombol yang pasti gagal', function () {
    config()->set('uji.bantu.aktif', false);
    cache()->forget('orcha.rujukan');

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertDontSee('Buatkan Pembayaran');
});

test('channel yang dipilih admin benar-benar sampai ke Orcha', function () {
    /*
     | Seluruh guna fitur ini ada di satu medan. Tanpa "metode" ikut terkirim,
     | pelanggan menerima halaman DOKU berisi semua channel — persis keadaan
     | sebelum fitur ini ada — sementara layar admin menyatakan "VA BCA"
     | dengan yakin. Tidak ada galat di mana pun.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->set('bantuMetode', 'VIRTUAL_ACCOUNT_BCA')
        ->call('buatkanTagihan');

    expect(kirimanBantu())->toBe(['jenis' => 'dp', 'metode' => 'VIRTUAL_ACCOUNT_BCA']);
});

test('tanpa memilih channel, metode dikirim kosong — bukan tidak dikirim sama sekali', function () {
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->call('buatkanTagihan');

    expect(kirimanBantu())->toBe(['jenis' => 'dp', 'metode' => null]);
});

test('jenis yang ditagih mengikuti saran Orcha, bukan selalu DP', function () {
    /*
     | Disetel lewat config, BUKAN dengan Http::fake kedua.
     |
     | Http::fake yang kedua MENAMBAH stub, tidak mengganti yang pertama —
     | closure dari beforeEach tetap menang, dan uji ini akan selalu membaca
     | 'dp' sambil terlihat seperti bug di kode yang diujinya.
     */
    config()->set('uji.bantu.jenis', 'pelunasan');

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->assertSet('bantuJenis', 'pelunasan');
});

test('hasilnya menyebut tautan, nominal, dan batas waktunya', function () {
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->set('bantuMetode', 'VIRTUAL_ACCOUNT_BCA')
        ->call('buatkanTagihan');

    $layar->assertSee('https://sandbox.doku.com/checkout/link/abc123')
        ->assertSee('Rp 2.000.257')
        ->assertSee('Virtual Account BCA');

    /*
     | Kode uniknya DITERANGKAN, bukan cuma ikut di total: admin yang
     | membacakan angkanya lewat telepon akan membulatkannya kalau tidak tahu
     | 257-nya dari mana — dan transfer yang dibulatkan tidak dikenali sendiri
     | oleh sistem, jadi uang yang sudah masuk tetap harus dicocokkan tangan.
     |
     | Diperiksa pada TIGA hal, bukan satu frasa: pokoknya, kode uniknya, dan
     | larangan membulatkannya. Satu frasa gampang hilang saat kalimatnya
     | ditata ulang — dan itu sudah terjadi sekali, saat rincian ini dipindah
     | dari kalimat lepas menjadi petak berlabel.
     */
    $html = $layar->html();

    expect($html)->toContain('Rp 2.000.000');            // pokoknya
    expect($html)->toMatch('/\+\s*257/');                 // kode uniknya
    expect($html)->toContain('tagihan + kode unik');     // dari mana angkanya
    expect($html)->toContain('Jangan dibulatkan');       // akibatnya kalau tidak
});

test('pesan WhatsApp-nya memuat tautan, jumlah, dan batas waktunya', function () {
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->set('bantuMetode', 'VIRTUAL_ACCOUNT_BCA')
        ->call('buatkanTagihan');

    $pesan = $layar->instance()->pesanWaTagihan();

    /*
     | Batas waktunya DISEBUTKAN. Tautan DOKU cuma hidup setengah jam, dan
     | pelanggan yang membukanya tiga jam kemudian menemukan halaman mati —
     | lalu bertanya lagi lewat WhatsApp, yaitu persis pekerjaan yang hendak
     | dihemat layar ini.
     */
    expect($pesan)
        ->toContain('https://sandbox.doku.com/checkout/link/abc123')
        ->toContain('Rp 2.000.257')
        ->toContain('Virtual Account BCA')
        ->toContain('Bu Sri')
        ->toContain('Open Trip Bromo')
        ->toContain('berlaku sampai pukul');

    // Lewat api.whatsapp.com, bukan wa.me: penyalin bersama hanya merakit
    // ulang emoji pada tautan berhost itu.
    expect($layar->instance()->tautanWaTagihan())->toContain('api.whatsapp.com');
});

test('penolakan Orcha sampai ke admin sebagai kalimat, bukan layar diam', function () {
    config()->set('uji.bantu.tolak', 'Pesanan ini sudah lunas — tidak ada yang perlu dibayar.');

    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->call('buatkanTagihan');

    $layar->assertDispatched('toast-error');

    // Dan tidak ada tautan palsu yang tertinggal di layar.
    expect($layar->get('tagihanDoku'))->toBe([]);
});

/*
|--------------------------------------------------------------------------
| Berapa yang akan ditagih, terbaca SEBELUM tombolnya ditekan
|--------------------------------------------------------------------------
|
| Ditanyakan 8 Des 2026: "kalau admin yang membantu bayar dan DP, minimal 30%
| juga". Memang sudah — Orcha memakai persentase yang sama dengan yang dibayar
| pelanggan sendiri lewat situs. Yang tidak ada adalah apa pun di layar yang
| mengatakannya: pilihannya cuma bertuliskan "Uang muka (DP)", dan angkanya
| baru muncul sesudah tagihannya terbit di DOKU, saat sudah tidak bisa
| ditarik.
*/

test('pilihan Yang ditagih menyebut nominal dan persentasenya', function () {
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->assertSee('Uang muka (DP) — Rp 2.000.000')
        // Persentasenya DAN dasarnya: "25%" sendirian tidak bisa diperiksa
        // siapa pun tanpa menggulung ke kartu tagihan di atas.
        ->assertSee('25% dari Rp 8.000.000')
        ->assertSee('Pelunasan — seluruh sisanya Rp 8.000.000')
        ->assertSee('dipatok 25% dari total oleh Orcha');
});

test('angkanya mengikuti Orcha, bukan ditulis mati di layar', function () {
    /*
     | Penjaga atas persentase yang diketik langsung di Blade: aturannya hidup
     | di config Orcha (30% umum, 25% study tour, dan bisa diubah), jadi layar
     | yang menuliskannya sendiri akan terus menjanjikan angka lama ke
     | pelanggan tanpa satu pun galat.
     */
    config()->set('uji.bantu.persen', 30);

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->assertSee('Uang muka (DP) — Rp 2.400.000')
        // Tanpa assertDontSee('25%'): angka itu juga muncul sebagai persen
        // pembayaran di kartu lain, jadi penjaganya akan merah oleh sebab
        // yang tidak ada hubungannya.
        ->assertSee('30% dari Rp 8.000.000');
});

test('begitu ada uang masuk, uang muka berarti sisanya — bukan persentase lagi', function () {
    /*
     | Aturan Orcha (TagihanPesanan::nominalUntukJenis): DP yang sudah pernah
     | dilaporkan tidak ditawarkan dua kali. Layar yang tetap menulis
     | "25% dari Rp 8.000.000" membuat admin menjanjikan Rp 2.000.000 lewat
     | WhatsApp, lalu pelanggan membuka halaman bayar bernominal Rp 5.000.000.
     */
    config()->set('uji.bantu.sudah', 3_000_000);

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->assertSee('Uang muka (DP) — Rp 5.000.000')
        ->assertSee('sisa tagihannya')
        ->assertSee('Sudah ada Rp 3.000.000 yang masuk')
        ->assertDontSee('25% dari Rp 8.000.000');
});

/*
|--------------------------------------------------------------------------
| Setoran sebagian: angkanya disebut panitia sendiri
|--------------------------------------------------------------------------
|
| dp, pelunasan, dan angsuran nominalnya dihitung Orcha. Yang tidak punya
| tempat di ketiganya: "dua juta dulu, sisanya minggu depan" di luar jadwal
| angsuran apa pun. Sebelum ini jalan satu-satunya transfer manual yang harus
| dicocokkan sendiri dengan mutasi rekening — pekerjaan yang justru hendak
| dihapus kartu ini.
*/

test('isian nominal baru muncul setelah jenis "sebagian" dipilih', function () {
    // Isian yang selalu ada menuntut dibaca pada tiga jenis yang tidak
    // memakainya, dan angka yang terketik di situ tidak akan pernah terpakai.
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        // Dicari lewat id isiannya: kalimat "Berapa yang ditagih" juga dipakai
        // kepala kartu Ringkasan Uang, jadi memeriksanya akan hijau walau
        // isiannya tidak pernah terbentuk.
        ->assertDontSee('pd-bantu-nominal');

    $layar->set('bantuJenis', 'sebagian')
        ->assertSee('pd-bantu-nominal')
        // Batas atasnya disebut sebelum diketik, bukan sesudah ditolak.
        ->assertSee('Paling banyak sisa tagihannya');
});

test('nominalnya terkirim sebagai angka bulat, tanpa titik pemisah', function () {
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '2.000.000')
        ->call('buatkanTagihan')
        ->assertHasNoErrors();

    expect(kirimanBantu())->toBe(['jenis' => 'sebagian', 'metode' => null, 'nominal' => 2000000]);
});

test('nominal yang melebihi sisa tagihan ditahan di lemon, sebelum ada yang menunggu', function () {
    /*
     | Orcha menolaknya juga, dan itu yang berwenang. Tetapi penolakan dari
     | sana datang sebagai toast sesudah satu perjalanan jaringan, dan admin
     | yang sedang berbicara di telepon membacanya sebagai "sistemnya
     | bermasalah". Yang di sini menempel pada isiannya dan menyebut angka
     | yang berlaku.
     */
    config()->set('uji.bantu.sudah', 6000000);   // sisa Rp 2.000.000

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '2.000.001')
        ->call('buatkanTagihan')
        ->assertHasErrors('bantuNominal')
        ->assertSee('Rp 2.000.000');

    expect(kirimanBantu())->toBeNull();
});

test('nominal kosong ditolak, dan tidak ada tagihan yang terbuat', function () {
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->set('bantuJenis', 'sebagian')
        ->call('buatkanTagihan')
        ->assertHasErrors('bantuNominal');

    expect(kirimanBantu())->toBeNull();
});

test('nominal TIDAK ikut terkirim pada jenis yang nominalnya dihitung Orcha', function () {
    /*
     | Penjagaan yang paling mudah hilang: begitu isiannya ada, angka yang
     | tertinggal di situ bisa ikut terkirim pada jenis 'dp' — dan admin
     | menentukan sendiri besar uang muka, yang justru keputusan yang
     | sengaja dipegang Orcha.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '1.500.000')
        ->set('bantuJenis', 'dp')
        ->call('buatkanTagihan')
        ->assertHasNoErrors();

    expect(kirimanBantu())->toBe(['jenis' => 'dp', 'metode' => null]);
});

test('pesan WhatsApp-nya menyebut jenis yang sebenarnya, bukan "uang muka"', function () {
    /*
     | Bentuk lama menerjemahkan jenisnya sendiri dengan rantai ternary yang
     | jatuh ke DP: setoran sebagian terkirim ke pelanggan sebagai "tautan
     | pembayaran uang muka (DP)" untuk uang yang sama sekali bukan uang muka.
     | Salah tanpa galat, dan yang membacanya pelanggan.
     */
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '2.000.000')
        ->call('buatkanTagihan');

    $pesan = $layar->instance()->pesanWaTagihan();

    expect($pesan)->toContain('Pembayaran Sebagian')
        ->and($pesan)->not->toContain('uang muka');
});

test('nominalnya ditampilkan bertitik begitu isiannya ditinggalkan', function () {
    // "2000000" memaksa admin menghitung nolnya dengan jari sambil menyebut
    // angkanya lewat telepon.
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '2000000')
        ->assertSet('bantuNominal', '2.000.000');
});

test('angka yang akan ditagihkan tercetak DI LUAR dropdown, bukan hanya di dalamnya', function () {
    /*
     | Dilaporkan pemilik proyek lewat tangkapan layar: dropdown "Yang
     | ditagih" terbaca "Pelunasan — seluruh sisanya Rp" — angka uangnya
     | terpotong habis, di layar yang justru dipakai untuk menagih.
     |
     | Sebabnya kartunya memakai kisi `1fr 1fr auto`, dan kolom `auto` itu
     | tiga tombol berdampingan yang menghabiskan separuh lebar kartu. Dua
     | dropdown-nya tinggal ±255px. `<select>` yang kesempitan TIDAK
     | membungkus dan TIDAK memberi elipsis — ia memotong begitu saja, tanpa
     | meninggalkan tanda bahwa ada yang hilang.
     |
     | Terukur di peramban: pilihan terpanjang butuh 367px. Sesudah tombolnya
     | diturunkan ke barisnya sendiri, dropdown-nya 505px di 1470 dan 410px
     | di 1280 — muat. Tetapi di 390px ia cuma 281px dan MASIH terpotong,
     | dan memang tidak bisa tidak: layar selebar itu tidak muat kalimat
     | sepanjang itu.
     |
     | Karena itu lebar saja TIDAK CUKUP sebagai perbaikan, dan baris inilah
     | yang menjadi jaminannya: angkanya dicetak di luar dropdown, tempat
     | tidak ada yang bisa memotongnya.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->set('bantuJenis', 'pelunasan')
        ->html();

    expect($html)->toContain('Yang akan ditagihkan');
    expect($html)->toContain('<strong>Rp 8.000.000</strong>');

    /*
     | Kode unik ikut disebut di tempat yang sama. Yang masuk rekening nanti
     | BUKAN angka ini persis, dan admin yang menyebutkan nominalnya lewat
     | WhatsApp perlu tahu itu SEBELUM menyebutkannya — sesudah tagihannya
     | terbit, angkanya tidak bisa ditarik lagi.
     */
    expect($html)->toContain('ditambah kode unik dari Orcha');
});

test('angkanya ikut berubah saat jenis tagihannya diganti', function () {
    // Penjaga yang tidak ikut berubah adalah penjaga yang membohongi: angka
    // yang tertinggal di jenis sebelumnya persis cacat yang paling mahal di
    // sini — admin membacakan nominal yang bukan yang akan ditagihkan.
    $uji = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar');

    // DP 25% dari Rp 8.000.000.
    $uji->set('bantuJenis', 'dp')->assertSee('<strong>Rp 2.000.000</strong>', false);

    // Pelunasan: seluruh sisanya.
    $uji->set('bantuJenis', 'pelunasan')->assertSee('<strong>Rp 8.000.000</strong>', false);
});

test('"Rp 0" tidak pernah tampil saat angkanya memang belum diisi', function () {
    /*
     | Jenis "Sebagian" nominalnya diketik admin. Sebelum diketik, angkanya
     | nol — dan "Yang akan ditagihkan Rp 0" adalah kalimat yang salah dua
     | kali: ia menyatakan nominal yang tidak mungkin ditagihkan, dan ia
     | terbaca seperti kegagalan hitung. Yang benar menyuruh mengisinya.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '')
        ->html();

    expect($html)->not->toContain('<strong>Rp 0</strong>');
    expect($html)->toContain('Isi dulu berapa yang ditagih');
});

test('medan dan tombol dipisah dua baris, supaya dropdown tidak digencet tombol', function () {
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->html();

    expect($html)->toContain('class="pd-bantu-medan"');
    expect($html)->toContain('class="pd-bantu-kaki"');

    // Kisi tiga kolom lama — dua medan DITAMBAH tombol — tidak boleh hidup
    // lagi: itu yang menggencet dropdown-nya sampai memotong angka.
    expect($html)->not->toMatch('/\.pd-bantu\s*\{[^}]*grid-template-columns:\s*minmax\(0, 1fr\) minmax\(0, 1fr\) auto/');

    /*
     | Medannya auto-fit, bukan dipatok dua kolom: jenis "Sebagian"
     | memunculkan medan KETIGA, dan medan ketiga di kisi dua kolom
     | membungkus sendirian dengan separuh baris kosong di sebelahnya.
     */
    expect($html)->toMatch('/\.pd-bantu-medan\s*\{[^}]*repeat\(auto-fit,\s*minmax\(min\(260px,\s*100%\),\s*1fr\)\)/');
});

test('hasil tagihan jadi panel tersendiri dengan petak berlabel, bukan tumpukan baris', function () {
    /*
     | Dilaporkan pemilik proyek: "pastikan jangan sampai ada space kosong".
     |
     | Blok hasilnya dulu lima hal bertumpuk yang semuanya rata kiri —
     | empat lencana, satu kalimat, kotak tautan, tiga tombol, satu catatan —
     | dan masing-masing berhenti di tengah lebar kartu. Yang paling menganga
     | kotak tautannya: selebar kartu, isinya separuh.
     |
     | Terukur sesudah dirapikan: sisa kosong di ujung kanan TIAP baris = 0px
     | di 768/1280/1470/1920.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->set('bantuMetode', 'VIRTUAL_ACCOUNT_BCA')
        ->call('buatkanTagihan')
        ->html();

    // Keadaannya beda dari borang di atasnya — yang ini sudah terbit di DOKU
    // dan tidak bisa ditarik — jadi panelnya pun beda.
    expect($html)->toMatch('/\.pd-tagihan\s*\{[^}]*background:\s*#f6fcf9/');

    foreach (['Yang ditransfer', 'Asalnya', 'Lewat'] as $label) {
        expect($html)->toContain('<span class="lbl">'.$label.'</span>');
    }

    // Raknya mengisi lebar sendiri dan menumpuk saat sempit, tanpa media
    // query. min() di dalamnya bukan hiasan: minmax(190px, …) lantai MUTLAK
    // dan melebihi panelnya di lebar ponsel.
    expect($html)->toMatch('/\.pd-tagihan-rak\s*\{[^}]*repeat\(auto-fit,\s*minmax\(min\(190px,\s*100%\),\s*1fr\)\)/');
});

test('"Lihat Halamannya" mengisi kotak tautan, bukan berdiri di deret tombol', function () {
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->call('buatkanTagihan')
        ->html();

    /*
     | Tautannya cuma mengisi separuh kotak. Tombol yang menuju alamat yang
     | SAMA PERSIS itulah isi yang paling pantas menempati sisanya — dan
     | deret tombol di bawah berkurang satu, jadi dua yang tersisa mengisi
     | barisnya tanpa sisa.
     |
     | Diperiksa pada urutannya di dalam kotak, bukan sekadar "ada di
     | halaman": sebelum ini ia juga ada, cuma di tempat yang salah.
     */
    expect($html)->toMatch('/pd-tagihan-tautan.*?<code>.*?<\/code>.*?Lihat Halamannya.*?<\/div>/s');

    // Dan kotaknya memang baris, bukan tumpukan.
    expect($html)->toMatch('/\.pd-tagihan-tautan\s*\{[^}]*display:\s*flex/');
});

test('tombol tidak pernah menyusut sampai labelnya meluber di layar sempit', function () {
    /*
     | Cacat yang ditemukan saat mengukur, bukan diduga: di 390px ketiga
     | tombol berbagi ±320px dan labelnya meluber keluar kotaknya sampai
     | saling menimpa — "Buatkan Tag", "Surat tagihan (P", "Tutup".
     |
     | KETUJUH angka kerapian baku melaporkan BERSIH untuk layar itu: yang
     | bertabrakan teksnya, bukan kotaknya, dan tumpangTindih mengukur
     | perpotongan kotak. Ketahuan dari probe scrollWidth > clientWidth —
     | 138px dibutuhkan, 119px tersedia.
     |
     | Sebabnya .pd-bantu-tombol tidak punya flex-wrap, jadi tombolnya tidak
     | punya pilihan selain menyusut.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->html();

    expect($html)->toMatch('/\.pd-bantu-tombol\s*\{[^}]*flex-wrap:\s*wrap/');

    // Tindakan utamanya selebar penuh, dua sisanya berbagi baris berikutnya.
    expect($html)->toMatch('/\.pd-bantu-tombol > \*\s*\{[^}]*flex:\s*1 1 calc\(50% - 5px\)/');
    expect($html)->toMatch('/\.pd-bantu-tombol > \.is-utama\s*\{\s*flex-basis:\s*100%/');

    /*
     | Bahkan dengan 50% pun "Surat tagihan (PDF)" tidak muat di 320px,
     | jadi ia punya bentuk pendek — pola yang sama dengan bilah perbuatan
     | di kepala halaman.
     */
    expect($html)->toContain('<span class="pd-teks-panjang">Surat tagihan (PDF)</span>');
    expect($html)->toContain('<span class="pd-teks-pendek">PDF</span>');
});

test('kartu Bantu Bayar mulai KOSONG — tidak ada tagihan bawaan yang menempel di semua pendaftaran', function () {
    /*
     | Penjaga ini lahir dari kejadian nyata, bukan dari kehati-hatian.
     |
     | Saat merapikan tampilan kartu ini, panel hasil tagihan perlu tergambar
     | di tangkapan layar — dan panel itu hanya muncul kalau $tagihanDoku
     | terisi, sementara rig tangkapan merender lewat HTTP dan tidak bisa
     | menekan tombol. Jalan pintasnya: nilai bawaan propertinya diisi
     | sementara.
     |
     | Nilai bawaan properti adalah nilai awal SETIAP INSTANCE. Akibatnya
     | halaman detail siapa pun terbuka dengan tagihan itu sudah terpampang —
     | lengkap dengan nominal, kode unik, dan tautan DOKU yang bukan miliknya.
     | Pemilik proyek menemukannya: tagihan Rp 473.756 milik OT-0112-AVJJYA
     | muncul di halaman OT-0112-GG3JAY yang sisanya Rp 549.500.
     |
     | Tidak ada uang yang salah berpindah — tautannya palsu dan tidak pernah
     | sampai ke pelanggan. Tetapi seandainya tautannya NYATA, admin yang
     | menekan "Kirim ke Pelanggan" di halaman yang salah akan menagih orang
     | yang salah dengan nominal orang lain, dan uang yang masuk tercatat di
     | pesanan yang bukan pembayarnya.
     |
     | Nilai bawaannya karena itu dijaga di sini: TANPA tagihan hidup dari
     | Orcha, kartu ini mulai kosong dan tertutup. Satu-satunya yang boleh
     | mengisinya adalah tombolnya sendiri, atau tagihan yang dikirim Orcha
     | untuk pendaftaran INI — lihat uji pemulihan di bawah, yang memastikan
     | penjaga ini tidak lulus dengan cara mematikan pemulihannya.
     */
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7]);

    $layar->assertSet('tagihanDoku', [])->assertSet('bukaBantu', false);

    /*
     | Diperiksa juga pada HALAMANNYA, bukan cuma pada propertinya: panel
     | hasil yang tergambar dari sumber lain tetap menyesatkan dengan cara
     | yang sama persis.
     |
     | Needle-nya MARKAH, bukan nama kelas telanjang: `.pd-tagihan-rak` juga
     | tertulis di blok <style> halaman yang sama, jadi memeriksa namanya
     | saja membuat uji ini merah selamanya — dan kalau arah periksanya
     | dibalik, ia justru lolos hampa. Jebakan yang sama sudah tercatat di
     | OrchaSaldoTest.
     */
    expect($layar->html())->not->toContain('class="pd-tagihan-rak"');
    expect($layar->html())->not->toContain('Tautan siap dikirim');
});

/*
|--------------------------------------------------------------------------
| Tautan yang tidak hilang saat halaman dimuat ulang
|--------------------------------------------------------------------------
|
| Cacat yang diperbaiki: $tagihanDoku hanya hidup di layar yang MEMBUATNYA.
| Menyegarkan halaman — atau membukanya dari daftar, atau dari komputer lain —
| membuangnya, dan admin yang tidak menemukannya lagi menekan "Buatkan
| Tagihan" sekali lagi karena menyangka yang tadi gagal.
|
| Orcha memakai ulang tagihan yang setara, jadi klik kedua itu biasanya
| memulangkan tautan yang sama. "Biasanya" yang jadi soal: begitu jenis atau
| channel-nya berbeda dari yang tadi, yang lahir tagihan KEDUA yang juga
| hidup — dan dua tautan hidup untuk satu pesanan berarti keduanya bisa
| dibayar.
*/

/** Tagihan hidup seperti yang dikirim Orcha di GET /pendaftaran/{id}. */
function tagihanHidup(array $ubah = []): array
{
    return array_merge([
        'invoice' => 'OT-0309-BANTU1-DP-01',
        'url' => 'https://sandbox.doku.com/checkout/link/tersimpan',
        'jenis' => 'dp', 'jenis_label' => 'Uang Muka (DP)',
        'nominal' => 2000257, 'nominal_teks' => 'Rp 2.000.257',
        'nominal_pokok' => 2000000, 'kode_unik' => 257,
        'metode' => 'QRIS', 'metode_label' => 'QRIS (semua e-wallet & m-banking)',
        'kedaluwarsa_pada' => now()->addMinutes(22)->toIso8601String(),
    ], $ubah);
}

test('tagihan yang masih hidup dipulihkan saat halaman dibuka — tanpa menekan apa pun', function () {
    config()->set('uji.bantu.tagihan_doku', tagihanHidup());

    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7]);

    $layar->assertSet('bukaBantu', true)
        ->assertSet('tagihanDokuTersimpan', true)
        ->assertSet('tagihanDoku.url', 'https://sandbox.doku.com/checkout/link/tersimpan');

    // Terlihat di HALAMANNYA, bukan cuma di propertinya: panel yang terisi
    // tetapi tidak tergambar sama saja hilang bagi yang membukanya.
    expect($layar->html())->toContain('https://sandbox.doku.com/checkout/link/tersimpan');
    expect($layar->html())->toContain('Rp 2.000.257');
});

test('tagihan yang dipulihkan DIBEDAKAN dari yang baru dibuat', function () {
    config()->set('uji.bantu.tagihan_doku', tagihanHidup());

    /*
     | Panel yang sama persis berarti dua hal yang berbeda: "baru saya buat,
     | kirim sekarang" dan "sudah dibuat tadi, mungkin sudah terkirim". Admin
     | yang tidak bisa membedakannya mengirimkan tautan yang sama dua kali ke
     | orang yang sama — lalu orang itu bertanya mana yang benar.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->html();

    expect($html)->toContain('Tagihan yang sudah dibuat');
    expect($html)->toContain('bukan tagihan baru');
    expect($html)->not->toContain('Tautan siap dikirim');
});

test('yang baru dibuat TIDAK mengaku sebagai tagihan lama', function () {
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->call('buatkanTagihan');

    $layar->assertSet('tagihanDokuTersimpan', false);

    // Pembalikan dari uji di atas: tanpa ini, menandai SEMUA tagihan sebagai
    // "sudah dibuat" juga lulus di sana, dan lencananya berhenti berarti.
    expect($layar->html())->toContain('Tautan siap dikirim');
    expect($layar->html())->not->toContain('Tagihan yang sudah dibuat');
});

test('borangnya disetel ke tagihan yang dipulihkan, supaya tombolnya tidak melahirkan tagihan kedua', function () {
    config()->set('uji.bantu.tagihan_doku', tagihanHidup([
        'jenis' => 'pelunasan', 'metode' => 'VIRTUAL_ACCOUNT_BCA',
    ]));

    /*
     | Syarat pakai-ulang di Orcha: jenis, nominal, DAN channel yang sama.
     | Borang yang menunjuk jenis lain daripada panel di bawahnya berarti
     | "Buatkan Tagihan" melahirkan tagihan KEDUA yang juga bisa dibayar —
     | tepat tombol yang paling mungkin ditekan admin yang ragu.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertSet('bantuJenis', 'pelunasan')
        ->assertSet('bantuMetode', 'VIRTUAL_ACCOUNT_BCA');
});

test('nominal setoran sebagian ikut dipulihkan; jenis lain tidak menawarkan angka', function () {
    config()->set('uji.bantu.tagihan_doku', tagihanHidup([
        'jenis' => 'sebagian', 'nominal_pokok' => 2500000,
    ]));

    // Bertitik, sama seperti saat diketik admin: nominal yang dipulihkan
    // sebagai "2500000" memaksa admin menghitung nolnya dengan jari sambil
    // menyebut angkanya lewat telepon.
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertSet('bantuJenis', 'sebagian')
        ->assertSet('bantuNominal', '2.500.000');

    config()->set('uji.bantu.tagihan_doku', tagihanHidup(['jenis' => 'dp']));

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertSet('bantuNominal', '');
});

test('"Tutup" benar-benar menutup — panelnya tidak terbuka sendiri lagi', function () {
    config()->set('uji.bantu.tagihan_doku', tagihanHidup());

    /*
     | Yang dijaga: pemulihannya SEKALI, saat halaman dimuat. Dipulihkan pada
     | setiap permintaan Livewire, panel ini terbuka sendiri lagi tiap kali
     | admin menekan "Tutup" — dan tombol yang tidak mematuhi tekanannya lebih
     | buruk daripada tombol yang tidak ada.
     */
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertSet('bukaBantu', true)
        ->call('tutupBantuBayar')
        ->assertSet('bukaBantu', false)
        ->assertSet('tagihanDoku', [])
        ->assertSet('tagihanDokuTersimpan', false);

    // Satu permintaan lagi, supaya render() berjalan sekali lagi.
    $layar->set('bantuJenis', 'pelunasan')->assertSet('bukaBantu', false);
});

test('dibuka lagi sesudah ditutup, tagihan hidupnya kembali — bukan kartu kosong', function () {
    config()->set('uji.bantu.tagihan_doku', tagihanHidup());

    /*
     | Kartu kosong untuk tagihan yang masih hidup itulah yang membuat admin
     | menekan "Buatkan Tagihan" lagi. Pelanggan menanyakan nominalnya sekali
     | lagi, admin membuka kartunya, dan yang ia lihat harus tagihan yang
     | sedang ditunggu — bukan borang kosong.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('tutupBantuBayar')
        ->call('bukaBantuBayar')
        ->assertSet('tagihanDokuTersimpan', true)
        ->assertSet('tagihanDoku.url', 'https://sandbox.doku.com/checkout/link/tersimpan');
});

test('tagihan tanpa tautan tidak dipulihkan — sisa panggilan DOKU yang gagal di tengah', function () {
    config()->set('uji.bantu.tagihan_doku', tagihanHidup(['url' => null]));

    /*
     | Orcha sudah menyaringnya, dan lemon tetap menjaganya sendiri: panel
     | yang terbuka untuk tagihan tanpa tautan menyodorkan tombol "Kirim ke
     | Pelanggan" yang mengirim pesan berisi tautan kosong. Yang menerimanya
     | tidak punya cara tahu bahwa yang salah bukan dia.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertSet('bukaBantu', false)
        ->assertSet('tagihanDoku', []);
});

test('Orcha yang belum mengirim kunci tagihan_doku tidak membuat layar ini pecah', function () {
    /*
     | Orcha dan lemon tidak dirilis bersamaan. Selama server Orcha-nya belum
     | diperbarui, kuncinya memang tidak ada — dan layar yang mati karena
     | "Undefined array key" di situ membuat seluruh detail pendaftaran tidak
     | bisa dibuka, bukan cuma satu kartunya.
     */
    $baris = barisBantu();
    unset($baris['tagihan_doku']);
    config()->set('uji.bantu.tagihan_doku', null);

    Http::fake(function ($permintaan) use ($baris) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['baru' => 'Baru'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
                'paket_wisata' => [],
                'doku' => ['aktif' => true, 'metode' => [['kode' => 'QRIS', 'label' => 'QRIS']]],
            ]]);
        }

        return Http::response(['data' => $baris]);
    });

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertSet('tagihanDoku', [])
        ->assertSee('Buatkan Pembayaran');
});

test('wadah Bantu Bayar tidak memakai .pd-bantu — kelas itu milik keterangan kecil', function () {
    config()->set('uji.bantu.tagihan_doku', tagihanHidup());

    /*
     | Tabrakan yang pernah terjadi, dan lolos dari tujuh angka.
     |
     | .pd-bantu sudah dipakai sepuluh kali di layar ini untuk KETERANGAN
     | KECIL di bawah isian. Dipakai ulang sebagai wadah Bantu Bayar, ia
     | menabrak dua arah: wadahnya mewarisi font-size .76rem dan warna redup
     | milik keterangan, sementara sepuluh keterangan itu jadi display:flex
     | bergap 16px. Tidak ada yang tertimpa dan tidak ada yang menggulir, jadi
     | periksa-rapi.js melaporkan BERSIH — cuma ukuran hurufnya yang salah di
     | tempat yang salah.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->html();

    expect($html)->toContain('class="pd-bantu-bayar"');
    expect($html)->toContain('.pd-bantu-bayar { display: flex');

    /*
     | Dan tabrakannya benar-benar HILANG, bukan cuma berpindah nama.
     |
     | Yang diperiksa aturan CSS-nya, bukan markahnya: keterangan kecil
     | `.pd-bantu` tersebar di borang-borang yang pada keadaan ini belum
     | terbuka, jadi mencari markahnya di sini memeriksa keadaan halaman —
     | bukan tabrakannya. Yang menabrak cuma satu baris, dan itu baris ini.
     */
    expect($html)->not->toContain('.pd-bantu { display: flex');

    // Keterangan kecilnya tetap punya aturannya sendiri. Tanpa ini,
    // menghapus aturan itu sekalian juga lulus di atas.
    expect($html)->toMatch('/\.pd-bantu \{[^}]*font-size: \.76rem/');
});
