<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan;
use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranList;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

require_once __DIR__.'/OrchaLengkapiPesertaTest.php';

/**
 * Rombongan yang didaftarkan admin harus menyebut TANGGALNYA.
 *
 * Tanpa itu Orcha menaruhnya di keberangkatan terdekat — pilihan yang
 * kelihatan masuk akal dan karena itu tidak pernah dipertanyakan siapa pun.
 * Rombongan yang sudah sepakat 11–13 Desember lewat WhatsApp tercatat di
 * 27–29 November, dan tanggal yang salah itu mengalir ke kuota, batas
 * pelunasan, serta surat konfirmasinya.
 */
function palsukanRujukanPaket(array $keberangkatan): void
{
    Http::fake([
        '*/rujukan' => Http::response(['data' => [
            'paket_wisata' => [[
                'id' => 7, 'nama' => 'Open Trip Banyuwangi', 'kategori' => 'open_trip',
                'tanggal_berangkat' => '2026-11-27',
                'keberangkatan' => $keberangkatan,
            ]],
            'status_pendaftaran' => ['baru' => 'Baru', 'dp_masuk' => 'DP Masuk'],
            'kategori_paket' => ['open_trip' => 'Open Trip'],
        ]]),
        // 'data' berupa SENARAI, bukan satu objek: daftar pendaftaran
        // menelusurinya per baris, dan objek tunggal membuatnya membaca
        // huruf demi huruf — "Cannot access offset of type string on string".
        '*/pendaftaran*' => Http::response(['data' => [], 'meta' => []]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    cache()->forget('orcha.rujukan');
    cache()->forget('orcha.rab.siap-pendaftaran');
}

/**
 * Rentang tanggal sebagaimana tertulis di pemilih, untuk hari ke-N dari ini.
 *
 * Dipakai bersama tigaRombongan() supaya pernyataan ujinya menyebut kalimat
 * yang sama dengan yang dirender, tanpa menuliskan tanggalnya dua kali.
 */
function labelRomb(int $hari): string
{
    return now()->addDays($hari)->locale('id')->translatedFormat('j F Y');
}

/**
 * @return array<int, array<string, mixed>>
 *
 * Tanggalnya dihitung dari HARI INI, bukan ditulis tetap.
 *
 * Sejak 8 Des 2026 layar Daftarkan Rombongan tidak lagi menawarkan tanggal
 * yang sudah berangkat. Tanggal tetap seperti '2026-12-11' membuat berkas ini
 * hijau sampai tanggal itu lewat, lalu merah selamanya — dan merahnya
 * bercerita tentang pemilih yang kosong, bukan tentang kalender yang bergerak.
 */
function tigaRombongan(): array
{
    return [
        ['id' => 1, 'rentang_tanggal' => labelRomb(14), 'tanggal_berangkat' => now()->addDays(14)->toDateString(),
            'aktif' => true, 'penuh' => false, 'sisa_kursi' => 15],
        ['id' => 2, 'rentang_tanggal' => labelRomb(21), 'tanggal_berangkat' => now()->addDays(21)->toDateString(),
            'aktif' => true, 'penuh' => true, 'sisa_kursi' => 0],
        ['id' => 3, 'rentang_tanggal' => labelRomb(28), 'tanggal_berangkat' => now()->addDays(28)->toDateString(),
            'aktif' => true, 'penuh' => false, 'sisa_kursi' => 20],
    ];
}

/** Rombongan yang sudah pulang: tidak boleh ditawarkan lagi. */
function rombonganLewat(int $id = 8): array
{
    return ['id' => $id, 'rentang_tanggal' => labelRomb(-30), 'tanggal_berangkat' => now()->subDays(30)->toDateString(),
        'aktif' => true, 'penuh' => false, 'sisa_kursi' => 12];
}

/**
 * Kelas kolom pembungkus yang paling dekat SEBELUM sepotong markah.
 *
 * Dipakai memeriksa paket & tanggal benar-benar bersebelahan: keduanya harus
 * jadi kolom separuh baris, bukan dua baris penuh yang bertumpuk.
 */
function kelasKolomSebelum(string $html, string $penanda): string
{
    $titik = strpos($html, $penanda);
    expect($titik)->not->toBeFalse();

    $awal = strrpos(substr($html, 0, $titik), '<div class="col-');
    expect($awal)->not->toBeFalse();

    return substr($html, $awal, strpos($html, '>', $awal) - $awal + 1);
}

/* =================== DAFTARKAN ROMBONGAN =================== */

test('tanggal keberangkatan ikut terkirim saat admin mendaftarkan rombongan', function () {
    palsukanRujukanPaket(tigaRombongan());

    Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        // Yang diuji tanggalnya, bukan tautan RAB-nya — penjaga RAB berdiri
        // sebelum validasi, jadi tanpa pernyataan ini galat yang terbaca
        // cuma rabId. Jalur RAB-nya diuji di OrchaRombonganRabTest.
        ->set('tanpaRab', true)
        ->set('paketId', '7')
        ->set('keberangkatanId', '3')
        ->set('nama', 'Bu Rina')
        ->set('whatsapp', '081234567890')
        ->set('jumlahPeserta', 20)
        ->call('simpan')
        ->assertHasNoErrors();

    Http::assertSent(fn ($r) => $r->method() === 'POST'
        && str_contains($r->url(), '/pendaftaran')
        && ($r->data()['keberangkatan_id'] ?? null) === 3);
});

test('paket bertanggal banyak menolak disimpan tanpa memilih tanggal', function () {
    palsukanRujukanPaket(tigaRombongan());

    // Dibiarkan kosong, Orcha menaruhnya di rombongan terdekat tanpa bertanya.
    Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '7')
        ->set('keberangkatanId', '')
        ->set('nama', 'Bu Rina')
        ->set('whatsapp', '081234567890')
        ->set('jumlahPeserta', 20)
        ->call('simpan')
        ->assertHasErrors(['keberangkatanId']);
});

test('paket bertanggal satu terisi sendiri, tidak ditanyakan', function () {
    // Memilih dari daftar berisi satu pilihan adalah pekerjaan yang tidak
    // menambah apa pun.
    palsukanRujukanPaket([tigaRombongan()[0]]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->assertSet('keberangkatanId', '1');
});

test('ganti paket membuang rombongan milik paket sebelumnya', function () {
    /*
     | Tanpa ini, id rombongan milik paket lama ikut terkirim dan Orcha
     | menolaknya dengan "bukan milik paket ini" — galat yang tidak ada
     | hubungannya dengan apa yang baru saja dilakukan admin.
     */
    palsukanRujukanPaket(tigaRombongan());

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->set('keberangkatanId', '3');

    // Paket yang tidak ada di rujukan: daftarnya kosong, pilihannya dibuang.
    $uji->set('paketId', '99')->assertSet('keberangkatanId', '');
});

test('pilihan tanggal menyebut sisa kursinya', function () {
    palsukanRujukanPaket(tigaRombongan());

    // Admin memilih tanggal sambil tahu mana yang masih muat — tanpa itu ia
    // menyimpan dulu, lalu ditolak Orcha karena penuh.
    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->html();

    expect($isi)
        ->toContain(labelRomb(28))
        ->toContain('sisa 20 kursi')
        ->toContain('penuh');
});

/* ============ TANGGAL YANG SUDAH BERANGKAT ============ */

test('tanggal yang sudah berangkat tidak ditawarkan', function () {
    /*
     | Paket open trip dipakai berulang tahun ke tahun, jadi daftarnya
     | memanjang ke belakang — dan tanggal lama justru berada di ATAS karena
     | diurutkan menaik. Rombongan baru yang masuk ke perjalanan yang sudah
     | pulang tidak pernah terlihat salah: kuotanya terpakai, tagihannya
     | terbit dengan batas pelunasan yang sudah lewat, dan pesertanya tidak
     | ada di manifes mana pun.
     */
    palsukanRujukanPaket([rombonganLewat(), ...tigaRombongan()]);

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->html();

    expect($isi)
        ->not->toContain(labelRomb(-30))
        ->toContain(labelRomb(14))
        ->toContain(labelRomb(28));
});

test('tanggal lewat tidak terisi sendiri meski jadi satu-satunya', function () {
    // Pengisian otomatis ada supaya admin tidak memilih dari daftar berisi
    // satu pilihan. Ia tidak boleh berubah menjadi jalan masuk diam-diam ke
    // tanggal yang justru sedang ditolak.
    palsukanRujukanPaket([rombonganLewat()]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->assertSet('keberangkatanId', '');
});

test('paket yang seluruh tanggalnya lewat mengatakannya', function () {
    /*
     | Pemilih tanggalnya hanya muncul saat ada lebih dari satu pilihan.
     | Tanpa kalimat khusus, paket yang seluruh tanggalnya lewat tampak
     | seperti paket bertanggal tunggal — admin mengisi seluruh borangnya,
     | menyimpan, lalu ditolak Orcha di langkah terakhir.
     */
    palsukanRujukanPaket([rombonganLewat(8), rombonganLewat(9)]);

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->html();

    expect($isi)->toContain('Semua tanggal paket ini sudah lewat');
});

test('paket tanpa tanggal lewat tidak diberi peringatan itu', function () {
    palsukanRujukanPaket(tigaRombongan());

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->html();

    expect($isi)->not->toContain('Semua tanggal paket ini sudah lewat');
});

test('tanggal tanpa keterangan tetap ditawarkan', function () {
    /*
     | Jalur mundur: Orcha versi lama tidak mengirimkan tanggal_berangkat.
     | Menganggapnya sudah lewat berarti seluruh pemilih tanggal mengosong
     | sendiri sesudah Orcha dinaikkan tanpa lemon — kegagalan yang jauh lebih
     | besar daripada satu tanggal lewat yang tetap ditawarkan.
     */
    palsukanRujukanPaket([
        ['id' => 1, 'rentang_tanggal' => 'Tanpa tanggal A', 'aktif' => true, 'penuh' => false, 'sisa_kursi' => 5],
        ['id' => 2, 'rentang_tanggal' => 'Tanpa tanggal B', 'aktif' => true, 'penuh' => false, 'sisa_kursi' => 5],
    ]);

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->html();

    expect($isi)
        ->toContain('Tanpa tanggal A')
        ->toContain('Tanpa tanggal B')
        ->not->toContain('Semua tanggal paket ini sudah lewat');
});

/* ============ PAKET & TANGGAL BERSEBELAHAN ============ */

test('paket dan tanggal berdiri bersebelahan saat tanggalnya ditanyakan', function () {
    /*
     | Keduanya satu keputusan: "trip yang mana". Ditumpuk dua baris penuh,
     | pemilih tanggalnya turun ke bawah lipatan layar laptop — dan isian yang
     | tidak terlihat adalah isian yang dilewati, lalu ditolak saat disimpan.
     */
    palsukanRujukanPaket(tigaRombongan());

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->html();

    /*
     | Yang dijaga BERSEBELAHANNYA, bukan angka pecahannya.
     |
     | Dulu uji ini mengunci 'col-lg-6' di kedua sisi, dan itu menjadikan
     | perbandingan lebar sebagai aturan padahal ia pengukuran: nama paket jauh
     | lebih panjang daripada rentang tanggalnya, jadi 7/5 memuat keduanya
     | sementara 6/6 memotong yang panjang. Uji yang merah hanya karena
     | perbandingannya digeser mengajari orang untuk tidak mengukurnya lagi.
     |
     | Jumlahnya tetap WAJIB 12: dua kolom yang jumlahnya kurang menyisakan
     | lajur kosong di kanan, yang lebih membuat keduanya turun bertumpuk —
     | persis keadaan yang uji ini ada untuk mencegahnya.
     */
    $pecahan = function (string $jarum) use ($isi): int {
        $kelas = kelasKolomSebelum($isi, $jarum);
        expect($kelas)->toMatch('/\bcol-lg-\d+\b/');
        preg_match('/\bcol-lg-(\d+)\b/', $kelas, $cocok);

        return (int) $cocok[1];
    };

    $paket = $pecahan('Paket <span class="dsb-wajib">');
    $tanggal = $pecahan('Tanggal keberangkatan');

    expect($paket + $tanggal)->toBe(12)
        // Masing-masing tetap kolom yang bisa dipakai: 1/11 "bersebelahan"
        // di atas kertas, tetapi pemilihnya tinggal selebar ikon.
        ->and($paket)->toBeGreaterThanOrEqual(4)
        ->and($tanggal)->toBeGreaterThanOrEqual(4)
        // Nama paket yang lebih panjang tidak boleh mendapat lajur yang lebih
        // sempit daripada tanggalnya.
        ->and($paket)->toBeGreaterThanOrEqual($tanggal);
});

test('paket memakai seluruh baris saat tanggalnya tidak ditanyakan', function () {
    // Kolom separuh yang di sebelahnya kosong terbaca seperti isian yang
    // gagal dimuat.
    palsukanRujukanPaket([tigaRombongan()[0]]);

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '7')
        ->html();

    expect(kelasKolomSebelum($isi, 'Paket <span class="dsb-wajib">'))->not->toContain('col-lg-6');
});

/* =================== SARINGAN DAFTAR =================== */

test('daftar pendaftaran bisa disaring per rombongan', function () {
    palsukanRujukanPaket(tigaRombongan());

    /*
     | Manifes tour leader dibentuk dari daftar yang sedang tampil. Saringan
     | per paket membuatnya memuat tiga rombongan sekaligus, dan kelebihannya
     | baru ketahuan di parkiran.
     */
    Livewire::actingAs(adminPeserta())
        ->test(OrchaPendaftaranList::class)
        ->set('filterPaket', '7')
        ->set('filterKeberangkatan', '3');

    Http::assertSent(fn ($r) => str_contains($r->url(), '/pendaftaran')
        && str_contains($r->url(), 'keberangkatan_id=3'));
});

test('ganti paket melepas saringan rombongan paket sebelumnya', function () {
    palsukanRujukanPaket(tigaRombongan());

    // "Paket A + rombongan milik paket B" memulangkan daftar kosong, yang
    // terbaca sebagai data yang hilang.
    Livewire::actingAs(adminPeserta())
        ->test(OrchaPendaftaranList::class)
        ->set('filterPaket', '7')
        ->set('filterKeberangkatan', '3')
        ->set('filterPaket', '9')
        ->assertSet('filterKeberangkatan', '');
});

test('saringan rombongan ikut ke tautan manifes', function () {
    palsukanRujukanPaket(tigaRombongan());

    // Lembar yang dicetak harus memuat rombongan yang sama dengan yang
    // sedang dilihat di layar.
    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaPendaftaranList::class)
        ->set('filterPaket', '7')
        ->set('filterKeberangkatan', '3');

    expect($uji->instance()->saringanTampil())
        ->toHaveKey('keberangkatan_id')
        ->and($uji->instance()->saringanTampil()['keberangkatan_id'])->toBe('3');
});

test('bersihkan saringan ikut melepas rombongan', function () {
    palsukanRujukanPaket(tigaRombongan());

    Livewire::actingAs(adminPeserta())
        ->test(OrchaPendaftaranList::class)
        ->set('filterPaket', '7')
        ->set('filterKeberangkatan', '3')
        ->call('bersihkanSaringan')
        ->assertSet('filterKeberangkatan', '')
        ->assertSet('filterPaket', '');
});

/* ============ TANGGAL YANG TERGAMBAR DI DAFTAR ============ */

/** Satu baris pendaftaran hasil pendaftaran publik, siap dipalsukan. */
/**
 * Tanggal berangkat baris uji: tanggal 11 BULAN DEPAN.
 *
 * Patokannya dipilih begitu karena dua hal sekaligus harus selalu benar:
 * tanggalnya selalu di masa depan — supaya lencananya berbunyi "… hari lagi"
 * dan bukan "berangkat hari ini" — dan rentang 11–13 selalu jatuh di satu
 * bulan yang sama, jadi kalimat rentangnya bisa dirakit tanpa mengurus
 * pergantian bulan.
 *
 * Versi sebelumnya menulis '2026-12-11' tetap. Berkas ini lalu berubah merah
 * SENDIRI pada 11 Des 2026 tanpa ada kode yang disentuh: layarnya benar, hari
 * itu rombongannya memang "berangkat hari ini", sedangkan ujinya menuntut
 * "hari lagi". Sama persisnya dengan jebakan yang sudah diperingatkan di
 * tigaRombongan() di atas.
 */
function berangkatUji(): \Illuminate\Support\Carbon
{
    return now()->addMonthNoOverflow()->startOfMonth()->addDays(10)->startOfDay();
}

/** Kalimat rentang yang dikirim Orcha untuk rombongan itu, mis. "11 – 13 Januari 2027". */
function rentangUji(): string
{
    $mulai = berangkatUji();

    return $mulai->translatedFormat('j').' – '
        .$mulai->copy()->addDays(2)->locale('id')->translatedFormat('j F Y');
}

function barisPendaftaranUji(array $ubah = []): array
{
    return array_merge([
        'id' => 999, 'kode' => 'OT-1711-UV3XZ3', 'nama' => 'Bu Rina',
        'whatsapp' => '081234567890', 'email' => null, 'jumlah_peserta' => 1,
        'nama_paket' => 'Open Trip Banyuwangi',
        'paket' => ['id' => 7, 'nama' => 'Open Trip Banyuwangi', 'titik_jemput' => ['Terminal Jombor Jogja']],
        'keberangkatan_id' => 2,
        'keberangkatan' => ['id' => 2, 'rentang_tanggal' => rentangUji(), 'aktif' => true],
        'tanggal_berangkat' => berangkatUji()->toDateString(),
        'hari_ke_berangkat' => (int) now()->startOfDay()->diffInDays(berangkatUji()),
        'titik_jemput' => 'Terminal Jombor Jogja',
        'status' => 'baru', 'status_label' => 'Baru',
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false, 'peserta_belum_isi' => ['Bu Rina'],
        'dibuat_pada' => '2026-11-17T09:00:00+07:00',
    ], $ubah);
}

/**
 * Nama berawalan 'Rombongan', BUKAN palsukanDaftarPendaftaran().
 *
 * Nama itu sudah dipakai OrchaManifesPaketTest. Penolong uji Pest hidup di
 * ruang nama global, jadi dua berkas senama menjatuhkan SELURUH rangkaian
 * dengan "Cannot redeclare" — dan berkas yang dijalankan sendirian dengan
 * --filter tidak akan pernah menangkapnya.
 */
function palsukanDaftarRombongan(array $baris): void
{
    Http::fake([
        '*/rujukan' => Http::response(['data' => [
            'status_pendaftaran' => ['baru' => 'Baru', 'dp_masuk' => 'DP Masuk'],
            'paket_wisata' => [[
                'id' => 7, 'nama' => 'Open Trip Banyuwangi', 'kategori' => 'open_trip',
                'tanggal_berangkat' => '2026-11-27', 'keberangkatan' => tigaRombongan(),
            ]],
        ]]),
        '*/pendaftaran*' => Http::response(['data' => $baris, 'meta' => ['total' => count($baris)]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    cache()->forget('orcha.rujukan');
}

test('kolom Berangkat menulis rentang rombongan, bukan satu tanggal', function () {
    palsukanDaftarRombongan([barisPendaftaranUji()]);

    /*
     | "11 Des 2026" tidak memberi tahu tripnya sampai kapan, dan pada paket
     | yang menjual beberapa rombongan berdekatan, dua baris bertanggal mirip
     | terbaca seperti salah satunya salah ketik. Kalimatnya kini sama persis
     | dengan yang dibaca pelanggan di website.
     */
    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaPendaftaranList::class)
        ->html();

    expect($isi)->toContain(rentangUji());

    // Hitungan mundurnya tetap ada — itu yang menentukan tindakan hari ini.
    expect($isi)->toContain('hari lagi');
});

test('pendaftaran lama tanpa rombongan tetap menampilkan tanggalnya', function () {
    // Jalur mundur: pendaftaran yang masuk sebelum tabel keberangkatan ada
    // tidak boleh kehilangan tanggalnya hanya karena tidak punya rombongan.
    palsukanDaftarRombongan([barisPendaftaranUji([
        'keberangkatan_id' => null,
        'keberangkatan' => null,
        'tanggal_berangkat' => '2026-09-25',
    ])]);

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaPendaftaranList::class)
        ->html();

    expect($isi)
        ->toContain('25 Sep 2026')
        ->not->toContain('tanggalnya belum ditentukan');
});

test('tanpa tanggal sama sekali, layarnya menyebutkannya apa adanya', function () {
    palsukanDaftarRombongan([barisPendaftaranUji([
        'keberangkatan_id' => null, 'keberangkatan' => null,
        'tanggal_berangkat' => null, 'hari_ke_berangkat' => null,
    ])]);

    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaPendaftaranList::class)
        ->html();

    expect($isi)->toContain('tanggalnya belum ditentukan');
});

test('rentang tanggal di keterangan total tidak patah antara hari dan bulannya', function () {
    /*
     | Terpotret pemilik proyek 24 Des 2026 di kartu Peserta: keterangan di
     | bawah total tagihan membungkus jadi "… dari harga paket tanggal
     | 11 – 12" lalu "Januari 2027" sendirian di baris berikutnya. Hari yang
     | terpisah dari bulannya berhenti terbaca sebagai satu tanggal, dan yang
     | membacanya mengira ada dua keterangan — salah satunya tanpa angka.
     |
     | Diuji pada KELUARANNYA, bukan pada CSS layar: spasi tak-putusnya harus
     | ikut ke mana pun label ini dipakai, dan ia dipakai di tiga tempat
     | (kartu harga, kartu peserta, pita sumber angka).
     */
    palsukanRujukanPaket([
        ['id' => 1, 'rentang_tanggal' => '11 – 12 Januari 2027',
            'tanggal_berangkat' => '2027-01-11',
            'aktif' => true, 'penuh' => false, 'sisa_kursi' => 88,
            'harga' => 675000],
    ]);

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '7')
        ->set('keberangkatanId', '1');

    $label = $uji->instance()->sumberAngkaLabel();

    // Labelnya BENAR-BENAR menyebut tanggalnya — tanpa ini penjaganya lolos
    // hampa atas string kosong, yang memang tidak punya spasi biasa.
    expect($label)->toContain('Januari');
    expect($label)->toContain('harga paket tanggal');

    $tanggal = trim(str_replace('harga paket tanggal', '', $label));

    expect(str_contains($tanggal, ' '))->toBeFalse(
        'rentang tanggalnya masih memakai spasi biasa, jadi ia boleh patah: '.$tanggal,
    );

    expect($tanggal)->toBe("11\u{00A0}–\u{00A0}12\u{00A0}Januari\u{00A0}2027");
});
