<?php

/**
 * Layar Daftar Tunggu sesudah pindah ke bahasa rupa dsb-* (31 Des 2026).
 *
 * Layar ini sebelumnya tidak punya satu pun uji tampilan. Yang dijaga di sini
 * bukan "kelasnya ada": tiap uji menjaga satu cacat yang bisa muncul diam-diam
 * di layar ini, dan tiap satunya menyebut cacatnya.
 */

use App\Livewire\Pages\Admin\Orcha\DaftarTunggu\OrchaDaftarTungguList;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->flush();
});

/** Satu baris antrean, sebentuk dengan jawaban Orcha. */
function dtlBaris(array $ganti = []): array
{
    return array_replace([
        'id' => 51,
        'nama' => 'Bu Yanti Kusumawardani',
        'whatsapp' => '081233344455',
        'email' => null,
        'jumlah_peserta' => 4,
        'paket' => 'Open Trip Bromo Midnight 2H1M',
        'paket_id' => 7,
        'menunggu_sejak' => '2026-12-20T09:00:00+07:00',
        'dikabari_pada' => '2026-12-30T08:00:00+07:00',
        'dihubungi_pada' => null,
        'dihubungi_oleh' => null,
        'keberangkatan_id' => null,
        'rombongan' => null,
        'ditawarkan_pada' => null,
        'ditahan_sampai' => null,
        'keadaan_tawaran' => 'belum',
        'catatan' => null,
        'keberangkatan_diminati_id' => null,
        'diminati' => null,
        'paket_uuid' => 'uuid-bromo',
        'antrean_ke' => 3,
        'antrean_dari' => 12,
    ], $ganti);
}

/**
 * Komponen daftar yang sudah termuat, dengan Orcha dipalsukan.
 *
 * Penyiapan dan pembantunya DITULIS ULANG di berkas ini, bukan meminjam
 * berkas uji lain lewat require_once: beforeEach() milik Pest terikat pada
 * BERKAS, dan yang di-require tidak membawa penyiapannya ikut — seluruh ujinya
 * merah dengan galat yang tidak menyebut satu pun hal yang sedang diuji.
 */
function dtlUji(?array $baris = null, array $meta = []): \Livewire\Features\SupportTesting\Testable
{
    Http::clearResolvedInstances();
    app()->forgetInstance(Illuminate\Http\Client\Factory::class);
    cache()->flush();

    // null berarti "pakai baris contoh", [] berarti "antreannya memang
    // kosong". Dibedakan karena uji keadaan kosong justru mengirim []: dengan
    // satu nilai bawaan saja, uji itu diam-diam mendapat satu baris dan lulus
    // atas sesuatu yang tidak pernah diperiksanya.
    $isi = $baris ?? [dtlBaris()];

    Http::fake([
        // Dipakai rombonganPaket() lewat rujukan('paket_wisata').
        '*/rujukan' => Http::response(['data' => ['paket_wisata' => [
            ['id' => 7, 'name' => 'Open Trip Bromo Midnight 2H1M', 'keberangkatan' => [
                ['id' => 301, 'aktif' => true, 'tanggal_berangkat' => '2027-01-20',
                    'rentang_tanggal' => '20–22 Jan 2027', 'sisa_kursi' => 2],
                ['id' => 302, 'aktif' => true, 'tanggal_berangkat' => '2027-02-14',
                    'rentang_tanggal' => '14–16 Feb 2027', 'sisa_kursi' => 5],
            ]],
        ]]]),
        '*/paket-wisata/*' => Http::response(['data' => ['keberangkatan' => []]]),
        '*/daftar-tunggu*' => Http::response([
            'data' => $isi,
            'meta' => array_replace([
                'halaman' => 1,
                'halaman_terakhir' => 1,
                'total' => count($isi),
                'perlu_dihubungi' => 2,
                'paket' => [7 => 'Open Trip Bromo Midnight 2H1M'],
            ], $meta),
        ]),
        '*' => Http::response([], 200),
    ]);

    return Livewire::actingAs(dtlAdmin())->test(OrchaDaftarTungguList::class);
}

function dtlAdmin(): \App\Models\User
{
    $peran = \App\Models\Role::create(['name' => 'uji-daftar-tunggu-'.uniqid(), 'description' => 'uji']);

    $izin = \App\Models\Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $peran->permissions()->attach($izin->id);

    return \App\Models\User::factory()->create(['role_id' => $peran->id]);
}

