<?php

/**
 * Layar daftar Sewa Kendaraan, sesudah dibentuk ulang mengikuti Pesanan Toko.
 *
 * Yang dikejar bukan kemiripan rupa, melainkan satu hal yang sama: admin yang
 * tidak setiap hari memakai aplikasi harus bisa melihat ada pekerjaan di mana
 * TANPA menekan apa pun dulu. Pemilih status yang lama menyembunyikan enam
 * pilihan di balik satu kotak dan tidak pernah menyebut berapa isinya.
 */

use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function swAdmin(): User
{
    $role = Role::create(['name' => 'uji-sewa-'.uniqid(), 'description' => 'uji sewa']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);
    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

function swBaris(int $id, array $ubah = []): array
{
    return array_merge([
        'id' => $id,
        'kode' => 'SW-1711-'.$id,
        'nama' => 'Penyewa '.$id,
        'whatsapp' => '08120000000'.$id,
        'kendaraan' => ['nama' => 'Avanza 2022 · AB 1234 CD', 'transmisi' => 'Matic'],
        'tanggal_mulai' => now()->addDays($id)->toDateString(),
        'tanggal_selesai' => now()->addDays($id + 2)->toDateString(),
        'jam_mulai' => '08:00',
        'jam_selesai' => '17:00',
        'durasi_label' => '3 hari',
        'dengan_sopir' => true,
        'status' => 'baru',
        'status_label' => 'Baru',
        'estimasi_biaya' => 850_000,
        'terlambat' => false,
        'terlambat_menit' => 0,
        'dikembalikan_pada' => null,
        'total_denda' => 0,
    ], $ubah);
}

/** Parameter yang benar-benar sampai ke Orcha pada permintaan daftar terakhir. */
function swParameterTerakhir(): array
{
    $permintaan = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->filter(fn ($p) => str_contains($p->url(), '/penyewaan')
            && ! str_contains($p->url(), '/rujukan'))
        ->last();

    if (! $permintaan) {
        return [];
    }

    parse_str(parse_url($permintaan->url(), PHP_URL_QUERY) ?? '', $hasil);

    return $hasil;
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
    config()->set('uji.sewa.daftar', null);
    // Pita ringkasan rentang. Orcha hanya mengirimnya saat ada tanggal yang
    // diminta, jadi bawaannya di sini TIDAK ADA — bukan array kosong.
    config()->set('uji.sewa.rentang', null);

    Http::fake(function ($p) {
        if (str_contains($p->url(), '/rujukan')) {
            return Http::response(['data' => ['status_penyewaan' => [
                'baru' => 'Baru', 'dikonfirmasi' => 'Dikonfirmasi', 'dp_masuk' => 'DP Masuk',
                'berjalan' => 'Sedang Berjalan', 'selesai' => 'Selesai', 'batal' => 'Batal',
            ]]]);
        }

        return Http::response([
            'data' => config('uji.sewa.daftar') ?? [swBaris(1)],
            'meta' => array_filter([
                'rentang' => config('uji.sewa.rentang'),
                'halaman' => 1, 'halaman_terakhir' => 1, 'total' => 1,
                'jumlah_tab' => [
                    'semua' => 27, 'baru' => 4, 'dikonfirmasi' => 6, 'dp_masuk' => 3,
                    'berjalan' => 5, 'selesai' => 8, 'batal' => 1, 'telat' => 2,
                ],
            ], fn ($nilai) => $nilai !== null),
        ]);
    });
});

test('tab berangka menggantikan pemilih status', function () {
    /*
     | Pemilih menyembunyikan enam pilihan di balik satu kotak dan tidak pernah
     | menyebut berapa isinya; kartu berangka menjawab "ada pekerjaan di sana
     | atau tidak" tanpa ditekan dulu.
     */
    $layar = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class);

    $layar->assertSee('pt-kartu-tab')
        ->assertSee('Keadaan pemesanan')
        ->assertSee('Perlu dikerjakan hari ini')
        ->assertSee('Belum kembali')
        // Angkanya ikut, bukan cuma namanya.
        ->assertSee('27')
        ->assertSee('Sedang dipakai');

    // Pemilih status yang lama sudah tidak ada.
    $layar->assertDontSee('Semua status');
});

test('pindah tab menerjemahkan satu pilihan jadi saringan di balik layar', function () {
    $layar = Livewire::actingAs(swAdmin())
        ->test(OrchaPenyewaanList::class)
        ->call('setTab', 'berjalan');

    $layar->assertSet('filterStatus', 'berjalan')
        ->assertSet('belumKembali', false)
        ->assertSet('halaman', 1);

    expect(swParameterTerakhir()['status'] ?? null)->toBe('berjalan');
});

test('tab belum kembali memakai saringan yang berbeda jenisnya, bukan status', function () {
    /*
     | "Terlambat" dihitung dari tenggat, bukan dari kolom status — unit yang
     | statusnya "Sedang Berjalan" bisa tepat waktu maupun telat. Admin tidak
     | perlu tahu bedanya; ia cuma menekan satu tab.
     */
    $layar = Livewire::actingAs(swAdmin())
        ->test(OrchaPenyewaanList::class)
        ->call('setTab', 'telat');

    $layar->assertSet('belumKembali', true)
        ->assertSet('filterStatus', '');

    $kirim = swParameterTerakhir();

    expect($kirim['telat'] ?? null)->toBe('1');
    expect($kirim)->not->toHaveKey('status');
});

test('telat tidak dikirim saat tabnya tidak menyala', function () {
    /*
     | Mengirim 0 membuat Orcha membaca parameternya ada, dan daftar biasa ikut
     | tersaring.
     */
    Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class);

    expect(swParameterTerakhir())->not->toHaveKey('telat');
});

test('bersihkan saringan mengembalikan tab ke Semua', function () {
    /*
     | Tombolnya menjanjikan membersihkan semuanya; tab yang tetap menyala
     | membuat daftarnya terlihat masih tersaring padahal tidak.
     */
    Livewire::actingAs(swAdmin())
        ->test(OrchaPenyewaanList::class)
        ->call('setTab', 'telat')
        ->set('cari', 'budi')
        ->call('bersihkanSaringan')
        ->assertSet('tabAktif', 'semua')
        ->assertSet('belumKembali', false)
        ->assertSet('filterStatus', '')
        ->assertSet('cari', '');
});

test('kolom datanya tetap enam, dan tanggal mulai & kembali jadi satu', function () {
    /*
     | Tujuh kolom DATA membuat tabelnya lebih lebar daripada kartunya:
     | terukur pada 1440px, tombol Aksi terpotong di tepi kanan dan judul
     | kolomnya ikut hilang. Mulai dan kembali memang satu hal — rentang
     | pemakaian.
     |
     | Angkanya naik jadi tujuh <th> sejak ada kolom centang, dan itu BUKAN
     | pelonggaran aturan di atas: kolom centang lebarnya dipatok 40px dan
     | tidak memuat teks, jadi ia tidak ikut berebut lebar dengan kolom yang
     | isinya kalimat. Yang dijaga tetap jumlah kolom DATA-nya — karena itu
     | kolom centang dikecualikan dengan menyebut kelasnya, bukan dengan
     | menaikkan angkanya begitu saja.
     */
    $html = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    $thead = substr($html, strpos($html, '<thead>'), strpos($html, '</thead>') - strpos($html, '<thead>'));

    // '<th>' dan '<th ', bukan '<th' telanjang: yang terakhir ikut
    // menghitung '<thead>' itu sendiri.
    $semua = preg_match_all('/<th[ >]/', $thead);
    $centang = preg_match_all('/<th class="k-centang"/', $thead);

    // Kolom centangnya memang ADA — tanpa baris ini, menghapusnya membuat
    // penjaga ini lolos lagi dengan enam, tanpa satu pun yang merah.
    expect($centang)->toBe(1);
    expect($semua - $centang)->toBe(6);
    expect($thead)->toContain('Dipakai');
    expect($thead)->not->toContain('>Mulai<');
});

