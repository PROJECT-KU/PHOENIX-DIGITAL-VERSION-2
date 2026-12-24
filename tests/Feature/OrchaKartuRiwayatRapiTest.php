<?php

/**
 * Bentuk kartu "Riwayat Pendaftaran Ini" di layar Detail Pendaftaran.
 *
 * Lahir dari tangkapan layar pemilik proyek: tiga puluh tiga kejadian
 * tergambar sebagai enam puluh enam baris. Tiap kejadian memakan DUA baris —
 * lencana aksi + waktu + nama di atas, lalu "ringkasan" di bawahnya — dan
 * ringkasan itu dirakit Orcha sebagai "<aksi> — kunci: nilai"
 * (ApiController::jejak), jadi awalannya SELALU kalimat yang sama persis
 * dengan lencana di atasnya.
 *
 * Pada jejak yang tidak punya rincian sama sekali (membuka riwayat kesehatan,
 * unduh kwitansi) baris kedua itu pengulangan murni: separuh tinggi kartu
 * tidak menambah satu pun keterangan, sementara dua pertiga lebarnya kosong.
 */

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function adminKartuRiwayat(): User
{
    $role = Role::create(['name' => 'uji-riwayat-'.uniqid(), 'description' => 'uji kartu riwayat']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

function pendaftaranKartuRiwayat(): array
{
    return [
        'id' => 21, 'kode' => 'OT-0112-AVJJYA', 'nama' => 'Bu Sri',
        'whatsapp' => '081234567890', 'email' => null,
        'jumlah_peserta' => 1, 'pendamping_gratis' => 0, 'peserta_dibayar' => 1,
        'peserta' => [], 'jemput_per_titik' => [], 'bus_per_kelompok' => [],
        'kamar_per_kelompok' => [], 'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false,
        'peserta_belum_isi' => [],
        'paket' => ['id' => 5, 'nama' => 'Dieng Sunrise', 'titik_jemput' => []],
        'keberangkatan_id' => null, 'keberangkatan' => null,
        'tanggal_berangkat' => '2026-12-20', 'hari_ke_berangkat' => 7,
        'pengingat_pelunasan_pada' => null, 'titik_jemput' => 'Jogja',
        'catatan' => null, 'catatan_internal' => null,
        'status' => 'dp_masuk', 'status_label' => 'DP Masuk',
        'riwayat_penggantian' => [], 'surat_penggantian' => null,
        'surat_penggantian_pada' => null, 'tautan_kesehatan' => null,
        'dibuat_pada' => '2026-11-17T08:00:00+07:00',
        'tagihan' => [
            'total' => 800000, 'total_teks' => 'Rp 800.000',
            'sudah' => 300000, 'sudah_teks' => 'Rp 300.000',
            'sisa' => 500000, 'sisa_teks' => 'Rp 500.000',
            'dp' => 200000, 'dp_teks' => 'Rp 200.000', 'dp_persen' => 25,
            'lunas' => false, 'jenis_disarankan' => 'pelunasan',
        ],
        'pembayaran' => [], 'pembatalan' => null,
    ];
}

/** Jejak sebagaimana dikirim Orcha: ringkasan selalu diawali aksinya. */
function jejakKartuRiwayat(): array
{
    return [
        ['id' => 1, 'admin' => 'Asthana', 'aksi' => 'membuka riwayat kesehatan',
            'ringkasan' => 'membuka riwayat kesehatan',
            'waktu' => '2026-12-13T19:53:00+07:00', 'waktu_teks' => '13 Desember 2026, 19:53'],
        ['id' => 2, 'admin' => 'Asthana', 'aksi' => 'unduh surat tagihan pendaftaran',
            'ringkasan' => 'unduh surat tagihan pendaftaran — jenis: pelunasan, nominal: 472500',
            'waktu' => '2026-12-13T19:52:00+07:00', 'waktu_teks' => '13 Desember 2026, 19:52'],
        ['id' => 3, 'admin' => null, 'aksi' => 'ubah status pendaftaran',
            // Bentuk LAIN yang juga sah: kalimat bebas yang tidak diawali aksinya.
            'ringkasan' => 'jumlah peserta 4 jadi 5',
            'waktu' => '2026-12-12T22:25:00+07:00', 'waktu_teks' => '12 Desember 2026, 22:25'],
    ];
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['dp_masuk' => 'DP Masuk'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)'],
                'kategori_paket' => ['open_trip' => 'Open Trip'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
                'paket_wisata' => [],
            ]]);
        }

        if (str_contains($permintaan->url(), '/jejak-audit')) {
            // Penitipan, bukan Http::fake() kedua: panggilan kedua tidak
            // menggantikan stub yang sudah terdaftar di beforeEach.
            return Http::response(['data' => app()->bound('uji.riwayat-ubah')
                ? app('uji.riwayat-ubah')
                : jejakKartuRiwayat()]);
        }

        return Http::response(['data' => pendaftaranKartuRiwayat()]);
    });
});

