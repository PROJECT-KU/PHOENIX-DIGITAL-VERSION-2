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

    preg_match_all('/\.dt-tabel thead th:nth-child\(\d\) \{ width: (\d+)%/', $html, $cocok);

    expect($cocok[1])->toHaveCount(5);
    expect(array_sum(array_map('intval', $cocok[1])))->toBe(100);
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