test('tombol aksinya menyebut langkah berikutnya, bukan nama layarnya', function () {
    /*
     | Sederet tombol utama yang semuanya menuntut perhatian sama saja dengan
     | tidak ada yang menuntut perhatian — dan untuk admin yang awam, itu yang
     | membuat ia menekan yang salah.
     */
    config()->set('uji.sewa.daftar', [
        swBaris(1, ['status' => 'berjalan', 'status_label' => 'Sedang Berjalan']),
        swBaris(2, ['status' => 'selesai', 'status_label' => 'Selesai',
            'dikembalikan_pada' => now()->subDay()->toIso8601String()]),
    ]);

    $html = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    // Yang unitnya masih di luar: tombol utama, kalimat perintah.
    expect($html)->toContain('Catat kembali');
    // Yang sudah pulang: varian lembut, kalimat yang tidak menyuruh.
    expect($html)->toContain('Lihat catatannya');
    expect($html)->toContain('sw-lanjut is-lembut');
});

test('pemesanan yang batal tidak diberi tombol serah terima sama sekali', function () {
    config()->set('uji.sewa.daftar', [
        swBaris(1, ['status' => 'batal', 'status_label' => 'Batal']),
    ]);

    $html = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    // Tidak ada unit yang diserahterimakan pada pemesanan yang batal.
    expect($html)->not->toContain('serah-terima');
});

test('pemilih keadaan minta konfirmasi dulu', function () {
    /*
     | Pemilih ini duduk di jalur jempol saat menggulir, dan "Batal" di
     | dalamnya melepas unitnya dari jadwal — tindakan yang tidak bisa
     | dibatalkan dengan memilih ulang. Pola yang sama dipakai Pendaftaran Trip.
     */
    $html = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    expect($html)->toContain('orchaKonfirmasi');
    expect($html)->toContain('Ubah keadaan?');
});

test('tombol lihat detail yang menduplikasi tautan nama sudah dibuang', function () {
    /*
     | Nama penyewanya di kolom pertama sudah menjadi tautan ke halaman yang
     | sama. Dua jalan ke satu tempat membuat admin yang awam ragu apakah
     | keduanya berbeda — sambil memakan lebar yang membuat tombol sebelahnya
     | terpotong.
     */
    $html = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    $tbody = substr($html, strpos($html, '<tbody>'), strpos($html, '</tbody>') - strpos($html, '<tbody>'));

    // Satu tautan ke halaman detail per baris, bukan dua.
    expect(substr_count($tbody, '/admin/orcha/penyewaan/1"'))->toBe(1);
});

test('tombol pembersih saringan tinggal di bilah catatan, bukan jadi medan tanpa label', function () {
    /*
     | Cacat yang diperbaiki: tombol "Tampilkan semua lagi" dulu berdiri
     | sebagai medan kedua di baris saringan — satu-satunya benda di sana
     | tanpa label. Karena baris itu cuma punya SATU medan sungguhan (status
     | sudah pindah ke tab), grid dua kolomnya menyisakan separuh kartu
     | kosong di sebelah kotak cari.
     |
     | Bentuk yang benar sudah lebih dulu ada di Pendaftaran Trip
     | (.pd-catatan): tombolnya menempel pada kalimat yang menerangkan kenapa
     | ia ada. Uji ini menahan layar Sewa supaya tidak kembali ke bentuk lama.
     */
    $layar = Livewire::actingAs(swAdmin())
        ->test(OrchaPenyewaanList::class)
        ->set('cari', 'budi');

    $html = $layar->html();

    /*
     | Yang dicari MARKUP-nya, bukan nama kelasnya.
     |
     | Gaya layar ini ditulis inline di blade (public/build tidak ikut
     | ter-deploy), jadi "sw-catatan" SELALU ada di halaman — di dalam blok
     | <style>. Memeriksa nama kelas telanjang membuat penjaga ini lolos
     | hampa: ia tetap hijau walau bilahnya tidak pernah dirender.
     */
    expect($html)->toContain('<div class="sw-catatan">')
        ->and($html)->toContain('is-lembut sw-catatan-aksi');

    // Bentuk lamanya hilang sama sekali, bukan sekadar tersembunyi.
    expect($html)->not->toContain('sw-medan-aksi');

    // Kalimatnya menyebut AKIBATNYA, bukan cuma "ada saringan": angka di
    // kepala daftar ikut tersaring, dan admin yang membacanya sebagai jumlah
    // seluruh pemesanan akan salah menghitung pekerjaannya.
    expect($html)->toContain('bukan seluruh pemesanan sewa');
});

test('tanpa saringan hidup, bilah catatan tidak ikut berdiri', function () {
    /*
     | Bilah yang selalu tampak berhenti berarti. Ia hanya muncul saat memang
     | ada yang disaring — dan saat itulah tombol pembersihnya dibutuhkan.
     */
    $html = Livewire::actingAs(swAdmin())
        ->test(OrchaPenyewaanList::class)
        ->html();

    // Markup-nya, bukan nama kelasnya: .sw-catatan hidup di blok <style>
    // yang selalu ikut terkirim.
    expect($html)->not->toContain('<div class="sw-catatan">');
});

test('pilihan urutan sampai ke Orcha, dan bawaannya tidak ikut dikirim', function () {
    /*
     | Kuncinya ditulis dua kali — di OrchaPenyewaanList::URUT dan di
     | PenyewaanController::URUT pada Orcha. Yang tidak dikenal di sana
     | diabaikan TANPA galat, jadi kunci yang salah menghasilkan daftar yang
     | urutannya tidak berubah sama sekali, tanpa satu pun tanda bahwa
     | pilihannya tidak sampai. Uji ini memeriksa parameter yang benar-benar
     | terkirim, bukan sekadar properti yang tersimpan.
     */
    Livewire::actingAs(swAdmin())
        ->test(OrchaPenyewaanList::class)
        ->set('urut', 'pakai_dekat');

    expect(swParameterTerakhir())->toHaveKey('urut', 'pakai_dekat');

    // Bawaannya TIDAK dikirim: "terbaru" sudah urutan bawaan Orcha, dan
    // parameter yang isinya sama dengan bawaan cuma memanjangkan alamat.
    Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class);

    expect(swParameterTerakhir())->not->toHaveKey('urut');
});

