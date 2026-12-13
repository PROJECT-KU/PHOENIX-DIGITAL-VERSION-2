<?php

/**
 * Bentuk kartu "Uang Masuk" di layar Detail Pendaftaran.
 *
 * Lahir dari keluhan pemilik proyek atas tangkapan layarnya: satu pembayaran
 * tergambar sebagai ENAM baris beruntun yang masing-masing bergaya sendiri —
 * angka besar, keping jingga + tanggal, tulisan ungu berikon, rumus
 * "DIBAYAR Rp 203.304 = Rp 202.500 + kode unik 804", kode mono, lalu kutipan
 * catatan admin — semuanya merapat ke kiri sementara lebih dari separuh lebar
 * kartunya kosong.
 *
 * Dua hal yang diperbaiki, dan keduanya dijaga di sini:
 *
 *   1. Penandanya (jenis, tanggal, metode, nomor tagihan, bukti) jadi SATU
 *      deret, bukan tiga baris yang masing-masing berhenti di sepertiga lebar.
 *   2. Pecahan nominal gerbang jadi tiga PETAK berlabel, bukan satu rumus
 *      sebaris yang terbaca sebagai kalimat.
 *
 * Dan satu yang ikut ketahuan saat diukur: kolom gambar di kiri cuma ditempati
 * transfer manual, jadi tiga nominal berjajar ke bawah pada tiga tepi kiri
 * berbeda. Kolomnya dibubarkan; buktinya pindah ke deret penanda.
 */

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function adminUangMasuk(): User
{
    $role = Role::create(['name' => 'uji-uang-'.uniqid(), 'description' => 'uji tampilan uang masuk']);

    foreach (['akses_orcha', 'view_orcha_kesehatan'] as $nama) {
        $izin = Permission::firstOrCreate(['name' => $nama],
            ['display_name' => $nama, 'group' => 'orcha', 'description' => 'uji']);
        $role->permissions()->attach($izin->id);
    }

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

/**
 * Empat pembayaran yang menjelajahi SEMUA cabang baris: gerbang (punya
 * pecahan), transfer manual tanpa bukti, transfer manual berbukti, titipan
 * saldo. Satu baris saja tidak cukup — cacat tepi-kiri yang berbeda-beda itu
 * justru hanya terlihat kalau cabangnya bercampur.
 */
function bayarSegalaCabang(): array
{
    return [
        [
            'id' => 301, 'kanal' => 'doku',
            'nominal' => 2025000, 'nominal_formatted' => 'Rp 2.025.000',
            'jenis' => 'dp', 'jenis_label' => 'Uang Muka (DP)',
            'status' => 'diterima', 'status_label' => 'Diterima',
            'bank_pengirim' => 'Virtual Account BANK Mandiri', 'atas_nama_pengirim' => 'Bu Sri',
            'tanggal_transfer' => '2026-11-18', 'bukti' => null,
            'catatan_admin' => 'Masuk otomatis lewat gerbang pembayaran.',
            'rincian' => ['total' => 2025804, 'pokok' => 2025000, 'kode_unik' => 804,
                'invoice' => 'INV-OT17110001-20261118-0914'],
        ],
        [
            'id' => 302, 'kanal' => 'transfer',
            'nominal' => 3000000, 'nominal_formatted' => 'Rp 3.000.000',
            'jenis' => 'angsuran', 'jenis_label' => 'Angsuran',
            'status' => 'diterima', 'status_label' => 'Diterima',
            'bank_pengirim' => 'BCA', 'atas_nama_pengirim' => 'Sri Rahayu',
            'tanggal_transfer' => '2026-11-26', 'bukti' => null,
            'catatan_admin' => null, 'rincian' => null,
        ],
        [
            'id' => 304, 'kanal' => 'transfer',
            'nominal' => 1000000, 'nominal_formatted' => 'Rp 1.000.000',
            'jenis' => 'angsuran', 'jenis_label' => 'Angsuran',
            'status' => 'menunggu', 'status_label' => 'Menunggu',
            'bank_pengirim' => 'Bank Mandiri', 'atas_nama_pengirim' => 'Sri Rahayu',
            'tanggal_transfer' => '2026-11-29', 'bukti' => '/storage/bukti/slip.jpg',
            'catatan_admin' => null, 'rincian' => null,
        ],
        [
            'id' => 303, 'kanal' => 'saldo',
            'nominal' => 1500000, 'nominal_formatted' => 'Rp 1.500.000',
            'jenis' => 'pelunasan', 'jenis_label' => 'Pelunasan',
            'status' => 'diterima', 'status_label' => 'Diterima',
            'bank_pengirim' => '', 'atas_nama_pengirim' => 'Bu Sri',
            'tanggal_transfer' => '2026-12-01', 'bukti' => null,
            'catatan_admin' => 'Dipindah dari titipan pesanan OT-1609-BATAL02.',
            'rincian' => null,
        ],
    ];
}

function barisUangMasuk(array $ubah = []): array
{
    $baris = array_merge([
        'id' => 9, 'kode' => 'OT-1711-UANG01', 'nama' => 'Bu Sri',
        'whatsapp' => '081234567890', 'email' => 'sri@contoh.test',
        'jumlah_peserta' => 4, 'pendamping_gratis' => 0, 'peserta_dibayar' => 4,
        'peserta' => [], 'jemput_per_titik' => [], 'bus_per_kelompok' => [],
        'kamar_per_kelompok' => [], 'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false,
        'peserta_belum_isi' => [],
        'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo', 'titik_jemput' => []],
        'keberangkatan_id' => 11,
        'keberangkatan' => ['id' => 11, 'rentang_tanggal' => '4 – 6 Des 2026', 'aktif' => true],
        'tanggal_berangkat' => '2026-12-04', 'hari_ke_berangkat' => 20,
        'pengingat_pelunasan_pada' => null, 'titik_jemput' => 'Terminal',
        'catatan' => null, 'catatan_internal' => null,
        'status' => 'dp_masuk', 'status_label' => 'DP Masuk',
        'riwayat_penggantian' => [], 'surat_penggantian' => null,
        'surat_penggantian_pada' => null, 'tautan_kesehatan' => null,
        'dibuat_pada' => '2026-11-17T08:00:00+07:00',
        'tagihan' => [
            'total' => 8000000, 'total_teks' => 'Rp 8.000.000',
            'sudah' => 7525000, 'sudah_teks' => 'Rp 7.525.000',
            'sisa' => 475000, 'sisa_teks' => 'Rp 475.000',
            'dp' => 2000000, 'dp_teks' => 'Rp 2.000.000', 'dp_persen' => 25,
            'lunas' => false, 'jenis_disarankan' => 'pelunasan',
        ],
        'pembayaran' => bayarSegalaCabang(), 'pembatalan' => null,
    ], $ubah);

    /*
     | Penitipan alamat bukti, dan alasannya bukan kerapian.
     |
     | Http::fake() yang dipanggil KEDUA kali tidak menggantikan stub yang
     | sudah terdaftar di beforeEach: yang cocok lebih dulu yang menang, dan
     | stub beforeEach cocok untuk semua alamat. Tes yang memasang fake baru
     | lalu memeriksa hasilnya karena itu memeriksa payload yang LAMA —
     | gejalanya tes merah yang menuduh kode, bukan penyiapannya.
     |
     | Jadi penggantinya dititipkan di wadah, dan dibaca di sini — saat
     | permintaannya benar-benar terjadi.
     */
    if (app()->bound('uji.bukti-uang-masuk')) {
        foreach ($baris['pembayaran'] as $i => $satu) {
            if (($satu['bukti'] ?? null) !== null) {
                $baris['pembayaran'][$i]['bukti'] = app('uji.bukti-uang-masuk');
            }
        }
    }

    return $baris;
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['baru' => 'Baru', 'dp_masuk' => 'DP Masuk'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)', 'angsuran' => 'Angsuran',
                    'pelunasan' => 'Pelunasan'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
                'paket_wisata' => [],
            ]]);
        }

        return Http::response(['data' => barisUangMasuk()]);
    });
});

