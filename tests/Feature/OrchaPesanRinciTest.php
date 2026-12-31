<?php

/**
 * Halaman DETAIL Pesan Kontak dalam bahasa rupa dsb-*.
 *
 * Lanjutan permintaan pemilik proyek 30 Desember 2026 ("perbaiki tampilan ini
 * supaya seragam dengan pendaftaran trip", lalu "ya lanjutkan ke halaman detail
 * pesan"). Sampai hari itu kotak masuknya sudah memakai bahasa rupa baru
 * sedangkan halaman ini masih kartu Bootstrap — menekan tombol mata
 * memindahkan admin ke rupa yang lama, dan sambungan dua bahasa itu terlihat
 * tepat pada perpindahan halamannya.
 *
 * Sebelum putaran ini layar detail pesan TIDAK PUNYA satu pun uji: seluruh
 * penjaga di berkas ini baru, dan tiap satunya menjaga cacat yang memang bisa
 * muncul di sini — bukan sekadar mencatat kelas yang kebetulan dipakai.
 */

use App\Livewire\Pages\Admin\Orcha\Pesan\OrchaPesanDetail;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Satu pesan utuh, sebentuk dengan PesanResource::rinci().
 *
 * Fake yang separuh membuat bagian yang diperiksa DIAM karena datanya tidak
 * ada, bukan karena kodenya benar — dan penjaganya lolos hampa.
 */
function prnPesan(array $ganti = []): array
{
    return array_replace([
        'id' => 8,
        'nama' => 'Pak Dedi Supriyadi',
        'whatsapp' => '081298765432',
        'email' => 'dedi@contoh.test',
        'keperluan' => 'open_trip',
        'keperluan_label' => 'Open Trip',
        'pesan' => "Halo, untuk Open Trip Bromo tanggal 20 Januari masih ada kursi untuk 4 orang?\n"
            .'Kami berangkat dari Semarang, jadi mohon info titik jemputnya juga.',
        'sudah_dibaca' => false,
        'dibaca_pada' => null,
        'dibuat_pada' => '2026-12-26T19:30:00+07:00',
        'pesanan_terkait' => [[
            'kode' => 'OT-1225-ABC123', 'jenis' => 'open_trip', 'jenis_label' => 'Open Trip',
            'keterangan' => 'Open Trip Bromo Midnight', 'status' => 'dp_masuk',
            'status_label' => 'DP Masuk', 'mulai' => '2027-01-20',
        ]],
        'pesan_lain' => [[
            'id' => 4, 'keperluan_label' => 'Sewa Kendaraan',
            'pesan' => 'Hiace tanggal 3 ada? Kalau ada sekalian minta harga lepas kunci.',
            'sudah_dibaca' => true, 'dibuat_pada' => '2026-12-10T08:00:00+07:00',
        ]],
    ], $ganti);
}

