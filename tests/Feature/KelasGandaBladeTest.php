<?php

/**
 * Satu tag Blade tidak boleh punya DUA atribut `class`.
 *
 * Cacat nyata, ditemukan 27 Desember 2026 pada tombol pilihan kelebihan bayar:
 *
 *     <button class="dsb-tombol is-lembut" @class(['is-utama' => $dipilih])>
 *
 * `@class()` MENGELUARKAN atribut `class="…"` utuh, jadi tag itu sampai ke
 * peramban dengan dua atribut `class`. Peramban memakai yang PERTAMA dan
 * membuang yang kedua tanpa bersuara — sehingga `is-utama` tidak pernah
 * terpasang, dan pilihan yang sudah ditekan admin tidak pernah terlihat
 * terpilih. Pada layar yang menanyakan nasib uang pelanggan, itu berarti
 * admin menekan "Lanjutkan" tanpa kepastian pilihan mana yang sedang aktif.
 *
 * Tidak ada galat, tidak ada peringatan, dan tujuh angka melaporkan BERSIH:
 * tombolnya memang ada, memang seragam, memang tidak tertimpa. Yang salah
 * cuma warnanya — dan warna itulah satu-satunya yang membedakan pilihan.
 *
 * Dua tempat terkena, dan yang kedua tertular karena menyalin yang pertama:
 * pindah paket (detail pendaftaran) dan cek bukti pembayaran.
 */
test('tidak ada tag Blade yang memasang atribut class dua kali', function () {
    $akar = resource_path('views');

    $berkas = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($akar));

    foreach ($iterator as $satu) {
        if ($satu->isFile() && str_ends_with($satu->getFilename(), '.blade.php')) {
            $berkas[] = $satu->getPathname();
        }
    }

    /*
     | Pemindai WAJIB menegaskan ia menemukan sesuatu.
     |
     | Pemindai yang direktorinya salah, atau yang polanya tidak pernah cocok,
     | lolos hampa sambil tetap hijau — dan penjaga yang hijau tanpa memeriksa
     | apa pun lebih buruk daripada tidak ada penjaga, karena ia dipercaya.
     */
    expect(count($berkas))->toBeGreaterThan(200, 'pemindai tidak menemukan berkas Blade — jalurnya salah?');

    $tagDiperiksa = 0;
    $pelanggar = [];

    foreach ($berkas as $jalur) {
        $isi = file_get_contents($jalur);

        preg_match_all('/<[a-zA-Z][^>]*?>/s', $isi, $cocok, PREG_OFFSET_CAPTURE);

        foreach ($cocok[0] as [$tag, $posisi]) {
            $tagDiperiksa++;

            if (str_contains($tag, 'class="') && str_contains($tag, '@class(')) {
                $baris = substr_count(substr($isi, 0, $posisi), "\n") + 1;
                $pendek = str_replace($akar.'/', '', $jalur);
                $pelanggar[] = $pendek.':'.$baris;
            }
        }
    }

    // Penegasan kedua: polanya memang menelusuri tag, bukan larik kosong.
    expect($tagDiperiksa)->toBeGreaterThan(5000, 'tidak ada tag yang terbaca — polanya salah?');

    expect($pelanggar)->toBe([],
        "tag berikut memasang class dua kali, dan peramban membuang yang kedua:\n  "
        .implode("\n  ", $pelanggar)
        ."\nGabungkan jadi satu: @class(['dsb-tombol', 'is-lembut', 'is-utama' => \$syarat])");
});
