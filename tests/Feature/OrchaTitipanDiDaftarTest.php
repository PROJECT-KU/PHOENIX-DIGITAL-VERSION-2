<?php

/**
 * Lencana titipan di DAFTAR pesanan — trip maupun sewa.
 *
 * Pintu semi-otomatis ketiga, dan yang terakhir. Tombol "Pakai titipan"
 * berdiri di halaman detail sejak 27 Desember 2026, dan itu menyelesaikan
 * separuh persoalan: ia bekerja untuk admin yang SUDAH membuka pesanan yang
 * tepat. Yang tidak diselesaikannya adalah bagaimana admin tahu pesanan mana
 * yang perlu dibuka. Tanpa lencana ini jawabannya "buka semuanya satu per
 * satu" — yang berarti tidak ada yang melakukannya, dan pelanggan menyetor
 * ulang penuh sementara titipannya menggantung.
 *
 * Yang dijaga: lencananya terbit dengan angkanya, tidak terbit saat nol,
 * kalimatnya BERBEDA untuk yang sudah dijanjikan kembali, dan pesanan batal
 * tidak menyebutnya sama sekali.
 */

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranList;
use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function otdAdmin(): User
{
    $peran = Role::create(['name' => 'uji-otd-'.uniqid(), 'description' => 'Peran uji titipan di daftar']);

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

/** Titipan seperti yang dikirim Orcha di tiap baris daftar. */
function otdTitipan(
    int $nominal, bool $janji = false, int $jumlah = 1,
    ?int $pernah = null, int $dipakai = 0, int $kembali = 0,
): array {
    $rp = fn (int $n) => 'Rp '.number_format($n, 0, ',', '.');

    return [
        'nominal' => $nominal,
        'nominal_teks' => $rp($nominal),
        'jumlah' => $jumlah,
        'minta_kembali' => $janji,

        // Riwayatnya. Bawaannya MENUTUP — pernah = sisa + dipakai + kembali —
        // karena fikstur yang tidak menutup akan membuat uji di bawah
        // membuktikan bentuk yang tidak pernah dikirim Orcha.
        'pernah' => $pernah ?? ($nominal + $dipakai + $kembali),
        'pernah_teks' => $rp($pernah ?? ($nominal + $dipakai + $kembali)),
        'terpakai' => $dipakai, 'terpakai_teks' => $rp($dipakai),
        'dikembalikan' => $kembali, 'dikembalikan_teks' => $rp($kembali),
    ];
}

/** Kelebihan bayar seperti yang dikirim Orcha di tiap baris daftar. */
function otdKelebihan(int $lebih = 0, int $dicatat = 0, int $sisaTagihan = 0): array
{
    $rp = fn (int $n) => 'Rp '.number_format($n, 0, ',', '.');

    return [
        'nominal' => $lebih, 'nominal_teks' => $rp($lebih),
        'sudah_dicatat' => $dicatat, 'sudah_dicatat_teks' => $rp($dicatat),
        'belum_dicatat' => max(0, $lebih - $dicatat),
        'belum_dicatat_teks' => $rp(max(0, $lebih - $dicatat)),
        'sisa_tagihan' => $sisaTagihan,
        // Lunas dan "punya kelebihan" tidak bisa dipisah: uang yang lebih
        // banyak daripada tagihan berarti tagihannya sudah tertutup.
        'lunas' => $lebih > 0 || $sisaTagihan <= 0,
    ];
}

function otdBarisTrip(int $id, array $ubah = []): array
{
    return array_merge([
        'id' => $id, 'kode' => 'OT-1711-A'.$id, 'nama' => 'Pemesan '.$id,
        'whatsapp' => '08120000000'.$id, 'email' => null,
        'jumlah_peserta' => 2, 'pendamping_gratis' => 0, 'peserta_dibayar' => 2,
        'peserta' => [], 'jemput_per_titik' => [],
        'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false, 'peserta_belum_isi' => [],
        'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo', 'titik_jemput' => []],
        'keberangkatan_id' => 11,
        'keberangkatan' => ['id' => 11, 'rentang_tanggal' => '4 – 6 Des 2026', 'aktif' => true],
        'tanggal_berangkat' => now()->addDays(20)->toDateString(),
        'hari_ke_berangkat' => 20, 'pengingat_pelunasan_pada' => null,
        'titik_jemput' => 'Terminal', 'catatan' => null, 'catatan_internal' => null,
        'status' => 'baru', 'status_label' => 'Baru',
        'riwayat_penggantian' => [], 'surat_penggantian' => null, 'surat_penggantian_pada' => null,
        'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-1711-A'.$id,
        'dibuat_pada' => now()->toIso8601String(),
        'tagihan' => [
            'total' => 4000000, 'total_teks' => 'Rp 4.000.000',
            'sudah' => 0, 'sudah_teks' => 'Rp 0',
            'sisa' => 4000000, 'sisa_teks' => 'Rp 4.000.000',
            'dp' => 1000000, 'dp_teks' => 'Rp 1.000.000', 'dp_persen' => 25,
            'lunas' => false, 'jenis_disarankan' => 'dp',
        ],
        'pembayaran' => [], 'pembatalan' => null, 'angsuran' => null,
        'titipan' => otdTitipan(0),
        // Bawaannya MASIH bertagihan: itu keadaan yang paling banyak, dan
        // lencana titipan memang hanya berguna di situ.
        'kelebihan' => otdKelebihan(sisaTagihan: 4_000_000),
    ], $ubah);
}

