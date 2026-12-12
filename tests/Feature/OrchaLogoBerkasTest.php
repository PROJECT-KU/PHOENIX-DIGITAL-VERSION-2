<?php

/**
 * Logo Orcha pada berkas yang dicetak dari lemon.
 *
 * lemon menyimpan SALINANNYA SENDIRI di public/orcha-logo.png — disengaja:
 * dompdf mengunduh gambar jarak jauh saat merender, dan kalau server Orcha
 * sedang lambat berkasnya terbit tanpa logo. Harganya salinan itu bisa
 * BASI, dan itu sudah terjadi: situs Orcha berganti lambang, salinan di
 * lemon tidak, dan setiap manifes tour leader tercetak dengan lambang lama
 * sampai 2026-12-12 tanpa satu pun galat. Yang menemukannya mata manusia
 * yang kebetulan membuka berkasnya.
 *
 * Uji ini tidak bisa membandingkan dengan repo Orcha (jalurnya beda di tiap
 * mesin). Yang dijaga: berkasnya ADA, BUJUR SANGKAR seperti kotak yang
 * menggambarnya, BERLATAR TEMBUS, dan setiap kotaknya di atas pita navy
 * berkeping putih. Kecocokan dengan lambang di situs tetap pekerjaan mata
 * — tapi tiga cacat lain tidak bisa lolos lagi.
 */
function berkasManifes(): array
{
    return collect(glob(resource_path('views/exports/orcha-*.blade.php')) ?: [])
        ->filter(fn ($j) => str_contains(file_get_contents($j), 'src="{{ $logo }}"'))
        ->values()
        ->all();
}

test('lambang orcha di lemon ada, bujur sangkar, dan berlatar tembus', function () {
    $jalur = public_path('orcha-logo.png');

    expect(file_exists($jalur))->toBeTrue('public/orcha-logo.png hilang; manifes akan terbit tanpa logo');

    [$lebar, $tinggi] = getimagesize($jalur);
    expect($lebar)->toBe($tinggi,
        "kotak logonya digambar bujur sangkar, jadi berkasnya wajib bujur sangkar — yang ini {$lebar}x{$tinggi} dan akan dipenyet");

    // Minimal 2x ukuran cetak terbesar (38px), kalau tidak lambangnya kabur
    // justru di berkas yang dipegang tour leader seharian.
    expect($lebar)->toBeGreaterThanOrEqual(128, "lambangnya cuma {$lebar}px, terlalu kecil untuk dicetak");

    // Kanal alfa; tanpa itu latar putihnya tercetak sebagai kotak di pita navy.
    $kanal = ord(file_get_contents($jalur, false, null, 25, 1));
    expect($kanal)->toBeIn([4, 6], 'orcha-logo.png tidak punya kanal alfa; latarnya ikut tercetak');
});

test('setiap kotak logo manifes bujur sangkar dan berkeping putih', function () {
    $berkas = berkasManifes();
    expect($berkas)->not->toBeEmpty('pemindainya tidak menemukan satu pun berkas manifes berlogo');

    $ditemukan = 0;
    $salah = [];

    foreach ($berkas as $jalur) {
        $isi = file_get_contents($jalur);
        $nama = basename($jalur);

        preg_match_all('/<img\b[^>]*>/s', $isi, $tags, PREG_OFFSET_CAPTURE);

        foreach ($tags[0] as [$tag, $posisi]) {
            if (! str_contains($tag, '{{ $logo }}')) {
                continue;
            }

            $ditemukan++;

            preg_match('/\bwidth="(\d+)"/', $tag, $w);
            preg_match('/\bheight="(\d+)"/', $tag, $h);

            if (isset($w[1], $h[1]) && $w[1] !== $h[1]) {
                $salah[] = "{$nama} — kotak logo digambar {$w[1]}x{$h[1]}, lambangnya bujur sangkar dan akan dipenyet";
            }

            // Keping putih dicari di 400 aksara tepat sebelum tag-nya, bukan
            // "ada #fff di berkas ini" — berkasnya penuh putih di tempat lain.
            $depan = substr($isi, max(0, $posisi - 400), min(400, $posisi));
            if (! preg_match('/background(?:-color)?\s*:\s*#(?:fff|ffffff)\b/i', $depan)) {
                $salah[] = "{$nama} — kotak logo tanpa keping putih; hijau tuanya cuma ~2,2:1 di atas navy";
            }
        }
    }

    expect($ditemukan)->toBeGreaterThanOrEqual(4, "cuma {$ditemukan} kotak logo terbaca; pemindainya kehilangan jejak");
    expect($salah)->toBe([], implode("\n", $salah));
});
