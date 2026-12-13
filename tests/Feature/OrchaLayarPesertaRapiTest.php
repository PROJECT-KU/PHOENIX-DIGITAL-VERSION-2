<?php

use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * Tata letak layar formulir Peserta — kartu "Isi Banyak Nama Sekaligus" dan
 * kartu "Nama Peserta".
 *
 * Lahir dari dua tangkapan layar pemilik proyek dengan satu permintaan:
 * "rapi dan menarik serta clean, pastikan jangan ada space kosong". Yang
 * ditemukan saat itu, dan yang dijaga di sini:
 *
 *   1. <input type="file"> bawaan peramban ("Choose File / no file selected")
 *      — satu-satunya benda di kartu itu yang tidak berbahasa dsb-*.
 *   2. Kaki kedua blok berisi tombol selebar isinya saja; sisa barisnya petak
 *      putih selebar dua pertiga blok.
 *   3. Dasar kedua blok tidak rata, jadi blok yang lebih pendek berakhir
 *      dengan lubang.
 *   4. Baris judul kolom cuma menyebut dua dari lima kolom; sel judul yang
 *      lain kosong, dan kolom L/P tidak menyatakan sedang menanyakan apa.
 *   5. Penanda riwayat kesehatan DIKOSONGKAN untuk yang belum mengisi —
 *      terukur sebagai wadahKosong 27x24 di 390px.
 *
 * Yang dijaga BENTUKNYA, bukan sekadar keberadaan teksnya: tiap satu bentuk
 * ini sudah pernah kembali sendiri begitu layarnya disentuh lagi.
 *
 * Catatan jebakan Pest: fungsi di berkas uji bersifat GLOBAL, jadi namanya
 * diberi akhiran yang khas berkas ini. Nama yang bertabrakan mematikan
 * SELURUH suite dengan "Cannot redeclare function".
 */
function adminLayarPeserta(): User
{
    $role = Role::create(['name' => 'uji-ps-'.uniqid(), 'description' => 'Peran uji layar peserta']);

    foreach (['akses_orcha', 'view_orcha_kesehatan'] as $nama) {
        $satu = Permission::firstOrCreate(['name' => $nama],
            ['display_name' => $nama, 'group' => 'orcha', 'description' => 'uji']);
        $role->permissions()->attach($satu->id);
    }

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

function barisLayarPeserta(array $ubah = []): array
{
    return array_merge([
        'id' => 21, 'kode' => 'OT-0112-PSRAPI', 'nama' => 'Bu Sri Wahyuni',
        'whatsapp' => '081234567890', 'email' => null,
        'jumlah_peserta' => 4, 'pendamping_gratis' => 0, 'peserta_dibayar' => 4,
        'peserta' => [
            ['nama' => 'Budi Santoso', 'titik_jemput' => 'Terminal Giwangan'],
            ['nama' => 'Hafid', 'titik_jemput' => 'Klaten'],
        ],
        'peserta_belum_isi' => ['Hafid'],
        'peserta_belum_isi_tautan' => [],
        'kelamin_kesehatan' => [],
        'kesehatan_terisi' => 1, 'kesehatan_lengkap' => false,
        'jumlah_riwayat_kesehatan' => 1,
        'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo',
            'titik_jemput' => ['Terminal Giwangan', 'Klaten']],
        'nama_paket' => 'Open Trip Bromo',
        'tanggal_berangkat' => now()->addDays(20)->toDateString(),
        'titik_jemput' => 'Terminal Giwangan',
        'status' => 'baru', 'status_label' => 'Baru',
        'dibuat_pada' => now()->toIso8601String(),
        'tagihan' => [
            'total' => 8000000, 'total_teks' => 'Rp 8.000.000',
            'sudah' => 0, 'sudah_teks' => 'Rp 0',
            'sisa' => 8000000, 'sisa_teks' => 'Rp 8.000.000', 'lunas' => false,
        ],
        'pembayaran' => [], 'pembatalan' => null, 'tagihan_doku' => null,
    ], $ubah);
}

function palsukanLayarPeserta(array $ubah = []): void
{
    Http::fake([
        '*/rujukan*' => Http::response(['data' => [
            'status_pendaftaran' => ['baru' => 'Baru'],
            'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)'],
            'pembayaran' => ['pelunasan_hari_sebelum' => 5],
            'paket_wisata' => [],
            'doku' => ['aktif' => false, 'metode' => []],
        ]]),
        '*/pendaftaran/21' => Http::response(['data' => barisLayarPeserta($ubah)]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);
}

function layarPesertaRapi(array $ubah = []): string
{
    palsukanLayarPeserta($ubah);

    return test()->actingAs(adminLayarPeserta())
        ->get('/admin/orcha/pendaftaran/21/peserta')
        ->assertOk()
        ->getContent();
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
});

