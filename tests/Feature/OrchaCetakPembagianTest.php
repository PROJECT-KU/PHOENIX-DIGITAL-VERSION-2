<?php

/**
 * Dua berkas cetak hasil pembagian: denah kursi dan daftar kamar.
 *
 * Sebelum keduanya ada, seluruh pembagian berakhir di satu tab peramban.
 * Manifes tour leader memang membawa bus dan kamar, tetapi TIDAK membawa nomor
 * kursi — satu-satunya hal yang menentukan siapa duduk di mana; tour leader
 * tetap mengatur tempat duduk dengan tangan di parkiran, dan daftar kamar
 * untuk hotel ditulis ulang dari layar.
 */

use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

function adminCetakPbg(): User
{
    $role = Role::create(['name' => 'uji-cetak-'.uniqid(), 'description' => 'uji cetak']);
    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);
    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

function keadaanCetak(array $ubah = []): array
{
    return array_merge([
        'keberangkatan' => [
            'id' => 11, 'rentang_tanggal' => '4 – 6 Des 2026',
            'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo'],
        ],
        'kendaraan' => [['nama' => 'Bus 1', 'tata' => '2-2', 'jumlah_kursi' => 8]],
        'kamar' => [['nama' => '201', 'kapasitas' => 2], ['nama' => '202', 'kapasitas' => 2]],
        'petak' => [[
            'nama' => 'Bus 1', 'tata' => '2-2', 'lebar' => 5, 'jumlah_kursi' => 8,
            'baris' => [['1', '2', null, '3', '4'], ['5', '6', null, '7', '8']],
            'kursi' => ['1', '2', '3', '4', '5', '6', '7', '8'],
        ]],
        'peserta' => [
            ['kunci' => '7:0', 'pendaftaran_id' => 7, 'urutan' => 0, 'kode' => 'OT-1711-R7',
                'pemesan' => 'Bu Sri', 'status' => 'lunas', 'nama' => 'Budi Santoso',
                'titik_jemput' => 'Terminal Giwangan', 'bus' => 'Bus 1', 'kursi' => '1',
                'kamar' => '201', 'jenis_kelamin' => 'Laki-laki', 'kelamin_dari_kesehatan' => false],
            ['kunci' => '7:1', 'pendaftaran_id' => 7, 'urutan' => 1, 'kode' => 'OT-1711-R7',
                'pemesan' => 'Bu Sri', 'status' => 'lunas', 'nama' => 'Siti Aminah',
                'titik_jemput' => 'Terminal Giwangan', 'bus' => 'Bus 1', 'kursi' => '2',
                'kamar' => '201', 'jenis_kelamin' => 'Perempuan', 'kelamin_dari_kesehatan' => false],
            ['kunci' => '8:0', 'pendaftaran_id' => 8, 'urutan' => 0, 'kode' => 'OT-1711-R8',
                'pemesan' => 'Pak Agus', 'status' => 'lunas', 'nama' => 'Agus Priyanto',
                'titik_jemput' => 'Janti', 'bus' => null, 'kursi' => null,
                'kamar' => null, 'jenis_kelamin' => 'Laki-laki', 'kelamin_dari_kesehatan' => false],
        ],
    ], $ubah);
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
    config()->set('uji.cetak.keadaan', []);

    Http::fake(fn ($p) => str_contains($p->url(), '/rujukan')
        ? Http::response(['data' => []])
        : Http::response(['data' => keadaanCetak(config('uji.cetak.keadaan') ?: [])]));
});

test('denah kursi terbit sebagai pdf', function () {
    $balasan = test()->actingAs(adminCetakPbg())
        ->get('/admin/orcha/rombongan/11/denah-kursi')
        ->assertOk();

    expect($balasan->headers->get('content-type'))->toContain('application/pdf');
    expect($balasan->headers->get('content-disposition'))->toContain('DENAH-KURSI');
});

