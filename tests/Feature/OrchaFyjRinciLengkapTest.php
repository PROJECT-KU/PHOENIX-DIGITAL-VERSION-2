<?php

/*
 | SEMBILAN YANG KURANG DI LAYAR RINCI FIND YOUR JOURNEY — sisi lemon.
 |
 | Audit 2 Jan 2027, atas permintaan pemilik proyek ("apa yang kurang dari
 | find my journey pada halaman detail?"). Tiap uji di sini mengunci satu
 | temuan yang DIBUKTIKAN lebih dulu di kode yang berjalan, bukan didugakan:
 |
 |  1. Kartu "Paket yang cocok" teks murni — tidak ada tautan, tidak ada
 |     tombol, dan daftarkanOrang() tidak menitipkan paketnya, padahal
 |     borangnya SUDAH menerima paket_id sejak jalur Daftar Tunggu.
 |  2. Lencana voucher tidak menyebut nominal maupun tenggat, padahal Orcha
 |     menghitung keduanya dan mengirimkannya ke dua tempat lain.
 |  3. Catatan telepon satu kotak — panggilan kedua menimpa yang pertama.
 |  4. Tidak ada HASIL telepon, jadi yang menolak ditelepon lagi.
 |  5. Jalan buntu saat paketnya belum punya tanggal.
 |  6. Tombol WhatsApp membuka percakapan KOSONG.
 |  7. Voucher dan nomor tidak bisa disalin satu ketuk.
 |  8. Tidak ada lembar cetak.
 |  9. Pil rute kembar di ujungnya.
 |
 | Berkas SENDIRI dengan awalan `rl` di tiap pembantunya: beforeEach Pest
 | berlaku per BERKAS, jadi menumpang pada OrchaFyjTindakLanjutTest akan
 | diam-diam kehilangan penyiapannya.
 */