function htmlKartuRiwayat(): string
{
    return Livewire::actingAs(adminKartuRiwayat())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 21])
        ->call('togelRiwayat')
        ->html();
}

test('awalan ringkasan yang cuma mengulang lencananya dibuang', function () {
    /*
     | Cacat nyata: "unduh surat tagihan pendaftaran" tergambar DUA kali pada
     | satu kejadian — sekali sebagai lencana, sekali lagi sebagai awalan
     | kalimat di baris bawahnya. Yang berguna cuma ekornya.
     */
    $html = htmlKartuRiwayat();

    expect(substr_count($html, 'unduh surat tagihan pendaftaran'))->toBe(1)
        // Ekornya kini medan berlabel, bukan kalimat "kunci: nilai" — lihat
        // "nama kolom tidak pernah tergambar dengan garis bawahnya" di bawah.
        // Uji ini sempat merekam bentuk kalimatnya, yang waktu itu memang
        // yang terjadi.
        ->and($html)->toContain('>Jenis</span>')
        ->and($html)->toContain('>Pelunasan</span>')
        ->and($html)->toContain('>Rp 472.500</span>');
});

test('jejak tanpa rincian tidak menyisakan baris kosong', function () {
    /*
     | "membuka riwayat kesehatan" ringkasannya SAMA PERSIS dengan aksinya.
     | Sesudah awalannya dibuang tidak ada sisa apa pun, dan barisnya memang
     | tidak boleh digambar — bukan digambar kosong.
     */
    $html = htmlKartuRiwayat();

    expect(substr_count($html, 'membuka riwayat kesehatan'))->toBe(1)
        // Tiga kejadian, tetapi hanya DUA yang punya rincian: "unduh surat
        // tagihan" membawa dua medan, kalimat bebas membawa satu.
        ->and(substr_count($html, 'pd-jejak-rinci" style'))->toBe(3)
        ->and(substr_count($html, 'class="pd-jejak-baris"'))->toBe(3);
});

test('ringkasan yang bentuknya lain tergambar utuh, tidak dipotong', function () {
    /*
     | Yang dibuang HANYA awalan yang benar-benar cocok dengan aksinya. Kalau
     | suatu hari Orcha mengubah bentuk ringkasannya, kalimatnya harus
     | tergambar apa adanya — bukan hilang separuh tanpa ada yang tahu.
     */
    expect(htmlKartuRiwayat())->toContain('jumlah peserta 4 jadi 5');
});

test('tanggalnya naik jadi judul kelompok, jam saja yang tersisa di tiap baris', function () {
    /*
     | Sebelum ini tiap baris mengulang "13 Desember 2026" lengkap — sebelas
     | kejadian pada hari yang sama berarti sebelas kali tanggal yang sama.
     */
    $html = htmlKartuRiwayat();

    // Dua hari berbeda pada data uji.
    expect(substr_count($html, 'class="pd-jejak-hari"'))->toBe(2)
        ->and($html)->toContain('13 Desember 2026')
        ->and($html)->toContain('2 catatan')   // 13 Des: dua kejadian
        ->and($html)->toContain('1 catatan')   // 12 Des: satu kejadian
        // Jamnya terpisah dari tanggalnya.
        ->and($html)->toContain('>19:53</span>');
});

test('yang tidak tercatat namanya disebut, bukan dibiarkan kosong', function () {
    /*
     | Sel kosong membuat pembacanya menebak: belum terisi, atau memang tidak
     | ada? Pada daftar audit perbedaan itu penting.
     */
    expect(htmlKartuRiwayat())->toContain('tanpa nama');
});

test('patokan ukur ada di PENAMPUNG, bukan di kisinya sendiri', function () {
    /*
     | Cacat nyata saat mengerjakan ini, dan sunyi: container query TIDAK
     | boleh mengubah elemen yang jadi containernya — aturannya diabaikan
     | tanpa galat. Waktu `container-type` masih menempel di .pd-jejak-kisi,
     | kisinya tetap grid di lebar ponsel sementara barisnya sudah jadi flex,
     | jadi tiap baris mendarat di satu sel dan saling bertumpuk. Terukur:
     | tumpangTindih=3 pada 390px.
     */
    $html = htmlKartuRiwayat();

    expect($html)
        ->toMatch('/\.pd-jejak\s*\{[^}]*container-type:\s*inline-size/')
        ->toContain('@container jejak-pendaftaran (max-width: 34rem)')
        // Kisinya sendiri TIDAK boleh jadi container.
        ->not->toMatch('/\.pd-jejak-kisi\s*\{[^}]*container-type/');
});

