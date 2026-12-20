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

test('tabelnya enam kolom, dan tanggal mulai & kembali jadi satu', function () {
    /*
     | Tujuh kolom membuat tabelnya lebih lebar daripada kartunya: terukur pada
     | 1440px, tombol Aksi terpotong di tepi kanan dan judul kolomnya ikut
     | hilang. Mulai dan kembali memang satu hal — rentang pemakaian.
     */
    $html = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    $thead = substr($html, strpos($html, '<thead>'), strpos($html, '</thead>') - strpos($html, '<thead>'));

    // '<th>' dan '<th ', bukan '<th' telanjang: yang terakhir ikut
    // menghitung '<thead>' itu sendiri.
    expect(preg_match_all('/<th[ >]/', $thead))->toBe(6);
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
    $isi = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    expect($isi)->toMatch('/@media \(min-width: 768px\)\s*\{[^@]*width:\s*1%/s');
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
    expect($isi)->toMatch('/class="dsb-tabel-samar"[^>]*>.*?Bus OH 1526/s');
});

test('salinan tanggal hanya terbit saat kolom Dipakai benar-benar hilang', function () {
    /*
     | .dsb-tabel-samar terbit di 768–1199,98px, tetapi kolom Dipakai
     | (.k-sedang) baru menghilang di bawah 992px. Tanpa kelas pembatasnya,
     | pada 992–1199,98px tanggalnya tertulis DUA KALI berdampingan — sekali
     | di salinan, sekali di kolomnya sendiri yang masih tampil.
     */
    $isi = Livewire::actingAs(swAdmin())->test(OrchaPenyewaanList::class)->html();

    expect($isi)->toContain('sw-salin-dipakai')
        ->toMatch('/@media \(min-width: 992px\)\s*\{\s*\.sw-tabel \.sw-salin-dipakai\s*\{\s*display:\s*none/s');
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