use App\Livewire\Pages\Admin\Orcha\FindYourJourney\OrchaFyjDetail;
use App\Livewire\Pages\Admin\Orcha\FindYourJourney\OrchaFyjList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function rlAdmin(): User
{
    $role = Role::create(['name' => 'uji-rl-'.uniqid(), 'description' => 'uji']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

function rlPeserta(array $ganti = []): array
{
    return array_replace([
        'id' => 9,
        'voucher' => 'ORCHA-RL0009',
        'nama' => 'Pak Hendra Wijaya',
        'wa' => '081233344455',
        'email' => 'hendra@contoh.test',
        'instansi' => null,
        'jabatan' => null,
        'minat' => ['Pantai & pulau'],
        'rencana' => '< 3 bulan',
        'gathering' => 'Tidak',
        'tipe' => 'The Explorer',
        'jawaban' => 'EEEEE',
        'wilayah' => 'Labuan Bajo & Komodo',
        'tempat' => 'Pulau Padar',
        'rute' => [],
        'alternatif' => [],
        'diisi_pada' => '2026-12-02T07:00:00+00:00',
        'dibuat_pada' => '2026-12-02T07:00:00+00:00',
        'dihubungi_pada' => null,
        'dihubungi_oleh' => null,
        'catatan' => null,
        'hasil' => null,
        'hasil_label' => null,
        'hubungi_lagi_pada' => null,
        'tindak_lanjut' => [],
        'tindak_lanjut_jumlah' => 0,
        'hasil_pilihan' => [
            ['kunci' => 'diangkat', 'label' => 'Diangkat, masih dipikirkan', 'warna' => 'is-biru', 'ikon' => 'bi-telephone-inbound', 'butuh_tanggal' => false],
            ['kunci' => 'minta_dihubungi_lagi', 'label' => 'Minta dihubungi lagi', 'warna' => 'is-kuning', 'ikon' => 'bi-calendar-check', 'butuh_tanggal' => true],
            ['kunci' => 'tidak_diangkat', 'label' => 'Tidak diangkat', 'warna' => 'is-abu', 'ikon' => 'bi-telephone-x', 'butuh_tanggal' => false],
            ['kunci' => 'nomor_salah', 'label' => 'Nomornya salah atau tidak aktif', 'warna' => 'is-merah', 'ikon' => 'bi-telephone-minus', 'butuh_tanggal' => false],
            ['kunci' => 'tidak_berminat', 'label' => 'Tidak berminat', 'warna' => 'is-merah', 'ikon' => 'bi-hand-thumbs-down', 'butuh_tanggal' => false],
            ['kunci' => 'jadi_pesanan', 'label' => 'Jadi pesanan', 'warna' => 'is-hijau', 'ikon' => 'bi-bag-check', 'butuh_tanggal' => false],
        ],
        'voucher_dipakai_pada' => null,
        'voucher_kode_pendaftaran' => null,
        'voucher_berlaku' => true,
        'voucher_sebab' => null,
        'voucher_potongan' => 150000,
        'voucher_bernilai' => true,
        'voucher_aktif' => true,
        'voucher_berlaku_sampai' => '2027-03-02',
        'voucher_sisa_hari' => 60,
        'pesanan_pada' => null,
        'pesanan_kode' => null,
        'jawaban_rinci' => [],
        'paket_cocok' => [],
        'pengisian_lain' => [],
        'pesanan' => [],
    ], $ganti);
}

/** Satu paket yang cocok, lengkap dengan idnya. */
function rlPaket(array $ganti = []): array
{
    return array_replace([
        'id' => 31,
        'uuid' => 'uuid-paket-31',
        'nama' => 'Open Trip Komodo 3H2M',
        'kategori' => 'open_trip',
        'durasi' => '3 hari 2 malam',
        'harga' => 2500000,
        'foto' => null,
        'cocok' => ['Pulau Padar'],
        'berangkat' => ['id' => 77, 'tanggal' => '2027-02-10', 'sisa_kursi' => 6],
    ], $ganti);
}

function rlPalsukan(array $peserta = []): void
{
    /*
     | Tiruan lama DIBUANG lebih dulu — jebakan yang sudah menggigit di repo
     | ini dan menggigit LAGI di berkas ini.
     |
     | Http::fake() yang dipanggil dua kali MENUMPUK stubnya, dan yang cocok
     | PERTAMA yang menang. Jadi uji yang memanggil rlLayar() dua kali dengan
     | muatan berbeda — "paket tanpa tanggal, lalu paket berkursi" — diam-diam
     | menerima muatan PERTAMA pada pemanggilan kedua. Gejalanya menyesatkan:
     | ujinya merah sambil menunjukkan markah yang memang benar untuk muatan
     | yang sedang dipakai, jadi yang dicurigai bladenya, bukan tiruannya.
     */
    Http::clearResolvedInstances();
    app()->forgetInstance(\Illuminate\Http\Client\Factory::class);

    Http::fake([
        '*/find-your-journey/peserta/*' => Http::response(['data' => $peserta ?: rlPeserta()]),
        '*' => Http::response(['data' => $peserta ?: rlPeserta()]),
    ]);
}

function rlLayar(array $peserta = [])
{
    rlPalsukan($peserta);
    $baris = $peserta ?: rlPeserta();

    return Livewire::actingAs(rlAdmin())->test(OrchaFyjDetail::class, ['voucher' => $baris['voucher']]);
}

/*
|--------------------------------------------------------------------------
| 1. Paket yang cocok bisa dibawa ke borang
|--------------------------------------------------------------------------
*/

test('tiap kartu paket punya tombol yang membawa paketnya ke borang', function () {
    /*
     | Cacat terberat audit ini. Keenam kartu paket dulu TEKS MURNI — tidak
     | ada satu pun wire:click di dalamnya — jadi staf yang baru saja membaca
     | "Open Trip Komodo, Rp 2.500.000, berangkat 10 Februari" harus mencari
     | paketnya lagi dengan mengetik namanya di borang. Tiap pengetikan ulang
     | adalah peluang memilih paket yang harganya lain.
     */
    $isi = rlLayar(rlPeserta(['paket_cocok' => [rlPaket()]]))->html();

    // Paket DAN tanggalnya ikut: keduanya sudah diterima borangnya.
    expect($isi)->toContain('wire:click="daftarkanOrang(31, 77)"');
});

test('tanggal yang PENUH tidak ikut dititipkan, paketnya tetap bisa dipilih', function () {
    /*
     | Rombongan lain mungkin dibuka, jadi paketnya tetap boleh dipilih —
     | tetapi tanggal yang sudah penuh tidak boleh terisi sendiri di borang.
     | Borang yang terbuka dengan tanggal penuh memajang pilihan yang akan
     | ditolak saat disimpan, sesudah seluruh borang diisi.
     */
    $paket = rlPaket(['berangkat' => ['id' => 77, 'tanggal' => '2027-02-10', 'sisa_kursi' => 0]]);

    $isi = rlLayar(rlPeserta(['paket_cocok' => [$paket]]))->html();

    expect($isi)->toContain('wire:click="daftarkanOrang(31)"')
        ->and($isi)->not->toContain('daftarkanOrang(31, 77)');
});

test('paket yang dititipkan benar-benar sampai ke borang pendaftaran', function () {
    /*
     | Bukti ujung-ke-ujung, bukan sekadar "tombolnya ada": titipannya dibaca
     | borangnya dan mengisi kotak paket. Tanpa uji ini, titipan yang salah
     | nama kuncinya akan lolos sebagai hijau — dan gejalanya di layar cuma
     | kotak paket yang tetap kosong, tanpa satu pun galat.
     */
    $admin = rlAdmin();
    rlPalsukan(rlPeserta(['paket_cocok' => [rlPaket()]]));

    Livewire::actingAs($admin)
        ->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-RL0009'])
        ->call('daftarkanOrang', 31, 77)
        ->assertRedirect(route('admin.orcha.pendaftaran.daftarkan', ['fyj' => 'ORCHA-RL0009']));

    $titipan = cache()->get(OrchaFyjList::kunciSerahTerima('ORCHA-RL0009'));

    expect($titipan['paket_id'])->toBe('31')
        ->and($titipan['keberangkatan_id'])->toBe('77')
        ->and($titipan['nama'])->toBe('Pak Hendra Wijaya');
});

test('paket yang TIDAK ada di daftar cocok tidak pernah dititipkan', function () {
    /*
     | Muatan Livewire bisa dikirim tanpa pernah melewati layar mana pun, dan
     | paket yang tidak pernah muncul sebagai "cocok" tidak boleh terisi di
     | borang hanya karena idnya ditebak. Tidak digagalkan — borangnya tetap
     | terbuka dengan nama dan nomor — karena paketnya bisa saja baru ditarik
     | dari tayangan sedetik sebelum tombolnya ditekan.
     */
    $admin = rlAdmin();
    rlPalsukan(rlPeserta(['paket_cocok' => [rlPaket()]]));

    Livewire::actingAs($admin)
        ->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-RL0009'])
        ->call('daftarkanOrang', 999, 888);

    $titipan = cache()->get(OrchaFyjList::kunciSerahTerima('ORCHA-RL0009'));

    expect($titipan)->not->toHaveKey('paket_id')
        ->and($titipan['nama'])->toBe('Pak Hendra Wijaya');
});

test('tanggal dari paket LAIN tidak ikut dititipkan', function () {
    // exists saja tidak cukup di sisi Orcha, dan di sini pun tidak: tanggal
    // milik paket lain akan dibuang diam-diam oleh borangnya, dan kotak
    // tanggal kosong terbaca "admin lupa memilih".
    $admin = rlAdmin();
    rlPalsukan(rlPeserta(['paket_cocok' => [rlPaket()]]));

    Livewire::actingAs($admin)
        ->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-RL0009'])
        ->call('daftarkanOrang', 31, 12345);

    $titipan = cache()->get(OrchaFyjList::kunciSerahTerima('ORCHA-RL0009'));

    expect($titipan['paket_id'])->toBe('31')
        ->and($titipan)->not->toHaveKey('keberangkatan_id');
});

/*
|--------------------------------------------------------------------------
| 2. Nilai dan tenggat voucher
|--------------------------------------------------------------------------
*/

test('lencana voucher menyebut nominal DAN tanggal tenggatnya', function () {
    /*
     | Lencana lama cuma berkata "Vouchernya masih bisa dipakai". Staf
     | menjanjikan "ada potongan untuk Bapak" tanpa tahu berapa, dan tidak
     | bisa menyebut tenggat kepada orang yang vouchernya tinggal tiga hari.
     */
    $isi = rlLayar()->html();

    expect($isi)->toContain('Potongan Rp 150.000')
        ->and($isi)->toContain('Berlaku sampai')
        ->and($isi)->toContain('60 hari lagi');
});

test('nominal yang belum disetel disebut apa adanya, bukan Rp 0', function () {
    /*
     | Nol di config berarti PEMILIK BELUM MENETAPKAN nilainya — bukan
     | potongan nol rupiah. Lencana "Potongan Rp 0" adalah janji yang lebih
     | buruk daripada tidak menyebut potongan sama sekali.
     */
    $isi = rlLayar(rlPeserta(['voucher_bernilai' => false, 'voucher_potongan' => 0]))->html();

    expect($isi)->toContain('Nominal potongannya belum disetel')
        ->and($isi)->not->toContain('Potongan Rp 0');
});

test('tenggat yang tinggal seminggu ditandai merah', function () {
    // Tujuh hari terakhir: yang menentukan apakah potongan itu masih layak
    // dijanjikan lewat telepon hari ini.
    $isi = rlLayar(rlPeserta(['voucher_sisa_hari' => 3]))->html();

    expect($isi)->toContain('dsb-lencana is-merah');
});

/*
|--------------------------------------------------------------------------
| 3 & 4. Riwayat panggilan dan hasilnya
|--------------------------------------------------------------------------
*/

test('riwayat panggilan digambar, terbaru lebih dulu', function () {
    /*
     | "Sudah tiga kali tidak diangkat" mengubah keputusan — berhenti
     | menelepon, ganti nomor, kirim WhatsApp saja — dan keterangan itu hanya
     | ada kalau ketiganya masih tersimpan.
     */
    $isi = rlLayar(rlPeserta([
        'tindak_lanjut_jumlah' => 2,
        'tindak_lanjut' => [
            ['id' => 2, 'hasil' => 'diangkat', 'hasil_label' => 'Diangkat, masih dipikirkan',
                'catatan' => 'Tertarik Labuan Bajo', 'hubungi_lagi_pada' => null,
                'oleh' => 'Rina', 'pada' => '2027-01-02T03:00:00+00:00'],
            ['id' => 1, 'hasil' => 'tidak_diangkat', 'hasil_label' => 'Tidak diangkat',
                'catatan' => 'Coba lagi sore', 'hubungi_lagi_pada' => null,
                'oleh' => 'Budi', 'pada' => '2027-01-01T03:00:00+00:00'],
        ],
    ]))->html();

    expect($isi)->toContain('Riwayat panggilan (2)')
        ->and($isi)->toContain('Tertarik Labuan Bajo')
        ->and($isi)->toContain('Coba lagi sore');

    // Urutannya ikut diperiksa: yang terbaru harus muncul lebih dulu di
    // markahnya, bukan sekadar ada di halaman.
    expect(strpos($isi, 'Tertarik Labuan Bajo'))->toBeLessThan(strpos($isi, 'Coba lagi sore'));
});

test('mencatat panggilan mengirim hasilnya ke jalur tindak-lanjut', function () {
    rlPalsukan();

    Livewire::actingAs(rlAdmin())
        ->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-RL0009'])
        ->call('bukaTindakLanjut')
        ->set('tlHasil', 'tidak_diangkat')
        ->set('tlCatatan', 'Nada sambung, tidak diangkat')
        ->call('simpanTindakLanjut')
        ->assertHasNoErrors();

    Http::assertSent(function ($permintaan) {
        return str_contains($permintaan->url(), '/find-your-journey/peserta/ORCHA-RL0009/tindak-lanjut')
            && $permintaan->method() === 'POST'
            && $permintaan['hasil'] === 'tidak_diangkat'
            && $permintaan['catatan'] === 'Nada sambung, tidak diangkat';
    });
});

test('catatan panggilan tidak hilang gara-gara panelnya ditutup lebih dulu', function () {
    /*
     | Cacat yang sudah pernah lolos DUA KALI di repo ini (Daftar Tunggu, lalu
     | catatan FYJ): tutup…() mengosongkan propertinya, jadi membacanya
     | sesudah itu mengirimkan panggilan tanpa catatan — tiap penyimpanan
     | menghapus apa yang baru saja diketik, tanpa satu pun galat.
     */
    rlPalsukan();

    $layar = Livewire::actingAs(rlAdmin())
        ->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-RL0009'])
        ->call('bukaTindakLanjut')
        ->set('tlHasil', 'diangkat')
        ->set('tlCatatan', 'Anggarannya 2 juta per orang')
        ->call('simpanTindakLanjut');

    // Panelnya memang tertutup dan kotaknya bersih…
    $layar->assertSet('tlBuka', false)->assertSet('tlCatatan', '');

    // …tapi yang terkirim tetap teks yang diketik.
    Http::assertSent(fn ($p) => ($p['catatan'] ?? null) === 'Anggarannya 2 juta per orang');
});

test('minta dihubungi lagi ditolak tanpa tanggalnya, dan pesannya menyebut medannya', function () {
    /*
     | Divalidasi DI LEMON juga, bukan diserahkan ke Orcha seluruhnya:
     | penolakan dari Orcha sampai sebagai toast merah yang hilang sendiri,
     | sedangkan yang perlu dilihat admin adalah medan MANA yang kurang — dan
     | ia sedang memegang telepon.
     */
    rlPalsukan();

    Livewire::actingAs(rlAdmin())
        ->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-RL0009'])
        ->call('bukaTindakLanjut')
        ->set('tlHasil', 'minta_dihubungi_lagi')
        ->set('tlTanggal', '')
        ->call('simpanTindakLanjut')
        ->assertHasErrors(['tlTanggal' => 'required']);

    Http::assertNotSent(fn ($p) => str_contains($p->url(), '/tindak-lanjut'));
});

test('tanggal saran TIDAK ikut terkirim kalau hasilnya tidak menuntutnya', function () {
    /*
     | Panel dibuka dengan saran tanggal seminggu lagi supaya kotaknya tidak
     | dilewati. Tapi saran yang ikut terkirim pada hasil "tidak berminat"
     | akan memanggil orangnya kembali ke daftar telepon — tepat yang
     | dihindari dengan mencatat hasilnya.
     */
    rlPalsukan();

    Livewire::actingAs(rlAdmin())
        ->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-RL0009'])
        ->call('bukaTindakLanjut')
        ->set('tlHasil', 'tidak_berminat')
        ->call('simpanTindakLanjut');

    Http::assertSent(fn ($p) => str_contains($p->url(), '/tindak-lanjut')
        && $p['hubungi_lagi_pada'] === null);
});

test('hasil di luar daftar ditolak sebelum menyentuh jaringan', function () {
    rlPalsukan();

    Livewire::actingAs(rlAdmin())
        ->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-RL0009'])
        ->call('bukaTindakLanjut')
        ->set('tlHasil', 'ga-minat')
        ->call('simpanTindakLanjut')
        ->assertHasErrors('tlHasil');

    Http::assertNotSent(fn ($p) => str_contains($p->url(), '/tindak-lanjut'));
});

test('pilihan hasil punya cadangan saat Orcha tidak mengirimkannya', function () {
    /*
     | Daftar yang KOSONG membuat pemilihnya tergambar tanpa satu pun pilihan,
     | dan admin membaca itu sebagai "fitur ini rusak". Keadaannya nyata:
     | muatan yang gagal dimuat memulangkan larik kosong, bukan galat.
     */
    $layar = rlLayar(rlPeserta(['hasil_pilihan' => []]));

    $isi = $layar->call('bukaTindakLanjut')->html();

    expect($isi)->toContain('Minta dihubungi lagi')
        ->and($isi)->toContain('Nomornya salah atau tidak aktif');
});

test('pilihan dan tanggal tergambar TERISI dari server, bukan kosong', function () {
    /*
     | Ketahuan dari potret, bukan dari penalaran. Livewire tidak menuliskan
     | atribut `selected` maupun `value` dari propertinya saat menggambar di
     | server — ia menyetelnya lewat JS sesudah halaman hidup. Jadi tiap
     | penggambaran ulang mengirimkan <select> yang kembali ke pilihan pertama
     | dan <input type=date> yang kosong.
     |
     | Gejalanya menyesatkan: medan tanggal MUNCUL (server tahu hasilnya)
     | sementara kotak pilihnya tampak "Pilih hasilnya…" — yang terbaca
     | "borang ini rusak", bukan "nilainya belum tergambar".
     */
    $isi = rlLayar()
        ->call('bukaTindakLanjut')
        ->set('tlHasil', 'minta_dihubungi_lagi')
        ->html();

    expect($isi)->toContain('value="minta_dihubungi_lagi" selected');

    // Saran tanggalnya seminggu lagi, dan ia harus TERLIHAT: kotak tanggal
    // kosong di layar yang dipakai sambil menelepon adalah kotak yang dilewati.
    expect($isi)->toContain('value="'.now()->addWeek()->toDateString().'"');
});

test('hasil telepon terakhir tampil di kepala halaman, bukan kunci mentahnya', function () {
    // Kunci mentah ('tidak_berminat') pernah bocor ke layar di fitur lain di
    // repo ini, dan yang membacanya menyangka datanya rusak.
    $isi = rlLayar(rlPeserta([
        'hasil' => 'tidak_berminat',
        'hasil_label' => 'Tidak berminat',
    ]))->html();

    expect($isi)->toContain('Tidak berminat')
        ->and($isi)->not->toContain('>tidak_berminat<');
});

test('janji yang sudah terlewat disebut TERLAMBAT, bukan sekadar dijadwalkan', function () {
    /*
     | Janji kemarin yang terlewat tidak menjadi tidak perlu ditelepon — ia
     | menjadi terlambat, dan kalimat yang sama untuk keduanya membuat yang
     | terlambat tidak pernah dikenali.
     */
    $isi = rlLayar(rlPeserta([
        'hasil' => 'minta_dihubungi_lagi',
        'hubungi_lagi_pada' => now()->subDays(3)->toDateString(),
    ]))->html();

    expect($isi)->toContain('Mestinya dihubungi');

    $belum = rlLayar(rlPeserta([
        'hasil' => 'minta_dihubungi_lagi',
        'hubungi_lagi_pada' => now()->addDays(5)->toDateString(),
    ]))->html();

    expect($belum)->toContain('Dihubungi lagi')
        ->and($belum)->not->toContain('Mestinya dihubungi');
});

/*
|--------------------------------------------------------------------------
| 5. Jalan keluar saat tanggalnya belum dibuka
|--------------------------------------------------------------------------
*/

test('paket tanpa tanggal menawarkan daftar tunggu, yang berkursi tidak', function () {
    /*
     | Kartunya dulu menyebut "tanggal berangkatnya belum dibuka" dengan jujur
     | lalu BERHENTI — dan prospek yang destinasinya belum punya keberangkatan
     | hilang begitu saja, padahal ia justru yang paling pantas dikabari saat
     | tanggalnya dibuka.
     */
    $kosong = rlLayar(rlPeserta([
        'paket_cocok' => [rlPaket(['berangkat' => null])],
    ]))->html();

    expect($kosong)->toContain('masukkanDaftarTunggu(31)');

    // Yang masih ada kursinya TIDAK menawarkannya: mendaftar langsung lebih
    // baik daripada mengantre untuk kursi yang sudah tersedia.
    $ada = rlLayar(rlPeserta(['paket_cocok' => [rlPaket()]]))->html();

    expect($ada)->not->toContain('masukkanDaftarTunggu');
});

test('tanggal yang penuh tetap menawarkan daftar tunggu', function () {
    $isi = rlLayar(rlPeserta([
        'paket_cocok' => [rlPaket(['berangkat' => ['id' => 77, 'tanggal' => '2027-02-10', 'sisa_kursi' => 0]])],
    ]))->html();

    expect($isi)->toContain('masukkanDaftarTunggu(31, 77)');
});

test('masuk daftar tunggu mengirim nama, nomor, dan asal vouchernya', function () {
    rlPalsukan(rlPeserta(['paket_cocok' => [rlPaket(['berangkat' => null])]]));

    Livewire::actingAs(rlAdmin())
        ->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-RL0009'])
        ->call('masukkanDaftarTunggu', 31);

    Http::assertSent(function ($permintaan) {
        return str_contains($permintaan->url(), '/daftar-tunggu')
            && $permintaan->method() === 'POST'
            && $permintaan['travel_package_id'] === 31
            && $permintaan['whatsapp'] === '081233344455'
            && $permintaan['jumlah_peserta'] === 1
            // Asalnya ikut: antrean tanpa asal tidak bisa dijelaskan kepada
            // orang yang menerima teleponnya bulan depan.
            && str_contains((string) $permintaan['catatan'], 'ORCHA-RL0009')
            && str_contains((string) $permintaan['catatan'], 'Pulau Padar');
    });
});

test('tanpa nomor WhatsApp, daftar tunggu ditolak dengan sebabnya', function () {
    /*
     | Daftar tunggu dibangun untuk MENGABARI orang saat tanggalnya dibuka,
     | dan baris tanpa nomor adalah janji yang tidak akan pernah ditepati.
     | Ditolak di sini dengan kalimat yang menyebut sebabnya; ditolak di
     | Orcha, yang sampai ke admin cuma "whatsapp wajib diisi".
     */
    rlPalsukan(rlPeserta(['wa' => '', 'paket_cocok' => [rlPaket(['berangkat' => null])]]));

    Livewire::actingAs(rlAdmin())
        ->test(OrchaFyjDetail::class, ['voucher' => 'ORCHA-RL0009'])
        ->call('masukkanDaftarTunggu', 31)
        ->assertDispatched('toast-error');

    Http::assertNotSent(fn ($p) => str_contains($p->url(), '/daftar-tunggu')
        && $p->method() === 'POST');
});

test('tidak ada paket yang cocok: kartunya MENGGANTIKAN, tidak menghilang', function () {
    /*
     | Kartunya dulu hilang seluruhnya, dan hilangnya menyesatkan dua arah:
     | staf tidak bisa membedakan "belum dicocokkan" dari "sudah dicocokkan,
     | memang tidak ada", dan prospeknya tidak punya langkah berikutnya.
     */
    $isi = rlLayar(rlPeserta(['paket_cocok' => []]))->html();

    expect($isi)->toContain('Belum ada paket yang cocok')
        ->and($isi)->toContain('Pulau Padar');
});

/*
|--------------------------------------------------------------------------
| 6–9. WhatsApp berpesan, salin, cetak, pil rute kembar
|--------------------------------------------------------------------------
*/

test('tombol WhatsApp membawa pesan yang sudah tertulis', function () {
    /*
     | Tombolnya dulu membuka percakapan KOSONG, padahal layar ini tahu nama
     | orangnya, kode vouchernya, destinasi impiannya, dan nominal
     | potongannya — lalu staf mengetik ulang semuanya, tiap kali, pada
     | perbuatan yang paling sering dilakukan di halaman ini.
     */
    $layar = rlLayar();
    $isi = $layar->html();

    expect($isi)->toContain('wa.me/6281233344455?text=');

    $pesan = $layar->instance()->pesanWa(rlPeserta());

    expect($pesan)->toContain('Halo Kak Pak')       // panggilan dari kata pertama namanya
        ->and($pesan)->toContain('Pulau Padar')
        ->and($pesan)->toContain('ORCHA-RL0009')
        ->and($pesan)->toContain('Rp 150.000');
});

test('pesan WhatsApp TIDAK menjanjikan potongan yang nominalnya belum disetel', function () {
    // Kodenya tetap disebut — ia yang dibutuhkan nanti — potongannya tidak.
    $pesan = rlLayar()->instance()->pesanWa(rlPeserta([
        'voucher_bernilai' => false,
        'voucher_potongan' => 0,
    ]));

    expect($pesan)->toContain('ORCHA-RL0009')
        ->and($pesan)->not->toContain('potongan');
});

test('pesan WhatsApp tidak menyebut voucher yang sudah hangus', function () {
    $pesan = rlLayar()->instance()->pesanWa(rlPeserta([
        'voucher_berlaku' => false,
        'voucher_sebab' => 'Sudah kedaluwarsa',
    ]));

    expect($pesan)->not->toContain('ORCHA-RL0009')
        ->and($pesan)->toContain('Pulau Padar');
});

test('nomor kosong tidak menghasilkan tombol WhatsApp ke nomor hampa', function () {
    // Tombol yang membuka percakapan ke nomor hampa membuat staf mengira
    // pesannya terkirim.
    $isi = rlLayar(rlPeserta(['wa' => '']))->html();

    expect($isi)->not->toContain('wa.me/');
});

test('kode voucher dan nomornya bisa disalin satu ketuk', function () {
    /*
     | Keduanya diketik ulang di tempat lain: kodenya ke borang pendaftaran
     | (satu huruf salah = potongannya gagal di langkah terakhir), nomornya ke
     | WhatsApp di ponsel yang lain (satu angka salah = menelepon orang asing).
     */
    $isi = rlLayar()->html();

    expect($isi)->toContain('fyj-salin')
        ->and($isi)->toContain('fyj-salin-teks')
        // Jalan mundur WAJIB: halaman admin dibuka juga lewat alamat LAN
        // (http), dan di konteks tak aman navigator.clipboard TIDAK ADA.
        ->and($isi)->toContain('execCommand');
});

test('ada lembar cetak, dan cetakannya membuang tombol', function () {
    $isi = rlLayar()->html();

    expect($isi)->toContain('window.print()')
        ->and($isi)->toContain('@media print');

    // Yang dicetak bahan bicaranya, bukan tangkapan layar aplikasi.
    $cetak = substr($isi, strpos($isi, '@media print'));

    expect($cetak)->toContain('.fyj-rinci .fyj-bilah')
        ->and($cetak)->toContain('.fyj-rinci .fyj-paket-aksi');
});

test('bilah perbuatan berdiri sebagai kartunya sendiri, bukan di dalam kepala', function () {
    /*
     | Permintaan pemilik proyek sesudah memotret kepalanya: "di buat card
     | sendiri saja seperti pendaftaran trip".
     |
     | Diperiksa lewat DOM, bukan lewat pencarian teks: kelas dsb-hero-aksi
     | tetap ADA di halaman ini — lembar gaya dasbor yang disertakan memuat
     | aturannya — jadi penjaga berbentuk "tidak memuat string" akan merah
     | selamanya tanpa ada yang salah. Yang ditanyakan di sini LETAK
     | tombolnya, dan letak cuma bisa dijawab oleh pohonnya.
     */
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.rlLayar()->html());
    $x = new DOMXPath($dom);

    $diBilah = $x->query(
        '//div[contains(concat(" ", normalize-space(@class), " "), " orcha-bilah-isi ")]'
        .'//*[contains(normalize-space(.), "Daftarkan jadi pesanan")]'
    );
    expect($diBilah->length)->toBeGreaterThan(0,
        'Tombol utamanya harus ada di dalam bilah perbuatan.');

    $diKepala = $x->query('//header//*[contains(normalize-space(.), "Daftarkan jadi pesanan")]');
    expect($diKepala->length)->toBe(0,
        'Tombol perbuatan tidak boleh tinggal di dalam kepala lagi.');

    // Kartunya memakai kelas BERSAMA, bukan bentuk yang dikarang di berkas
    // ini: Detail Pendaftaran, Detail Sewa, Pembagian, dan Detail Pesan
    // sudah memakai .orcha-bilah, dan aturan "empat tombol dua-dua" yang
    // sudah diukur di sana baru berlaku kalau namanya sama.
    $kartu = $x->query('//div[contains(concat(" ", normalize-space(@class), " "), " orcha-bilah ")]');
    expect($kartu->length)->toBe(1);
    expect($kartu->item(0)->getAttribute('class'))->toContain('dsb-kartu');
});

test('keempat perbuatan tetap ada sesudah pindah kartu', function () {
    /*
     | Memindahkan blok markup adalah tempat tombol hilang tanpa bersuara —
     | satu penutup div yang meleset dan satu tombol ikut terpotong. Penjaga
     | ini menghitungnya di dalam bilahnya.
     */
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.rlLayar()->html());
    $x = new DOMXPath($dom);

    $anak = $x->query(
        '//div[contains(concat(" ", normalize-space(@class), " "), " orcha-bilah-isi ")]'
        .'/*[self::a or self::button]'
    );
    expect($anak->length)->toBe(4);

    $teks = [];
    foreach ($anak as $n) {
        $teks[] = preg_replace('/\s+/', ' ', trim($n->textContent));
    }

    expect($teks[0])->toContain('Daftar peserta')
        ->and($teks[1])->toContain('Chat WhatsApp')
        ->and($teks[2])->toContain('Cetak lembar telepon')
        ->and($teks[3])->toContain('Daftarkan jadi pesanan');
});

