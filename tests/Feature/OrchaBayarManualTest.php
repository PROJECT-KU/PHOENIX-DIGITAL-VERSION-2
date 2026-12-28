<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Mencatat pembayaran yang diterima admin sendiri.
 *
 * Private trip dan study tour tidak lewat formulir konfirmasi publik. Panitia
 * mentransfer lalu mengabari lewat WhatsApp, kadang cuma dengan kalimat "sudah
 * ditransfer ya" tanpa tangkapan layar. Yang memastikan uangnya benar-benar
 * masuk adalah admin yang membuka mutasi rekening — dan sebelum ini
 * pemeriksaan itu tidak punya tempat pulang.
 */
function adminBayar(): User
{
    $role = Role::create(['name' => 'uji-bayar-'.uniqid(), 'description' => 'Peran untuk uji bayar']);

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

function pendaftaranPalsu(array $ubah = []): array
{
    return array_merge([
        'id' => 7, 'kode' => 'OT-0309-K7QMXV', 'nama' => 'Panitia Sekolah',
        'whatsapp' => '081234567890', 'email' => null,
        'jumlah_peserta' => 42, 'pendamping_gratis' => 2, 'peserta_dibayar' => 40,
        'peserta' => [], 'jemput_per_titik' => [],
        'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false, 'peserta_belum_isi' => [],
        'paket' => ['id' => 5, 'nama' => 'Study Tour SMA', 'titik_jemput' => []],
        'tanggal_berangkat' => now()->addDays(20)->toDateString(),
        'hari_ke_berangkat' => 20, 'pengingat_pelunasan_pada' => null,
        'titik_jemput' => 'Halaman sekolah', 'catatan' => null,
        'status' => 'baru', 'status_label' => 'Baru',
        'riwayat_penggantian' => [], 'surat_penggantian' => null,
        'surat_penggantian_pada' => null,
        'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-0309-K7QMXV',
        'dibuat_pada' => now()->toIso8601String(),
        /*
         | 'sudah' bisa disetel per-uji, dan sengaja TIDAK dijepit ke total —
         | Orcha pun tidak menjepitnya. Yang dijepit cuma sisanya, dan
         | penjepitan itulah yang membuat kelebihan bayar tidak tersebut di
         | mana pun.
         */
        'tagihan' => [
            'total' => 20000000, 'total_teks' => 'Rp 20.000.000',
            'sudah' => (int) config('uji.sudah', 0),
            'sudah_teks' => 'Rp '.number_format((int) config('uji.sudah', 0), 0, ',', '.'),
            'sisa' => max(0, 20000000 - (int) config('uji.sudah', 0)),
            'sisa_teks' => 'Rp '.number_format(max(0, 20000000 - (int) config('uji.sudah', 0)), 0, ',', '.'),
            'dp' => 5000000, 'dp_teks' => 'Rp 5.000.000', 'dp_persen' => 25,
            'lunas' => config('uji.lunas', false), 'jenis_disarankan' => 'dp',
        ],
        'pembayaran' => [], 'pembatalan' => null,
    ], $ubah);
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    config()->set('uji.sudah', 0);
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/pembayaran') && $permintaan->method() === 'POST') {
            return Http::response(['pesan' => 'Pembayaran dicatat. Status pesanan ikut menjadi DP Masuk.'], 201);
        }

        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['baru' => 'Baru', 'dp_masuk' => 'DP Masuk'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)', 'pelunasan' => 'Pelunasan'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
                'paket_wisata' => [],
            ]]);
        }

        return Http::response(['data' => pendaftaranPalsu()]);
    });
});

test('tombolnya ada di bilah perkakas selama belum lunas', function () {
    /*
     | Mencatat pembayaran adalah TINDAKAN, sama seperti menghubungi pemesan —
     | bukan keterangan yang menempel pada ringkasan biaya. Terselip di bawah
     | batang kemajuan pembayaran, ia berada di tempat mata membaca angka lalu
     | berhenti.
     */
    /*
     | Urutannya berubah sejak bilah perkakas dikelompokkan: "Catat Uang
     | Masuk" kini tombol PERTAMA — ia yang dipakai tiap hari — sedangkan
     | berkas unduhan pindah ke laci di sebelahnya.
     */
    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertSeeInOrder(['Catat Uang Masuk', 'Excel', 'Total tagihan']);
});