function otdBarisSewa(int $id, array $ubah = []): array
{
    return array_merge([
        'id' => $id, 'kode' => 'SW-1711-'.$id, 'nama' => 'Penyewa '.$id,
        'whatsapp' => '08120000000'.$id,
        'kendaraan' => ['nama' => 'Avanza 2022 · AB 1234 CD', 'transmisi' => 'Matic'],
        'tanggal_mulai' => now()->addDays($id)->toDateString(),
        'tanggal_selesai' => now()->addDays($id + 2)->toDateString(),
        'jam_mulai' => '08:00', 'jam_selesai' => '17:00',
        'durasi_label' => '3 hari', 'dengan_sopir' => true,
        'status' => 'baru', 'status_label' => 'Baru',
        'estimasi_biaya' => 850000,
        'terlambat' => false, 'terlambat_menit' => 0,
        'dikembalikan_pada' => null, 'total_denda' => 0,
        'titipan' => otdTitipan(0),
        'kelebihan' => otdKelebihan(sisaTagihan: 850_000),
    ], $ubah);
}

function otdPasang(array $daftar, string $jalur): void
{
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) use ($daftar) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['baru' => 'Baru', 'dp_masuk' => 'DP Masuk', 'batal' => 'Batal'],
                'status_penyewaan' => ['baru' => 'Baru', 'batal' => 'Batal'],
                'jenis_pembayaran' => ['dp' => 'DP'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
                'paket_wisata' => [],
            ]]);
        }

        return Http::response([
            'data' => $daftar,
            'meta' => ['halaman' => 1, 'halaman_terakhir' => 1, 'total' => count($daftar),
                'jumlah_tab' => ['semua' => count($daftar)]],
        ]);
    });
}

test('baris pendaftaran yang pemesannya punya titipan diberi lencananya', function () {
    otdPasang([
        otdBarisTrip(1, ['titipan' => otdTitipan(750000, jumlah: 2)]),
        otdBarisTrip(2),
    ], 'pendaftaran');

    $html = Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html();

    /*
     | Penandanya teks LENCANANYA, dan sejak 29 Des 2026 teks itu menyebut
     | pemiliknya: titipan menempel pada ORANG, bukan pada pesanan, dan
     | lencana yang tidak mengatakannya membuat beberapa baris milik orang
     | yang sama terbaca sebagai beberapa titipan yang berbeda.
     */
    expect($html)->toContain('titipan pemesan Rp 750.000');
    // SATU lencana, bukan dua. Lencana pada baris yang tidak punya titipan
    // membuat seluruh penandanya berhenti berarti dalam sehari.
    //
    // Dihitung lewat MARKAHNYA, bukan lewat kalimatnya: kalimat yang sama
    // juga ada di atribut title, jadi satu lencana terhitung dua kali dan
    // penjaganya merah atas layar yang sebenarnya benar.
    expect(substr_count($html, 'style="--c: #0f766e"'))->toBe(1);
});

test('yang sudah dijanjikan kembali mendapat KALIMAT yang berbeda, bukan cuma warna', function () {
    /*
     | Menawarkan "pakai saja" atas uang yang sudah dijanjikan balik berarti
     | memakai uang yang sudah punya tujuan lain — dan yang mengetahuinya
     | belakangan adalah pelanggannya. Warna saja tidak cukup: admin yang
     | sedang terburu-buru membaca angkanya, bukan warnanya.
     */
    otdPasang([
        otdBarisTrip(1, ['titipan' => otdTitipan(500000, janji: true)]),
    ], 'pendaftaran');

    $html = Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html();

    expect($html)->toContain('menunggu dikembalikan')
        // Bentuk MARKAH, bukan kalimat: kalimat "punya titipan Rp 500.000"
        // memang ikut ada di atribut title lencana janji, dan penjaga yang
        // mencocokkannya akan merah atas layar yang benar.
        ->toContain('style="--c: #9a3412"')
        ->not->toContain('style="--c: #0f766e"');
});

test('baris tanpa titipan tidak menggambar apa pun', function () {
    otdPasang([otdBarisTrip(1)], 'pendaftaran');

    expect(Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html())
        ->not->toContain('bi-piggy-bank-fill');
});

test('kunci titipan yang TIDAK ADA sama sekali tidak melempar', function () {
    /*
     | Layar lama bisa saja menerima balasan Orcha versi sebelumnya — saat
     | penyebaran kedua repo tidak serempak, dan itu keadaan yang normal.
     | Halaman yang melempar karena kunci yang belum ada membuat seluruh
     | daftar pesanan hilang, bukan cuma lencananya.
     */
    $baris = otdBarisTrip(1);
    unset($baris['titipan']);

    otdPasang([$baris], 'pendaftaran');

    expect(Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html())
        ->not->toContain('bi-piggy-bank-fill');
});