test('memilih berkas memakai kotak sendiri, bukan input file bawaan peramban', function () {
    /*
     | Bentuk bawaan menampilkan "Choose File | no file selected": tingginya
     | ditentukan peramban, tulisannya bahasa Inggris, dan di Safari bentuknya
     | lain lagi. Di tengah kartu yang semua isinya berbahasa dsb-* dan
     | berbahasa Indonesia, dialah satu-satunya yang terbaca sebagai benda
     | asing — dan itu yang pertama ditunjuk pemilik proyek.
     */
    $html = layarPesertaRapi();

    expect($html)->toContain('class="ps-unggah"');
    expect($html)->toContain('Pilih berkas dari komputer');

    // Yang bawaan benar-benar hilang, bukan cuma tertimpa yang baru.
    expect($html)->not->toContain('type="file" class="dsb-isian"');
});

test('input berkas yang asli TETAP ada dan tetap bisa difokus, cuma disembunyikan', function () {
    /*
     | Kotaknya cuma label. Kalau input aslinya ikut dibuang atau diberi
     | display:none, tombolnya jadi hiasan: dialog berkas tidak pernah
     | terbuka, dan yang memakai papan tunci tidak bisa mencapainya sama
     | sekali. Disembunyikan dengan 1x1 transparan — bukan display:none,
     | bukan visibility:hidden.
     */
    $html = layarPesertaRapi();

    expect($html)->toMatch('/<input type="file" class="ps-unggah-asli"[^>]*wire:model="berkasPeserta"/');
    expect($html)->toContain('.ps-unggah-asli { position: absolute; width: 1px; height: 1px; opacity: 0; }');
    expect($html)->not->toMatch('/\.ps-unggah-asli\s*\{[^}]*display:\s*none/');
});

test('kaki kedua blok satu bar: keterangan di kiri, tombol didorong ke kanan', function () {
    /*
     | Bentuk lama: tombol berdiri sendiri selebar isinya, sisa barisnya
     | kosong. Itulah "space kosong" yang dikeluhkan. Terukur sesudah
     | diperbaiki: sisa ruang di kanan tiap bar = 1px di 390/768/1280/1470.
     */
    $html = layarPesertaRapi();

    expect($html)->toMatch('/\.ps-blok-kaki\s*\{[^}]*border:\s*1px solid var\(--dsb-tepi\)/');
    expect($html)->toContain('.ps-blok-kaki > .dsb-tombol { margin-left: auto; flex-shrink: 0; }');

    // Keterangannya DULU, tombolnya SESUDAH — kalau terbalik, margin-left:auto
    // tidak punya apa-apa untuk didorong dan barnya kosong lagi di kanan.
    expect($html)->toMatch('/class="ps-blok-kaki">\s*<span class="ps-blok-ket">.*?Ambil namanya/s');
    expect($html)->toMatch('/class="ps-blok-kaki">.*?<span class="ps-blok-ket">.*?Unduh contoh berkasnya/s');
});

test('yang meratakan dasar kedua blok adalah kotak tempelannya, BUKAN kaki yang ditambat', function () {
    /*
     | Menambat kaki (margin-top:auto) sudah pernah dicoba dan ditolak: lubang
     | tidak hilang, cuma pindah ke TENGAH blok yang lebih pendek — dan lubang
     | di tengah terbaca seperti ada yang gagal dimuat.
     |
     | Kotak tempelan yang memanjang tidak meninggalkan lubang apa pun; ia
     | justru jadi lebih lapang. Terukur: bedaDasar kedua blok 0px di 1024,
     | 1280, dan 1470.
     */
    $html = layarPesertaRapi();

    expect($html)->toContain('.ps-blok .orcha-tempel { flex: 1 1 auto; }');
    expect($html)->not->toMatch('/\.ps-blok-kaki\s*\{[^}]*margin-top:\s*auto/');
});