function htmlUangMasuk(): string
{
    return Livewire::actingAs(adminUangMasuk())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->html();
}

test('tiap pembayaran satu petak berbingkai, bukan tumpukan baris yang dipisah garis', function () {
    $html = htmlUangMasuk();

    // Markahnya ada di tiap baris...
    expect(substr_count($html, 'class="orcha-bayar-baris"'))->toBe(4);

    // ...dan petaknya benar-benar berbingkai. Nama kelas tanpa aturan adalah
    // penjaga yang lolos hampa: markahnya berubah, tampilannya tidak.
    expect($html)->toMatch('/\.orcha-bayar-baris\s*\{[^}]*border:\s*1px solid/');
});

test('penandanya satu deret, bukan tiga baris yang masing-masing berhenti di sepertiga lebar', function () {
    $html = htmlUangMasuk();

    expect(substr_count($html, 'class="orcha-bayar-meta"'))->toBe(4);

    // flex-wrap, supaya di ponsel ia membungkus — bukan menggulir mendatar.
    expect($html)->toMatch('/\.orcha-bayar-meta\s*\{[^}]*flex-wrap:\s*wrap/');

    // Bentuk lamanya tidak boleh hidup lagi diam-diam.
    expect($html)->not->toContain('orcha-jenis-tanggal');
});