test('baris memakai display:contents supaya kolom jamnya sejajar antarbaris', function () {
    /*
     | Tanpa ini tiap baris jadi kisinya sendiri: jamnya bergeser-geser
     | mengikuti panjang lencana masing-masing, dan daftarnya berhenti
     | terbaca sebagai daftar.
     */
    expect(htmlKartuRiwayat())->toMatch('/\.pd-jejak-baris\s*\{\s*display:\s*contents/');
});

test('nama pengubah mengalir di baris yang sama, tidak ditambat ke tepi kanan', function () {
    /*
     | Pembalikan keputusan sebelumnya, dan sebabnya terukur.
     |
     | Dulu namanya sel kisi KETIGA yang isinya didorong ke kanan, supaya
     | lebar kartu terpakai sampai ujung alih-alih berhenti di sepertiga kiri.
     | Yang terjadi: lebarnya memang terpakai, tetapi yang mengisi ujung ke
     | ujung cuma dua benda kecil di dua tepi — dan di antaranya LUBANG.
     | Terukur getBoundingClientRect pada kisi 834px: 518px kosong di baris
     | tanpa rincian, 466px di baris bertermin, lalu 191px dan 122px. Lubang
     | yang dipindah ke tengah justru lebih terlihat daripada ruang kosong di
     | tepi, dan itu yang dilaporkan pemilik proyek sebagai "masih ada space
     | kosong".
     |
     | Yang menjaga daftarnya tetap terbaca sebagai daftar bukan lagi kolom
     | nama, melainkan kolom JAM yang masih sejajar — jadi kisinya tinggal dua
     | kolom, dan namanya anak terakhir di dalam kolom teks.
     */
    $html = htmlKartuRiwayat();

    expect($html)
        // Dua kolom, bukan tiga.
        ->toMatch('/\.pd-jejak-kisi\s*\{[^}]*grid-template-columns:\s*auto minmax\(0, 1fr\);/')
        // Tidak ada lagi yang ditambat ke kanan — di kisi maupun di lebar ponsel.
        ->not->toMatch('/\.pd-jejak-oleh\s*\{[^}]*justify-content:\s*flex-end/')
        ->not->toMatch('/\.pd-jejak-oleh\s*\{[^}]*margin-left:\s*auto/');

    // Namanya benar-benar DI DALAM kolom teks, bukan sel tersendiri:
    // gayanya saja tidak cukup, karena markah yang masih memisahkannya akan
    // tetap meninggalkan sel ketiga yang kosong.
    expect($html)->toMatch('/pd-jejak-oleh.*?<\/span>\s*<\/span>\s*<\/div>/s');
});

test('angka uang di keterangan ditulis sebagai uang, bukan angka mentah', function () {
    /*
     | Dilaporkan pemilik proyek dari layar sungguhan: "nominal: 472500".
     |
     | Aturannya SUDAH ADA sejak lama — tetapi hanya di layar Jejak Audit,
     | yang memecah keterangan jadi rincian berlabel. Kartu ini menggambar
     | jejak yang SAMA dalam bentuk kalimat, dan tidak pernah ikut
     | merapikannya. Kelalaian yang bentuknya persis seperti 'kanal' dan
     | 'bukti' di endpoint pendaftaran: dua tempat menyusun satu hal, yang
     | satu tertinggal, dan tidak ada galat apa pun — ia cuma menampilkan hal
     | yang salah, diam-diam.
     |
     | Karena itu aturannya sekarang satu kelas bersama (OrchaUangJejak),
     | bukan disalin ke sini.
     */
    app()->instance('uji.riwayat-ubah', [[
        'id' => 9, 'admin' => 'Asthana', 'aksi' => 'unduh surat tagihan pendaftaran',
        'ringkasan' => 'unduh surat tagihan pendaftaran — jenis: pelunasan, nominal: 472500',
        'waktu' => '2026-12-13T19:52:00+07:00', 'waktu_teks' => '13 Desember 2026, 19:52',
    ]]);

    $html = htmlKartuRiwayat();

    expect($html)->toContain('>Rp 472.500</span>')
        ->not->toContain('472500');
});

