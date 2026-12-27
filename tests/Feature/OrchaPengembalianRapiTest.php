<?php

use App\Livewire\Pages\Admin\Orcha\Pembatalan\OrchaPembatalanDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Kartu "Pengembalian Dana" — rupanya, dan lubang yang ditinggalkannya.
 *
 * Tiga cacat yang LOLOS tujuh angka (BERSIH di 390/768/1280 sebelum
 * diperbaiki) dan ditemukan MATA pada tangkapannya:
 *
 *   1. <input type="file"> apa adanya — tombol kelabu "Choose File" dengan
 *      "no file selected" di sebelahnya: satu-satunya kendali di kartu ini
 *      yang rupanya ditentukan peramban, satu-satunya yang berbahasa Inggris,
 *      dan satu-satunya yang tidak setinggi .dsb-isian.
 *   2. Kolom tengah tanpa keterangan sementara dua tetangganya punya dua
 *      baris — petak kosong selebar sepertiga kartu, tepat di tengah baris.
 *   3. Pita peringatan selebar kartu lalu tombol ±230px sendirian di
 *      bawahnya, meninggalkan petak kosong ratusan piksel di kanannya.
 *
 * Ketiganya tidak menimbulkan galat apa pun, dan pemeriksa kerapian tidak
 * melihatnya: wadah yang BERISI tapi terlalu lapang bukan wadah kosong.
 */
function prAdmin(): User
{
    $role = Role::create(['name' => 'uji-kembali-rapi-'.uniqid(), 'description' => 'uji']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

function prBatal(array $ubah = []): array
{
    return ['data' => array_merge([
        'id' => 6, 'kode_pendaftaran' => 'OT-1608-FXYK',
        'jenis' => 'open_trip', 'jenis_label' => 'Open Trip',
        'nama_pemohon' => 'Suparjiman', 'whatsapp' => '081234567890',
        'email' => null, 'alasan' => 'kondisi_kesehatan', 'alasan_label' => 'Kondisi kesehatan',
        'penjelasan' => 'Saya sakit.', 'jumlah_dibatalkan' => 2,
        'rekening' => ['bank' => 'BCA', 'nomor' => '1234567890', 'atas_nama' => 'Suparjiman'],
        'status' => 'disetujui', 'status_label' => 'Disetujui', 'catatan_admin' => null,
        'perkiraan' => [
            'jenis' => 'open_trip', 'batas' => '15 – 30 hari sebelum keberangkatan',
            'persen' => 25, 'lewat' => false, 'total' => 2000000, 'dibayar' => 2000000,
            'potongan' => 500000, 'kembali' => 1500000,
            'total_teks' => 'Rp 2.000.000', 'dibayar_teks' => 'Rp 2.000.000',
            'potongan_teks' => 'Rp 500.000', 'kembali_teks' => 'Rp 1.500.000',
            'ditetapkan' => true, 'usulan' => 500000, 'usulan_teks' => 'Rp 500.000',
        ],
        'potongan_ditetapkan' => 500000,
        'pengembalian' => [
            'nominal' => null, 'nominal_teks' => null, 'pada' => null,
            'bukti' => null, 'dicatat_oleh' => null, 'tercatat' => false,
        ],
        'pesanan' => [
            'jenis' => 'open_trip', 'nama' => 'Suparjiman', 'whatsapp' => '081234567890',
            'email' => null, 'status' => 'lunas', 'status_label' => 'Lunas',
            'keterangan' => 'Open Trip Banyuwangi', 'mulai' => '2026-09-10T00:00:00+07:00',
            'jumlah_peserta' => 2, 'durasi_label' => null,
        ],
        'pembayaran' => [], 'dibuat_pada' => '2026-08-16T10:00:00+07:00',
    ], $ubah)];
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->flush();

    // Satu panggilan saja: Http::fake yang kedua MENAMBAH pola, tidak
    // mengganti, dan yang pertama tetap menang tanpa galat apa pun.
    // Daftar statusnya lewat config supaya satu uji bisa memakai kelima
    // status seperti di produksi: Http::fake yang kedua tidak mengganti pola
    // yang sudah terdaftar, jadi menimpanya dari dalam uji tidak bisa.
    config()->set('uji.status_pembatalan', [
        'disetujui' => 'Disetujui', 'dana_dikirim' => 'Dana dikirim',
    ]);

    Http::fake([
        '*/rujukan*' => fn () => Http::response(['data' => [
            'status_pembatalan' => config('uji.status_pembatalan'),
        ]]),
        '*' => Http::response(prBatal()),
    ]);
});

/** Markah kartunya saja — bukan seluruh halaman, dan bukan blok <style>. */
function prKartu(): string
{
    $isi = Livewire::actingAs(prAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])->html();

    /*
     | Dipotong dari MARKAHNYA, bukan dari kemunculan pertama nama kelasnya:
     | blok <style> di kepala berkas menyebut tiap nama kelas lebih dulu, jadi
     | strpos() biasa memulangkan potongan berisi aturan gaya — dan penjaga
     | yang memeriksanya lulus atas CSS, bukan atas apa yang tergambar.
     */
    $awal = strpos($isi, '<h2 class="dsb-kartu-judul">Pengembalian Dana</h2>');
    expect($awal)->not->toBeFalse();

    $akhir = strpos($isi, 'Tindak Lanjut', $awal);

    return substr($isi, $awal, $akhir - $awal);
}