test('tiap nama tombol punya bentuk pendeknya, dan ambangnya ditulis', function () {
    /*
     | Cacat nyata yang ditemukan putaran ini dan TIDAK tertangkap ketujuh
     | angka: .dsb-tombol memakai white-space: nowrap, jadi nama yang
     | kepanjangan cuma keluar dari tepi tombolnya — tingginya tetap 44px,
     | tidak ada elipsis, dan scrollWidth pun sama dengan clientWidth karena
     | tombolnya overflow: visible. Di layar 1280 bersidebar (bilahnya
     | 880px, tiap tombol 206px) "Daftarkan jadi pesanan" butuh 217px.
     |
     | Penjaga ini mengunci BENTUK PENDEKNYA ada, bukan lebarnya — lebar
     | cuma bisa dijawab peramban. Yang dijaga: nama panjang tidak pernah
     | berdiri sendiri tanpa penggantinya.
     */
    $isi = rlLayar()->html();

    // Tiga pita nama, dan ambangnya DIUKUR (lihat komentar di blade).
    expect($isi)->toContain('fyj-kata-penuh')
        ->and($isi)->toContain('fyj-kata-potong')
        ->and($isi)->toContain('fyj-kata-lebar')
        ->and($isi)->toContain('fyj-kata-sempit');

    // Bentuk pendek tiap tombol, supaya tidak ada yang dihapus diam-diam.
    expect($isi)->toContain('>Kembali<')
        ->and($isi)->toContain('>WhatsApp<')
        ->and($isi)->toContain('>Cetak lembar<')
        ->and($isi)->toContain('>Jadikan pesanan<')
        ->and($isi)->toContain('>Daftarkan<');

    // Ambangnya memakai @container, bukan lebar LAYAR: bilah pada layar
    // 1200px lebih sempit daripada bilah pada layar 1100px, sebab sidebar
    // 300px baru muncul mulai 1200.
    expect($isi)->toContain('@container bilah-aksi (min-width: 60rem)')
        ->and($isi)->toContain('@container bilah-aksi (max-width: 59.98rem)');
});

