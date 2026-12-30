<?php

use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail;
use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanList;
use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaRekapBatalSewa;
use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBantuBayar;
use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBaru;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

require_once __DIR__.'/OrchaLengkapiPesertaTest.php';

function sewaUji(array $ubah = []): array
{
    return array_merge([
        'id' => 5, 'kode' => 'SW-0001', 'nama' => 'Budi', 'whatsapp' => '0812', 'email' => null,
        'kendaraan' => ['id' => 1, 'nama' => 'Avanza', 'transmisi' => 'Matic', 'sebutan' => 'Mobil',
            'kapasitas' => 6, 'kursi_total' => 7],
        'sopir_label' => 'Lepas kunci', 'operasional_label' => '-', 'satuan' => 'hari',
        'satuan_label' => 'Hari', 'durasi' => 2, 'durasi_label' => '2 hari',
        'tanggal_mulai' => '2026-09-01', 'jam_mulai' => '08:00', 'dengan_sopir' => false,
        'lokasi_antar' => 'Jogja', 'lokasi_kembali' => 'Jogja', 'tujuan' => null, 'luar_kota' => false,
        'tanggal_selesai' => '2026-09-03', 'jam_selesai' => '08:00', 'jadwal_selesai' => null,
        'terlambat' => false, 'terlambat_menit' => 0,
        'denda_keterlambatan_usulan' => 0, 'denda_kerusakan_usulan' => 0,
        'rincian_denda_kerusakan' => [], 'rincian_denda' => [],
        'diserahkan_pada' => null, 'dikembalikan_pada' => null,
        'kilometer_awal' => null, 'kilometer_akhir' => null,
        'bahan_bakar_awal' => null, 'bahan_bakar_akhir' => null,
        'jaminan' => null, 'berkas_jaminan' => null,
        'kondisi_awal' => [], 'kondisi_akhir' => [], 'kerusakan_baru' => [],
        'kondisi_unit_terkini' => [], 'estimasi_biaya' => 500000,
        'denda_keterlambatan' => 0, 'denda_kerusakan' => 0, 'denda_lain' => 0,
        'catatan_denda' => null, 'total_denda' => 0, 'total_tagihan' => 500000,
        'catatan' => null, 'status' => 'baru', 'status_label' => 'Baru',
        'dibuat_pada' => '2026-08-25T09:00:00+07:00',
    ], $ubah);
}