test('denah kursi memuat nama di kursinya dan menyebut yang belum kebagian', function () {
    /*
     | Lembar yang hanya memuat yang sudah ditempatkan terbaca sebagai daftar
     | lengkap, dan yang kurang baru ketahuan saat orangnya berdiri di parkiran
     | tanpa nama di kertas.
     */
    $html = view('exports.orcha-denah-kursi-pdf', [
        'keberangkatan' => keadaanCetak()['keberangkatan'],
        'petak' => keadaanCetak()['petak'],
        'peserta' => keadaanCetak()['peserta'],
    ])->render();

    expect($html)->toContain('Budi Santoso');
    expect($html)->toContain('Siti Aminah');
    // Titik jemput ikut: sopir butuh keduanya bersamaan.
    expect($html)->toContain('Terminal Giwangan');
    // Yang belum dapat kursi disebut namanya.
    expect($html)->toContain('1 peserta belum dapat kursi');
    expect($html)->toContain('Agus Priyanto');
    /*
     | Arah bacanya dinyatakan — tour leader berdiri di depan lorong.
     |
     | Dicocokkan dalam huruf kecil karena hurufnya dibesarkan oleh CSS
     | (text-transform), persis seperti .label dan .bagian di manifes. Dompdf
     | memang menerapkannya: lembar yang dirender berbunyi "DEPAN / SOPIR".
     | Yang ditulis di markup tetap kalimat biasa, supaya kapitalnya satu
     | keputusan di lembar gaya — bukan dua puluh keputusan di markup.
     */
    expect($html)->toContain('Depan / sopir');
});

test('daftar kamar menandai kamar yang tercampur', function () {
    /*
     | Resepsionis yang menyerahkan kunci tidak tahu mana yang disengaja
     | (pasangan suami-istri) dan mana yang salah ketik — yang ia butuhkan cuma
     | tanda untuk bertanya.
     */
    $html = view('exports.orcha-daftar-kamar-pdf', [
        'keberangkatan' => keadaanCetak()['keberangkatan'],
        'kamar' => keadaanCetak()['kamar'],
        'peserta' => keadaanCetak()['peserta'],
    ])->render();

    expect($html)->toContain('201');
    expect($html)->toContain('mohon dikonfirmasi');
    // Jenis kelamin dicetak: itulah yang dicocokkan resepsionis.
    expect($html)->toContain('(L)');
    expect($html)->toContain('(P)');
    // Kamar kosong disebut apa adanya, bukan dihilangkan dari lembarnya.
    expect($html)->toContain('kosong');
    expect($html)->toContain('1 peserta belum dapat kamar');
});

test('daftar kamar terbit sebagai pdf', function () {
    $balasan = test()->actingAs(adminCetakPbg())
        ->get('/admin/orcha/rombongan/11/daftar-kamar')
        ->assertOk();

    expect($balasan->headers->get('content-disposition'))->toContain('DAFTAR-KAMAR');
});

test('rombongan tanpa kendaraan menolak mencetak denah, dengan sebabnya', function () {
    config()->set('uji.cetak.keadaan', ['petak' => [], 'kendaraan' => []]);

    test()->actingAs(adminCetakPbg())
        ->get('/admin/orcha/rombongan/11/denah-kursi')
        ->assertNotFound();
});

test('rombongan tanpa kamar menolak mencetak daftar kamar', function () {
    config()->set('uji.cetak.keadaan', ['kamar' => []]);

    test()->actingAs(adminCetakPbg())
        ->get('/admin/orcha/rombongan/11/daftar-kamar')
        ->assertNotFound();
});

test('manifes tour leader akhirnya memuat nomor kursinya', function () {
    /*
     | Dulu hanya bus dan kamar yang tercetak, sehingga nomor kursi — satu
     | satunya hal yang menentukan siapa duduk di mana — tidak pernah sampai ke
     | kertas yang dibawa tour leader.
     */
    $isi = file_get_contents(resource_path('views/exports/orcha-manifest-daftar-pdf.blade.php'));

    expect($isi)->toContain("'kursi' => trim((string) (\$orang['kursi'] ?? ''))");
});