test('kunci urutan yang tidak dikenal dipulangkan ke bawaannya di lemon', function () {
    /*
     | Dipulangkan DI SINI, bukan dibiarkan sampai ke Orcha: di sana ia
     | diabaikan diam-diam, dan pemilih yang menampilkan pilihan yang tidak
     | berlaku adalah keterangan yang salah.
     */
    $layar = Livewire::actingAs(swAdmin())
        ->test(OrchaPenyewaanList::class)
        ->set('urut', 'warna_favorit');

    $layar->assertSet('urut', 'terbaru');
    expect(swParameterTerakhir())->not->toHaveKey('urut');
});

test('rentang pemakaian sampai ke Orcha, dan kedua batasnya berdiri sendiri', function () {
    // Aturan singgungannya hidup di Orcha; yang dijaga di sini cuma bahwa
    // kedua batas benar-benar terkirim, termasuk saat hanya satu yang diisi.
    Livewire::actingAs(swAdmin())
        ->test(OrchaPenyewaanList::class)
        ->set('dari', '2026-07-01')
        ->set('sampai', '2026-07-07');

    expect(swParameterTerakhir())
        ->toHaveKey('dari', '2026-07-01')
        ->toHaveKey('sampai', '2026-07-07');

    Livewire::actingAs(swAdmin())
        ->test(OrchaPenyewaanList::class)
        ->set('dari', '2026-07-01');

    expect(swParameterTerakhir())
        ->toHaveKey('dari', '2026-07-01')
        ->not->toHaveKey('sampai');
});

test('mengubah urutan atau rentang mengembalikan daftar ke halaman satu', function () {
    /*
     | Tanpa ini admin yang sedang di halaman 3 lalu mengganti urutan tetap
     | berada di halaman 3 sebuah daftar yang isinya sudah lain — dan yang
     | ia cari ada di halaman 1.
     */
    $layar = Livewire::actingAs(swAdmin())
        ->test(OrchaPenyewaanList::class)
        ->set('halaman', 3)
        ->set('urut', 'nama');

    $layar->assertSet('halaman', 1)
        ->set('halaman', 3)
        ->set('dari', '2026-07-01')
        ->assertSet('halaman', 1)
        ->set('halaman', 3)
        ->set('sampai', '2026-07-09')
        ->assertSet('halaman', 1);
});

test('tampilkan semua lagi ikut memulangkan urutan dan rentangnya', function () {
    /*
     | Tombolnya berbunyi "Tampilkan semua lagi". Daftar yang muncul
     | sesudahnya dengan urutan yang tidak pernah dipilih lagi oleh admin —
     | atau masih terpotong rentang tanggal — membuat tombolnya terbaca
     | seperti tidak bekerja.
     */
    $layar = Livewire::actingAs(swAdmin())
        ->test(OrchaPenyewaanList::class)
        ->set('cari', 'budi')
        ->set('urut', 'tagihan_besar')
        ->set('dari', '2026-07-01')
        ->set('sampai', '2026-07-07');

    expect($layar->instance()->adaSaringan())->toBeTrue();

    $layar->call('bersihkanSaringan')
        ->assertSet('cari', '')
        ->assertSet('urut', 'terbaru')
        ->assertSet('dari', '')
        ->assertSet('sampai', '')
        ->assertSet('tabAktif', 'semua');

    expect($layar->instance()->adaSaringan())->toBeFalse();
});

test('urutan yang bukan bawaan dihitung sebagai saringan hidup', function () {
    /*
     | Ia mengubah apa yang terlihat di halaman pertama. Admin yang tidak
     | ingat pernah menggantinya akan mencari barisnya di daftar yang salah,
     | dan tanpa bilah "sedang disaring" tidak ada satu pun petunjuk kenapa.
     */
    $layar = Livewire::actingAs(swAdmin())
        ->test(OrchaPenyewaanList::class)
        ->set('urut', 'nama');

    expect($layar->instance()->adaSaringan())->toBeTrue()
        ->and($layar->html())->toContain('<div class="sw-catatan">');
});

test('baris saringan punya empat medan, bukan satu', function () {
    /*
     | Inilah lubang yang dilaporkan: kartu saringan berisi satu kotak cari
     | dan tidak ada apa-apa lagi, sementara Pendaftaran Trip punya tiga
     | sampai empat medan di baris yang sama.
     */
    $html = Livewire::actingAs(swAdmin())
        ->test(OrchaPenyewaanList::class)
        ->html();

    expect($html)->toContain('id="sw-dari"')
        ->and($html)->toContain('id="sw-sampai"')
        ->and($html)->toContain('id="sw-urut"')
        // Pilihannya benar-benar terbit, bukan select kosong.
        ->and($html)->toContain('Paling dekat dipakai')
        ->and($html)->toContain('Tagihan terbesar');
});

test('setiap status penyewaan punya warnanya sendiri, tidak ada yang abu-abu', function () {
    /*
     | Cacat yang diperbaiki, dan cara ia bersembunyi.
     |
     | Status penyewaan ada ENAM (config orcha.status_penyewaan di Orcha):
     | baru, dikonfirmasi, dp_masuk, berjalan, selesai, batal. Aturan warnanya
     | cuma ada empat, dan salah satunya memakai kunci yang tidak pernah ada —
     | "dibatalkan", sedangkan status yang sebenarnya "batal". Jadi TIGA dari
     | enam tampil abu-abu seragam: dikonfirmasi, dp_masuk, dan justru batal.
     |
     | Selektor CSS yang tidak cocok tidak melaporkan apa pun, jadi kegagalan
     | ini tidak pernah bersuara. Dan akibatnya bukan cuma kurang rapi: warna
     | di kolom itu dipakai memindai daftar tanpa membaca tulisannya, sehingga
     | pesanan yang DIBATALKAN — satu-satunya yang artinya "jangan dikerjakan"
     | — ikut terbaca seperti pesanan yang masih menunggu digarap.
     |
     | Yang diperiksa SETIAP kunci yang benar-benar bisa tampil di pemilih,
     | bukan satu contoh. Uji yang memeriksa satu status saja tetap hijau
     | sepanjang status itu kebetulan yang sudah berwarna — persis keadaan
     | sebelum ini.
     */
    $layar = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class);

    $kunci = array_keys($layar->viewData('pilihanStatus'));

    // Penjaga atas penjaganya: kalau daftar statusnya menyusut jadi kosong
    // atau satu, perulangan di bawah lolos tanpa memeriksa apa pun.
    expect($kunci)->toHaveCount(6)
        ->and($kunci)->toContain('dikonfirmasi', 'dp_masuk', 'batal');

    $html = $layar->html();

    foreach ($kunci as $satu) {
        /*
         | Selektor PENUH, bukan cuma potongan [data-status="..."].
         |
         | Uji ini sempat ditulis begitu dan LOLOS HAMPA: .orcha-cip-status-sewa
         | di dasbor sudah memetakan keenam status yang sama, jadi potongannya
         | cocok ke aturan milik kelas lain. Dibuktikan dengan mutasi — tiga
         | aturan .orcha-status-ringkas dibuang, ujinya tetap hijau.
         */
        expect($html)->toContain('.orcha-status-ringkas[data-status="'.$satu.'"]');
    }

    /*
     | Kunci yang salah itu sendiri tidak boleh kembali. "dibatalkan" bukan
     | status penyewaan mana pun; aturan yang memakainya adalah aturan yang
     | tidak pernah menyentuh satu baris.
     */
    expect($html)->not->toContain('.orcha-status-ringkas[data-status="dibatalkan"]');
});