test('daftar sewa mendapat penanda yang sama', function () {
    /*
     | Dua daftar, satu perlakuan. Penanda yang cuma ada di salah satunya
     | mengajari admin bahwa "tidak ada lencana" berarti "tidak punya
     | titipan" — kesimpulan yang benar di satu layar dan salah di
     | sebelahnya.
     */
    otdPasang([
        otdBarisSewa(1, ['titipan' => otdTitipan(400000)]),
        otdBarisSewa(2),
    ], 'penyewaan');

    $html = Livewire::actingAs(otdAdmin())->test(OrchaPenyewaanList::class)->html();

    expect($html)->toContain('Titipan pemesan Rp 400.000');
    // Satu baris berlencana dari dua baris. Dihitung lewat kelas pada
    // markah barisnya, bukan lewat nama kelas di mana pun — yang juga
    // muncul di lembar gayanya sendiri.
    expect(substr_count($html, 'class="sw-titipan"'))->toBe(1);
});

test('pesanan sewa yang BATAL tidak menyebut titipan sama sekali', function () {
    /*
     | Sama alasannya dengan sisa tagihan yang sudah lebih dulu disembunyikan
     | pada baris batal: tidak ada yang akan dibayar dari titipan itu, dan
     | menyebutnya di sana adalah tawaran untuk memakai uang pada pesanan
     | yang sudah tidak jalan.
     */
    otdPasang([
        otdBarisSewa(1, ['status' => 'batal', 'status_label' => 'Batal',
            'titipan' => otdTitipan(400000)]),
    ], 'penyewaan');

    expect(Livewire::actingAs(otdAdmin())->test(OrchaPenyewaanList::class)->html())
        ->not->toContain('Titipan pemesan Rp 400.000');
});

/** Menulis satu tangkapan pratinjau dari URL hidup. */
function otdTulis(string $nama, string $jalur, User $admin): void
{
    $halaman = test()->actingAs($admin)->get($jalur)->assertOk()->getContent();

    // Tanpa livewire.js, Alpine tidak jalan dan ketujuh angka keluar NOL —
    // bukan karena rapi, melainkan karena tidak ada yang terukur.
    expect($halaman)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/'.$nama.'.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman
    ));

    expect(file_exists($dir.'/'.$nama.'.html'))->toBeTrue();
}

test('beberapa baris milik orang yang SAMA menyebut bahwa titipannya satu', function () {
    /*
     | Cacat yang dilaporkan pemilik proyek 29 Des 2026, dan laporannya
     | tepat: tiga baris pesanan atas nama orang yang sama, ketiganya
     | berlencana "punya titipan Rp 3.575.000", dan yang membacanya
     | menjumlahkan ketiganya jadi Rp 10.725.000.
     |
     | Lencananya tidak pernah salah — titipan menempel pada NOMOR, bukan
     | pada pesanan — tetapi tidak ada satu pun tanda yang mengatakan begitu.
     | Tiga angka yang sama berderet terbaca sebagai tiga hal yang berbeda,
     | dan itulah pembacaan yang paling wajar kalau tidak ada yang
     | membantahnya.
     */
    $sama = ['whatsapp' => '081234567890', 'nama' => 'Joko',
        'titipan' => otdTitipan(3_575_000, jumlah: 2, pernah: 6_800_000, dipakai: 3_225_000)];

    otdPasang([
        otdBarisTrip(1, $sama),
        otdBarisTrip(2, $sama),
        otdBarisTrip(3, $sama),
    ], 'pendaftaran');

    $html = Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html();

    // Ketiganya — bukan cuma yang pertama. Penjelas yang muncul sekali
    // justru memperkuat salah bacanya: dua baris sisanya lalu terlihat
    // seperti titipan yang LAIN.
    expect(substr_count($html, 'satu titipan, 3 pesanan'))->toBe(3);
    expect(substr_count($html, 'class="pd-titipan-bersama"'))->toBe(3);

    /*
     | Penjelasnya duduk DI DALAM pembungkus teks, bukan jadi anak lencana.
     | Lencananya inline-flex satu baris: sebagai anak lencana, penjelas jadi
     | KOLOM KETIGA di samping ikon dan teks — masing-masing ±55px, dan
     | nominalnya pecah tiga baris. Terlihat di tangkapan 1280px, dua kali,
     | sebelum pembungkus ini ada. Markahnya yang menahannya, jadi markahnya
     | yang dijaga.
     |
     | IKONNYA ikut dijaga di dalam pembungkus yang sama, 29 Des 2026.
     | Sebagai anak lencana ia kolom tersendiri, dan kolom Keadaan cuma
     | selebar ±142px — 20px yang diambilnya membuat kalimatnya memakan lima
     | baris, dengan jalur kosong setinggi dua baris di bawah ikonnya.
     | Mengembalikannya keluar tidak akan merahkan satu pun uji lain.
     */
    /*
     | `[^<]*` di antara nominal dan penjelasnya, bukan `.*?`.
     |
     | Bentuk `.*?` yang dipakai sebelumnya menjaga URUTAN saja, bukan
     | KEDUDUKAN: menyisipkan `</span>` sesudah nominal — persis cacat yang
     | hendak dicegah, karena penjelasnya lalu jadi anak lencana lagi — tetap
     | dicocokkannya. Terbukti lewat mutasi 29 Des 2026, dan mutan itu HIJAU.
     |
     | Gantinya BUKAN `[^<]*`: di antara keduanya ada penanda morph Livewire
     | (`<!--[if BLOCK]><![endif]-->`) yang disisipkan @if, jadi `[^<]*`
     | merah atas layar yang benar — sudah dicoba. Yang dilarang cuma satu
     | hal, dan itu yang dituliskan: tidak boleh ada `</span>` di antaranya.
     */
    expect($html)->toMatch(
        '/<span class="pd-titipan-isi"><i class="bi [^"]+"><\/i>[^<]*Rp 3\.575\.000(?:(?!<\/span>).)*?<span class="pd-titipan-bersama">/s'
    );
});