test('tombol tindak lanjut tersusun kisi, tidak meninggalkan separuh baris kosong', function () {
    /*
     | Dipotret pemilik proyek: "masih ada space kosong". Di kartu selebar
     | 359px (lajur kanan pada layar 1280), ketiga tombolnya berjumlah 470px
     | sehingga "Catat panggilan" berdiri sendirian di baris pertama dengan
     | LUBANG 145px di kanannya.
     |
     | Tiga tombol berlebar sewajarnya tidak punya susunan MENGALIR yang
     | rata — yang bisa rata cuma kisi. Bentuknya: tindakan utama selebar
     | kartu, dua pendamping berbagi baris di bawahnya.
     |
     | Susunan anaknya berubah-ubah (tombol utama hilang saat panel catat
     | panggilan terbuka; "Tulis catatan" hilang saat panel catatan
     | terbuka), jadi dua aturan :has() menjaga anak terakhir yang akan
     | tertinggal sendirian ikut melebar penuh. Keempat susunannya sudah
     | diukur di peramban: tidak satu pun menyisakan separuh baris.
     */
    $isi = rlLayar()->html();

    expect($isi)->toContain('.fyj-rinci .fyj-lanjut-aksi {')
        ->and($isi)->toContain('grid-template-columns: repeat(2, minmax(0, 1fr))')
        // Tindakan utama selebar kartu: ia bukan salah satu dari tiga
        // pilihan setara.
        ->and($isi)->toContain('.fyj-rinci .fyj-lanjut-aksi > .dsb-tombol.is-utama { grid-column: 1 / -1; }');

    // Dua penjaga "jangan sendirian di separuh baris".
    expect($isi)->toContain(':has(> .dsb-tombol.is-utama):has(> :nth-child(2):last-child)')
        ->and($isi)->toContain(':not(:has(> .dsb-tombol.is-utama)):has(> :nth-child(1):last-child)');

    // Satu kolom di kartu sempit — ambangnya DIUKUR, dan patokannya lebar
    // KARTU, bukan lebar layar: kartu ini 315px pada layar 390 tapi 359px
    // pada layar 1280.
    expect($isi)->toContain('container-name: lanjut')
        ->and($isi)->toContain('@container lanjut (max-width: 21rem)');

    // Simpan melar, Batal seukuran katanya: kisi sama lebar tidak cukup
    // untuk "Simpan panggilan" (butuh 166,5px di sel 152,5px).
    expect($isi)->toContain('grid-template-columns: minmax(0, 1fr) auto');
});