test('warna status dipakai bersama daftar dan halaman detail sewa', function () {
    /*
     | Keduanya memakai .orcha-status-ringkas, jadi satu aturan menutup dua
     | layar — dan itu memang yang diinginkan: admin yang pindah dari daftar
     | ke detail harus melihat benda yang sama. Dijaga di sini supaya salah
     | satunya tidak diam-diam bercabang memakai kelasnya sendiri.
     */
    $html = Livewire::actingAs(swAdmin())
        ->test(OrchaPenyewaanList::class)
        ->html();

    expect($html)->toContain('orcha-status-ringkas');
});

/** Pita ringkasan yang dikirim Orcha, dengan angka yang mudah dikenali. */
function swRentang(array $ubah = []): array
{
    return array_merge([
        'dari' => '2026-07-01',
        'sampai' => '2026-07-07',
        'pemesanan' => 4,
        'sewa' => 12_300_000,
        'denda' => 450_000,
        'tagihan' => 12_750_000,
        'modal_kosong' => 2,
    ], $ubah);
}

test('pita ringkasan terbit saat Orcha mengirim rentangnya', function () {
    /*
     | Syaratnya ditentukan ORCHA, bukan lemon: ia tidak mengirim meta.rentang
     | kalau tak ada tanggal yang diminta. Lemon tidak boleh memutuskannya
     | sendiri — dua tempat yang memutuskan hal yang sama cepat atau lambat
     | memutuskannya berbeda.
     */
    config()->set('uji.sewa.rentang', swRentang());

    $html = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    expect($html)->toContain('<div class="sw-ringkas">')
        // Rentangnya tertulis sebagai tanggal yang terbaca, bukan 2026-07-01.
        ->and($html)->toContain('1 Jul 2026 → 7 Jul 2026')
        // Keempat angkanya benar-benar terbit, berformat rupiah Indonesia.
        ->and($html)->toContain('Rp 12.300.000')
        ->and($html)->toContain('Rp 450.000')
        ->and($html)->toContain('Rp 12.750.000')
        ->and($html)->toContain('4 pemesanan');
});

test('tanpa rentang dari Orcha, pita tidak ikut berdiri', function () {
    // Pita yang selalu tampak berhenti berarti — dan tanpa rentang, angkanya
    // akan menjumlahkan seluruh sewa yang pernah ada.
    $html = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    expect($html)->not->toContain('<div class="sw-ringkas">');
});

test('satu batas rentang saja tetap terbaca sebagai kalimat', function () {
    /*
     | "dari" saja berarti sejak tanggal itu sampai kapan pun. Dirangkai
     | sebagai "1 Jul 2026 → " ia terbaca seperti tanggal yang gagal dimuat.
     */
    config()->set('uji.sewa.rentang', swRentang(['sampai' => null]));

    $html = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    expect($html)->toContain('Dipakai Sejak 1 Jul 2026')
        ->and($html)->not->toContain('1 Jul 2026 →');

    config()->set('uji.sewa.rentang', swRentang(['dari' => null]));

    expect(Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html())
        ->toContain('Dipakai Sampai 7 Jul 2026');
});

test('pita tidak mengulang satu pun angka yang sudah ada di kartu tab', function () {
    /*
     | Cip jumlah & telat pernah DIBUANG dari kepala layar ini justru karena
     | ini: dua tempat untuk satu angka adalah dua angka yang suatu saat
     | berbeda. Dan di sini keduanya pasti berbeda — angka tab dihitung dari
     | seluruh data, angka pita dari satu rentang. Memasang "Belum kembali"
     | di pita berarti memasang angka yang BERTENTANGAN dengan tab di atasnya.
     */
    config()->set('uji.sewa.rentang', swRentang());

    $html = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    // Dipotong ke pitanya saja: label itu memang ada di kartu tab, dan
    // memeriksa seluruh halaman akan selalu menemukannya.
    $awal = strpos($html, '<div class="sw-ringkas">');
    $pita = substr($html, $awal, strpos($html, '</div>', strpos($html, 'sw-ringkas-angka')) - $awal);

    expect($awal)->not->toBeFalse()
        ->and($pita)->not->toContain('Belum kembali')
        ->and($pita)->not->toContain('Belum ada vendor');
});

test('denda nol tidak diwarnai merah', function () {
    /*
     | Merah di pita ini berarti "ada uang yang belum beres". Denda Rp 0 yang
     | tetap merah membuat merahnya berhenti berarti pada baris berikutnya —
     | yang dendanya sungguhan.
     */
    config()->set('uji.sewa.rentang', swRentang(['denda' => 0]));

    $html = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    /*
     | Yang dicari ATRIBUTNYA, bukan nama kelasnya: gaya layar ini ditulis
     | inline di blade (public/build tidak ikut ter-deploy), jadi string
     | "is-denda" SELALU ada di halaman — di dalam blok <style>. Versi
     | pertama uji ini memeriksa nama kelas telanjang dan langsung merah
     | karena itu.
     */
    expect($html)->toContain('<div class="sw-ringkas">')
        ->and($html)->not->toContain('class="is-denda"');

    config()->set('uji.sewa.rentang', swRentang(['denda' => 1]));

    expect(Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html())
        ->toContain('class="is-denda"');
});

/* ---------------- KERAPIAN BARIS DAFTAR ---------------- */

test('nomor WhatsApp dan penanda vendor tidak boleh patah dua baris', function () {
    /*
     | Terlihat di tangkapan 1440px: "0895-4217-" di satu baris, "35441" di
     | baris berikutnya; "Vendor belum dicarikan" juga terbelah dua.
     |
     | Nomor yang terbelah salah dibaca saat diketik ulang ke telepon dan
     | salah tersalin saat diblok dengan tetikus — dua kesalahan yang tidak
     | meninggalkan jejak selain panggilan yang tidak nyambung. Keduanya juga
     | yang menaikkan tinggi SETIAP baris, karena hampir semua pesanan punya
     | nomor dan sebagian besar belum punya vendor.
     */
    $isi = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    // Diperiksa pada aturannya sendiri, bukan pada ada-tidaknya kata
    // "nowrap" di halaman: kata itu dipakai belasan aturan lain di berkas
    // yang sama, jadi penjaga longgar akan hijau tanpa menjaga apa pun.
    expect($isi)->toMatch('/\.sw-wa\s*\{[^}]*white-space:\s*nowrap/')
        ->toMatch('/\.sw-vendor\s*\{[^}]*white-space:\s*nowrap/');
});

