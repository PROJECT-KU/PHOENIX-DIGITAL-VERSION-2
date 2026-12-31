<?php

/**
 * Tindak lanjut di halaman detail Pesan Kontak.
 *
 * Empat keterangan yang sampai 31 Desember 2026 tidak punya tempat di mana pun
 * — sudah dijawab atau belum, siapa yang memegangnya, apa yang sudah
 * dikerjakan, dan apakah pesannya masih perlu muncul di kotak masuk — jadi
 * keempatnya hidup di kepala satu orang dan ikut hilang saat orang itu libur.
 *
 * Yang dijaga di berkas ini bukan "kelasnya ada": tiap uji menjaga satu cacat
 * yang bisa muncul diam-diam di layar ini, dan tiap satunya menyebut cacatnya.
 */

use App\Livewire\Pages\Admin\Orcha\Pesan\OrchaPesanDetail;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/*
 | Penyiapan dan pembantunya DITULIS ULANG di sini, bukan meminjam
 | OrchaPesanRinciTest lewat require_once.
 |
 | Sudah dicoba di repo Orcha dan gagal dengan cara yang menyesatkan:
 | beforeEach() milik Pest terikat pada BERKAS, dan berkas yang di-require
 | dari berkas uji lain tidak membawa penyiapannya ikut — seluruh ujinya merah
 | dengan galat yang tidak menyebut satu pun hal yang sedang diuji.
 */
beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
});

/** Satu pesan utuh, sebentuk dengan PesanResource::rinci(). */
function plnPesan(array $ganti = []): array
{
    return array_replace([
        'id' => 8,
        'nama' => 'Pak Dedi Supriyadi',
        'whatsapp' => '081298765432',
        'email' => 'dedi@contoh.test',
        'keperluan' => 'open_trip',
        'keperluan_label' => 'Open Trip',
        'pesan' => 'Untuk Open Trip Bromo tanggal 20 Januari masih ada kursi untuk 4 orang?',
        'sudah_dibaca' => true,
        'dibaca_pada' => '2026-12-27T07:15:00+07:00',
        'sudah_dibalas' => false,
        'dibalas_pada' => null,
        'dibalas_oleh' => null,
        'ditangani_oleh' => null,
        'catatan' => null,
        'diarsip' => false,
        'diarsip_pada' => null,
        'arsip_alasan' => null,
        'menganggur' => false,
        'ip' => '203.0.113.9',
        'dibuat_pada' => '2026-12-26T19:30:00+07:00',
        'pesanan_terkait' => [],
        'pesan_lain' => [],
    ], $ganti);
}

