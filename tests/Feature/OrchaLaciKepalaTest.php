<?php

/**
 * Laci yang terbuka di dalam kepala halaman harus punya jalan keluar.
 *
 * .dsb-hero memakai overflow:hidden — disengaja, supaya dua bulatan hiasnya
 * terpangkas tepi membulatnya. Akibatnya setiap panel yang terbuka ke BAWAH
 * dari dalam kepala ikut terpangkas di sana, dan yang terlihat bukan panel
 * terpotong melainkan panel yang SEOLAH TIDAK PERNAH TERBUKA: orang menekan
 * tombolnya dua tiga kali lalu menyerah.
 *
 * Sudah terjadi dua kali di repo ini, dan cara terjadinya yang kedua
 * menjelaskan kenapa uji ini ada. Halaman detail pendaftaran menemukannya
 * lebih dulu dan memperbaikinya. Halaman daftar pendaftaran lalu MENYALIN
 * lacinya dari sana — rupa lacinya ikut, jalan keluarnya tidak. Diukur
 * sesudahnya: panel setinggi 331px, 310px di antaranya terpangkas di 1280
 * dan 318px di 390. Hampir seluruhnya; tiga berkas unduhan jadi tak
 * terjangkau sama sekali.
 *
 * Yang dituntut di sini cuma keberadaan jalan keluarnya, bukan bentuknya —
 * pemangkasan sungguhan hanya bisa diukur di peramban, dan uji ini jalan
 * tanpa peramban. Itu sudah cukup: yang hilang pada kejadian kedua memang
 * aturannya, bukan nilainya.
 */
test('layar ber-laci di dalam kepala punya aturan overflow visible', function () {
    $berkas = collect(
        (new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(resource_path('views/livewire/pages/admin'))
        ))
    )
        ->filter(fn ($b) => $b->isFile() && str_ends_with($b->getFilename(), '.blade.php'))
        ->map(fn ($b) => $b->getPathname())
        ->values();

    expect($berkas)->not->toBeEmpty('pemindainya tidak membaca satu pun blade');

    $diperiksa = 0;
    $pelanggar = [];

    foreach ($berkas as $jalur) {
        $isi = file_get_contents($jalur);

        // Hanya layar yang punya KEDUANYA: kepala ber-overflow-hidden, dan
        // laci <details> yang panelnya berposisi absolut.
        $adaKepala = str_contains($isi, 'class="dsb-hero"') || str_contains($isi, 'class="dsb-hero ');
        $adaLaci = (bool) preg_match('/<details\s+class="[a-z-]*laci/', $isi);

        if (! $adaKepala || ! $adaLaci) {
            continue;
        }

        $diperiksa++;

        // Jalan keluarnya: aturan :has(...[open]) yang membuka overflow-nya.
        $adaJalanKeluar = (bool) preg_match(
            '/:has\(\s*\.[a-z-]*laci\[open\]\s*\)[^{]*\{[^}]*overflow:\s*visible/',
            $isi
        );

        if (! $adaJalanKeluar) {
            $pelanggar[] = str_replace(resource_path('views').'/', '', $jalur);
        }
    }

    // Tanpa ini pemindainya lulus hampa begitu nama kelasnya berubah.
    expect($diperiksa)->toBeGreaterThanOrEqual(1,
        'tidak satu pun layar ber-kepala-dan-laci terbaca; pemindainya kehilangan jejak');

    expect($pelanggar)->toBe([], implode("\n", [
        'Layar ini punya laci di dalam .dsb-hero tanpa jalan keluar dari',
        'overflow:hidden milik kepala. Lacinya akan terpangkas hampir seluruhnya',
        'dan terbaca sebagai tombol yang tidak berfungsi. Tambahkan:',
        '',
        '    .dsb-hero:has(.xx-laci[open]) { overflow: visible; }',
        '    .dsb-hero:has(.xx-laci[open])::before,',
        '    .dsb-hero:has(.xx-laci[open])::after { display: none; }',
        '',
        ...$pelanggar,
    ]));
});