test('kolom berisi tetap menyusut ke isinya supaya sisa lebar jatuh ke tulisan', function () {
    /*
     | Sebelum ini tidak ada kolom yang dipatok selain min-width, jadi SELURUH
     | sisa lebar jatuh ke kolom Keadaan — kolom yang isinya satu pil selebar
     | 128px. Hasilnya lubang kosong selebar jari antara pil keadaan dan
     | tombol aksi, sementara kolom Penyewa begitu sempit sampai nomornya
     | patah.
     |
     | Yang dijaga: keempat kolom berisi tetap tersebut dalam aturan width,
     | DAN kolom Keadaan punya kelasnya sendiri. Tanpa kelas itu satu-satunya
     | cara memataknya adalah :nth-child — patokan yang diam-diam berubah arti
     | begitu ada kolom disisipkan, dan Master Harga pernah kehilangan tombol
     | ubah & hapus persis begitu.
     */
    $isi = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    expect($isi)->toContain('class="k-keadaan"')
        ->toMatch('/\.sw-tabel th\.k-keadaan[^{]*\{[^}]*width:\s*1%/s')
        // Dan TIDAK lewat nomor kolom.
        ->not->toContain('.sw-tabel td:nth-child');
});

test('patokan lebar hanya berlaku saat barisnya benar-benar tabel', function () {
    /*
     | Di bawah 768px barisnya bukan tabel lagi melainkan kartu berlabel, dan
     | width pada anak flex di sana menyusutkan SELNYA, bukan kolomnya — isi
     | sel tanggal dan tagihan akan terjepit jadi satu titik. Jadi aturannya
     | wajib duduk di dalam media query, bukan di luar.
     */
    expect(swBlok('@media (min-width: 768px)'))->toMatch('/width:\s*1%/');
});

test('kolom yang disembunyikan punya salinannya, termasuk nama unitnya', function () {
    /*
     | Bahasa rupa dasbor menjanjikan satu hal tentang kolom yang
     | disembunyikan: "yang disembunyikan selalu punya salinan di baris meta,
     | jadi tidak ada informasi yang lenyap bersama kolomnya". Layar ini
     | melanggarnya, dan akibatnya terukur pada 1024px.
     |
     | .dsb-tabel-samar terbit tepat di 768–1199,98px — band yang sama persis
     | dengan band tersembunyinya .k-lebar, yaitu kolom KENDARAAN. Tetapi yang
     | ditaruh di sana tanggalnya, milik .k-sedang yang baru hilang di bawah
     | 992px. Jadi di seluruh band itu nama unitnya TIDAK ADA di mana pun pada
     | barisnya: tidak ada cara tahu pesanan itu Bus OH 1526 atau Brio.
     */
    config()->set('uji.sewa.daftar', [swBaris(1, [
        'kendaraan' => ['nama' => 'Bus OH 1526', 'transmisi' => 'Manual'],
    ])]);

    $isi = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    // Salinan unitnya ada, dan ia memang di dalam baris meta yang samar.
    // Kelasnya sendiri, bukan .dsb-tabel-samar polos: ia harus bisa
    // disingkirkan sendirian saat kolom Kendaraan terbit kembali.
    expect($isi)->toMatch('/class="dsb-tabel-samar sw-salin-unit"[^>]*>.*?Bus OH 1526/s');
});

test('salinan tanggal hanya terbit saat kolom Dipakai benar-benar hilang', function () {
    /*
     | Tuntutannya tidak berubah — tanggal tidak boleh tertulis dua kali
     | berdampingan — tetapi yang menjaganya sudah berganti, dan itu perlu
     | dicatat di sini supaya uji berikutnya tidak memulihkan bentuk lamanya.
     |
     | Dulu: @media (min-width: 992px). Ia menebak kapan kolom Dipakai hilang
     | dari lebar LAYAR, padahal yang menentukan lebar KARTU — dan pada 1200px
     | kartunya justru menyempit karena sidebar terbit. Tebakan itu meleset
     | tepat di lebar yang paling banyak dipakai.
     |
     | Sekarang: satu blok @container menyalakan kolomnya dan memadamkan
     | salinannya sekaligus, jadi keduanya tidak bisa bergeser sendiri-sendiri.
     */
    $isi = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    expect($isi)->toContain('sw-salin-dipakai');

    $lima = swBlokContainer(swAmbang(0));
    expect($lima)->toMatch('/\.sw-tabel \.sw-salin-dipakai\s*\{\s*display:\s*none/')
        ->and($lima)->toMatch('/\.sw-tabel \.k-sedang\s*\{\s*display:\s*revert/');

    // Dan bentuk lamanya benar-benar pergi, bukan sekadar tertimpa.
    expect($isi)->not->toMatch('/@media \(min-width: 992px\)\s*\{\s*\.sw-tabel \.sw-salin-dipakai/');
});

test('salinan penanda vendor tidak memakai kelas yang menimpa display-nya', function () {
    /*
     | Sudah terjadi dan terukur: memakai .sw-vendor apa adanya pada salinan
     | membuat display:inline-flex miliknya menimpa display:none milik
     | .dsb-tabel-samar — kedua pemilih sama kuat dan gaya layar ini dimuat
     | belakangan. Penandanya lalu terbit di SEMUA lebar dan tertulis dua kali
     | berdampingan di 1440px; tinggi baris naik 86px → 93px tanpa satu pun
     | keterangan baru.
     */
    $isi = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    expect($isi)->not->toContain('dsb-tabel-samar sw-vendor');
});

/*
 |--------------------------------------------------------------------------
 | Tabelnya tidak boleh perlu DIGESER ke samping
 |--------------------------------------------------------------------------
 |
 | Cacat yang dijaga di bawah ini lolos dari putaran QA sebelumnya, dan lolos
 | karena alat ukurnya menanyakan hal yang salah: ia memeriksa gulir HALAMAN,
 | sementara gulirnya ada di dalam .dsb-tabel-bungkus. Tujuh angka bersih,
 | tabel tetap tidak muat. Terukur pada potret statis sesudah itu:
 |
 |     layar 768px  → kartu 681px, tabel 726px → geser  45px
 |     layar 1024px → kartu 929px, tabel 1033px → geser 104px
 |     layar 1200px → kartu 800px, tabel 1248px → geser 448px
 |     layar 1366px → kartu 964px, tabel 1248px → geser 284px
 |     layar 1440px → kartu 1038px, tabel 1248px → geser 210px
 |
 | Yang digeser keluar layar selalu bagian paling kanan: kolom Aksi, yaitu
 | satu-satunya tombol yang dipunyai baris itu.
 */

/** Berkas Blade layar ini, diturunkan dari kelasnya — bukan jalur yang diketik. */
function swSumber(): string
{
    return file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/index.blade.php')
    );
}

/**
 * Isi satu blok CSS { … } yang dibuka oleh $penanda, kurung dalamnya ikut.
 *
 * Dipakai supaya uji ini menanyakan "aturan ini ADA DI DALAM blok itu",
 * bukan "teksnya berdekatan". Pola lama memakai [^@]* untuk memaksa
 * kedekatan, dan pola itu patah begitu sebuah @container disisipkan di
 * tengah blok — merah tanpa satu pun cacat.
 */
function swBlok(string $penanda): string
{
    $sumber = swSumber();
    $awal = strpos($sumber, $penanda);

    expect($awal)->not->toBeFalse("Blok \"{$penanda}\" tidak ada.");

    $buka = strpos($sumber, '{', $awal);
    $dalam = 1;
    $i = $buka + 1;
    while ($dalam > 0 && $i < strlen($sumber)) {
        $dalam += ($sumber[$i] === '{') - ($sumber[$i] === '}');
        $i++;
    }

    return substr($sumber, $buka, $i - $buka);
}

