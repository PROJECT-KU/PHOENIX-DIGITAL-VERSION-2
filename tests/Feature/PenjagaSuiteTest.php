<?php

/**
 * Penjaga untuk suite-nya sendiri.
 *
 * Yang dijaga di sini bukan fitur, melainkan kemampuan suite ini untuk
 * MELAPORKAN hasilnya dengan jujur. Satu cacat di lapisan itu membatalkan
 * nilai semua uji yang lain sekaligus.
 */
test('batas memori uji jauh di atas 256M bawaan PHP CLI', function () {
    /*
     | Suite ini duduk persis di garis 256M dan sudah MATI di tengah:
     | "Allowed memory size of 268435456 bytes exhausted" saat merender
     | livewire.pages.admin.orcha.partials.gaya.
     |
     | Yang berbahaya bukan matinya, melainkan BENTUK matinya. Prosesnya
     | berhenti tanpa pernah mencetak baris "Tests:", sehingga keluarannya
     | terbaca persis seperti putaran yang selesai dengan tujuh kegagalan
     | Breeze yang memang sudah lama ada. Sudah benar-benar menipu sekali
     | pada 14 Des 2026: hasilnya sempat saya baca sebagai putaran utuh.
     |
     | Dijaga lewat ini_get(), bukan lewat isi phpunit.xml. Berkas yang
     | memuat barisnya tidak membuktikan barisnya BERLAKU — dan yang
     | menentukan di sini memang berlakunya: `php artisan test` memanggil
     | pest di proses baru, jadi "php -d memory_limit=..." tidak pernah
     | sampai ke sana dan setelannya harus datang dari phpunit.xml.
     |
     | Ambangnya 512M, bukan 1G persis: yang dijaga adalah jaraknya dari
     | 256M, bukan angka yang kebetulan dipilih hari ini.
     */
    $batas = ini_get('memory_limit');

    expect($batas)->not->toBe('')->and($batas)->not->toBeFalse();

    // -1 berarti tanpa batas; itu lebih longgar daripada ambang mana pun.
    if ($batas === '-1') {
        expect(true)->toBeTrue();

        return;
    }

    $bita = match (strtolower(substr((string) $batas, -1))) {
        'g' => (int) $batas * 1024 * 1024 * 1024,
        'm' => (int) $batas * 1024 * 1024,
        'k' => (int) $batas * 1024,
        default => (int) $batas,
    };

    expect($bita)->toBeGreaterThanOrEqual(512 * 1024 * 1024);
});