test('pecahan nominal gerbang jadi tiga petak berlabel, bukan satu rumus sebaris', function () {
    $html = htmlUangMasuk();

    // Hanya baris gerbang yang punya pecahan — tiga baris lain tidak.
    expect(substr_count($html, 'class="orcha-pecah-rak"'))->toBe(1);

    foreach (['Dibayar', 'Masuk tagihan', 'Kode unik'] as $label) {
        expect($html)->toContain('<span class="lbl">'.$label.'</span>');
    }

    // Rumus sebarisnya — "= ... + kode unik" — benar-benar hilang.
    expect($html)->not->toContain('orcha-pecah-bayar');

    /*
     | Ketiga angkanya tetap utuh. Inilah yang paling berbahaya kalau salah:
     | kode unik yang terbaca sebagai cicilan membuat admin mengira tagihan
     | sudah berkurang Rp 804 lebih banyak daripada yang sebenarnya.
     */
    expect($html)->toContain('Rp 2.025.804');   // masuk rekening
    expect($html)->toContain('Rp 2.025.000');   // mengurangi sisa
    expect($html)->toContain('Rp 804');         // penanda
    expect($html)->toContain('penanda, bukan cicilan');
});

test('petaknya mengisi lebar sendiri dan menumpuk saat sempit, tanpa media query', function () {
    $html = htmlUangMasuk();

    /*
     | min() di dalam minmax() bukan hiasan: minmax(150px, …) adalah lantai
     | MUTLAK, dan di lebar ponsel petaknya lalu melebihi kartu induknya —
     | gulir mendatar pada kartu yang justru sedang dirapikan.
     */
    expect($html)->toMatch('/grid-template-columns:\s*repeat\(auto-fit,\s*minmax\(min\(150px,\s*100%\),\s*1fr\)\)/');
});

test('semua baris mulai di tepi kiri yang sama: tidak ada kolom gambar', function () {
    $html = htmlUangMasuk();

    /*
     | Cacat yang terukur di tangkapan layar 1280px: kolom gambar hanya
     | ditempati transfer manual, jadi nominal baris gerbang dan baris titipan
     | mulai 80px lebih kiri daripada nominal baris transfer. Tiga tepi kiri
     | pada satu kartu.
     |
     | Dibuktikan lewat KETIADAAN pembungkus kolomnya, bukan lewat jarak —
     | jarak tidak terbaca dari HTML.
     */
    expect($html)->not->toContain('orcha-bayar-baris d-flex');

    // Kotak gambar 80px dan pratinjaunya sama-sama tidak dipakai lagi di sini.
    expect($html)->not->toContain('orcha-bukti orcha-bukti-kosong');
    expect($html)->not->toContain('class="orcha-bukti"');
});

test('bukti transfer tetap bisa dibuka, sebagai keping di deret penanda', function () {
    $html = htmlUangMasuk();

    // Satu baris yang punya bukti, satu yang transfer manual tanpa bukti.
    expect(substr_count($html, 'class="orcha-bukti-keping"'))->toBe(1);
    expect(substr_count($html, 'class="orcha-bukti-keping is-kosong"'))->toBe(1);

    // Pratinjau besar dipicu dari [data-bukti] — kepingnya harus tetap
    // membawanya, kalau tidak buktinya tidak bisa dibuka sama sekali.
    expect($html)->toContain('data-bukti="https://orcha.test/storage/bukti/slip.jpg"');
    expect($html)->toContain('Lihat bukti');
});

test('gerbang dan titipan tidak menyebut bukti sama sekali, bukan menyebutnya tidak ada', function () {
    $html = htmlUangMasuk();

    /*
     | "Tanpa bukti" jujur untuk transfer manual: di sana memang ada yang
     | hilang. Untuk gerbang dan titipan tidak ada yang hilang — angkanya
     | dicocokkan lewat nomor tagihan, dan titipan tidak memindahkan uang
     | antar-rekening hari itu. Menyebutnya membuat admin mencari berkas yang
     | tidak akan pernah ada.
     |
     | Empat baris, tetapi hanya SATU yang boleh berkata "Tanpa bukti".
     */
    expect(substr_count($html, '<span>Tanpa bukti</span>'))->toBe(1);
});