/** Isi blok @container swtabel dengan ambang $ambang. */
function swBlokContainer(int $ambang): string
{
    return swBlok("@container swtabel (min-width: {$ambang}px)");
}

/*
 | Nilai ambangnya DIBACA dari blade, tidak diketik ulang di sini.
 |
 | Dulu angkanya ditulis di empat penjaga. Saat ambangnya dihitung ulang
 | karena kolom centang menambah lebar (980→1020, 1180→1220), keempatnya
 | merah sekaligus — padahal tak satu pun dari keempatnya PUNYA pendapat
 | tentang nilainya; yang mereka jaga letak aturan dan urutannya. Yang
 | berpendapat tentang nilainya cuma satu penjaga, di bawah, dan di situlah
 | angkanya diperiksa terhadap lebar yang diukur.
 |
 | Penjaga yang merah karena angka yang bukan urusannya mengajari orang
 | menyetel ulang angka di uji sampai hijau — persis kebiasaan yang membuat
 | ambang 960px dulu lolos.
 */
function swAmbang(int $ke): int
{
    preg_match_all('/@container swtabel \(min-width: (\d+)px\)/', swSumber(), $m);

    expect($m[1])->toHaveCount(2, 'Jumlah ambang @container berubah — betulkan penjaganya, jangan pemindainya.');

    return (int) $m[1][$ke];
}

test('kolom dilepas menurut lebar kartu, bukan lebar layar', function () {
    /*
     | Akar cacatnya satu kalimat: sidebar terbit pada 1200px dan kolom
     | Kendaraan (.k-lebar) terbit pada lebar yang SAMA, karena aturannya
     | @media (max-width: 1199.98px). Jadi di 1200px tabel kehilangan 129px
     | ruang dan menambah kolom 215px dalam satu langkah.
     |
     | Lebar layar tidak pernah bisa menjawab "muat atau tidak"; yang bisa
     | cuma lebar kartunya. Karena itu @container, dan karena itu pembungkusnya
     | harus benar-benar menjadi wadah ukur — tanpa container-type, seluruh
     | blok @container di bawahnya diam-diam tidak pernah menyala.
     */
    $sumber = swSumber();

    expect($sumber)->toContain('class="dsb-tabel-bungkus sw-bungkus"')
        ->and($sumber)->toMatch('/\.sw-bungkus\s*\{[^}]*container-type:\s*inline-size/')
        ->and($sumber)->toMatch('/\.sw-bungkus\s*\{[^}]*container-name:\s*swtabel/');
});

test('tiap kolom yang terbit MENYINGKIRKAN salinannya di baris meta, di blok yang sama', function () {
    /*
     | Dua tempat untuk satu keterangan adalah dua keterangan yang suatu saat
     | berbeda — dan di sini sudah terjadi: pada 992–1199,98px tanggalnya
     | tertulis dua kali berdampingan, sementara pada 1024px nama unitnya
     | tidak ada di mana pun.
     |
     | Yang menjamin itu tidak terulang bukan nilai ambangnya, melainkan
     | letaknya: kolom dan salinannya WAJIB diputuskan oleh blok yang sama.
     | Dipisah ke dua aturan, keduanya akan bergeser sendiri-sendiri.
     */
    $lima = swBlokContainer(swAmbang(0));
    expect($lima)->toContain('.k-sedang')
        ->and($lima)->toContain('.sw-salin-dipakai');

    $enam = swBlokContainer(swAmbang(1));
    expect($enam)->toContain('.k-lebar')
        ->and($enam)->toContain('.sw-salin-unit')
        // Penanda vendor tinggal di kolom Kendaraan, jadi ia ikut kolom itu.
        ->and($enam)->toContain('.sw-salin-vendor');
});

test('tidak ada @media yang memutuskan kapan salinan terbit', function () {
    /*
     | Aturan lama: @media (min-width: 992px) { .sw-salin-dipakai { … } }.
     | Ia menebak kapan kolom Dipakai hilang dari lebar LAYAR, dan tebakan itu
     | meleset persis di lebar tempat sidebar mengubah lebar kartunya.
     |
     | Uji ini menolak kelas kembalinya aturan semacam itu, bukan satu nilai
     | 992px-nya: yang salah bentuknya, bukan angkanya.
     */
    $sumber = swSumber();

    foreach (['sw-salin-dipakai', 'sw-salin-unit'] as $salinan) {
        // Lebih dulu: salinannya memang ada. Tanpa ini penjaganya lolos
        // hampa — kelas yang dihapus seluruhnya akan membuat setiap
        // pemeriksaan di bawah benar tanpa memeriksa apa pun.
        expect($sumber)->toContain($salinan);

        // Satu-satunya aturan @media yang boleh menyebutnya aturan ponsel,
        // yang justru MEMATIKAN seluruh baris samar di bawah 767,98px.
        preg_match_all('/@media \(([^)]+)\)[^{]*\{(?:[^{}]|\{[^{}]*\})*\.sw-tabel \.'.$salinan.'/s', $sumber, $cocok);

        foreach ($cocok[1] as $syarat) {
            expect($syarat)->toBe('min-width: 768px',
                "Salinan .{$salinan} diputuskan oleh @media ({$syarat}), bukan oleh lebar kartunya.");
        }
    }
});

test('lantai 720px milik tabel dasbor dilepas, dan kolom pertama tidak melar lagi', function () {
    /*
     | Dua angka yang masing-masing sendirian membuat tabelnya tidak muat:
     |
     | 1. .dsb-tabel { min-width: 720px } dari sistem desain. Bentuk tersempit
     |    layar ini cuma butuh 649px, sementara kartunya pada layar 768px
     |    menyediakan 681px — jadi 720px itu sendiri yang digeser, 39px.
     | 2. min-width 340px pada kolom pertama. Diukur saat kolom Dipakai masih
     |    ikut berdesakan; sesudah kolom itu pindah ke baris meta, 340px cuma
     |    menahan tabel supaya tidak muat.
     |
     | Angka 649px di atas sudah BASI, dan dibiarkan tertulis supaya jelas
     | sejak kapan: diukur ulang 21 Des 2026, bentuk tersempit butuh 699px di
     | dalam kartu 681px — sudah 18px menggulir SEBELUM kolom centang ada.
     | Yang menyelesaikannya blok `@container swtabel (max-width: 759.98px)`,
     | yang melepas lantai Penyewa & Tagihan di kartu yang memang tidak
     | memuatnya. Penjaganya ada di bawah.
     */
    $sumber = swSumber();

    expect($sumber)->toMatch('/\.sw-tabel\s*\{\s*min-width:\s*0;/');

    preg_match('/\.sw-tabel th\.k-penyewa, \.sw-tabel td\.k-penyewa \{ min-width: (\d+)px/', $sumber, $m);
    expect($m)->not->toBeEmpty()
        ->and((int) $m[1])->toBeLessThanOrEqual(280);
});