test('pemesan yang cuma punya satu pesanan di halaman ini tidak diberi penjelas itu', function () {
    /*
     | Kalimat yang menjelaskan hal yang tidak sedang terjadi mengajari orang
     | untuk melewati keterangan berikutnya — termasuk yang benar-benar perlu
     | dibaca.
     */
    otdPasang([
        otdBarisTrip(1, ['titipan' => otdTitipan(750_000)]),
        otdBarisTrip(2, ['titipan' => otdTitipan(500_000)]),
    ], 'pendaftaran');

    $html = Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html();

    // Penandanya BENTUK MARKAHNYA. Nama kelas telanjang juga ada di aturan
    // gaya blok <style> halaman ini, jadi penjaga yang mencocokkannya akan
    // merah atas layar yang sebenarnya benar.
    expect($html)->toContain('titipan pemesan Rp 750.000')
        ->not->toContain('class="pd-titipan-bersama"')
        // Keterangannya ikut dijaga, bukan cuma lencananya: keduanya dibangun
        // di tempat yang BERBEDA — span-nya di Blade, kalimatnya di PHP — jadi
        // penjaga yang cuma memeriksa salah satunya membiarkan separuhnya
        // menyimpang tanpa ada yang merah.
        ->not->toContain('Pemesan yang sama punya');
});

test('pesanan sewa BATAL tidak ikut dihitung sebagai pesanan yang berbagi titipan', function () {
    /*
     | Daftar sewa menyembunyikan lencana pada pesanan BATAL — tidak ada yang
     | akan dibayar dari titipan itu. Tetapi barisnya tetap ada, dan kalau
     | ikut terhitung, satu-satunya lencana yang tergambar akan berkata "satu
     | titipan untuk 2 pesanannya" di halaman yang cuma menampilkan SATU.
     | Admin lalu mencari pesanan kedua yang memang tidak terlihat.
     |
     | Versi pertama penjaga ini memakai dua baris milik orang BERBEDA dan
     | lolos hampa: mencabut penyaringnya tidak mengubah apa pun, karena
     | pengelompokannya memang per nomor. Yang membuktikannya harus dua baris
     | satu nomor yang salah satunya tidak tergambar.
     */
    $sama = ['whatsapp' => '081234567890', 'nama' => 'Joko',
        'titipan' => otdTitipan(400_000)];

    otdPasang([
        otdBarisSewa(1, $sama),
        otdBarisSewa(2, $sama + ['status' => 'batal', 'status_label' => 'Batal']),
    ], 'penyewaan');

    $html = Livewire::actingAs(otdAdmin())->test(OrchaPenyewaanList::class)->html();

    // Satu lencana tergambar, dan ia tidak menjanjikan pesanan kedua.
    expect(substr_count($html, 'class="sw-titipan"'))->toBe(1);
    // Penandanya BENTUK MARKAHNYA, lagi: kalimat "satu titipan untuk …"
    // juga ada di komentar aturan gayanya, dan komentar CSS ikut terkirim ke
    // peramban. Ketiga kali jebakan yang sama di putaran ini.
    expect($html)->not->toContain('class="sw-titipan-bersama"')
        ->not->toContain('Pemesan yang sama punya');
});

test('keterangan lencananya menyebut yang PERNAH masuk dan yang sudah dipakai', function () {
    /*
     | Pertanyaan yang memulai semuanya: "di data ada punya titipan
     | Rp 3.575.000 tetapi saat dihitung manual berbeda, kenapa?". Jawabannya
     | ada — Rp 3.225.000 sudah dipakai sebulan sebelumnya — tapi tidak ada
     | satu pun tempat di layar ini yang menyebutkannya.
     |
     | Ditaruh di keterangan lencana, bukan di lencananya: yang dicari mata
     | saat memindai daftar tetap nominalnya, dan angka kedua di lencana yang
     | sama justru menambah hal yang bisa salah dibaca.
     */
    otdPasang([
        otdBarisTrip(1, ['titipan' => otdTitipan(
            3_575_000, jumlah: 2, pernah: 6_800_000, dipakai: 3_225_000
        )]),
    ], 'pendaftaran');

    $html = Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html();

    expect($html)->toContain('Angka ini milik PEMESANNYA, bukan pesanan ini.')
        ->toContain('Pernah masuk Rp 6.800.000, Rp 3.225.000 sudah dipakai.');
});

