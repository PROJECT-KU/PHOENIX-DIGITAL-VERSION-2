<?php

use Illuminate\Support\Facades\File;

/**
 * Dua cara gaya halaman Orcha hilang TANPA satu pun galat.
 *
 * Keduanya sudah pernah terjadi, dan keduanya meninggalkan halaman yang
 * tetap 200: yang rusak cuma rupanya, dan kerusakannya tidak menyebut
 * sebabnya sendiri.
 */
function berkasOrchaBergaya(): array
{
    return collect(File::allFiles(resource_path('views/livewire/pages/admin/orcha')))
        // Salinan kembar buatan OneDrive ("form.blade 2.php") tidak pernah
        // dirender Blade — melaporkannya hanya kebisingan.
        ->reject(fn ($f) => preg_match('/ \d+\.php$/', $f->getFilename()))
        ->values()->all();
}

test('gaya halaman Orcha tidak didorong ke stack yang tidak ada', function () {
    /*
     | templateindex tidak punya satu pun @stack. Gaya yang di-push ke sana
     | hilang tanpa jejak — halamannya tetap 200, cuma tampil polos. Pernah
     | terjadi di layar Hari Libur, terbawa dari konvensi proyek sebelah.
     */
    expect(file_get_contents(resource_path('views/livewire/layout/templateindex.blade.php')))
        ->not->toContain('@stack(');

    /*
     | Cacat LAMA yang sudah ada sebelum penjaga ini, dan sengaja belum
     | dibetulkan di sini: orcha-blog-form mendorong scripts-head, scripts,
     | dan styles ke stack yang tidak ada, jadi ketiganya tidak pernah
     | tergambar. Memindahkannya ke dalam badan komponen bukan sekadar
     | memindah teks — skrip sebaris di dalam akar komponen Livewire ikut
     | jalan lagi tiap kali DOM-nya di-morph, jadi perbaikannya butuh
     | pemeriksaan tersendiri. Disebut namanya di sini supaya tidak hilang
     | dari ingatan, bukan supaya dimaafkan.
     */
    $lamaBelumDibetulkan = ['orcha-blog-form.blade.php'];

    $nakal = [];

    foreach (berkasOrchaBergaya() as $berkas) {
        // Komentar Blade dibuang lebih dulu: beberapa berkas MENYEBUT
        // direktif ini justru untuk menjelaskan kenapa tidak memakainya,
        // dan penjaga yang menuduh komentar akan dimatikan orang.
        $isi = preg_replace('/\{\{--.*?--\}\}/s', '', (string) file_get_contents($berkas->getPathname()));

        if (str_contains($isi, '@push(') && ! in_array($berkas->getFilename(), $lamaBelumDibetulkan, true)) {
            $nakal[] = $berkas->getFilename();
        }
    }

    expect($nakal)->toBe([]);
});

test('satu nama kelas tidak dipakai untuk dua hal yang display-nya bentrok', function () {
    /*
     | ".mh-muat" sempat berarti DUA hal di berkas yang sama: "muat"
     | (kapasitas satu kendaraan, display:flex) dan "memuat" (pita sedang
     | mengambil data, display:none). Aturan yang ditulis belakangan menang,
     | jadi kotak kapasitas ikut tersembunyi — ada di DOM, tidak terlihat,
     | dan validasinya tetap menuntut diisi. Harga bersatuan per unit tidak
     | bisa disimpan sama sekali.
     |
     | Yang dijaga hanya BENTROK display: kelas yang ditulis dua kali untuk
     | menambah properti lain (atau di dalam @media/@container) memang wajar.
     */
    $nakal = [];

    foreach (berkasOrchaBergaya() as $berkas) {
        $isi = (string) file_get_contents($berkas->getPathname());

        // Hanya blok <style> di luar @media DAN @container: aturan di dalam
        // keduanya memang menimpa dengan sengaja.
        //
        // @container menyusul belakangan, dan ketinggalannya bukan hal
        // sepele: kartu yang bentuknya berubah menurut lebar KARTU — bukan
        // lebar layar — adalah pola yang dipakai makin banyak layar Orcha
        // sejak sidebar 300px membuat @media salah patokan. Tanpa ini,
        // penjaga ini menuduh setiap layar seperti itu.
        if (! preg_match_all('/<style>(.*?)<\/style>/s', $isi, $blok)) {
            continue;
        }

        $gaya = preg_replace('/@(?:media|container)[^{]*\{(?:[^{}]|\{[^{}]*\})*\}/s', '', implode("\n", $blok[1]));

        preg_match_all('/(^|\})\s*(\.[\w-]+)\s*\{([^{}]*)\}/m', $gaya, $m, PREG_SET_ORDER);

        $display = [];

        foreach ($m as $aturan) {
            if (preg_match('/(?:^|;)\s*display\s*:\s*([\w-]+)/', $aturan[3], $d)) {
                $display[$aturan[2]][] = $d[1];
            }
        }

        foreach ($display as $kelas => $nilai) {
            if (count(array_unique($nilai)) > 1) {
                $nakal[] = $berkas->getFilename().': '.$kelas.' → '.implode(' vs ', array_unique($nilai));
            }
        }
    }

    expect($nakal)->toBe([]);
});