function dtlXpath(string $html): DOMXPath
{
    $doc = new DOMDocument;
    @$doc->loadHTML('<?xml encoding="utf-8"?>'.$html);

    return new DOMXPath($doc);
}

test('layarnya memakai bahasa rupa dsb, bukan kartu Bootstrap', function () {
    /*
     | Permintaan pemilik proyek: "perbaiki tampilan untuk fitur daftar tunggu
     | nya seperti pendaftaran trip".
     |
     | Yang dijaga bukan cuma markahnya. Lembar gayanya harus BENAR-BENAR ikut
     | dimuat: tanpa @include dasbor-gaya, seluruh kelas dsb-* tertulis apa
     | adanya tanpa satu pun aturan yang menggayainya — halamannya tetap 200,
     | tanpa satu pun galat, dan yang tergambar halaman telanjang.
     */
    $html = dtlUji()->html();

    $this->assertStringContainsString('.dsb-kartu {', $html,
        'Lembar gaya dasbor tidak ikut dimuat.');

    $x = dtlXpath($html);

    expect($x->query('//header[contains(@class, "dsb-hero")]')->length)->toBe(1);
    expect($x->query('//table[contains(@class, "dsb-tabel")]')->length)->toBe(1);

    /*
     | Dan bentuk lamanya BENAR-BENAR hilang, bukan sekadar tertimpa yang
     | baru. Dua bahasa rupa dalam satu layar justru yang hendak diperbaiki.
     |
     | Diperiksa lewat @class, BUKAN str_contains atas nama kelasnya: nama
     | kelas telanjang ikut cocok dengan LEMBAR GAYA bersama yang masih
     | memuat aturan untuk layar Orcha lain yang belum pindah — dan penjaganya
     | merah selamanya atas sesuatu yang sudah benar. Jebakan yang sudah
     | menggigit di repo ini, dan menggigit lagi di sini pada putaran pertama.
     */
    foreach (['rounded-4', 'orcha-tabel', 'orcha-gulung', 'bg-primary-subtle',
        'bg-danger-subtle', 'form-select', 'orcha-aksi'] as $lama) {
        expect($x->query('//*[contains(concat(" ", normalize-space(@class), " "), " '.$lama.' ")]')->length)
            ->toBe(0, "Markah lama .{$lama} masih tergambar");
    }
});

test('lebar kolom tabelnya berjumlah 100 persen', function () {
    /*
     | Kolom tanpa lebar menyerap SELURUH sisa lebar kartu, dan lubangnya cuma
     | berpindah tempat — sudah terjadi dua kali di repo ini. Dijaga angkanya,
     | bukan keberadaan aturannya: lima persen yang berjumlah 92 tetap lolos
     | dari pemeriksaan "ada aturan lebar".
     */
    $html = dtlUji()->html();

    /*
     | Dibaca PER BLOK media, dan yang dijumlah hanya kolom yang BLOK ITU
     | sebutkan.
     |
     | Sejak 768–991px punya lebarnya sendiri, menjumlah semua angka width di
     | berkas ini menghasilkan 130 — bukan karena ada yang salah, melainkan
     | karena di pita itu dua kolom (.k-sedang dan .k-lebar) memang TIDAK
     | tergambar dan lebarnya tidak ikut dihitung peramban. Blok yang menambal
     | sebagian kolom karena itu dijumlah sendiri, dan jumlahnya juga 100.
     */
    preg_match_all('/@media[^{]+\{(?:[^{}]|\{[^{}]*\})*\}/', $html, $blok);

    $diukur = 0;

    foreach ($blok[0] as $satu) {
        preg_match_all('/\.dt-tabel thead th:nth-child\(\d\) \{ width: (\d+)%/', $satu, $cocok);

        /*
         | Blok yang menyentuh kolom ini TANPA menyebut lebarnya dilewati —
         | mis. yang cuma merapatkan judul kolom Aksi ke kanan. Diperiksa juga,
         | ia menyumbang jumlah NOL dan penjaganya merah untuk blok yang tidak
         | ada hubungannya dengan lebar kolom.
         */
        if ($cocok[1] === []) {
            continue;
        }

        expect(count($cocok[1]))->toBeGreaterThanOrEqual(3);
        expect(array_sum(array_map('intval', $cocok[1])))->toBe(100);

        $diukur++;
    }

    // Penjaga yang lolos hampa: tanpa ini ia tetap hijau pada berkas yang
    // kehilangan SELURUH lebar kolomnya.
    expect($diukur)->toBeGreaterThanOrEqual(2);
});