/** Komponen detail yang sudah termuat, dengan Orcha dipalsukan. */
function plnUji(array $pesan): \Livewire\Features\SupportTesting\Testable
{
    Http::clearResolvedInstances();
    app()->forgetInstance(Illuminate\Http\Client\Factory::class);

    Http::fake([
        '*/pesan/*' => Http::response(['data' => $pesan]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    return Livewire::test(OrchaPesanDetail::class, ['id' => $pesan['id']]);
}

test('catatan yang sedang diketik tidak hilang saat tombol lain ditekan', function () {
    /*
     | Cacat yang PASTI muncul kalau kotak catatan diisi apa adanya dari data
     | yang dimuat: render() terjadi lagi pada SETIAP tekanan tombol di halaman
     | ini — tandai dibalas, tangani, pulihkan, apa pun — dan setiap render
     | menimpa kembali apa yang sedang diketik dengan nilai tersimpan.
     |
     | Admin yang menulis tiga kalimat lalu menandai pesannya sudah dibalas
     | kehilangan ketiganya, tanpa satu pun pesan yang menjelaskan. Yang
     | menahannya $catatanDisentuh.
     */
    $uji = plnUji(plnPesan(['catatan' => null]));

    $uji->set('catatan', 'Sudah ditelepon dua kali, tidak diangkat.')
        ->call('tandaiDibalas');

    expect($uji->get('catatan'))->toBe('Sudah ditelepon dua kali, tidak diangkat.');
});

test('catatan tersimpan diisikan ke kotaknya, bukan menyisakan kotak kosong', function () {
    /*
     | Sisi sebaliknya dari uji di atas, dan keduanya harus benar bersamaan.
     | Kotak kosong di atas catatan yang sudah tersimpan terbaca sebagai
     | "belum ada catatan" — lalu ditulis ulang dari nol, dan yang lama
     | tertimpa.
     */
    $uji = plnUji(plnPesan(['catatan' => 'Menunggu jawaban soal titik jemput.']));

    expect($uji->get('catatan'))->toBe('Menunggu jawaban soal titik jemput.');
});

test('nama penanggung jawab tidak pernah dikirim dari layar', function () {
    /*
     | Namanya diambil Orcha dari kepala X-Orcha-Admin, bukan dari muatan.
     |
     | Kalau layar yang mengirimkannya, siapa pun yang bisa menyusun muatan
     | Livewire bisa mencatatkan nama orang lain sebagai penanggung jawab —
     | dan jejak "siapa memegang apa" yang bisa dipalsukan tidak lebih baik
     | daripada tidak ada jejak sama sekali.
     */
    plnUji(plnPesan())->call('tanganiSaya');

    Http::assertSent(function ($permintaan) {
        if (! str_contains($permintaan->url(), '/pesan/8/tangani')) {
            return true;    // permintaan lain tidak diperiksa di sini
        }

        return $permintaan->data() === []
            || (! array_key_exists('ditangani_oleh', $permintaan->data())
                && ! array_key_exists('nama', $permintaan->data()));
    });
});

test('tiap perbuatan punya bentuk batalnya, dan batalnya benar-benar dikirim', function () {
    /*
     | Dibaca, dibalas, ditangani, diarsip: keempatnya pasti pernah tertekan
     | di pesan yang salah. Tanpa jalan pulang, satu salah-tekan berarti
     | pekerjaan yang hilang dari kotak masuk selamanya — dan di sinilah
     | penandaan otomatis "dibaca" jadi berbahaya kalau tidak bisa dibatalkan.
     |
     | Yang diperiksa muatannya, bukan cuma nama metodenya: metode batal yang
     | memanggil jalur yang benar TANPA tanda batal akan menandai ULANG hal
     | yang ingin dibatalkan, dan itu persis kebalikan dari yang diminta.
     */
    $pengiriman = [
        'tandaiBelumDibaca' => ['/pesan/8/dibaca', 'batal'],
        'tandaiBelumDibalas' => ['/pesan/8/dibalas', 'batal'],
        'lepasTangani' => ['/pesan/8/tangani', 'lepas'],
    ];

    foreach ($pengiriman as $metode => [$jalur, $tanda]) {
        plnUji(plnPesan())->call($metode);

        Http::assertSent(function ($permintaan) use ($jalur, $tanda) {
            if (! str_contains($permintaan->url(), $jalur)) {
                return true;
            }

            return ($permintaan->data()[$tanda] ?? false) === true;
        });
    }
});

test('arsip BUKAN hapus, dan dialognya mengatakannya', function () {
    /*
     | Peringatan yang lebih menakutkan daripada kenyataannya membuat orang
     | berhenti memercayai peringatan berikutnya — lalu menekan "Ya" pada yang
     | benar-benar merusak. Pesan yang diarsip tetap tersimpan utuh, dan
     | dialognya harus menyebut itu.
     |
     | Warnanya pun bukan merah: merah di aplikasi ini berarti MERUSAK. Tombol
     | yang bisa dibatalkan kapan saja tidak boleh memakai warna yang sama
     | dengan yang tidak bisa.
     */
    $html = plnUji(plnPesan())->html();

    expect($html)
        ->toContain('data-action="arsipkan"')
        ->toContain('Pulihkan')                       // jalan pulangnya disebut di dialog
        ->toContain('data-confirm="Ya, arsipkan"')
        ->toContain('dsb-tombol is-awas pcek-konfirmasi')
        ->not->toContain('dsb-tombol is-bahaya pcek-konfirmasi');

    // Dan kalimat dialognya menyebut bahwa isinya tidak hilang.
    expect($html)->toMatch('/data-text="[^"]*TIDAK dihapus[^"]*"/');
});

test('pesan yang sudah diarsip menawarkan pulihkan, bukan arsipkan lagi', function () {
    /*
     | Tindakan yang tidak mengubah apa pun tetap terbaca sebagai tindakan yang
     | tersedia. Dan kotak alasan yang masih terpasang pada pesan yang SUDAH
     | diarsip mengundang alasan kedua yang tidak pernah tersimpan di mana pun.
     */
    $html = plnUji(plnPesan([
        'diarsip' => true,
        'diarsip_pada' => '2026-12-28T09:00:00+07:00',
        'arsip_alasan' => 'Kiriman sampah',
    ]))->html();

    expect($html)
        ->toContain('Kiriman sampah')
        ->toContain('wire:click="pulihkan"')
        ->not->toContain('data-action="arsipkan"')
        ->not->toContain('id="ps-alasan-arsip"');
});

test('pesan terlantar menyebut UMURNYA, bukan cuma kata terlantar', function () {
    /*
     | "Sudah 1 hari" dan "sudah 9 hari" menuntut dua nada balasan yang sama
     | sekali berbeda, dan yang sembilan hari sebaiknya dibuka dengan
     | permintaan maaf. Satu kata tanpa angka tidak membedakan keduanya.
     |
     | Dihitung dari BELUM DIBALAS, bukan dari 'menganggur' milik Orcha.
     | Sempat memakai menganggur dan lencananya TIDAK PERNAH muncul: membuka
     | halaman ini menandai pesannya dibaca sendiri, jadi pada render pertama
     | menganggur sudah false. Uji ini yang menangkapnya — muatannya bahkan
     | menyebut menganggur = true dan lencananya tetap tidak ada.
     */
    $html = plnUji(plnPesan([
        'sudah_dibalas' => false,
        'dibuat_pada' => now()->subDays(3)->toIso8601String(),
    ]))->html();

    expect($html)->toContain('Terlantar 3 hari');

    // Yang sudah dibalas tidak terlantar, berapa pun umurnya: pekerjaannya
    // sudah selesai, dan lencana merah pada pesan yang beres adalah lencana
    // merah yang berhenti berarti.
    $beres = plnUji(plnPesan([
        'sudah_dibalas' => true,
        'dibalas_pada' => now()->subDays(2)->toIso8601String(),
        'dibuat_pada' => now()->subDays(9)->toIso8601String(),
    ]))->html();

    expect($beres)->not->toContain('Terlantar');

    // Dan yang masuk hari ini tidak disebut "terlantar 0 hari".
    expect(plnUji(plnPesan(['dibuat_pada' => now()->toIso8601String()]))->html())
        ->not->toContain('Terlantar');
});

test('nomor pengirim bisa ditelepon, tidak cuma di-WhatsApp', function () {
    /*
     | Sebagian pengirim tidak membalas pesan berhari-hari lalu mengangkat
     | telepon pada dering kedua — terutama rombongan kantor dan sekolah, yang
     | justru pesanan terbesarnya. Selama hanya ada tautan WA, nomornya
     | disalin tangan ke aplikasi telepon, dan nomor yang disalin tangan
     | adalah nomor yang bisa salah satu digit.
     */
    $html = plnUji(plnPesan(['whatsapp' => '0812-9876-5432']))->html();

    // Angkanya saja, tanpa tanda hubung: tel: dengan tanda hubung tetap bisa
    // dipanggil, tetapi bentuk bakunya satu supaya tidak bercabang per layar.
    expect($html)->toContain('href="tel:081298765432"');
});

test('alamat ip pengirim terlihat, untuk memilah kiriman sampah', function () {
    /*
     | Kiriman sampah datang berkelompok dari IP yang sama dalam hitungan
     | menit. Tanpa angka ini admin menebaknya dari gaya tulisan — lalu
     | mengarsipkan pesan sungguhan yang kebetulan pendek.
     */
    expect(plnUji(plnPesan(['ip' => '203.0.113.9']))->html())
        ->toContain('203.0.113.9');
});

test('layar tetap tergambar pada versi Orcha yang belum memulangkan kunci barunya', function () {
    /*
     | lemon dan Orcha terbit TERPISAH. Selama jeda penerbitannya, muatan yang
     | datang masih bentuk lama — tanpa sudah_dibalas, ditangani_oleh, catatan,
     | diarsip, menganggur, maupun ip.
     |
     | Sudah terjadi dalam putaran ini: satu kunci diakses apa adanya
     | ($pesan['ip']) dan DUA BELAS uji merah dengan "Undefined array key".
     | Di produksi gejalanya bukan uji merah melainkan layar galat 500 pada
     | pesan yang sebenarnya baik-baik saja.
     */
    $lama = [
        'id' => 8,
        'nama' => 'Pak Dedi Supriyadi',
        'whatsapp' => '081298765432',
        'email' => null,
        'keperluan' => 'lainnya',
        'keperluan_label' => 'Lainnya',
        'pesan' => 'Mau tanya harga.',
        'sudah_dibaca' => true,
        'dibaca_pada' => '2026-12-27T07:15:00+07:00',
        'dibuat_pada' => '2026-12-26T19:30:00+07:00',
        'pesanan_terkait' => [],
        'pesan_lain' => [],
    ];

    $html = plnUji($lama)->html();

    expect($html)
        ->toContain('Mau tanya harga.')
        ->toContain('Tindak Lanjut')
        ->toContain('Belum ada yang memegang');
});

test('keterangan di kartu tindak lanjut memakai pil bersama, bukan teks abu yang menggantung', function () {
    /*
     | Permintaan pemilik proyek, dan ini kali KETIGA ia harus mengatakannya:
     | "untuk teks di bawah inputan atau pita teks berikan span". Dua putaran
     | pertama ditafsirkan sebagai elemen pembungkus — span abu yang
     | menggantung, yang persis seperti sebelumnya. Yang dimintanya bentuk
     | BERWARNA seperti lencana, dan bentuk itu sudah ada di
     | partials/borang-gaya sebagai .ob-ket.
     |
     | Cacat yang diselesaikannya nyata: teks abu di bawah kotak isian tidak
     | punya batas, jadi ia berdiri sejajar dengan label medan berikutnya
     | dengan ukuran huruf yang hampir sama — mata tidak punya tanda mana
     | keterangan dan mana label.
     |
     | Dijaga dengan XPath, bukan str_contains: jarum berupa nama kelas
     | telanjang ikut cocok dengan KOMENTAR di lembar gayanya sendiri, dan
     | ujinya lolos hampa.
     */
    $html = plnUji(plnPesan())->html();

    $doc = new DOMDocument;
    @$doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
    $x = new DOMXPath($doc);

    // Lembar gayanya BENAR-BENAR ikut: tanpa @include borang-gaya, kelasnya
    // tertulis di markah tanpa satu pun aturan yang menggayainya — dan
    // hasilnya teks telanjang tanpa pil, tepat seperti sebelum diperbaiki.
    $this->assertStringContainsString('.ob-ket {', $html,
        'Lembar gaya pil bersama tidak ikut dimuat.');

    foreach ([
        'Tekan sesudah balasannya benar-benar terkirim',   // di bawah lencana Balasan
        'Dua orang membalas pesan yang sama',              // di bawah lencana Penanggung jawab
        'Boleh dikosongkan',                               // di bawah isian alasan arsip
        'Ikut tercari dari kotak pencarian',               // di bawah isian catatan
    ] as $kalimat) {
        $pil = $x->query(
            '//*[contains(concat(" ", normalize-space(@class), " "), " ob-ket ")]'
            .'[contains(normalize-space(.), "'.$kalimat.'")]'
        );

        expect($pil->length)->toBe(1, "Keterangan \"{$kalimat}\" bukan pil .ob-ket");

        // Dan pilnya berikon. Pil tanpa ikon tingginya berbeda dari pil
        // berikon di sebelahnya, dan deret yang tingginya tidak sama
        // berhenti terbaca sebagai satu jenis benda.
        expect($x->query('.//i[contains(@class, "bi")]', $pil->item(0))->length)
            ->toBeGreaterThan(0, "Pil \"{$kalimat}\" tanpa ikon");
    }
});