test('denah kursi menjawab "di titik ini siapa saja yang naik"', function () {
    /*
     | Pertanyaan yang ditanyakan sopir di titik jemput ketiga. Daftar per
     | kursi tidak bisa menjawabnya — mata harus melompat dua puluh baris
     | sambil berdiri di pinggir jalan.
     */
    $keadaan = keadaanCetak();
    $keadaan['peserta'][2]['bus'] = 'Bus 1';
    $keadaan['peserta'][2]['kursi'] = '3';

    $html = view('exports.orcha-denah-kursi-pdf', [
        'keberangkatan' => $keadaan['keberangkatan'],
        'petak' => $keadaan['petak'],
        'peserta' => $keadaan['peserta'],
    ])->render();

    expect($html)->toContain('Titik jemput — Bus 1');
    expect($html)->toContain('Terminal Giwangan');
    expect($html)->toContain('Janti');
    // Nama beserta nomor kursinya, bukan nama saja.
    expect($html)->toContain('Budi Santoso (1)');
});

test('denah kursi memakai kop yang SAMA dengan manifes tour leader', function () {
    /*
     | Kenapa diuji: keduanya terbit dari rombongan yang sama, sering dicetak
     | berbarengan, dan diserahkan ke orang yang sama. Dua lembar bergaya
     | berbeda terbaca sebagai dua dokumen dari dua tempat — dan yang satu
     | lebih dipercaya daripada yang lain tanpa alasan. Diminta tegas oleh
     | pemilik proyek.
     |
     | Yang diperiksa potongan gaya yang KHAS kop itu, bukan sekadar kata
     | "ORCHA": kata itu muncul juga di nama paket dan di teks lain, jadi
     | penjaganya akan lulus hampa.
     */
    $denah = view('exports.orcha-denah-kursi-pdf', [
        'keberangkatan' => keadaanCetak()['keberangkatan'],
        'petak' => keadaanCetak()['petak'],
        'peserta' => keadaanCetak()['peserta'],
    ])->render();

    foreach ([
        'background-color: #0f2d4a',   // pita navy
        'background-color: #ffc74e',   // garis emas
        'class="pita"',
        'class="garis-emas"',
        'class="kaki-luar"',
        'font-family: Helvetica',
    ] as $tanda) {
        expect($denah)->toContain($tanda);
    }

    // Dan TIDAK lagi memakai gaya sendirinya yang dulu.
    expect($denah)->not->toContain('DejaVu Sans');
});

test('petak kursi tidak terbelah antar-halaman', function () {
    /*
     | Cacat LAMA, bukan akibat penyeragaman: lembar sebelum perubahan ini pun
     | terbelah sama persis. Penyebabnya .kursi { height: 100% } di dalam sel
     | bertinggi tetap — dompdf menghitung satu sel setinggi satu halaman
     | penuh, jadi petak 16 kursi terbit satu BARIS per halaman: empat halaman
     | untuk satu bus, dan tour leader memegang denah yang tidak bisa dibaca
     | sebagai bentuk bus sama sekali.
     |
     | Dibuktikan dengan menghitung halaman PDF yang benar-benar terbit, bukan
     | dengan memeriksa ada-tidaknya baris CSS-nya: baris CSS bisa diganti
     | dengan yang lain yang sama buruknya.
     */
    $petak = [[
        'nama' => 'Bus 1', 'tata' => '2-2', 'lebar' => 5, 'jumlah_kursi' => 16,
        'baris' => array_map(fn ($b) => [
            (string) ($b * 4 + 1), (string) ($b * 4 + 2), null,
            (string) ($b * 4 + 3), (string) ($b * 4 + 4),
        ], range(0, 3)),
        'kursi' => array_map('strval', range(1, 16)),
    ]];

    $pdf = Barryvdh\DomPDF\Facade\Pdf::loadView('exports.orcha-denah-kursi-pdf', [
        'keberangkatan' => keadaanCetak()['keberangkatan'],
        'petak' => $petak,
        'peserta' => keadaanCetak()['peserta'],
    ])->setPaper('a4')->output();

    $halaman = preg_match_all('#/Type\s*/Page[^s]#', $pdf);

    // Dua halaman: petaknya, lalu daftar nama berurut yang memang sengaja
    // dipisah ke halaman sendiri.
    expect($halaman)->toBeLessThanOrEqual(2);
});