test('kaki kartu tidak menempel ke petak pembayaran terakhir', function () {
    $html = htmlUangMasuk();

    /*
     | Cacat yang dilaporkan pemilik proyek lewat tangkapan layar: kaki kartu
     | ("Sudah diterima / Masih ditunggu") menempel RAPAT ke petak pembayaran
     | terakhir, tanpa satu piksel pun jarak.
     |
     | Kakinya sebenarnya SUDAH meminta `margin-top: 16px`, dan permintaan itu
     | tidak pernah sampai: `.dsb-kartu-isi.is-tegak > :last-child` menyetel
     | `margin-top: auto` dengan kekhususan yang sama persis dan dimuat lebih
     | dulu, jadi auto yang menang. Di kartu yang kelebihan tinggi, auto
     | mendorong kaki ke dasar dan jaraknya kebetulan ada — itu sebabnya cacat
     | ini lolos sampai ke tangkapan layar. Pada kartu dengan SATU pembayaran
     | saja tidak ada kelebihan tinggi, auto jadi nol, dan kakinya menempel.
     |
     | Terukur sebelum dan sesudah, di 1280px dengan satu pembayaran:
     | jarakKeKaki 0px → 16px.
     |
     | Jaraknya dipasang di baris TERAKHIR, bukan di kakinya: `margin-top: auto`
     | harus tetap hidup — dorongan ke dasar itu sengaja, ia yang mencegah
     | petak putih di kaki kartu yang direntangkan setinggi tetangganya. Margin
     | tidak saling meluruh di dalam flex, jadi keduanya berlaku sekaligus.
     */
    expect($html)->toMatch('/\.orcha-bayar-baris:has\(\+ \.pd-kaki-bayar\)\s*\{[^}]*margin-bottom:\s*16px/');

    // Dorongan ke dasar tidak boleh ikut dicabut saat memperbaiki jaraknya.
    expect($html)->toContain('.dsb-kartu-isi.is-tegak > :last-child { margin-top: auto; }');
});

/* ------------------- ALAMAT BUKTI & KEGAGALANNYA ------------------- */

test('alamat bukti yang sudah lengkap dipakai apa adanya, tidak ditempeli asal Orcha', function () {
    /*
     | Cacat nyata, dan inilah yang dikeluhkan: ikon gambar pecah di kartu
     | "Uang Masuk".
     |
     | Bukti transfer di Orcha pindah ke disk privat, dan alamatnya sekarang
     | URL BERTANDA TANGAN yang sudah lengkap berikut host dan query —
     | "https://orcha.test/berkas-rahasia/bukti-bayar/x.webp?expires=…".
     | Menempelkan asal Orcha di depannya menghasilkan alamat ganda yang
     | pasti 404, dan tanda tangannya pun rusak kalau query-nya ikut
     | dipotong-potong.
     |
     | Jalur relatif yang lama TETAP harus ditempeli — gambar yang bukan
     | rahasia (foto destinasi) masih dikirim sebagai "/storage/…", dan tes
     | di atas menjaga cabang itu.
     */
    $alamat = 'https://orcha.test/berkas-rahasia/bukti-bayar/slip.webp'
        .'?expires=1800000000&signature=abcdef1234567890';

    app()->instance('uji.bukti-uang-masuk', $alamat);

    $html = htmlUangMasuk();

    expect($html)->toContain('data-bukti="'.e($alamat).'"')
        // Asal Orcha TIDAK boleh menempel dua kali.
        ->not->toContain('https://orcha.testhttps://orcha.test')
        ->not->toContain('orcha.test/https://');
});

test('bukti yang gagal dimuat dikatakan, bukan dibiarkan jadi ikon gambar pecah', function () {
    /*
     | Alamat bukti berlaku dua belas jam. Halaman yang dibiarkan terbuka
     | semalam akan memuat gambar dengan alamat yang sudah kedaluwarsa, dan
     | yang dilihat admin hanyalah ikon gambar pecah — tanpa satu pun
     | keterangan, termasuk bahwa memuat ulang halaman memperbaikinya.
     |
     | Pendengarnya WAJIB di fase capture: peristiwa 'error' pada <img> tidak
     | menggelembung, jadi tanpa argumen ketiga `true` pendengar di dokumen
     | tidak pernah terpanggil sama sekali dan penjaga ini lolos hampa.
     */
    $html = htmlUangMasuk();

    expect($html)
        ->toContain("document.addEventListener('error'")
        ->toContain('}, true);')
        ->toContain('Gambar buktinya tidak bisa dimuat.')
        // Gambar rusaknya disembunyikan, dan pemicunya ditandai — bukan
        // dihapus: kepingnya tetap bisa diklik, dan pratinjaunya yang
        // menjelaskan kenapa.
        ->toMatch('/img\.is-bukti-rusak\s*\{[^}]*display:\s*none/')
        ->toContain('is-bukti-rusak');
});