test('tombolnya hilang begitu lunas', function () {
    /*
     | Tombol yang selalu ada tetapi tidak selalu berguna hanya menambah benda
     | yang harus diabaikan mata — dan mencatat pembayaran pada pesanan yang
     | sudah lunas hampir selalu salah orang.
     */
    config()->set('uji.lunas', true);

    // Diperiksa lewat pemanggil formulirnya, bukan lewat tulisan tombolnya:
    // keadaan kosong daftar pembayaran menyebut nama tombol itu di kalimatnya
    // ("barisnya muncul setelah Anda catat lewat Catat Uang Masuk"), jadi
    // memeriksa tulisannya bisa merah walau tombolnya memang sudah hilang.
    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertDontSee('bukaFormulirBayar');
});

test('atas nama pengirim terisi si pemesan lebih dulu', function () {
    // Yang paling sering benar tidak perlu diketik tiap kali.
    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->assertSet('bayar.atas_nama_pengirim', 'Panitia Sekolah')
        ->assertSet('bayar.tanggal_transfer', now()->toDateString());
});

test('nominal, bank, dan atas nama wajib', function () {
    /*
     | Bank dan atas nama yang dipakai mencocokkan dengan mutasi rekening saat
     | ada yang mempersoalkan. Catatan uang tanpa asal-usulnya cuma angka yang
     | harus dipercaya.
     |
     | Nominal dan atas nama DIKOSONGKAN dengan sengaja di sini: keduanya kini
     | terisi sendiri saat formulirnya dibuka (lihat dua uji di bawah), jadi
     | aturan wajibnya cuma kelihatan kalau admin menghapusnya — dan itu
     | memang bisa terjadi, karena kedua isian itu boleh disunting.
     */
    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->set('bayar.nominal', '')
        ->set('bayar.atas_nama_pengirim', '')
        ->call('catatBayar')
        ->assertHasErrors(['bayar.nominal', 'bayar.bank_pengirim', 'bayar.atas_nama_pengirim']);

    Http::assertNotSent(fn ($p) => $p->method() === 'POST');
});

test('nominal terisi sendiri sebesar tagihan yang Orcha sudah hitung', function () {
    /*
     | Angka di sini bukan angka bebas: admin sedang mencocokkan mutasi
     | rekening dengan tagihan yang sudah tertulis di layar yang sama.
     | Mengetiknya ulang berarti mengetik ulang angka jutaan — dan di situlah
     | satu digit paling mudah hilang.
     */
    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        // pendaftaranPalsu(): jenis_disarankan 'dp', dp Rp 5.000.000.
        // Tanpa awalan "Rp": awalannya sudah tercetak di sebelah isiannya,
        // jadi kalau ikut ditulis di nilainya ia tampil dua kali.
        ->assertSet('bayar.jenis', 'dp')
        ->assertSet('bayar.nominal', '5.000.000');
});

test('nominal yang terisi sendiri tetap boleh disunting', function () {
    // Transfer sering datang tidak persis sebesar tagihan: dicicil, atau
    // dibulatkan panitia. Isian yang terkunci akan menghalangi pencatatannya.
    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->set('bayar.nominal', '1000000')
        ->assertSet('bayar.nominal', '1.000.000');
});

test('tanggal transfer di masa depan ditolak sebelum dikirim', function () {
    // Transfer yang belum terjadi bukan transfer. Angka yang masuk lebih awal
    // membuat laporan bulan ini menyebut uang yang baru akan datang.
    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->set('bayar.nominal', '5000000')
        ->set('bayar.bank_pengirim', 'BCA')
        ->set('bayar.tanggal_transfer', now()->addDays(3)->toDateString())
        ->call('catatBayar')
        ->assertHasErrors('bayar.tanggal_transfer');
});

test('yang sah terkirim ke Orcha lalu formulirnya tertutup', function () {
    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->set('bayar.nominal', '5000000')
        ->set('bayar.bank_pengirim', 'BCA')
        ->set('bayar.jenis', 'dp')
        ->call('catatBayar')
        ->assertHasNoErrors()
        ->assertSet('bukaBayar', false);

    Http::assertSent(fn ($p) => str_contains($p->url(), '/pendaftaran/7/pembayaran')
        && $p->method() === 'POST'
        && $p['nominal'] === 5000000
        && $p['bank_pengirim'] === 'BCA');
});

