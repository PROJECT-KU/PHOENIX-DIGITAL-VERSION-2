<?php

/**
 * Rupa aplikasi (PWA) untuk SELURUH layar Orcha.
 *
 * Gayanya tinggal di satu berkas bersama — orcha/partials/gaya.blade.php —
 * yang sudah dimuat oleh setiap layar Orcha ber-dsb. Menyalinnya ke tiap
 * layar berarti puluhan tempat yang harus diubah bersamaan setiap kali satu
 * sudut dirapikan, dan yang terlewat satu akan terlihat seperti layar dari
 * aplikasi lain.
 *
 * Yang dijaga berkas ini:
 *   1. gerbangnya utuh — display-mode DAN batas lebar;
 *   2. tidak ada layar ber-dsb yang tertinggal tanpa memuat berkas bersamanya;
 *   3. pelepasan judul kolom TIDAK ikut disebarkan.
 */
function berkasGayaOrcha(): string
{
    return file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/partials/gaya.blade.php')
    );
}

/** Isi satu blok @media, dipotong dengan menghitung kurung — bukan regex. */
function isiBlokMediaOrcha(string $sumber, string $pembuka): string
{
    $mulai = strpos($sumber, $pembuka);
    expect($mulai)->not->toBeFalse("Blok '{$pembuka}' tidak ada.");

    $i = $mulai + strlen($pembuka);
    $dalam = 1;
    while ($i < strlen($sumber) && $dalam > 0) {
        $dalam += ($sumber[$i] === '{' ? 1 : ($sumber[$i] === '}' ? -1 : 0));
        $i++;
    }

    return substr($sumber, $mulai, $i - $mulai);
}

/** Semua berkas Blade Orcha, dipindai turun — bukan hanya satu tingkat. */
function berkasBladeOrcha(): array
{
    $akar = resource_path('views/livewire/pages/admin/orcha');
    $hasil = [];

    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($akar));
    foreach ($iterator as $berkas) {
        if ($berkas->isFile() && str_ends_with($berkas->getFilename(), '.blade.php')) {
            $hasil[$berkas->getPathname()] = file_get_contents($berkas->getPathname());
        }
    }

    return $hasil;
}

test('gerbang rupa PWA utuh: display-mode DAN batas lebar', function () {
    /*
     | Aplikasi yang dipasang di Chrome MEJA juga melapor display-mode:
     | standalone — di jendela selebar 1400px. Gerbang tanpa batas lebar
     | memberi meja kerja daftar berbentuk kartu ponsel, dan tidak ada satu
     | pun galat yang memberitahukannya.
     */
    preg_match_all('/@media[^{]*display-mode[^{]*\{/', berkasGayaOrcha(), $cocok);

    expect($cocok[0])->toHaveCount(1, 'Berkas gaya bersama harus punya tepat satu gerbang PWA.');
    expect(str_contains($cocok[0][0], 'max-width'))->toBeTrue(
        "Gerbang display-mode tanpa batas lebar: {$cocok[0][0]}"
    );
});

test('rupa aplikasinya benar-benar ada isinya, bukan blok kosong', function () {
    $blok = isiBlokMediaOrcha(berkasGayaOrcha(),
        '@media (display-mode: standalone) and (max-width: 767.98px) {');

    // Lima tiang bahasa rupanya. Masing-masing lahir dari acuan yang
    // diberikan pemilik proyek, dan masing-masing bisa hilang sendirian.
    foreach ([
        'body:has(.dsb) #main { background: #eef2f8; }',   // kanvas
        'border: 0; border-radius: 24px;',                  // kartu mengambang
        '.dsb .dsb-tabel tbody tr {',                       // baris jadi kartu
        'background: var(--orc-primer, #7c3aed);',          // satu tindakan pekat
        'env(safe-area-inset-bottom, 0px)',                 // ruang bawah
        // !important terpaksa: .d-block Bootstrap ditulis display:block!important,
        // jadi aturan biasa seberapa pun khususnya kalah. Terukur sebelum ini
        // dipasang: kedua baris keterangan tetap tampil.
        'span.d-block + span.d-block { display: none !important; }',
    ] as $tiang) {
        expect(str_contains($blok, $tiang))->toBeTrue("Tiang rupa PWA hilang: {$tiang}");
    }

    expect(strlen($blok))->toBeGreaterThan(2000, 'Blok rupa PWA terlalu pendek — isinya mungkin terhapus.');
});