test('tombol serah terima adalah tautan ke halamannya sendiri', function () {
    Http::fake([
        '*/penyewaan*' => Http::response(['data' => [sewaUji()], 'meta' => []]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    /*
     | Lembarnya kini halaman tersendiri. Sebagai jendela, ia dibuka lewat
     | tombol Livewire — dan tombol itu tidak merespons di tempat admin.
     | Tautan biasa tidak menunggu apa pun hidup lebih dulu: alamatnya sudah
     | ada di HTML, dan peramban tahu cara membukanya tanpa JavaScript.
     */
    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan')->assertOk()->getContent();

    expect($isi)
        ->toContain('/admin/orcha/penyewaan/5/serah-terima')
        ->not->toContain('wire:click="buka(')
        ->not->toContain('buka({"');
});

test('halaman serah terima mengisi lembarnya dari nomor di alamat', function () {
    Http::fake([
        '*/penyewaan*' => Http::response(['data' => sewaUji(['kilometer_awal' => 12345])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5/serah-terima')
        ->assertOk()
        ->assertSee('Serah Terima Kendaraan')
        ->assertSee('SW-0001')
        ->assertSee('12345');
});

test('nomor yang sudah tidak ada memberi jalan kembali, bukan lembar kosong', function () {
    Http::fake([
        '*/penyewaan*' => Http::response(['data' => null]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    // Sewa bisa hilang di antara halaman digambar dan tautan ditekan — dihapus
    // admin lain, atau alamatnya disalin dari catatan lama.
    $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/999/serah-terima')
        ->assertOk()
        ->assertSee('tidak bisa dibuka')
        ->assertSee('Kembali ke daftar');
});

test('daftar sewa tidak lagi memikul isi lembar serah terima', function () {
    Http::fake([
        '*/penyewaan*' => Http::response(['data' => [sewaUji()], 'meta' => []]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    // Dulu seluruh lembar — pemeriksaan bodi per bagian, rincian denda, kamera
    // — ikut tergambar di setiap pemuatan daftar meski tak seorang pun
    // membukanya, dan setiap penekanan tombol menyeret keadaan sebesar itu
    // bolak-balik ke server.
    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan')->assertOk()->getContent();

    expect($isi)
        ->not->toContain('Simpan Serah Terima')
        ->not->toContain('orcha-kamera-video');
});

test('judul kolom daftar sewa ditengahkan, termasuk yang isinya rata kanan', function () {
    Http::fake([
        '*/penyewaan*' => Http::response(['data' => [sewaUji()], 'meta' => []]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    /*
     | Layar ini dipindahkan ke bahasa rupa dasbor (.dsb-tabel), yang sudah
     | mengurus perataan judul kolomnya sendiri. Yang dijaga sekarang: tabelnya
     | memang .dsb-tabel, dan kolom yang isinya rata kanan menyatakan
     | perataannya di judulnya juga — kalau hanya selnya yang dirata-kanan,
     | judul dan angkanya berdiri di dua garis yang berbeda.
     */
    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan')->assertOk()->getContent();

    $kepala = substr($isi, strpos($isi, '<thead'), strpos($isi, '</thead>') - strpos($isi, '<thead'));

    expect($isi)->toContain('class="dsb-tabel sw-tabel"')
        // Tagihan & Aksi rata kanan, judulnya ikut.
        ->and(substr_count($kepala, 'text-align: right;'))->toBe(2);
});

test('tombol aksi setinggi tombol ikon di bahasa rupa dasbor', function () {
    Http::fake([
        '*/penyewaan*' => Http::response(['data' => [sewaUji()], 'meta' => []]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    // Terukur sebelumnya: ikon detail 58x38 dan tombol serah terima 127x29 —
    // dua benda bersebelahan dengan tinggi berbeda sembilan piksel, dan garis
    // bawahnya tidak pernah sejajar.
    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan')->assertOk()->getContent();

    /*
     | Diiris dari TABELNYA, bukan dari '<tbody' pertama di halaman.
     |
     | Halaman admin memuat tabel lain lebih dulu (bilah samping), jadi irisan
     | yang dimulai dari '<tbody' pertama justru membentang melewati blok
     | <style> — dan nama kelas yang muncul di aturan CSS ikut terhitung.
     | Terukur: 6 kemunculan untuk satu baris data.
     */
    $mulaiTabel = strpos($isi, 'class="dsb-tabel sw-tabel"');
    $tabel = substr($isi, $mulaiTabel, strpos($isi, '</table>', $mulaiTabel) - $mulaiTabel);

    /*
     | Tinggal SATU kendali di sel aksi.
     |
     | Tombol ikon "lihat detail" dibuang: nama penyewanya di kolom pertama
     | sudah menjadi tautan ke halaman yang sama, jadi ikon itu mengulang
     | jalan yang sudah ada — sambil memakan lebar yang membuat tombol
     | sebelahnya terpotong di tepi kartu (terukur pada 1440px).
     |
     | Tingginya tetap dijaga di bawah: begitu ada tombol kedua kembali ke
     | sel ini, keduanya harus sejajar.
     */
    expect(substr_count($tabel, 'sw-lanjut'))->toBe(1);

    /*
     | Tingginya DIPATOK sama, bukan diperiksa lewat nama kelasnya: nama yang
     | sama tidak menjamin angka yang sama, dan selisih sembilan piksel itulah
     | yang dulu membuat garis bawah keduanya tidak pernah sejajar.
     |
     | .dsb-tabel-btn setinggi 34px (partials/dasbor-gaya); yang berlabel
     | mengikuti angka itu, bukan 44px bawaan .dsb-tombol yang terlalu jangkung
     | untuk duduk di dalam baris tabel.
     */
    $gayaDasbor = file_get_contents(resource_path('views/livewire/pages/admin/partials/dasbor-gaya.blade.php'));
    preg_match('/\.dsb-tabel-btn\s*\{[^}]*?height:\s*(\d+)px/s', $gayaDasbor, $ikon);

    $mulai = strpos($isi, '.sw-lanjut {');
    preg_match('/height:\s*(\d+)px/', substr($isi, $mulai, strpos($isi, '}', $mulai) - $mulai), $label);

    expect($ikon[1] ?? null)->not->toBeNull('Tinggi .dsb-tabel-btn tidak ditemukan.')
        ->and($label[1] ?? null)->toBe($ikon[1], 'Tombol berlabel tidak setinggi tombol ikon di sebelahnya.');
});

test('status di daftar sewa ringkas dan berwarna menurut keadaannya', function () {
    Http::fake([
        '*/penyewaan*' => Http::response(['data' => [sewaUji(['status' => 'berjalan'])], 'meta' => []]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    // Layout memaksa 48px pada SETIAP .form-select — terlalu besar untuk satu
    // sel tabel, dan daftar sepuluh sewa jadi memakan layar untuk dua puluh.
    $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan')
        ->assertOk()
        ->assertSee('orcha-status-ringkas', false)
        ->assertSee('data-status="berjalan"', false);
});

test('kepala lembar serah terima satu kartu, sebentuk dengan Pesanan Toko', function () {
    Http::fake([
        '*/penyewaan*' => Http::response(['data' => sewaUji()]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    /*
     | Judul dan angka ringkasnya dulu tinggal di DUA kartu berturutan, dan
     | layar ini jadi satu-satunya di antara Pesanan Toko, Pendaftaran Trip,
     | dan Detail sewa yang bentuknya begitu. Bantalan di antara kedua kartu
     | memakan tinggi tanpa memuat apa pun.
     |
     | Yang diperiksa bukan "ada kartu kepala" — itu selalu benar — melainkan
     | bahwa judul DAN ketiga angkanya berada di dalam kartu yang SAMA. Karena
     | itu isinya dipotong dari pembuka kartu pertama sampai pembuka kartu
     | berikutnya, lalu yang dicari di dalam potongan itu saja.
     */
    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5/serah-terima')->assertOk()->getContent();

    /*
     | Bentuknya berganti sekali lagi, dan kali ini ke bahasa rupa dasbor:
     | .dsb-hero untuk judul berikut jalan keluarnya, lalu satu .dsb-rak
     | berisi tiga .dsb-stat. Itulah susunan yang dipakai Pendaftaran Trip
     | dan Detail sewa — dan kemiripan itu yang dikejar sejak awal.
     |
     | Yang diperiksa tetap sama: judul dan ketiga angkanya satu kesatuan,
     | tanpa bantalan kartu di antaranya. Karena itu potongannya dari
     | pembuka .dsb-hero sampai kartu bagian pertama.
     */
    $awal = strpos($isi, '<header class="dsb-hero">');
    $kartuPertama = strpos($isi, 'dsb-kartu k-12', $awal);

    expect($awal)->not->toBeFalse()
        ->and($kartuPertama)->not->toBeFalse();

    $kepala = substr($isi, $awal, $kartuPertama - $awal);

    expect($kepala)
        ->toContain('Serah Terima Kendaraan')
        ->toContain('SW-0001')
        ->toContain('Ditunggu kembali')
        ->toContain('Keterlambatan')
        // Ketiga angkanya ubin dsb, bukan kotak rata buatan layar ini sendiri.
        ->and(substr_count($kepala, 'dsb-stat k-4'))->toBe(3);

    // Satu jalan ke daftar, bukan dua. Dulu ada tautan teks DAN tombol
    // bernama "Kembali ke daftar" yang menuju tempat yang sama.
    // href LENGKAP berikut kutipnya, bukan potongan alamatnya: alamat
    // "Detail sewa" (/penyewaan/5) memuat alamat daftar (/penyewaan) di
    // dalamnya, jadi mencocokkan potongan membuat penjaga ini menghitung
    // tautan yang BUKAN jalan ke daftar.
    expect(substr_count($kepala, 'href="'.route('admin.orcha.penyewaan').'"'))->toBe(1);

    // Dan kartu Bootstrap polos sudah tidak dipakai di layar ini sama sekali.
    expect($isi)->not->toContain('card border-0 shadow-sm rounded-4');
});

test('tabel pemeriksaan tiga kolom, tanpa lajur yang tak pernah terisi', function () {
    Http::fake([
        '*/penyewaan*' => Http::response(['data' => sewaUji()]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    /*
     | Lajur "Perubahan" hanya terisi pada baris yang memburuk. Selama unitnya
     | belum diperiksa — keadaan lembar ini saat dibuka — tidak satu pun dari
     | tiga belas barisnya terisi, dan yang tergambar adalah lajur kosong
     | selebar 16% di sebelah dua pemilih yang justru terjepit.
     */
    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5/serah-terima')->assertOk()->getContent();

    expect($isi)
        ->not->toContain('<th style="width:16%">Perubahan</th>')
        ->toContain('<th style="width:31%">Saat diserahkan</th>')
        ->toContain('<th style="width:31%">Saat kembali</th>');
});

it('detail sewa memakai kerangka dasbor lemon, bukan dialek sendiri', function () {
    $sumber = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/detail.blade.php')
    );

    // Sumber bahasa rupanya ikut dimuat, kalau tidak seluruh kelas dsb-* mati
    // tanpa satu pun galat — halaman tetap 200, hanya tampil polos.
    expect($sumber)->toContain("@include('livewire.pages.admin.partials.dasbor-gaya')");

    foreach (['dsb-hero', 'dsb-hero-aksi', 'dsb-rak', 'dsb-stat', 'dsb-kartu', 'dsb-data', 'dsb-kosong'] as $kelas) {
        expect(str_contains($sumber, $kelas))->toBeTrue("kerangka {$kelas} tidak dipakai");
    }

    // Barisnya sendiri hidup di partial bersama, jadi diperiksa di sana —
    // kalau tidak, halaman yang memanggil partial yang salah tetap lolos.
    $baris = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/partials/baris-data.blade.php')
    );
    expect($sumber)->toContain('orcha.partials.baris-data')
        ->and($baris)->toContain('dsb-data-baris')
        ->and($baris)->toContain('dsb-data-nilai');

    // Dialek lama tidak boleh kembali diam-diam.
    expect($sumber)->not->toContain('orcha-kartu-tindakan')
        ->not->toContain('orcha-bagian-nomor')
        ->not->toContain('orcha-bagian-judul');
});

/** Berkas Blade lembar serah terima. */
function stSumber(): string
{
    return file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/serah-terima.blade.php')
    );
}

it('lembar serah terima memakai kerangka dasbor lemon, bukan kartu Bootstrap', function () {
    /*
     | Layar ini satu-satunya di jalur Sewa Kendaraan yang masih memakai
     | .card border-0 shadow-sm rounded-4 sementara daftar sewa, Detail sewa,
     | dan Pendaftaran Trip sudah pindah ke dsb-*. Bedanya bukan selera: kartu
     | Bootstrap tidak punya kepala berikon, ubinnya rata tanpa penanda warna,
     | dan tombolnya bukan bentuk tombol yang sama dengan layar sebelahnya.
     | Admin yang berpindah dari daftar ke lembar ini membaca dua aplikasi.
     */
    $sumber = stSumber();

    // Sumber bahasa rupanya ikut dimuat, kalau tidak seluruh kelas dsb-* mati
    // tanpa satu pun galat — halaman tetap 200, hanya tampil polos.
    expect($sumber)->toContain("@include('livewire.pages.admin.partials.dasbor-gaya')");

    foreach (['dsb-hero', 'dsb-hero-aksi', 'dsb-rak dsb-bagian', 'dsb-stat k-4',
        'dsb-kartu k-12', 'dsb-kartu-kepala', 'dsb-kartu-isi', 'dsb-tombol'] as $kelas) {
        expect(str_contains($sumber, $kelas))->toBeTrue("kerangka {$kelas} tidak dipakai");
    }

    // Dialek lama tidak boleh kembali diam-diam.
    expect($sumber)->not->toContain('card border-0 shadow-sm rounded-4')
        ->not->toContain('card-body')
        ->not->toContain('card-footer')
        ->not->toContain('orcha-bagian-nomor')
        ->not->toContain('orcha-bagian-judul')
        ->not->toContain('orcha-btn-utama');
});

it('ubin keterlambatan memakai bentuk ringkas, baris denda tetap berjam', function () {
    /*
     | Terbaca di tangkapan pemilik proyek: "2674 jam 35 menit". Angkanya
     | benar dan tidak terbaca — pembacanya harus membagi sendiri dengan 24,
     | di ubin yang justru ada supaya ia tidak perlu menghitung. Cacat yang
     | sama sudah diperbaiki di daftar sewa ("telat 2670 jam" → "telat 111
     | hari"); lembar ini terlewat.
     |
     | Tapi TIDAK semuanya: baris rincian denda menjelaskan perkalian per jam
     | ("10% tarif harian per jam"), jadi di sana jamnya suku hitungan, bukan
     | keterangan. Mengubahnya ke hari memutus hubungan antara keterangan dan
     | aritmetikanya — itu pernah membuat OrchaDashboardTest merah, dan uji
     | itu yang benar.
     */
    $sumber = stSumber();

    $ubin = substr($sumber, strpos($sumber, "['Keterlambatan',"));
    $ubin = substr($ubin, 0, strpos($ubin, 'bi-hourglass-split'));

    expect($ubin)->toContain('LamaTerlambat::ringkas')
        ->and($ubin)->not->toContain('LamaTerlambat::jam');

    /*
     | Dan bentuk berjam memang masih dipakai, di baris rinciannya — bersama
     | bentuk ringkasnya, karena dua-duanya perlu. "2677 jam 41 menit" tidak
     | bisa dibaca sebagai lama waktu; tak ada yang tahu itu berapa hari
     | tanpa membagi di kepala. Tapi jamnya TIDAK boleh hilang: tarifnya per
     | jam, dan penyewa yang menanyakan asal angkanya berhak melihat suku
     | yang dikalikan.
     */
    expect($sumber)->toContain("'Lewat '.\App\Support\LamaTerlambat::ringkas((int) (\$sewa['terlambat_menit'] ?? 0))")
        ->toContain(".' — '.\App\Support\LamaTerlambat::jam((int) (\$sewa['terlambat_menit'] ?? 0)).' dihitung'");
});

it('tabel pemeriksaan berhenti jadi tabel di ponsel', function () {
    /*
     | Tiga belas baris berisi dua pemilih tidak muat di 390px: terukur
     | .orcha-gulung menggeser 319px, dan yang di luar layar justru kolom
     | "Saat kembali" — kolom yang diisi saat unit pulang. Mengisi borang
     | sambil menggeser ke samping berarti pengisinya tidak pernah melihat
     | nama bagian dan pemilihnya sekaligus.
     |
     | Alat ukur tidak menangkapnya lewat gulir HALAMAN: gulirnya di dalam
     | .orcha-gulung. Karena itu penjaganya membaca aturannya langsung.
     */
    $sumber = stSumber();

    $awal = strpos($sumber, '@media (max-width: 767.98px)');
    expect($awal)->not->toBeFalse('aturan ponsel untuk tabel pemeriksaan tidak ada');

    $blok = substr($sumber, $awal, strpos($sumber, "\n        }", $awal) - $awal);

    // Komentar dibuang: penjaga yang mencocok prosanya sendiri selalu lulus,
    // dan itu sudah menggigit sekali di repo ini.
    $aturan = preg_replace('#/\*.*?\*/#s', '', $blok);

    expect($aturan)->toContain('.sw-serah .orcha-gulung { overflow-x: visible; }')
        ->and($aturan)->toContain('.sw-serah .orcha-tabel thead { display: none; }')
        ->and($aturan)->toMatch('/td\[data-judul\]::before\s*\{[^}]*content: attr\(data-judul\)/');

    // Dan selnya memang menyebut judulnya, kalau tidak kartu ponselnya
    // menampilkan dua pemilih tanpa satu pun keterangan mana yang mana.
    expect($sumber)->toContain('<td data-judul="Saat diserahkan">')
        ->and($sumber)->toContain('<td data-judul="Saat kembali">');
});

it('ikon tombol simpan tidak menempel di huruf pertama', function () {
    /*
     | .dsb-tombol memberi gap 8px di antara ANAK LANGSUNGNYA, dan anak
     | langsung tombol simpan bukan ikonnya melainkan dua pembungkus
     | wire:loading. Tanpa pembungkus ber-flex sendiri, yang tergambar
     | "\u2913Simpan Serah Terima" — terlihat di tangkapan 1440px.
     */
    $sumber = stSumber();

    expect($sumber)->toMatch('/\.sw-tombol-isi \{[^}]*display: inline-flex[^}]*gap: 8px/')
        // Dipakai di KEDUA keadaan: diam dan sedang menyimpan.
        ->and(substr_count($sumber, 'class="sw-tombol-isi"'))->toBe(2);
});

/* ---------------------- VENDOR & MODAL SEWA ---------------------- */

test('daftar sewa punya tab "Belum ada vendor" di kelompok pekerjaan', function () {
    Http::fake([
        '*/penyewaan*' => Http::response([
            'data' => [sewaUji()],
            'meta' => ['total' => 1, 'jumlah_tab' => ['semua' => 1, 'tanpa_vendor' => 1]],
        ]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    /*
     | Mencari unit ke vendor adalah satu-satunya langkah di alur sewa yang
     | jawabannya ada di tangan orang lain, dan pesanan yang unitnya tidak
     | pernah dicarikan berakhir dibatalkan di hari H. Karena itu ia tab
     | berangka, bukan saringan yang harus ditemukan dulu.
     */
    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan')->assertOk()->getContent();

    expect($isi)->toContain('Belum ada vendor');
});

test('pindah ke tab belum ada vendor mengirim saringannya ke Orcha', function () {
    Http::fake([
        '*/penyewaan*' => Http::response(['data' => [], 'meta' => ['jumlah_tab' => []]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanList::class)
        ->call('setTab', 'tanpa_vendor')
        ->assertSet('tanpaVendor', true)
        // Statusnya TIDAK ikut tersaring: "belum ada vendor" berlaku lintas
        // status, dan pesanan bisa sudah DP masuk sementara unitnya belum
        // dicarikan.
        ->assertSet('filterStatus', '');

    Http::assertSent(fn ($r) => str_contains($r->url(), 'tanpa_vendor=1'));
});

test('detail sewa menyebut modal belum dicatat, bukan Rp 0', function () {
    Http::fake([
        '*/vendor*' => Http::response(['data' => [], 'meta' => []]),
        '*/penyewaan*' => Http::response(['data' => sewaUji([
            'modal' => null, 'untung' => null, 'margin_persen' => null,
            'vendor' => null, 'vendor_ditentukan' => false, 'milik_sendiri' => false,
        ])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    /*
     | Modal nol membuat untungnya terbaca sebesar SELURUH harga sewa, dan
     | angka itu akan dipercaya karena tampil seperti hasil hitungan — bukan
     | seperti data yang belum diisi.
     */
    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5')->assertOk()->getContent();

    expect($isi)->toContain('Belum dicatat')
        ->toContain('Belum diketahui')
        ->toContain('Unitnya belum dicarikan ke vendor mana pun');
});

test('detail sewa menampilkan vendor dan untungnya begitu modal dicatat', function () {
    Http::fake([
        '*/vendor*' => Http::response(['data' => [], 'meta' => []]),
        '*/penyewaan*' => Http::response(['data' => sewaUji([
            'estimasi_biaya' => 700000,
            'modal' => 500000, 'untung' => 200000, 'margin_persen' => 28.6,
            'vendor' => ['id' => 9, 'nama' => 'CV Rekanan Jaya', 'kontak' => '0812-1111', 'jenis' => 'transportasi'],
            'vendor_ditentukan' => true, 'milik_sendiri' => false,
        ])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5')->assertOk()->getContent();

    expect($isi)->toContain('CV Rekanan Jaya')
        ->toContain('0812-1111')
        ->toContain('Rp 200.000')
        ->not->toContain('Unitnya belum dicarikan ke vendor mana pun');
});

test('modal yang dikosongkan dikirim sebagai null, bukan nol', function () {
    Http::fake([
        '*/vendor*' => Http::response(['data' => [], 'meta' => []]),
        '*/penyewaan*' => Http::response(['data' => sewaUji()]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    // Nol berarti unitnya gratis. Hanya null yang berarti "belum dicatat",
    // dan cuma itu yang membuat layar jujur bilang untungnya belum diketahui.
    Livewire::actingAs(adminPeserta())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->set('vendorId', '')
        ->set('modal', '')
        ->call('simpanVendor');

    Http::assertSent(function ($r) {
        if (! str_contains($r->url(), '/vendor') || $r->method() !== 'PATCH') {
            return false;
        }

        return array_key_exists('modal', $r->data()) && $r->data()['modal'] === null;
    });
});

test('borang armada mengirim vendor dan modal, dan unit milik sendiri tanpa vendor', function () {
    Http::fake([
        '*/vendor*' => Http::response(['data' => [
            ['id' => 9, 'nama' => 'CV Rekanan Jaya', 'jenis' => 'transportasi'],
        ], 'meta' => []]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $komponen = Livewire::actingAs(adminPeserta())
        ->test(App\Livewire\Pages\Admin\Orcha\Armada\OrchaArmadaForm::class)
        // Merek lebih dulu: updatedMerek() mengosongkan nama unit, jadi nama
        // yang diisi sebelum merek akan terhapus lagi sebelum sempat dipakai.
        ->set('merek', 'Toyota')
        ->set('nopol', 'AB 1234 CD')
        ->set('tarifHariTeks', '350.000')
        ->set('vendorId', '9')
        ->set('modalHariTeks', '250.000')
        ->set('nama', 'Avanza Uji');

    $komponen->call('simpan');

    Http::assertSent(function ($r) {
        if ($r->method() !== 'POST' || ! str_contains($r->url(), '/kendaraan')) {
            return false;
        }

        return ($r->data()['vendor_id'] ?? null) === 9
            && (int) ($r->data()['modal_hari'] ?? 0) === 250000;
    });

    // Dinyalakan "milik sendiri": vendornya dibersihkan, bukan cuma diabaikan
    // saat menyimpan — dua jawaban untuk satu pertanyaan di satu borang.
    $komponen->set('milikSendiri', true)->assertSet('vendorId', '');
});

/* ------------- VENDOR: PESAN, DAFTAR, DAN LAPORAN ------------- */

test('detail sewa punya pesan siap kirim untuk vendor, terpisah dari penyewa', function () {
    Http::fake([
        '*/vendor*' => Http::response(['data' => [], 'meta' => []]),
        '*/penyewaan*' => Http::response(['data' => sewaUji([
            'vendor' => ['id' => 9, 'nama' => 'CV Rekanan Jaya', 'kontak' => '08121111', 'jenis' => 'Armada'],
            'vendor_ditentukan' => true, 'modal' => 500000,
        ])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $pesan = Livewire::actingAs(adminPeserta())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->instance()
        ->pilihanPesanVendor();

    expect($pesan)->not->toBeEmpty();

    $gabung = collect($pesan)->pluck('pesan')->implode(' ');

    /*
     | Nama dan nomor PENYEWA tidak boleh ikut ke vendor. Vendor perlu tahu
     | unit, waktu, dan titik jemput — bukan siapa penyewanya. Sekali
     | terkirim, data pelanggan itu tidak bisa ditarik kembali.
     */
    expect($gabung)->toContain('CV Rekanan Jaya')
        ->toContain('Rp 500.000')
        ->not->toContain('Budi')
        ->not->toContain('0812345678');
});

test('harga yang belum dicatat tidak dikirim ke vendor sebagai Rp 0', function () {
    Http::fake([
        '*/vendor*' => Http::response(['data' => [], 'meta' => []]),
        '*/penyewaan*' => Http::response(['data' => sewaUji([
            'vendor' => ['id' => 9, 'nama' => 'CV Rekanan Jaya', 'kontak' => '08121111', 'jenis' => 'Armada'],
            'vendor_ditentukan' => true, 'modal' => null,
        ])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $gabung = collect(Livewire::actingAs(adminPeserta())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->instance()
        ->pilihanPesanVendor())->pluck('pesan')->implode(' ');

    // "Rp 0" ke vendor terbaca sebagai penawaran gratis.
    expect($gabung)->toContain('mohon dikonfirmasi')
        ->not->toContain('Rp 0');
});

test('tanpa vendor tercatat, tidak ada pesan vendor sama sekali', function () {
    Http::fake([
        '*/vendor*' => Http::response(['data' => [], 'meta' => []]),
        '*/penyewaan*' => Http::response(['data' => sewaUji(['vendor' => null])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    // Tombol yang membuka daftar kosong mengajari admin bahwa menekannya
    // tidak ada gunanya.
    $pesan = Livewire::actingAs(adminPeserta())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->instance()
        ->pilihanPesanVendor();

    expect($pesan)->toBe([]);
});

test('daftar sewa menyebut vendor per baris, dan menandai yang belum dicarikan', function () {
    Http::fake([
        '*/penyewaan*' => Http::response([
            'data' => [
                sewaUji(['id' => 5, 'vendor' => ['id' => 9, 'nama' => 'CV Rekanan Jaya', 'kontak' => '08121111', 'jenis' => 'Armada']]),
                sewaUji(['id' => 6, 'kode' => 'SW-0002', 'vendor' => null, 'status' => 'baru']),
            ],
            'meta' => ['total' => 2, 'jumlah_tab' => []],
        ]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    /*
     | Daftar ini sudah punya tab "Belum ada vendor", tetapi barisnya sendiri
     | tidak pernah menyebut vendor — jadi satu-satunya cara tahu adalah
     | membuka pesanannya satu per satu, persis pekerjaan yang hendak
     | dihemat tabnya.
     */
    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan')->assertOk()->getContent();

    expect($isi)->toContain('CV Rekanan Jaya')
        ->toContain('Vendor belum dicarikan');
});

test('layar keuntungan sewa menyebut yang belum dicatat modalnya', function () {
    Http::fake([
        '*/keuntungan-sewa/rincian*' => Http::response(['data' => [], 'meta' => []]),
        '*/keuntungan-sewa*' => Http::response(['data' => [
            'ringkas' => [
                'pesanan' => 5, 'pesanan_dihitung' => 3, 'tanpa_modal' => 2,
                'pendapatan' => 5000000, 'pendapatan_dihitung' => 3000000,
                'modal' => 2000000, 'untung' => 1000000, 'margin_persen' => 33.3,
            ],
            'per_unit' => [], 'per_vendor' => [], 'vendor' => [],
            'dasar_tanggal' => ['mulai' => 'Tanggal mulai sewa'],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/keuntungan-sewa')->assertOk()->getContent();

    /*
     | Angka yang paling penting di layar ini bukan untungnya, melainkan
     | berapa yang belum dicatat: selama ia belum nol, untung di atasnya
     | masih kurang dari yang sebenarnya.
     */
    expect($isi)->toContain('2 pesanan belum dicatat modalnya')
        ->toContain('Rp 5.000.000')       // pendapatan dari SELURUH pesanan
        ->toContain('Rp 1.000.000');      // untung dari yang dicatat saja
});

/*
 |--------------------------------------------------------------------------
 | Unggah foto jaminan — lahan seret, bukan "Choose File"
 |--------------------------------------------------------------------------
 |
 | Bentuk lama memakai <input type="file" class="form-control"> apa adanya.
 | Terukur sempit: di 390px scrollWidth-nya 230 di dalam clientWidth 135,
 | jadi nama berkas yang sudah terpilih tidak pernah kelihatan utuh — dan
 | tulisan tombolnya "Choose File / no file selected", satu-satunya bahasa
 | Inggris di seluruh layar ini.
 */

test('isian berkas tetap ada dan tetap yang mengunggah — lahannya cuma kulit', function () {
    $sumber = stSumber();

    /*
     | Ini yang menahan supaya "mempercantik" tidak diam-diam memutus
     | unggahannya: yang menempel ke Livewire HARUS tetap isian berkas
     | sungguhan, dan labelnya menyalakan isian itu lewat for/id. Kalau
     | skripnya gagal dimuat, menekan lahan tetap membuka pemilih berkas.
     */
    expect($sumber)->toContain('<input type="file" id="orcha-jaminan"')
        ->toContain('wire:model="berkasJaminan"')
        ->toContain('for="orcha-jaminan"');

    // Dan isiannya disembunyikan dengan cara yang MASIH bisa difokus papan
    // ketik. display:none / visibility:hidden mencabutnya dari urutan tab —
    // pengguna papan ketik kehilangan satu-satunya jalan mengunggah.
    preg_match('/\.sw-serah \.sw-unggah-isian \{(.*?)\}/s', $sumber, $c);
    expect($c[1] ?? '')->not->toBeEmpty()
        ->not->toContain('display: none')
        ->not->toContain('visibility: hidden')
        ->toContain('opacity: 0');

    expect($sumber)->toContain('.sw-unggah-isian:focus-visible + .sw-unggah-lahan');
});

test('seret-dan-jatuhkan lewat isian yang sama, bukan jalur unggah kedua', function () {
    $sumber = stSumber();

    /*
     | Cacat yang dicegah: memanggil Livewire langsung dari handler drop
     | membuat DUA jalur unggah (isian + drop) yang harus dirawat terpisah.
     | Yang satu pasti tertinggal saat validasi atau namanya berubah. Jadi
     | drop WAJIB menitipkan berkasnya ke isian lalu membunyikan 'change'.
     */
    preg_match('/jatuhkan\(e\) \{(.*?)\n                \},/s', $sumber, $c);
    $jatuh = preg_replace('#/\*.*?\*/|//[^\n]*#s', '', $c[1] ?? '');

    expect($jatuh)->not->toBeEmpty()
        ->toContain('querySelector(\'.sw-unggah-isian\')')
        ->toContain('isian.files = wadah.files')
        ->toContain("new Event('change', { bubbles: true })")
        ->not->toContain('Livewire')
        ->not->toContain('upload(');
});

test('pratinjau foto dibaca di perangkat, tidak dikirim ke mana pun', function () {
    $sumber = stSumber();

    /*
     | Foto jaminan itu KTP/SIM penyewa. Pratinjaunya wajib dibaca lokal
     | lewat FileReader — bukan diunggah dulu lalu ditampilkan dari URL,
     | dan sama sekali bukan lewat layanan luar.
     */
    preg_match('/pilih\(berkas\) \{(.*?)\n                \},/s', $sumber, $c);
    $pilih = $c[1] ?? '';

    expect($pilih)->not->toBeEmpty()
        ->toContain('new FileReader()')
        ->toContain('readAsDataURL');

    foreach (['http://', 'https://', 'fetch(', 'XMLHttpRequest'] as $luar) {
        expect($pilih)->not->toContain($luar);
    }
});

test('ajakan seret boleh melipat, hanya nama berkas yang dipenggal', function () {
    $sumber = stSumber();

    /*
     | Terukur: elipsis pada keduanya memotong "Pilih foto, seret ke sini,
     | atau jepret" jadi "…atau je" di 360, 390, 768, dan 1200px — padahal
     | kalimat itu satu-satunya petunjuk bahwa lahannya bisa diseret.
     | Nama berkas memang harus dipenggal; ia bisa sepanjang apa pun.
     */
    preg_match('/\.sw-serah \.sw-unggah-judul \{(.*?)\}/s', $sumber, $judul);
    preg_match('/\.sw-serah \.sw-unggah-nama \{(.*?)\}/s', $sumber, $nama);

    expect($judul[1] ?? '')->not->toBeEmpty()->not->toContain('nowrap');
    expect($nama[1] ?? '')->not->toBeEmpty()->toContain('nowrap')
        ->toContain('text-overflow: ellipsis');

    // Dan kelas pemenggalnya memang dipakai di nama berkasnya, bukan nganggur.
    expect($sumber)->toContain('class="sw-unggah-judul sw-unggah-nama"');
});

test('tombol kamera tetap menunjuk isian yang sama', function () {
    $sumber = stSumber();

    /*
     | "Jepret" memakai partial kamera bersama yang mencari isian lewat
     | data-kamera-untuk. Mengganti id isiannya tanpa mengganti ini membuat
     | tombolnya diam saja — tidak ada galat, tidak ada apa-apa.
     */
    expect($sumber)->toContain('data-kamera-untuk="orcha-jaminan"');
});

test('kotak jaminan memanjang mengikuti kolom sebelahnya, tidak menyisakan lubang', function () {
    $sumber = stSumber();

    /*
     | Cacat yang ditemukan MATA, bukan tujuh angka: kolom kiri berisi satu
     | kotak setinggi 48px berdiri di samping tiga benda bertumpuk (lahan
     | unggah, dua tombol, satu baris keterangan), jadi di bawahnya menganga
     | ruang setinggi dua tombol. `wadahKosong` tidak menangkapnya — wadahnya
     | memang tidak kosong, ia cuma kurang terisi.
     |
     | Terukur sesudah diperbaiki, di 768/1024/1440/1920: tinggi kolom kiri
     | sama persis dengan kolom kanan dan sisa di bawah kotaknya 0px.
     */
    expect($sumber)->toContain('col-12 col-md-5 sw-jaminan-kiri');

    // Kotaknya textarea, bukan input sebaris: jaminan jarang satu barang, dan
    // "KTP asli + fotokopi KK + STNK" pada satu baris harus digeser untuk
    // dibaca ulang — padahal ini daftar yang dicocokkan saat unit kembali.
    expect($sumber)->toContain('<textarea class="dsb-isian" rows="3" wire:model="jaminan"')
        ->not->toContain('<input type="text" class="form-control" placeholder="Mis. KTP asli + fotokopi KK"');

    /*
     | Dan yang membuatnya memanjang: kolomnya flex menurun, kotaknya flex-grow.
     | Tinggi mati (mis. height: 160px) akan terlihat benar hari ini lalu salah
     | begitu ada satu baris lagi di kolom kanan.
     */
    preg_match('/\.sw-serah \.sw-jaminan-kiri \{(.*?)\}/s', $sumber, $kolom);
    preg_match('/\.sw-serah \.sw-jaminan-kiri textarea\.dsb-isian \{(.*?)\}/s', $sumber, $kotak);

    expect($kolom[1] ?? '')->not->toBeEmpty()
        ->toContain('display: flex')->toContain('flex-direction: column');

    expect($kotak[1] ?? '')->not->toBeEmpty()
        ->toContain('flex: 1 1 auto')
        ->not->toContain('height: 160px');
});

/*
 |--------------------------------------------------------------------------
 | Waktu serah terima: terisi sendiri sebelah, TIDAK sebelahnya lagi
 |--------------------------------------------------------------------------
 */

test('waktu diserahkan terisi dari jadwal, dan ditandai bahwa itu dari jadwal', function () {
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => sewaUji()]),
    ]);

    /*
     | Jadwalnya 1 Sep 2026 08:00. Admin yang mengetik ulang angka yang sudah
     | ada di layar sebelahnya hanya menambah peluang salah ketik.
     */
    $komponen = Livewire::actingAs(adminOrcha())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSerahTerimaForm::class, ['penyewaan' => 5]);

    $komponen->assertSet('diserahkanPada', '2026-09-01T08:00')
        ->assertSet('diserahkanDariJadwal', true);

    // Dan layarnya mengaku angkanya dari mana. Angka tercatat adalah kenyataan;
    // angka jadwal baru dugaan — admin yang mengira keduanya sama akan
    // melewatkan penyerahan yang molor dua jam.
    expect($komponen->html())->toContain('Terisi dari jadwal');

    /*
     | Angkanya ADA DI HTML, bukan cuma di properti. Livewire tidak merender
     | value= untuk wire:model: tanpa menuliskannya sendiri, isian yang
     | "terisi dari jadwal" kosong di sumbernya dan baru diisi skrip. Untuk
     | isian yang diketik admin itu tidak apa-apa; untuk yang terisi sendiri,
     | artinya satu-satunya tanda bahwa fiturnya bekerja bergantung pada
     | skrip yang berhasil dimuat.
     */
    expect($komponen->html())->toContain('value="2026-09-01T08:00"');
});

test('waktu KEMBALI tidak pernah terisi sendiri — ia menutup sewa dan menghitung denda', function () {
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => sewaUji()]),
    ]);

    /*
     | Ini penjaga uang, bukan penjaga tampilan.
     |
     | Waktu kembali menentukan DUA hal: status sewa jadi Selesai, dan denda
     | keterlambatan. Kalau ia ikut terisi dari jadwal, admin yang membuka
     | lembar ini cuma untuk memotret KTP lalu menekan Simpan akan menutup
     | sewa yang unitnya masih di jalan — DAN menghapus keterlambatan yang
     | sungguh terjadi. Keduanya tidak kelihatan salah di layar.
     */
    Livewire::actingAs(adminOrcha())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSerahTerimaForm::class, ['penyewaan' => 5])
        ->assertSet('dikembalikanPada', '');
});

test('tombol "Sesuai jadwal" mengisi waktu kembali dengan jadwalnya, bukan jam sekarang', function () {
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => sewaUji()]),
    ]);

    /*
     | Unit kembali 08:00 tepat jadwal, admin baru sempat mencatat 09:30.
     | "Sekarang" di situ menagih satu setengah jam yang tidak pernah terjadi.
     | Tombol ini satu-satunya jalan selain mengetik sendiri.
     */
    Livewire::actingAs(adminOrcha())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSerahTerimaForm::class, ['penyewaan' => 5])
        ->call('kembaliSesuaiJadwal')
        ->assertSet('dikembalikanPada', '2026-09-03T08:00');
});

test('catatan penyerahan yang sudah tersimpan tidak ditimpa jadwal baru', function () {
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => sewaUji([
            // Jadwalnya digeser (reschedule) SESUDAH unit benar-benar diserahkan.
            'tanggal_mulai' => '2026-09-05', 'jam_mulai' => '10:00',
            'diserahkan_pada' => '2026-09-01T08:15:00+07:00',
        ])]),
    ]);

    /*
     | Yang sudah terjadi tidak boleh dikalahkan oleh rencana yang berubah.
     | Menimpanya berarti catatan penyerahan berpindah sendiri ke tanggal yang
     | unitnya belum keluar — dan tidak ada yang memberitahu bahwa itu terjadi.
     */
    $komponen = Livewire::actingAs(adminOrcha())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSerahTerimaForm::class, ['penyewaan' => 5]);

    $komponen->assertSet('diserahkanPada', '2026-09-01T08:15')
        ->assertSet('diserahkanDariJadwal', false);

    // Dan keterangannya ikut berganti; "terisi dari jadwal" di situ berbohong.
    expect($komponen->html())->not->toContain('Terisi dari jadwal');
});

test('penanda jadwal hilang begitu admin mengubah waktunya sendiri', function () {
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => sewaUji()]),
    ]);

    // Keterangan yang pernah berbohong tidak dibaca lagi lain kali.
    Livewire::actingAs(adminOrcha())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSerahTerimaForm::class, ['penyewaan' => 5])
        ->assertSet('diserahkanDariJadwal', true)
        ->set('diserahkanPada', '2026-09-01T10:30')
        ->assertSet('diserahkanDariJadwal', false);
});

test('jadwal tanpa jam tidak ditebak jadi tengah malam', function () {
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => sewaUji([
            'jam_mulai' => null, 'jam_selesai' => null, 'jadwal_selesai' => null,
        ])]),
    ]);

    /*
     | "Diserahkan 00:00" terbaca seperti fakta, padahal cuma kekosongan yang
     | diberi angka. Lebih baik kosong: kosong meminta diisi, 00:00 tidak.
     */
    Livewire::actingAs(adminOrcha())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSerahTerimaForm::class, ['penyewaan' => 5])
        ->assertSet('diserahkanPada', '')
        ->assertSet('diserahkanDariJadwal', false)
        ->assertSet('jadwalSelesai', '');
});

test('tombol Sekarang di kolom penyerahan mengisi jamnya dan melepas penanda jadwal', function () {
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => sewaUji()]),
    ]);

    /*
     | Waktu penyerahan terisi dari jadwal, jadi unit yang keluar telat satu
     | jam akan tercatat tepat waktu kalau tidak ada jalan cepat
     | membetulkannya. Mengetik tanggal dan jamnya sendiri terlalu mahal
     | untuk pembetulan sekecil itu — dan yang terlalu mahal tidak dilakukan.
     |
     | Penandanya WAJIB ikut lepas: sesudah ditekan, angkanya bukan lagi dari
     | jadwal, dan keterangan yang masih bilang begitu berbohong.
     */
    $komponen = Livewire::actingAs(adminOrcha())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSerahTerimaForm::class, ['penyewaan' => 5])
        ->call('diserahkanSekarang')
        ->assertSet('diserahkanDariJadwal', false);

    expect($komponen->get('diserahkanPada'))->toBe(now()->format('Y-m-d\TH:i'));
});

test('kedua panel waktu punya baris tombolnya sendiri', function () {
    $sumber = stSumber();

    /*
     | Terukur, dan ini alasan tata letaknya begitu: sebaris dengan isiannya,
     | dua tombol menyisakan 44px untuk isian waktu di 1200px dan 80px di
     | 1280 — sementara datetime-local butuh ±180px untuk menampilkan
     | "20/12/2026, 12:30". Peramban memotong angkanya sendiri di situ, dan
     | pemotongan itu TIDAK terbaca probe scrollWidth: yang terpotong bagian
     | dalam isian, bukan teksnya.
     |
     | Menyembunyikan kata pada tombolnya sempat dicoba dan ditolak — yang
     | tersisa dua ikon kelabu tanpa satu kata pun, di layar sentuh yang
     | tidak punya hover untuk membaca title-nya, padahal salah satunya
     | menentukan denda.
     |
     | Dan barisnya ada di KEDUA panel, bukan cuma yang kanan: panel yang
     | bertambah 56px sendirian membuat baris Kilometer di keduanya berhenti
     | sejajar, padahal membandingkan menyamping itulah guna layar ini.
     | Sesudah diperbaiki, baris Kilometer sejajar di 992/1100/1200/1280/
     | 1366/1440/1920 dan isian waktunya tidak pernah di bawah 336px.
     */
    expect(substr_count($sumber, '<div class="sw-waktu-aksi">'))->toBe(2);

    preg_match('/\.sw-serah \.sw-waktu-aksi \{(.*?)\}/s', $sumber, $c);
    expect($c[1] ?? '')->not->toBeEmpty()->toContain('display: flex')->toContain('margin-top');

    // Kata pada tombolnya tidak boleh disembunyikan lagi lewat jalan mana pun.
    expect($sumber)->not->toContain('sw-tombol-kata');
});

test('kotak pemberitahuan di dalam kartu bukan lagi slab Bootstrap', function () {
    $sumber = stSumber();

    /*
     | .alert .alert-warning adalah slab kuning pekat selebar kartu, tanpa
     | ikon, dengan sudut dan bobot yang bukan milik bahasa rupa halaman ini.
     | Di kartu Denda & Tagihan ada DUA bertumpuk — usulan denda dan "belum
     | tersimpan" — dan keduanya sama beratnya dengan kartu yang memuatnya,
     | jadi mata kehilangan mana yang isi dan mana yang catatan.
     |
     | Yang tersisa satu: galat tingkat halaman, yang memang bukan di dalam
     | kartu dan memang harus berteriak.
     */
    expect(substr_count($sumber, 'alert alert-'))->toBe(1)
        ->and($sumber)->toContain('<div class="alert alert-warning border-0 rounded-4">{{ $galat }}</div>');

    expect(substr_count($sumber, 'class="sw-nota'))->toBeGreaterThanOrEqual(4);

    /*
     | Dan warnanya BUKAN warna baru. Kalau tiap kotak memilih kuningnya
     | sendiri, "kuning = perlu diperhatikan" berhenti terbaca sebagai aturan
     | — persis sebab .orcha-alasan-sedang dibuat dulu. Nilainya harus sama
     | persis dengan yang sudah dipakai di layar ini.
     */
    preg_match('/\.sw-serah \.sw-nota\.is-awas \{(.*?)\}/s', $sumber, $awas);
    preg_match('/\.sw-serah \.sw-nota\.is-bahaya \{(.*?)\}/s', $sumber, $bahaya);

    $gaya = file_get_contents(resource_path('views/livewire/pages/admin/orcha/partials/gaya.blade.php'));
    preg_match('/\.orcha-alasan-sedang \{(.*?)\}/s', $gaya, $sedang);
    preg_match('/\.orcha-alasan-tinggi \{(.*?)\}/s', $gaya, $tinggi);

    foreach ([[$awas[1] ?? '', $sedang[1] ?? ''], [$bahaya[1] ?? '', $tinggi[1] ?? '']] as [$baru, $lama]) {
        expect($baru)->not->toBeEmpty();
        expect($lama)->not->toBeEmpty();

        // Ketiga warnanya (aksen, latar, tinta) harus muncul di keduanya.
        preg_match_all('/#[0-9a-f]{3,6}/i', $lama, $warnaLama);
        expect($warnaLama[0])->toHaveCount(3);

        foreach ($warnaLama[0] as $w) {
            expect(str_contains(strtolower($baru), strtolower($w)))->toBeTrue(
                "warna {$w} dari .orcha-alasan tidak dipakai ulang di .sw-nota");
        }
    }
});

test('catatan denda diberi ruang — ia kalimat yang dibacakan, bukan keterangan', function () {
    $sumber = stSumber();

    /*
     | Dua baris memaksa menggulung di DALAM kotak untuk membaca ulang apa
     | yang sudah ditulis — tepat sebelum membacakannya kepada orang yang
     | sedang berdiri menunggu di loket.
     */
    expect($sumber)->toContain('<textarea rows="4" class="dsb-isian sw-catatan-denda"')
        ->not->toContain('<textarea rows="2" class="form-control" wire:model="catatanDenda"');

    preg_match('/\.sw-serah \.sw-catatan-denda \{(.*?)\}/s', $sumber, $c);
    expect($c[1] ?? '')->not->toBeEmpty()
        ->toContain('min-height')
        // Bisa diperbesar sendiri: catatan bengkel kadang panjang, dan yang
        // tidak bisa dilihat utuh tidak bisa diperiksa sebelum ditagihkan.
        ->toContain('resize: vertical');
});

test('tabel kerusakan berhenti jadi tabel di ponsel — kolom uangnya bisa dicapai', function () {
    $sumber = stSumber();

    /*
     | Terukur di 390px SEBELUM diperbaiki: tabelnya 600px di dalam kartu
     | selebar 282px, dan isian biayanya duduk di 509..669 — seluruhnya di
     | luar kartu. Bukan "kurang rapi": kolom yang berisi UANG, dan yang
     | harus disunting agar cocok dengan nota bengkel, tidak bisa dicapai
     | sama sekali dari ponsel. Yang tampak cuma nama bagian dan panahnya,
     | lalu "Total kerusakan" tanpa angka — terbaca seperti nol.
     |
     | Tujuh angka melaporkan BERSIH: tidak ada gulir mendatar yang
     | terbentuk karena kelebihannya terpotong, bukan menggulung. Yang
     | menemukannya tangkapan layar yang dibuka dan dilihat.
     |
     | Sesudah diperbaiki, di 390px: tabel 254px, isian 69..324, kartu
     | 54..336 — seluruhnya di dalam.
     */
    expect($sumber)->toContain('sw-tabel-rusak');

    $potong = substr($sumber, strpos($sumber, '.sw-serah .sw-tabel-rusak,'));
    $potong = substr($potong, 0, strpos($potong, '}') + 1);

    expect($potong)->toContain('display: block')
        /*
         | min-width:0 WAJIB ikut. Tema admin memberi .table min-width 600px,
         | dan min-width SELALU mengalahkan width — tanpa ini width:auto
         | tidak berpengaruh sama sekali. Itu bukan dugaan: percobaan
         | pertama memakai width:auto saja dan tabelnya tetap 600px.
         */
        ->toContain('min-width: 0 !important');
});

/** Berkas Blade halaman Detail Sewa. */
function sdSumber(): string
{
    return file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/detail.blade.php')
    );
}

/**
 * Berkas Blade borang "catat uang masuk".
 *
 * Satu partial untuk dua layar — rincian DAN Bantu bayar. Penjaga yang
 * tetap menunjuk detail.blade.php sesudah pemindahan tidak menjadi merah
 * melainkan LULUS HAMPA: irisannya kosong, dan kosong tidak mengandung
 * apa pun yang dilarang. Karena itu sdIris() menolak irisan kosong.
 */
function sdSumberBorangBayar(): string
{
    return file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/partials/catat-bayar.blade.php')
    );
}

/**
 * Sumber PHP borang "catat uang masuk" — trait MencatatPembayaranSewa.
 *
 * Ditarik keluar dari OrchaPenyewaanDetail supaya halaman Bantu bayar
 * memakai aturan validasi yang SAMA, bukan salinannya. Enam medan tentang
 * uang: dua salinan yang menyimpang satu medan berarti pembayaran tercatat
 * berbeda tergantung dari layar mana admin membukanya.
 */
function sdSumberTraitBayar(): string
{
    return file_get_contents(
        app_path('Livewire/Pages/Admin/Orcha/Concerns/MencatatPembayaranSewa.php')
    );
}

/*
 | Potong MARKUP-nya, dan jangan pernah berjangkar pada nama kelas saja.
 |
 | CSS layar ini ditulis inline di dalam blade-nya — aset build di-gitignore
 | dan tidak ikut ter-deploy, jadi memang harus begitu. Akibatnya setiap nama
 | kelas muncul DI ATAS markupnya, di dalam <style>, dan strpos('sw-apa-pun')
 | mendarat di aturan CSS. Irisan yang dihasilkan lalu dipotong di '</div>'
 | pertama yang kebetulan lewat, isinya bukan yang dicari, dan penjaganya
 | merah — atau lebih buruk, HIJAU atas bagian yang salah.
 |
 | Sudah menggigit tiga kali dalam satu putaran: dua penjaga dan satu skrip
 | pengukur. Karena itu pembantu ini menuntut tag pembuka yang lengkap, dan
 | menolak irisan kosong, bukan mengembalikannya diam-diam.
 */
function sdIris(string $sumber, string $tagPembuka, string $penutup): string
{
    $tanpaKomentar = preg_replace('/\{\{--.*?--\}\}/s', '', $sumber);

    expect(str_starts_with($tagPembuka, '<'))->toBeTrue(
        "Jangkar harus tag pembuka lengkap, bukan nama kelas: {$tagPembuka}");

    $awal = strpos($tanpaKomentar, $tagPembuka);

    expect($awal)->not->toBeFalse("Tag pembuka tidak ditemukan: {$tagPembuka}");

    $sisa = substr($tanpaKomentar, $awal);
    $akhir = strpos($sisa, $penutup);

    expect($akhir)->not->toBeFalse("Penutup tidak ditemukan sesudah {$tagPembuka}");

    $iris = substr($sisa, 0, $akhir);

    expect(strlen($iris))->toBeGreaterThan(strlen($tagPembuka));

    return $iris;
}

test('kepala Detail Sewa satu tinggi — bukan campuran 44px dan 34px', function () {
    $sumber = sdSumber();

    /*
     | Terukur di 390, 768, dan 1440px sekaligus: lima benda di kepala
     | halaman, dua setinggi 44px dan tiga setinggi 34px, garis bawahnya
     | tidak pernah sejajar. Sebabnya .orcha-aksi-sewa — kelas 34px yang
     | memang dibuat untuk BARIS TABEL di daftar sewa, dan di sana ia benar
     | karena sepadan dengan pemilih status di baris yang sama.
     |
     | Kelasnya dicabut dari kepala halaman, bukan ditimpa tingginya: dua
     | aturan tinggi untuk benda yang sama akan bertengkar lagi nanti.
     */
    /*
     | Perbuatannya kini di bilah sendiri di bawah kepala, jadi yang diperiksa
     | keseragaman BILAH itu. Pencarian jangkarnya tidak boleh menuntut
     | class="dsb-hero-aksi" persis: kepala sekarang memakai dua kelas
     | (dsb-hero-aksi sw-keadaan-kepala), dan penjaga yang mencari string
     | lengkap jadi merah karena penamaan, bukan karena cacat. Terjadi dalam
     | putaran ini.
     */
    /*
     | Jangkarnya MARKUP, bukan nama kelasnya saja.
     |
     | CSS layar ini ditulis inline di blade (aset build tidak ikut deploy),
     | jadi "orcha-bilah-isi" muncul lebih dulu di dalam <style> — dan irisan
     | yang berjangkar nama kelas mendarat di tengah aturan CSS, bukan di
     | tombolnya. Sudah menggigit dua kali dalam putaran ini: sekali pada
     | penjaga ini, sekali pada skrip penyisip saat mengukur.
     */
    $mulai = strpos($sumber, '<div class="orcha-bilah-isi">');
    $bilah = substr($sumber, $mulai, strpos($sumber, 'dsb-rak', $mulai) - $mulai);

    expect($bilah)->not->toBeEmpty()
        ->not->toContain('orcha-aksi-sewa')
        // Dan isinya memang tombol — bukan irisan kosong yang lolos hampa.
        ->toContain('dsb-tombol');

    /*
     | Dan aturan umumnya, karena ini akan terulang: .orcha-aksi-sewa (34px)
     | berpasangan dengan .orcha-btn, BUKAN dengan .dsb-tombol (44px).
     | Menggabungkan keduanya pada satu elemen berarti dua aturan tinggi
     | bertengkar, dan yang menang bukan yang dimaksud penulisnya. Dipindai
     | ke seluruh berkas, bukan cuma halaman ini.
     */
    $berkas = iterator_to_array(
        Symfony\Component\Finder\Finder::create()->files()
            ->in(resource_path('views'))->name('*.blade.php')
    );

    expect(count($berkas))->toBeGreaterThan(100);

    $campur = [];

    foreach ($berkas as $f) {
        $isi = preg_replace('/\{\{--.*?--\}\}/s', '', file_get_contents($f->getRealPath()));

        if (preg_match_all('/class="[^"]*"/', $isi, $kelas)) {
            foreach ($kelas[0] as $k) {
                if (str_contains($k, 'orcha-aksi-sewa') && str_contains($k, 'dsb-tombol')) {
                    $campur[] = str_replace(resource_path('views').'/', '', $f->getRealPath()).' — '.$k;
                }
            }
        }
    }

    expect($campur)->toBe([],
        "34px dan 44px pada elemen yang sama:\n".implode("\n", $campur));

    // Pemilih keadaan ikut 44px di kepala — bentuk 34px-nya milik daftar.
    preg_match('/\.sw-detail \.dsb-hero-aksi \.sw-status \{(.*?)\}/s', $sumber, $c);
    expect($c[1] ?? '')->not->toBeEmpty()->toContain('44px');
});

test('perbuatan Detail Sewa punya bilah sendiri, dengan kelas bersama', function () {
    $sumber = sdSumber();

    /*
     | Permintaan pemilik proyek: "span atau button bisa di buat card sendiri
     | seperti pendaftaran trip". Yang dijaga di sini BUKAN sekadar ada kartu,
     | melainkan bahwa kartunya memakai kelas BERSAMA .orcha-bilah.
     |
     | Sebabnya: Detail Pendaftaran dan layar Pembagian sudah memakai bentuk
     | ini, dan tata letaknya sengaja dipindah ke partials/gaya supaya satu
     | pertanyaan punya satu jawaban. Menyalin aturannya ke berkas ini —
     | godaan yang wajar, karena dua baris CSS terasa lebih cepat daripada
     | membaca berkas bersama — berarti tiga salinan yang pasti berbeda suatu
     | hari, dan perbedaannya baru terlihat sebagai "layar dari aplikasi lain".
     */
    expect($sumber)->toContain('dsb-kartu orcha-bilah sw-bilah')
        ->toContain('<div class="orcha-bilah-isi">')
        /*
         | Bilah, bukan kartu berjudul: .dsb-kartu-kepala di sini akan memberi
         | sederet tombol bobot yang sama dengan kartu berisi angka.
         */
        ->and(substr_count(
            substr($sumber, strpos($sumber, '<div class="orcha-bilah-isi">'), 2600),
            'dsb-kartu-kepala'
        ))->toBe(0);
});

test('empat tombol tidak pernah jatuh tiga lalu satu', function () {
    $gaya = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/partials/gaya.blade.php')
    );

    /*
     | Terukur sebelum diperbaiki, dengan bilah berisi empat tombol:
     |
     |     layar 768  → 213 213 213 lalu 655
     |     layar 1024 → 294 294 294 lalu 899
     |     layar 1399 → 316 316 316 lalu 965
     |
     | Kisi bertiga di berkas bersama disusun untuk ENAM tombol (Detail
     | Pendaftaran) dan untuk LIMA (Pembagian). Empat belum pernah ada, dan
     | empat di kisi bertiga jatuh 3 + 1 — yang satu itu melar selebar
     | bilahnya, tiga kali lebar tetangganya. Di Detail Sewa tombol terakhir
     | itu "Jejak": yang paling jarang dipakai jadi yang paling besar.
     |
     | Empat habis dibagi empat dan dua, jadi dua bentuk rata tersedia dan
     | tidak perlu bentuk ketiga.
     */
    expect($gaya)->toContain(':nth-child(4):last-child');

    preg_match_all(
        '/@container bilah-aksi \((min|max)-width: ([\d.]+)rem\) \{(.*?)nth-child\(4\)(.*?)\}\s*\}/s',
        $gaya,
        $cocok,
        PREG_SET_ORDER
    );

    expect($cocok)->toHaveCount(2);

    $basis = [];

    foreach ($cocok as $c) {
        preg_match('/flex: 1 1 ([^;]+);/', $c[4], $f);
        $basis[$c[1]] = trim($f[1] ?? '');
    }

    // Lebar: empat sebaris. Sempit: dua-dua. Tidak ada 33% di antaranya.
    expect($basis['min'] ?? '')->toContain('25%');
    expect($basis['max'] ?? '')->toContain('50%');
});

test('nama tombol yang panjang dipendekkan, bukan dipotong', function () {
    $sumber = sdSumber();

    /*
     | Di layar 390px dengan empat tombol, tiap tombol tinggal 140px dan
     | "Hubungi Penyewa" butuh lebih — terukur meluber keluar tombolnya.
     | Yang berbahaya: .dsb-tombol memakai white-space: nowrap, jadi luberan
     | itu TIDAK mengubah tingginya. Tombolnya tetap 44px, barisnya tetap
     | rapi, dan hurufnya keluar diam-diam. Ketujuh angka pengukur buta
     | terhadapnya; yang menangkapnya probe scrollWidth > clientWidth.
     |
     | Dipendekkan, bukan dipotong: "Hubungi Penye…" terbaca sebagai layar
     | rusak, sementara "Penyewa" tetap kata utuh dan ikonnya sudah
     | menyatakan "hubungi".
     */
    foreach ([['Hubungi Penyewa', 'Penyewa'], ['Hubungi Vendor', 'Vendor']] as [$panjang, $pendek]) {
        expect($sumber)->toContain('<span class="sw-kata-panjang">'.$panjang.'</span>')
            ->toContain('<span class="sw-kata-pendek">'.$pendek.'</span>');
    }

    // Dan keduanya tidak pernah tampil bersamaan.
    expect($sumber)->toContain('.sw-detail .sw-bilah .sw-kata-pendek { display: none; }')
        ->toContain('.sw-detail .sw-bilah .sw-kata-panjang { display: none; }');
});

test('nominal rupiah tidak kehilangan digit di ponsel', function () {
    $sumber = sdSumber();

    /*
     | Cacat yang ketujuh angka LOLOSKAN, dan yang ketahuan hanya dengan
     | membuka PNG-nya.
     |
     | Pada 390px ubin angka berdua sebaris, dan nilainya dapat 60px
     | sementara "Rp 15.000.000" butuh 107px. Nilainya sendiri
     | overflow: visible — jadi probe "terpotong" melewatinya — dan yang
     | memangkas justru .dsb-kartu di atasnya, yang ber-overflow: hidden demi
     | sudut membulat. Hasilnya "Rp 15.000.0": yang hilang dua digit
     | TERAKHIR, jadi lima belas juta terbaca sebagai lima belas ribu.
     |
     | Aturan sebelumnya sudah menangani cacat yang sama pada 1280px (berempat
     | sebaris → berdua), tapi berhenti di situ. Ini tingkat berikutnya:
     | satu per baris di bawah 576px.
     |
     | Bukan huruf diperkecil — 107px tidak muat di 60px berapa pun ukurannya
     | yang masih terbaca. Bukan pula dipecah dua baris: nominal yang patah di
     | tengah dibaca ulang dengan salah.
     */
    preg_match('/@media \(max-width: 639\.98px\) \{\s*\.sw-detail \.dsb-rak > \.dsb-stat \{([^}]*)\}/s', $sumber, $c);

    expect($c[1] ?? '')->not->toBeEmpty()
        ->toContain('span 12');

    /*
     | Ambangnya 640, dan itu sudah salah sekali. Dipasang 576 lebih dulu,
     | dan pada 576px TEPAT ubinnya kembali berdua sebaris: nilainya dapat
     | 138px sementara nominalnya butuh ~160px, jadi ia PATAH DUA BARIS —
     | "Rp" sendirian di atas angkanya. Tidak terpotong, jadi probe terpotong
     | diam; ketahuan dari PNG-nya. 620 muat dengan sisa satu piksel, 640
     | dengan sisa sepuluh.
     */
    expect($sumber)->not->toContain('@media (max-width: 575.98px) {
            .sw-detail .dsb-rak > .dsb-stat');

    // Aturan 1400px yang lama tetap ada — ini tambahan, bukan penggantinya.
    preg_match('/@media \(max-width: 1399\.98px\) \{\s*\.sw-detail \.dsb-rak > \.dsb-stat \{([^}]*)\}/s', $sumber, $d);

    expect($d[1] ?? '')->not->toBeEmpty()->toContain('span 6');
});

test('nilai yang BELUM ADA tidak ditulis sebesar angka yang ada', function () {
    $sumber = sdSumber();

    /*
     | "Belum dicatat" dan "Belum diketahui" tetap berupa kalimat — "Rp 0" di
     | situ berarti gratis, dan untung sebesar seluruh harga sewa adalah angka
     | yang akan dipercaya karena tampil seperti hasil hitungan. Yang berubah
     | bobotnya: setebal dan sebesar "Rp 15.000.000", kalimat itu terbaca
     | sebagai nilai, dan deretan enam ubin kehilangan mana yang berisi angka.
     */
    expect($sumber)->toContain("\$belumAda ? 'sw-belum-ada' : ''");

    preg_match('/\.sw-detail \.dsb-stat-nilai\.sw-belum-ada \{(.*?)\}/s', $sumber, $c);
    expect($c[1] ?? '')->not->toBeEmpty()
        ->toContain('font-size')->toContain('color');

    /*
     | "Tepat waktu" TIDAK ditandai kosong walaupun ia kata, bukan angka: itu
     | jawabannya, bukan ketiadaan jawaban. Meredamnya berarti kabar baik
     | ditulis seperti data yang hilang.
     */
    $ubin = substr($sumber, strpos($sumber, "['Keterlambatan',"));
    $ubin = substr($ubin, 0, strpos($ubin, '],') + 2);
    expect($ubin)->toContain("'Tepat waktu'")->toContain('false]');
});

test('vendor yang belum dicatat tidak diceritakan dua kali', function () {
    $sumber = sdSumber();

    /*
     | Sebelumnya empat baris strip ("Vendor pemasok —", "Kontak vendor —",
     | "Modal dibayarkan —", "Untung kotor —") terbit lebih dulu, lalu tepat
     | di bawahnya keterangan yang mengatakan hal yang sama dengan kalimat
     | penuh: "Unitnya belum dicarikan ke vendor mana pun."
     |
     | Baris kosong itu tidak menambah satu pun keterangan yang belum ada di
     | kalimatnya — ia cuma menundanya.
     */
    $blok = substr($sumber, strpos($sumber, "'label' => 'Vendor pemasok'") - 600);
    $blok = substr($blok, 0, 1400);

    expect($blok)->toContain("@if (\$sewa['vendor_ditentukan'] ?? false)");

    // Dan kalimatnya tetap ada — kalau ikut hilang, layarnya jadi diam soal
    // sesuatu yang membuat pesanan ini batal di hari H.
    expect($sumber)->toContain('Unitnya belum dicarikan ke vendor mana pun.');
});

test('spinner Simpan tidak berputar sebelum tombolnya ditekan', function () {
    $sumber = sdSumber();

    /*
     | Cacat yang dipotret pemilik proyek: "Simpan ⟳ Menyimpan…" berdiri
     | permanen, spinnernya berputar tanpa ada yang menekan apa pun.
     |
     | Sebabnya bukan Livewire, melainkan CSS layar ini. Livewire
     | menyembunyikan elemen wire:loading pada keadaan diam lewat gaya yang
     | ia suntikkan sendiri ke <head>:
     |
     |     [wire\:loading][wire\:loading] { display: none }
     |
     | Atributnya ditulis DUA KALI supaya kekhususannya (0,2,0) — cukup
     | tinggi untuk mengalahkan satu kelas. Tapi .sw-detail .sw-lipat juga
     | (0,2,0), dan seri dimenangkan urutan sumber. Gaya layar ini ditulis
     | INLINE di <body> (aset build tidak ikut deploy, jadi memang harus
     | inline), sehingga ia selalu ada SESUDAH <head> dan selalu menang.
     | Penyembunyinya kalah, spinnernya terbit.
     |
     | Yang dijaga: .sw-lipat hanya boleh menempel pada wire:loading.remove.
     | Nama atribut itu TIDAK ikut dalam pemilih di atas, jadi di sana aman.
     */
    preg_match_all('/<span[^>]*class="[^"]*sw-lipat[^"]*"[^>]*>/', $sumber, $cocok);

    expect($cocok[0])->not->toBeEmpty();

    foreach ($cocok[0] as $tag) {
        expect($tag)->toContain('wire:loading.remove');
    }

    /*
     | Dan sebaliknya: tidak boleh ada aturan display apa pun yang menyasar
     | elemen wire:loading biasa. Dipindai dari sumbernya, karena bentuk yang
     | salah TIDAK terlihat di uji Livewire mana pun — ia cacat CSS, dan
     | assertSee tetap hijau sementara layarnya salah.
     */
    preg_match_all('/<span\s+wire:loading\s+[^>]*>/', $sumber, $polos);

    expect($polos[0])->not->toBeEmpty();

    foreach ($polos[0] as $tag) {
        expect($tag)->not->toContain('class=');
    }
});

test('ikon tombol tidak menempel ke tulisannya', function () {
    $sumber = sdSumber();

    /*
     | Terpotret: "⤓Simpan" tanpa spasi.
     |
     | .dsb-tombol memberi jarak 8px antar ANAK-nya lewat flex gap. Begitu
     | ikon dan tulisan dibungkus satu <span> — dan di sini pembungkus itu
     | DIBUTUHKAN wire:loading — keduanya berhenti jadi anak tombol, gap-nya
     | tidak berlaku lagi, dan tidak ada yang tersisa di antara mereka.
     |
     | Yang dibuang bobot kotak pembungkusnya (display: contents), bukan
     | pembungkusnya. Terukur sesudah perbaikan: 8px pada ketujuh tombol di
     | kartu ini, di 390/768/1440px.
     */
    expect($sumber)->toContain('.sw-detail .sw-lipat { display: contents; }');

    // Pembungkusnya memang membungkus ikon DAN tulisan — kalau tidak,
    // aturan di atas tidak menyentuh apa pun dan penjaganya lolos hampa.
    expect($sumber)->toContain('<span class="sw-lipat" wire:loading.remove wire:target="simpanVendor">');
});

test('kartu Vendor tidak menyisakan pita kosong di bawah kepalanya', function () {
    $sumber = sdSumber();

    /*
     | Terukur sebelum diperbaiki: 38px dari garis kepala kartu ke notis
     | "Unitnya belum dicarikan", sementara kartu yang sama dengan borang
     | terbuka cuma 22px. Selisihnya mt-3 yang dulu memisahkan notis itu dari
     | empat baris data di atasnya — baris yang sejak putaran lalu TIDAK
     | terbit lagi saat vendornya belum dicatat. Jarak yang memisahkan dari
     | sesuatu yang sudah tidak ada menjadi pita kosong.
     |
     | Notis RUGI (modal melebihi harga sewa) tetap memakai mt-3: ia hanya
     | terbit ketika modalnya sudah dicatat, dan saat itu empat baris data
     | memang berdiri di atasnya.
     */
    /*
     | Komentar Blade dibuang dulu. Kalimat yang dicari di sini juga DIKUTIP
     | di komentar beberapa baris di atas markupnya — menerangkan kenapa
     | empat baris strip tidak lagi diterbitkan — dan strpos menemukan
     | kutipan itu lebih dulu. Pembuka <div> terdekat sebelumnya lalu jatuh
     | ke notis yang sama sekali lain (orcha-alasan-tenang), dan penjaganya
     | merah karena membaca tempat yang salah. Terjadi dalam putaran ini;
     | jebakan sejenis dengan "jangkar harus markup, bukan nama kelas".
     */
    $tanpaKomentar = preg_replace('/\{\{--.*?--\}\}/s', '', $sumber);

    $pembukaNotis = function (string $isi, string $kalimat): string {
        $i = strpos($isi, $kalimat);
        $blok = substr($isi, strrpos(substr($isi, 0, $i), '<div class="orcha-alasan'));

        return substr($blok, 0, strpos($blok, '>') + 1);
    };

    expect($pembukaNotis($tanpaKomentar, 'Unitnya belum dicarikan ke vendor mana pun'))
        ->toContain('orcha-alasan-sedang')
        ->not->toContain('mt-3');

    // Notis rugi tetap berjarak: ia hanya terbit saat empat baris data
    // memang berdiri di atasnya.
    expect($pembukaNotis($tanpaKomentar, 'Modalnya lebih besar daripada harga sewanya'))
        ->toContain('mt-3');
});

test('borang Vendor memakai bahasa rupa dasbor, bukan Bootstrap', function () {
    $sumber = sdSumber();

    /*
     | Permintaan pemilik proyek: "rapi menarik dan clean seperti pendaftaran
     | trip". Yang membuatnya terbaca lain bukan jaraknya melainkan
     | DIALEKNYA: borang ini satu-satunya di layar yang masih memakai
     | .form-label/.form-select/.form-control Bootstrap, sementara Detail
     | Pendaftaran Trip — dan sisa layar ini — memakai .dsb-label/.dsb-isian.
     | Dua dialek dalam satu kartu terbaca sebagai layar yang belum selesai
     | dipindahkan, bukan sebagai pilihan.
     */
    /*
     | Irisannya mulai dari @elseif ($borangVendor), BUKAN dari tulisan
     | "Vendor pemasok unit".
     |
     | Bentuk pertama mulai tepat di teks labelnya — yaitu SESUDAH tag
     | <label class="…"> dibuka, sehingga kelas label itu sendiri tidak
     | pernah ikut terperiksa. Terbukti dalam putaran ini: mengembalikan
     | label ke class="form-label small fw-semibold" membuat penjaganya tetap
     | HIJAU. Penjaga yang lolos hampa lebih buruk daripada tidak ada, karena
     | ia membuat orang berhenti memeriksa.
     */
    $tanpaKomentar = preg_replace('/\{\{--.*?--\}\}/s', '', $sumber);
    $borang = substr($tanpaKomentar, strpos($tanpaKomentar, '@elseif ($borangVendor)'));
    $borang = substr($borang, 0, strpos($borang, 'Vendor yang sudah ditanya'));

    // Irisannya memang memuat borangnya, bukan potongan kosong.
    expect($borang)->toContain('Vendor pemasok unit')
        ->toContain('Modal dibayarkan ke vendor');

    expect($borang)->not->toBeEmpty()
        ->toContain('class="dsb-label"')
        ->toContain('class="dsb-isian"')
        ->toContain('class="dsb-isian orcha-uang"')
        // Tidak ada sisa dialek Bootstrap di kartu ini.
        ->not->toContain('form-label')
        ->not->toContain('form-select')
        ->not->toContain('form-control')
        ->not->toContain('form-text');

    /*
     | Teks bantunya punya kelas sendiri, dan aturannya ada.
     |
     | 25 Des 2026 kelasnya BERPINDAH dari .sw-bantu (rupa milik layar ini
     | sendiri) ke pil bersama .ob-ket, yang dipakai juga oleh borang Catat
     | pembayaran. Permintaan pemilik proyek: "di singkat tapi jelas dan
     | berikan span". Dua rupa berbeda untuk keterangan di bawah isian
     | membuat yang satu terbaca sebagai sesuatu yang lain.
     |
     | Bentuk lamanya dilarang tertinggal DI BORANG INI — kalau tertinggal,
     | satu keterangan berpil dan yang sebelahnya tidak. Di luar borang ini
     | .sw-bantu masih sah dan masih dipakai.
     */
    expect($borang)->toContain('class="ob-ket"')
        ->not->toContain('class="sw-bantu"');

    // Dan gayanya benar-benar ter-@include di layar ini. Kelas tanpa
    // gayanya tergambar sebagai teks telanjang, dan tidak ada satu pun uji
    // markah yang mengeluh — itu keadaan berkas ini sebelum include-nya
    // ditambahkan.
    expect($sumber)->toContain("@include('livewire.pages.admin.orcha.partials.borang-gaya')");

    $gaya = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/partials/borang-gaya.blade.php'),
    );

    preg_match('/\.ob-ket \{([^}]*)\}/s', $gaya, $c);

    expect($c[1] ?? '')->not->toBeEmpty()
        ->toContain('font-size')
        ->toContain('background');
});

test('kaki borang Vendor TERISI, bukan digeser ke salah satu sisi', function () {
    $sumber = sdSumber();

    /*
     | Dua bentuk sudah dipotret pemilik proyek dan dua-duanya berlubang:
     |
     |   rata kiri  → "di samping tombol batal jadi ada space kosong"
     |                (terukur 786px kosong di kanan pada 1440px, 1266px
     |                 pada 1920px — sisa yang MELEBAR seiring layar)
     |   rata kanan → "jadi nya di sebelah kiri button batal ada space kosong"
     |
     | Pelajarannya: menggeser baris tidak pernah menutup lubang, ia cuma
     | memindahkannya. Yang menutupnya MENGISI baris itu — keterangan di
     | kiri yang menyerap seluruh sisa lebar (flex: 1 1 240px), tombol di
     | kanan. Terukur sesudahnya: jarak antara keduanya tepat 10px (jarak
     | flex-nya sendiri) dan 8px ke tepi kartu (padding kolomnya), di
     | 768/900/1024/1200/1440/1920.
     |
     | Di bawah 768px keduanya tidak muat sebaris (butuh 466px isi, sedangkan
     | 576px cuma memberi 462px) — di situ keterangannya memakai barisnya
     | sendiri dan kedua tombol MEMBAGI baris berikutnya.
     */
    $kaki = sdIris($sumber, '<div class="col-12 sw-kaki-borang">', '<div class="dsb-data">');

    expect($kaki)->toContain('sw-kaki-ket')
        ->toContain('sw-kaki-aksi')
        // Urutannya: Batal dulu, tindakan utamanya terakhir.
        ->and(strpos($kaki, 'tutupBorangVendor'))->toBeLessThan(strpos($kaki, 'simpanVendor'));

    /*
     | Keterangannya MELAR, bukan selebar tulisannya. Dengan lebar sewajarnya
     | sisa barisnya kembali menganga di antara kalimat dan tombol — lubang
     | yang sama, pindah ke tengah.
     */
    preg_match('/\.sw-detail \.sw-kaki-ket \{([^}]*)\}/s', $sumber, $c);

    expect($c[1] ?? '')->not->toBeEmpty()
        ->toContain('flex: 1 1 240px');

    // Dan di bawah 768px kedua tombol membagi baris.
    //
    // Di antara pembuka @media dan aturannya boleh ada apa saja — komentar,
    // misalnya. Pola lamanya menuntut keduanya berdempetan, jadi menambah
    // satu komentar penjelas di dalam blok itu membuat penjaga ini merah
    // atas berkas yang sebenarnya tidak berubah perilakunya.
    preg_match(
        '/@media \(max-width: 767\.98px\) \{[\s\S]*?\.sw-detail \.sw-kaki-aksi \{[^}]*\}[\s\S]*?\.sw-detail \.sw-kaki-aksi > \.dsb-tombol \{([^}]*)\}/',
        $sumber,
        $d
    );

    expect($d[1] ?? '')->not->toBeEmpty()->toContain('50%');

    /*
     | Kalimatnya harus benar-benar MENAMBAH, bukan menyumbat ruang: isinya
     | berbeda menurut keadaan pesanan. Kalimat tunggal untuk kedua keadaan
     | pasti salah di salah satunya — "keluar dari tab Belum ada vendor"
     | tidak berlaku bagi pesanan yang vendornya memang sudah tercatat.
     */
    expect($kaki)->toContain('@if ($sewa[\'vendor_ditentukan\'] ?? false)')
        ->toContain('untung kotor')
        ->toContain('Belum ada vendor');
});

test('uang masuk sewa bisa dicatat dari halaman detailnya', function () {
    /*
     | Sebelum putaran ini halaman detail sewa bisa MEMBACAKAN uang yang sudah
     | masuk — barisnya ada di rincian tagihan — tapi tidak ada satu pun cara
     | mencatatnya. Satu-satunya jalan angka itu terisi adalah penyewa
     | kebetulan mengunggah buktinya sendiri lewat borang publik; yang
     | membayar tunai di loket tidak pernah tercatat, dan statusnya bisa
     | dimajukan ke "DP Masuk" sementara jumlah uangnya tidak ada di mana pun.
     */
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*/penyewaan/12/pembayaran' => Http::response(['pesan' => 'Pembayaran dicatat.'], 201),
        '*' => Http::response(satuSewa(['estimasi_biaya' => 700000, 'total_tagihan' => 700000])),
    ]);

    Livewire::actingAs(adminOrcha())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 12])
        ->call('bukaFormulirBayar')
        ->assertSet('borangBayar', true)
        ->set('bayar.nominal', '300.000')
        ->set('bayar.bank_pengirim', 'Tunai')
        ->set('bayar.atas_nama_pengirim', 'Pak Budi')
        ->call('catatBayar')
        ->assertHasNoErrors()
        // Borangnya tertutup kembali: yang masih terbuka sesudah tersimpan
        // mengundang tombol Simpan ditekan dua kali.
        ->assertSet('borangBayar', false);

    Http::assertSent(function ($request) {
        if (! str_contains($request->url(), '/penyewaan/12/pembayaran')) {
            return false;
        }

        // Titiknya dibuang sebelum dikirim. Dikirim apa adanya, Orcha
        // menolaknya sebagai bukan-integer — dan yang terbaca admin cuma
        // "gagal menyimpan" tanpa sebab.
        return $request['nominal'] === 300000
            && $request['bank_pengirim'] === 'Tunai';
    });
});

test('nominal nol ditolak sebelum dikirim ke Orcha', function () {
    // Uang divalidasi ketat. Satu baris bernominal nol membuat "sudah bayar"
    // bertambah satu baris tanpa menambah satu rupiah pun, dan yang membaca
    // menyangka ada pembayaran yang nominalnya hilang.
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*' => Http::response(satuSewa()),
    ]);

    Livewire::actingAs(adminOrcha())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 12])
        ->call('bukaFormulirBayar')
        ->set('bayar.nominal', '0')
        ->set('bayar.bank_pengirim', 'BCA')
        ->set('bayar.atas_nama_pengirim', 'Budi')
        ->call('catatBayar')
        ->assertHasErrors('bayar.nominal');

    Http::assertNotSent(fn ($request) => str_contains($request->url(), '/pembayaran'));
});

test('borang bayar terisi dari tagihan, bukan kosong', function () {
    /*
     | Angka yang diketik di sini bukan angka bebas: admin sedang mencocokkan
     | mutasi rekening dengan sisa yang baru saja dibacakan dua baris di
     | atasnya. Mengetiknya ulang berarti mengetik ulang angka yang sudah
     | tertulis di layar yang sama — dan pada angka jutaan itulah satu digit
     | paling mudah hilang.
     */
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*' => Http::response(satuSewa([
            'estimasi_biaya' => 700000,
            'total_tagihan' => 700000,
            'nama' => 'Bu Sari',
            'tagihan' => [
                'total' => 700000, 'sudah' => 0, 'sisa' => 700000,
                'dp' => 210000, 'lunas' => false, 'jenis_disarankan' => 'dp',
            ],
        ])),
    ]);

    Livewire::actingAs(adminOrcha())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 12])
        ->call('bukaFormulirBayar')
        ->assertSet('bayar.jenis', 'dp')
        ->assertSet('bayar.nominal', '210.000')
        // Atas nama pengirim hampir selalu si penyewa.
        ->assertSet('bayar.atas_nama_pengirim', 'Bu Sari');
});

test('bukti transfer tidak diwajibkan di jalur admin', function () {
    /*
     | Bedanya dengan borang publik, dan sengaja: di sana bukti wajib karena
     | tanpa gambar tidak ada yang bisa dicek. Mewajibkannya di sini berarti
     | pembayaran yang nyata tidak tercatat karena kurang sebuah gambar — dan
     | yang terjadi berikutnya bukan admin mengejar gambarnya, melainkan
     | pembayarannya tidak dicatat sama sekali.
     */
    preg_match("/'buktiBayar' => '([^']*)'/", sdSumberTraitBayar(), $c);

    expect($c[1] ?? '')->not->toBeEmpty()
        ->toContain('nullable')
        ->not->toContain('required');
});

test('unit yang sudah terpesan diperingatkan saat masih mengisi borang', function () {
    /*
     | Peringatan yang datang SESUDAH tersimpan tetap berguna, tapi yang datang
     | sebelum itu masih bisa mengubah keputusan — misalnya memilih unit lain
     | yang memang bebas. Sebelum putaran ini tidak ada peringatan sama sekali:
     | PenyewaanKendaraan::bentrok() sudah lama ada di Orcha, tapi tidak ada
     | satu pun layar yang menanyakannya.
     */
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*/kendaraan*' => Http::response(['data' => [[
            'id' => 5, 'nama' => 'Avanza', 'jenis' => 'mobil',
            'transmisi_tersedia' => ['Manual'], 'lepas_kunci' => true,
            'harga' => ['hari' => 350000],
        ]]]),
        '*/penyewaan/cek-bentrok*' => Http::response(['data' => [
            'bentrok' => true, 'jumlah' => 1, 'sampai' => '2027-03-12 08:00',
            'pesanan' => [[
                'id' => 9, 'kode' => 'SK-0001', 'nama' => 'Pak Budi',
                'status' => 'berjalan', 'status_label' => 'Sedang Berjalan',
                'mulai' => '2027-03-10 08:00', 'selesai' => '2027-03-12 08:00',
            ]],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    cache()->forget('orcha.unit-sewa');

    Livewire::actingAs(adminOrcha())
        ->test(OrchaSewaBaru::class)
        ->set('unitId', '5')
        ->set('tanggalMulai', '2027-03-10')
        ->set('jamMulai', '08:00')
        // Peringatannya memuat pesanan MANA, bukan cuma "bentrok": tanpa
        // kodenya admin tidak bisa memeriksa apa pun.
        ->assertSet('bentrok.jumlah', 1)
        ->assertSee('SK-0001')
        ->assertSee('sudah dipesan pada jam yang bertabrakan');
});

test('peringatan bentrok TIDAK menghalangi pesanannya disimpan', function () {
    /*
     | Yang dijaga di sini sama pentingnya dengan peringatannya sendiri.
     |
     | Armada di katalog bukan unit milik sendiri melainkan CONTOH: pesanan
     | kedua pada unit yang sama memang sah — ia cuma perlu dicarikan dari
     | vendor lain. Penjaga yang cuma memeriksa "ada peringatan" akan tetap
     | hijau seandainya seseorang mengubahnya jadi penghalang, dan yang hilang
     | adalah pesanan yang sebenarnya bisa dilayani.
     */
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*/kendaraan*' => Http::response(['data' => [[
            'id' => 5, 'nama' => 'Avanza', 'jenis' => 'mobil',
            'transmisi_tersedia' => ['Manual'], 'lepas_kunci' => true,
            'harga' => ['hari' => 350000],
        ]]]),
        '*/penyewaan/cek-bentrok*' => Http::response(['data' => [
            'bentrok' => true, 'jumlah' => 1, 'sampai' => '2027-03-12 08:00', 'pesanan' => [],
        ]]),
        '*/penyewaan' => Http::response([
            'data' => ['id' => 77, 'kode' => 'SK-0002', 'nama' => 'Bu Sari', 'nama_kendaraan' => 'Avanza'],
            'peringatan' => [
                'jenis' => 'bentrok_unit',
                'pesan' => 'Avanza sudah dipesan 1 pesanan lain pada jam yang bertabrakan.',
            ],
        ], 201),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    cache()->forget('orcha.unit-sewa');

    Livewire::actingAs(adminOrcha())
        ->test(OrchaSewaBaru::class)
        ->set('unitId', '5')
        ->set('transmisi', 'Manual')
        ->set('tanggalMulai', '2027-03-10')
        ->set('jamMulai', '08:00')
        ->set('lokasiAntar', 'Bandara YIA')
        // Bawaannya bersopir, dan sejak itu tujuan ikut wajib — tanpa ini
        // ujinya merah karena validasi, bukan karena peringatannya menghalang.
        ->set('tujuan', 'Borobudur')
        ->set('nama', 'Bu Sari')
        ->set('whatsapp', '081234567890')
        ->call('simpan')
        ->assertHasNoErrors()
        // Tersimpan — ini yang menahan peringatan berubah jadi penghalang.
        ->assertSet('hasil.kode', 'SK-0002')
        // Dan peringatannya ikut terbawa ke kartu hasil: admin bisa saja
        // menekan Simpan tanpa pernah melihat pita di borang.
        ->assertSet('peringatan.jenis', 'bentrok_unit')
        ->assertSee('perlu dicarikan ke vendor lain');
});

test('Orcha tidak terjangkau berarti TIDAK ada peringatan, bukan peringatan palsu', function () {
    // Peringatan yang muncul karena jaringan putus akan diabaikan sesudah dua
    // kali — termasuk pada hari ia benar.
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*/kendaraan*' => Http::response(['data' => [[
            'id' => 5, 'nama' => 'Avanza', 'jenis' => 'mobil',
            'transmisi_tersedia' => ['Manual'], 'lepas_kunci' => true,
            'harga' => ['hari' => 350000],
        ]]]),
        '*/penyewaan/cek-bentrok*' => Http::response([], 500),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    cache()->forget('orcha.unit-sewa');

    Livewire::actingAs(adminOrcha())
        ->test(OrchaSewaBaru::class)
        ->set('unitId', '5')
        ->set('tanggalMulai', '2027-03-10')
        ->set('jamMulai', '08:00')
        ->assertSet('bentrok', [])
        ->assertDontSee('sudah dipesan pada jam yang bertabrakan');
});

test('empat penentu jadwal mengabari server, kalau tidak peringatannya mati', function () {
    /*
     | Cacat yang mudah lolos: metode updatedTanggalMulai() dan kawan-kawan
     | ADA dan benar, tetapi medannya terikat wire:model polos — yang tidak
     | mengirim apa pun ke server sampai ada permintaan lain lewat. Hasilnya
     | peringatan yang cuma ada di kode: hijau di uji yang memanggil set()
     | langsung, mati di peramban.
     */
    $sumber = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/sewa-baru.blade.php')
    );

    foreach (['satuan', 'durasi', 'tanggalMulai', 'jamMulai'] as $medan) {
        expect($sumber)->toMatch('/wire:model\.(live|blur)="'.$medan.'"/');
    }
});

test('?bayar=1 membuka borangnya sekalian, sudah terisi', function () {
    /*
     | Lembar serah terima menaut ke sini. DP sewa hampir selalu ditransfer
     | di hari unitnya diserahkan; tanpa penanda ini admin harus membuka
     | detail, menggulir ke tagihan, lalu menekan satu tombol lagi.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji([
            'tagihan' => ['total' => 500000, 'sudah' => 0, 'sisa' => 500000, 'dp' => 150000,
                'lunas' => false, 'jenis_disarankan' => 'dp'],
        ])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    // Jalannya ADA di lembar serah terima — penanda tanpa pemanggil percuma.
    $lembar = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/serah-terima.blade.php')
    );

    expect($lembar)->toContain("penyewaan.detail', \$serahTerimaUntuk) }}?bayar=1")
        ->and($lembar)->toContain('Catat uang masuk');

    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5?bayar=1')->assertOk()->getContent();

    // Borangnya memang tergambar terbuka, bukan cuma propertinya yang benar.
    expect($isi)->toContain('wire:click="catatBayar"');

    Livewire::actingAs(adminPeserta())
        ->withQueryParams(['bayar' => '1'])
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->assertSet('borangBayar', true)
        ->assertSet('bayar.jenis', 'dp')
        ->assertSet('bayar.nominal', '150.000');
});

test('borang bayar sewa TIDAK terbuka sendiri lagi sesudah ditutup', function () {
    /*
     | Permintaannya milik permintaan HTTP pertama, sekali pakai. Disimpan
     | sebagai properti Livewire ia bertahan, dan borangnya terbuka sendiri
     | lagi tiap kali admin menekan Batal — layar yang menolak ditutup.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->withQueryParams(['bayar' => '1'])
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->assertSet('borangBayar', true)
        ->call('tutupFormulirBayar')
        ->assertSet('borangBayar', false);
});

test('jenis pembayaran yang terisi memang TERTANDAI di kotak pilihnya', function () {
    /*
     | <select> + wire:model tidak menandai apa pun sendiri: tanpa @selected
     | seluruh <option> dirender polos dan peramban menampilkan pilihan
     | PERTAMA. Borang yang terisi "pelunasan" akan terbaca "DP", dan yang
     | terkirim adalah apa yang terbaca. Ketahuan oleh penjaga sapuan
     | SelectCariOrchaTest, bukan oleh mata.
     */
    $iris = sdIris(sdSumberBorangBayar(), '<select wire:model="bayar.jenis"', '</select>');

    expect($iris)->toContain('@selected(');
});

test('borang bayar yang terisi memang TERGAMBAR terisi, bukan cuma di propertinya', function () {
    /*
     | Livewire TIDAK menuliskan nilai awal sebuah medan: <input wire:model>
     | dirender tanpa atribut value, jadi borang yang propertinya sudah terisi
     | tergambar KOSONG. Admin mengetik ulang angka yang sudah benar — atau,
     | lebih buruk, mengira belum ada yang terbaca dan mencarinya lagi.
     |
     | Penjaga yang pertama ditulis memeriksa PROPERTINYA, dan properti itu
     | memang sudah terisi sejak awal: ia hijau sementara layarnya kosong.
     | Cacatnya ketahuan dari potret. Yang ini memeriksa HTML-nya.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji([
            'nama' => 'Budi Santoso',
            'tagihan' => ['total' => 500000, 'sudah' => 150000, 'sisa' => 350000, 'dp' => 150000,
                'lunas' => false, 'jenis_disarankan' => 'pelunasan'],
        ])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5?bayar=1')->assertOk()->getContent();

    expect($isi)
        ->toContain('value="350.000"')
        ->toContain('value="Budi Santoso"')
        ->toContain('value="'.now()->toDateString().'"');
});

test('jalur unggah bukti transfer punya medannya di layar, bukan cuma di komponen', function () {
    /*
     | Komponennya sudah menerima berkasnya — divalidasi, dikirim lewat
     | unggah() — tetapi blade-nya tidak pernah menggambar medannya. Jalur
     | yang tidak bisa dicapai siapa pun, dan kalimat di kaki borang
     | menyebutnya seolah ada. Ketahuan dari potret, bukan dari uji: setiap
     | uji sisi PHP memanggil propertinya langsung.
     */
    $iris = sdIris(sdSumberBorangBayar(), '<div class="sw-bayar-borang">', '<div class="sw-kaki-aksi">');

    /*
     | Medannya kini digambar partial bersama orcha/partials/unggah-bukti —
     | satu berkas untuk borang sewa DAN borang pendaftaran, sejak kotak
     | unggahnya punya rupa sendiri (25 Des 2026). Jadi yang diperiksa dua
     | hal: borang ini benar-benar menyertakannya, dan partial itu benar-benar
     | menggambar isian berkas yang terikat ke propertinya.
     |
     | Dua-duanya perlu: @include ke partial yang tidak menggambar apa-apa
     | sama saja dengan medan yang tidak pernah ada, dan itu persis cacat yang
     | melahirkan uji ini.
     */
    expect($iris)
        ->toContain('livewire.pages.admin.orcha.partials.unggah-bukti')
        ->toContain("'medan' => 'buktiBayar'")
        // Opsional, dan dikatakan: diwajibkan, yang terjadi bukan admin
        // mengejar gambarnya melainkan pembayarannya tidak dicatat.
        ->toContain('(opsional)')
        ->not->toContain('required');

    $unggah = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/partials/unggah-bukti.blade.php'
    ));

    expect($unggah)
        ->toContain('type="file"')
        ->toContain('wire:model="{{ $medan }}"')
        ->not->toContain('required');
});