test('baris yang perlu ditelepon ditandai barisnya, bukan cuma lencananya', function () {
    /*
     | Inilah satu-satunya baris yang menuntut perbuatan manusia di layar ini:
     | kursinya sudah terbuka, orangnya tanpa email, dan belum ada yang
     | meneleponnya. Di layar penuh dua puluh baris, lencana selebar 220px di
     | kolom keempat tidak cukup menarik mata.
     |
     | Dan urutan pemeriksaannya MENENTUKAN: dikabari_pada tidak berarti
     | "sudah dikabari", melainkan "kursi terbuka dan orang ini yang dipilih
     | sistem". Sebelumnya ia diperiksa lebih dulu, sehingga orang yang tidak
     | bisa dijangkau siapa pun tergambar hijau "Dikabari 2 jam lalu" — layar
     | yang mengatakan kebalikan dari kenyataan, tepat untuk orang yang paling
     | membutuhkan admin.
     */
    $x = dtlXpath(dtlUji()->html());

    $baris = $x->query('//tr[contains(concat(" ", normalize-space(@class), " "), " perlu ")]');
    expect($baris->length)->toBe(1);

    expect($x->query('.//*[contains(normalize-space(.), "Kursi terbuka — belum bisa dikabari")]', $baris->item(0))->length)
        ->toBeGreaterThan(0);

    // Yang SUDAH punya email tidak ikut ditandai: suratnya memang terkirim.
    $x2 = dtlXpath(dtlUji([dtlBaris(['email' => 'yanti@contoh.test'])])->html());

    expect($x2->query('//tr[contains(concat(" ", normalize-space(@class), " "), " perlu ")]')->length)->toBe(0);
    expect($x2->query('//*[contains(normalize-space(.), "Dikabari")]')->length)->toBeGreaterThan(0);
});

test('trip yang sedang dipilih terhitung sebagai saringan', function () {
    /*
     | Bentuk bawaan trait menghitung $filterStatus, dan layar ini tidak punya
     | penyaring status — ia menyaring per trip. Dipakai apa adanya, trip yang
     | sedang dipilih TIDAK terhitung: keadaan kosongnya berbunyi "Belum ada
     | yang menunggu" padahal yang benar "tidak ada yang cocok pada trip ini".
     |
     | Dua kalimat yang menuntut perbuatan berbeda: yang pertama menyuruh admin
     | pergi, yang kedua menyuruhnya melebarkan saringan.
     */
    $uji = dtlUji([], ['total' => 0, 'perlu_dihubungi' => 0]);

    expect($uji->instance()->adaSaringan())->toBeFalse();
    $uji->assertSee('Belum ada yang menunggu');

    $uji->set('filterPaket', '7');
    expect($uji->instance()->adaSaringan())->toBeTrue();
    $uji->assertSee('Tidak ada yang cocok');

    // Dan pengosongnya benar-benar mengosongkan KEDUANYA.
    $uji->set('cari', 'yanti')->call('bersihkanSaringan');
    expect($uji->get('filterPaket'))->toBe('');
    expect($uji->get('cari'))->toBe('');
});

test('lebih dari satu rombongan memakai lembar popover, bukan panel di dalam tabel', function () {
    /*
     | Dulu elemen rincian ber-panel absolut, dan panelnya TERPANGKAS
     | pembungkus tabel: pembungkus itu menulis overflow-x saja, dan CSS
     | memaksa overflow-y ikut — jadi ia memangkas TEGAK tanpa seorang pun
     | pernah menuliskannya. Terukur: 97px dari panel 115px keluar kotak di
     | 1280.
     |
     | popover menggambar di LAPIS ATAS, di luar setiap pemangkas. Namanya
     | berganti saat layar ini pindah ke dsb-* (.orcha-gulung jadi
     | .dsb-tabel-bungkus), tetapi pemangkasannya persis sama — jadi
     | penjaganya ikut pindah, tidak dibuang.
     */
    $x = dtlXpath(dtlUji()->html());

    $lembar = $x->query('//div[@popover][contains(@class, "dt-lembar")]');
    expect($lembar->length)->toBe(1);

    // Kedua tanggalnya ada, dan masing-masing menahan rombongan yang berbeda.
    expect($x->query('.//button[contains(@class, "dt-lembar-pilih")]', $lembar->item(0))->length)->toBe(2);

    // Namanya disebut di dalam lembarnya. Lembar yang melayang di tengah layar
    // kehilangan barisnya: tanpa nama, yang menekannya tidak lagi tahu kursi
    // itu ditahan untuk siapa.
    expect($x->query('.//*[contains(normalize-space(.), "untuk Bu Yanti")]', $lembar->item(0))->length)
        ->toBeGreaterThan(0);
});