test('tiap kolom daftar punya judulnya — termasuk L/P dan kolom yang muncul saat membagi bus', function () {
    /*
     | Sebelumnya cuma "Nama peserta" dan "Titik jemput" yang berjudul. Dua sel
     | judul di depan dibiarkan kosong, dan kolom L/P tidak berjudul sama
     | sekali — sehingga pilihan "L / P?" di bawahnya tidak menyatakan sedang
     | menanyakan apa. Pada rombongan 120 orang itu kolom yang paling sering
     | salah diisi.
     */
    $html = layarPesertaRapi();

    foreach (['>No<', '>Nama peserta<', '>Titik jemput<', '>L / P<', '>Aksi<'] as $judul) {
        expect($html)->toContain($judul);
    }

    // Bus/Kursi/Kamar baru muncul bersama kolomnya, tidak sebelum itu.
    expect($html)->not->toContain('<span class="orcha-label-kecil">Bus</span>');
});

test('judul Bus, Kursi, dan Kamar ikut muncul begitu pembagian menyala', function () {
    /*
     | Uji tersendiri, bukan lanjutan uji di atas: Http::fake() yang dipanggil
     | kedua kali TIDAK menggantikan stub pertama untuk pola yang sama, jadi
     | dua keadaan dalam satu uji diam-diam memakai muatan yang sama. Jebakan
     | ini sudah tercatat di OrchaAngsuranSelesaiTest.
     |
     | Kolomnya menyala sendiri karena pendaftaran ini sudah punya pembagian —
     | yang membuka rombongan yang sudah dibagi tidak boleh melihat
     | pembagiannya lenyap.
     */
    $dibagi = layarPesertaRapi(['peserta' => [
        ['nama' => 'Budi Santoso', 'titik_jemput' => 'Klaten', 'bus' => 'Bus 1', 'kursi' => '12', 'kamar' => 'K3'],
    ]]);

    foreach (['>Bus<', '>Kursi<', '>Kamar<'] as $judul) {
        expect($dibagi)->toContain($judul);
    }
});

test('judul kolom sejajar PERSIS dengan kolom datanya', function () {
    /*
     | Padding mendatar baris judul harus sama dengan .orcha-baris-peserta
     | (.6rem). Dulu 2px, dan terukur judulnya mulai 8px di kiri kolom
     | datanya — cukup untuk membuat "Titik jemput" tampak menaungi kolom nama
     | di sebelahnya. Sesudah disamakan: geser=[0,0,0,0,0,0] di 1024/1280/1470.
     */
    expect(layarPesertaRapi())->toContain('.ps-kepala-kolom { padding: 0 .6rem 7px;');
});

test('penanda riwayat kesehatan tidak pernah meninggalkan sel kosong', function () {
    /*
     | Dulu selnya dibiarkan kosong untuk yang belum mengisi: terukur
     | wadahKosong=2 (kotak 27x24) di 390px. Lebih buruk daripada sekadar
     | lubang — sel kosong di kolom selebar 1,7rem tidak bisa dibedakan dari
     | kolom yang salah dibaca.
     |
     | Tiga keadaan sekarang kelihatan: sudah masuk, belum, dan kursi yang
     | belum ada namanya.
     */
    $html = layarPesertaRapi();

    expect($html)->toContain('orcha-tanda-sehat');                 // Budi: sudah
    expect($html)->toContain('Data kesehatannya belum masuk.');    // Hafid: belum
    expect($html)->toContain('Kursi yang belum ada namanya.');     // baris pelengkap

    // Cipnya punya latar, dan itu yang membuat alat ukur berhenti menyebutnya
    // petak kosong — ikon Bootstrap menggambar lewat ::before, jadi tidak
    // punya teks yang bisa dilihat pemeriksa isi.
    expect($html)->toContain('.ps-peserta .ps-tanda-belum { background: #f1f5f9;');
});