test('peserta yang ditagih disebut terpisah saat ada pendamping gratis', function () {
    /*
     | "42 orang" pada rombongan yang dua di antaranya guru pendamping gratis
     | membuat siapa pun mengalikannya dengan harga satuan dan mendapat angka
     | yang tidak cocok dengan total tagihan di sebelahnya — lalu menyimpulkan
     | salah satunya salah.
     */
    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertSee('42 orang · 40 ditagih');
});

test('nominal tergambar bertitik dan titiknya tidak ikut terkirim', function () {
    /*
     | Nominal transfer sekolah berupa angka jutaan. "5000000" di layar memaksa
     | admin menghitung nolnya dengan jari sambil menatap mutasi rekening di
     | layar sebelah — dan itulah saat paling mudah meleset satu digit.
     |
     | Yang dikirim ke Orcha tetap angkanya: titik yang ikut membuat Orcha
     | menolaknya sebagai bukan-angka.
     */
    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->set('bayar.nominal', '5000000')
        ->assertSet('bayar.nominal', '5.000.000')
        ->set('bayar.bank_pengirim', 'BCA')
        ->call('catatBayar')
        ->assertHasNoErrors();

    Http::assertSent(fn ($p) => $p->method() === 'POST' && $p['nominal'] === 5000000);
});

test('nominal nol ditahan di layar, bukan dikirim lalu ditolak Orcha', function () {
    // Penolakan yang datang dari server lain sampai ke admin sebagai pesan
    // merah tanpa menunjuk kotak mana yang salah.
    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->set('bayar.nominal', '0')
        ->set('bayar.bank_pengirim', 'BCA')
        ->call('catatBayar')
        ->assertHasErrors('bayar.nominal');

    Http::assertNotSent(fn ($p) => $p->method() === 'POST');
});

test('bukti transfer bisa ikut diunggah, dan boleh kosong', function () {
    /*
     | Di formulir publik bukti wajib karena tanpa gambar tidak ada yang bisa
     | dicek. Di sini yang mencatat justru orang yang SUDAH mengecek — dan
     | sebagian panitia memang cuma menulis "sudah ditransfer ya".
     |
     | Mewajibkannya berarti pembayaran yang nyata tidak bisa dicatat karena
     | kurang sebuah gambar, dan yang terjadi berikutnya bukan admin mengejar
     | gambarnya melainkan pembayarannya tidak dicatat sama sekali.
     */
    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->set('bayar.nominal', '5000000')
        ->set('bayar.bank_pengirim', 'BCA')
        ->set('buktiBayar', \Illuminate\Http\UploadedFile::fake()->image('mutasi.jpg'))
        ->call('catatBayar')
        ->assertHasNoErrors();

    // Dikirim sebagai multipart bernama "bukti", bukan JSON.
    Http::assertSent(fn ($p) => str_contains($p->url(), '/pembayaran')
        && $p->hasFile('bukti'));
});

test('tanpa bukti, kirimannya JSON biasa — bukan multipart kosong', function () {
    /*
     | unggah() menuntut sebuah berkas dan meratakan seluruh nilainya jadi
     | teks. Memaksanya saat tidak ada berkasnya cuma menambah satu bentuk
     | kiriman yang harus ikut dipikirkan setiap kali jalur ini disunting.
     */
    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->set('bayar.nominal', '5000000')
        ->set('bayar.bank_pengirim', 'BCA')
        ->call('catatBayar')
        ->assertHasNoErrors();

    Http::assertSent(fn ($p) => str_contains($p->url(), '/pembayaran')
        && ! $p->hasFile('bukti')
        && $p['nominal'] === 5000000);
});

test('berkas yang bukan gambar ditolak di layar, bukan setelah terkirim', function () {
    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->set('bayar.nominal', '5000000')
        ->set('bayar.bank_pengirim', 'BCA')
        ->set('buktiBayar', \Illuminate\Http\UploadedFile::fake()->create('daftar.pdf', 100, 'application/pdf'))
        ->call('catatBayar')
        ->assertHasErrors('buktiBayar');

    Http::assertNotSent(fn ($p) => $p->method() === 'POST');
});

test('menutup formulir membuang buktinya, bukan menyisakannya', function () {
    // Bukti yang tertinggal akan ikut terkirim pada pencatatan berikutnya —
    // menempel pada pembayaran orang lain, dan tidak ada yang menyadarinya.
    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->set('buktiBayar', \Illuminate\Http\UploadedFile::fake()->image('mutasi.jpg'))
        ->call('tutupFormulirBayar')
        ->assertSet('buktiBayar', null);
});