/**
 * Potongan SATU elemen, dari tag pembukanya sampai penutup pasangannya.
 *
 * substr() dari tag pembuka sampai akhir kartu TIDAK cukup, dan itu terbukti:
 * mutasi yang memindahkan tombolnya KELUAR dari wadahnya tetap hijau, karena
 * potongan yang diperiksa masih memuat seluruh sisa kartu. Yang membedakan
 * "di dalam" dari "sesudahnya" cuma kedalaman divnya.
 */
function prElemen(string $html, string $pembuka): string
{
    $awal = strpos($html, $pembuka);
    expect($awal)->not->toBeFalse();

    $dalam = 0;
    $i = $awal;

    while (preg_match('/<div\b|<\/div>/', $html, $cocok, PREG_OFFSET_CAPTURE, $i)) {
        $pada = $cocok[0][1];
        $dalam += $cocok[0][0] === '</div>' ? -1 : 1;
        $i = $pada + strlen($cocok[0][0]);

        if ($dalam === 0) {
            return substr($html, $awal, $i - $awal);
        }
    }

    return substr($html, $awal);
}

/** Markah kartu Tindak Lanjut saja. */
function prTindakLanjut(): string
{
    $isi = Livewire::actingAs(prAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])->html();

    $awal = strpos($isi, '<h2 class="dsb-kartu-judul">Tindak Lanjut</h2>');
    expect($awal)->not->toBeFalse();

    return substr($isi, $awal);
}