test('baris lencana kepala benar-benar memakai flex, bukan d-block Bootstrap', function () {
    /*
     | Dipotret pemilik proyek: "masih kurang rapi". Sebabnya bukan jaraknya
     | melainkan bahwa aturan tata letaknya TIDAK PERNAH JALAN.
     |
     | Wadahnya ditulis <span class="d-block fyj-lencana-kepala">, dan
     | Bootstrap menulis .d-block { display: block !important }. Tanda seru
     | itu mengalahkan display: flex milik .fyj-lencana-kepala, jadi seluruh
     | blok aturannya — termasuk gap 18px/10px yang komentarnya menjelaskan
     | panjang lebar — mati tanpa bersuara. Terukur sebelum diperbaiki:
     | display=block, jarak antar pil 4px (itu spasi teks, bukan gap), dan
     | jarak antar baris 0.
     |
     | Penjaganya memeriksa KELAS di markup, bukan display: display cuma
     | bisa dijawab peramban, sedangkan yang merusaknya satu kata di kelas.
     */
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.rlLayar()->html());
    $x = new DOMXPath($dom);

    $baris = $x->query('//span[contains(concat(" ", normalize-space(@class), " "), " fyj-lencana-kepala ")]');
    expect($baris->length)->toBe(1);

    $kelas = ' '.preg_replace('/\s+/', ' ', trim($baris->item(0)->getAttribute('class'))).' ';
    // TANPA argumen kedua. `toContain` variadik: argumen kedua dibaca
    // sebagai jarum KEDUA, bukan pesan — dan `not` atas dua jarum lolos
    // begitu salah satunya tidak ada, jadi penjaganya hijau selamanya.
    // Terbukti putaran ini: mutasi d-block sempat LOLOS.
    expect($kelas)->not->toContain(' d-block ');

    // Jarak barisnya baru berarti kalau wadahnya memang flex.
    $isi = rlLayar()->html();
    expect($isi)->toContain('.fyj-rinci .fyj-lencana-kepala { display: flex;');
});