test('daftar kamar memakai kop yang SAMA dengan manifes dan denah kursi', function () {
    /*
     | Alasannya sama dengan denah kursi: ketiga lembar ini terbit dari
     | rombongan yang sama dan sering dicetak sekaligus. Begitu dua di antaranya
     | diseragamkan, yang ketiga justru menjadi lembar yang terlihat asing.
     */
    $kamar = view('exports.orcha-daftar-kamar-pdf', [
        'keberangkatan' => keadaanCetak()['keberangkatan'],
        'kamar' => keadaanCetak()['kamar'],
        'peserta' => keadaanCetak()['peserta'],
    ])->render();

    foreach ([
        'background-color: #0f2d4a',
        'background-color: #ffc74e',
        'class="pita"',
        'class="garis-emas"',
        'class="kaki-luar"',
        'font-family: Helvetica',
    ] as $tanda) {
        expect($kamar)->toContain($tanda);
    }

    expect($kamar)->not->toContain('DejaVu Sans');
});

test('kelas yang bentrok dengan kop bersama DIGANTI namanya, bukan dibiarkan', function () {
    /*
     | Kenapa diuji: lembar ini dulu memakai .isi untuk sel penghuni dan .kaki
     | untuk baris "hubungi". Kop bersamanya memakai kedua nama itu untuk hal
     | yang sama sekali berbeda — pembungkus halaman berpadding 30px dan pita
     | kaki berlatar navy. Dibiarkan, sel penghuni mendapat padding halaman dan
     | baris "hubungi" terbit sebagai teks biru di atas navy, nyaris tak
     | terbaca. Bentrokan seperti ini tidak menimbulkan galat apa pun; ia cuma
     | membuat lembarnya salah, dan hanya ketahuan dari melihat hasilnya.
     */
    $kamar = view('exports.orcha-daftar-kamar-pdf', [
        'keberangkatan' => keadaanCetak()['keberangkatan'],
        'kamar' => keadaanCetak()['kamar'],
        'peserta' => keadaanCetak()['peserta'],
    ])->render();

    expect($kamar)->toContain('class="penghuni"')
        ->toContain('class="hubungi"')
        // .isi tetap ada — tapi HANYA sebagai pembungkus halaman, sekali.
        ->not->toContain('<td class="isi"');

    // Dan barisnya memang masih terbit.
    expect($kamar)->toContain('untuk perubahan daftar ini');
});

test('daftar kamar terbit dalam satu halaman untuk rombongan sedang', function () {
    /*
     | Penjaga yang sama dengan petak kursi, karena cacatnya satu keluarga:
     | nilai tinggi berbasis persen di dalam sel membuat dompdf memecah tabel
     | per baris. Lembar ini tidak memakainya sekarang — penjaga ini yang
     | menahan kalau suatu saat dipakai.
     */
    $peserta = [];
    foreach (range(0, 11) as $i) {
        $peserta[] = [
            'kunci' => "7:$i", 'kode' => 'OT-1711-R7', 'pemesan' => 'Bu Sri',
            'nama' => 'Peserta Nomor '.($i + 1),
            'kamar' => (string) (201 + intdiv($i, 2)),
            'jenis_kelamin' => $i % 2 ? 'Perempuan' : 'Laki-laki',
        ];
    }

    $pdf = Barryvdh\DomPDF\Facade\Pdf::loadView('exports.orcha-daftar-kamar-pdf', [
        'keberangkatan' => keadaanCetak()['keberangkatan'],
        'kamar' => array_map(fn ($n) => ['nama' => (string) (200 + $n), 'kapasitas' => 2], range(1, 6)),
        'peserta' => $peserta,
    ])->setPaper('a4')->output();

    expect(preg_match_all('#/Type\s*/Page[^s]#', $pdf))->toBe(1);
});

/* =============== POSISI JENDELA & LEMBAR GABUNGAN =============== */