test('tombol WhatsApp tetap tautan ber-x-on:click, bukan wire:click', function () {
    /*
     | Livewire menahan perilaku bawaan tautan, sehingga WhatsApp-nya tidak
     | jadi terbuka; Alpine tidak. Kalau pemindahan rupa diam-diam
     | menggantinya jadi wire:click, tombolnya tetap tergambar benar dan
     | penandanya tetap terpasang — yang hilang cuma WhatsApp-nya terbuka, dan
     | itu tidak terlihat dari markah mana pun.
     */
    $x = dtlXpath(dtlUji()->html());

    $wa = $x->query('//a[contains(@href, "api.whatsapp.com")]');
    expect($wa->length)->toBe(1);

    expect($wa->item(0)->getAttribute('x-on:click'))->toContain('tandaiDihubungi');
    expect($wa->item(0)->getAttribute('wire:click'))->toBe('');
    expect($wa->item(0)->getAttribute('target'))->toBe('_blank');
});

test('lencana kabar boleh membungkus, supaya tidak menindih kolom di sebelahnya', function () {
    /*
     | .dsb-lencana memakai white-space: nowrap — benar untuk "Dibalas", salah
     | untuk "Kursi 20–22 Jan 2027 ditahan sampai 31 Des, 18:00" di kolom 24%.
     | Perpotongan kotak di alat ukur TIDAK menangkapnya: keduanya sel yang
     | bersebelahan, bukan elemen yang bertumpuk. Cacat yang sama sudah
     | menggigit di kolom Keperluan layar Pesan Kontak.
     */
    $html = dtlUji([dtlBaris([
        'keadaan_tawaran' => 'ditahan',
        'rombongan' => '20–22 Jan 2027',
        'ditahan_sampai' => '2026-12-31T18:00:00+07:00',
    ])])->html();

    expect($html)->toContain('.dt-kabar > .dsb-lencana')
        ->toContain('white-space: normal');

    // Dan labelnya benar-benar dirangkai utuh, bukan terpenggal oleh direktif
    // bersyarat yang menempel pada kata sebelumnya — jebakan yang membuat
    // SELURUH berkas gagal dikompilasi, dan sudah menggigit dua kali.
    expect($html)->toContain('Kursi 20–22 Jan 2027 ditahan sampai 31 Des, 18:00');
});

/*
 |==============================================================================
 | Yang ditambahkan 31 Des 2026 sesudah telaah "apa yang kurang"
 |==============================================================================
 |
 | Tujuh kekurangan dikerjakan sekaligus. Tiap uji di bawah menjaga satu
 | di antaranya, dan masing-masing menyebut apa yang terjadi sebelumnya.
 */

test('kalimat pembukanya tidak lagi menjanjikan email untuk semua orang', function () {
    /*
     | Judulnya dulu "Mereka dikabari otomatis", dan itu TIDAK BENAR.
     |
     | Sampai hari ini borang antrean di situs tidak pernah menanyakan email,
     | jadi seluruh antrean tidak punya alamat dan nol surat pernah terkirim —
     | sementara layar ini mengatakan mereka sudah dikabari. Admin yang
     | memercayainya tidak menelepon siapa pun, tepat untuk orang-orang yang
     | hanya bisa dijangkau lewat telepon.
     */
    $html = dtlUji()->html();

    expect($html)->not->toContain('<h2 class="dsb-kartu-judul">Mereka dikabari otomatis</h2>');
    $this->assertStringContainsString('Yang punya email dikabari otomatis', $html);
    $this->assertStringContainsString('Yang tidak mencantumkan email hanya ditandai di sini', $html);
});

