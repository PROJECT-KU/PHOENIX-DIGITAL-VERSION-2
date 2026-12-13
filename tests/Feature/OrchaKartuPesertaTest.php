<?php

use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * Tata letak kartu "Peserta & Titik Jemput".
 *
 * Lahir dari satu tangkapan layar pemilik proyek: kartu selebar layar yang
 * isinya berkerumun di kiri. Alamat pengisian kesehatan sepertiga lebar
 * dengan tombolnya terlempar ke tepi kanan, baris peserta berisi dua kata di
 * kiri dan satu lencana di kanan, kalimat penunjuk menempel ke baris di
 * atasnya, dan dua tombol direntangkan masing-masing separuh kartu — salah
 * satunya tombol MATI yang tidak bisa ditekan.
 *
 * Tiap uji di sini menyebut cacat yang ditutupnya. Yang dijaga bentuknya,
 * karena bentuk itulah yang berulang kali kembali sendiri saat kartunya
 * disentuh lagi.
 */
function adminKartuPeserta(bool $bolehKesehatan = true): User
{
    // Ditulis ulang, tidak meminjam berkas uji lain, supaya berkas ini bisa
    // dijalankan sendirian dengan --filter.
    $role = Role::create(['name' => 'uji-kartu-'.uniqid(), 'description' => 'Peran uji kartu peserta']);

    $izin = $bolehKesehatan ? ['akses_orcha', 'view_orcha_kesehatan'] : ['akses_orcha'];

    foreach ($izin as $nama) {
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

function barisKartuPeserta(array $ubah = []): array
{
    return array_merge([
        'id' => 11, 'kode' => 'OT-0112-KARTU1', 'nama' => 'Bu Sri Wahyuni',
        'whatsapp' => '081234567890', 'email' => null,
        'jumlah_peserta' => 1, 'pendamping_gratis' => 0, 'peserta_dibayar' => 1,
        'peserta' => [['nama' => 'abc', 'titik_jemput' => 'Jogja']],
        'jemput_per_titik' => [], 'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false,
        'peserta_belum_isi' => ['abc'],
        'peserta_belum_isi_tautan' => ['abc' => 'https://orcha.test/riwayat-kesehatan?kode=OT-0112-KARTU1&peserta=abc'],
        'jumlah_riwayat_kesehatan' => 0,
        'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo', 'titik_jemput' => []],
        'nama_paket' => 'Open Trip Bromo',
        'tanggal_berangkat' => now()->addDays(20)->toDateString(),
        'hari_ke_berangkat' => 20, 'pengingat_pelunasan_pada' => null,
        'titik_jemput' => 'Jogja', 'catatan' => null, 'catatan_internal' => null,
        'status' => 'baru', 'status_label' => 'Baru',
        'riwayat_penggantian' => [], 'surat_penggantian' => null, 'surat_penggantian_pada' => null,
        'tautan_kesehatan' => 'https://orcha.test/riwayat-kesehatan?kode=OT-0112-KARTU1',
        'dibuat_pada' => now()->toIso8601String(),
        'tagihan' => [
            'total' => 8000000, 'total_teks' => 'Rp 8.000.000',
            'sudah' => 0, 'sudah_teks' => 'Rp 0',
            'sisa' => 8000000, 'sisa_teks' => 'Rp 8.000.000',
            'dp' => 2000000, 'dp_teks' => 'Rp 2.000.000', 'dp_persen' => 25,
            'lunas' => false, 'jenis_disarankan' => 'dp',
        ],
        'pembayaran' => [], 'pembatalan' => null, 'tagihan_doku' => null,
    ], $ubah);
}

function palsukanKartuPeserta(array $ubah = []): void
{
    Http::fake([
        '*/rujukan*' => Http::response(['data' => [
            'status_pendaftaran' => ['baru' => 'Baru'],
            'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)'],
            'pembayaran' => ['pelunasan_hari_sebelum' => 5],
            'paket_wisata' => [],
            'doku' => ['aktif' => false, 'metode' => []],
        ]]),
        '*/pendaftaran/11' => Http::response(['data' => barisKartuPeserta($ubah)]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);
}

function layarKartuPeserta(array $ubah = [], bool $bolehKesehatan = true): string
{
    palsukanKartuPeserta($ubah);

    return test()->actingAs(adminKartuPeserta($bolehKesehatan))
        ->get('/admin/orcha/pendaftaran/11')
        ->assertOk()
        ->getContent();
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
});

test('alamat pengisian MENGISI barisnya, tombolnya duduk di dalam kotak yang sama', function () {
    /*
     | Bentuk lama: alamat di kiri, tombol di kanan, justify-content:
     | space-between. Alamatnya cuma sepertiga lebar kartu, jadi dua pertiga
     | sisanya lubang — di kartu yang justru paling sering dibuka saat
     | rombongannya besar.
     */
    $html = layarKartuPeserta();

    // Markah, bukan nama kelas telanjang: namanya juga tertulis di blok
    // <style> halaman yang sama. Jebakan yang sudah tercatat di OrchaSaldoTest.
    expect($html)->toContain('class="pd-tautan-isi"');

    // Alamatnya, lalu tombol-tombolnya, DI DALAM kotak yang sama.
    expect($html)->toMatch(
        '/class="pd-tautan-isi">.*?<code>.*?riwayat-kesehatan.*?<\/code>.*?Lihat.*?Kirim ulang.*?<\/div>/s'
    );

    // Bentuk lama benar-benar hilang, bukan cuma tertimpa yang baru.
    expect($html)->not->toContain('orcha-btn orcha-btn-lembut orcha-btn-kecil');
});

test('apa yang harus diisi peserta disebut DI LAYAR, bukan cuma di dalam pesan WhatsApp', function () {
    // Admin yang ditanya "disuruh isi apa?" lewat telepon tidak punya tempat
    // membaca jawabannya: isi pesannya tersembunyi di balik tombol kirim.
    expect(layarKartuPeserta())
        ->toContain('golongan darah, alergi, dan kontak darurat');
});

test('titik jemput punya kolomnya sendiri, bukan baris kedua di bawah nama', function () {
    /*
     | Nama dan titik jemput dulu menumpuk di satu kolom yang melar, dan
     | lencananya ditambat ke tepi kanan — pada rombongan satu-dua orang itu
     | dua kata di kiri, satu lencana di kanan, dan seluruh lebar di antaranya
     | kosong.
     */
    $html = layarKartuPeserta();

    expect($html)->toContain('class="pd-peserta-nama"');
    expect($html)->toContain('class="pd-peserta-titik"');

    // Kisi empat kolom baru berlaku di ≥768px: tiga kolom di 390px menyisakan
    // ±110px masing-masing dan nama titik jemputnya tidak terbaca.
    expect($html)->toMatch('/@media \(min-width: 768px\)[^}]*\{\s*\.orcha-peserta \{/');
    expect($html)->toContain('grid-template-areas: "awal nama titik aksi"');

    // Pembungkus flex-grow lama hilang — kalau ia tinggal, kisinya tidak
    // pernah menerima tiga anak dan seluruh perubahan ini tidak berbuah.
    expect($html)->not->toContain('<div class="flex-grow-1">');
});

test('peserta yang belum mengisi membawa tautan PRIBADINYA, bukan cuma lencana merah', function () {
    /*
     | Tautannya sudah lama dikirim Orcha dan sampai sekarang hanya terpakai
     | di pesan borongan "ingatkan semua yang belum mengisi". Pada satu-dua
     | orang yang tertinggal pesan borongan itu salah alamat: pemesan menerima
     | daftar dua puluh nama untuk menagih satu orang.
     */
    $html = layarKartuPeserta();

    expect($html)->toContain('Kirim tautannya');
    expect($html)->toContain(rawurlencode('https://orcha.test/riwayat-kesehatan?kode=OT-0112-KARTU1&peserta=abc'));

    // Namanya disebut di dalam pesannya — yang menerima harus tahu tautan ini
    // milik siapa sebelum meneruskannya.
    expect($html)->toContain(rawurlencode('untuk *abc*'));
});

test('tanpa tautan pribadi dari Orcha, tombolnya TIDAK digambar', function () {
    // Tombol yang mengirim pesan tanpa alamat lebih buruk daripada tombol
    // yang tidak ada: yang menerimanya tidak punya cara tahu apa yang hilang.
    $html = layarKartuPeserta(['peserta_belum_isi_tautan' => []]);

    expect($html)->toContain('Belum mengisi');
    expect($html)->not->toContain('Kirim tautannya');
});

test('peserta yang sudah mengisi tidak ditawari tautan lagi', function () {
    $html = layarKartuPeserta([
        'peserta_belum_isi' => [], 'kesehatan_terisi' => 1, 'kesehatan_lengkap' => true,
    ]);

    expect($html)->toContain('Kesehatan terisi');
    expect($html)->not->toContain('Kirim tautannya');
});

test('kaki kartu jadi SATU bilah: keterangan di kiri, perbuatan di kanan', function () {
    /*
     | Bentuk lama: kalimat penunjuk selebar kartu, lalu kisi 1fr 1fr yang
     | merentangkan tiap tombol sampai separuh kartu. Pada kartu selebar
     | 2000px itu dua slab raksasa.
     */
    $html = layarKartuPeserta();

    expect($html)->toContain('class="pd-kaki-peserta"');
    expect($html)->toContain('class="pd-kaki-tombol"');
    expect($html)->toContain('.pd-kaki-tombol { display: flex; flex-wrap: wrap; gap: 9px; margin-left: auto; }');

    // Kisi dua kolom yang lama benar-benar dibuang.
    expect($html)->not->toContain('.pd-kaki-peserta { display: grid; grid-template-columns: 1fr 1fr;');
});

test('tombol mati "Belum ada yang mengisi kesehatan" dibuang; yang terkunci izin tetap ada', function () {
    /*
     | Ia mengulang lencana di kepala kartu, yang sudah menyebut "0 dari 1
     | sudah mengisi kesehatan" — lebih tepat pula, karena menyebut angkanya.
     | Yang tersisa cuma slab abu selebar separuh kartu yang tidak bisa
     | ditekan.
     |
     | Yang TERKUNCI IZIN tetap digambar: ia menjawab "kenapa saya tidak bisa
     | membukanya", dan jawaban itu tidak ada di tempat lain.
     */
    expect(layarKartuPeserta())
        ->not->toContain('Belum ada yang mengisi kesehatan');

    expect(layarKartuPeserta(bolehKesehatan: false))
        ->toContain('Data kesehatan terkunci');
});

test('lencana kepala tetap menyebut angkanya — itu yang menggantikan tombol mati tadi', function () {
    // Kalau ini hilang, uji di atas lulus sambil menghapus keterangannya sama
    // sekali: tidak ada lagi apa pun di layar yang menyebut nol.
    expect(layarKartuPeserta())->toContain('0 dari 1 sudah mengisi kesehatan');
});

test('jarak kaki kartu memakai PADDING, karena margin-top-nya ditimpa is-tegak', function () {
    /*
     | `.dsb-kartu-isi.is-tegak > :last-child { margin-top: auto }` di
     | dasbor-gaya berkebobotan (0,3,0) dan menimpa margin-top mana pun yang
     | ditulis di layar ini; pada flex tanpa ruang sisa, auto berarti nol.
     | Terukur: jarak baris peserta ke kakinya 0px walau rulenya menyebut 20.
     */
    $html = layarKartuPeserta();

    expect($html)->toContain('.pd-kaki { padding-top: 20px; }');
    expect($html)->not->toContain('.pd-kaki { margin-top:');
});

test('ragam sempit kotak tautan ditulis SESUDAH aturan dasarnya', function () {
    /*
     | Kebobotannya sama (0,1,0), jadi yang menang yang belakangan. Ditaruh di
     | blok @media yang lebih awal di berkas, `align-items: center` milik
     | aturan dasar menimpa `stretch` milik ragam sempitnya — dan tombol di
     | kotak tautan tetap mengecil di tengah alih-alih mengisi barisnya.
     |
     | Terukur di 390px: lebarnya 147px dari 229px yang tersedia. Tujuh angka
     | melaporkan BERSIH untuk itu, karena tombol yang mengecil tidak menimpa
     | apa pun dan tidak menggulirkan apa pun.
     */
    $html = layarKartuPeserta();

    $dasar = strpos($html, '.pd-tautan-isi {');
    $sempit = strpos($html, '.pd-tautan-isi { flex-direction: column;');

    expect($dasar)->not->toBeFalse();
    expect($sempit)->not->toBeFalse();
    expect($sempit)->toBeGreaterThan($dasar);
});

test('irama jaraknya satu: 16px antar-blok, 20px sebelum kaki, 12px antar-baris', function () {
    /*
     | Angka yang hampir sama tetapi tidak sama (.45rem = 7,2px di satu tempat,
     | 8px di tempat lain) membuat jaraknya terbaca goyah tanpa ada yang bisa
     | menunjuk sebabnya. Itu yang dijaga: SATU angka, dipakai di mana-mana.
     |
     | Angkanya sendiri naik dari 8px ke 12px atas permintaan pemilik proyek
     | ("berikan jarak setiap card nya"). Pada 8px dua baris berbingkai yang
     | bersebelahan terbaca menempel — jarak antar-garisnya lebih rapat
     | daripada jari-jari sudut kartunya sendiri (13px), sehingga yang tampak
     | satu blok bergaris-garis alih-alih beberapa kartu.
     |
     | Baris riwayat setoran memakai angka yang SAMA. Dua irama berbeda di
     | satu kartu membuat mata mencari aturannya dan tidak menemukan apa pun.
     */
    $html = layarKartuPeserta();

    expect($html)->toMatch('/\.pd-tautan-kesehatan \{[^}]*margin-bottom: 16px/s');
    expect($html)->toContain('.pd-kaki { padding-top: 20px; }');
    expect($html)->toContain('.orcha-peserta + .orcha-peserta { margin-top: 12px; }');
    expect($html)->toContain('.pd-setor-baris + .pd-setor-baris { margin-top: 12px; }');

    // Angka lama benar-benar hilang, bukan cuma tertimpa yang baru.
    expect($html)->not->toContain('.orcha-peserta + .orcha-peserta { margin-top: 8px; }');
});

test('baris setoran memakai petak bernama, jadi lencananya tidak bisa melar', function () {
    /*
     | Tangkapan layar pemilik proyek: pil merah muda "Belum setor" selebar
     | setengah kartu, dari nama peserta sampai hampir menyentuh tombol +.
     |
     | Sebabnya BUKAN gaya lencananya. `.orcha-peserta` diubah dari flex jadi
     | kisi untuk kartu Peserta & Titik Jemput (commit aad66a0a), dan baris di
     | kartu Setoran tidak ikut diubah. Anak kisi yang tidak menyebut petaknya
     | ditaruh otomatis — lencananya mendarat di kolom tengah yang berlebar
     | minmax(0, 1fr) lalu melar mengikutinya. Terukur: lebar lencana sama
     | dengan lebar alaminya sesudah diperbaiki, selisih < 8px.
     |
     | Yang dijaga di sini bukan lebarnya (itu tidak terlihat dari HTML),
     | melainkan sebabnya: SETIAP anak baris menyebut petaknya sendiri.
     */
    $html = layarKartuPeserta(['setoran' => [
        'terkumpul' => 0, 'terkumpul_teks' => 'Rp 0',
        'sampai_ke_kami' => 202500, 'sampai_ke_kami_teks' => 'Rp 202.500',
        'di_tangan_panitia' => -202500, 'di_tangan_panitia_teks' => 'Rp 202.500',
        'jatah_rata' => 675000, 'jatah_rata_teks' => 'Rp 675.000',
        'belum_setor' => 1,
        'peserta' => [['nama' => 'abc', 'terkumpul' => 0, 'terkumpul_teks' => 'Rp 0',
            'kali' => 0, 'belum_setor' => true]],
    ]]);

    // Potong bagian kartu setorannya saja, supaya baris peserta kartu lain
    // tidak ikut terbaca dan ujinya lulus karena yang salah.
    $kartu = mb_substr($html, mb_strpos($html, 'id="bg-setoran"'));
    $kartu = mb_substr($kartu, 0, mb_strpos($kartu, 'Lihat riwayat setoran'));

    foreach (['pd-peserta-nama', 'pd-peserta-titik', 'pd-peserta-aksi'] as $petak) {
        expect($kartu)->toContain('class="'.$petak.'"');
    }

    // Bentuk lamanya benar-benar hilang: anak tanpa petak itulah cacatnya.
    expect($kartu)->not->toContain('class="flex-grow-1" style="min-width:0"');

    // Lencana dan tombolnya DI DALAM petak aksi, bukan bersaudara dengannya.
    expect($kartu)->toMatch('/class="pd-peserta-aksi">.*?orcha-lencana-awas.*?dsb-tabel-btn.*?<\/div>/s');
});

test('dua keterangan kartu setoran berdampingan, dan yang sendirian mengisi penuh', function () {
    /*
     | Ditumpuk sebagai paragraf lepas, keduanya memakan lima baris penuh
     | sebelum satu nama pun terlihat, dan sisi kanan masing-masing kosong.
     |
     | Lentur dengan basis 320px, BUKAN kisi dua kolom: keduanya bersyarat
     | sendiri-sendiri, dan kisi dua kolom akan menyisakan separuh baris
     | kosong pada pendaftaran yang cuma memunculkan satu di antaranya —
     | persis lubang yang sedang dihilangkan.
     */
    $html = layarKartuPeserta(['setoran' => [
        'terkumpul' => 0, 'terkumpul_teks' => 'Rp 0',
        'sampai_ke_kami' => 202500, 'sampai_ke_kami_teks' => 'Rp 202.500',
        'di_tangan_panitia' => -202500, 'di_tangan_panitia_teks' => 'Rp 202.500',
        'jatah_rata' => 675000, 'jatah_rata_teks' => 'Rp 675.000',
        'belum_setor' => 0, 'peserta' => [],
    ]]);

    expect($html)->toContain('class="pd-setoran-ket"');
    expect($html)->toContain('class="pd-setoran-awas"');
    expect($html)->toContain('class="pd-setoran-ancar"');

    expect($html)->toMatch('/\.pd-setoran-ket\s*\{[^}]*flex-wrap:\s*wrap/');
    expect($html)->toMatch('/\.pd-setoran-awas,\s*\.pd-setoran-ancar\s*\{[^}]*flex:\s*1 1 320px/');
    expect($html)->not->toMatch('/\.pd-setoran-ket\s*\{[^}]*grid-template-columns/');

    // Ikonnya menempel baris pertama, tidak mengapung di tengah paragraf.
    expect($html)->toMatch(
        '/\.pd-setoran-awas > i\.bi,\s*\.pd-setoran-ancar > i\.bi\s*\{[^}]*align-self:\s*flex-start/'
    );
});

test('panel isian setoran punya jarak dari baris namanya, dan tombolnya sekeluarga', function () {
    /*
     | Tangkapan layar pemilik proyek: panel isian "Catat setoran" menempel
     | PERSIS di bawah baris namanya, tanpa jarak sama sekali. Terukur 0px.
     |
     | Sebabnya: baris peserta tidak punya margin bawah, dan aturan jaraknya
     | `.orcha-peserta + .orcha-peserta` cuma berlaku antara DUA BARIS — bukan
     | antara baris dan panel ini. Dua kotak bergaris yang bersentuhan terbaca
     | sebagai satu kotak yang garisnya patah di tengah. Sesudah diperbaiki:
     | 12px di 390/768/1280/1470, satu angka dengan jarak antar-baris.
     */
    $html = layarKartuPeserta();

    expect($html)->toMatch('/\.pd-setor-form\s*\{[^}]*margin:\s*12px 0/');

    // Bentuk lamanya benar-benar hilang: kelas utilitas + gaya sebaris.
    expect($html)->not->toContain('class="p-3 mb-2 rounded-4"');

    /*
     | Tombolnya .dsb-tombol, sama dengan seluruh kartu ini. Dua keluarga
     | tombol di satu kartu bukan cuma soal selera — tingginya berbeda, jadi
     | sebarisnya tidak pernah sejajar.
     */
    expect($html)->not->toContain('orcha-btn orcha-btn-utama');
    expect($html)->not->toContain('orcha-btn orcha-btn-lembut');
});

test('panel riwayat tidak kehilangan jarak atasnya karena margin-top: auto', function () {
    /*
     | Panel riwayat adalah anak TERAKHIR .dsb-kartu-isi.is-tegak, dan di sana
     | berlaku `.dsb-kartu-isi.is-tegak > :last-child { margin-top: auto }`
     | yang berkekhususan (0,3,0). `.pd-riwayat-setor { margin-top: 16px }`
     | berkekhususan (0,1,0) — kalah TANPA GALAT APA PUN, dan terukur jaraknya
     | 0px: panelnya menempel pada bilah kaki di atasnya.
     |
     | Jebakan yang sama sudah menggigit .pd-kaki di kartu ini; di situ jalan
     | keluarnya padding. Di sini dipakai pemilih setara yang ditulis
     | BELAKANGAN, jadi ia menang lewat urutan. Sesudahnya: 16px terukur.
     */
    $html = layarKartuPeserta();

    expect($html)->toContain('.dsb-kartu-isi.is-tegak > .pd-riwayat-setor { margin-top: 16px; }');

    /*
     | Bentuk yang kalah itu tidak boleh kembali diam-diam.
     |
     | Dicocokkan ke blok aturan DASARNYA saja — yang dimulai di awal baris.
     | Pola `\.pd-riwayat-setor\s*\{[^}]*margin-top` tanpa jangkar itu ikut
     | mencocok pemilih gabungan yang benar (ia memuat potongan teks yang
     | sama persis), jadi ujinya merah justru saat kodenya betul. Terjadi
     | pada percobaan pertama uji ini.
     */
    preg_match('/\n\s*\.pd-riwayat-setor\s*\{([^}]*)\}/', $html, $cocok);

    expect($cocok)->not->toBeEmpty();
    expect($cocok[1])->not->toContain('margin-top');
});