test('bukti transfer memakai kotak unggah bersama, bukan kendali bawaan peramban', function () {
    $kartu = prKartu();

    expect($kartu)->toContain('ub-kotak');

    /*
     | Dan kendali bawaannya BENAR-BENAR hilang. Menambahkan kotak baru tanpa
     | mencabut yang lama akan menggambar keduanya, dan ujinya tetap hijau
     | kalau yang diperiksa cuma kehadiran yang baru.
     |
     | Yang dicari pasangan class-nya, bukan `type="file"` saja: kotak unggah
     | bersama juga memakai <input type="file">, tersembunyi di balik label.
     */
    expect($kartu)->not->toContain('class="dsb-isian"
                                            accept');
    expect($kartu)->not->toContain('id="pb-bukti-kembali" class="dsb-isian"');

    // PDF tetap diterima. Partial bersamanya BAWAANNYA 'image/*', jadi
    // parameter yang hilang tidak menimbulkan galat apa pun — ia diam-diam
    // berhenti menerima kwitansi PDF, bentuk bukti yang paling sering dipakai
    // di sini.
    expect($kartu)->toContain('accept=".jpg,.jpeg,.png,.webp,.pdf"');

    // Dan kotaknya menyebut yang diterimanya, bukan "Pilih gambar".
    expect($kartu)->toContain('Pilih bukti transfer');
});

test('ketiga kolom punya keterangan, jadi tidak ada petak kosong di tengah baris', function () {
    $kartu = prKartu();

    /*
     | Tiga, bukan dua. Yang ditambahkan BUKAN basa-basi pengisi lubang:
     | tanggal keputusan dan tanggal uang berangkat sering berjarak
     | berhari-hari, dan yang dipakai Orcha untuk menghitung lama
     | pengembalian yang kedua.
     */
    expect(substr_count($kartu, 'class="ob-ket"'))->toBe(3);

    expect($kartu)->toContain('Tanggal uang benar-benar keluar dari rekening kami');

    /*
     | Dan pil, bukan tulisan kelabu telanjang: .dsb-label-ket di atas #fff
     | memakai --dsb-redup, 4,05:1 — di bawah ambang, dan ini teks terkecil di
     | kartunya. Bentuk pilnya sudah disetujui di dua borang lain, jadi yang
     | dijaga di sini bukan selera melainkan satu rupa untuk satu jenis
     | kalimat.
     */
    expect($kartu)->not->toContain('dsb-label-ket');
});

test('pemintal unggah memakai bahasa rupa dasbor, bukan Bootstrap', function () {
    /*
     | Ditemukan oleh penjaga yang sudah ada di layar ini, bukan oleh mata:
     | partial unggah bersama membawa .spinner-border milik Bootstrap, dan
     | begitu kartu ini memakainya pemintal Bootstrap ikut masuk ke layar yang
     | seluruhnya berkosakata dsb-*. Dijaga di sini juga supaya yang
     | mengembalikannya di partial BERSAMA tahu ada tiga layar yang menolak.
     */
    $kartu = prKartu();

    expect($kartu)->toContain('dsb-putar')
        ->not->toContain('spinner-border');
});

test('galat medan sebentuk dengan keterangannya, bukan tulisan merah telanjang', function () {
    /*
     | Baris di bawah medan tidak boleh berganti RUPA tepat pada saat admin
     | paling perlu membacanya: keterangan berpil lalu galatnya tulisan
     | telanjang membuat pesan galat terbaca seperti sesuatu yang bocor dari
     | tempat lain.
     */
    $html = Livewire::actingAs(prAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])
        ->set('tanggalKembali', '')
        ->call('catatPengembalian')
        ->assertHasErrors('tanggalKembali')
        ->html();

    expect($html)->toContain('class="ob-galat"')
        ->not->toContain('class="pb-galat"');
});

test('pita peringatan dan tombolnya satu wadah, supaya bisa duduk sebaris', function () {
    $kartu = prKartu();

    $kaki = prElemen($kartu, '<div class="pb-kaki">');

    /*
     | Keduanya di DALAM .pb-kaki. Tombol yang tertinggal di luarnya tetap
     | tergambar dan tetap bisa ditekan — yang hilang cuma barisnya, dan
     | petak kosong ratusan piksel kembali tanpa satu pun galat.
     */
    expect($kaki)->toContain('pb-kotak is-awas')
        ->toContain('Catat Pengembalian');

    // Dan wadahnya memang membuat keduanya sebaris: flex yang boleh
    // membungkus, bukan dua blok bertumpuk.
    $gaya = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/pembatalan/detail.blade.php')
    );

    expect($gaya)->toContain('.pb-kaki > .pb-kotak { flex: 1 1 320px; min-width: 0; }');
});

test('membuang bukti mengosongkan isiannya sekaligus galat yang tertinggal', function () {
    /*
     | Galatnya DIBUAT dulu, bukan diandaikan.
     |
     | Tanpa itu ujinya lulus atas keadaan yang memang sudah bersih sejak
     | awal: mencabut resetValidation() dari metodenya tetap hijau, karena
     | tidak pernah ada galat untuk tertinggal. Terbukti di putaran mutasi.
     */
    $layar = Livewire::actingAs(prAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])
        ->set('buktiKembali', UploadedFile::fake()->create('catatan.txt', 8))
        ->call('catatPengembalian')
        ->assertHasErrors('buktiKembali');

    $layar->call('buangBuktiKembali')
        ->assertSet('buktiKembali', null);

    /*
     | Pesan "bukti transfer harus berupa berkas bertipe …" yang tertinggal di
     | bawah kotak yang sudah dikosongkan menuduh keadaan yang tidak ada, dan
     | admin mencari kesalahan yang tidak pernah dibuatnya.
     */
    $layar->assertHasNoErrors('buktiKembali');
});