test('keterangannya TIDAK mengulang angka yang sama saat belum ada yang keluar', function () {
    /*
     | "Pernah masuk Rp 750.000" di bawah lencana "titipan pemesan
     | Rp 750.000" membuat orang mencari bedanya, tidak menemukan apa pun,
     | lalu curiga salah satunya keliru — kebalikan dari yang hendak
     | diperbaiki kalimat ini.
     */
    otdPasang([otdBarisTrip(1, ['titipan' => otdTitipan(750_000)])], 'pendaftaran');

    expect(Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html())
        ->not->toContain('Pernah masuk');
});

test('Orcha yang belum mengirim riwayatnya tidak membuat daftarnya merah', function () {
    /*
     | lemon dan Orcha dipasang terpisah. Selama jeda di antaranya, daftar
     | ini menerima bentuk LAMA — tanpa kunci pernah/terpakai sama sekali.
     | Yang boleh terjadi: keterangannya lebih pendek. Yang tidak boleh:
     | seluruh daftar pesanan hilang karena satu kunci yang belum ada.
     */
    $lama = otdTitipan(750_000);
    unset($lama['pernah'], $lama['pernah_teks'], $lama['terpakai'],
        $lama['terpakai_teks'], $lama['dikembalikan'], $lama['dikembalikan_teks']);

    otdPasang([otdBarisTrip(1, ['titipan' => $lama])], 'pendaftaran');

    expect(Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html())
        ->toContain('titipan pemesan Rp 750.000')
        ->not->toContain('Pernah masuk');
});

test('penjelasnya bertahan sesudah daftarnya dimuat ulang Livewire', function () {
    /*
     | Berkas daftar ini punya riwayat sendiri dengan penyisip penanda morph
     | Livewire: sebuah percabangan yang kehilangan penanda pembukanya
     | membuat halamannya TETAP termuat sekali, lalu rusak pada pembaruan
     | BERIKUTNYA. Jadi merender sekali tidak membuktikan apa pun —
     | percabangan barunya harus ikut dimuat ulang.
     */
    $sama = ['whatsapp' => '081234567890', 'nama' => 'Joko',
        'titipan' => otdTitipan(3_575_000, jumlah: 2, pernah: 6_800_000, dipakai: 3_225_000)];

    otdPasang([otdBarisTrip(1, $sama), otdBarisTrip(2, $sama)], 'pendaftaran');

    $layar = Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)
        ->set('cari', 'Joko');

    expect($layar->html())->toContain('satu titipan, 2 pesanan');
});

test('daftar sewa mendapat penjelas yang sama', function () {
    /*
     | Dua daftar, satu perlakuan — aturan yang sudah berlaku untuk lencananya
     | dan berlaku juga untuk penjelasnya. Penjelas yang cuma ada di salah
     | satunya mengajari admin bahwa "tidak ada penjelas" berarti "titipan
     | yang berbeda", kesimpulan yang benar di satu layar dan salah di
     | sebelahnya.
     */
    $sama = ['whatsapp' => '081234567890', 'nama' => 'Joko',
        'titipan' => otdTitipan(400_000, pernah: 900_000, dipakai: 500_000)];

    otdPasang([otdBarisSewa(1, $sama), otdBarisSewa(2, $sama)], 'penyewaan');

    $html = Livewire::actingAs(otdAdmin())->test(OrchaPenyewaanList::class)->html();

    expect(substr_count($html, 'satu titipan, 2 pesanan'))->toBe(2);
    expect($html)->toContain('Pernah masuk Rp 900.000, Rp 500.000 sudah dipakai.');
});

test('baris yang kelebihan bayarnya belum tercatat diberi lencana sendiri', function () {
    /*
     | Ditemukan pemilik proyek 29 Des 2026 dari layarnya sendiri, dan
     | pertanyaannya tepat: "bukannya titipan itu sisa dari tagihan?" —
     | pesanan yang dibayar nol memang tidak melahirkan titipan, tetapi
     | pesanan yang dibayar LEBIH seharusnya melahirkannya.
     |
     | Satu pesanan berstatus Lunas: tagihan Rp 675.000, uang masuk
     | Rp 1.000.000, dan Rp 325.000 yang masih kami pegang tidak tercatat
     | sebagai kewajiban kepada siapa pun. Tombol "Simpan jadi titipan" sudah
     | berdiri di halaman detail sejak 28 Des — yang tidak ada adalah cara
     | mengetahui pesanan mana yang perlu dibuka.
     */
    otdPasang([
        otdBarisTrip(1, ['kelebihan' => otdKelebihan(325_000)]),
        otdBarisTrip(2),
    ], 'pendaftaran');

    $html = Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html();

    expect($html)->toContain('kelebihan bayar Rp 325.000')
        ->toContain('belum jadi titipan');

    // SATU lencana dari dua baris. Lencana pada baris yang tidak punya
    // kelebihan membuat seluruh penandanya berhenti berarti dalam sehari.
    expect(substr_count($html, 'style="--c: #92400e"'))->toBe(1);
});