test('saringan perlu dihubungi dikirim ke Orcha, bukan disaring sehalaman', function () {
    /*
     | Angkanya sudah lama tampil di dua tempat tanpa pernah mengantar ke
     | pekerjaannya. Menyaringnya di sisi lemon tidak bisa: daftarnya
     | berhalaman, jadi "3 dari 7" akan tampil seolah itu seluruhnya.
     */
    $uji = dtlUji();

    $uji->call('saringPerlu', true)
        ->assertSet('perluSaja', true)
        ->assertSet('halaman', 1);

    Http::assertSent(fn ($r) => str_contains($r->url(), '/daftar-tunggu')
        && str_contains($r->url(), 'perlu_dihubungi=1'));

    // Dan ia terhitung sebagai saringan: keadaan kosong yang berbunyi "belum
    // ada yang menunggu" di layar yang SEDANG disaring menyuruh admin pergi,
    // padahal yang benar menyuruhnya melebarkan saringan.
    expect($uji->instance()->adaSaringan())->toBeTrue();

    $uji->call('bersihkanSaringan')->assertSet('perluSaja', false);
});

test('pil saringan membawa angkanya dan bisa ditekan', function () {
    $x = dtlXpath(dtlUji(null, ['total' => 20, 'perlu_dihubungi' => 7])->html());

    $pil = $x->query('//button[contains(concat(" ", normalize-space(@class), " "), " dt-pil-btn ")]');

    expect($pil->length)->toBe(2);
    expect($pil->item(0)->textContent)->toContain('Semua')->toContain('20');
    expect($pil->item(1)->textContent)->toContain('Perlu dihubungi')->toContain('7');

    // Angka pada pil AKTIF wajib kontras — putih tembus pandang di atas warna
    // pekat menghilang, dan angka itulah isi utamanya.
    $this->assertStringContainsString('.dt-pil-btn.aktif > small { background: rgba(255, 255, 255, .22); color: #fff; }',
        dtlUji()->html());
});

test('tanggal yang diminta peminatnya ikut tampil', function () {
    /*
     | Sejak kabar kursi terbuka disaring memakainya, inilah yang menentukan
     | apakah orang ini ikut dikabari saat satu rombongan kehilangan kursinya.
     | Tanpa ditampilkan, admin menahan kursi tanggal yang justru sudah ia
     | tolak lewat borang.
     */
    $html = dtlUji([dtlBaris(['diminati' => '14–16 Feb 2027'])])->html();
    $this->assertStringContainsString('14–16 Feb 2027', $html);

    // Yang tidak menyebut tanggal berbunyi "Tanggal mana saja", bukan "—":
    // tanda pisah di sini terbaca "datanya hilang", padahal itu jawaban yang
    // sah dan menentukan — ia ikut dikabari untuk tanggal mana pun.
    $sepi = dtlXpath(dtlUji([dtlBaris(['diminati' => null])])->html());
    $diminati = $sepi->query('//*[contains(concat(" ", normalize-space(@class), " "), " dt-diminati ")]');

    expect($diminati->length)->toBe(1);
    expect(trim($diminati->item(0)->textContent))->toContain('Tanggal mana saja');
});

test('catatan tampil di barisnya dan bisa disunting tanpa lembar melayang', function () {
    /*
     | Catatan yang harus dibuka dulu untuk dibaca adalah catatan yang tidak
     | dibaca: yang menelepon dua puluh orang tidak membuka dua puluh panel
     | lebih dulu. Jadi isinya tampil di barisnya.
     |
     | Penyuntingnya BARIS TAMBAHAN, bukan popover: lembar popover tertutup
     | sendiri setiap kali Livewire menggambar ulang, dan yang mengetik kalimat
     | panjang kehilangannya di tengah jalan.
     */
    $catatan = 'Minta dikabari Februari saja, rombongan kantor.';

    $uji = dtlUji([dtlBaris(['catatan' => $catatan])]);
    $this->assertStringContainsString($catatan, $uji->html());

    $uji->call('bukaCatatan', 51, $catatan)
        ->assertSet('catatId', 51)
        ->assertSet('catatTeks', $catatan);

    $x = dtlXpath($uji->html());
    expect($x->query('//tr[contains(@class, "dt-baris-catat")]')->length)->toBe(1);

    /*
     | Isinya harus ADA DI DALAM elemennya.
     |
     | wire:model tanpa .live tidak mengisi textarea dari sisi klien: yang
     | tergambar isi elemennya, dan elemen kosong tetap kosong walau
     | propertinya berisi. Membuka catatan yang SUDAH ADA memajang kotak
     | kosong, dan menekan simpan di situ menghapus catatannya — tanpa satu
     | pun galat. Terlihat pertama kali dari PNG, bukan dari ketujuh angka.
     */
    $kotak = $x->query('//textarea[@id="dt-catat-51"]');
    expect($kotak->length)->toBe(1);
    expect(trim($kotak->item(0)->textContent))->toBe($catatan);

    $uji->set('catatTeks', 'Nomornya ganti ke 0813.')->call('simpanCatatan')
        ->assertSet('catatId', null);

    Http::assertSent(fn ($r) => str_contains($r->url(), '/daftar-tunggu/51/catatan')
        && $r->method() === 'PATCH'
        && ($r->data()['catatan'] ?? null) === 'Nomornya ganti ke 0813.');
});