test('riwayat pembayaran tidak menimpa isian borangnya', function () {
    /*
     | Blade meninggalkan variabel perulangannya TETAP TERISI sesudah loop
     | selesai. Daftar pembayaran yang masuk dulu memakai `as $bayar` — nama
     | yang sama dengan properti borang di bawahnya — sehingga medan
     | "Nominal diterima" tergambar berisi pembayaran TERAKHIR, bukan angka
     | yang disarankan.
     |
     | Yang membuatnya sulit terlihat: hanya terjadi pada pesanan yang SUDAH
     | pernah dibayar. Pesanan baru — yang dipakai semua potret dan hampir
     | semua uji — tetap tergambar benar.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji([
            'nama' => 'Budi Santoso',
            'tagihan' => ['total' => 500000, 'sudah' => 150000, 'sisa' => 350000, 'dp' => 150000,
                'lunas' => false, 'jenis_disarankan' => 'pelunasan'],
            'pembayaran_diterima' => [
                ['jenis' => 'dp', 'label' => 'DP', 'nominal' => 150000, 'berkas' => 1],
            ],
        ])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5?bayar=1')->assertOk()->getContent();

    expect($isi)
        // Yang disarankan: sisanya.
        ->toContain('value="350.000"')
        // Bukan nominal pembayaran yang sudah masuk.
        ->not->toContain('value="150000"')
        // Dan barisnya memang tergambar, kalau tidak uji ini lolos hampa.
        ->toContain('&minus; Rp 150.000');
});

test('Detail Sewa dibagi jadi tab, dan tiap bagian punya tabnya', function () {
    /*
     | Halaman ini 4242px tinggi di 390px. Admin yang mencari satu angka
     | melewati enam kartu yang tidak ia perlukan — dan untuk orang yang
     | tidak setiap hari memakai aplikasi, halaman sepanjang itu terbaca
     | sebagai "banyak sekali yang harus saya mengerti".
     |
     | Bentuknya MENYALIN layar Pendaftaran Trip. Dua layar sejenis dengan tab
     | yang berbeda rupa membuat admin mengira keduanya bekerja berbeda.
     */
    $sumber = sdSumber();

    // Satu akar Alpine, dengan tab yang terbuka lebih dulu disebutkan.
    expect($sumber)->toContain('x-data="{ tab: \'uang\' }"');

    // Tiap bagian masuk salah satu tab — tidak ada yang tertinggal di luar.
    $bagian = preg_match_all('/<div class="dsb-rak dsb-bagian"([^>]*)>/', $sumber, $cocok);

    expect($bagian)->toBeGreaterThan(5);

    $tanpaTab = array_values(array_filter(
        $cocok[1],
        fn ($atribut) => ! str_contains($atribut, 'x-show="tab ===')
    ));

    // Tepat SATU yang tanpa tab: ubin angka, yang memang duduk di atas
    // bilahnya dan berlaku untuk ketiga tab.
    expect($tanpaTab)->toHaveCount(1);

    // x-cloak di tiap panel. Tanpa itu SELURUH tab tergambar sekejap sebelum
    // Alpine menyalakan x-show: halaman berkedip panjang lalu memendek.
    $berTab = array_values(array_filter(
        $cocok[1],
        fn ($atribut) => str_contains($atribut, 'x-show="tab ===')
    ));

    foreach ($berTab as $atribut) {
        expect($atribut)->toContain('x-cloak');
    }

    // Tiap tab di BILAHNYA punya isi, dan tiap panel punya tombolnya: tab
    // kosong, dan panel yang tak bisa dibuka, dua-duanya lebih buruk
    // daripada tidak ada tab sama sekali.
    preg_match('/\$tabSewa = \[(.*?)\];/s', $sumber, $daftar);

    expect($daftar)->not->toBeEmpty();

    preg_match_all("/\['([a-z]+)',/", $daftar[1], $kunci);

    expect($kunci[1])->toBe(['uang', 'unit', 'penyewa']);

    foreach ($kunci[1] as $tab) {
        expect(substr_count($sumber, 'x-show="tab === \''.$tab.'\'"'))->toBeGreaterThan(0);
    }

    // Tombolnya memang memindahkan tabnya.
    expect($sumber)->toContain('x-on:click="tab = \'{{ $satu[0] }}\'"');
});