test('ambang enam kolom lebih tinggi daripada ambang lima kolom', function () {
    /*
     | Terbalik atau sama, kolom Kendaraan akan terbit sebelum kolom Dipakai —
     | padahal Kendaraan yang paling lebar. Urutan inilah isi sebenarnya dari
     | kedua ambang itu; nilainya boleh disetel ulang sesudah diukur lagi,
     | urutannya tidak.
     |
     | Jaraknya juga dijaga: ambang yang kurang dari lebar yang dibutuhkan
     | bukan toleransi, melainkan cacat yang sama dalam ukuran kecil — ambang
     | 960px pernah dipakai dan pada layar 1366px kartunya 964px, lolos ambang
     | tapi tetap kurang 9px.
     */
    $sumber = swSumber();
    preg_match_all('/@container swtabel \(min-width: (\d+)px\)/', $sumber, $m);

    $ambang = array_map('intval', $m[1]);

    expect($ambang)->toHaveCount(2)
        ->and($ambang[1])->toBeGreaterThan($ambang[0])
        /*
         | Diukur ulang 21 Des 2026, sesudah kolom centang (29px) masuk:
         |
         |   lima kolom  29 + 280 + 198 + 142 + 164 + 201 = 1014px
         |   enam kolom  1014 + 200 (kolom Kendaraan)     = 1214px
         |
         | Angka lama 973/1173 dihitung tanpa kolom centang, dan keduanya
         | jadi lebih RENDAH daripada kebutuhannya tanpa satu pun uji merah:
         | terukur pada layar 1600px (kartu 1198px) tabelnya 1214px, geser
         | 16px — tepat jenis cacat yang kalimat di atas larang.
         */
        ->and($ambang[0])->toBeGreaterThanOrEqual(1014)
        ->and($ambang[1])->toBeGreaterThanOrEqual(1214);

    /*
     | Kedua angka di atas MENGANDAIKAN kolom centang 29px, dan andaian itu
     | dijaga di sini — bukan di penjaga lain.
     |
     | Padding baris dasbor 14px kiri-kanan membuat kotak centang 17px
     | menempati kolom 45px. Dikembalikan ke 14px, kebutuhannya naik jadi
     | 1030/1230 — melampaui ambang 1020/1220, dan tabelnya menggulir lagi di
     | kartu yang lebarnya jatuh di antara keduanya. Mutasi yang membuktikan
     | ini perlu: mengembalikan padding-nya sempat LOLOS seluruh berkas uji.
     */
    /*
     | Dicari DI DALAM blok >=768px, bukan di seluruh berkas: pemilih yang
     | sama juga dipakai di luar blok itu untuk perataan teks, dan pemindai
     | yang mengambil kecocokan PERTAMA akan mendarat di sana — lalu gagal
     | atas berkas yang sebenarnya sudah benar. Sudah terjadi sekali.
     */
    $centang = swBlok('@media (min-width: 768px)');

    preg_match('/\.k-centang \{[^}]*padding-left:\s*(\d+)px/s', $centang, $kiri);
    preg_match('/\.k-centang \{[^}]*padding-right:\s*(\d+)px/s', $centang, $kanan);

    expect($kiri)->not->toBeEmpty('Padding kolom centang tidak dipatok — kolomnya kembali 45px.')
        ->and($kanan)->not->toBeEmpty();

    // 17px kotak + padding dua sisi harus tetap <= 29px.
    expect(17 + (int) $kiri[1] + (int) $kanan[1])->toBeLessThanOrEqual(29);
});

test('lantai lebar dilepas di kartu yang memang tidak memuatnya', function () {
    /*
     | Pada layar 768px kartunya 681px dan tabelnya menggulir — sebagian kolom
     | Aksi hanya bisa dicapai dengan menggeser tabel ke samping. Diukur
     | terpisah supaya sebabnya tidak dikira:
     |
     |   sekarang             744px di dalam 681px → geser 63px
     |   tanpa kolom centang  699px di dalam 681px → geser 18px
     |
     | Jadi 18px-nya sudah ada sebelum kolom centang. Lebar ALAMI tiap kolom
     | di situ (semua lantai dilepas) berjumlah 681px — persis selebar
     | kartunya; yang menuntut kelebihannya cuma lantai Penyewa (+48) dan
     | Tagihan (+15) = 63px.
     |
     | Dan letaknya yang menentukan: kekhususannya SAMA PERSIS dengan lantai
     | yang dilepasnya, jadi yang menang yang belakangan di berkas. Ditaruh di
     | atas, blok ini kalah tanpa satu pun galat — terukur, kolom Penyewa
     | tetap 280px dan tabelnya tetap menggulir 32px. Karena itu yang dijaga
     | di sini URUTANNYA, bukan sekadar keberadaannya.
     */
    $sumber = swSumber();

    $lepas = strpos($sumber, '@container swtabel (max-width:');
    expect($lepas)->not->toBeFalse('Blok pelepas lantainya hilang — tabelnya akan menggulir lagi di 768px.');

    $blok = swBlok('@container swtabel (max-width: 759.98px)');
    expect($blok)->toContain('.k-penyewa')
        ->and($blok)->toContain('.k-tagihan')
        ->and($blok)->toMatch('/min-width:\s*0/');

    // Lantai yang dilepasnya harus berdiri LEBIH DULU.
    $lantaiPenyewa = strpos($sumber, '.sw-tabel th.k-penyewa, .sw-tabel td.k-penyewa { min-width:');
    $lantaiTagihan = strpos($sumber, '.sw-tabel th.k-tagihan, .sw-tabel td.k-tagihan { min-width:');

    expect($lantaiPenyewa)->not->toBeFalse()->and($lantaiTagihan)->not->toBeFalse();
    expect($lepas)->toBeGreaterThan($lantaiPenyewa, 'Pelepas lantai harus SESUDAH lantainya, kalau tidak ia kalah diam-diam.')
        ->and($lepas)->toBeGreaterThan($lantaiTagihan);
});

test('aturan wadah tidak menyentuh bentuk kartu di ponsel', function () {
    /*
     | Di bawah 768px barisnya bukan tabel lagi melainkan kartu bertumpuk, dan
     | di sana .k-lebar/.k-sedang justru HARUS tampil sebagai baris berlabel.
     | Kalau aturan "sembunyikan dulu" bocor ke bawah 768px, kartu ponsel
     | kehilangan nama unit DAN tanggalnya sekaligus — tanpa satu pun salinan,
     | karena salinannya memang dimatikan di sana.
     */
    $blok = swBlok('@media (min-width: 768px)');

    expect($blok)->toContain('.sw-bungkus { container-type: inline-size')
        ->and($blok)->toMatch('/\.sw-tabel \.k-lebar, \.sw-tabel \.k-sedang \{ display: none/')
        ->and($blok)->toContain('@container swtabel (min-width: '.swAmbang(0).'px)')
        ->and($blok)->toContain('@container swtabel (min-width: '.swAmbang(1).'px)');
});