test('kartu status Master Harga dan Pesanan Toko memakai satu definisi', function () {
    /*
     | Master Harga dibuat berupa SAMA PERSIS dengan Pesanan Toko. Disalin
     | ke dua berkas, yang satu pasti tertinggal begitu yang lain disentuh,
     | dan dua layar yang seharusnya kembar mulai berbeda tanpa ada yang
     | memutuskannya — perbedaan yang tidak pernah terbaca sebagai bug,
     | cuma sebagai "yang sana memang begitu".
     */
    $bersama = resource_path('views/livewire/pages/admin/partials/kartu-tab-gaya.blade.php');

    expect(file_exists($bersama))->toBeTrue()
        ->and(file_get_contents($bersama))->toContain('.pt-kartu-tab');

    // Tidak ada berkas LAIN yang mendefinisikan ulang rupanya.
    $pendefinisi = [];

    foreach (\Illuminate\Support\Facades\File::allFiles(resource_path('views')) as $berkas) {
        if ($berkas->getPathname() === $bersama || preg_match('/ \d+\.php$/', $berkas->getFilename())) {
            continue;
        }

        /*
         | Yang dicari DEFINISI tandingannya, bukan dua hal lain yang sah:
         |
         | - pemakaian kelasnya di markup — markup memang harus menyebutnya;
         | - penyesuaian ber-scope (".mh-kartu-status .pt-kartu-label") —
         |   itu menimpa satu hal di satu layar, bukan menulis ulang rupanya.
         |
         | Jadi yang ditangkap hanya aturan yang BERDIRI SENDIRI di awal
         | barisnya.
         */
        if (preg_match('/(^|\n)\s*\.pt-kartu-(tab|ikon|angka|label)\s*[,{]/', (string) file_get_contents($berkas->getPathname()))) {
            $pendefinisi[] = $berkas->getFilename();
        }
    }

    expect($pendefinisi)->toBe([]);

    // Dan keduanya memang memakainya.
    foreach ([
        'livewire/pages/admin/orcha/rab/master-harga.blade.php',
        'livewire/pages/admin/order/partials/toko-gaya.blade.php',
    ] as $pemakai) {
        expect(file_get_contents(resource_path('views/'.$pemakai)))
            ->toContain('partials.kartu-tab-gaya');
    }
});

test('kolom tabel tidak disembunyikan lewat nomor urutnya', function () {
    /*
     | Nomor kolom adalah patokan yang diam-diam berubah arti.
     |
     | Master Harga sempat menyembunyikan kolom ke-4 dan ke-7 lewat
     | :nth-child. Begitu kolom Kategori dilebur ke sel nama, nomornya
     | bergeser satu — ke-7 jadi kolom AKSI, justru yang aturan itu dibuat
     | untuk melindungi dari terpotong tepi layar. Tidak ada galat, tidak ada
     | uji yang merah: tombol ubah & hapus sekadar lenyap di laptop kecil.
     |
     | Mengatur LEBAR lewat :nth-child tetap boleh — salah lebar terlihat
     | seketika, sementara kolom yang hilang tidak terlihat sama sekali.
     */
    $nakal = [];

    foreach (berkasOrchaBergaya() as $berkas) {
        $isi = (string) file_get_contents($berkas->getPathname());

        if (! preg_match_all('/<style>(.*?)<\/style>/s', $isi, $blok)) {
            continue;
        }

        // Aturan yang pemilihnya memuat :nth-child DAN badannya display:none.
        preg_match_all('/([^{}]*:nth-child[^{}]*)\{([^{}]*)\}/s', implode("\n", $blok[1]), $m, PREG_SET_ORDER);

        foreach ($m as $aturan) {
            if (preg_match('/(?:^|;)\s*display\s*:\s*none/', $aturan[2])) {
                $nakal[] = $berkas->getFilename().': '.trim(preg_replace('/\s+/', ' ', $aturan[1]));
            }
        }
    }

    expect($nakal)->toBe([]);
});