test('angka yang BUKAN uang dibiarkan apa adanya', function () {
    /*
     | "jumlah_peserta: 4" yang berubah jadi "Rp 4" adalah cacat yang lebih
     | buruk daripada angka mentah: ia terbaca seolah benar.
     */
    app()->instance('uji.riwayat-ubah', [[
        'id' => 10, 'admin' => 'Bu Rina', 'aksi' => 'ubah data pendaftaran',
        'ringkasan' => 'ubah data pendaftaran — jumlah_peserta: 4, nominal: 150000',
        'waktu' => '2026-12-13T21:27:00+07:00', 'waktu_teks' => '13 Desember 2026, 21:27',
    ]]);

    $html = htmlKartuRiwayat();

    expect($html)->toContain('>Jumlah peserta</span>')
        ->toContain('>4</span>')
        ->toContain('>Rp 150.000</span>')
        ->not->toContain('Rp 4<');
});

/*
 | ---------------------------------------------------------------------------
 | Nama kolom basis data, dan medan yang jawabannya kosong
 |
 | Dilaporkan pemilik proyek dari layar sungguhan, dengan tangkapan layar:
 | "paket: Open Trip Dieng Sunrise (UJI COBA), kategori: open_trip,
 | jumlah_peserta: 9, pendamping_gratis: 0, nama_terdata: 9,
 | paket_dibuat_dari_rab: , rab: tanpa rab" — tergambar apa adanya di kartu.
 |
 | Dua cacat dalam satu baris, dan keduanya sudah lama TIDAK ada di daftar
 | Jejak Audit: layar itu memecah keterangannya jadi medan berlabel sejak
 | awal. Kartu ini menyusunnya sendiri, dan tertinggal — kejadian KEDUA dengan
 | bentuk yang sama persis, di kartu yang sama (yang pertama: angka uang
 | mentah, yang melahirkan OrchaUangJejak).
 |
 | Karena itu yang dipindah kali ini bukan satu aturannya, melainkan seluruh
 | perakitnya: OrchaRincianJejak.
 | ---------------------------------------------------------------------------
 */

test('nama kolom tidak pernah tergambar dengan garis bawahnya', function () {
    /*
     | Garis bawah itu bukan kerapian yang bisa ditawar: ia memberi tahu
     | pembacanya bahwa yang ia lihat bukan kalimat yang ditulis untuknya,
     | melainkan isi basis data yang tak sengaja ikut tercetak.
     */
    app()->instance('uji.riwayat-ubah', [[
        'id' => 11, 'admin' => 'Asthana', 'aksi' => 'daftarkan rombongan dari admin',
        'ringkasan' => 'daftarkan rombongan dari admin — paket: Open Trip Dieng Sunrise, '
            .'kategori: open_trip, jumlah_peserta: 9, pendamping_gratis: 0, nama_terdata: 9',
        'waktu' => '2026-12-24T00:31:00+07:00', 'waktu_teks' => '24 Desember 2026, 00:31',
    ]]);

    $html = htmlKartuRiwayat();

    /*
     | Yang diperiksa ISI KOTAKNYA, bukan seluruh halaman: "open_trip" juga
     | hidup sebagai pemilih CSS lencana keperluan ([data-keperluan=…]), dan
     | penjaga yang menjaring seluruh halaman akan merah karena pemilih itu —
     | menunjuk hal yang sama sekali bukan cacatnya. Bentuk kekeliruan yang
     | sudah berulang di repo ini: yang tercocok komentarnya/gayanya, bukan
     | markahnya.
     */
    preg_match_all('/<span class="pd-jejak-rinci"[^>]*>(.*?)<\/span>\s*<\/span>/s', $html, $kotak);

    expect($kotak[0])->not->toBeEmpty();

    foreach ($kotak[0] as $satu) {
        expect($satu)->not->toContain('_', "garis bawah tergambar: {$satu}");
    }

    expect($html)
        ->toContain('>Jumlah peserta</span>')
        ->toContain('>Pendamping gratis</span>')
        ->toContain('>Nama terdata</span>')
        // Nilai berkode ikut bernama: petanya dari rujukan Orcha.
        ->toContain('>Open Trip</span>');
});