test('uangnya berkumpul di tab Uang, bukan terkubur di bawah Serah Terima', function () {
    /*
     | Rincian tagihan dulu dirender DI DALAM kartu "Serah Terima" — kartu
     | yang namanya tidak menyebut uang sama sekali. Dibagi jadi tab tanpa
     | dipindahkan, tagihannya akan muncul di tab "Unit", dan admin yang
     | datang untuk menagih membuka tab yang salah.
     */
    $sumber = sdSumber();

    $kartuUang = sdIris(
        $sumber,
        '<h2 class="dsb-kartu-judul">Tagihan &amp; Pembayaran</h2>',
        '<div class="dsb-rak dsb-bagian"'
    );

    expect($kartuUang)
        ->toContain('Total tagihan')
        ->toContain('wire:click="bukaFormulirBayar"');

    // Dan bagiannya memang bertab 'uang'.
    $pembuka = substr($sumber, 0, strpos($sumber, '<h2 class="dsb-kartu-judul">Tagihan &amp; Pembayaran</h2>'));
    $rakTerakhir = strrpos($pembuka, '<div class="dsb-rak dsb-bagian"');

    expect(substr($pembuka, $rakTerakhir, 80))->toContain("x-show=\"tab === 'uang'\"");

    // Kartu Serah Terima TIDAK lagi memuatnya.
    $kartuSerah = sdIris(
        $sumber,
        '<h2 class="dsb-kartu-judul">Serah Terima</h2>',
        '<div class="dsb-rak dsb-bagian"'
    );

    expect($kartuSerah)->not->toContain('Total tagihan');
});

test('nama tab panjang baru dipakai saat kolomnya memang memuatnya', function () {
    /*
     | Terukur, bukan disalin dari layar Trip: nama terpanjang di bilah ini
     | ("Unit & Serah Terima") butuh 182px, sementara kolomnya 159px di layar
     | 576 dan 180px di 640 — meluber di keduanya. Di 768 kolomnya 222px.
     |
     | Yang membuatnya sulit terlihat: .sw-tab memakai white-space: nowrap
     | dan overflow: hidden, jadi hurufnya hilang TANPA tombolnya berubah
     | tinggi atau halamannya melebar. Ketujuh angka periksa-rapi melaporkan
     | nol; yang menangkapnya probe scrollWidth > clientWidth.
     */
    $sumber = sdSumber();

    /*
     | Diiris dari MARKUP-nya, bukan dari seluruh berkas. Nama kelas apa pun
     | muncul lebih dulu di dalam <style>, jadi penjaga yang mencari
     | 'sw-tab-pendek' di seluruh sumber tetap hijau walau spannya dicabut
     | dari tombolnya — terbukti: mutasi yang membuangnya lolos.
     */
    $bilah = sdIris($sumber, '<div class="sw-tab-deret"', '</div>');

    expect($bilah)
        ->toContain('<span class="sw-tab-panjang">')
        ->toContain('<span class="sw-tab-pendek">');

    // Bentuk pendeknya berlaku sampai 767.98px — ambang Trip (575.98) TIDAK
    // cukup untuk nama di layar ini.
    expect($sumber)->toMatch('/@media \(max-width: 767\.98px\) \{\s*\.sw-detail \.sw-tab \{/');

    preg_match_all('/@media \(max-width: 767\.98px\) \{.*?\n        \}/s', $sumber, $blok);

    $aturanTab = array_values(array_filter(
        $blok[0],
        fn ($satu) => str_contains($satu, '.sw-tab')
    ));

    expect($aturanTab)->toHaveCount(1);

    expect($aturanTab[0])
        ->toContain('.sw-detail .sw-tab-panjang { display: none; }')
        ->toContain('.sw-detail .sw-tab-pendek { display: inline; }');
});

test('seluruh layar sewa memakai satu bahasa rupa, bukan tiga', function () {
    /*
     | Daftar → Catat Sewa → Detail → Serah Terima adalah SATU pekerjaan, dan
     | sebelum ini tiga rupa: kartu Bootstrap polos di Catat Sewa, isian 38px
     | di sebelah isian 40px, dan tombol yang bentuknya berubah tiap halaman.
     | Admin awam membaca perbedaan rupa sebagai perbedaan fungsi.
     |
     | Yang dilarang di sini bukan Bootstrap seluruhnya — grid .row/.col masih
     | dipakai di semua layar dsb — melainkan medan, label, kartu, dan tombol
     | yang punya padanan dsb-*.
     */
    $layar = [
        'penyewaan/sewa-baru.blade.php',
        'penyewaan/serah-terima.blade.php',
        'penyewaan/detail.blade.php',
    ];

    $nakal = [];

    foreach ($layar as $berkas) {
        $isi = file_get_contents(resource_path('views/livewire/pages/admin/orcha/'.$berkas));

        // Komentar dibuang: beberapa menyebut bentuk lamanya sebagai sejarah.
        $isi = preg_replace('/\{\{--.*?--\}\}/s', '', $isi);

        foreach (['form-control', 'form-select', 'form-label', 'form-text'] as $kelas) {
            if (str_contains($isi, 'class="'.$kelas) || str_contains($isi, ' '.$kelas.'"')) {
                $nakal[] = $berkas.' → '.$kelas;
            }
        }

        if (preg_match('/class="[^"]*\bbtn btn-/', $isi)) {
            $nakal[] = $berkas.' → btn btn-*';
        }

        if (preg_match('/class="card border-0/', $isi)) {
            $nakal[] = $berkas.' → kartu Bootstrap';
        }

        /*
         | .dsb-label sudah menetapkan ukuran (.8rem) dan bobot (700).
         | .small / .fw-semibold Bootstrap di sebelahnya menimpanya dengan
         | angka yang berbeda tipis, dan labelnya berhenti sama dengan label
         | di layar sebelahnya — persis perbedaan yang sedang dihilangkan.
         */
        if (preg_match('/class="dsb-label (?:small|fw-)/', $isi)) {
            $nakal[] = $berkas.' → dsb-label ditimpa utilitas Bootstrap';
        }
    }

    expect($nakal)->toBe([]);

    // Dan dsb-nya memang dipakai, bukan cuma Bootstrap yang dibuang.
    $baru = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/sewa-baru.blade.php')
    );

    expect($baru)
        ->toContain("@include('livewire.pages.admin.partials.dasbor-gaya')")
        ->toContain('class="dsb sw-baru"')
        ->toContain('class="dsb-kartu k-7"')
        ->toContain('class="dsb-tombol is-utama"')
        ->and(substr_count($baru, 'class="dsb-isian"'))->toBeGreaterThan(9)
        ->and(substr_count($baru, 'class="dsb-label"'))->toBeGreaterThan(9);
});

test('medan Catat Sewa tergambar terisi sesudah Livewire memulihkan isiannya', function () {
    /*
     | Sama seperti borang bayar di Detail Sewa: Livewire TIDAK menuliskan
     | nilai awal sebuah medan. Di layar ini akibatnya lebih jauh — admin
     | yang borangnya ditolak validasi melihat seluruh isian kosong kembali
     | dan mengetik ulang sepuluh medan, atau menyerah dan mencatat sewanya
     | di kertas.
     */
    $sumber = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/sewa-baru.blade.php')
    );

    foreach (['nama', 'whatsapp', 'email', 'lokasiAntar', 'durasi', 'tanggalMulai', 'jamMulai'] as $medan) {
        expect($sumber)->toMatch('/wire:model(?:\.[a-z]+)?="'.$medan.'"[^>]*value="\{\{ \$'.$medan.' \}\}"/s');
    }

    // Kotak berbaris banyak memakai ISINYA, bukan atribut value.
    expect($sumber)->toContain('wire:model="catatan">{{ $catatan }}</textarea>');

    // Kotak centang punya @checked; tanpa itu ia selalu tergambar kosong.
    expect($sumber)->toContain('@checked($luarKota)');
});

/*
 |--------------------------------------------------------------------------
 | Pembatalan beralasan
 |--------------------------------------------------------------------------
 */

test('memilih Batal membuka borang alasan, BUKAN langsung membatalkan', function () {
    /*
     | Status batal yang terpasang tanpa satu kata pun membuat pertanyaan
     | tiga bulan kemudian tidak bisa dijawab — dan yang dicari saat itu
     | bukan satu pesanan melainkan POLANYA: vendor yang sering membatalkan
     | karena unitnya ternyata tidak ada.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('ubahStatus', 'batal')
        ->assertSet('borangBatal', true);

    // Dan TIDAK ada satu pun kiriman status ke Orcha.
    Http::assertNotSent(function ($r) {
        return $r->method() === 'PATCH' && str_contains($r->url(), '/status');
    });
});

test('status LAIN tetap langsung terkirim, tanpa borang apa pun', function () {
    /*
     | Dialognya hanya untuk yang merusak. Memaksanya pada tiap perpindahan
     | status membuat pekerjaan sehari-hari — memajukan pesanan ke
     | "berjalan" — berubah jadi dua tekanan dan satu bacaan.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('ubahStatus', 'berjalan')
        ->assertSet('borangBatal', false);

    Http::assertSent(fn ($r) => $r->method() === 'PATCH'
        && str_contains($r->url(), '/penyewaan/5/status')
        && $r['status'] === 'berjalan');
});

test('membatalkan tanpa alasan ditahan di lemon, bukan dilempar ke Orcha', function () {
    /*
     | Diperiksa di sini juga: pesan galat yang datang dari API tiba sebagai
     | toast merah yang tidak menunjuk medan mana yang kosong, dan admin
     | membaca "422" sebagai aplikasi rusak.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('ubahStatus', 'batal')
        ->call('batalkan')
        ->assertHasErrors(['batal.alasan' => 'required'])
        // Borangnya TETAP terbuka: ditutup, admin kehilangan apa yang sudah
        // diketiknya dan tidak pernah membaca kenapa ia ditolak.
        ->assertSet('borangBatal', true);

    Http::assertNotSent(function ($r) {
        return $r->method() === 'PATCH' && str_contains($r->url(), '/status');
    });
});

test('alasan dan keterangannya ikut terkirim, dan borangnya menutup', function () {
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('ubahStatus', 'batal')
        ->set('batal.alasan', 'unit_tidak_ada')
        ->set('batal.catatan', 'Vendor bilang Avanza-nya sedang dipakai.')
        ->call('batalkan')
        ->assertHasNoErrors()
        ->assertSet('borangBatal', false);

    Http::assertSent(fn ($r) => $r->method() === 'PATCH'
        && str_contains($r->url(), '/penyewaan/5/status')
        && $r['status'] === 'batal'
        && $r['alasan_pembatalan'] === 'unit_tidak_ada'
        && $r['catatan_pembatalan'] === 'Vendor bilang Avanza-nya sedang dipakai.');
});

test('keterangan kosong dikirim sebagai null, bukan sebagai string kosong', function () {
    /*
     | String kosong tersimpan sebagai keterangan yang ADA tapi hampa, dan di
     | layar nanti ia tergambar sebagai baris keterangan yang kosong — beda
     | dari "tidak ada keterangan", yang tidak menggambar apa pun.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('ubahStatus', 'batal')
        ->set('batal.alasan', 'penyewa_batal')
        ->call('batalkan');

    Http::assertSent(fn ($r) => $r->method() === 'PATCH'
        && str_contains($r->url(), '/status')
        && $r['catatan_pembatalan'] === null);
});

test('daftar alasannya daftar SEWA, bukan daftar perjalanan', function () {
    /*
     | Daftar perjalanan bercerita tentang pesertanya: kesehatan, cuaca,
     | urusan keluarga. Pembatalan sewa paling sering bukan soal penyewanya
     | melainkan soal unitnya — dipaksa memakai daftar itu, admin memilih
     | "Lainnya" untuk sebab yang paling sering terjadi, dan kolomnya
     | berhenti bisa dijumlahkan.
     */
    // Komponennya, bukan blade-nya: daftarnya dipilih di PHP.
    $komponen = file_get_contents(
        app_path('Livewire/Pages/Admin/Orcha/Penyewaan/OrchaPenyewaanDetail.php')
    );

    expect($komponen)->toContain("\$this->rujukan('alasan_pembatalan_sewa')")
        ->not->toContain("\$this->rujukan('alasan_pembatalan')");

    // Dan kotak pilihnya memang memakai daftar itu, bukan daftar lain.
    expect(sdSumber())->toContain('$pilihanAlasanBatal as $kunci => $label');
});