test('kelebihan yang SUDAH tercatat tidak diberi lencana lagi', function () {
    /*
     | Lencana yang terus muncul setelah titipannya dibuat menyuruh admin
     | mencatatnya untuk kedua kalinya — dan yang menurutinya melahirkan
     | kewajiban kedua atas uang yang sama.
     */
    otdPasang([otdBarisTrip(1, ['kelebihan' => otdKelebihan(325_000, dicatat: 325_000)])], 'pendaftaran');

    expect(Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html())
        ->not->toContain('belum jadi titipan');
});

test('lencana titipan TIDAK tergambar di baris yang sudah lunas', function () {
    /*
     | Pertanyaan pemilik proyek yang melahirkan perubahan ini: kenapa baris
     | yang sudah Lunas tetap berlencana "punya titipan Rp 3.575.000"?
     | Lencana itu menawarkan "uangnya bisa dipakai untuk pesanan ini", dan
     | pada pesanan yang sudah lunas tidak ada yang bisa dibayar — tawarannya
     | kosong, dan yang menerimanya membuka pesanan lalu tidak menemukan
     | tombol apa pun.
     */
    otdPasang([otdBarisTrip(1, [
        'titipan' => otdTitipan(3_575_000, jumlah: 2),
        'kelebihan' => otdKelebihan(sisaTagihan: 0),
    ])], 'pendaftaran');

    expect(Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html())
        ->not->toContain('titipan pemesan Rp 3.575.000');
});

test('lencana titipan TETAP tergambar selama masih ada yang bisa dibayar', function () {
    // Kebalikan dari penjaga di atas, dan ia yang menahannya dari terlalu
    // jauh: menyembunyikan lencana di semua baris akan lolos salah satu saja.
    otdPasang([otdBarisTrip(1, [
        'titipan' => otdTitipan(3_575_000, jumlah: 2),
        'kelebihan' => otdKelebihan(sisaTagihan: 1_710_000),
    ])], 'pendaftaran');

    expect(Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html())
        ->toContain('titipan pemesan Rp 3.575.000');
});

test('Orcha yang belum mengirim kelebihan dianggap MASIH bertagihan', function () {
    /*
     | lemon dan Orcha dipasang terpisah. Selama jeda di antaranya, daftar
     | menerima bentuk lama tanpa kunci `kelebihan` sama sekali. Pilihannya
     | dua: menganggap lunas (lencana titipan hilang di semua baris) atau
     | menganggap masih bertagihan (lencana muncul seperti sebelumnya).
     |
     | Yang kedua, dan sadar: lencana yang kelebihan masih bisa diabaikan
     | admin, sedangkan lencana yang hilang di seluruh layar tidak akan ada
     | yang menyadarinya sampai ada pelanggan menyetor ulang penuh.
     */
    $baris = otdBarisTrip(1, ['titipan' => otdTitipan(750_000)]);
    unset($baris['kelebihan']);

    otdPasang([$baris], 'pendaftaran');

    expect(Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html())
        ->toContain('titipan pemesan Rp 750.000')
        ->not->toContain('belum jadi titipan');
});

test('pesanan yang sama diketik BEDA EJAAN tetap terhitung satu pemesan', function () {
    /*
     | Pesanan menyimpan nomor seperti yang diketik orangnya; `0812-3456-789`
     | benar-benar ada di basis data produksi. Mengelompokkan dari ejaan
     | mentah membuat dua pesanan orang yang sama terhitung dua orang —
     | padahal titipannya satu, dan justru pesan "jangan dijumlahkan" itulah
     | yang hilang.
     |
     | Kuncinya datang dari Orcha, yang memiliki aturan penyeragamannya.
     */
    $titipan = otdTitipan(500_000) + [];
    $titipan['kunci'] = '08123456789';

    otdPasang([
        otdBarisTrip(1, ['whatsapp' => '0812-3456-789', 'titipan' => $titipan]),
        otdBarisTrip(2, ['whatsapp' => '+62 812 3456 789', 'titipan' => $titipan]),
    ], 'pendaftaran');

    $html = Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html();

    expect(substr_count($html, 'satu titipan, 2 pesanan'))->toBe(2);
});

