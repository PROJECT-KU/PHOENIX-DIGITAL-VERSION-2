<?php

/**
 * Tidak boleh ada berkas kembar bikinan OneDrive di dalam kode.
 *
 * OneDrive menyalin berkas yang sedang disunting menjadi "nama 2.php",
 * "nama 3.php", dan seterusnya — di folder yang sama, dengan isi yang
 * biasanya identik.
 *
 * Akibatnya tergantung folder mana yang kena, dan TIDAK SATU PUN galatnya
 * menyebut OneDrive:
 *
 *  - database/migrations : migrasi yang sama jalan DUA KALI. Galatnya
 *    berbunyi "duplicate column name" atau "table already exists", yang
 *    terbaca persis seperti migrasi yang salah tulis. Sudah memakan waktu
 *    dua kali (2 Des 2026: 60 uji merah, lalu 12 uji merah).
 *  - tests            : Pest memuat semua berkas ke satu proses, jadi
 *    pembantu uji yang sama dideklarasikan dua kali → "Cannot redeclare".
 *  - app / resources   : kelas atau komponen ganda, dan yang disunting belum
 *    tentu yang dipakai — perbaikan "tidak berpengaruh" tanpa sebab jelas.
 *
 * Kembarannya sering TIDAK terlihat di `git status` karena ikut terabaikan
 * .gitignore, jadi penjagaan lewat hook commit tidak cukup — pemeriksaannya
 * harus menyisir berkas di cakram, dan itulah yang dilakukan di sini.
 *
 * Kalau uji ini merah: cocokkan md5 kembarannya dengan berkas asli lebih
 * dulu. Yang identik aman dihapus; yang BERBEDA berarti salinan lama atau
 * suntingan yang belum sempat pindah — periksa isinya sebelum membuang
 * apa pun.
 */
it('tidak ada berkas kembar "nama 2.php" di dalam kode', function () {
    $folder = ['app', 'database', 'resources', 'routes', 'config', 'tests', 'bootstrap'];

    $kembar = [];

    foreach ($folder as $f) {
        $akar = base_path($f);

        if (! is_dir($akar)) {
            continue;
        }

        $jalan = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($akar, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($jalan as $berkas) {
            if (! $berkas->isFile()) {
                continue;
            }

            /*
             | Pola OneDrive: spasi, angka, lalu ekstensi — "Model 2.php",
             | "layar 3.blade.php". Angkanya dibatasi 2-9 supaya nama sah
             | yang kebetulan berakhiran angka (mis. "migrasi tahap 1.php",
             | kalau suatu saat ada) tidak ikut terjaring.
             */
            if (preg_match('/ [2-9]\.(php|blade\.php|js|css|json)$/i', $berkas->getFilename())) {
                $kembar[] = str_replace(base_path().'/', '', $berkas->getPathname());
            }
        }
    }

    sort($kembar);

    expect($kembar)->toBe([], "Berkas kembar OneDrive ditemukan:\n  - ".implode("\n  - ", $kembar)
        ."\n\nCocokkan md5-nya dengan berkas asli dulu. Yang identik aman dihapus;"
        ."\nyang BERBEDA periksa isinya — bisa jadi suntingan yang belum pindah.");
});