test('medan yang jawabannya kosong dibuang, bukan digambar sebagai kotak hampa', function () {
    /*
     | Orcha mengirim "paket_dibuat_dari_rab: " — titik dua tanpa apa pun
     | sesudahnya — untuk paket yang memang tidak lahir dari RAB. Digambar apa
     | adanya ia jadi kotak berisi nama medan dan ruang kosong, yang terbaca
     | sebagai data yang GAGAL DIMUAT, bukan sebagai jawaban "tidak ada".
     | Jawaban itu sudah disebut medan sebelahnya ("rab: tanpa rab").
     |
     | Ini juga butir `wadahKosong` pada tujuh angka: kotak tanpa isi.
     */
    app()->instance('uji.riwayat-ubah', [[
        'id' => 12, 'admin' => 'Asthana', 'aksi' => 'daftarkan rombongan dari admin',
        'ringkasan' => 'daftarkan rombongan dari admin — nama_terdata: 9, '
            .'paket_dibuat_dari_rab: , rab: tanpa rab',
        'waktu' => '2026-12-24T00:31:00+07:00', 'waktu_teks' => '24 Desember 2026, 00:31',
    ]]);

    $html = htmlKartuRiwayat();

    // Dua medan tergambar, bukan tiga.
    expect(substr_count($html, 'pd-jejak-rinci" style'))->toBe(2)
        ->and($html)->not->toContain('Paket dibuat dari rab')
        ->and($html)->toContain('>Nama terdata</span>')
        ->and($html)->toContain('>Tanpa rab</span>');

    // Dan tidak ada kotak yang nilainya hampa.
    expect($html)->not->toContain('pd-jejak-nilai"></span>');
});

test('dua layar merakit rincian yang sama dengan satu perakit', function () {
    /*
     | Penjaga terhadap kejadian KETIGA.
     |
     | Dua kali kartu ini tertinggal dari daftar Jejak Audit karena masing-
     | masing menyusun sendiri hal yang sama, dan dua-duanya tidak pernah
     | melempar galat — ia hanya menampilkan hal yang salah, diam-diam. Yang
     | diuji di sini bukan tampilannya, melainkan bahwa keduanya memanggil
     | perakit yang SATU: hasilnya wajib identik untuk keterangan yang sama.
     */
    $keterangan = 'paket: Dieng, kategori: open_trip, jumlah_peserta: 9, nominal: 472500';
    $peta = ['open_trip' => 'Open Trip'];

    $bersama = \App\Support\OrchaRincianJejak::pecah($keterangan, $peta);

    // Layar Jejak Audit menerusinya, tidak menyalinnya.
    $sumberDaftar = file_get_contents(
        (new ReflectionClass(\App\Livewire\Pages\Admin\Orcha\JejakAudit\OrchaJejakAuditList::class))->getFileName()
    );
    $sumberDetail = file_get_contents(
        (new ReflectionClass(OrchaPendaftaranDetail::class))->getFileName()
    );

    expect($sumberDaftar)->toContain('OrchaRincianJejak::pecah(')
        ->and($sumberDetail)->toContain('OrchaRincianJejak::pecah(')
        // Perakitnya tidak boleh hidup lagi di salah satu layar.
        ->and($sumberDaftar)->not->toContain('explode(\':\', $potong, 2)')
        ->and($sumberDetail)->not->toContain('explode(\':\', $potong, 2)');

    expect($bersama)->toHaveCount(4)
        ->and($bersama[1])->toMatchArray(['label' => 'Kategori', 'nilai' => 'Open Trip'])
        ->and($bersama[3])->toMatchArray(['label' => 'Nominal', 'nilai' => 'Rp 472.500']);
});

test('tiap medan punya warnanya sendiri sampai ke markah kartu', function () {
    /*
     | Satu warna untuk seluruh label membuat nama medan dan jawabannya
     | mengalir jadi satu untaian; mata harus mengeja titik dua untuk tahu di
     | mana satu medan berakhir. Warnanya dari nama medannya, jadi "Paket"
     | berwarna sama di mana pun — termasuk sama dengan di layar Jejak Audit.
     */
    app()->instance('uji.riwayat-ubah', [[
        'id' => 13, 'admin' => 'Asthana', 'aksi' => 'daftarkan rombongan dari admin',
        'ringkasan' => 'daftarkan rombongan dari admin — paket: Dieng, kategori: open_trip, '
            .'jumlah_peserta: 9',
        'waktu' => '2026-12-24T00:31:00+07:00', 'waktu_teks' => '24 Desember 2026, 00:31',
    ]]);

    preg_match_all('/pd-jejak-rinci" style="--c: (#[0-9a-f]{6})"/', htmlKartuRiwayat(), $cocok);

    expect($cocok[1])->toHaveCount(3)
        ->and(array_unique($cocok[1]))->toHaveCount(3);

    // Dari palet bersama, bukan dikarang per layar.
    foreach ($cocok[1] as $warna) {
        expect(in_array($warna, \App\Support\OrchaRincianJejak::WARNA, true))
            ->toBeTrue("warna {$warna} di luar palet");
    }
});