test('pesanan yang sudah batal menyebut sebabnya di halamannya', function () {
    /*
     | Tanpa ini, alasan yang susah payah diminta saat membatalkan tidak
     | pernah terbaca lagi — dan admin berikutnya menelepon vendor untuk
     | menanyakan hal yang sudah tercatat.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji([
            'status' => 'batal', 'status_label' => 'Batal',
            'alasan_pembatalan' => 'unit_tidak_ada',
            'alasan_pembatalan_label' => 'Unit tidak tersedia',
            'catatan_pembatalan' => 'Vendor bilang Avanza-nya sedang dipakai.',
            'dibatalkan_pada' => '2026-09-02T10:00:00+07:00',
        ])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5')->assertOk()->getContent();

    expect($isi)
        // Labelnya dari server, bukan diterjemahkan ulang di lemon.
        ->toContain('Dibatalkan — Unit tidak tersedia')
        ->toContain('Vendor bilang Avanza-nya sedang dipakai.')
        ->toContain('2 September 2026');
});

test('pesanan yang BELUM batal tidak menggambar pita pembatalan', function () {
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji([
            // Sisa jejak dari pembatalan yang dicabut: kalau pitanya cuma
            // melihat alasannya, pesanan yang kembali berjalan tergambar
            // seolah batal.
            'alasan_pembatalan_label' => 'Unit tidak tersedia',
        ])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5')->assertOk()->getContent();

    expect($isi)->not->toContain('Dibatalkan — Unit tidak tersedia');
});

/*
 |--------------------------------------------------------------------------
 | Rekap pembatalan
 |--------------------------------------------------------------------------
 */

test('rekap pembatalan menjumlahkan alasannya, bukan menyebut satu-satu', function () {
    /*
     | Alasan yang diminta satu per satu saat membatalkan hanya berguna
     | kalau bisa DIJUMLAHKAN. Satu pesanan yang batal karena unitnya
     | tidak ada terlihat sebagai kesialan; dua belas yang batal karena
     | hal yang sama adalah keputusan yang menunggu diambil.
     */
    Http::fake([
        '*/penyewaan/rekap-pembatalan*' => Http::response(['data' => [
            'dari' => '2026-09-22', 'sampai' => '2026-12-21',
            'jumlah_batal' => 12, 'jumlah_pesanan' => 80,
            'per_alasan' => [
                ['alasan' => 'unit_tidak_ada', 'label' => 'Unit tidak tersedia', 'jumlah' => 7],
                ['alasan' => 'penyewa_batal', 'label' => 'Penyewa membatalkan', 'jumlah' => 5],
            ],
            'per_vendor' => [['vendor_id' => 2, 'nama' => 'CV Rejeki Transport', 'jumlah' => 7]],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get(route('admin.orcha.penyewaan.rekap-batal'))->assertOk()->getContent();

    expect($isi)
        ->toContain('Unit tidak tersedia')
        ->toContain('CV Rejeki Transport')
        // Pembaginya ikut: 12 pembatalan dari 1.000 pesanan sehat, dari 60
        // pesanan gawat. Angka batal sendirian tidak bisa dibaca.
        ->toContain('80')
        ->toContain('15%');
});

test('rentang tanpa satu pesanan pun tidak membagi dengan nol', function () {
    /*
     | Warung baru, atau rentang yang kelewat sempit: 0 dari 0. Pembagian
     | itu melempar DivisionByZeroError dan layarnya putih — persis saat
     | admin sedang mencari tahu kenapa datanya kosong.
     */
    Http::fake([
        '*/penyewaan/rekap-pembatalan*' => Http::response(['data' => [
            'dari' => '2026-12-01', 'sampai' => '2026-12-21',
            'jumlah_batal' => 0, 'jumlah_pesanan' => 0,
            'per_alasan' => [], 'per_vendor' => [],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get(route('admin.orcha.penyewaan.rekap-batal'))->assertOk()->getContent();

    expect($isi)
        ->toContain('belum ada pesanan untuk dibandingkan')
        ->toContain('Tidak ada pembatalan di rentang ini');
});

test('rekapnya punya tautan dari daftar penyewaan, bukan URL hafalan', function () {
    /*
     | Laporan yang tidak punya tautan dari layar yang dipakai sehari-hari
     | tidak pernah dibuka — dan alasan yang susah payah diminta saat
     | membatalkan berhenti jadi angka yang dibaca siapa pun.
     */
    $sumber = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/index.blade.php')
    );

    expect($sumber)->toContain("route('admin.orcha.penyewaan.rekap-batal')");
});

test('rute rekap didaftarkan SEBELUM /penyewaan/{penyewaan}', function () {
    /*
     | Kalau tidak, "rekap-batal" tertangkap sebagai nomor penyewaan dan
     | halamannya tidak pernah terbuka — cacat yang sudah pernah terjadi
     | pada rute /penyewaan/baru.
     */
    $rute = file_get_contents(base_path('routes/web.php'));

    $rekap = strpos($rute, "'admin.orcha.penyewaan.rekap-batal'");
    $detail = strpos($rute, "'admin.orcha.penyewaan.detail'");

    expect($rekap)->not->toBeFalse()
        ->and($detail)->not->toBeFalse()
        ->and($rekap)->toBeLessThan($detail);

    // Dan memang terbuka, bukan cuma terdaftar lebih dulu.
    Http::fake(['*' => Http::response(['data' => [], 'meta' => []])]);

    $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/rekap-batal')
        ->assertOk()
        ->assertSee('Kenapa Sewa Batal');
});

test('tiap sel rekap membawa judul kolomnya untuk bentuk ponsel', function () {
    /*
     | Di ≤767,98px .dsb-tabel berhenti jadi tabel: kepala kolomnya
     | disembunyikan dan tiap baris jadi kartu bertumpuk. Sel tanpa
     | data-judul kehilangan labelnya di situ — terbaca "Unit tidak
     | tersedia / 58% / 7", tiga angka tanpa satu pun keterangan.
     | Ketahuan dari PNG 390px, bukan dari ketujuh angkanya.
     */
    // Blok <style> dibuang: nama kelas selalu muncul di CSS lebih dulu,
    // dan penjaga yang berlabuh di sana lolos tanpa menyentuh markup.
    $markup = preg_replace(
        '/<style>.*?<\/style>/s',
        '',
        file_get_contents(
            resource_path('views/livewire/pages/admin/orcha/penyewaan/rekap-batal.blade.php')
        )
    );

    // Setiap <td> isi — bukan <td colspan> keadaan kosong — berjudul.
    preg_match_all('/<td(?![^>]*colspan)[^>]*>/', $markup, $sel);

    expect($sel[0])->not->toBeEmpty()->toHaveCount(5);

    foreach ($sel[0] as $satu) {
        expect($satu)->toContain('data-judul=');
    }
});

test('tabel rekap tidak dipaksa 720px di dalam kartu yang lebih sempit', function () {
    /*
     | .dsb-tabel memaksa min-width: 720px — ukuran untuk tabel daftar
     | berkolom banyak. Dua tabel di layar ini duduk di kartu ±560px dan
     | ±390px, jadi kolom jumlahnya terdorong ke luar pandangan. Tergulir
     | di DALAM .table-responsive, jadi `gulirMendatar` tetap melapor
     | "tidak" dan ketujuh angka tetap nol — kolom yang hilang hanya
     | ketahuan dari PNG-nya.
     */
    $sumber = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/rekap-batal.blade.php')
    );

    expect($sumber)->toMatch('/\.rb-rekap\s+\.dsb-tabel\s*\{[^}]*min-width:\s*0/');
});

/*
 |--------------------------------------------------------------------------
 | Ubah pesanan
 |--------------------------------------------------------------------------
 */

test('borang ubah terbuka SUDAH TERISI keadaan yang sekarang', function () {
    /*
     | Borang ubah yang terbuka kosong bukan borang ubah — admin harus
     | mengetik ulang seluruh pesanan untuk menggeser satu tanggal, dan
     | yang tidak ia ketik ulang akan terhapus.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji([
            'nama' => 'Budi Santoso', 'whatsapp' => '081234567890',
            'tanggal_mulai' => '2027-03-10T00:00:00+07:00', 'jam_mulai' => '08:00',
            'durasi' => 2, 'satuan' => 'hari', 'lokasi_antar' => 'Bandara YIA',
            'catatan_internal' => 'Pernah telat 2 hari.',
        ])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('bukaFormulirUbah')
        ->assertSet('borangUbah', true)
        ->assertSet('ubah.nama', 'Budi Santoso')
        ->assertSet('ubah.whatsapp', '081234567890')
        // Hanya bagian tanggalnya: <input type="date"> menolak bentuk ISO
        // lengkap dan tergambar KOSONG, tanpa satu pun pesan.
        ->assertSet('ubah.tanggal_mulai', '2027-03-10')
        ->assertSet('ubah.catatan_internal', 'Pernah telat 2 hari.');
});

test('isian borang ubah memang TERGAMBAR terisi, bukan cuma di propertinya', function () {
    /*
     | Livewire TIDAK menuliskan nilai awal sebuah medan: <input wire:model>
     | dirender tanpa atribut value, jadi properti yang sudah benar tetap
     | tergambar sebagai kotak kosong. Cacat ini sudah dua kali menggigit
     | di layar ini, dan dua kali ketahuan dari PNG — bukan dari penjaga
     | yang memeriksa propertinya.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji([
            'nama' => 'Budi Santoso', 'whatsapp' => '081234567890',
            'tanggal_mulai' => '2027-03-10T00:00:00+07:00', 'lokasi_antar' => 'Bandara YIA',
        ])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('bukaFormulirUbah')
        ->html();

    expect($html)
        ->toContain('value="Budi Santoso"')
        ->toContain('value="081234567890"')
        ->toContain('value="2027-03-10"')
        ->toContain('value="Bandara YIA"');
});

test('perubahannya terkirim ke Orcha dan borangnya menutup', function () {
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('bukaFormulirUbah')
        ->set('ubah.tanggal_mulai', '2027-04-01')
        ->set('ubah.durasi', '4')
        ->call('simpanUbah')
        ->assertHasNoErrors()
        ->assertSet('borangUbah', false);

    Http::assertSent(fn ($r) => $r->method() === 'PATCH'
        && str_ends_with(parse_url($r->url(), PHP_URL_PATH) ?? '', '/penyewaan/5')
        && $r['tanggal_mulai'] === '2027-04-01'
        && $r['durasi'] === 4);
});

test('isian yang salah ditahan di lemon, tidak dilempar ke Orcha', function () {
    /*
     | Pesan galat yang datang dari API tiba sebagai toast merah yang tidak
     | menunjuk medan mana yang salah, dan toast menutup sendiri sebelum
     | sempat dibaca.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('bukaFormulirUbah')
        ->set('ubah.nama', '')
        ->set('ubah.durasi', '99')
        ->call('simpanUbah')
        ->assertHasErrors(['ubah.nama', 'ubah.durasi'])
        // Borangnya TETAP terbuka: ditutup, admin kehilangan apa yang sudah
        // diketiknya dan tidak pernah membaca kenapa ia ditolak.
        ->assertSet('borangUbah', true);

    Http::assertNotSent(fn ($r) => $r->method() === 'PATCH'
        && str_ends_with(parse_url($r->url(), PHP_URL_PATH) ?? '', '/penyewaan/5'));
});

test('penolakan Orcha membiarkan borangnya terbuka, tidak membuang isiannya', function () {
    Http::fake([
        /*
         | Dipilah menurut METODE, bukan lewat Http::sequence().
         |
         | Sequence sudah dicoba dan salah: tiap render memanggil GET pada
         | jalur yang sama, jadi balasan 422 yang diantrikan untuk PATCH
         | termakan oleh GET berikutnya. Halamannya lalu memuat
         | ['message' => ...] sebagai data pesanan, dan yang muncul
         | "Undefined array key" — galat yang menunjuk tempat yang sama
         | sekali lain dari sebabnya.
         */
        '*/penyewaan/5*' => function ($permintaan) {
            return $permintaan->method() === 'PATCH'
                ? Http::response(['message' => 'Transmisi Matic tidak tersedia untuk unit ini.'], 422)
                : Http::response(['data' => sewaUji()]);
        },
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('bukaFormulirUbah')
        ->set('ubah.nama', 'Budi Diubah')
        ->call('simpanUbah')
        ->assertSet('borangUbah', true)
        ->assertSet('ubah.nama', 'Budi Diubah');
});

test('peringatan sesudah tersimpan tergambar di halaman, bukan lewat toast', function () {
    /*
     | Modal yang jadi usang adalah angka yang salah di laporan Keuntungan
     | Sewa. Kalimat sepanjang itu tidak akan terbaca sampai habis dalam
     | popup yang menutup sendiri.
     */
    Http::fake([
        // Dipilah menurut metode, dengan alasan yang sama seperti di
        // penjaga penolakan di atas.
        '*/penyewaan/5*' => function ($permintaan) {
            return $permintaan->method() === 'PATCH'
                ? Http::response(['data' => sewaUji(), 'peringatan' => [
                    ['jenis' => 'modal_usang', 'pesan' => 'Periksa lagi modalnya ke vendor.'],
                ]])
                : Http::response(['data' => sewaUji()]);
        },
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('bukaFormulirUbah')
        ->call('simpanUbah')
        ->assertSet('peringatanUbah.0.jenis', 'modal_usang')
        ->html();

    expect($html)->toContain('Periksa lagi modalnya ke vendor.');
});

test('tujuan hanya ditanyakan pada sewa BERSOPIR', function () {
    /*
     | Pada lepas kunci unitnya diserahkan dan penyewa pergi ke mana saja;
     | Orcha membuang tujuannya sendiri. Menampilkan medannya membuat admin
     | mengetik sesuatu yang kemudian lenyap tanpa penjelasan.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji(['dengan_sopir' => false])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $komponen = Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('bukaFormulirUbah');

    expect($komponen->html())->not->toContain('wire:model="ubah.tujuan"');

    expect($komponen->set('ubah.dengan_sopir', true)->html())
        ->toContain('wire:model="ubah.tujuan"');
});

test('?ubah=1 membuka borangnya sekalian, sudah terisi', function () {
    /*
     | Dipakai tombol "Ubah" di daftar: membetulkan satu tanggal adalah
     | koreksi yang paling sering, dan tanpa ini jalannya buka pesanannya,
     | cari tombolnya, baru mengetik.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji(['nama' => 'Budi Santoso'])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5?ubah=1')->assertOk()->getContent();

    expect($isi)->toContain('sw-bilah-pilih')->toContain('value="Budi Santoso"');
});

test('borang ubah TIDAK terbuka sendiri lagi sesudah ditutup', function () {
    /*
     | Permintaan sekali pakai milik permintaan HTTP pertama. Dijadikan
     | properti Livewire ia bertahan di snapshot, dan borangnya terbuka
     | sendiri lagi setiap kali admin menutupnya — persis cacat yang sudah
     | pernah terjadi pada ?bayar=1.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $this->get('/admin/orcha/penyewaan/5?ubah=1'); // meniru muat pertama

    Livewire::actingAs(adminPeserta())
        ->withQueryParams(['ubah' => '1'])
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->assertSet('borangUbah', true)
        ->call('tutupFormulirUbah')
        ->assertSet('borangUbah', false)
        // Render berikutnya tidak boleh membukanya lagi.
        ->call('$refresh')
        ->assertSet('borangUbah', false);
});

/*
 |--------------------------------------------------------------------------
 | Daftar penyewaan: keadaan uang, dan sel yang tidak boleh hampa
 |--------------------------------------------------------------------------
 */

test('daftar menyebut berapa SISA tagihannya, bukan cuma totalnya', function () {
    /*
     | Saringan "Baru bayar DP" sudah lama ada, tetapi barisnya sendiri
     | tidak pernah menyebut sisanya — jadi admin menyaring pesanan yang
     | baru DP lalu membuka satu per satu hanya untuk tahu kurang berapa.
     */
    Http::fake([
        '*/penyewaan*' => Http::response([
            'data' => [
                sewaUji(['id' => 1, 'kode' => 'SW-0001', 'nama' => 'Budi',
                    'tagihan' => ['sudah' => 200000, 'sisa' => 300000,
                        'sisa_teks' => 'Rp 300.000', 'lunas' => false]]),
                sewaUji(['id' => 2, 'kode' => 'SW-0002', 'nama' => 'Siti',
                    'tagihan' => ['sudah' => 500000, 'sisa' => 0,
                        'sisa_teks' => 'Rp 0', 'lunas' => true]]),
                sewaUji(['id' => 3, 'kode' => 'SW-0003', 'nama' => 'Hendra',
                    'tagihan' => ['sudah' => 0, 'sisa' => 500000,
                        'sisa_teks' => 'Rp 500.000', 'lunas' => false]]),
            ],
            'meta' => ['total' => 3, 'per_halaman' => 10, 'halaman' => 1, 'halaman_terakhir' => 1],
        ]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get(route('admin.orcha.penyewaan'))->assertOk()->getContent();

    expect($isi)
        ->toContain('Sisa Rp 300.000')
        ->toContain('Lunas')
        // Nol rupiah masuk BUKAN "sisa Rp 500.000 dari yang sudah dibayar",
        // melainkan belum dibayar sama sekali — kalimat yang berbeda.
        ->toContain('Belum dibayar');
});

test('pesanan BATAL tidak menyebut sisa tagihan apa pun', function () {
    /*
     | Tidak ada yang ditagih pada pesanan batal, dan "Sisa Rp 500.000" di
     | situ adalah tagihan yang tidak pernah ada — admin menelepon penyewa
     | untuk menagih uang yang memang bukan haknya.
     */
    Http::fake([
        '*/penyewaan*' => Http::response([
            'data' => [sewaUji([
                'id' => 4, 'kode' => 'SW-0004', 'nama' => 'Ibu Wayan',
                'status' => 'batal', 'status_label' => 'Batal',
                'tagihan' => ['sudah' => 0, 'sisa' => 500000,
                    'sisa_teks' => 'Rp 500.000', 'lunas' => false],
            ])],
            'meta' => ['total' => 1, 'per_halaman' => 10, 'halaman' => 1, 'halaman_terakhir' => 1],
        ]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get(route('admin.orcha.penyewaan'))->assertOk()->getContent();

    expect($isi)->not->toContain('Sisa Rp 500.000')
        ->not->toContain('Belum dibayar');
});

test('baris batal tetap menggambar penanda di kolom Aksi, bukan sel hampa', function () {
    /*
     | Keputusan tidak memberi tombol di situ betul — tidak ada unit yang
     | diserahterimakan pada pesanan batal. Yang salah selnya dibiarkan
     | HAMPA: terbaca sebagai data yang belum terisi, dan alat ukur
     | menandainya selKosong=1 di 390 maupun 1440.
     */
    $markup = preg_replace(
        '/<style>.*?<\/style>/s',
        '',
        file_get_contents(resource_path('views/livewire/pages/admin/orcha/penyewaan/index.blade.php'))
    );

    expect($markup)->toContain('sw-takada');
});

test('tiap baris punya jalan langsung ke borang ubahnya', function () {
    /*
     | Membetulkan satu tanggal adalah koreksi yang paling sering. Tanpa
     | tombol ini jalannya: buka pesanannya, gulir, cari tombolnya, baru
     | mengetik.
     */
    Http::fake([
        '*/penyewaan*' => Http::response([
            'data' => [sewaUji(['id' => 7, 'kode' => 'SW-0007'])],
            'meta' => ['total' => 1, 'per_halaman' => 10, 'halaman' => 1, 'halaman_terakhir' => 1],
        ]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get(route('admin.orcha.penyewaan'))->assertOk()->getContent();

    expect($isi)->toContain(route('admin.orcha.penyewaan.detail', 7).'?ubah=1');
});

test('seluruh layar sewa memakai satu bahasa rupa, Bootstrap tidak tersisa', function () {
    /*
     | Kotak pilih yang bentuknya beda sendiri di tengah tabel terbaca
     | sebagai kotak yang FUNGSINYA juga beda. Empat layar sewa lainnya
     | sudah seluruhnya dsb; daftar menyisakan satu .form-select-sm.
     */
    foreach (['index', 'detail', 'serah-terima', 'sewa-baru', 'rekap-batal'] as $layar) {
        $isi = file_get_contents(
            resource_path("views/livewire/pages/admin/orcha/penyewaan/{$layar}.blade.php")
        );

        expect($isi)->not->toMatch('/class="[^"]*(form-control|form-select|btn btn-)/');
    }
});

/*
 |--------------------------------------------------------------------------
 | Keadaan massal
 |--------------------------------------------------------------------------
 */

test('beberapa pesanan bisa dicentang lalu diubah keadaannya sekaligus', function () {
    /*
     | Di musim ramai dua puluh pesanan ditutup satu per satu, dan tiap
     | pesanan berarti membuka halamannya, memilih keadaannya, menunggu
     | balasannya.
     */
    Http::fake([
        '*/penyewaan*' => Http::response([
            'data' => [sewaUji(['id' => 1]), sewaUji(['id' => 2])],
            'meta' => ['total' => 2, 'per_halaman' => 10, 'halaman' => 1, 'halaman_terakhir' => 1],
        ]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanList::class)
        ->set('dipilih', ['1', '2'])
        ->set('keadaanMassal', 'selesai')
        ->call('ubahKeadaanMassal')
        // Centangnya dilepas sesudah tersimpan: centang yang bertahan
        // membuat tekanan berikutnya mengenai baris yang sama lagi.
        ->assertSet('dipilih', [])
        ->assertSet('keadaanMassal', '');

    Http::assertSent(fn ($r) => $r->method() === 'PATCH'
        && str_contains($r->url(), '/penyewaan/status-massal')
        && $r['id'] === [1, 2]
        && $r['status'] === 'selesai');
});

test('MEMBATALKAN tidak ditawarkan sebagai keadaan massal', function () {
    /*
     | Tiap pembatalan sewa wajib menyebut sebabnya, dan sebab yang
     | disalin dua puluh kali membuat rekap "Kenapa Sewa Batal"
     | menghitung satu kejadian sebagai dua puluh — lalu dipakai menilai
     | vendor.
     */
    Http::fake([
        '*/rujukan*' => Http::response(['data' => [
            'status_penyewaan' => ['baru' => 'Baru', 'selesai' => 'Selesai', 'batal' => 'Batal'],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $pilihan = Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanList::class)
        ->instance()
        ->pilihanKeadaanMassal();

    expect($pilihan)->toHaveKey('selesai')->not->toHaveKey('batal');
});

test('tanpa centang atau tanpa keadaan, tidak ada yang dikirim', function () {
    /*
     | Permintaan tanpa satu pun id hampir selalu berarti centangnya
     | hilang di jalan — dan diam-diam mengirimnya berarti admin mengira
     | perubahannya tersimpan.
     */
    Http::fake(['*' => Http::response(['data' => [], 'meta' => []])]);

    $komponen = Livewire::actingAs(adminPeserta())->test(OrchaPenyewaanList::class);

    $komponen->call('ubahKeadaanMassal');
    $komponen->set('dipilih', ['1'])->call('ubahKeadaanMassal');

    Http::assertNotSent(fn ($r) => str_contains($r->url(), '/status-massal'));
});

test('bilah massal hanya muncul saat ada yang dicentang', function () {
    /*
     | Bilah yang selalu ada memakan tinggi di tiap kunjungan untuk
     | pekerjaan yang jarang — dan di 390px itu mendorong baris pertama
     | keluar pandangan.
     */
    Http::fake([
        '*/penyewaan*' => Http::response([
            'data' => [sewaUji(['id' => 1])],
            'meta' => ['total' => 1, 'per_halaman' => 10, 'halaman' => 1, 'halaman_terakhir' => 1],
        ]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $komponen = Livewire::actingAs(adminPeserta())->test(OrchaPenyewaanList::class);

    expect($komponen->html())->not->toContain('pesanan dicentang');
    expect($komponen->set('dipilih', ['1'])->html())->toContain('1 pesanan dicentang');
});

test('centang semua hanya mengenai baris yang TAMPIL', function () {
    /*
     | Mencentang seluruh hasil saringan lintas halaman berarti admin
     | menekan "terapkan" pada baris yang tidak pernah ia lihat.
     */
    Http::fake(['*' => Http::response(['data' => [], 'meta' => []])]);

    $komponen = Livewire::actingAs(adminPeserta())->test(OrchaPenyewaanList::class);

    $komponen->call('pilihSemuaTampil', [1, 2])->assertSet('dipilih', ['1', '2']);
    // Ditekan lagi = melepas, bukan menumpuk.
    $komponen->call('pilihSemuaTampil', [1, 2])->assertSet('dipilih', []);
});

/*
 |--------------------------------------------------------------------------
 | Tautan bayar
 |--------------------------------------------------------------------------
 */

test('tautan bayar dibuatkan lewat Orcha, dan URL-nya tergambar untuk DISALIN', function () {
    /*
     | Yang dikirim admin ke penyewa adalah tautannya, lewat percakapan
     | WhatsApp yang sedang berjalan. Tombol "buka" yang cuma membuka
     | halaman di tab admin tidak menolong sama sekali.
     */
    Http::fake([
        '*/bayar-doku' => Http::response(['data' => [
            'url' => 'https://bayar.example/inv/SW-0001',
            'nominal_teks' => 'Rp 250.000',
        ], 'pesan' => 'Halaman pembayaran dibuatkan.']),
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        // Rujukan LENGKAP, bukan larik kosong: halaman ini memeriksa
        // doku.aktif sebelum menawarkan tautan bayar, dan rujukan kosong
        // berarti DOKU dianggap mati — tombolnya tidak akan terbit.
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('buatkanTautan')
        ->html();

    expect($html)->toContain('https://bayar.example/inv/SW-0001')
        ->toContain('Kirim lewat WhatsApp');

    Http::assertSent(fn ($r) => $r->method() === 'POST'
        && str_contains($r->url(), '/penyewaan/5/bayar-doku')
        && $r['jenis'] === 'dp');
});

test('halaman detail menawarkan VA atau QRIS, sama seperti layar Catat Sewa', function () {
    /*
     | Dua layar yang menagih hal yang sama dengan pilihan yang berbeda adalah
     | dua layar yang akan menyimpang diam-diam — dan admin yang berpindah di
     | antaranya mengira salah satunya rusak.
     |
     | Daftarnya datang dari Orcha, mengikuti yang dinyalakan di dasbor DOKU.
     | Disalin ke lemon, daftarnya basi tanpa satu baris kode pun berubah, dan
     | admin menjanjikan cara bayar yang halaman DOKU sendiri tidak tawarkan.
     */
    Http::fake([
        '*/bayar-doku' => Http::response(['data' => ['url' => 'https://bayar.example/x']]),
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response(['data' => [
            'doku' => ['aktif' => true, 'metode' => [
                ['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)'],
            ]],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->assertSee('QRIS (semua e-wallet & m-banking)')
        ->set('tautanMetode', 'QRIS')
        ->call('buatkanTautan');

    Http::assertSent(fn ($r) => str_contains($r->url(), 'bayar-doku') && $r['metode'] === 'QRIS');
});

test('cara bayar kosong TIDAK dikirim dari halaman detail', function () {
    // Yang menjawab "terserah" tetap harus bisa dibuatkan: daftar channel
    // divalidasi 'in:' di Orcha, jadi metode kosong berarti 422.
    Http::fake([
        '*/bayar-doku' => Http::response(['data' => ['url' => 'https://bayar.example/x']]),
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        // Rujukan LENGKAP, bukan larik kosong: halaman ini memeriksa
        // doku.aktif sebelum menawarkan tautan bayar, dan rujukan kosong
        // berarti DOKU dianggap mati — tombolnya tidak akan terbit.
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('buatkanTautan');

    /*
     | assertNotSent, BUKAN assertSent dengan klausa "atau".
     |
     | Bentuk pertamanya begini: assertSent(fn ($r) => ! str_contains(url,
     | 'bayar-doku') || ! array_key_exists('metode', …)). Ia lulus walau
     | metode kosong ikut terkirim — permintaan rujukan dan permintaan detail
     | sama-sama mencocoki klausa pertamanya, dan assertSent cukup SATU yang
     | cocok. Terbukti lolos dari mutasi yang mencabut penjaganya.
     */
    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'bayar-doku')
        && array_key_exists('metode', (array) $r->data()));

    // Dan permintaannya memang BERANGKAT. Tanpa baris ini penjaga di atas
    // lulus juga pada keadaan di mana tidak ada POST sama sekali — persis
    // yang terjadi saat halaman ini mulai memeriksa doku.aktif dan fake-nya
    // belum memuat kuncinya.
    Http::assertSent(fn ($r) => $r->method() === 'POST'
        && str_contains($r->url(), '/penyewaan/5/bayar-doku'));
});

test('nominal "sebagian" yang melebihi sisa ditahan SEBELUM menembak Orcha', function () {
    /*
     | Penolakan Orcha datang sebagai toast sesudah satu perjalanan
     | jaringan, dan admin yang sedang berbicara di telepon membacanya
     | sebagai "sistemnya bermasalah". Yang di sini menempel pada
     | isiannya dan menyebut angka yang berlaku.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji([
            'tagihan' => ['sudah' => 200000, 'sisa' => 300000,
                'sisa_teks' => 'Rp 300.000', 'lunas' => false],
        ])]),
        // Rujukan LENGKAP, bukan larik kosong: halaman ini memeriksa
        // doku.aktif sebelum menawarkan tautan bayar, dan rujukan kosong
        // berarti DOKU dianggap mati — tombolnya tidak akan terbit.
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->set('tautanJenis', 'sebagian')
        ->set('tautanNominal', '900.000')
        ->call('buatkanTautan')
        ->assertHasErrors('tautanNominal');

    Http::assertNotSent(fn ($r) => str_contains($r->url(), '/bayar-doku'));
});

test('nominal hanya ditanyakan pada jenis "sebagian"', function () {
    /*
     | dp dan pelunasan nominalnya dihitung Orcha — dan memang harus
     | begitu. Medan nominal yang ikut tampil di situ membuat admin
     | menentukan sendiri besar uang mukanya, diam-diam.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        // Rujukan LENGKAP, bukan larik kosong: halaman ini memeriksa
        // doku.aktif sebelum menawarkan tautan bayar, dan rujukan kosong
        // berarti DOKU dianggap mati — tombolnya tidak akan terbit.
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $komponen = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5]);

    /*
     | Penandanya id medannya, BUKAN bentuk wire:model-nya: sejak isian ini
     | pindah ke dalam kartu "Nominalnya" ia memakai .blur (penjaga rupiah
     | repo ini menuntutnya — formatter yang jalan tiap ketikan melempar
     | kursor ke ujung), dan penjaga yang mengeja modifier-nya akan merah tiap
     | kali modifier itu benar-benar diperbaiki.
     */
    expect($komponen->html())->not->toContain('sw-tautan-nominal');

    expect($komponen->set('tautanJenis', 'sebagian')->html())
        ->toContain('sw-tautan-nominal');
});

test('tautan bayar tidak ditawarkan pada pesanan yang sudah lunas', function () {
    /*
     | Tidak ada yang bisa ditagih, dan tombol yang menolak sendiri
     | sesudah ditekan adalah tombol yang tidak seharusnya ada.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji([
            'tagihan' => ['sudah' => 500000, 'sisa' => 0, 'sisa_teks' => 'Rp 0', 'lunas' => true],
        ])]),
        // Rujukan LENGKAP, bukan larik kosong: halaman ini memeriksa
        // doku.aktif sebelum menawarkan tautan bayar, dan rujukan kosong
        // berarti DOKU dianggap mati — tombolnya tidak akan terbit.
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->html();

    /*
     | "Catat pembayaran" dituntut ADA — kalau tidak, penjaga ini lulus juga
     | pada halaman yang seluruh seksi uangnya gagal tergambar. Kedua tombol
     | duduk di blok yang sama; yang satu hilang karena tidak ada yang bisa
     | ditagih, yang satu lagi harus tetap ada karena pembayaran tambahan
     | tetap boleh dicatat.
     */
    expect($html)->not->toContain('Bantu bayar')
        ->toContain('Catat pembayaran');
});

test('penolakan Orcha membiarkan borang tautan terbuka', function () {
    Http::fake([
        '*/bayar-doku' => Http::response(['pesan' => 'Pembayaran lewat DOKU sedang tidak aktif di server ini.'], 422),
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        // Rujukan LENGKAP, bukan larik kosong: halaman ini memeriksa
        // doku.aktif sebelum menawarkan tautan bayar, dan rujukan kosong
        // berarti DOKU dianggap mati — tombolnya tidak akan terbit.
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('buatkanTautan')
        ->assertSet('tagihanTautan', []);
});

/*
 |--------------------------------------------------------------------------
 | Tautan bayar saat DOKU dimatikan
 |--------------------------------------------------------------------------
 |
 | Cacat yang dicatat di docs/RENCANA.md sebagai [SEDANG] dan diperbaiki
 | 22 Des 2026: tombol "Kirim tautan bayar" di halaman detail terbit tanpa
 | memeriksa DOKU hidup atau tidak, sementara layar "Catat Sewa" sudah
 | memeriksanya sejak awal. Yang terjadi di layar sungguhan: Orcha membalas
 | 422 "Pembayaran lewat DOKU sedang tidak aktif di server ini", dan admin
 | yang sedang berbicara di telepon membacanya sebagai sistem yang rusak.
 |
 | Pemeriksaannya sekarang hidup di trait MemanggilOrcha::dokuHidup(), satu
 | tempat untuk kedua layar — dua salinan adalah dua tempat yang bisa
 | menyimpang, dan itu persis yang sudah terjadi sekali.
 */

function rujukanDokuMati(): array
{
    $isi = rujukanSewa();
    $isi['data']['doku'] = ['aktif' => false, 'metode' => []];

    return $isi;
}

test('DOKU mati menghilangkan tombol tautan bayar, catat pembayaran TETAP ada', function () {
    /*
     | DIBALIK 22 Des 2026, bersama tombolnya yang sekarang membuka DUA jalur.
     |
     | Yang hilang saat DOKU mati bukan lagi tombolnya, melainkan kartu
     | "Lewat DOKU" di dalamnya — tombol yang pasti gagal memang lebih buruk
     | daripada tombol yang tidak ada, tapi yang pasti gagal cuma satu dari
     | dua jalurnya. Transfer tetap jalan, dan nomornya ada di Orcha.
     |
     | "Catat pembayaran" tetap dituntut ADA: tanpa itu penjaga ini lulus juga
     | pada halaman yang seluruh seksi uangnya mati.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response(rujukanDokuMati()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->html();

    expect($html)->toContain('Bantu bayar')
        ->toContain('Catat pembayaran')
        // Sisanya tetap dibacakan — yang mati cara bayarnya, bukan tagihannya.
        ->toContain('Rp 300.000');
});

test('rekening DAN DOKU mati: tombolnya benar-benar hilang', function () {
    /*
     | Pembanding penjaga di atas dari arah sebaliknya. Tanpa ini, "tombolnya
     | tetap ada" lulus juga pada layar yang tombolnya tidak pernah bisa
     | hilang dalam keadaan apa pun — dan tombol yang pasti gagal adalah
     | persis yang dihindari sejak awal.
     */
    $rujukan = rujukanDokuMati();
    $rujukan['data']['pembayaran'] = ['atas_nama' => 'PT ASTHANA CIPTA MANDIRI', 'rekening_admin' => []];

    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response($rujukan),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->html();

    expect($html)->not->toContain('Bantu bayar')
        ->toContain('Catat pembayaran');
});

test('DOKU hidup: tombolnya terbit — pembanding penjaga di atas', function () {
    /*
     | Tanpa pembanding ini, penjaga "DOKU mati" lulus juga pada layar yang
     | tombolnya tidak pernah terbit dalam keadaan apa pun. Keduanya memakai
     | fixture yang sama persis kecuali satu bendera.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->html();

    expect($html)->toContain('Bantu bayar');
});

test('borang yang terlanjur terbuka tetap ditolak di server saat DOKU mati', function () {
    /*
     | Tombol yang hilang BUKAN pengamannya — sama seperti dialog konfirmasi.
     | Muatan Livewire bisa dikirim tanpa pernah melewati tombol apa pun, dan
     | keadaan yang wajar pun sampai ke sini: borangnya dibuka saat DOKU masih
     | hidup, lalu dimatikan di dasbor DOKU semenit kemudian.
     |
     | borangTautan di-set langsung — itu persis bentuk muatan yang tidak
     | lewat tombol.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response(rujukanDokuMati()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('buatkanTautan')
        ->assertSet('tagihanTautan', [])
        ->assertDispatched('toast-error');

    // Dan Orcha TIDAK ditembak sama sekali — itu inti perbaikannya: galat
    // 422 yang tidak bisa dijelaskan admin tidak pernah sampai ke layar.
    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'bayar-doku'));
});

test('alasannya disebut dengan kata orang warung, bukan kode galat', function () {
    /*
     | "DOKU sedang tidak aktif di server ini" adalah kalimat untuk yang
     | memasang servernya. Yang membaca layar ini sedang memegang telepon dan
     | butuh tahu apa yang harus dikatakannya kepada penyewa SEKARANG.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response(rujukanDokuMati()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $pesan = '';

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('buatkanTautan')
        ->assertDispatched('toast-error', function (string $nama, array $isi) use (&$pesan) {
            $pesan = $isi['message'] ?? '';

            return true;
        });

    expect($pesan)->toContain('transfer')
        ->and($pesan)->toContain('catat')
        ->and($pesan)->not->toContain('422')
        ->and($pesan)->not->toContain('server');
});

test('DOKU mati: borangnya TETAP terbuka pada jalur transfer', function () {
    /*
     | DIBALIK 22 Des 2026. Sebelumnya borang ini menolak terbuka begitu DOKU
     | dimatikan, dan itu benar selama ia cuma punya satu jalur. Sejak ia
     | menawarkan transfer juga, menolak terbuka berarti menyembunyikan nomor
     | rekening yang ada dan hidup — admin lalu mengetiknya dari ingatan, dan
     | nomor rekening yang diketik dari ingatan adalah nomor yang cepat atau
     | lambat salah satu digitnya.
     |
     | Jalurnya ikut DIPILIHKAN: satu-satunya yang hidup tidak perlu dipilih
     | sendiri, dan dua kartu yang salah satunya tidak bisa ditekan hanya
     | menambah satu ketukan tanpa menambah satu pilihan.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response(rujukanDokuMati()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->assertSet('tautanCara', 'transfer')
        ->assertNotDispatched('toast-error')
        // Nomornya terbaca, dan kartu DOKU-nya TIDAK ikut tergambar.
        ->assertSee('1370027110804')
        ->assertDontSee('Lewat DOKU');
});

test('rekening DAN DOKU sama-sama mati: halamannya MENJELASKAN dirinya', function () {
    /*
     | DIBALIK lagi 22 Des 2026, karena bentuknya berubah: dulu yang dijaga
     | "borangnya tidak terbuka" — benar selama ia panel di tengah halaman
     | rincian. Di halaman SENDIRI menolak membuka berarti halaman kosong
     | tanpa penjelasan, dan admin yang mengetuk tombolnya lalu melihat layar
     | putih membaca itu sebagai sistem rusak.
     |
     | Yang dijaga sekarang: halamannya terbit, menyebut apa yang mati, dan
     | menyebut apa yang MASIH bisa dikerjakan — uangnya tetap bisa diterima,
     | yang hilang cuma cara memberitahukannya dari sini. Kartu jalurnya
     | sendiri tidak boleh ada: kartu yang pasti gagal adalah persis yang
     | dihindari sejak awal.
     */
    $rujukan = rujukanDokuMati();
    $rujukan['data']['pembayaran'] = ['atas_nama' => 'PT ASTHANA CIPTA MANDIRI', 'rekening_admin' => []];

    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response($rujukan),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->assertSet('tautanCara', '')
        ->html();

    expect($html)->toContain('Belum ada cara bayar yang aktif')
        ->not->toContain('Transfer bank')
        ->not->toContain('Lewat DOKU')
        /*
         | Dan yang MASIH bisa dikerjakan memang ada di layar, bukan cuma
         | disebut. Sampai 22 Des 2026 kalimatnya menunjuk ke halaman lain
         | ("dicatat dari halaman rinciannya") — menyuruh orang pindah layar
         | justru pada keadaan paling repot, padahal borangnya enam medan
         | yang kodenya sudah ada. Menerima uang tidak menunggu satu pun
         | jalur bayar hidup: tunai di loket tetap tunai di loket.
         */
        ->toContain('Catat pembayaran')
        ->not->toContain('dicatat dari halaman rinciannya');
});

test('pemeriksaan DOKU hidup di SATU tempat, dipakai kedua layar', function () {
    /*
     | Dua salinan pemeriksaan ini adalah dua tempat yang bisa menyimpang —
     | dan itu bukan kekhawatiran, itu yang sudah terjadi: layar Catat Sewa
     | memeriksanya sejak awal, halaman detail tidak, dan bedanya baru
     | ketahuan saat DOKU benar-benar dimatikan.
     |
     | Dibuktikan dari ReflectionClass, bukan dari jalur berkas yang diketik:
     | berkas yang berpindah tidak boleh membuat penjaga ini merah.
     */
    $trait = new ReflectionClass(\App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha::class);

    expect($trait->hasMethod('dokuHidup'))->toBeTrue(
        'dokuHidup() tidak lagi di trait — dua layar akan menyalinnya sendiri-sendiri.'
    );

    foreach ([
        \App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBaru::class,
        \App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class,
    ] as $layar) {
        $kelas = new ReflectionClass($layar);

        /*
         | getFileName(), bukan getDeclaringClass(): metode yang datang dari
         | trait tetap melaporkan KELAS pemakainya sebagai pendeklarasi — jadi
         | perbandingan nama kelas selalu gagal dan tidak membuktikan apa pun.
         | Berkasnyalah yang jujur: ia menunjuk berkas trait.
         */
        expect($kelas->getMethod('dokuHidup')->getFileName())
            ->toBe($trait->getFileName(), $layar.' menyalin dokuHidup() sendiri.');

        /*
         | Dan tiap layar benar-benar MEMANGGILNYA; metode yang ada tapi tidak
         | dipakai adalah penjaga yang lulus hampa.
         |
         | Tanpa pesan: toContain() milik Pest menerima BANYAK needle, jadi
         | argumen kedua dicari juga di dalam berkasnya — bukan ditampilkan
         | sebagai alasan gagal.
         */
        expect(file_get_contents($kelas->getFileName()))
            ->toContain('$this->dokuHidup()');
    }
});

/*
 |--------------------------------------------------------------------------
 | Cicilan & uang muka di halaman detail
 |--------------------------------------------------------------------------
 |
 | Permintaan pemilik proyek 22 Des 2026: uang muka pembayaran yang dibantu
 | admin disamakan dengan pendaftaran trip (30%), dan pesanan sewa bisa
 | dicicil dengan syarat total minimal satu juta.
 |
 | KEDUA ANGKANYA HIDUP DI ORCHA dan tidak disalin ke lemon —
 | orcha.pembayaran.dp_persen dan orcha.pembayaran.angsuran.tangga. Yang
 | dijaga di bawah justru itu: layar ini MENAMPILKAN angkanya, tidak
 | menghitungnya.
 */

/** Jawaban /penyewaan/5/angsuran yang menyatakan pesanan ini boleh dicicil. */
function angsuranSewaBoleh(array $ubah = []): array
{
    $jadwal = [
        ['urutan' => 1, 'nominal' => 1_500_000, 'nominal_teks' => 'Rp 1.500.000',
            'jatuh_tempo' => '2026-12-23', 'kurang' => 1_500_000, 'status' => 'menunggu'],
        ['urutan' => 2, 'nominal' => 1_750_000, 'nominal_teks' => 'Rp 1.750.000',
            'jatuh_tempo' => '2027-01-06', 'kurang' => 1_750_000, 'status' => 'menunggu'],
        ['urutan' => 3, 'nominal' => 1_750_000, 'nominal_teks' => 'Rp 1.750.000',
            'jatuh_tempo' => '2027-01-20', 'kurang' => 1_750_000, 'status' => 'menunggu'],
    ];

    /*
     | Bentuknya mengikuti Orcha sejak 22 Des 2026: termin menghitung uang
     | muka sebagai yang pertama, CICILAN tidak. Tiga termin = 2 cicilan.
     |
     | Pilihannya mulai dari 3 termin, bukan 2 — lantai sewa dua cicilan.
     | Fake yang masih menawarkan "uang muka + 1 cicilan" membuat penjaga
     | hijau untuk tombol yang di dunia nyata tidak pernah terbit.
     */
    return ['data' => array_merge([
        'maks_termin' => 3, 'maks_cicilan' => 2,
        'min_termin' => 3, 'min_cicilan' => 2,
        'boleh_diangsur' => true, 'lunas' => false,
        'total' => 5_000_000, 'total_teks' => 'Rp 5.000.000', 'alasan' => null,
        'pilihan' => [
            ['jumlah_termin' => 3, 'jumlah_cicilan' => 2, 'termin' => $jadwal],
        ],
        'rencana' => null,
    ], $ubah)];
}

/** Pesanan lima juta yang tagihannya lengkap, seperti dikirim PenyewaanResource. */
function sewaBesarUji(): array
{
    return sewaUji([
        'estimasi_biaya' => 5_000_000, 'total_tagihan' => 5_000_000,
        'tagihan' => [
            'total' => 5_000_000, 'total_teks' => 'Rp 5.000.000',
            'sudah' => 0, 'sudah_teks' => 'Rp 0',
            'sisa' => 5_000_000, 'sisa_teks' => 'Rp 5.000.000',
            'dp' => 1_500_000, 'dp_teks' => 'Rp 1.500.000', 'dp_persen' => 30,
            'lunas' => false, 'jenis_disarankan' => 'dp',
        ],
    ]);
}

test('uang muka di borang tautan menyebut persen DAN nominalnya', function () {
    /*
     | "Uang muka (DP)" tanpa angka bukan uang muka, cuma istilah — dan admin
     | yang sedang berbicara di telepon harus menyebut angkanya. Sebelum ini
     | ia baru tahu berapa setelah halaman DOKU terbit.
     |
     | Angkanya dari Orcha. Dibuktikan dengan mengirim 25%: layar yang
     | menghitung sendiri 30% akan tetap menggambar 1.500.000.
     */
    $sewa = sewaBesarUji();
    $sewa['tagihan']['dp'] = 1_250_000;
    $sewa['tagihan']['dp_teks'] = 'Rp 1.250.000';
    $sewa['tagihan']['dp_persen'] = 25;

    Http::fake([
        '*/penyewaan/5/angsuran*' => Http::response(angsuranSewaBoleh()),
        '*/penyewaan/5*' => Http::response(['data' => $sewa]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->html();

    expect($html)->toContain('25%')
        ->toContain('Rp 1.250.000')
        ->not->toContain('Rp 1.500.000');
});

test('cicilan ditawarkan hanya kalau Orcha mengizinkan', function () {
    Http::fake([
        '*/penyewaan/5/angsuran*' => Http::response(angsuranSewaBoleh()),
        '*/penyewaan/5*' => Http::response(['data' => sewaBesarUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    expect(Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->html())->toContain('Cicilan — termin berikutnya');
});

test('di bawah ambang, cicilan tidak ditawarkan dan alasannya disebut', function () {
    /*
     | Ujinya SENDIRI, bukan dua Http::fake dalam satu uji: pemalsuan HTTP
     | menumpuk — panggilan kedua menambah stub, tidak menggantinya, dan yang
     | cocok duluan tetap yang didaftarkan lebih dulu.
     |
     | Kalimat alasannya DARI ORCHA: ambangnya disebut di sana, dan lemon
     | yang merakitnya sendiri akan menyebut angka lain begitu tangganya
     | diubah.
     */
    Http::fake([
        '*/penyewaan/5/angsuran*' => Http::response(['data' => [
            'maks_termin' => 1, 'boleh_diangsur' => false, 'lunas' => false,
            'total' => 500_000, 'total_teks' => 'Rp 500.000',
            'alasan' => 'Total tagihan Rp 500.000 di bawah ambang angsuran (Rp 1.000.000).',
            'pilihan' => [], 'rencana' => null,
        ]]),
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->html();

    expect($html)->not->toContain('Cicilan — termin berikutnya');

    expect($html)->toContain('Belum bisa dicicil')
        ->toContain('di bawah ambang angsuran');
});

test('rencana cicilan dibuat lewat Orcha, lalu bisa dibatalkan', function () {
    Http::fake([
        '*/penyewaan/5/angsuran*' => Http::response(angsuranSewaBoleh()),
        '*/penyewaan/5*' => Http::response(['data' => sewaBesarUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $komponen = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->set('tautanJenis', 'cicilan')
        ->set('cicilanTermin', 3)
        ->call('buatRencanaCicilan');

    Http::assertSent(fn ($r) => $r->method() === 'POST'
        && str_contains($r->url(), '/penyewaan/5/angsuran')
        && $r['jumlah_termin'] === 3);

    $komponen->call('batalkanRencanaCicilan');

    Http::assertSent(fn ($r) => $r->method() === 'DELETE'
        && str_contains($r->url(), '/penyewaan/5/angsuran'));
});

test('belum memilih berapa kali: tidak ada yang dikirim', function () {
    Http::fake([
        '*/penyewaan/5/angsuran*' => Http::response(angsuranSewaBoleh()),
        '*/penyewaan/5*' => Http::response(['data' => sewaBesarUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('buatRencanaCicilan')
        ->assertDispatched('toast-error');

    Http::assertNotSent(fn ($r) => $r->method() === 'POST'
        && str_contains($r->url(), '/angsuran'));
});

test('cicilan dikirim ke Orcha sebagai jenis angsuran', function () {
    /*
     | Kata layarnya "cicilan" karena itu kata yang dipakai penyewa; nama
     | jenis di API tetap "angsuran" karena itu nama yang sama dengan jalur
     | trip. Satu peta, di satu tempat.
     */
    Http::fake([
        '*/bayar-doku' => Http::response(['data' => ['url' => 'https://bayar.example/x']]),
        '*/penyewaan/5/angsuran*' => Http::response(angsuranSewaBoleh([
            'rencana' => [
                'id' => 9, 'jumlah_termin' => 3, 'catatan' => null,
                'termin' => [[
                    'urutan' => 1, 'nominal' => 1_500_000, 'nominal_teks' => 'Rp 1.500.000',
                    'jatuh_tempo' => '2026-12-23', 'kurang' => 1_500_000, 'status' => 'menunggu',
                ]],
            ],
        ])),
        '*/penyewaan/5*' => Http::response(['data' => sewaBesarUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->set('tautanJenis', 'cicilan')
        ->call('buatkanTautan');

    Http::assertSent(fn ($r) => str_contains($r->url(), 'bayar-doku')
        && $r['jenis'] === 'angsuran');
});

test('cicilan tanpa rencana ditolak SEBELUM Orcha dihubungi', function () {
    /*
     | Orcha menjawab "Tidak ada tagihan yang bisa dibayar untuk pilihan itu"
     | — benar, tapi tidak memberi tahu admin apa yang harus ia lakukan.
     */
    Http::fake([
        '*/bayar-doku' => Http::response(['data' => ['url' => 'https://bayar.example/x']]),
        '*/penyewaan/5/angsuran*' => Http::response(angsuranSewaBoleh()),
        '*/penyewaan/5*' => Http::response(['data' => sewaBesarUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->set('tautanJenis', 'cicilan')
        ->call('buatkanTautan')
        ->assertDispatched('toast-error');

    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'bayar-doku'));
});

test('halaman rincian TIDAK pernah menanyakan cicilan; halaman Bantu bayar selalu', function () {
    /*
     | DIBALIK 22 Des 2026 bersama pemindahan bloknya ke halaman sendiri.
     |
     | Yang lama menjaga "selama borangnya tertutup" — bentuk yang sudah tidak
     | ada. Alasannya tetap sama dan itu yang dijaga di sini: render() halaman
     | rincian berjalan pada SETIAP pembaruan Livewire — tiap ketikan di borang
     | ubah, tiap panel dibuka — dan satu perjalanan jaringan tambahan di situ
     | dibayar berkali-kali untuk pertanyaan yang hanya ditanyakan satu layar.
     | Sejak bloknya pindah, halaman rincian tidak punya alasan menanyakannya
     | sama sekali.
     |
     | Pembandingnya WAJIB ada: tanpa itu penjaga ini lulus juga pada aplikasi
     | yang tidak pernah menanyakan cicilan di mana pun.
     */
    Http::fake([
        '*/penyewaan/5/angsuran*' => Http::response(angsuranSewaBoleh()),
        '*/penyewaan/5*' => Http::response(['data' => sewaBesarUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->html();

    Http::assertNotSent(fn ($r) => str_contains($r->url(), '/angsuran'));

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->html();

    Http::assertSent(fn ($r) => str_contains($r->url(), '/angsuran'));
});

test('pilihan satuan tergambar dari bentuk yang BENAR-BENAR dikirim orcha', function () {
    /*
     | Cacat yang mematikan seluruh halaman, dan lolos dari 111 penjaga.
     |
     | Rujukan orcha mengirim tiap satuan sebagai LARIK:
     |
     |     'hari' => ['label' => 'Per hari (24 jam)', 'satuan' => 'hari', 'maks' => 30]
     |
     | Blade mencetaknya apa adanya, jadi begitu borang ubah dibuka di layar
     | sungguhan PHP melempar "htmlspecialchars(): Argument #1 ($string) must
     | be of type string, array given" — halaman galat, bukan borang. Pensil
     | di daftar penyewaan tidak bisa dipakai sama sekali.
     |
     | Kenapa tidak ada yang merah: fake bersama rujukanSewa() tidak memuat
     | kunci 'satuan_sewa' SAMA SEKALI, jadi @foreach-nya tidak pernah
     | berputar; dan fake pratinjau memalsukannya sebagai TEKS, bentuk yang
     | tidak pernah dikirim siapa pun. Keduanya sudah dibetulkan.
     |
     | Penjaga ini sengaja memakai bentuk aslinya, dan memeriksa HTML-nya —
     | bukan hanya bahwa komponennya tidak melempar. Komponen yang
     | mengembalikan larik kosong juga tidak melempar, dan pemilihnya tergambar
     | kosong: borang yang medan wajibnya tidak punya satu pun pilihan tidak
     | bisa disimpan, dan tidak ada apa pun di layar yang menjelaskan kenapa.
     */
    /*
     | Bentuk fake-nya dikunci di sini, SEBELUM dipakai.
     |
     | Tanpa baris ini, menyederhanakan fake bersama kembali jadi teks tidak
     | membuat apa pun merah — komponennya sengaja menerima kedua bentuk,
     | jadi ujinya tetap hijau sambil berhenti menguji bentuk yang
     | sesungguhnya dikirim. Terbukti: mutasi yang mengembalikan fake ke teks
     | LOLOS seluruh berkas uji ini.
     |
     | Yang ditiru larik dari config/orcha.php di repo orcha-journey-web
     | (kunci 'satuan_sewa'). Kalau bentuk di sana berubah, yang betul
     | mengubah tiruan ini — bukan melonggarkan penjaganya.
     */
    $satuan = rujukanSewa()['data']['satuan_sewa'] ?? null;

    expect($satuan)->toBeArray()->not->toBeEmpty();

    foreach ($satuan as $kunci => $isi) {
        expect($isi)->toBeArray("Satuan '{$kunci}' ditiru sebagai teks; orcha mengirimnya sebagai larik.")
            ->toHaveKey('label');
    }

    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*/penyewaan/5*' => Http::response(['data' => sewaUji(['satuan' => 'hari', 'durasi' => 2])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('bukaFormulirUbah')
        ->assertSet('borangUbah', true)
        ->html();

    // Diperiksa DI DALAM pemilihnya saja. 'Array' muncul juga di tempat lain
    // pada halaman ini (skrip pembantu), jadi mencarinya di seluruh HTML
    // membuat penjaga ini merah atas berkas yang sudah benar.
    preg_match('/<select[^>]*wire:model="ubah\.satuan"[^>]*>(.*?)<\/select>/s', $html, $m);

    expect($m)->not->toBeEmpty('Pemilih satuannya tidak ada di halaman — borangnya tidak terbentuk.');

    // Labelnya yang tergambar, bukan kuncinya dan bukan "Array".
    expect($m[1])->toContain('Per hari (24 jam)')
        ->toContain('Paket 12 jam')
        ->toContain('Per jam')
        ->not->toContain('Array');

    // Dan nilai <option>-nya tetap kuncinya — itu yang dikirim balik ke orcha.
    expect($m[1])->toContain('value="hari"')
        ->toContain('value="12jam"');
});

test('pesanan batal tidak menawarkan tombol ubah, dan menolak kalau tetap dipanggil', function () {
    /*
     | Tiga lapis, dan yang diuji di sini dua di antaranya.
     |
     | Catatan pesanan batal adalah buktinya: layar "Kenapa Sewa Batal" dan
     | rekap vendor membacanya untuk menjawab "apa yang dibatalkan, dan
     | kenapa". Jawabannya berubah diam-diam kalau isinya masih bisa ditulis
     | ulang sesudah pembatalan — alasannya tetap, hal yang dibatalkan
     | berganti.
     |
     | Dipanggil LANGSUNG, tanpa menekan tombol apa pun, karena itulah
     | bentuk serangannya: muatan Livewire bisa dikirim tangan. Tombol yang
     | hilang cuma mencegah salah-tekan; yang menolak komponen ini, dan
     | sesudahnya orcha (422, ApiUbahSewaTest).
     */
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*/penyewaan/5*' => Http::response(['data' => sewaUji([
            'status' => 'batal',
            'alasan_pembatalan' => 'unit_tidak_ada',
            'nama' => 'Budi Santoso',
        ])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $layar = Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5]);

    // Tombolnya tidak ada sama sekali.
    expect($layar->html())->not->toContain('wire:click="bukaFormulirUbah"');

    // Dan dipanggil langsung pun, borangnya tidak terbuka.
    $layar->call('bukaFormulirUbah')->assertSet('borangUbah', false);

    /*
     | Menyimpan pun ditolak — dan borangnya diisi LENGKAP lebih dulu.
     |
     | Memanggil simpanUbah dengan borang kosong tidak membuktikan apa pun:
     | yang menahannya validasi, bukan pemeriksaan statusnya. Terbukti —
     | mutasi yang mencabut pemeriksaan status dari simpanUbah LOLOS selama
     | penjaga ini mengirim borang kosong.
     |
     | Keadaan yang ditiru nyata: borangnya sudah terbuka di satu tab, lalu
     | pesanannya dibatalkan dari tab lain.
     */
    $layar->set('ubah', [
        'nama' => 'Budi Santoso', 'whatsapp' => '081234567890', 'email' => '',
        'transmisi' => 'Manual', 'satuan' => 'hari', 'durasi' => '2',
        'tanggal_mulai' => '2027-03-10', 'jam_mulai' => '08:00',
        'dengan_sopir' => false, 'luar_kota' => false,
        'lokasi_antar' => 'Bandara YIA', 'lokasi_kembali' => '',
        'tujuan' => '', 'catatan' => '', 'catatan_internal' => '',
    ])->call('simpanUbah')->assertSet('borangUbah', false);

    Http::assertNotSent(fn ($p) => $p->method() === 'PATCH');
});

test('pintu ?ubah=1 tidak membuka borang untuk pesanan batal', function () {
    /*
     | Pensil di daftar menautkan ke ?ubah=1. Pensilnya sudah disembunyikan
     | untuk baris batal, tetapi tautannya bisa disimpan, dibagikan, atau
     | masih terbuka di tab lain sejak sebelum pesanannya dibatalkan.
     */
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*/penyewaan/5*' => Http::response(['data' => sewaUji(['status' => 'batal'])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $this->actingAs(adminPeserta())
        ->get(route('admin.orcha.penyewaan.detail', 5).'?ubah=1')
        ->assertOk()
        ->assertDontSee('Ubah pesanan', escape: false);
});

test('borang ubah tidak menyisakan separuh baris hampa di baris pilihan', function () {
    /*
     | Lubang yang dipotret pemilik proyek.
     |
     | Dua pilihan (Pakai sopir / Keluar kota) dan medan Tujuan dulu dua
     | kolom col-lg-6 terpisah. Akibatnya terukur pada 1440px: sewa lepas
     | kunci meninggalkan SELURUH separuh kanan kosong, sewa bersopir
     | menyisakan ±570px hampa antara "Keluar kota" dan medan Tujuannya.
     |
     | Sebagai satu bilah, pilihannya menyusut ke isinya dan Tujuan memakan
     | sisanya — berapa pun lebar kartunya. Yang dijaga di sini bentuknya,
     | karena itu yang bergeser: kolom col-lg-6 untuk salah satunya akan
     | mengembalikan lubang yang sama.
     */
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*/penyewaan/5*' => Http::response(['data' => sewaUji(['dengan_sopir' => true])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('bukaFormulirUbah')
        ->html();

    // Potong gayanya: nama kelas selalu muncul di CSS lebih dulu.
    $badan = preg_replace('/<style>.*?<\/style>/s', '', $html);

    expect($badan)->toContain('sw-bilah-pilih')
        // Tujuan tinggal DI DALAM bilahnya, bukan jadi kolom sendiri.
        ->toContain('sw-pilih-tujuan')
        ->not->toContain('sw-centang-ubah');

    $bilah = sdIris($badan, '<div class="sw-bilah-pilih">', '</div>');

    expect($bilah)->toContain('Pakai sopir')->toContain('Keluar kota');
});

test('tempat Tujuan diisi penjelasan saat sewanya lepas kunci', function () {
    /*
     | Tujuan memang tidak ditanyakan pada lepas kunci — unitnya diserahkan
     | dan penyewa pergi sendiri, dan Orcha membuang nilainya. Tetapi dulu
     | medannya cuma LENYAP: separuh bilahnya kosong, dan admin yang baru
     | saja melihatnya di pesanan lain mengira borangnya yang rusak.
     |
     | Jadi yang dijaga dua hal sekaligus: medannya tetap tidak ada, DAN
     | tempatnya tidak dibiarkan hampa.
     */
    Http::fake([
        '*/rujukan' => Http::response(rujukanSewa()),
        '*/penyewaan/5*' => Http::response(['data' => sewaUji(['dengan_sopir' => false])]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->call('bukaFormulirUbah')
        ->html();

    $badan = preg_replace('/<style>.*?<\/style>/s', '', $html);

    expect($badan)->not->toContain('wire:model="ubah.tujuan"')
        ->toContain('sw-pilih-ket')
        ->toContain('tujuannya tidak ditanyakan');
});

test('tombol utama borang tidak boleh menyusut di bawah labelnya', function () {
    /*
     | Terukur pada potret 390px: "Simpan perubahan" tergambar "Simpan
     | perubaha". Tombolnya menuntut 189px dan cuma diberi 137px, karena
     | aturan kaki di bawah 768px memakai min-width:0 — izin untuk menyusut
     | di bawah isinya.
     |
     | Ketujuh angka tetap BERSIH: teks yang terpotong DI DALAM tombol tidak
     | diukur satu pun dari ketujuhnya. Yang menemukannya mata.
     |
     | Yang dijaga bukan angkanya melainkan izinnya — min-width:0 di kaki
     | borang adalah izin itu, dan menyetel ulang ambang piksel tidak
     | menutupnya.
     */
    $sumber = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/detail.blade.php')
    );

    // Blok @media-nya dipotong dengan menghitung kurung, bukan dengan
    // menebak di mana ia berakhir: di dalamnya ada aturan bersarang.
    $awal = strpos($sumber, '@media (max-width: 767.98px) {');
    expect($awal)->not->toBeFalse('Blok kaki di bawah 768px hilang.');

    $buka = strpos($sumber, '{', $awal);
    $dalam = 1;
    $i = $buka + 1;
    while ($dalam > 0 && $i < strlen($sumber)) {
        $dalam += ($sumber[$i] === '{') - ($sumber[$i] === '}');
        $i++;
    }
    $gaya = substr($sumber, $buka, $i - $buka);

    expect($gaya)->toContain('.sw-kaki-aksi')
        ->toContain('min-width: max-content')
        ->not->toMatch('/\.sw-kaki-aksi > \.dsb-tombol \{[^}]*min-width:\s*0/s');
});

test('rentang yang kosong menampilkan SATU keadaan kosong, bukan dua tabel hampa', function () {
    /*
     | Keadaan yang dipotret pemilik proyek, dan keadaan yang paling sering
     | dilihat pada pemasangan baru.
     |
     | Dulu dua tabel berdampingan, keduanya hanya berisi judul kolom dan
     | satu kalimat di tengah badan yang menganga. Judul kolom tanpa satu
     | baris pun bukan keterangan — ia menjanjikan isi yang tidak ada — dan
     | dua kalimat berbeda yang mengatakan hal yang sama membuat pembacanya
     | mengira keduanya dua hal.
     |
     | Dibaca dari jumlah rinciannya, BUKAN dari jumlah_batal: pembatalan
     | lama yang alasannya belum pernah dicatat membuat jumlah_batal > 0
     | sementara kedua rincian tetap kosong — dan "tidak ada pembatalan"
     | di situ akan BOHONG.
     */
    Http::fake([
        '*/penyewaan/rekap-pembatalan*' => Http::response(['data' => [
            'dari' => '2026-09-22', 'sampai' => '2026-12-21',
            'jumlah_batal' => 0, 'jumlah_pesanan' => 80,
            'per_alasan' => [], 'per_vendor' => [],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get(route('admin.orcha.penyewaan.rekap-batal'))->assertOk()->getContent();

    $badan = preg_replace('/<style>.*?<\/style>/s', '', $isi);

    expect($badan)->toContain('dsb-kosong')
        ->toContain('Tidak ada pembatalan di rentang ini')
        // Dan tabelnya benar-benar PERGI, bukan sekadar tertimpa.
        ->not->toContain('Seberapa sering')
        ->not->toContain('<th style="width: 70%">Vendor</th>');

    // Jumlah pesanannya tetap disebut: "0 dari 0" dan "0 dari 80" dua kabar
    // yang sangat berbeda, dan yang kedua kabar baik.
    //
    // Spasinya dirapatkan dulu: kalimat di Blade dipenggal beberapa baris
    // supaya terbaca di kode, jadi HTML-nya memuat baris baru dan indentasi
    // di tengah kalimat. Penjaga yang mencari kalimat utuh akan merah karena
    // KODENYA dirapikan, bukan karena kalimatnya berubah.
    $rapat = preg_replace('/\s+/', ' ', $badan);

    expect($rapat)->toContain('80 pesanan dibuat di rentang ini');
});

test('kedua tabel kembali utuh begitu ada satu pembatalan', function () {
    /*
     | Pasangan penjaga di atas. Tanpa ini, menyembunyikan tabelnya SELAMANYA
     | juga lolos — dan itu cacat yang jauh lebih mahal daripada yang
     | diperbaiki.
     */
    Http::fake([
        '*/penyewaan/rekap-pembatalan*' => Http::response(['data' => [
            'dari' => '2026-09-22', 'sampai' => '2026-12-21',
            'jumlah_batal' => 1, 'jumlah_pesanan' => 80,
            'per_alasan' => [['alasan' => 'unit_tidak_ada', 'label' => 'Unit tidak tersedia', 'jumlah' => 1]],
            'per_vendor' => [['vendor_id' => 2, 'nama' => 'CV Rejeki Transport', 'jumlah' => 1]],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get(route('admin.orcha.penyewaan.rekap-batal'))->assertOk()->getContent();

    expect($isi)->toContain('Seberapa sering')
        ->toContain('Unit tidak tersedia')
        ->toContain('CV Rejeki Transport')
        ->not->toContain('Tidak ada pembatalan di rentang ini');
});

test('tanggal di rekap pembatalan berbahasa Indonesia', function () {
    /*
     | Terpotret: "Dihitung dari tanggal pesanan DIBUAT, 22 Sep 2026 sampai
     | 21 Dec 2026." — "Dec", di tengah layar yang seluruhnya berbahasa
     | Indonesia.
     |
     | APP_LOCALE memang 'id', tapi Carbon memegang locale-nya SENDIRI dan
     | tidak ikut dari sana; ia harus disebut per pemanggilan. Layar lain di
     | folder ini sudah menyebutnya, dua tempat terlewat.
     |
     | Desember dipilih sebagai contoh justru karena ia satu-satunya bulan
     | yang singkatannya BERBEDA antara kedua bahasa (Dec / Des) — bulan lain
     | akan lolos dalam bahasa apa pun.
     */
    Http::fake([
        '*/penyewaan/rekap-pembatalan*' => Http::response(['data' => [
            'dari' => '2026-12-01', 'sampai' => '2026-12-21',
            'jumlah_batal' => 0, 'jumlah_pesanan' => 0,
            'per_alasan' => [], 'per_vendor' => [],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = $this->actingAs(adminPeserta())
        ->get(route('admin.orcha.penyewaan.rekap-batal'))->assertOk()->getContent();

    expect($isi)->toContain('21 Des 2026')->not->toContain('21 Dec 2026');
});

test('kalimat rentang tidak pernah berbunyi "— sampai —"', function () {
    /*
     | Terpotret juga: saat Orcha belum menjawab rentangnya, kalimatnya jadi
     | "Dihitung dari tanggal pesanan DIBUAT, — sampai —." Tanda pisah di
     | tempat tanggal terbaca sebagai layar rusak — padahal rentangnya ada,
     | dan tertulis lengkap di dua medan tepat di atasnya.
     */
    Http::fake([
        '*/penyewaan/rekap-pembatalan*' => Http::response(['data' => [
            // Tanpa 'dari'/'sampai' — persis jawaban yang memicunya.
            'jumlah_batal' => 0, 'jumlah_pesanan' => 0,
            'per_alasan' => [], 'per_vendor' => [],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    /*
     | Rentangnya disetel lewat KOMPONENNYA, bukan lewat query string.
     |
     | $dari/$sampai tidak terikat URL (tidak ada #[Url]), jadi
     | ?dari=…&sampai=… tidak sampai ke mana pun: keduanya tetap kosong,
     | cadangannya ikut kosong, dan penjaganya lulus tanpa pernah menyentuh
     | cadangan yang sedang diuji. Terbukti — mutasi yang mencabut cadangan
     | itu LOLOS selama penjaga ini memakai query string.
     */
    $isi = Livewire::actingAs(adminPeserta())
        ->test(OrchaRekapBatalSewa::class)
        ->set('dari', '2026-12-01')
        ->set('sampai', '2026-12-21')
        ->html();

    $rapat = preg_replace('/\s+/', ' ', $isi);

    expect($rapat)->not->toContain('DIBUAT, — sampai —')
        // Dan yang tergambar benar-benar rentang yang dipilih.
        ->toContain('1 Des 2026 sampai 21 Des 2026');
});

test('ubin angka rekap memakai bentuk rumahnya, bukan kartu di dalam kartu', function () {
    /*
     | .dsb-stat menggambar tepinya SENDIRI. Dibungkus lagi oleh .dsb-kartu,
     | hasilnya garis di dalam garis — terlihat jelas pada potret 1440px.
     | Dan menulis sendiri kelas teksnya (.dsb-label/.dsb-data) membuang
     | angka besar, sapuan warna pojok, dan sorotnya sekaligus.
     */
    $sumber = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/rekap-batal.blade.php')
    );

    expect($sumber)->toContain('class="dsb-stat k-4"')
        ->toContain('dsb-stat-nilai')
        ->toContain('dsb-stat-label')
        ->not->toContain('dsb-kartu-isi dsb-stat');
});

test('baris Sopir di borang catat sewa tidak menyisakan separuh kartu hampa', function () {
    /*
     | Terukur pada pratinjau sewa-baru sebelum diperbaiki, dengan probe
     | tests/browser/periksa-lubang.js: kolom "Perjalanan luar kota"
     | selebar setengah kartu, isinya cuma 159px — 126px hampa di 1440,
     | 172px di 768, 138px di 390.
     |
     | Ketujuh angka periksa-rapi.js melaporkan BERSIH di ketiganya, dan itu
     | bukan kekeliruan alat: `wadahKosong` menandai wadah yang tidak berisi
     | apa pun, sedangkan kolom ini BERISI — ia cuma tidak pernah terisi
     | penuh. Yang menemukannya mata pemilik proyek.
     |
     | Yang dijaga bentuknya, bukan angkanya: selama Sopir dan pilihannya
     | berada di SATU bilah dan medan Sopir yang memakan sisa lebarnya,
     | tidak ada lebar kartu yang menyisakan lubang di kanan.
     */
    $sumber = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/sewa-baru.blade.php')
    );

    // Bentuk lama: kolom setengah kartu yang isinya cuma satu kotak centang.
    expect($sumber)->not->toContain('col-sm-6 d-flex align-items-end');

    $awal = strpos($sumber, '<div class="sw-bilah-sopir">');
    expect($awal)->not->toBeFalse('Bilah Sopir hilang dari borang catat sewa.');

    // Ujung bilahnya dihitung dari pasangan <div>, bukan ditebak: di
    // dalamnya ada satu div bersarang (medan Sopir), jadi </div> pertama
    // BUKAN penutupnya. Tanpa hitungan ini, memindahkan kotak pilihnya
    // keluar bilah tetap lolos.
    $i = $awal;
    $dalam = 0;
    $panjang = strlen($sumber);
    while ($i < $panjang) {
        if (substr($sumber, $i, 5) === '</div') {
            $dalam--;
            if ($dalam === 0) {
                break;
            }
        } elseif (substr($sumber, $i, 4) === '<div') {
            $dalam++;
        }
        $i++;
    }
    $bilah = substr($sumber, $awal, $i - $awal);

    expect($bilah)->toContain('wire:model.live="denganSopir"')
        ->toContain('id="luar-kota"');

    // Medan Sopir memakan sisanya; pilihannya menyusut ke isinya.
    expect($sumber)->toMatch('/\.sw-medan-sopir\s*\{[^}]*flex:\s*1 1 /s')
        ->toMatch('/\.sw-medan-sopir\s*\{[^}]*min-width:\s*0/s')
        ->toMatch('/\.sw-baru \.sw-pilih\s*\{[^}]*flex:\s*0 0 auto/s');
});

test('kaki borang catat sewa tidak boleh menyusut di bawah label tombolnya', function () {
    /*
     | Cacat yang sama sudah terukur di kaki borang ubah pesanan: min-width:0
     | adalah izin bagi tombol untuk menyusut di bawah teksnya sendiri, dan
     | "Simpan perubahan" tergambar "Simpan perubaha". Kaki layar ini memakai
     | aturan yang sama, jadi ia menunggu label yang lebih panjang.
     |
     | Sekaligus menjaga pilihan perjalanan melebar penuh saat bilahnya
     | menumpuk: sendirian di satu baris, kotak selebar isinya mengembalikan
     | lubang yang baru saja ditutup di lebar lain.
     */
    $sumber = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/sewa-baru.blade.php')
    );

    // Blok yang memuat KAKI-nya, bukan blok 575.98px yang pertama ditemukan:
    // lembar gaya ini boleh punya lebih dari satu blok pada ambang yang sama,
    // dan penjaga yang mengambil yang pertama akan merah karena aturan lain
    // ditambahkan di atasnya — merah yang tidak menunjukkan cacat apa pun.
    $awal = false;
    $cari = 0;
    while (($pos = strpos($sumber, '@media (max-width: 575.98px) {', $cari)) !== false) {
        $tutup = strpos($sumber, "\n        }", $pos);
        if ($tutup !== false && str_contains(substr($sumber, $pos, $tutup - $pos), '.sw-kaki')) {
            $awal = $pos;
            break;
        }
        $cari = $pos + 1;
    }

    expect($awal)->not->toBeFalse('Blok kaki di bawah 576px hilang.');

    $buka = strpos($sumber, '{', $awal);
    $dalam = 1;
    $i = $buka + 1;
    while ($dalam > 0 && $i < strlen($sumber)) {
        $dalam += ($sumber[$i] === '{') - ($sumber[$i] === '}');
        $i++;
    }
    $gaya = substr($sumber, $buka, $i - $buka);

    expect($gaya)->toContain('min-width: max-content')
        ->not->toMatch('/\.sw-kaki > \.dsb-tombol \{[^}]*min-width:\s*0/s')
        ->toMatch('/\.sw-pilih\s*\{[^}]*flex:\s*1 1 100%/s');
});

/*
 |--------------------------------------------------------------------------
 | Bantu bayar di halaman rincian: DUA jalur, sama dengan "Catat Sewa"
 |--------------------------------------------------------------------------
 |
 | Dilaporkan pemilik proyek 22 Des 2026: begitu halaman "Catat Sewa"
 | ditinggalkan — ditutup, atau ditinggal lewat tombol kembali — pilihan
 | "transfer atau DOKU" hilang bersamanya, dan satu-satunya pintu yang
 | tersisa di halaman rincian cuma DOKU. Pertanyaan penyewa tidak berubah
 | hanya karena admin berpindah halaman.
 */

test('jalur transfer di halaman rincian membacakan nomor rekening dari Orcha', function () {
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        // Dua jalur hidup, jadi tidak ada yang dipilihkan: admin memilih.
        ->assertSet('tautanCara', '')
        ->call('pilihCaraTautan', 'transfer')
        ->assertSet('tautanCara', 'transfer')
        ->html();

    /*
     | Nomornya DARI ORCHA, tidak diketik di lemon — dua salinan nomor
     | rekening adalah dua nomor yang bisa berbeda, dan yang membacakannya
     | lewat telepon tidak punya cara tahu mana yang benar.
     */
    expect($html)->toContain('1370027110804')
        ->toContain('PT ASTHANA CIPTA MANDIRI')
        ->toContain('Bank Mandiri');
});

test('menekan jalur yang sama dua kali menutupnya kembali', function () {
    /*
     | Panel yang tidak bisa ditutup memaksa admin menggulir melewatinya
     | setiap kali ia salah tekan. Perilakunya sama persis dengan pilihCara()
     | di "Catat Sewa"; dua layar yang bentuknya sama harus juga berperilaku
     | sama, kalau tidak yang berpindah di antaranya mengira salah satunya
     | rusak.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('pilihCaraTautan', 'doku')
        ->assertSet('tautanCara', 'doku')
        ->call('pilihCaraTautan', 'doku')
        ->assertSet('tautanCara', '');
});

test('jalur DOKU ditolak di server saat DOKU mati, walau muatannya dikirim', function () {
    /*
     | Kartunya memang tidak digambar saat DOKU mati — tapi kartu yang hilang
     | BUKAN pengamannya, sama seperti dialog konfirmasi. Muatan Livewire bisa
     | dikirim tanpa pernah melewati kartu apa pun.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response(rujukanDokuMati()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('pilihCaraTautan', 'doku')
        // Tetap di transfer — jalur yang dipilihkan saat dibuka tadi.
        ->assertSet('tautanCara', 'transfer')
        ->assertDispatched('toast-error');
});

test('pesan WhatsApp jalur transfer menyebut nominal yang sedang ditagih', function () {
    /*
     | Uang muka yang tidak pernah disebut angkanya bukan uang muka, cuma
     | istilah. Cacat yang sama sudah pernah diperbaiki di "Catat Sewa":
     | admin yang sudah menyepakati "DP dulu ya" lewat telepon mengirim angka
     | penuh, dan penyewa lalu tidak mentransfer sama sekali karena uangnya
     | belum ada.
     |
     | Angkanya DARI ORCHA (tagihan.dp_teks), tidak dihitung di lemon.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji(['tagihan' => [
            'total' => 500000, 'total_teks' => 'Rp 500.000',
            'sudah' => 0, 'sudah_teks' => 'Rp 0',
            'sisa' => 500000, 'sisa_teks' => 'Rp 500.000',
            'dp' => 150000, 'dp_teks' => 'Rp 150.000', 'dp_persen' => 30,
            'lunas' => false,
        ]])]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $komponen = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('pilihCaraTautan', 'transfer');

    $pesan = $komponen->instance()->pesanTransferTautan();

    expect($pesan)->toContain('1370027110804')
        ->toContain('PT ASTHANA CIPTA MANDIRI')
        ->toContain('Uang mukanya 30% = Rp 150.000.');

    // Pelunasan menyebut SISANYA, bukan totalnya — keduanya kebetulan sama
    // di fixture ini, jadi yang dijaga kalimatnya.
    $pesanLunas = $komponen->set('tautanJenis', 'pelunasan')
        ->instance()->pesanTransferTautan();

    expect($pesanLunas)->toContain('Rp 500.000 — seluruh sisanya.');
});

test('cicilan TIDAK menebak nominal di pesan transfernya', function () {
    /*
     | Nominal terminnya ditentukan rencana yang hidup di Orcha. Angka yang
     | ditebak lemon adalah angka yang berbeda dari yang ditagih — dan yang
     | menanggung selisihnya admin yang membacakannya lewat telepon.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji(['tagihan' => [
            'dp' => 150000, 'dp_teks' => 'Rp 150.000', 'dp_persen' => 30,
            'sisa' => 500000, 'sisa_teks' => 'Rp 500.000',
        ]])]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $pesan = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->set('tautanJenis', 'cicilan')
        ->instance()->pesanTransferTautan();

    // Rekeningnya tetap dibacakan; yang tidak disebut cuma angkanya.
    expect($pesan)->toContain('1370027110804')
        ->not->toContain('Rp 150.000')
        ->not->toContain('Rp 500.000');
});

test('tombol "Bantu bayar" adalah TAUTAN ke halamannya sendiri, bukan pembuka panel', function () {
    /*
     | Diminta pemilik proyek 22 Des 2026. Halaman rincian adalah yang
     | terpanjang di lemon — tagihan, vendor, serah terima, pemeriksaan,
     | pesan siap kirim — dan borang yang terbuka di tengahnya mendorong
     | separuh isinya ke bawah layar tepat saat admin berbicara di telepon.
     |
     | Dijaga sebagai TAUTAN, bukan sekadar "teksnya ada": tombol wire:click
     | juga memuat teks yang sama, dan penjaga yang cuma mencari teksnya akan
     | hijau walau panelnya kembali terbuka di tempat.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->html();

    expect($html)->toContain('/admin/orcha/penyewaan/5/bantu-bayar')
        // Panelnya benar-benar tidak ada lagi di halaman ini.
        ->not->toContain('sw-bayar-blok')
        ->not->toContain('bukaFormulirTautan');
});

test('halaman Bantu bayar menyebut pesanan siapa dan sisanya berapa', function () {
    /*
     | Halaman yang berdiri sendiri harus menyebut pesanan mana yang sedang
     | ditagih. Tanpa itu admin yang membuka dua tab tidak punya cara
     | membedakannya — dan yang ditagih di tab yang salah adalah uang orang
     | lain.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji([
            'nama' => 'Budi', 'kode' => 'SW-0001',
            'tagihan' => ['sisa' => 500000, 'sisa_teks' => 'Rp 500.000', 'lunas' => false],
        ])]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->html();

    expect($html)->toContain('SW-0001')
        ->toContain('Budi')
        ->toContain('Rp 500.000')
        // Jalan pulangnya ada, dan menunjuk rinciannya.
        ->toContain('/admin/orcha/penyewaan/5');
});

test('halaman Bantu bayar bisa dibuka lewat alamatnya sendiri', function () {
    /*
     | Rute sungguhan, bukan cuma komponen. Tautan di halaman rincian menuju
     | alamat ini, dan alamat yang membalas 404 membuat tombolnya mati.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $this->actingAs(adminPeserta())
        ->get('/admin/orcha/penyewaan/5/bantu-bayar')
        ->assertOk()
        ->assertSee('Bantu bayar');
});

/*
 |--------------------------------------------------------------------------
 | Uang masuk dicatat DI halaman Bantu bayar — bukan di halaman lain
 |--------------------------------------------------------------------------
 |
 | Pertanyaan pemilik proyek 22 Des 2026, setelah memakai halaman ini:
 | "jika memilih transfer lalu upload bukti pembayarannya bagaimana?".
 | Jawaban sebelumnya: kembali ke halaman rinciannya — halaman terpanjang di
 | lemon, dibuka ulang hanya untuk enam medan yang kodenya sudah ada.
 |
 | Jalur unggah bukti dari sisi PENYEWA memang sengaja tidak ada: formulir
 | publiknya sudah dicabut di Orcha, karena bukti unggahan cuma klaim yang
 | tetap harus dicocokkan dengan mutasi rekening. Yang mencatat adalah admin
 | yang SUDAH melihat mutasinya — dan sekarang ia bisa melakukannya di layar
 | tempat ia baru saja mengirim nomor rekeningnya.
 */

test('uang masuk bisa dicatat dari halaman Bantu bayar, tanpa pindah layar', function () {
    Http::fake([
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*/penyewaan/5/pembayaran' => Http::response(['pesan' => 'Pembayaran dicatat.'], 201),
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('bukaFormulirBayar')
        ->assertSet('borangBayar', true)
        ->set('bayar.nominal', '300.000')
        ->set('bayar.bank_pengirim', 'Tunai')
        ->set('bayar.atas_nama_pengirim', 'Pak Budi')
        ->call('catatBayar')
        ->assertHasNoErrors()
        // Tertutup kembali: borang yang masih terbuka sesudah tersimpan
        // mengundang tombol Simpan ditekan dua kali, dan dua kali di sini
        // berarti dua baris uang masuk untuk satu transfer.
        ->assertSet('borangBayar', false);

    Http::assertSent(fn ($request) => str_contains($request->url(), '/penyewaan/5/pembayaran')
        // Titiknya dibuang sebelum dikirim — dikirim apa adanya, Orcha
        // menolaknya sebagai bukan-integer dan admin cuma membaca "gagal".
        && $request['nominal'] === 300000
        && $request['bank_pengirim'] === 'Tunai');
});

test('bukti transfer yang dilampirkan di Bantu bayar benar-benar ikut terkirim', function () {
    /*
     | Yang dijaga di sini BUKAN medannya ada di layar — itu penjaga lain —
     | melainkan berkasnya sampai ke Orcha sebagai multipart. Pola yang sudah
     | menggigit di repo ini: borang menerima berkasnya, propertinya terisi,
     | ujinya hijau, dan kirimannya tetap JSON tanpa satu pun berkas.
     */
    Http::fake([
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*/penyewaan/5/pembayaran' => Http::response(['pesan' => 'Pembayaran dicatat.'], 201),
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('bukaFormulirBayar')
        ->set('bayar.nominal', '450.000')
        ->set('bayar.bank_pengirim', 'BCA')
        ->set('bayar.atas_nama_pengirim', 'Pak Budi')
        ->set('buktiBayar', \Illuminate\Http\UploadedFile::fake()->createWithContent(
            'mutasi.jpg', 'isi-gambar-palsu'
        ))
        ->call('catatBayar')
        ->assertHasNoErrors();

    Http::assertSent(function ($request) {
        if (! str_contains($request->url(), '/penyewaan/5/pembayaran')) {
            return false;
        }

        $namaBagian = collect($request->data())->pluck('name')->all();

        return $request->isMultipart()
            && in_array('bukti', $namaBagian, true)
            && in_array('nominal', $namaBagian, true);
    });
});

test('borang catat bayar SATU sumber untuk dua layar, bukan dua salinan', function () {
    /*
     | Enam medan tentang UANG. Dua salinan yang menyimpang satu medan saja
     | berarti pembayaran tercatat berbeda tergantung dari layar mana admin
     | membukanya — dan yang menyimpang duluan selalu medan yang jarang
     | dipakai, jadi selisihnya baru ketahuan saat rekapnya tidak cocok.
     |
     | Penjaganya memeriksa INCLUDE-nya, bukan kemiripan teks: dua berkas
     | yang kebetulan masih sama hari ini tidak membuktikan apa pun tentang
     | putaran berikutnya.
     */
    $partial = 'livewire.pages.admin.orcha.penyewaan.partials.catat-bayar';

    foreach (['detail', 'bantu-bayar'] as $layar) {
        $isi = file_get_contents(
            resource_path("views/livewire/pages/admin/orcha/penyewaan/{$layar}.blade.php")
        );

        // Pesan tambahan SENGAJA tidak dipakai: toContain() membaca argumen
        // keduanya sebagai jarum KEDUA, bukan sebagai keterangan — penjaga
        // yang "menjelaskan dirinya" begitu justru mencari kalimatnya
        // sendiri di dalam blade dan merah tanpa sebab.
        expect($isi)->toContain("@include('{$partial}')");
    }

    // Dan sumbernya memang ADA — penjaga yang menunjuk berkas hilang lulus
    // hampa: @include-nya tetap tertulis, dan tertulis bukan terpasang.
    expect(file_exists(resource_path(
        'views/livewire/pages/admin/orcha/penyewaan/partials/catat-bayar.blade.php'
    )))->toBeTrue();

    // Pasangan PHP-nya ikut dipakai keduanya, bukan disalin.
    foreach (['OrchaPenyewaanDetail', 'OrchaSewaBantuBayar'] as $kelas) {
        $sumber = file_get_contents(
            app_path("Livewire/Pages/Admin/Orcha/Penyewaan/{$kelas}.php")
        );

        expect($sumber)->toContain('use MencatatPembayaranSewa;')
            // WithFileUploads tidak dibawa diam-diam oleh trait itu: medan
            // berkas yang tidak pernah terunggah adalah cacat yang muncul
            // sebagai "berkasnya kosong atau tidak terbaca".
            ->toContain('use WithFileUploads;');
    }
});

test('tombol "Catat pembayaran" tidak jadi tombol penuh KEDUA di layar yang sama', function () {
    /*
     | Satu tindakan utama per layar. Pada jalur DOKU "Buatkan tautannya"
     | sudah .is-utama; tombol ungu penuh kedua membuat keduanya berhenti
     | berarti — ketahuan dari potret 1280px, bukan dari uji.
     |
     | Tapi meredamnya TANPA syarat juga salah: saat rekening dan DOKU
     | sama-sama mati, mencatat uang adalah satu-satunya yang masih bisa
     | dikerjakan di halaman ini, dan satu-satunya jalan keluar tidak boleh
     | jadi yang paling tidak terlihat.
     */
    $sumber = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/bantu-bayar.blade.php')
    );

    $tanpaKomentar = preg_replace('/\{\{--.*?--\}\}/s', '', $sumber);

    expect($tanpaKomentar)
        ->toContain("{{ \$dokuHidup || \$rekening ? 'is-lembut' : 'is-utama' }}")
        // Dan bukan .is-utama yang diketik mati di tombolnya.
        ->not->toContain('class="dsb-tombol is-utama" wire:click="bukaFormulirBayar"');
});

test('jalan pulang ke rincian HANYA satu di halaman Bantu bayar', function () {
    /*
     | Dilaporkan pemilik proyek 22 Des 2026 dari layar sungguhan: "ada 2
     | button buka rinciannya". Keduanya menuju tempat yang sama, jadi yang
     | kedua tidak menambah satu pilihan pun — yang ditambahkannya pertanyaan
     | "apa bedanya", tepat saat admin membaca nomor rekening lewat telepon.
     |
     | Yang dijaga HTML-nya, bukan sumbernya: tombol yang muncul dua kali bisa
     | datang dari dua tempat berbeda di blade, dan penjaga yang menghitung
     | baris blade tidak melihat yang dirender @include.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('pilihCaraTautan', 'transfer')
        ->html();

    expect(substr_count($html, 'Buka rinciannya'))->toBe(1);

    // Dan yang tersisa yang di KEPALA: ia terlihat tanpa menggulir, sementara
    // yang di kaki mengajak pergi tepat sebelum "uangnya sudah masuk".
    // Jangkarnya tag pembukanya, bukan nama kelasnya: CSS layar ini inline,
    // jadi 'sw-ringkas' muncul lebih dulu di dalam <style> dan potongannya
    // berhenti sebelum satu baris markup pun lewat. Jebakan yang sama sudah
    // tiga kali menggigit di berkas ini.
    $kepala = substr($html, 0, strpos($html, '<div class="sw-ringkas">'));

    expect($kepala)->toContain('Buka rinciannya');
});

/*
 |--------------------------------------------------------------------------
 | Tautan DOKU yang sudah hidup tidak boleh hilang dari pandangan
 |--------------------------------------------------------------------------
 |
 | Dilaporkan pemilik proyek 22 Des 2026: "saat melakukan pembayaran lewat
 | doku kenapa gagal?". Yang terekam di basis data Orcha pada jam itu: satu
 | penyewaan, DUA baris PembayaranDoku dalam 48 detik. Yang pertama mati di
 | tengah panggilan DOKU (url kosong), yang kedua BERHASIL lengkap dengan url
 | — tapi prosesnya tetap melewati batas waktu 30 detik, jadi layar ini
 | menampilkan "Server Orcha tidak bisa dihubungi. Data belum tersimpan."
 |
 | Dua-duanya salah: datanya tersimpan, dan halaman bayarnya hidup. Dan
 | sampai putaran ini tidak ada satu pun tempat yang menyebutkannya, karena
 | GET /penyewaan/{id} memang belum memulangkan tagihan_doku.
 */

/** Jawaban Orcha untuk satu penyewaan, dengan tagihan DOKU yang masih hidup. */
function sewaDenganTagihanDoku(array $timpa = []): array
{
    return sewaUji(['tagihan_doku' => array_merge([
        'invoice' => 'SK-2212-ABC123-DP-417X',
        'url' => 'https://sandbox.doku.com/checkout/link/hidup',
        'jenis' => 'dp',
        'jenis_label' => 'Uang Muka (DP)',
        'nominal' => 150417,
        'nominal_teks' => 'Rp 150.417',
        'nominal_pokok' => 150000,
        'kode_unik' => 417,
        'metode' => 'QRIS',
        'metode_label' => 'QRIS (semua e-wallet & m-banking)',
        'kedaluwarsa_pada' => now()->addMinutes(25)->toIso8601String(),
    ], $timpa)]);
}

test('tautan DOKU yang masih hidup langsung tergambar, tanpa menekan apa pun', function () {
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaDenganTagihanDoku()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5]);

    $uji->assertSet('tagihanTautan.url', 'https://sandbox.doku.com/checkout/link/hidup')
        /*
         | Jalur DAN borangnya ikut disetel ke tagihan yang sedang tampil.
         |
         | Syarat pakai-ulang di Orcha adalah jenis, nominal, DAN channel yang
         | sama. Borang yang menunjuk jenis lain daripada tautan di bawahnya
         | membuat "Buatkan tautannya" melahirkan tagihan KEDUA yang juga bisa
         | dibayar — tepat tombol yang paling mungkin ditekan admin yang ragu.
         */
        ->assertSet('tautanCara', 'doku')
        ->assertSet('tautanJenis', 'dp')
        ->assertSet('tautanMetode', 'QRIS');

    // Dan angkanya terbaca di layar, bukan cuma ada di propertinya.
    expect($uji->html())->toContain('https://sandbox.doku.com/checkout/link/hidup')
        ->toContain('Rp 150.417');

    // Tidak satu pun permintaan pembuatan tagihan dikirim: yang tampil
    // dipulihkan dari jawaban Orcha, bukan dibuat ulang diam-diam.
    Http::assertNotSent(fn ($request) => str_contains($request->url(), '/bayar-doku'));
});

test('baris tanpa url TIDAK dipulihkan sebagai tautan siap kirim', function () {
    /*
     | Persis baris yang tertinggal pada 22 Des 2026 pukul 20:41:22: Orcha
     | menulis barisnya SEBELUM memanggil DOKU, jadi panggilan yang mati di
     | tengah meninggalkan "menunggu" tanpa url. Tidak ada uang yang bisa
     | masuk lewatnya dan tidak ada yang bisa dikirim darinya — menampilkannya
     | berarti menyodorkan tombol WhatsApp yang mengirim tautan kosong.
     |
     | Orcha sudah menyaringnya di sisi sana. Penjaga ini menjaga sisi SINI:
     | dua penyaring untuk satu cacat bukan pemborosan, karena yang satu bisa
     | dicabut orang yang tidak tahu yang lain ada.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaDenganTagihanDoku(['url' => null])]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->assertSet('tagihanTautan', [])
        // Jalurnya pun tidak dipaksa ke DOKU: tidak ada apa pun untuk ditunjuk.
        ->assertSet('tautanCara', '');
});

test('galat batas waktu menyebut bahwa tautannya BISA JADI sudah dibuat', function () {
    /*
     | Kalimat lamanya berhenti di "Data belum tersimpan" — dan pada kejadian
     | 22 Des 2026 itu tidak benar: tagihannya tersimpan lengkap dengan url.
     | Admin yang memercayai kalimat itu menekan lagi.
     |
     | Yang dijaga di sini bukan kata-katanya persis, melainkan bahwa pesannya
     | MENYEBUT kemungkinan itu dan menyuruh memeriksa dulu.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*/bayar-doku' => fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout'),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $uji = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('pilihCaraTautan', 'doku')
        ->call('buatkanTautan');

    $uji->assertDispatched('toast-error', function ($nama, $data) {
        $pesan = $data['message'] ?? '';

        return str_contains($pesan, 'SUDAH dibuat')
            && str_contains($pesan, 'buka lagi halaman ini');
    });
});

test('halaman Bantu bayar menyebut asal angkanya: pokok + kode unik', function () {
    /*
     | Pasangan penjaga yang sama di OrchaSewaBaruTest, untuk layar yang lain.
     | Keduanya ada dengan sengaja: kedua layar menggambar panel hasil yang
     | sama dari SATU partial, dan penjaga di satu layar saja akan hijau terus
     | kalau partial-nya lepas dari layar yang lain — justru kegagalan yang
     | paling mungkin, karena ia tidak mengubah apa pun di layar yang diuji.
     |
     | Dilaporkan pemilik proyek 22 Des 2026: "kenapa kode unik nya tidak
     | tampil?". Ruginya uang — keterangannya di penjaga OrchaSewaBaruTest.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaDenganTagihanDoku()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->html();

    // Tag pembuka LENGKAP, bukan nama kelasnya saja: gaya layar ini inline di
    // <body>, jadi nama kelas apa pun selalu muncul lebih dulu di <style>.
    expect($html)->toContain('<span class="lbl">Asalnya</span>')
        ->toContain('Rp 150.417')   // yang benar-benar ditransfer
        ->toContain('Rp 150.000')   // pokoknya
        ->toContain('+ 417')
        ->toContain('jangan dibulatkan')
        ->toContain('angka ini persis');
});

test('halaman Bantu bayar tidak mengarang kode unik yang tidak dikirim Orcha', function () {
    /*
     | "Rp 0 + kode unik 0" lebih buruk daripada diam: ia menyebut angka yang
     | tidak pernah ada, dan admin yang membacanya akan mencarinya di dasbor
     | DOKU. Tagihan tanpa kode unik adalah keadaan yang sah.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaDenganTagihanDoku([
            'kode_unik' => 0, 'nominal_pokok' => 150000, 'nominal_teks' => 'Rp 150.000',
        ])]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->html();

    expect($html)->toContain('https://sandbox.doku.com/checkout/link/hidup')
        ->not->toContain('<span class="lbl">Asalnya</span>');
});

test('tautan bayar di halaman Bantu bayar punya tombol salinnya sendiri', function () {
    /*
     | Dilaporkan pemilik proyek 22 Des 2026: "tombol salin url nya juga belum
     | ada". Tautan DOKU 97 huruf yang disorot setengah membuka halaman galat
     | di ponsel penyewa — dan yang menyorotnya tidak punya cara tahu.
     |
     | Tombolnya SEBARIS dengan tombol WhatsApp, keduanya .dsb-tombol: dua
     | tombol sebaris yang beda tinggi terbaca sebagai layar belum selesai,
     | dan itu salah satu dari tujuh angka yang diukur.
     */
    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => sewaDenganTagihanDoku()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->html();

    expect($html)->toContain('sw-salin-tautan')
        // Yang disalin TAUTANNYA, bukan pesan lain atau nomor rekening.
        ->toContain("salin('https:\\/\\/sandbox.doku.com\\/checkout\\/link\\/hidup')")
        ->toContain('Salin tautan')
        // Keduanya duduk di dalam bilah tautannya, bukan di baris sendiri.
        ->toContain('class="sw-hasil-bilah"');
});

test('halaman Bantu bayar juga membedakan "tidak menjawab" dari "tidak boleh"', function () {
    /*
     | Pasangan penjaga di OrchaSewaBaruTest, untuk layar yang lain. Keduanya
     | ada dengan sengaja: kedua layar memanggil endpoint angsuran yang sama
     | dan menampilkan hasilnya dengan markup sendiri-sendiri, jadi penjaga di
     | satu layar tidak mengatakan apa pun tentang layar yang lain.
     |
     | Dilaporkan pemilik proyek 22 Des 2026: "ketika memilih transfer termin
     | nya juga tidak muncul" — pada pesanan yang ternyata BOLEH diangsur.
     */
    Http::fake([
        // Angsuran lebih dulu: pola penyewaan berbintang di bawah ikut
        // menangkap alamat ini kalau ia didaftarkan lebih awal.
        '*/penyewaan/5/angsuran' => Http::response(['pesan' => 'meledak'], 500),
        '*/penyewaan/5*' => Http::response(['data' => sewaUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->html();

    // Potongan satu baris: kalimatnya dibungkus di sumber Blade.
    expect($html)->toContain('Pilihan cicilan belum bisa ditampilkan')
        ->toContain('Muat ulang halamannya')
        ->not->toContain('Cicilan — dibayar bertahap')
        ->not->toContain('Belum bisa dicicil');
});

test('halaman Bantu bayar menampilkan pilihan cicilan tanpa kotak "Yang ditagih" dipindah', function () {
    /*
     | Permintaan pemilik proyek 22 Des 2026: "jika total perkiraan di atas
     | 1jt maka termin muncul langsung ... walaupun admin belum pilih metode
     | pembayaran transfer atau doku nya".
     |
     | Dua keadaan bawaan ditegaskan karena keduanya yang disebut
     | permintaannya: kotak ditagih masih 'dp', dan jalur bayarnya belum
     | dipilih. Panel yang terbit hanya setelah salah satunya dipindah sama
     | saja tidak ada — admin tidak tahu ada yang harus dipindah.
     */
    Http::fake([
        '*/penyewaan/5/angsuran*' => Http::response(angsuranSewaBoleh()),
        '*/penyewaan/5*' => Http::response(['data' => sewaBesarUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $komponen = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->assertSet('tautanJenis', 'dp')
        ->assertSet('tautanCara', '');

    expect($komponen->html())
        /*
         | DUA cicilan, bukan tiga termin. Uang muka tidak dihitung sebagai
         | cicilan — "dp tidak di hitung sebagai cicilan", 22 Des 2026 — dan
         | angka inilah yang dibacakan admin lewat telepon.
         */
        ->toContain('Boleh dicicil sampai 2×.')
        ->toContain('Totalnya Rp 5.000.000.')
        // Nilai yang dikirim tetap jumlah TERMIN: satuan yang dipahami Orcha.
        ->toContain('pilihTermin(3)')
        // Lantainya ikut terbukti: "uang muka + 1 cicilan" tidak ditawarkan.
        ->not->toContain('pilihTermin(2)');
});

test('menekan terminnya di Bantu bayar ikut memindahkan yang ditagih ke cicilan', function () {
    /*
     | Akibat langsung dari panel yang terbit sendiri: kotaknya tidak lagi
     | tersentuh lebih dulu. Tanpa pemindahan ini layar menawarkan jadwal
     | cicilan sambil tetap menagih uang muka — dua jawaban berbeda untuk
     | satu pertanyaan, di layar yang sama.
     */
    Http::fake([
        '*/penyewaan/5/angsuran*' => Http::response(angsuranSewaBoleh()),
        '*/penyewaan/5*' => Http::response(['data' => sewaBesarUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('pilihTermin', 3)
        ->assertSet('cicilanTermin', 3)
        ->assertSet('tautanJenis', 'cicilan');
});

test('rencana yang berlaku disebut dalam CICILAN, bukan termin', function () {
    /*
     | Angka ini dibacakan ke penyewa ("jadi dicicil 2 kali ya pak") dan
     | dipakai judul dialog pembatalan. Menyebut 3 untuk rencana yang
     | cicilannya 2 berarti menjanjikan satu pembayaran yang tidak ada.
     |
     | Datang dari Orcha (jumlah_cicilan), tidak dikurangi sendiri di sini.
     */
    Http::fake([
        '*/penyewaan/5/angsuran*' => Http::response(angsuranSewaBoleh(['rencana' => [
            'id' => 9, 'jumlah_termin' => 3, 'jumlah_cicilan' => 2, 'catatan' => null,
            'termin' => [
                ['urutan' => 1, 'nominal' => 1_500_000, 'nominal_teks' => 'Rp 1.500.000',
                    'jatuh_tempo' => '2026-12-23', 'kurang' => 1_500_000, 'status' => 'menunggu'],
                ['urutan' => 2, 'nominal' => 1_750_000, 'nominal_teks' => 'Rp 1.750.000',
                    'jatuh_tempo' => '2027-01-06', 'kurang' => 1_750_000, 'status' => 'menunggu'],
                ['urutan' => 3, 'nominal' => 1_750_000, 'nominal_teks' => 'Rp 1.750.000',
                    'jatuh_tempo' => '2027-01-20', 'kurang' => 1_750_000, 'status' => 'menunggu'],
            ],
        ]])),
        '*/penyewaan/5*' => Http::response(['data' => sewaBesarUji()]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->set('tautanJenis', 'cicilan')
        ->html();

    expect($html)->toContain('Dicicil 2× — rencananya berlaku.')
        // Judul dialog pembatalan memakai angka yang SAMA.
        ->toContain('Batalkan rencana cicilan 2×?')
        ->not->toContain('Rencana 3×');
});

test('gaya rencana cicilan ADA di halaman Bantu bayar, dan di dalam <style>', function () {
    /*
     | Dua cacat sekaligus, keduanya lolos dari tujuh angka dan ketahuan dari
     | PNG-nya:
     |
     | 1. Aturan .sw-cicilan* dulu bersarang di .sw-baru, jadi markup yang
     |    SAMA PERSIS di halaman Bantu bayar tergambar telanjang — daftar
     |    bernomor "1. 2. 3." tanpa kartu, tanpa garis. Elemen tanpa gaya
     |    tidak menumpuk dan tidak melebar, jadi ketujuh angka melaporkannya
     |    BERSIH.
     | 2. Saat dipindahkan, bloknya tertempel SESUDAH </style> — dan seluruh
     |    isinya tercetak sebagai TEKS di puncak halaman, lengkap dengan
     |    komentarnya. Tetap tidak ada yang menumpuk; tetap "bersih".
     |
     | Penjaga ini memeriksa SUMBERNYA, bukan hasil render, karena yang
     | rusak susunan berkasnya: aturannya ada, tanpa awalan layar, dan
     | berada sebelum penutup <style>.
     */
    $sumber = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/penyewaan/partials/bayar-gaya.blade.php'
    ));

    expect($sumber)->toContain('.sw-cicilan-pilih')
        // TANPA awalan layar: itu yang membuatnya bisa dipakai dua halaman.
        ->not->toContain('.sw-baru .sw-cicilan');

    $posisiAturan = strpos($sumber, '.sw-cicilan-pilih');
    $posisiTutup = strpos($sumber, '</style>');

    expect($posisiAturan)->toBeLessThan($posisiTutup);

    // Dan halaman Bantu bayar benar-benar memuat berkas gayanya.
    $halaman = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/penyewaan/bantu-bayar.blade.php'
    ));

    expect($halaman)->toContain('partials.bayar-gaya');
});

/*
 |--------------------------------------------------------------------------
 | Pita "Pakai titipan" di halaman Bantu Bayar SEWA
 |--------------------------------------------------------------------------
 |
 | Diminta pemilik proyek 30 Des 2026: "pasang juga di bantu bayar sewa",
 | sesudah pitanya terpasang di Bantu Bayar pendaftaran trip pada hari yang
 | sama. Sebelum ini `saldo_pemesan` tidak pernah dibaca satu layar sewa pun,
 | padahal Orcha sudah mengirimkannya sejak 28 Des dan endpoint
 | POST /penyewaan/{p}/pakai-saldo sudah ada.
 |
 | Yang dirugikan admin yang lupa membuka rincian sewanya lebih dulu: tagihan
 | terbit sebesar uang muka penuh walaupun titipan penyewa cukup, dan penyewa
 | membayar uang yang sebenarnya sudah ia serahkan.
 |
 | Angkanya: sewa Rp 5.000.000, uang muka 30% = Rp 1.500.000.
 */

/** Sewa lima juta yang penyewanya punya titipan. */
function sewaTitipanUji(int $punya, ?int $muat = null): array
{
    $muat ??= $punya;
    $rp = fn (int $n) => 'Rp '.number_format($n, 0, ',', '.');

    return sewaBesarUji() + ['saldo_pemesan' => [
        'nominal' => $punya, 'nominal_teks' => $rp($punya),
        'jumlah' => $punya > 0 ? 1 : 0,
        'bisa_dipakai' => $muat, 'bisa_dipakai_teks' => $rp($muat),
    ]];
}

/**
 * Fake lengkap halaman Bantu Bayar sewa.
 *
 * Cabang /pakai-saldo DI ATAS cabang /penyewaan/5*: pola kedua ikut mencocok
 * jalur pertama, dan Http::fake memenangkan yang PERTAMA cocok. Terbalik,
 * uji "tombolnya menembak jalur sewa" lulus atas jawaban halaman detail.
 *
 * @param  array<string, mixed>  $sewa
 */
function fakeBantuSewa(array $sewa, ?int $tolak = null, ?array $sesudah = null): void
{
    Http::fake([
        '*/penyewaan/5/pakai-saldo' => $tolak
            ? Http::response(['message' => 'Tidak ada titipan yang bisa dipakai.'], $tolak)
            : Http::response(['pesan' => 'Titipan Rp 800.000 dipakai.', 'data' => []], 201),
        '*/penyewaan/5/angsuran*' => Http::response(angsuranSewaBoleh()),
        '*/penyewaan/5*' => $sesudah
            ? Http::sequence()
                ->push(['data' => $sewa])
                ->push(['data' => $sesudah])
                ->whenEmpty(Http::response(['data' => $sesudah]))
            : Http::response(['data' => $sewa]),
        '*/rujukan*' => Http::response(rujukanSewa()),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);
}

test('pita titipan di Bantu Bayar sewa menyebut kedua angkanya dan menawarkan tombolnya', function () {
    /*
     | DUA angka, dan bedanya menentukan: yang ia PUNYA dan yang MUAT di
     | pesanan ini. Titipan Rp 5 juta pada sisa Rp 800 ribu cuma bisa dipakai
     | Rp 800 ribu, dan kalimat yang menyebut angka pertama saja membuat admin
     | menjanjikan potongan yang akan ditolak server.
     |
     | "Penyewa", bukan "Pemesan": kata yang sama dengan sisa halamannya.
     */
    fakeBantuSewa(sewaTitipanUji(5_000_000, 800_000));

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->assertSee('Penyewa ini punya titipan')
        ->assertDontSee('Pemesan ini punya titipan')
        ->html();

    expect($html)->toContain('Rp 5.000.000')
        ->and($html)->toContain('Rp 800.000')
        // Tombolnya lewat pembungkus konfirmasi bersama, bukan wire:click
        // telanjang: titipan yang terpakai ke pesanan yang salah harus
        // dibatalkan satu per satu di Orcha.
        ->and($html)->toContain('data-action="pakaiTitipan"')
        ->and($html)->toContain('data-confirm="Ya, pakai titipan"')
        // Dialognya menyebut APA yang dipakai dan apa yang TIDAK terjadi.
        ->and($html)->toContain('Rp 800.000 dari titipan')
        ->and($html)->toContain('Tidak ada uang yang berpindah rekening');
});

test('tanpa titipan, pita di Bantu Bayar sewa tidak ada sama sekali', function () {
    // Pita kosong "tidak ada titipan" adalah satu baris yang harus dibaca
    // setiap kali untuk menyimpulkan tidak ada apa-apa.
    fakeBantuSewa(sewaTitipanUji(0));

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->assertDontSee('punya titipan')
        ->assertDontSee('data-action="pakaiTitipan"');
});

test('titipan sewa yang ADA tetapi tidak muat tetap DISEBUT, tanpa tombol', function () {
    /*
     | Pita yang lenyap tanpa sebab membuat admin mengira titipannya sudah
     | terpakai, lalu ia menjanjikan potongan yang tidak ada. Keadaan ini nyata:
     | sewa yang lunas atau dibatalkan memulangkan bisa_dipakai = 0 walaupun
     | titipannya utuh.
     */
    fakeBantuSewa(sewaTitipanUji(1_200_000, 0));

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->assertSee('Penyewa punya titipan')
        ->assertSee('tidak ada yang bisa dipakai di pesanan ini')
        ->html();

    expect($html)->toContain('Rp 1.200.000')
        ->and($html)->not->toContain('data-action="pakaiTitipan"');
});

test('titipan sewa receh di bawah Rp 1.000 tidak ditawarkan', function () {
    // Ambang yang SAMA dengan yang menolak di Orcha. Tombol yang pasti gagal
    // membuat yang menekannya menyimpulkan layarnya rusak.
    fakeBantuSewa(sewaTitipanUji(900));

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->assertDontSee('data-action="pakaiTitipan"')
        // Tetap disebut: uangnya memang ada.
        ->assertSee('Penyewa punya titipan');
});

test('menekan tombolnya menembak jalur SEWA, bukan jalur pendaftaran', function () {
    /*
     | Satu-satunya hal yang berbeda antara pita ini dan kembarannya di trip.
     | Salah jalur berarti 404 — atau, lebih buruk, titipan yang terpakai ke
     | pendaftaran bernomor sama.
     |
     | Badannya KOSONG: Orcha membaca nominal yang tidak dikirim sebagai
     | "sebanyak yang muat", dan itu satu-satunya bentuk yang ditawarkan di
     | sini. Mengirim angkanya sendiri berarti lemon ikut menghitung uang.
     */
    fakeBantuSewa(sewaTitipanUji(800_000));

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('pakaiTitipan')
        ->assertDispatched('order-updated');

    Http::assertSent(fn ($r) => $r->method() === 'POST'
        && str_contains($r->url(), '/penyewaan/5/pakai-saldo')
        && $r->data() === []);
});

test('pakai titipan sewa diperiksa ULANG di server, bukan cuma disembunyikan tombolnya', function () {
    /*
     | Dialog bukan pengaman dan tombol yang hilang juga bukan: muatan Livewire
     | bisa dikirim tanpa pernah melewati pita apa pun — dan titipannya bisa
     | habis terpakai dari layar lain semenit lalu.
     */
    fakeBantuSewa(sewaTitipanUji(0));

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('pakaiTitipan')
        ->assertDispatched('toast-error');

    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'pakai-saldo'));
});

test('penolakan Orcha atas titipan sewa sampai ke admin sebagai kalimat', function () {
    // Layar yang diam sesudah tombol ditekan membuat admin menekannya lagi.
    fakeBantuSewa(sewaTitipanUji(800_000), tolak: 422);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->call('pakaiTitipan')
        ->assertDispatched('toast-error')
        ->assertNotDispatched('order-updated');
});

test('sesudah titipan sewa dipakai, jenis yang ditagih dihitung ULANG', function () {
    /*
     | siapkanJalur() hanya jalan sekali seumur halaman. Tanpa penanda
     | sarankanJenisLagi, pilihan admin tertinggal di saran yang dibuat SEBELUM
     | titipannya masuk — dan yang paling merugikan: titipan menutup seluruh
     | uang muka, sarannya berubah jadi pelunasan, dan pil yang masih menunjuk
     | "uang muka" menagih angka untuk keadaan yang sudah lewat.
     */
    $sesudah = sewaTitipanUji(0);
    $sesudah['tagihan']['sudah'] = 1_500_000;
    $sesudah['tagihan']['sudah_teks'] = 'Rp 1.500.000';
    $sesudah['tagihan']['sisa'] = 3_500_000;
    $sesudah['tagihan']['sisa_teks'] = 'Rp 3.500.000';
    $sesudah['tagihan']['jenis_disarankan'] = 'pelunasan';

    fakeBantuSewa(sewaTitipanUji(1_500_000), sesudah: $sesudah);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->assertSet('tautanJenis', 'dp')
        ->call('pakaiTitipan')
        ->assertSet('tautanJenis', 'pelunasan');
});

test('jenis yang DIPILIH admin tidak ditimpa saran sesudah titipan sewa dipakai', function () {
    /*
     | 'sebagian' dan 'cicilan' keputusan admin, bukan saran. Menimpanya berarti
     | nominal yang baru saja ia ketik ditagihkan sebagai hal lain.
     */
    /*
     | TANPA Http::sequence, dan itu bukan kemalasan: set() memicu satu render
     | sendiri, jadi jawaban "sesudah" sudah habis sebelum tombolnya ditekan —
     | pakaiTitipan() lalu ditolak penjaganya sendiri dan ujinya hijau tanpa
     | pernah menyentuh yang dijaga. Terbukti 30 Des 2026: menambahkan
     | 'sebagian' ke daftar saran TIDAK memerahkan bentuk lama uji ini.
     |
     | Sarannya 'pelunasan' sepanjang waktu; yang diuji bahwa saran itu TIDAK
     | dipakai karena admin sudah memilih sendiri.
     */
    $sewa = sewaTitipanUji(1_500_000);
    $sewa['tagihan']['jenis_disarankan'] = 'pelunasan';

    fakeBantuSewa($sewa);

    Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->set('tautanJenis', 'sebagian')
        ->call('pakaiTitipan')
        ->assertDispatched('order-updated')
        ->assertSet('tautanJenis', 'sebagian');
});

test('kalau seluruh titipan sewanya muat, angkanya disebut SEKALI', function () {
    /*
     | Terpotret di pratinjau 1280px halaman trip: "punya titipan Rp 1.750.000
     | yang belum dipakai — Rp 1.750.000 muat di pesanan ini". Satu angka uang
     | yang sama dua kali dalam satu kalimat membuat pembacanya berhenti
     | mencari bedanya.
     |
     | Dihitung DI DALAM kalimatnya lewat DOMXPath, bukan atas seluruh HTML:
     | angkanya juga ada di data-text dialog dan di wire:snapshot, jadi
     | substr_count atas halaman penuh tidak bisa menjawab pertanyaan ini.
     */
    fakeBantuSewa(sewaTitipanUji(1_750_000));

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->html();

    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    libxml_clear_errors();

    $kalimat = (new DOMXPath($dom))->query(
        '//*[contains(@class, "pb-titipan")]//*[contains(@class, "pb-pita-utama")]'
    );

    expect($kalimat->length)->toBe(1);
    expect(substr_count($kalimat->item(0)->textContent, 'Rp 1.750.000'))->toBe(1);
});

test('uang muka sewa yang terbantu titipan menyebut ASAL angkanya, bukan total sewanya', function () {
    /*
     | Baris kecil di bawah angka yang ditagih dulu satu kalimat untuk semua
     | keadaan uang muka — "dari Rp 5.000.000", yaitu total sewanya. Benar
     | selama angkanya memang persentase dari total; salah begitu yang ditagih
     | KEKURANGAN uang muka, karena Rp 800.000 bukan bagian dari Rp 5.000.000
     | melainkan sisa dari Rp 1.500.000.
     |
     | Angka pembanding yang salah membuat admin menjelaskan asal-usul yang
     | keliru ke penyewa yang sedang menunggu di telepon.
     */
    $sewa = sewaTitipanUji(0);
    $sewa['tagihan']['sudah'] = 700_000;
    $sewa['tagihan']['sudah_teks'] = 'Rp 700.000';
    $sewa['tagihan']['sisa'] = 4_300_000;
    $sewa['tagihan']['sisa_teks'] = 'Rp 4.300.000';

    fakeBantuSewa($sewa);

    $html = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->html();

    // Kekurangan uang mukanya: 1.500.000 − 700.000.
    expect($html)->toContain('Rp 800.000')
        ->and($html)->toContain('uang mukanya Rp 1.500.000, sudah masuk Rp 700.000')
        ->and($html)->not->toContain('dari Rp 5.000.000');
});

test('pesan transfer sewa menyebut kekurangan uang muka sebagai kekurangan, bukan persen', function () {
    /*
     | Yang membaca pesan ini PENYEWA, dan ia tidak punya cara memeriksanya.
     | Bentuk lamanya "Uang mukanya 30% = Rp 800.000" — dan Rp 800.000 bukan
     | 30% dari apa pun; ia kekurangan uang muka sesudah titipan membantu.
     */
    $sewa = sewaTitipanUji(0);
    $sewa['tagihan']['sudah'] = 700_000;
    $sewa['tagihan']['sudah_teks'] = 'Rp 700.000';
    $sewa['tagihan']['sisa'] = 4_300_000;
    $sewa['tagihan']['sisa_teks'] = 'Rp 4.300.000';

    fakeBantuSewa($sewa);

    $pesan = Livewire::actingAs(adminPeserta())
        ->test(OrchaSewaBantuBayar::class, ['penyewaan' => 5])
        ->instance()
        ->pesanTransferTautan();

    expect($pesan)->toContain('Uang mukanya Rp 1.500.000, sudah masuk Rp 700.000, jadi yang ditransfer Rp 800.000.')
        ->and($pesan)->not->toContain('30% = Rp 800.000');
});

test('pita titipan dan kalimatnya SATU sumber untuk dua layar, bukan dua salinan', function () {
    /*
     | Pita yang sama dipasang di Bantu Bayar trip dan sewa pada hari yang
     | sama. Dua salinan yang lahir berjarak sehari sudah cukup untuk berbeda,
     | dan yang berbeda di sini WARNANYA — satu-satunya hal yang memberi tahu
     | admin bahwa pita itu sebuah tawaran, bukan angka final (biru) dan bukan
     | penahan (kuning).
     |
     | Diperiksa dari SUMBERNYA, karena yang dijaga susunan berkasnya: logika
     | di satu trait, gaya di satu berkas gaya bersama.
     */
    $sewa = file_get_contents(app_path(
        'Livewire/Pages/Admin/Orcha/Penyewaan/OrchaSewaBantuBayar.php'
    ));
    $trip = file_get_contents(app_path(
        'Livewire/Pages/Admin/Orcha/Pendaftaran/OrchaPendaftaranBantuBayar.php'
    ));

    // Keduanya MEMAKAI traitnya, dan tidak satu pun menulis ulang kalimatnya.
    expect($sewa)->toContain('use MemakaiTitipanPemesan;')
        ->and($trip)->toContain('use MemakaiTitipanPemesan;')
        ->and($sewa)->not->toContain('punya titipan')
        ->and($trip)->not->toContain('punya titipan');

    // Gayanya di berkas gaya BERSAMA, bukan di salah satu halaman.
    $gaya = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/penyewaan/partials/bayar-gaya.blade.php'
    ));
    $halamanTrip = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pendaftaran/bantu-bayar.blade.php'
    ));

    /*
     | Jarumnya menyertakan KARAKTER SESUDAH nama kelasnya — '{', ' .', '.is-'.
     | Tanpa itu toContain lolos atas '.pb-pita.pb-titipan-X', yaitu persis
     | bentuk yang dipakai untuk membuktikan penjaga ini menggigit; terukur
     | 30 Des 2026: mengganti seluruh 'pb-titipan' jadi 'pb-titipan-X' di
     | berkas gayanya TIDAK memerahkan bentuk pertama uji ini.
     */
    expect($gaya)->toContain('.sw-ditagih-ket.pb-pita.pb-titipan {')
        ->and($gaya)->toContain('.pb-pita.pb-titipan .pb-titipan-aksi {')
        ->and($gaya)->toContain('.pb-pita.pb-titipan.is-mati')
        // Tanpa awalan layar: .pb-bantu-halaman tidak ada di halaman sewa.
        ->and($gaya)->not->toContain('.pb-bantu-halaman .sw-ditagih-ket.pb-pita.pb-titipan')
        ->and($halamanTrip)->not->toContain('background: #f0fdfa');

    expect(strpos($gaya, '.sw-ditagih-ket.pb-pita.pb-titipan {'))
        ->toBeLessThan(strpos($gaya, '</style>'));
});