test('baris peserta berbentuk kartu sampai KARTUNYA cukup lebar, bukan sampai LAYARNYA cukup lebar', function () {
    /*
     | Alasan bentuk kartunya tetap sama: pada lebar sempit kolom titik jemput
     | tinggal 126px sedangkan "Terminal Giwangan" butuh 184px — terukur, dan
     | titik jemput yang terbaca separuh adalah titik jemput yang salah
     | dipilih, lalu sopir berhenti di tempat yang bukan tempatnya.
     |
     | Yang berubah PATOKANNYA: dulu @media 991.98px (lebar layar), sekarang
     | @container (lebar kartu). Keduanya tidak sebanding di panel ini — bilah
     | samping 300px baru muncul pada 1200px, jadi kartu di layar 1200px
     | (808px) lebih sempit daripada kartu di layar 1100px (1008px). @media
     | memberi bentuk tabel kepada yang sempit dan bentuk kartu kepada yang
     | lebar: persis terbalik. Itu yang membuat kolom Kamar dan Aksi terlempar
     | ke baris kedua sementara baris judulnya patah di tempat berbeda.
     |
     | Dua ambang karena dua jumlah kolom: enam kolom butuh 628px, sembilan
     | kolom (dengan pembagian bus & kamar) butuh 864px.
     */
    $html = layarPesertaRapi();

    // Bentuk bawaannya kartu — baris judul baru muncul bersama bentuk tabel.
    expect($html)->toContain('.ps-peserta .ps-kepala-kolom { display: none; }');
    expect($html)->toContain('@container daftar-peserta (min-width: 820px)');
    expect($html)->toContain('@container daftar-peserta (min-width: 880px)');

    // Kelas tampil/sembunyi berbasis lebar LAYAR tidak boleh kembali: itulah
    // patokan yang salah di panel berbilah-samping ini.
    expect($html)->not->toContain('d-none d-lg-flex ps-kepala-kolom');

    // Tidak ada sisa kelas md di daftarnya: satu saja yang tertinggal membuat
    // kolomnya patah di tempat yang berbeda dari judulnya.
    expect($html)->not->toContain('col-md-');
    expect($html)->not->toContain('d-md-flex');
});

test('ikon pembuka kalimat ditambat ke baris pertama, tidak mengapung di tengah paragraf', function () {
    /*
     | Anak lentur setinggi kotak menaruh glifnya di tengah tinggi, sehingga
     | pada paragraf empat baris ikonnya mengapung jauh dari kata pertama yang
     | ditunjuknya. Cacat yang sama sudah diperbaiki dengan cara ini di kartu
     | Peserta halaman detail. Terukur sesudahnya: selisih ikonTop dengan
     | baris pertama = -1px di 390/768/1280/1470.
     */
    expect(layarPesertaRapi())->toMatch(
        '/\.ps-petunjuk > i\.bi,\s*\.ps-catatan-isi > i\.bi\s*\{[^}]*align-self:\s*flex-start/'
    );
});

test('contoh isi berkas tidak memotong nama kolomnya di layar sempit', function () {
    /*
     | Tiga kolom di 320px menyisakan 54px per kolom, dan nama kolomnya sendiri
     | yang terpotong: "Menggantikan" butuh 83px. Padahal justru nama kolom
     | itulah seluruh guna contoh ini — tabel yang judulnya terpotong
     | mengajarkan bentuk berkas yang salah.
     */
    $html = layarPesertaRapi();

    expect($html)->toContain('data-k="Menggantikan"');
    expect($html)->toContain("content: attr(data-k) ':';");

    /*
     | Dan aturan sempitnya harus berada SESUDAH aturan dasarnya.
     |
     | Kekhususannya sama, jadi yang belakangan menang. @media yang ditulis
     | lebih dulu kalah tanpa galat apa pun — cacat yang sudah benar-benar
     | terjadi di berkas tetangga (.pd-tautan-isi) sesi ini juga.
     */
    $dasar = strpos($html, '.ps-contoh-baris > span { overflow: hidden;');
    $sempit = strpos($html, '.ps-contoh-baris.is-judul { display: none; }');
    expect($dasar)->toBeInt();
    expect($sempit)->toBeInt();
    expect($sempit)->toBeGreaterThan($dasar);
});

test('hanya ADA SATU tombol simpan di layar ini', function () {
    /*
     | Pemilik proyek menanyakannya langsung: "button simpan kenapa ada 2?".
     |
     | Dulu ada salinan di kepala halaman, dengan alasan rombongan empat puluh
     | orang: admin yang mengoreksi satu nama di baris ketiga tidak perlu
     | menggulung ke dasar daftar. Alasan itu sudah dijawab oleh hal lain —
     | .ps-kaki memakai position:sticky, jadi tombolnya memang sudah menempel
     | di dasar layar sepanjang penggulungan. Yang tersisa cuma dua tombol
     | berwarna penuh yang terlihat bersamaan, dan aturan proyek ini tegas:
     | satu layar satu tindakan utama.
     */
    $html = layarPesertaRapi();

    expect(substr_count($html, 'wire:click="simpan"'))->toBe(1);

    // Dan yang satu itu memang yang di kaki daftar yang menempel.
    expect($html)->toMatch('/class="ps-kaki".*?wire:click="simpan"/s');
    expect($html)->toContain('position: sticky; bottom: 0;');
});