test('denah kursi menyebut yang mana yang dekat jendela', function () {
    /*
     | Diminta pemilik proyek. Permintaan pelanggan yang benar-benar datang
     | berbunyi "ibu saya minta dekat jendela", dan sebelum ini admin
     | menghitungnya sendiri dari gambar setiap kali — lalu salah pada bus yang
     | tatanya bukan 2-2.
     |
     | Dijawab di DUA tempat karena dipakai untuk dua hal: di petaknya, untuk
     | melihat bentuk busnya sekaligus; dan sebagai kolom di daftar per kursi,
     | untuk mencari satu orang tertentu.
     */
    $html = view('exports.orcha-denah-kursi-pdf', [
        'keberangkatan' => keadaanCetak()['keberangkatan'],
        'petak' => keadaanCetak()['petak'],
        'peserta' => keadaanCetak()['peserta'],
    ])->render();

    expect($html)->toContain('Posisi');
    expect($html)->toContain('Jendela');
    expect($html)->toContain('Lorong');

    // Dan pertanyaan yang benar-benar ditanyakan saat ada permintaan baru.
    expect($html)->toContain('Kursi jendela yang masih kosong');
});

test('kursi jendela yang masih kosong disebut NOMORNYA, dan "tidak ada" saat habis', function () {
    /*
     | Petak uji: 8 kursi 2-2, kursi 1 dan 2 terisi. Kursi jendela adalah
     | 1, 4, 5, 8 — jadi yang masih kosong 4, 5, 8.
     |
     | Kalimat "tidak ada" diuji terpisah karena barisnya TIDAK boleh
     | dihilangkan saat habis: baris yang lenyap terbaca sebagai bagian yang
     | gagal tergambar, dan admin mencarinya ke tempat lain.
     */
    $html = view('exports.orcha-denah-kursi-pdf', [
        'keberangkatan' => keadaanCetak()['keberangkatan'],
        'petak' => keadaanCetak()['petak'],
        'peserta' => keadaanCetak()['peserta'],
    ])->render();

    expect($html)->toContain('<strong>4, 5, 8</strong>');

    // Semua kursi jendela terisi.
    $penuh = collect(['1', '4', '5', '8'])->map(fn ($k, $i) => [
        'kunci' => "9:$i", 'kode' => 'OT-X', 'pemesan' => 'Bu Sri',
        'nama' => 'Peserta '.$k, 'bus' => 'Bus 1', 'kursi' => $k,
        'kamar' => null, 'jenis_kelamin' => 'Perempuan',
    ])->all();

    $habis = view('exports.orcha-denah-kursi-pdf', [
        'keberangkatan' => keadaanCetak()['keberangkatan'],
        'petak' => keadaanCetak()['petak'],
        'peserta' => $penuh,
    ])->render();

    expect($habis)->toContain('Kursi jendela yang masih kosong');
    expect($habis)->toContain('<strong>tidak ada</strong>');
});

test('lembar gabungan terbit sebagai pdf dan memuat KEDUA bagiannya', function () {
    $balasan = test()->actingAs(adminCetakPbg())
        ->get('/admin/orcha/rombongan/11/kursi-kamar')
        ->assertOk();

    expect($balasan->headers->get('content-type'))->toContain('application/pdf');
    expect($balasan->headers->get('content-disposition'))->toContain('KURSI-KAMAR');

    $html = view('exports.orcha-rombongan-pdf', [
        'keberangkatan' => keadaanCetak()['keberangkatan'],
        'petak' => keadaanCetak()['petak'],
        'kamar' => keadaanCetak()['kamar'],
        'peserta' => keadaanCetak()['peserta'],
    ])->render();

    expect($html)
        ->toContain('Petak Tempat Duduk')
        ->toContain('Pembagian Kamar')
        // Kedua angkanya disebut: lembar yang menyebut satu saja membuat yang
        // lain dikira ikut beres.
        ->toContain('Sudah dapat kursi')
        ->toContain('Sudah dapat kamar');
});

