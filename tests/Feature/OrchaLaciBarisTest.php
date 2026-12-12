<?php

/**
 * Panel yang terbuka dari dalam BARIS tabel tidak boleh berposisi absolut.
 *
 * Tabel admin dibungkus .orcha-gulung, yang memakai overflow-x:auto supaya
 * tabel lebar bisa digeser mendatar. Jebakannya ada di spesifikasi CSS:
 * begitu overflow-x bukan visible, overflow-y IKUT dihitung jadi auto —
 * jadi pembungkus yang niatnya cuma menggeser ke samping ternyata memangkas
 * ke bawah juga. Panel absolut yang keluar dari sel aksi terpotong di situ.
 *
 * Terukur di layar Daftar Tunggu sebelum diperbaiki: panelnya 97px keluar
 * pemangkas di 1280, dan 86+60px di 768 — yang terlihat cuma pita tipis,
 * dan dua pilihan rombongan paling bawah tidak pernah bisa ditekan.
 *
 * Membuka overflow pembungkusnya BUKAN jalan keluar di sini (beda dengan
 * laci di kepala halaman): menggeser mendatar adalah satu-satunya alasan
 * pembungkus itu ada, dan mematikannya sebentar akan mereset scrollLeft.
 * Jalan keluarnya atribut popover bawaan — ia dirender di lapisan atas,
 * lolos dari SETIAP pemangkas, tanpa satu baris JS pun.
 *
 * Uji ini menuntut aturannya, bukan nilainya: pemangkasan sungguhan hanya
 * terukur di peramban, dan uji ini jalan tanpa peramban.
 */
test('laci di dalam baris tabel tidak memakai panel absolut', function () {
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

        $awalTabel = strpos($isi, '<table');

        if ($awalTabel === false) {
            continue;
        }

        $diperiksa++;

        // <details> SESUDAH <table> = laci yang tinggal di dalam baris.
        // Laci kepala halaman selalu ditulis sebelum tabelnya.
        $sesudahTabel = substr($isi, $awalTabel);

        if (! preg_match_all('/<details\s+class="([a-z0-9 -]+)"/', $sesudahTabel, $cocok)) {
            continue;
        }

        foreach ($cocok[1] as $kelasMentah) {
            foreach (preg_split('/\s+/', trim($kelasMentah)) as $kelas) {
                if ($kelas === '') {
                    continue;
                }

                // Panel laci lazim dinamai dari kelas lacinya (.xx-laci → .xx-laci-isi).
                // Yang dicari: aturan CSS mana pun yang diawali kelas itu
                // dan memberinya position:absolute.
                $pola = '/\.'.preg_quote($kelas, '/').'[a-z0-9 ._:\[\]()-]*\{[^}]*position:\s*absolute/';

                if (preg_match($pola, $isi)) {
                    $pelanggar[] = str_replace(resource_path('views').'/', '', $jalur).' — .'.$kelas;
                }
            }
        }
    }

    // Tanpa ini pemindainya lulus hampa begitu tabelnya ditulis lain.
    expect($diperiksa)->toBeGreaterThanOrEqual(40,
        'terlalu sedikit blade bertabel terbaca; pemindainya kehilangan jejak');

    expect($pelanggar)->toBe([], implode("\n", [
        'Laci ini terbuka dari dalam baris tabel dengan panel berposisi absolut.',
        'Pembungkus .orcha-gulung memangkasnya — overflow-x:auto memaksa',
        'overflow-y ikut auto — dan panelnya terbaca sebagai tombol mati.',
        'Pakai popover bawaan, yang dirender di lapisan atas:',
        '',
        '    <button popovertarget="x">…</button>',
        '    <div id="x" popover class="xx-lembar">…</div>',
        '',
        '    .xx-lembar { display: none; }            /* tanpa dukungan popover: tetap tersembunyi */',
        '    .xx-lembar:popover-open { display: flex; … }',
        '',
        ...$pelanggar,
    ]));
});