test('baris yang LUNAS tidak ikut dihitung sebagai pesanan yang berbagi titipan', function () {
    /*
     | Dilaporkan pemilik proyek 29 Des 2026 dari layarnya sendiri, dan
     | laporannya tepat: tiga pesanan atas satu nomor, yang pertama LUNAS.
     | Lencana titipan sudah benar hilang di baris lunas itu — tetapi dua
     | lencana yang tersisa tetap berkata "satu titipan, 3 pesanan".
     |
     | Angka yang menyebut lebih banyak daripada yang terlihat menyuruh orang
     | mencari baris ketiga yang tidak ada di halaman itu, lalu membuka
     | halaman berikutnya untuk sesuatu yang memang bukan di sana. Cacat yang
     | lahir justru DARI perbaikan sebelumnya: syaratnya diketik di dua
     | tempat, dan hanya satu yang ikut berubah.
     */
    // Satu nomor untuk ketiganya, dan KUNCI-nya ikut — nomor bawaan fikstur
    // berbeda per baris, jadi tanpa ini ketiganya terbaca sebagai tiga orang
    // dan penjelasnya memang tidak pernah muncul: uji yang lolos hampa.
    $joko = ['whatsapp' => '0812-3456-789', 'nama' => 'joko',
        'titipan' => otdTitipan(3_575_000, jumlah: 2) + ['kunci' => '08123456789']];

    otdPasang([
        otdBarisTrip(1, $joko + ['kelebihan' => otdKelebihan(325_000, sisaTagihan: 0)]),
        otdBarisTrip(2, $joko + ['kelebihan' => otdKelebihan(sisaTagihan: 1_710_000)]),
        otdBarisTrip(3, $joko + ['kelebihan' => otdKelebihan(sisaTagihan: 675_000)]),
    ], 'pendaftaran');

    $html = Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html();

    // Dua lencana titipan yang tersisa, dan keduanya menyebut DUA.
    expect(substr_count($html, 'satu titipan, 2 pesanan'))->toBe(2);
    expect($html)->not->toContain('satu titipan, 3 pesanan');
});

test('pemesan yang SATU-SATUNYA pesanan berlencana tidak diberi penjelas itu', function () {
    /*
     | Kebalikan dari penjaga di atas, dan ia yang menahannya dari terlalu
     | jauh. Dua pesanan satu orang, salah satunya lunas: yang tersisa cuma
     | SATU lencana, dan "satu titipan, 1 pesanan" adalah kalimat
     | yang tidak menerangkan apa pun.
     */
    $joko = ['whatsapp' => '0812-3456-789', 'nama' => 'joko',
        'titipan' => otdTitipan(3_575_000, jumlah: 2) + ['kunci' => '08123456789']];

    otdPasang([
        otdBarisTrip(1, $joko + ['kelebihan' => otdKelebihan(sisaTagihan: 0)]),
        otdBarisTrip(2, $joko + ['kelebihan' => otdKelebihan(sisaTagihan: 675_000)]),
    ], 'pendaftaran');

    $html = Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html();

    expect($html)->toContain('titipan pemesan Rp 3.575.000');

    // Jarumnya MARKAH, bukan kalimat telanjang: frasa "satu titipan untuk"
    // ada juga di komentar aturan gayanya, dan komentar CSS ikut terkirim ke
    // peramban. Sudah tiga kali membuat uji merah atas layar yang benar.
    expect($html)->not->toContain('class="pd-titipan-bersama"');
});

test('penjelas titipan tidak diawali titik pemisah yang menggantung', function () {
    /*
     | Dipersoalkan pemilik proyek 29 Des 2026 dari tangkapan layarnya
     | sendiri: lencana titipan di daftar trip membungkus jadi empat baris,
     | dan baris penjelasnya diawali "·".
     |
     | Titik itu benar sewaktu penjelasnya masih menyambung kalimat di
     | baris yang sama. Begitu ia jadi baris SENDIRI, tidak ada apa pun di
     | kirinya untuk dipisahkan — yang membaca melihat butir daftar yang cuma
     | satu, atau salah ketik. Dijaga di dua layar sekaligus karena markahnya
     | memang diketik dua kali, di dua berkas: mutasi membuktikan bahwa
     | memasangnya kembali di salah satunya saja lolos tanpa merah.
     */
    $pemesan = ['whatsapp' => '0812-3456-789',
        'titipan' => otdTitipan(3_575_000, jumlah: 2) + ['kunci' => '08123456789']];

    otdPasang([
        otdBarisTrip(1, $pemesan),
        otdBarisTrip(2, $pemesan),
        otdBarisTrip(3, ['kelebihan' => otdKelebihan(325_000)]),
    ], 'pendaftaran');
    $trip = Livewire::actingAs(otdAdmin())->test(OrchaPendaftaranList::class)->html();

    // Penjelasnya memang tergambar — tanpa ini penjaga di bawahnya lolos
    // hampa pada halaman yang kebetulan tidak punya satu pun penjelas.
    expect(substr_count($trip, 'class="pd-titipan-bersama"'))->toBeGreaterThanOrEqual(3);
    expect($trip)->not->toContain('-bersama">·');
});

test('penjelas titipan di daftar sewa juga tanpa titik yang menggantung', function () {
    // Layar sewa punya markahnya SENDIRI; mutasi membuktikan memasang titik
    // itu kembali di salah satu layar saja lolos tanpa merah.
    //
    // Dipisah dari penjaga trip di atas, bukan digabung: Http::fake yang
    // dipanggil dua kali MENUMPUK stub-nya, dan yang pertama tetap yang
    // menjawab — daftar sewa lalu menerima baris pendaftaran, dan ujinya
    // mati di kolom kendaraan yang tidak ada. Sudah terjadi.
    $pemesan = ['whatsapp' => '0812-3456-789',
        'titipan' => otdTitipan(3_575_000, jumlah: 2) + ['kunci' => '08123456789']];

    otdPasang([
        otdBarisSewa(1, $pemesan),
        otdBarisSewa(2, $pemesan),
        otdBarisSewa(3, ['kelebihan' => otdKelebihan(300_000)]),
    ], 'penyewaan');
    $sewa = Livewire::actingAs(otdAdmin())->test(OrchaPenyewaanList::class)->html();

    expect(substr_count($sewa, 'class="sw-titipan-bersama"'))->toBeGreaterThanOrEqual(3);
    expect($sewa)->not->toContain('-bersama">·');
});