test('lebar kolom dipatok lewat KELAS, bukan lewat urutan kolomnya', function () {
    /*
     | Cacat yang baru saja menggigit, dan satu-satunya yang pernah terlihat
     | pemilik proyek sendiri sebelum terukur di sini.
     |
     | Lantai `min-width: 280px` dipasang dengan `th:first-child` supaya nomor
     | WhatsApp di kolom Penyewa tidak patah. Benar — selama kolom Penyewa yang
     | pertama. Begitu kolom centang disisipkan di depannya, lantai itu pindah
     | ke kolom selebar 40px. Terukur pada 1440px:
     |
     |     kolom centang 280px, kolom Penyewa 152px
     |     tabel 1136px di dalam kartu 1038px → geser 98px
     |
     | Tidak ada galat, tidak ada uji yang merah, dan tujuh angka tetap BERSIH
     | — karena `gulirMendatar` mengukur DOKUMEN, sedangkan tabelnya menggulir
     | di dalam .dsb-tabel-bungkus yang memang BOLEH menggulir. Yang tersisa
     | cuma tombol Aksi yang tidak kelihatan sampai ada yang kebetulan
     | menggeser tabelnya.
     |
     | Blok ponsel di berkas ini sudah memperingatkan persis hal ini untuk
     | nth-child; :first-child terlewat. Penjaga ini menutup keduanya: lebar
     | kolom di tabel ini disebut lewat kelasnya, titik.
     */
    $berkas = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/index.blade.php')
    );

    $gaya = substr($berkas, 0, strpos($berkas, '</style>'));

    // Yang dilarang: mematok LEBAR lewat urutan. Memberi warna atau perataan
    // lewat urutan tidak apa-apa — yang bergeser diam-diam saat kolom
    // disisipkan hanyalah lebar.
    preg_match_all(
        '/\.sw-tabel[^{}]*:(?:first|last|nth)-child[^{}]*\{([^}]*)\}/',
        $gaya,
        $cocok
    );

    expect($cocok[0])->not->toBeEmpty('Pemindainya tidak menemukan apa pun — pola gayanya berubah, betulkan pemindainya.');

    foreach ($cocok[0] as $i => $aturan) {
        // :last-child boleh: kolom Aksi memang selalu yang terakhir, dan
        // menambah kolom SESUDAH tombol tidak masuk akal di tabel mana pun.
        if (str_contains($aturan, 'last-child')) {
            continue;
        }

        expect($cocok[1][$i])
            ->not->toContain('min-width', "Lebar dipatok lewat urutan kolom: {$aturan}")
            ->not->toContain('width:', "Lebar dipatok lewat urutan kolom: {$aturan}");
    }

    // Dan kelasnya harus benar-benar terpasang di kedua tempat — kalau cuma di
    // <th>, lebar kolomnya tetap ditentukan sel <td> yang tidak berkelas.
    expect($berkas)
        ->toContain('<th class="k-penyewa">')
        ->toContain('<td class="k-penyewa">');
});

/*
 |--------------------------------------------------------------------------
 | "DP Masuk" dibacakan "Sudah dibayar" — 30 Des 2026
 |--------------------------------------------------------------------------
 |
 | Permintaan pemilik proyek, lanjutan dari "sudah bayar pakai titipan kenapa
 | masih ada tagihan?". Aturannya di App\Support\LabelKeadaanSewa dan diuji
 | tersendiri di OrchaLabelSudahDibayarTest; yang dijaga DI SINI hanya satu
 | hal yang cuma bisa dibuktikan di daftar: lariknya dirakit PER BARIS.
 */

test('di daftar sewa hanya baris yang lunas yang berganti kata', function () {
    /*
     | Dua baris sekaligus dalam SATU render, dan itu bukan kelebihan.
     | $pilihanStatus satu larik untuk seluruh tabel; kalau dibacakan ulang
     | sekali di komponen, baris yang BELUM lunas ikut berbunyi "Sudah
     | dibayar" — persis kebohongan yang perubahan ini mau hilangkan, cuma
     | pindah baris. Uji yang merender satu baris saja tetap hijau di situ.
     */
    config()->set('uji.sewa.daftar', [
        swBaris(1, ['nama' => 'Joko', 'status' => 'dp_masuk', 'status_label' => 'DP Masuk',
            'tagihan' => ['total' => 400_000, 'sudah' => 400_000, 'sisa' => 0,
                'sisa_teks' => 'Rp 0', 'lunas' => true]]),
        swBaris(2, ['nama' => 'Biwi', 'status' => 'dp_masuk', 'status_label' => 'DP Masuk',
            'tagihan' => ['total' => 400_000, 'sudah' => 150_000, 'sisa' => 250_000,
                'sisa_teks' => 'Rp 250.000', 'lunas' => false]]),
    ]);

    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'
        .Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html());

    $xp = new DOMXPath($dom);

    /** Kata pada butir dp_masuk di kotak pilih baris yang namanya disebut. */
    $kata = function (string $nama) use ($xp): string {
        $baris = $xp->query("//tr[.//*[normalize-space(text())='{$nama}']]");
        expect($baris->length)->toBeGreaterThan(0, "baris {$nama} tidak ketemu");

        $butir = $xp->query(".//select//option[@value='dp_masuk']", $baris->item(0));
        expect($butir->length)->toBe(1, "kotak pilih di baris {$nama} tidak ketemu");

        return trim($butir->item(0)->textContent);
    };

    expect($kata('Joko'))->toBe('Sudah dibayar')
        ->and($kata('Biwi'))->toBe('DP Masuk');

    /*
     | Penandanya juga per baris. Nadanya amber untuk dp_masuk, dan amber
     | berarti "masih ditunggu" — kalau penandanya dipaku '1', baris Biwi yang
     | masih punya sisa Rp 250.000 tergambar hijau seperti yang sudah beres.
     | Di daftar, warna baris itulah yang dipindai admin sebelum satu pun
     | angkanya dibaca.
     */
    $tanda = function (string $nama) use ($xp): string {
        $baris = $xp->query("//tr[.//*[normalize-space(text())='{$nama}']]");
        $pilih = $xp->query('.//select', $baris->item(0));

        expect($pilih->length)->toBe(1, "kotak pilih di baris {$nama} tidak ketemu");

        return $pilih->item(0)->getAttribute('data-lunas');
    };

    expect($tanda('Joko'))->toBe('1')
        ->and($tanda('Biwi'))->toBe('0');
});

test('kotak pilih di daftar tetap mengirim dp_masuk, bukan kata barunya', function () {
    /*
     | Dijalankan sebagai PERBUATAN, bukan dibaca dari HTML: nilai yang
     | dikirim adalah hal yang paling mudah ikut tertukar saat labelnya
     | diganti, dan akibatnya baru terasa di saringan daftar — jauh dari
     | tempat perubahannya.
     */
    config()->set('uji.sewa.daftar', [swBaris(1, [
        'status' => 'dp_masuk', 'status_label' => 'DP Masuk',
        'tagihan' => ['total' => 400_000, 'sudah' => 400_000, 'sisa' => 0,
            'sisa_teks' => 'Rp 0', 'lunas' => true],
    ])]);

    Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)
        ->call('ubahStatus', 1, 'dp_masuk')
        ->assertHasNoErrors();

    $dikirim = collect(Http::recorded())->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => in_array($p->method(), ['PATCH', 'PUT', 'POST'], true));

    expect($dikirim)->not->toBeNull('tidak ada permintaan perubahan keadaan yang terkirim');
    expect(json_encode($dikirim->data()))->toContain('dp_masuk')
        ->not->toContain('Sudah dibayar');
});