test('nomor antrean dan jumlah peserta tampil sebagai keping tersendiri', function () {
    /*
     | "Saya nomor berapa" adalah pertanyaan pertama orang yang menelepon, dan
     | sebelum ini tidak ada jawabannya di layar mana pun.
     |
     | Jumlah pesertanya dulu ditulis sebagai ekor nomor telepon sesudah titik
     | tengah — angka yang dibandingkan dengan "sisa 2" pada setiap penahanan
     | kursi, terbaca paling belakangan.
     */
    $x = dtlXpath(dtlUji([dtlBaris(['antrean_ke' => 3, 'antrean_dari' => 12])])->html());

    $urut = $x->query('//*[contains(concat(" ", normalize-space(@class), " "), " dt-urut ")]');
    expect($urut->length)->toBe(1);
    expect(trim($urut->item(0)->textContent))->toBe('3');
    expect($urut->item(0)->getAttribute('title'))->toContain('ke-3 dari 12');

    $orang = $x->query('//*[contains(concat(" ", normalize-space(@class), " "), " dt-orang ")]');
    expect($orang->length)->toBe(1);
    expect(trim($orang->item(0)->textContent))->toBe('4 orang');
});

test('lamanya menunggu disertai tanggal mutlaknya', function () {
    /*
     | "6 hari yang lalu" tidak bisa dibacakan di telepon dan tidak bisa
     | dicocokkan dengan catatan siapa pun — yang ditanyakan orang yang
     | menelepon justru "sejak kapan", dan admin menjawabnya dengan menghitung
     | mundur di kepalanya.
     */
    $x = dtlXpath(dtlUji([dtlBaris(['menunggu_sejak' => '2026-12-20T09:00:00+07:00'])])->html());

    $tgl = $x->query('//*[contains(concat(" ", normalize-space(@class), " "), " dt-tanggal ")]');

    expect($tgl->length)->toBe(1);
    expect(trim($tgl->item(0)->textContent))->toBe('20 Des 2026');
});

test('tombol aksi punya label, bukan hanya title yang menunggu disorot', function () {
    /*
     | Ikon tanpa label cuma bisa dibaca dari title, dan title muncul saat
     | DISOROT — hover yang tidak ada di tablet maupun ponsel, tepat di tempat
     | salah-tekan paling mungkin. Lencana bookmark tidak mengatakan "tahan
     | kursi" kepada siapa pun yang belum pernah diberitahu.
     */
    $html = dtlUji()->html();
    $x = dtlXpath($html);

    $label = [];

    foreach ($x->query('//*[contains(concat(" ", normalize-space(@class), " "), " dt-btn-teks ")]') as $el) {
        $label[] = trim($el->textContent);
    }

    expect($label)->toContain('Tahan kursi')
        ->toContain('WhatsApp')
        ->toContain('Catatan')
        ->toContain('Daftarkan')
        ->toContain('Keluarkan');

    // Dan labelnya BENAR-BENAR tergambar di bawah 992px. Tanpa aturan ini ia
    // cuma kelas yang tidak pernah terlihat di mana pun — penjaga yang lolos
    // hampa sambil tetap hijau.
    $this->assertStringContainsString('.dt-btn-teks { display: none; }', $html);
    $this->assertStringContainsString('@media (max-width: 991.98px) {', $html);
    $this->assertStringContainsString('.dt-tabel .dt-btn-teks {', $html);
});