test('bawaan partial unggah tidak bergeser untuk dua borang yang memakainya lebih dulu', function () {
    /*
     | Parameternya ditambahkan ke partial BERSAMA, dan BAWAANNYA yang menjaga
     | dua pemanggil lama tetap sama. Bawaan yang tergeser tidak menimbulkan
     | galat apa pun: borang catat-pembayaran diam-diam mulai menerima PDF
     | yang tidak bisa dipratinjau, atau kotaknya berganti kata tanpa ada yang
     | memutuskannya.
     |
     | Partialnya dirender LANGSUNG dengan tiga parameter lama saja — persis
     | yang dikirim kedua borang itu. Merender layar penuhnya akan menguji
     | sepuluh hal lain sekaligus, dan yang merah di situ tidak memberi tahu
     | bawaan mana yang bergeser.
     */
    // $errors disuntikkan middleware berbagi-galat, yang tidak jalan untuk
    // view yang dirender langsung — tanpa ini @error di dalamnya melempar.
    $html = view('livewire.pages.admin.orcha.partials.unggah-bukti', [
        'medan' => 'buktiBayar',
        'berkas' => null,
        'buang' => 'buangBuktiBayar',
        'errors' => new \Illuminate\Support\ViewErrorBag,
    ])->render();

    expect($html)->toContain('accept="image/*"')
        ->toContain('Pilih gambar')
        ->toContain('Mengunggah gambarnya…');

    // Dan kedua pemanggil lama memang masih mengirim tiga parameter itu saja;
    // yang diam-diam menambahkan parameter di sana akan menggeser bentuknya
    // untuk borang uang tanpa lewat sini.
    foreach ([
        'penyewaan/partials/catat-bayar.blade.php',
        'pendaftaran/partials/catat-bayar.blade.php',
    ] as $jalur) {
        $isi = file_get_contents(
            resource_path('views/livewire/pages/admin/orcha/'.$jalur)
        );

        $panggil = substr(
            $isi,
            strpos($isi, "@include('livewire.pages.admin.orcha.partials.unggah-bukti'"),
            260,
        );

        expect($panggil)->not->toContain('terima')
            ->not->toContain('ajakan')
            ->not->toContain('sebutan');
    }
});

/*
| ===== KARTU TINDAK LANJUT =====
|
| Dua lubang, keduanya LOLOS tujuh angka dan ditemukan mata pada tangkapan:
| dasar kolom kiri yang berakhir ±350px lebih awal daripada kolom kanan, dan
| petak kosong di kanan tombol simpannya.
*/

test('usulan kebijakan berpil, bukan tulisan kelabu telanjang', function () {
    $kartu = prTindakLanjut();

    /*
     | Angka usulan kebijakan adalah titik tolak keputusan uang di kartu ini,
     | dan dulu ia tulisan --dsb-redup — 4,05:1, di bawah ambang, dan rupa
     | yang berbeda dari keterangan medan di kartu tepat di atasnya.
     */
    expect($kartu)->toContain('Usulan kebijakan:')
        ->not->toContain('pb-usulan-teks');

    $usulan = prElemen($kartu, '<div class="pb-usulan">');

    expect($usulan)->toContain('class="ob-ket"')
        ->toContain('<span>');
});

test('kotak pengembalian memakai sisa tinggi kolomnya, jadi dasarnya tidak berlubang', function () {
    /*
     | Yang dijaga ATURANNYA, bukan tinggi terukurnya: tinggi kolom berubah
     | tiap kali isi kolom kanan disunting, dan uji yang mengunci angkanya
     | akan merah atas perubahan yang benar.
     */
    $gaya = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/pembatalan/detail.blade.php')
    );

    expect($gaya)->toContain('.pb-tl-kiri { display: flex; flex-direction: column; height: 100%; }')
        ->toContain('.pb-tl-kiri > .pb-kembali-kotak { flex: 1 1 auto; }');

    // Dan kolomnya memang memakai kelas itu.
    expect(prTindakLanjut())->toContain('class="k-5 pb-tl-kiri"');
});