test('lembar gabungan memakai ISI yang sama dengan lembar tunggalnya', function () {
    /*
     | Kenapa diuji: isi yang disalin akan berselisih suatu hari, dan yang
     | dibawa ke lapangan cuma salah satunya. Dicocokkan lewat penanda yang
     | hanya ada di partial — kalau suatu saat seseorang menyalin markupnya ke
     | lembar gabungan dan partialnya berubah, uji ini merah.
     */
    $argumen = [
        'keberangkatan' => keadaanCetak()['keberangkatan'],
        'petak' => keadaanCetak()['petak'],
        'kamar' => keadaanCetak()['kamar'],
        'peserta' => keadaanCetak()['peserta'],
    ];

    $gabungan = view('exports.orcha-rombongan-pdf', $argumen)->render();
    $denah = view('exports.orcha-denah-kursi-pdf', Arr::except($argumen, 'kamar'))->render();
    $kamar = view('exports.orcha-daftar-kamar-pdf', Arr::except($argumen, 'petak'))->render();

    foreach ([
        'Kursi jendela yang masih kosong',
        'Urut nomor kursi',
        'di Janti nanti siapa saja yang naik',
    ] as $tanda) {
        if (str_contains($denah, $tanda)) {
            expect($gabungan)->toContain($tanda);
        }
    }

    foreach (['untuk perubahan daftar ini', 'mohon dikonfirmasi'] as $tanda) {
        if (str_contains($kamar, $tanda)) {
            expect($gabungan)->toContain($tanda);
        }
    }

    // Dan penjaganya tidak boleh hampa: minimal satu penanda memang dicocokkan.
    expect($denah)->toContain('Urut nomor kursi');
    expect($kamar)->toContain('untuk perubahan daftar ini');
});

test('lembar gabungan DITOLAK bila salah satu bagiannya belum ada', function () {
    /*
     | Lembar gabungan yang separuhnya kosong lebih buruk daripada dua lembar
     | terpisah: yang memegangnya mengira bagian yang kosong memang belum
     | dibagi, padahal kendaraannya yang belum didaftarkan. Sebabnya disebut,
     | dan sebutannya menunjuk tombol yang masih bisa dipakai.
     */
    config()->set('uji.cetak.keadaan', ['kamar' => []]);

    test()->actingAs(adminCetakPbg())
        ->get('/admin/orcha/rombongan/11/kursi-kamar')
        ->assertNotFound();

    config()->set('uji.cetak.keadaan', ['petak' => []]);

    test()->actingAs(adminCetakPbg())
        ->get('/admin/orcha/rombongan/11/kursi-kamar')
        ->assertNotFound();
});

test('bangku belakang DITANDAI, karena kursinya tergambar melintasi kolom lorong', function () {
    /*
     | Cacat yang hanya terlihat dari PDF-nya, bukan dari tujuh angka:
     | petak dari Orcha mengganjal bangku belakang di UJUNG baris
     | (['16','17','18','19', null, null]), sedangkan baris biasa menaruh
     | lorongnya di TENGAH. Akibatnya kursi ketiga bangku belakang tergambar
     | tepat di kolom lorong — terbaca seolah ada orang duduk di lorong.
     |
     | Tidak dibetulkan dengan menggeser kursinya: susunan itu datang dari
     | Orcha dan menggesernya di sini berarti lembar cetak bercerita lain
     | daripada layar pembagian. Yang dibetulkan adalah KLAIMNYA — barisnya
     | diberi tanda bahwa di situ tidak ada lorong sama sekali.
     */
    $html = view('exports.orcha-denah-kursi-pdf', keadaanCetak([
        'petak' => [[
            'nama' => 'Bus 1', 'tata' => '2-2', 'lebar' => 5, 'jumlah_kursi' => 9,
            'baris' => [
                ['1', '2', null, '3', '4'],
                ['5', '6', '7', '8', '9'],
            ],
            'kursi' => ['1', '2', '3', '4', '5', '6', '7', '8', '9'],
        ]],
    ]))->render();

    expect($html)->toContain('Bangku belakang, tanpa lorong');

    // Dan tandanya TIDAK dipasang di baris biasa yang memang punya lorong.
    expect(substr_count($html, 'Bangku belakang, tanpa lorong'))->toBe(1);
});
