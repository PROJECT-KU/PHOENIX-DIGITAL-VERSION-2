<?php

/*
 | Penjaga seluruh repo untuk cacat yang TIDAK MENINGGALKAN JEJAK APA PUN.
 |
 | Dilaporkan 23 Des 2026: tombol "Cari" di Daftarkan Rombongan tidak jalan.
 | Tidak ada galat di konsol, tidak ada baris di log Laravel, dan seluruh uji
 | PHP tetap hijau — karena ->call('cariPemesan') memanggil metodenya langsung
 | dan melewati sisi JS seluruhnya.
 |
 | Sebabnya dibaca di vendor, bukan diduga:
 |
 |   vendor/livewire/livewire/dist/livewire.esm.js — wire-wildcard.js
 |     Alpine.evaluate(el, "$wire." + directive.expression, ...)
 |
 |   vendor/livewire/livewire/dist/livewire.esm.js — generateWireObject()
 |     get(target, property) {
 |       ... else if (property in state) return state[property];
 |           else ... return getFallback(component)(property);
 |     }
 |
 | wire:click="namaAksi" BUKAN pemanggilan metode: ia ekspresi $wire.namaAksi,
 | dan proxy $wire memeriksa state — data properti publik — SEBELUM jatuh ke
 | fallback yang memanggil metode di server. Begitu ada properti publik bernama
 | sama dengan metodenya, ekspresinya menghasilkan nilai properti:
 |
 |   tanpa argumen → hasilnya bukan fungsi, Alpine tidak memanggil apa pun.
 |                   Tombol MATI, diam-diam. (cariPemesan)
 |   dengan argumen → nilai properti dipanggil sebagai fungsi → TypeError.
 |                   (nilai(3) di LacakTiket — ditemukan oleh penjaga ini,
 |                   bukan oleh keluhan)
 |
 | Yang dilarang di sini SEMPIT dan sengaja: bukan setiap kesamaan nama,
 | melainkan kesamaan yang NAMANYA DIPAKAI SEBAGAI AKSI di Blade. Kesamaan yang
 | tidak pernah dipakai sebagai aksi tidak merugikan siapa pun, dan melarangnya
 | akan memaksa penggantian nama di layar produk yang tidak boleh disentuh.
 */

test('tidak ada properti publik yang namanya sama dengan aksi Livewire di Blade', function () {
    /*
     | Jalur berkasnya TIDAK dituliskan satu per satu: pemindai yang menghafal
     | daftar berkas berhenti menemukan apa pun begitu ada berkas baru, dan
     | diam-diam tetap hijau.
     */
    $komponen = [];

    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path('Livewire')));
    foreach ($it as $berkas) {
        if (! $berkas->isFile() || $berkas->getExtension() !== 'php') {
            continue;
        }

        $isi = file_get_contents($berkas->getPathname());
        if (! str_contains($isi, 'extends Component')) {
            continue;
        }

        // Properti publik non-statis, dengan atau tanpa tipe.
        preg_match_all('/^\s*public\s+(?:\??[\w\\\\|]+\s+)?\$(\w+)/m', $isi, $prop);
        preg_match_all('/^\s*public\s+function\s+(\w+)\s*\(/m', $isi, $metode);

        $sama = array_values(array_intersect($prop[1], $metode[1]));
        if ($sama !== []) {
            $komponen[str_replace(base_path().'/', '', $berkas->getPathname())] = $sama;
        }
    }

    // Pemindainya WAJIB membuktikan ia menemukan sesuatu. Tanpa ini ia lolos
    // hampa — regex yang meleset menghasilkan nol temuan dan tetap hijau.
    $jumlahKomponen = 0;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path('Livewire'))) as $b) {
        if ($b->isFile() && $b->getExtension() === 'php'
            && str_contains(file_get_contents($b->getPathname()), 'extends Component')) {
            $jumlahKomponen++;
        }
    }

    test()->assertGreaterThanOrEqual(
        100,
        $jumlahKomponen,
        'Pemindainya tidak menemukan komponen Livewire — regex atau jalurnya meleset, bukan repo yang bersih.'
    );

    // Blade dipindai sekali, lalu dicocokkan dengan nama yang bentrok.
    $blade = '';
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'))) as $b) {
        if ($b->isFile() && str_ends_with($b->getFilename(), '.blade.php')) {
            $blade .= file_get_contents($b->getPathname())."\n";
        }
    }

    test()->assertGreaterThan(
        100000,
        strlen($blade),
        'Blade-nya tidak terbaca — pemindainya tidak bisa menyimpulkan apa pun.'
    );

    $berbahaya = [];
    foreach ($komponen as $berkas => $namaSama) {
        foreach ($namaSama as $nama) {
            // wire:click="nama", wire:click="nama(…)", wire:keydown.enter="nama", dst.
            $pola = '/wire:(?!model|snapshot|effects|key|target|loading|dirty|id|poll|init|ignore)'
                .'[\w.:-]+="'.preg_quote($nama, '/').'\s*(\(|")/';

            if (preg_match($pola, $blade)) {
                $berbahaya[] = $berkas.' :: '.$nama;
            }
        }
    }

    test()->assertSame(
        [],
        $berbahaya,
        "Properti publik ini bernama sama dengan metode yang dipanggil lewat wire: di Blade.\n"
        ."Livewire mengevaluasi wire:aksi=\"nama\" sebagai \$wire.nama, dan proxy \$wire\n"
        ."memulangkan DATA properti sebelum metode — jadi tombolnya mati diam-diam\n"
        ."(tanpa argumen) atau melempar TypeError (dengan argumen).\n"
        .'Ganti nama propertinya: '.implode(', ', $berbahaya)
    );
});