test('kabar akibat dan tombol simpannya satu wadah, sebentuk dengan kartu di atasnya', function () {
    $kartu = prTindakLanjut();
    $kaki = prElemen($kartu, '<div class="pb-kaki">');

    /*
     | Kabar ini dulu di kolom kanan, di bawah Catatan admin — dan di situ ia
     | memanjangkan kolom kanan (melebarkan lubang di kolom kiri) sekaligus
     | menjauh dari tombol yang akibatnya ia terangkan.
     */
    // Jarumnya SATU baris markah. Kalimatnya dilipat di Blade, jadi "ikut
    // menandai" terpisah baris dan spasi di markahnya — jarum yang melintasi
    // lipatan tidak akan pernah ketemu, dan merahnya menuduh markah yang
    // sebenarnya benar.
    expect($kaki)->toContain('menandai pesanannya batal')
        ->toContain('Simpan Tindak Lanjut');

    // Dan kedua kartu di layar ini memakai kaki yang SAMA bentuknya; dua
    // bentuk berbeda untuk dua kaki berurutan terbaca sebagai dua jenis
    // kendali.
    expect(substr_count($kartu, '<div class="pb-kaki">'))->toBe(1);
});

/*
| ===== SATU FRASA, SATU ARTI =====
|
| Layar ini memuat DUA angka rupiah tentang pengembalian yang sama, dan
| nilainya sering berbeda: biaya admin bank, transfer yang dicicil, transfer
| yang baru berangkat tiga hari kemudian.
|
|   "Seharusnya kembali"   = hitungan menurut potongan. Belum tentu berangkat.
|   "Yang sudah ditransfer" = peristiwa. Uang yang benar-benar keluar.
|
| Sebelum 27 Des 2026 keduanya sama-sama memakai kata "Dikembalikan" — dan
| frasa itu TETAP dipakai untuk arti yang ketiga di kartu Uang Masuk halaman
| Pendaftaran, di mana artinya memang sudah kembali. Satu frasa untuk dua
| arti, di layar yang dibuka bergantian oleh orang yang sama, dan yang salah
| baca mengira uangnya sudah berangkat padahal belum.
*/

test('hitungan memakai "Seharusnya kembali", bukan kata berbentuk lampau', function () {
    $isi = Livewire::actingAs(prAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])->html();

    // Kedua tempat hitungannya: sel ringkasan di kartu Perhitungan, dan kotak
    // besar yang mengikuti ketikan di kartu Tindak Lanjut.
    expect(substr_count($isi, 'Seharusnya kembali'))->toBe(2);

    /*
     | Dan frasa lamanya benar-benar hilang dari layar ini. Menambahkan nama
     | baru tanpa mencabut yang lama meninggalkan dua nama untuk satu angka —
     | keadaan yang lebih buruk daripada sebelum diganti.
     |
     | Dicari di markahnya, bukan di seluruh keluaran: komentar Blade memang
     | menyebut frasa lamanya untuk menerangkan kenapa ia diganti, dan
     | komentar Blade tidak ikut tergambar.
     */
    expect($isi)->not->toContain('Dikembalikan ke pelanggan')
        ->not->toContain('>Dikembalikan<');
});

test('yang sudah berangkat memakai kata SUDAH, dan cuma di kartu peristiwanya', function () {
    $kartu = prKartu();

    expect($kartu)->toContain('Yang sudah ditransfer')
        ->not->toContain('Seharusnya kembali');

    // Sebaliknya kartu keputusannya tidak menyebut yang sudah berangkat: ia
    // tidak tahu apa-apa tentang itu, dan menyebutnya di situ membuat admin
    // mengira angka yang diketiknya ikut mencatat transfernya.
    expect(prTindakLanjut())->toContain('Seharusnya kembali')
        ->not->toContain('Yang sudah ditransfer');
});

test('pesan WhatsApp ke pelanggan TIDAK ikut diganti', function () {
    /*
     | Sengaja, dan dicatat di sini supaya tidak "diseragamkan" oleh orang
     | berikutnya.
     |
     | Yang membingungkan adalah dua angka yang berdampingan di layar ADMIN.
     | Pelanggan cuma menerima satu angka, dalam kalimat yang sudah
     | menjelaskan dirinya ("…sudah kami periksa", lalu rinciannya, lalu
     | "Dana dikirim ke BCA …"). Menggantinya jadi "Seharusnya kembali"
     | terbaca sebagai janji yang ditarik kembali oleh orang yang sedang
     | menunggu uangnya.
     */
    $pesan = Livewire::actingAs(prAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])
        ->instance()->pesanWa();

    expect($pesan)->toContain('Dikembalikan: *')
        ->not->toContain('Seharusnya kembali');
});