/** HTML layar detail untuk satu muatan pesan. */
function prnLayar(array $pesan): string
{
    /*
     | Lupakan stub sebelumnya SEBELUM memasang yang baru.
     |
     | Http::fake() MENUMPUK dan yang cocok duluan yang menang, jadi uji yang
     | memanggil prnLayar() dua kali mendapat jawaban PERTAMA dua-duanya lalu
     | membandingkan satu keadaan dengan dirinya sendiri. Cacat itu sudah
     | pernah membuat satu penjaga hijau di OrchaUbinTagihanSewaTest.
     */
    Http::clearResolvedInstances();
    app()->forgetInstance(Illuminate\Http\Client\Factory::class);

    Http::fake([
        '*/pesan/*' => Http::response(['data' => $pesan]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    return Livewire::test(OrchaPesanDetail::class, ['id' => $pesan['id']])->html();
}

/** Satu simpul lewat XPath, atau null. */
function prnSimpul(string $html, string $xpath): ?DOMElement
{
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    libxml_clear_errors();

    $hasil = (new DOMXPath($dom))->query($xpath);

    return $hasil && $hasil->length ? $hasil->item(0) : null;
}

/** Isi berkas lembar tampilannya, untuk penjaga yang memeriksa SUMBERNYA. */
function prnBerkas(): string
{
    return file_get_contents(resource_path('views/livewire/pages/admin/orcha/pesan/detail.blade.php'));
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
});

test('layar detail pesan memakai bahasa rupa dasbor, bukan kartu Bootstrap', function () {
    $html = prnLayar(prnPesan());

    expect($html)
        ->toContain('dsb ps-rinci')
        ->toContain('<header class="dsb-hero">')
        ->toContain('dsb-kartu k-8')
        ->toContain('dsb-kartu k-4')
        // Dan kerangka lamanya benar-benar pergi. Tanpa penegasan ini layar
        // yang memakai KEDUANYA sekaligus — dsb di atas, Bootstrap di bawah —
        // tetap lulus, padahal itu persis keluhan yang dikerjakan.
        ->not->toContain('card border-0 shadow-sm rounded-4')
        // Jarumnya MARKUP, bukan nama kelas telanjang: kedua nama itu juga
        // ada di LEMBAR GAYA bersama yang ikut dimuat halaman ini, jadi
        // jarum telanjang akan merah selamanya — cacat alat ukur yang sudah
        // dua kali menipu di repo ini.
        ->not->toContain('<div class="orcha-pesan-isi"')
        ->not->toContain('<div class="orcha-bagian-nomor"');
});

test('lencana keperluan meminjam warna kotak masuk, bukan menyalinnya', function () {
    /*
     | Dua layar bersebelahan yang menggambar lencana keperluan yang sama harus
     | mengambil warnanya dari SATU aturan. Salinan kedua yang sejajar lambat
     | laun berbeda sendiri, dan yang terlihat adalah Open Trip hijau di daftar
     | tetapi ungu di detailnya — tepat saat admin berpindah di antara
     | keduanya.
     */
    $html = prnLayar(prnPesan());

    $lencana = prnSimpul($html, "//span[contains(@class,'ps-keperluan')]");

    expect($lencana)->not->toBeNull();
    expect($lencana->getAttribute('class'))->toContain('dsb-lencana');
    expect($lencana->getAttribute('data-keperluan'))->toBe('open_trip');

    // Dan warnanya memang TIDAK ditulis ulang di berkas ini: cukup satu
    // keperluan yang kesebut untuk membuktikan ada salinan kedua.
    // Jarumnya PEMILIH, bukan kata telanjang: lembar gaya layar ini boleh
    // MENYEBUT data-keperluan di komentarnya tanpa menyalin satu warna pun.
    $gaya = \Illuminate\Support\Str::between(prnBerkas(), '<style>', '</style>');
    expect($gaya)->not->toContain('[data-keperluan=');
});

test('kartu Pesan Lain tetap tergambar saat kosong, tidak hilang separuh rak', function () {
    /*
     | Dulu kartu ini di balik @if ($lain). Begitu pengirimnya baru pertama
     | menulis, kartunya hilang sama sekali dan kartu Pesanan Pengirim
     | tertinggal sendirian selebar setengah rak — petak kosong selebar enam
     | kolom di sebelahnya, persis jenis lubang yang berulang kali dikeluhkan.
     |
     | Dan "ini satu-satunya pesan dari orang ini" adalah keterangan yang
     | berguna, bukan ketiadaan data.
     */
    $html = prnLayar(prnPesan(['pesan_lain' => [], 'pesanan_terkait' => []]));

    expect($html)
        ->toContain('Pesan Lain')
        ->toContain('Baru pertama kali menulis')
        ->toContain('Belum pernah memesan');

    // Dua kartu k-6, bukan satu: yang dijaga BUKAN kalimatnya melainkan
    // bahwa raknya tetap terisi penuh.
    expect(substr_count($html, 'dsb-kartu k-6'))->toBe(2);
});

test('riwayat pengirim berupa daftar baris, bukan kisi kartu yang menyisakan petak', function () {
    /*
     | Kisi kartu meninggalkan petak kosong begitu isinya tidak habis dibagi
     | jumlah kolomnya — satu pesanan di kisi bertiga berarti dua pertiga lebar
     | menganga. Baris daftar menampung isi yang sama tanpa pernah menyisakan
     | lubang, berapa pun jumlahnya.
     */
    $html = prnLayar(prnPesan());

    expect($html)
        ->not->toContain('orcha-pesanan-kartu')
        ->not->toContain('col-12 col-md-6 col-xl-4');

    /*
     | DUA daftar, dan keduanya diperiksa lewat ISINYA masing-masing.
     | Jarum "<div class=\"dsb-daftar\">" apa adanya lulus selama SALAH SATU
     | kartu masih memakainya — terbukti dalam putaran mutasi di sini: daftar
     | pesanan dibalikkan jadi row g-3 dan penjaganya tetap hijau karena
     | kartu Pesan Lain di sebelahnya masih daftar baris.
     */
    // Kodenya sekarang TAUTAN, bukan tulisan — lihat penjaga tersendiri di
    // bawah. Yang diperiksa di sini tetap sama: ia duduk di dalam daftar
    // baris, bukan di dalam kisi kartu.
    expect(prnSimpul($html,
        "//div[@class='dsb-daftar']//a[contains(@class,'dsb-baris-judul')][contains(.,'OT-1225-ABC123')]"
    ))->not->toBeNull();

    expect(prnSimpul($html,
        "//div[@class='dsb-daftar']//span[contains(@class,'dsb-baris-judul') and text()='Sewa Kendaraan']"
    ))->not->toBeNull();
});

test('pita emas di bilah mengikuti BELUM DIBALAS, bukan belum dibaca', function () {
    /*
     | Penanda "masih ada yang harus dikerjakan".
     |
     | Dulu ia mengikuti "belum dibaca", dan sejak 31 Des 2026 membuka pesan
     | berarti membacanya — jadi pada render PERTAMA pesannya sudah tertandai
     | dibaca dan pitanya tidak akan pernah terlihat oleh siapa pun. Penanda
     | yang tidak pernah muncul sama saja tidak ada.
     |
     | Yang benar-benar tersisa sesudah pesan dibuka adalah BALASANNYA, dan
     | itulah yang ditandai sekarang. Uji ini merah kalau ada yang
     | mengembalikannya ke sudah_dibaca "supaya seperti dulu".
     */
    $belum = prnLayar(prnPesan(['sudah_dibaca' => true, 'sudah_dibalas' => false]));
    $sudah = prnLayar(prnPesan([
        'sudah_dibaca' => true,
        'sudah_dibalas' => true,
        'dibalas_pada' => '2026-12-27T07:15:00+07:00',
        'dibalas_oleh' => 'Rina',
    ]));

    /*
     | Lencana "Dibalas" menyebut JAMNYA, bukan namanya.
     |
     | Namanya sempat ikut dan hasilnya terpotret: "Dibalas oleh Rina
     | Puspitasari" berdampingan dengan lencana penanggung jawab "Rina
     | Puspitasari" — nama yang sama dua kali dalam satu baris, dan yang
     | membacanya mencari beda di antara keduanya padahal tidak ada.
     */
    expect(prnSimpul($sudah,
        "//span[contains(@class,'ps-lencana-kepala')]"
        // normalize-space: teksnya tergambar "Dibalas\n  27 Des, 07:15" —
        // baris baru dan lekukan Blade ikut masuk ke simpul teksnya, jadi
        // contains(.) apa adanya TIDAK pernah cocok walau layarnya benar.
        ."/span[contains(@class,'is-ungu')][contains(normalize-space(.),'Dibalas 27 Des')]"
    ))->not->toBeNull();

    expect(prnSimpul($sudah,
        "//span[contains(@class,'ps-lencana-kepala')]/span[contains(.,'Dibalas oleh')]"
    ))->toBeNull();

    $kelas = fn (string $html) => prnSimpul($html, "//div[contains(@class,'ps-bilah')]")?->getAttribute('class');

    expect($kelas($belum))->toContain('ada');
    expect($kelas($sudah))->not->toContain('ada');

    /*
     | Dan tombolnya DUA ARAH, satu per keadaan.
     |
     | Yang sudah dibalas tidak lagi ditawari "tandai sudah dibalas" —
     | tindakan yang tidak mengubah apa pun tetap terbaca sebagai tindakan
     | yang tersedia — tetapi tetap bisa dibatalkan ("Ternyata belum"), karena
     | tombol ini pasti pernah tertekan di pesan yang salah.
     */
    expect($belum)->toContain('Tandai sudah dibalas');
    expect($belum)->not->toContain('Ternyata belum');
    expect($sudah)->toContain('Ternyata belum');
    expect($sudah)->not->toContain('Tandai sudah dibalas');
});

test('"Dibaca" tidak mengarang jam saat Orcha tidak mengirim waktunya', function () {
    /*
     | Carbon::parse(null) memulangkan SEKARANG tanpa satu pun galat, jadi
     | muatan yang menyebut sudah_dibaca tanpa dibaca_pada akan menampilkan jam
     | halaman ini dibuka seolah-olah itu jam pesannya dibaca. Jam yang
     | dikarang lebih buruk daripada jam yang tidak ada: ia dipakai untuk
     | memutuskan "ini sudah didiamkan berapa lama".
     */
    $html = prnLayar(prnPesan(['sudah_dibaca' => true, 'dibaca_pada' => null]));

    expect($html)
        ->toContain('Sudah dibaca')
        ->not->toContain('Dibaca '.now()->locale('id')->translatedFormat('j M, H:i'));
});

test('tombol balasan WhatsApp tetap membawa kalimat yang sama dengan kotak masuk', function () {
    /*
     | Yang dipindahkan rupanya, bukan perbuatannya. Kalimat balasannya disusun
     | di App\Support\BalasanPesanKontak supaya tombol WA di daftar dan di
     | halaman ini benar-benar mengirim pesan yang sama; pemindahan rupa yang
     | memutus sambungan itu tidak akan menimbulkan satu pun galat.
     */
    $pesan = prnPesan();
    $html = prnLayar($pesan);

    $kalimat = \App\Support\BalasanPesanKontak::untuk($pesan);
    expect($kalimat)->not->toBe('');

    $salin = prnSimpul($html, '//button[@data-wa-pesan]');
    expect($salin)->not->toBeNull();
    expect($salin->getAttribute('data-wa-pesan'))->toBe($kalimat);

    $tautan = prnSimpul($html, '//a[@data-wa-pesan]');
    expect($tautan)->not->toBeNull();
    // Alamatnya dirakit TautanWa, jadi yang dijaga: nomornya sudah 62 dan
    // kalimatnya ikut terbawa di alamat — bukan tombol WA kosong.
    expect($tautan->getAttribute('href'))
        ->toContain('6281298765432')
        ->toContain('text=');

    // Penyalinnya sendiri ikut dimuat; tanpa partial ini tombol Salin Balasan
    // tidak melakukan apa-apa.
    expect(prnBerkas())->toContain("@include('livewire.pages.admin.orcha.partials.salin-wa')");
});

test('bilah perbuatan memakai bilah bersama, bukan aturan lebar tombolnya sendiri', function () {
    /*
     | Aturan "empat sebaris / dua-dua" beserta ambang yang sudah DIUKUR
     | tinggal di partials/gaya dan dipakai Detail Pendaftaran serta Detail
     | Sewa. Layar ini memakai nama kelas yang sama supaya ikut kebagian;
     | menuliskan lebarnya sendiri di sini berarti satu layar lagi yang harus
     | diukur ulang setiap kali tombolnya bertambah.
     */
    $html = prnLayar(prnPesan());
    expect($html)->toContain('orcha-bilah ps-bilah');

    $gaya = \Illuminate\Support\Str::between(prnBerkas(), '<style>', '</style>');
    expect($gaya)
        ->not->toContain('orcha-bilah-isi')
        ->not->toContain('flex: 1 1 calc');
});

test('tombol Kembali punya nama pendek, bukan nama yang meluber di layar sempit', function () {
    /*
     | .dsb-tombol memakai white-space: nowrap, jadi nama yang tidak muat
     | MELUBER keluar tombolnya tanpa menambah tingginya — tidak terlihat,
     | hanya terukur (scrollWidth > clientWidth). Separuh baris di 390px
     | tinggal ±171px.
     */
    $html = prnLayar(prnPesan());

    expect($html)
        ->toContain('ps-teks-panjang')
        ->toContain('ps-teks-pendek');

    $gaya = \Illuminate\Support\Str::between(prnBerkas(), '<style>', '</style>');

    // Dan pergantiannya memang terjadi di lebar sempit, bukan sekadar dua
    // bentuk yang keduanya selalu tampil.
    expect($gaya)->toMatch('/@media \(max-width: 575\.98px\)[^}]*\{\s*\.ps-rinci \.ps-teks-panjang \{ display: none; \}/');
});

test('keadaan kosong memakai dsb-kosong, bukan kartu kosong Bootstrap', function () {
    /*
     | Pesan yang tidak bisa diambil harus terbaca sebagai "sambungan sedang
     | tidak bisa dipakai", bukan sebagai halaman yang rusak — dan jalan
     | pulangnya harus ada di layar yang sama.
     */
    Http::clearResolvedInstances();
    app()->forgetInstance(Illuminate\Http\Client\Factory::class);
    Http::fake(['*' => Http::response(['data' => []], 200)]);

    $html = Livewire::test(OrchaPesanDetail::class, ['id' => 8])->html();

    expect($html)
        ->toContain('dsb-kartu-isi dsb-kosong')
        ->toContain('Pesan ini belum bisa ditampilkan')
        ->toContain('Kembali ke kotak masuk')
        // Markup, bukan nama kelas telanjang: namanya ikut disebut di
        // lembar gaya bersama yang dimuat halaman ini.
        ->not->toContain('class="empty-state-icon-wrapper');
});

test('tidak ada kelas berdisplay yang menempel pada simpul wire:loading', function () {
    /*
     | Cacat yang sudah TERJADI di putaran ini, dan tidak menimbulkan satu pun
     | galat.
     |
     | Livewire menyembunyikan keadaan "sedang memuat" lewat satu aturan yang
     | disuntiknya di kepala halaman:
     |
     |     [wire\:loading][wire\:loading] { display: none }
     |
     | Pemilihnya dua atribut — kekhususan 0,2,0. Begitu lembar gaya layar ini
     | memberi display kepada kelas yang menempel pada simpul yang sama dengan
     | kekhususan setara atau lebih (".ps-rinci .ps-tombol-isi" juga 0,2,0,
     | dan ditulis belakangan), aturan Livewire KALAH dan tombolnya berbunyi
     | "Tandai Dibaca ⟳ Menyimpan…" sekaligus — selamanya, di produksi, bukan
     | cuma di tangkapan pratinjau.
     |
     | Penjaganya umum, bukan menyebut satu kelas: ia mengumpulkan kelas mana
     | saja yang diberi display oleh lembar gaya layar ini, lalu menuntut tak
     | satu pun di antaranya menempel pada simpul ber-wire:loading.
     */
    $gaya = \Illuminate\Support\Str::between(prnBerkas(), '<style>', '</style>');

    // Kelas yang diberi display oleh lembar gaya layar ini.
    $berdisplay = [];
    foreach (preg_split('/\}/', $gaya) as $blok) {
        if (! str_contains($blok, 'display:')) {
            continue;
        }
        preg_match_all('/\.([a-z0-9-]+)/i', \Illuminate\Support\Str::before($blok, '{'), $cocok);
        $berdisplay = array_merge($berdisplay, $cocok[1] ?? []);
    }
    $berdisplay = array_values(array_unique($berdisplay));

    // Penjaga yang lolos hampa kalau daftarnya kosong: lembar gaya layar ini
    // MEMANG memberi display kepada beberapa kelas, dan kalau suatu hari
    // tidak lagi, penjaga ini harus berhenti berpura-pura memeriksa.
    expect($berdisplay)->not->toBeEmpty();

    $html = prnLayar(prnPesan(['sudah_dibaca' => false]));

    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    libxml_clear_errors();

    // name()="wire:loading", bukan @wire:loading: titik dua di XPath dibaca
    // sebagai awalan namespace, dan kuerinya memulangkan false — bukan nol
    // simpul, melainkan GALAT yang mudah tersangka sebagai "tidak ada".
    $muat = (new DOMXPath($dom))->query('//*[@*[name()="wire:loading"]]');
    expect($muat->length)->toBeGreaterThan(0);

    foreach ($muat as $simpul) {
        $kelas = preg_split('/\s+/', trim($simpul->getAttribute('class')), -1, PREG_SPLIT_NO_EMPTY);
        expect(array_intersect($kelas, $berdisplay))->toBe([]);
    }
});

test('kode pesanan bisa dibuka, tidak memaksa admin mengetik ulang', function () {
    /*
     | Sebagai tulisan, kodenya memaksa admin pindah layar lalu mengetik ulang
     | kode yang baru saja dilihatnya — dan kode pesanan panjang serta mudah
     | salah ketik. Daftar Pendaftaran dan Sewa sudah menerima ?cari=, jadi
     | tautannya tidak menuntut apa pun dari Orcha.
     |
     | Dua jenis diperiksa sekaligus: open trip mendarat di daftar
     | Pendaftaran, sewa kendaraan di daftar Sewa. Satu peta yang tertukar
     | memulangkan halaman yang SAH tetapi kosong — gagal dengan cara yang
     | terlihat seperti "datanya tidak ada".
     */
    $html = prnLayar(prnPesan(['pesanan_terkait' => [
        [
            'kode' => 'OT-1225-ABC123', 'jenis' => 'open_trip', 'jenis_label' => 'Open Trip',
            'keterangan' => 'Open Trip Bromo', 'status' => 'dp_masuk',
            'status_label' => 'DP Masuk', 'mulai' => '2027-01-20',
        ],
        [
            'kode' => 'SK-1124-ZZ0099', 'jenis' => 'sewa_kendaraan',
            'jenis_label' => 'Sewa Kendaraan', 'keterangan' => 'Hiace Premio',
            'status' => 'selesai', 'status_label' => 'Selesai', 'mulai' => '2026-11-02',
        ],
        // Jenis yang belum dikenal lemon: tetap tulisan, bukan tautan yang
        // mendarat di tempat salah.
        [
            'kode' => 'XX-0101-NNNN', 'jenis' => 'entah', 'jenis_label' => 'Entah',
            'keterangan' => 'Sesuatu', 'status' => 'baru',
            'status_label' => 'Baru', 'mulai' => null,
        ],
    ]]));

    $tautan = fn (string $kode) => prnSimpul($html, "//a[contains(.,'{$kode}')]")?->getAttribute('href');

    expect($tautan('OT-1225-ABC123'))
        ->toContain('/admin/orcha/pendaftaran')
        ->toContain('cari=OT-1225-ABC123');

    expect($tautan('SK-1124-ZZ0099'))
        ->toContain('/admin/orcha/penyewaan')
        ->toContain('cari=SK-1124-ZZ0099');

    expect($tautan('XX-0101-NNNN'))->toBeNull();
    expect($html)->toContain('XX-0101-NNNN');
});

test('daftar yang dipotong Orcha mengatakannya, tidak diam-diam', function () {
    /*
     | PesanResource memulangkan paling banyak lima trip, lima sewa, dan lima
     | pesan lain. Tanpa kalimatnya, pemesan yang sudah dua belas kali memesan
     | terlihat sepuluh kali — dan tidak ada apa pun di layar yang memberi
     | tahu bahwa daftarnya dipotong. Aturan yang sama dengan "limit(n) tanpa
     | penunjuk halaman adalah pemotongan diam-diam".
     */
    $lima = fn (int $n) => array_map(fn ($i) => [
        'kode' => 'OT-1225-A'.$i, 'jenis' => 'open_trip', 'jenis_label' => 'Open Trip',
        'keterangan' => 'Trip '.$i, 'status' => 'selesai', 'status_label' => 'Selesai',
        'mulai' => '2026-0'.(($i % 9) + 1).'-01',
    ], range(1, $n));

    $limaPesan = fn (int $n) => array_map(fn ($i) => [
        'id' => 100 + $i, 'keperluan_label' => 'Lainnya', 'pesan' => 'Pesan ke-'.$i,
        'sudah_dibaca' => true, 'dibuat_pada' => '2026-10-0'.(($i % 9) + 1).'T08:00:00+07:00',
    ], range(1, $n));

    // Penuh: kalimatnya muncul.
    $penuh = prnLayar(prnPesan([
        'pesanan_terkait' => $lima(5), 'pesan_lain' => $limaPesan(5),
    ]));
    expect($penuh)
        ->toContain('Yang ditampilkan 5 pesanan terbaru saja')
        ->toContain('Yang ditampilkan 5 pesan terbaru saja');

    // Belum penuh: kalimatnya TIDAK muncul. Tanpa sisi ini, penjaganya lolos
    // untuk layar yang selalu mengaku terpotong.
    $sedikit = prnLayar(prnPesan([
        'pesanan_terkait' => $lima(2), 'pesan_lain' => $limaPesan(1),
    ]));
    expect($sedikit)
        ->not->toContain('pesanan terbaru saja')
        ->not->toContain('pesan terbaru saja');
});

test('membuka pesan menandainya dibaca sendiri, tanpa menunggu tombol', function () {
    /*
     | Keterangan tandaiDibaca() SUDAH menjanjikan ini sejak layar ini dibuat —
     | "ditandai sendiri, bukan lewat tombol terpisah" — tetapi kodenya tidak
     | pernah memanggilnya dari mana pun selain tombol. Janji di satu tempat,
     | kenyataan di tempat lain, dan yang membacanya percaya pada janjinya.
     |
     | Akibatnya nyata, bukan soal kerapian: pesan yang sudah dibuka, dibaca,
     | dan dibalas lewat WhatsApp tetap terhitung "belum dibaca" di lonceng dan
     | di pita tab. Angka yang tidak pernah turun adalah angka yang berhenti
     | dipercaya — dan sesudah itu pesan yang BENAR-BENAR baru ikut tidak
     | terlihat.
     */
    $html = prnLayar(prnPesan(['sudah_dibaca' => false]));

    Http::assertSent(function ($permintaan) {
        return $permintaan->method() === 'PATCH'
            && str_contains($permintaan->url(), '/pesan/8/dibaca');
    });

    /*
     | Dan layarnya tidak menunggu satu putaran lagi untuk mengatakannya:
     | lencana "Belum dibaca" yang masih terpasang sesudah penandaannya
     | berhasil membuat admin menekan tombolnya sekali lagi.
     |
     | Diperiksa lewat XPath pada lencana DI KEPALA, bukan dengan mencari
     | kalimatnya di seluruh halaman: kata "Belum dibaca" juga tertulis pada
     | tombol jalan-pulang di bilah ("Tandai Belum Dibaca") dan pada lencana
     | pesan lain dari pengirim yang sama. Jarum seluruh halaman tidak bisa
     | membedakan ketiganya.
     */
    expect(prnSimpul($html,
        "//span[contains(@class,'ps-lencana-kepala')]"
        ."/span[contains(@class,'is-biru')][contains(.,'Belum dibaca')]"
    ))->toBeNull();

    expect(prnSimpul($html,
        "//span[contains(@class,'ps-lencana-kepala')]"
        ."/span[contains(@class,'is-hijau')][contains(.,'Dibaca')]"
    ))->not->toBeNull();
});

test('penandaan otomatis yang gagal tidak menyulap halaman jadi pesan galat', function () {
    /*
     | Orcha sedang tidak terjangkau SESUDAH isi pesannya terlanjur dimuat.
     |
     | Yang gagal cuma penandanya; pesannya sendiri ada di tangan dan terbaca
     | di layar. Pita merah "tidak bisa dihubungi" di atas halaman yang isinya
     | lengkap akan dibaca sebagai "pesan ini tidak bisa ditampilkan" — padahal
     | ditampilkan, dan yang ditunggu admin (isi pertanyaannya) sudah ada.
     |
     | Gantinya: tombol "Tandai Dibaca" tetap tersedia, jadi penandanya bisa
     | diselesaikan begitu sambungannya pulih. Itulah satu-satunya keadaan yang
     | masih memerlukan tombol itu.
     */
    Http::clearResolvedInstances();
    app()->forgetInstance(Illuminate\Http\Client\Factory::class);

    $pesan = prnPesan(['sudah_dibaca' => false]);

    // Urutannya menentukan: yang lebih khusus lebih dulu, kalau tidak
    // '*/pesan/*' ikut menelan jalur /dibaca dan kegagalannya tidak pernah
    // terjadi — ujinya hijau tanpa pernah menguji apa pun.
    Http::fake([
        '*/pesan/8/dibaca' => Http::response(['pesan' => 'Server kacau'], 500),
        '*/pesan/*' => Http::response(['data' => $pesan]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::test(OrchaPesanDetail::class, ['id' => 8])->html();

    expect($html)
        ->toContain('masih ada kursi untuk 4 orang')   // isinya tetap tergambar
        ->toContain('Tandai Dibaca')                   // jalan menyelesaikannya
        // Pita galatnya .og-galat di partials/galat-dsb. Jarumnya MARKUP, bukan
        // nama kelas telanjang: kelas itu ikut tertulis di lembar gayanya
        // sendiri yang selalu ikut terkirim, jadi jarum telanjang akan cocok
        // selamanya dan penjaganya lolos hampa.
        ->not->toContain('<div class="dsb-kartu k-12 og-galat">');
});