test('tombol salin kode tidak menimpa hurufnya sendiri', function () {
    /*
     | Pil kode voucher tergambar 28,3px di antara pil-pil 26px dan
     | menjulang 2px di tengah barisnya — bagian kedua dari "kurang rapi".
     |
     | Sebabnya satu shorthand. `font: inherit` menulis ulang EMPAT hal,
     | dan ketiga yang tidak dimaksudkan semuanya terukur salah:
     |   font-size   -> 14,4px, menimpa .fyj-kode (.8rem = 12,8px)
     |   font-family -> huruf badan, menimpa monospace punya .orcha-kode
     |   font-weight -> 400, menimpa 700 punya .orcha-kode
     |
     | Monospace bukan selera di sini: kode ini DIBACAKAN lewat telepon,
     | dan di huruf badan 0 dan O sulit dibedakan.
     */
    $isi = rlLayar()->html();

    // Yang diperiksa BLOK aturannya, bukan seluruh halaman: `font: inherit`
    // sah dan dipakai di tempat lain (lembar gaya bersama, dan tombol salin
    // nomor yang memang harus sebesar teks di sekitarnya). Larangan
    // sehalaman akan merah karena aturan orang lain — dan sempat begitu
    // dalam putaran ini.
    preg_match('/\.fyj-rinci \.fyj-salin \{(.*?)\}/s', $isi, $blok);

    expect($blok)->not->toBeEmpty();

    // Tidak ada satu pun pewarisan huruf di blok ini — tanpa argumen kedua,
    // lihat catatan di penjaga d-block. .orcha-kode sudah menentukan
    // keluarga dan ketebalan, .fyj-kode sudah menentukan ukuran.
    expect($blok[1])->not->toContain('font: inherit;');
    expect($blok[1])->not->toContain('font-size: inherit;');
    expect($blok[1])->not->toContain('font-family: inherit;');
    expect($blok[1])->not->toContain('font-weight: inherit;');

    // Tombol salin NOMOR sebaliknya memang harus sebesar teks di sekitarnya,
    // jadi di sana pewarisannya disebut satu per satu — bukan lewat
    // shorthand yang ikut membawa tiga hal lain.
    preg_match('/\.fyj-rinci \.fyj-salin-teks \{(.*?)\}/s', $isi, $teks);
    expect($teks)->not->toBeEmpty();
    expect($teks[1])->toContain('font-size: inherit;');
    expect($teks[1])->not->toContain('font: inherit;');
});