test('kelima pilihan status mengisi barisnya, tidak meninggalkan lubang 4 + 1', function () {
    /*
     | Cacat yang dilaporkan pemilik proyek: dengan flex-wrap, lima pil jatuh
     | empat di baris pertama dan SATU di baris kedua — menyisakan lubang
     | selebar tiga perempat kartu, persis di bawah blok keputusan.
     |
     | Yang memperbaikinya kisi enam kolom: tiga pil pertama dua kolom
     | (3 sebaris), dua terakhir tiga kolom (2 sebaris), jadi KEDUA baris
     | penuh. Diperiksa di sumber gayanya karena inilah yang menentukan
     | letaknya; tujuh angka tidak menangkapnya — `wadahKosong` hanya
     | memeriksa wadah yang benar-benar kosong, dan lubang ini bukan wadah.
     */
    // Kelimanya, seperti di produksi — bukan dua seperti fikstur lainnya:
    // lubang yang dilaporkan hanya ada kalau pilihannya memang lima.
    config()->set('uji.status_pembatalan', [
        'diajukan' => 'Diajukan', 'diproses' => 'Sedang Diproses',
        'disetujui' => 'Disetujui', 'dana_dikirim' => 'Dana Dikirim',
        'ditolak' => 'Ditolak',
    ]);

    $isi = Livewire::actingAs(prAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])->html();

    expect($isi)->toContain('.pb-pilihan { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 9px; }')
        ->toContain('.pb-pil { margin: 0; cursor: pointer; display: block; grid-column: span 2; }');

    // Tanpa aturan ini dua pil terakhir tetap dua kolom dan baris keduanya
    // berlubang lagi — kali ini sepertiga kartu, bukan tiga perempat.
    expect(str_contains($isi,
        ".pb-pil:nth-child(4):nth-last-child(2),\n        .pb-pil:nth-child(5):nth-last-child(1) { grid-column: span 3; }"))
        ->toBeTrue('Dua pil terakhir tidak melebar jadi tiga kolom; baris keduanya akan berlubang.');

    /*
     | Mulai 1200px kolomnya menyempit lagi jadi ±480px dan tiga sebaris
     | membuat "Sedang Diproses" pecah dua baris — pil dalam satu baris lalu
     | beda tinggi. Dua sebaris, pil kelima penuh: tetap tanpa lubang, tetap
     | satu baris per label. Ditemukan dengan MATA pada PNG 1280px; tujuh
     | angka melaporkan BERSIH untuk keadaan itu.
     */
    expect(str_contains($isi,
        '.pb-pil,
            .pb-pil:nth-child(4):nth-last-child(2) { grid-column: span 1; }
            .pb-pil:nth-child(5):nth-last-child(1) { grid-column: span 2; }'))
        ->toBeTrue('Di atas 1200px pilihannya tidak jatuh dua sebaris; labelnya akan pecah dua baris.');

    // Isi pil wajib selebar selnya. Kalau tidak, selnya memang penuh tetapi
    // yang TERLIHAT tetap pil selebar teksnya, dengan ruang kosong di
    // kanannya — lubang yang sama, cuma berpindah ke dalam sel.
    expect($isi)->toContain('display: flex; width: 100%; height: 100%; align-items: center; justify-content: center; gap: 7px;');

    // Penanda nth-child menghitung ANAK LANGSUNG. Pembungkus tambahan di
    // antara wadah dan pilnya membuat keduanya tidak pernah cocok, dan
    // tata letaknya kembali timpang tanpa satu pun aturan CSS berubah.
    $wadah = prElemen($isi, '<div class="pb-pilihan mt-2">');
    $wadah = preg_replace('/<!--.*?-->/s', '', $wadah);
    expect(substr_count($wadah, '<label class="pb-pil pb-pil-'))->toBe(5);

    // Menghitung pilnya saja tidak cukup: pembungkus tambahan tetap memuat
    // kelimanya, jadi hitungannya tetap lima sementara nth-child sudah tidak
    // pernah cocok lagi. Terbukti — mutasi yang menyisipkan satu <div> di
    // dalam wadah LOLOS sampai pemeriksaan ini ditambahkan.
    expect(substr_count($wadah, '<div'))->toBe(1);
});