test('tombol daftarkan menitipkan isiannya lewat simpanan, bukan lewat alamat', function () {
    /*
     | Nama dan nomor WhatsApp di query string ikut tercatat di log peladen,
     | dan data pelanggan tidak boleh masuk log.
     */
    $uji = dtlUji([dtlBaris(['keberangkatan_id' => 301])]);

    $uji->call('daftarkanOrang', 51)
        ->assertRedirect(route('admin.orcha.pendaftaran.daftarkan', ['antrean' => 51]));

    $titipan = cache()->get(OrchaDaftarTungguList::kunciSerahTerima(51));

    expect($titipan['nama'])->toBe('Bu Yanti Kusumawardani');
    expect($titipan['whatsapp'])->toBe('081233344455');
    expect($titipan['jumlah_peserta'])->toBe(4);
    expect($titipan['paket_id'])->toBe(7);
    expect($titipan['keberangkatan_id'])->toBe(301);
});

test('tombol daftarkan memakai tanggal yang DIMINTA kalau kursinya belum ditahan', function () {
    // Rombongan yang kursinya sedang ditahan lebih dulu; kalau belum ditahan,
    // tanggal yang ia minta sendiri. Tanpa cabang kedua, borangnya terbuka
    // dengan kotak tanggal kosong untuk orang yang sudah menyebutkan
    // tanggalnya di borang publik.
    dtlUji([dtlBaris(['keberangkatan_id' => null, 'keberangkatan_diminati_id' => 302])])
        ->call('daftarkanOrang', 51);

    expect(cache()->get(OrchaDaftarTungguList::kunciSerahTerima(51))['keberangkatan_id'])->toBe(302);
});

test('borang tambah antrean mengirim seluruh isiannya ke Orcha', function () {
    /*
     | Borang publiknya hanya terbuka pada paket yang kuotanya habis, dan hanya
     | bisa dipakai orang yang membuka halamannya sendiri. Yang MENELEPON
     | kantor — sebagian besar peminat — tidak punya jalan masuk sama sekali,
     | jadi antrean yang dipakai memutuskan "layakkah dibuka keberangkatan
     | tambahan" cuma memuat sebagian dari permintaan yang tertahan.
     */
    $uji = dtlUji();

    $uji->assertDontSee('Masukkan ke antrean')
        ->call('bukaBorangTambah')
        ->assertSet('borangTambah', true)
        ->assertSee('Masukkan ke antrean');

    $uji->set('tNama', 'Pak Bambang Sutejo')
        ->set('tWa', '0812-7777-8888')
        ->set('tEmail', 'bambang@contoh.test')
        ->set('tJumlah', 6)
        ->set('tPaket', '7')
        ->set('tTanggal', '302')
        ->set('tCatatan', 'Menelepon kantor.')
        ->call('simpanAntreBaru')
        ->assertHasNoErrors()
        ->assertSet('borangTambah', false);

    Http::assertSent(function ($r) {
        if ($r->method() !== 'POST' || ! str_ends_with($r->url(), '/daftar-tunggu')) {
            return false;
        }

        return $r->data()['nama'] === 'Pak Bambang Sutejo'
            && $r->data()['whatsapp'] === '0812-7777-8888'
            && $r->data()['email'] === 'bambang@contoh.test'
            && $r->data()['jumlah_peserta'] === 6
            && $r->data()['travel_package_id'] === 7
            && $r->data()['keberangkatan_diminati_id'] === 302;
    });
});

test('borang tambah menolak isian yang tidak masuk akal sebelum menembak Orcha', function () {
    /*
     | Jumlah peserta nol atau nama satu huruf ditolak Orcha juga — tetapi
     | ditolak DI SINI berarti admin melihat medan mana yang salah, bukan satu
     | pita merah di atas borang yang tidak menunjuk ke mana pun.
     */
    $uji = dtlUji()->call('bukaBorangTambah');

    $uji->set('tNama', 'Bu')->set('tWa', '')->set('tJumlah', 0)->set('tPaket', '')
        ->call('simpanAntreBaru')
        ->assertHasErrors(['tNama', 'tWa', 'tJumlah', 'tPaket']);

    Http::assertNotSent(fn ($r) => $r->method() === 'POST' && str_ends_with($r->url(), '/daftar-tunggu'));
});

test('mengganti trip mengosongkan tanggal yang sudah terpilih', function () {
    // Tanggalnya milik trip yang lama; dibiarkan, Orcha menolak dengan
    // "Tanggal itu bukan milik trip yang dipilih" — penolakan untuk sesuatu
    // yang tidak pernah dipilih admin, dan itu terbaca sebagai galat sistem.
    dtlUji()->call('bukaBorangTambah')
        ->set('tTanggal', '301')
        ->set('tPaket', '9')
        ->assertSet('tTanggal', '');
});