test('tombolnya ikut menggeser tab ke Uang, bukan cuma membuka borangnya', function () {
    /*
     | Borang catat uang masuk tinggal DI DALAM panel x-show="tab === 'uang'",
     | sedangkan tombolnya di kepala halaman — terlihat di semua tab. Tanpa
     | penggeser tab, menekannya dari tab Peserta atau Pemesan membuka borang
     | di balik display:none: tombol utama layar ini tampak tidak melakukan
     | apa pun, dan satu-satunya petunjuk bahwa sesuatu terjadi adalah tab
     | lain yang harus ditebak sendiri.
     */
    $html = Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->html();

    expect($html)->toMatch('/wire:click="bukaFormulirBayar"\s+x-on:click="tab = .uang."/');
});

/*
|--------------------------------------------------------------------------
| Uang yang masuk MELEBIHI tagihannya
|--------------------------------------------------------------------------
|
| Orcha menjepit sisanya: sisa = max(0, total - sudah). Benar untuk menagih —
| tidak ada yang perlu ditagih lagi — tetapi akibatnya pesanan yang kelebihan
| dua juta terbaca PERSIS SAMA dengan yang dibayar pas: "Belum dibayar Rp 0",
| "Sudah lunas", batang kemajuan penuh.
|
| Jalan paling sering ke sini, dan yang ditanyakan pemilik proyek 24 Des 2026:
| admin membuatkan tautan DOKU, pemesan berubah pikiran dan transfer,
| transfernya dicatat — lalu tautan yang masih hidup setengah jam itu
| terlanjur dibayar juga. Uang yang sudah masuk tidak bisa ditarik kembali; ia
| dikembalikan atau disimpan jadi titipan saldo, dan keduanya hanya terjadi
| kalau ada yang TAHU.
*/

test('kelebihan bayar disebut angkanya di ringkasan uang', function () {
    config()->set('uji.sudah', 22000000);
    config()->set('uji.lunas', true);

    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        // Penandanya JUDUL pitanya, bukan frasa di tengah kalimat:
        // kalimatnya dibungkus Blade dan frasa yang melintasi
        // pembungkusan itu merah karena spasi, bukan karena pitanya
        // hilang. Sudah menggigit sekali di putaran ini.
        ->assertSee('Kelebihan bayar')
        // Selisihnya, bukan cuma "ada kelebihan": yang memutuskan mau
        // dikembalikan atau disimpan perlu angkanya, dan menghitung sendiri
        // 22 juta dikurangi 20 juta di kepala adalah tempat kekeliruan lahir.
        ->assertSee('Rp 2.000.000')
        // Kedua angka asalnya ikut disebut supaya klaimnya bisa diperiksa di
        // layar yang sama.
        ->assertSee('Rp 22.000.000')
        ->assertSee('Rp 20.000.000');
});

test('pembayaran yang pas TIDAK memunculkan peringatan kelebihan', function () {
    config()->set('uji.sudah', 20000000);
    config()->set('uji.lunas', true);

    // Lunas pas adalah keadaan yang paling sering terjadi. Pita yang berdiri
    // di situ berhenti berarti apa-apa saat benar-benar ada kelebihan.
    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertSee('Sudah lunas')
        ->assertDontSee('Kelebihan bayar');
});

test('kurang bayar juga tidak memunculkannya', function () {
    config()->set('uji.sudah', 5000000);

    Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertDontSee('Kelebihan bayar');
});

test('hitungannya dari sudah dikurangi total, dan tidak pernah negatif', function () {
    /*
     | Diperiksa pada METODENYA, bukan hanya pada kalimatnya: angka ini yang
     | dibacakan ke pemesan saat uangnya dikembalikan. Dan negatif di sini
     | berarti "kelebihan minus tiga juta" — kalimat yang tidak berarti apa
     | pun, yang lahir kalau penjepitannya dilepas.
     */
    config()->set('uji.sudah', 23500000);

    $layar = Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7]);

    expect($layar->instance()->kelebihanBayar())->toBe(3500000);
    expect($layar->instance()->kelebihanBayarTeks())->toBe('Rp 3.500.000');

    config()->set('uji.sudah', 1000000);

    $kurang = Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7]);

    expect($kurang->instance()->kelebihanBayar())->toBe(0);
    expect($kurang->instance()->kelebihanBayarTeks())->toBeNull();
});