test('lencana titipan di daftar sewa juga hilang saat barisnya lunas', function () {
    /*
     | Penjaga yang sama untuk pendaftaran sudah ada, tapi layar sewa punya
     | markahnya SENDIRI — syaratnya diketik dua kali, di dua berkas. Mutasi
     | membuktikannya: melonggarkan syarat di penyewaan/index.blade.php
     | melewati seluruh berkas uji ini tanpa satu pun merah.
     */
    otdPasang([otdBarisSewa(1, [
        'titipan' => otdTitipan(400_000),
        'kelebihan' => otdKelebihan(sisaTagihan: 0),
    ])], 'penyewaan');

    expect(Livewire::actingAs(otdAdmin())->test(OrchaPenyewaanList::class)->html())
        ->not->toContain('Titipan pemesan Rp 400.000');
});

test('lencana titipan di daftar sewa tetap ada selama masih bertagihan', function () {
    // Kebalikannya, supaya penjaga di atas tidak lolos dengan menyembunyikan
    // lencana itu di semua baris sewa.
    otdPasang([otdBarisSewa(1, [
        'titipan' => otdTitipan(400_000),
        'kelebihan' => otdKelebihan(sisaTagihan: 850_000),
    ])], 'penyewaan');

    expect(Livewire::actingAs(otdAdmin())->test(OrchaPenyewaanList::class)->html())
        ->toContain('Titipan pemesan Rp 400.000');
});

test('daftar sewa mendapat lencana kelebihan bayar yang sama', function () {
    // Dua daftar, satu perlakuan.
    otdPasang([
        otdBarisSewa(1, ['kelebihan' => otdKelebihan(300_000)]),
        otdBarisSewa(2),
    ], 'penyewaan');

    $html = Livewire::actingAs(otdAdmin())->test(OrchaPenyewaanList::class)->html();

    expect($html)->toContain('Kelebihan bayar Rp 300.000');
    expect(substr_count($html, 'class="sw-titipan is-lebih"'))->toBe(1);
});

test('tulis pratinjau lencana titipan di daftar pendaftaran', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    // Disusun persis seperti tangkapan yang dipersoalkan pemilik proyek:
    // dua baris milik orang yang sama dengan angka titipan yang sama
    // berderet, satu baris LUNAS yang kelebihan bayarnya belum tercatat,
    // satu baris milik orang lain yang titipannya menunggu dikembalikan,
    // dan satu baris tanpa apa-apa. Tangkapan yang semua barisnya seragam
    // tidak membuktikan apa pun tentang bedanya.
    $joko = ['whatsapp' => '0812-3456-789', 'nama' => 'Joko Santoso',
        'titipan' => otdTitipan(3575000, jumlah: 2, pernah: 6800000, dipakai: 3225000)
            + ['kunci' => '08123456789']];

    otdPasang([
        otdBarisTrip(1, $joko),
        otdBarisTrip(2, $joko),
        otdBarisTrip(3, $joko + ['kelebihan' => otdKelebihan(325000)]),
        otdBarisTrip(4, ['nama' => 'Pak Hari Santoso',
            'titipan' => otdTitipan(1500000, janji: true)]),
        otdBarisTrip(5, ['nama' => 'Bu Sri']),
    ], 'pendaftaran');

    otdTulis('daftar-titipan-trip', '/admin/orcha/pendaftaran', otdAdmin());
})->group('pratinjau');

test('tulis pratinjau lencana titipan di daftar sewa', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    // Dua baris pertama milik orang yang SAMA — tangkapan yang semua
    // barisnya milik orang berbeda tidak pernah memuat penjelasnya, jadi
    // tidak membuktikan apa pun tentang yang baru dipasang.
    $eva = ['whatsapp' => '081234567890', 'nama' => 'Bu Eva Kurniawati',
        'titipan' => otdTitipan(400000, pernah: 900000, dipakai: 500000)];

    otdPasang([
        otdBarisSewa(1, $eva),
        otdBarisSewa(2, $eva),
        // Baris LUNAS yang kelebihannya belum tercatat: inilah satu-satunya
        // bentuk yang membedakan layar sewa sesudah perubahan ini.
        otdBarisSewa(3, ['nama' => 'Pak Dedi Gunawan',
            'kelebihan' => otdKelebihan(300000)]),
        otdBarisSewa(4, ['nama' => 'Pak Hari Santoso',
            'titipan' => otdTitipan(1500000, janji: true)]),
        otdBarisSewa(5, ['nama' => 'Bu Sri']),
    ], 'penyewaan');

    otdTulis('daftar-titipan-sewa', '/admin/orcha/penyewaan', otdAdmin());
})->group('pratinjau');