test('lencana panjang boleh pecah dua baris di lebar ponsel', function () {
    /*
     | Cacat yang sebelumnya cuma tercatat di RENCANA, dan ikut ditutup di
     | sini karena aturannya berada di blok yang sama: .dsb-lencana memakai
     | white-space: nowrap, dan sebagai anak flex ia MENYUSUT sampai selebar
     | petaknya lalu hurufnya terpotong — "Berlaku sampai 29 Mar 2027 · 87
     | hari lag" di 390px. Yang terpotong tanggal kedaluwarsa voucher, yaitu
     | angka yang dibacakan staf lewat telepon.
     |
     | Kode vouchernya SENGAJA tidak ikut: nomor yang patah di tengah
     | dibacakan salah. Karena itu pemilihnya menyebut .dsb-lencana, bukan
     | semua anak.
     */
    $isi = rlLayar()->html();

    expect($isi)->toContain('.fyj-rinci .fyj-lencana-kepala > .dsb-lencana {')
        ->and($isi)->toContain('white-space: normal;');
});

test('pil rute tidak kembar saat singgahan terakhir = wilayah tujuan', function () {
    /*
     | Nit lama yang akhirnya ditutup. Dua pil kembar bersebelahan terbaca
     | sebagai "datanya rusak", bukan sebagai "memang berhenti di situ".
     */
    $rapi = rlLayar()->instance()->ruteRapi(
        ['Bali', 'Lombok', 'Labuan Bajo & Komodo'],
        'Labuan Bajo & Komodo',
    );

    expect($rapi)->toBe(['Bali', 'Lombok']);
});