/*
 | ---------------------------------------------------------------------------
 | Angka uang di kartu Ringkasan Uang tidak boleh pecah dua baris di ponsel
 |
 | Dicatat di RENCANA saat pratinjau PERTAMA halaman rincian lahir, lalu
 | dikerjakan: pada 390px dua kartu sebaris menyisakan 107px untuk angkanya,
 | dan "Rp 10.000.000" tergambar "Rp" di baris pertama lalu angkanya di baris
 | kedua. Terukur dengan Range::getClientRects() — dua kotak untuk satu teks.
 |
 | Kenapa ini bukan sekadar kurang rapi: pembaca angka uang yang pecah baris
 | menduga ada digit yang hilang, lalu memakai dugaannya untuk memutuskan.
 | Pada kartu bernama "Total tagihan" dugaan itu mahal.
 | ---------------------------------------------------------------------------
 */

test('kartu angka Ringkasan Uang selebar penuh di bawah 576px', function () {
    /*
     | Mengecilkan angkanya saja tidak cukup, dan itu diukur: pada .9375rem
     | "Rp 8.000.000" muat tetapi "Rp 10.000.000" masih pecah. Supaya 14
     | karakter muat, angkanya harus turun ke sekitar 0,8rem — angka utama
     | kartu yang lebih kecil daripada labelnya sendiri bukan perbaikan.
     */
    $html = Livewire::actingAs(adminBayar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->html();

    /*
     | Dihitung dengan awalan class="…", bukan kelasnya saja: komentar di blok
     | <style> IKUT terkirim sebagai isi halaman, dan komentar yang menyebut
     | nama kelasnya membuat hitungannya 5. Jebakan yang sama sudah empat kali
     | memerahkan uji di repo ini dalam dua hari.
     */
    expect(substr_count($html, 'class="col-12 col-sm-6 col-lg-3"'))->toBe(4)
        // Bentuk lamanya benar-benar pergi.
        ->and($html)->not->toContain('class="col-6 col-lg-3"');
});

test('kartu angka jadi satu baris mendatar di ponsel — dan HANYA yang isinya dua', function () {
    /*
     | Selebar penuh saja akan membuat halaman memanjang; kartunya jadi satu
     | baris mendatar (label kiri, angka kanan) supaya tinggi tegaknya
     | sebanding dengan dua baris kartu bertumpuk.
     |
     | Saringan :has() BUKAN kepintaran yang tidak perlu. Dicoba lebih dulu
     | tanpa saringan dan itu salah: lembar serah terima punya kartu
     | .orcha-ringkas yang di dalamnya ada label, angka, DAN blok rincian
     | tagihan. Dijadikan baris mendatar, labelnya "TOTAL TAGIHAN PENYEWA"
     | pecah tiga baris sementara rinciannya terjepit — lebih buruk daripada
     | sebelum diperbaiki. Ketahuan dari PNG; ketujuh angka melaporkan BERSIH
     | untuk bentuk itu juga.
     */
    $gaya = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/partials/gaya.blade.php'
    ));

    /*
     | Aturannya ada, tersaring, DAN nowrap-nya benar-benar di dalam aturan
     | itu.
     |
     | Bentuk pertama penjaga ini cuma toContain('white-space: nowrap') atas
     | seluruh berkas — dan berkas ini memuat nowrap di belasan tempat lain,
     | jadi ia LOLOS saat mutasi mencabut nowrap dari aturan angkanya.
     | Penjaga yang menguji keberadaan teks di berkas sebesar ini hampir
     | selalu lolos hampa; yang dicocokkan harus blok aturannya.
     */
    expect($gaya)->toContain('.orcha-ringkas:has(> .orcha-label-kecil + .angka:last-child)')
        ->toMatch(
            '/\.orcha-ringkas:has\(> \.orcha-label-kecil \+ \.angka:last-child\) > \.angka \{'
            .'[^}]*white-space:\s*nowrap/s'
        );

    /*
     | Dan saringannya BENAR-BENAR menyaring: di dalam blok <576px tidak boleh
     | ada aturan .orcha-ringkas yang telanjang, karena aturan itulah yang
     | memecah kartu lembar serah terima.
     */
    preg_match_all('/@media \(max-width: 575\.98px\) \{(.*?)\n    \}/s', $gaya, $blok);

    expect($blok[1])->not->toBeEmpty();

    foreach ($blok[1] as $isi) {
        expect($isi)->not->toMatch('/(^|[\s,{}])\.orcha-ringkas\s*\{/');
        expect($isi)->not->toMatch('/(^|[\s,{}])\.orcha-ringkas\s+\.angka\s*\{/');
    }
});