test('bayangan kartu baris tidak terpotong oleh pembungkusnya', function () {
    /*
     | .dsb-kartu bawaannya `overflow: hidden`. Tanpa membukanya, bayangan
     | tiap kartu baris terpotong RATA di tepi pembungkusnya — hasilnya dua
     | garis gelap lurus di kiri dan kanan daftar, persis hal yang hendak
     | dihilangkan oleh kartu mengambang.
     */
    $blok = isiBlokMediaOrcha(berkasGayaOrcha(),
        '@media (display-mode: standalone) and (max-width: 767.98px) {');

    expect(str_contains($blok, 'background: none; box-shadow: none; overflow: visible;'))
        ->toBeTrue('Pembungkus daftar tidak lagi membuka overflow-nya.');
});

test('pelepasan judul kolom TIDAK disebarkan ke seluruh Orcha', function () {
    /*
     | Di Pendaftaran Trip isi selnya menyebut dirinya sendiri — "4 – 6 Des
     | 2026" tidak perlu diberi tahu bahwa ia tanggal berangkat. Di layar
     | keuangan, "Rp 2.000.000" tanpa label "Sisa" adalah angka tanpa arti,
     | dan menebak salah di situ berarti menagih orang yang sudah membayar.
     |
     | Jadi pelepasan label itu HARUS tinggal di layarnya sendiri. Uji ini
     | yang menahannya kalau kelak seseorang "merapikan" dengan memindahkan
     | aturan itu ke berkas bersama.
     */
    $gaya = berkasGayaOrcha();

    expect(str_contains($gaya, 'td[data-judul]::before { content: none'))->toBeFalse(
        'Pelepasan judul kolom bocor ke berkas gaya bersama Orcha.'
    );

    // Dan ia memang masih ada di layar Pendaftaran Trip — kalau tidak,
    // pemeriksaan di atas lolos hampa.
    $layar = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pendaftaran/index.blade.php'
    ));
    expect(str_contains($layar, 'td[data-judul]::before { content: none'))->toBeTrue(
        'Aturannya hilang sama sekali — uji ini jadi tidak menguji apa pun.'
    );
});

test('tidak ada layar Orcha ber-dsb yang tertinggal tanpa rupa aplikasinya', function () {
    /*
     | Layar yang memakai bahasa rupa dasbor tetapi tidak memuat berkas gaya
     | bersama akan tampil sebagai website di dalam aplikasi — satu layar
     | yang terasa dari produk lain, tepat di tengah alur.
     |
     | Dipindai turun, bukan satu tingkat: layar Orcha bersarang dua tingkat
     | (rab/, pendaftaran/, paket-wisata/partials/, …), dan pemindai
     | ->depth(0) akan lolos hampa.
     */
    $tertinggal = [];
    $diperiksa = 0;

    foreach (berkasBladeOrcha() as $jalur => $isi) {
        if (! preg_match('/class="dsb(\s[^"]*)?"/', $isi)) {
            continue;
        }

        $diperiksa++;

        if (! str_contains($isi, 'orcha.partials.gaya')) {
            $tertinggal[] = basename(dirname($jalur)).'/'.basename($jalur);
        }
    }

    expect($diperiksa)->toBeGreaterThanOrEqual(30,
        'Pemindai hanya menemukan '.$diperiksa.' layar ber-dsb — seharusnya puluhan. Lolos hampa.');
    expect($tertinggal)->toBe([],
        'Layar ber-dsb tanpa berkas gaya bersama: '.implode(', ', $tertinggal));
});

test('website tidak ikut berubah: rupa PWA hanya hidup di dalam gerbangnya', function () {
    /*
     | Aturan yang tercecer di luar gerbang mengubah tampilan website untuk
     | SEMUA layar Orcha sekaligus — dan yang paling berbahaya aturan kanvas,
     | sebab ia menyentuh <body>.
     */
    $gaya = berkasGayaOrcha();
    $blok = isiBlokMediaOrcha($gaya,
        '@media (display-mode: standalone) and (max-width: 767.98px) {');

    foreach ([
        'body:has(.dsb) #main { background: #eef2f8; }',
        '.dsb .dsb-kartu:has(.dsb-tabel) {',
        '.dsb .dsb-tabel tbody tr {',
    ] as $aturan) {
        expect(substr_count($gaya, $aturan))->toBe(1, "Aturan ini harus ada tepat sekali: {$aturan}");
        expect(str_contains($blok, $aturan))->toBeTrue("Aturan ini bocor ke luar gerbang PWA: {$aturan}");
    }
});