test('rute yang sungguh kembali ke kota yang sama tetap utuh', function () {
    /*
     | Yang dibuang hanya pengulangan BERURUTAN. Rute yang kembali ke kota
     | yang sama di tengah perjalanan adalah rute yang sah, dan menghapus
     | singgahan keduanya akan memendekkan perjalanan yang sebenarnya.
     */
    $rapi = rlLayar()->instance()->ruteRapi(['Bali', 'Lombok', 'Bali', 'Sumbawa'], null);

    expect($rapi)->toBe(['Bali', 'Lombok', 'Bali', 'Sumbawa']);
});

test('singgahan kembar berurutan dibuang walau bukan di ujungnya', function () {
    $rapi = rlLayar()->instance()->ruteRapi(['Bali', 'Bali', 'Lombok'], null);

    expect($rapi)->toBe(['Bali', 'Lombok']);
});

/*
|--------------------------------------------------------------------------
| Akibatnya di DAFTAR: hasil telepon mengubah siapa yang ditelepon
|--------------------------------------------------------------------------
|
| Mencatat hasil tidak menolong siapa pun kalau daftarnya tetap menampilkan
| semua orang dengan bentuk yang sama. Dua hal yang membuatnya berguna, dan
| keduanya diuji di sini: tab yang memunculkan janji pada harinya, dan
| lencana hasil di barisnya supaya yang sudah menolak terlihat SEBELUM
| nomornya ditekan.
*/

function rlDaftarPalsukan(array $baris = [], array $meta = []): void
{
    Http::clearResolvedInstances();
    app()->forgetInstance(\Illuminate\Http\Client\Factory::class);

    Http::fake(['*' => Http::response([
        'data' => $baris,
        'meta' => array_replace([
            'halaman' => 1, 'per_halaman' => 10, 'total' => count($baris), 'halaman_terakhir' => 1,
            'total_peserta' => count($baris), 'prospek_gathering' => 0, 'trip_dekat' => 0,
            'belum_dihubungi' => 0, 'jadi_pesanan' => 0,
            'voucher_dipakai' => 0, 'voucher_potongan' => 0, 'voucher_aktif' => true,
            'perlu_dihubungi_lagi' => 2, 'sudah_selesai' => 0,
        ], $meta),
    ])]);
}

test('tab "dijanjikan ditelepon lagi" meminta saringan yang benar ke Orcha', function () {
    /*
     | Tanpa tab ini, janji "telepon saya lagi tanggal 10" tersimpan rapi di
     | riwayat panggilan dan tidak pernah muncul lagi di depan siapa pun pada
     | tanggal 10 — prospek yang terang-terangan minta dihubungi justru yang
     | paling mudah hilang.
     */
    rlDaftarPalsukan([rlPeserta()]);

    Livewire::actingAs(rlAdmin())
        ->test(OrchaFyjList::class)
        ->call('setTab', 'janji')
        ->assertSet('janjiSaja', true);

    Http::assertSent(fn ($p) => str_contains($p->url(), 'perlu_dihubungi_lagi=1'));
});

test('tab janji mematikan tab lain, dan bersihkan saringan mematikannya', function () {
    // Dua saringan hidup bersamaan berarti daftarnya terpotong dua kali
    // sementara tab yang menyala cuma menyebut satu sebabnya.
    rlDaftarPalsukan([rlPeserta()]);

    $layar = Livewire::actingAs(rlAdmin())
        ->test(OrchaFyjList::class)
        ->call('setTab', 'belum')
        ->call('setTab', 'janji');

    $layar->assertSet('janjiSaja', true)->assertSet('belumSaja', false);

    // Dan ia ikut dihitung tombol bersihkan: saringan yang tidak ikut
    // dibersihkan membuat daftarnya tetap terpotong sesudah ditekan, tanpa
    // satu pun keterangan di layar.
    expect($layar->instance()->adaSaringan())->toBeTrue();

    $layar->call('bersihkanSaringan')->assertSet('janjiSaja', false);
});

test('hasil telepon tergambar di baris daftar, bukan cuma "dihubungi"', function () {
    /*
     | Orang yang sudah bilang tidak berminat terbaca persis sama dengan yang
     | tertarik selama yang tercatat cuma "dihubungi" — lalu ia ditelepon lagi
     | oleh staf berikutnya.
     */
    rlDaftarPalsukan([rlPeserta([
        'dihubungi_pada' => now()->subDay()->toIso8601String(),
        'dihubungi_oleh' => 'Budi Santoso',
        'hasil' => 'tidak_berminat',
        'hasil_label' => 'Tidak berminat',
    ])]);

    $isi = Livewire::actingAs(rlAdmin())->test(OrchaFyjList::class)->html();

    expect($isi)->toContain('Tidak berminat')
        ->toContain('fyj-hasil-lencana')
        // Warnanya bagian dari artinya, dan sama dengan di layar rinci:
        // "tidak berminat" yang hijau di satu layar dan merah di layar lain
        // membuat warnanya berhenti dibaca sebagai keterangan.
        ->toContain('dsb-lencana is-merah fyj-hasil-lencana');
});

test('tanggal janji tergambar di barisnya', function () {
    rlDaftarPalsukan([rlPeserta([
        'dihubungi_pada' => now()->subDay()->toIso8601String(),
        'hasil' => 'minta_dihubungi_lagi',
        'hasil_label' => 'Minta dihubungi lagi',
        'hubungi_lagi_pada' => '2027-01-10',
    ])]);

    $isi = Livewire::actingAs(rlAdmin())->test(OrchaFyjList::class)->html();

    expect($isi)->toContain('Telepon lagi')->toContain('10 Jan 2027');
});
